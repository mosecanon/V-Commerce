<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;
$user_id = $_SESSION['user_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$quotation_id = $input['quotation_id'] ?? 0;
$invoice_date = $input['invoice_date'] ?? date('Y-m-d');
$due_date = $input['due_date'] ?? date('Y-m-d', strtotime('+30 days'));
$update_status = $input['update_status'] ?? 'accepted';

if (!$quotation_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quotation ID required']);
    exit;
}

$invCheck = EntitlementService::canCreateInvoice($tenant_id);
if (!$invCheck['allowed']) {
    EntitlementService::respondLimitReached($invCheck);
}

try {
    $pdo->beginTransaction();

    // Get quotation details
    $stmt = $pdo->prepare("
        SELECT q.*, c.email as customer_email, c.phone as customer_phone
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        WHERE q.id = ? AND q.tenant_id = ?
    ");
    $stmt->execute([$quotation_id, $tenant_id]);
    $quotation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quotation) {
        throw new Exception('Quotation not found');
    }

    // Check if quotation can be converted
    if (in_array($quotation['status'], ['cancelled', 'expired'])) {
        throw new Exception('Cannot convert ' . $quotation['status'] . ' quotation');
    }

    // Get quotation items
    $stmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY id");
    $stmt->execute([$quotation_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new Exception('Quotation has no items');
    }

    // Generate invoice number
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM invoices 
        WHERE tenant_id = ? AND YEAR(created_at) = ?
    ");
    $stmt->execute([$tenant_id, date('Y')]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = ($result['count'] ?? 0) + 1;
    $invoice_number = 'INV-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);

    // Insert invoice
    $stmt = $pdo->prepare("
        INSERT INTO invoices (
            tenant_id, customer_id, customer_name, invoice_number, 
            invoice_date, due_date, payment_terms, subtotal, tax_amount,
            discount, discount_type, total_amount, amount_paid, amount_due,
            status, notes, created_by, created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, 0.00, ?,
            'pending', ?, ?, NOW(), NOW()
        )
    ");

    $stmt->execute([
        $tenant_id,
        $quotation['customer_id'],
        $quotation['customer_name'],
        $invoice_number,
        $invoice_date,
        $due_date,
        $quotation['payment_terms'],
        $quotation['subtotal'],
        $quotation['tax_amount'],
        $quotation['discount'],
        $quotation['discount_type'],
        $quotation['total_amount'],
        $quotation['total_amount'],
        $quotation['notes'],
        $user_id
    ]);

    $invoice_id = $pdo->lastInsertId();

    // Insert invoice items
    $stmt = $pdo->prepare("
        INSERT INTO invoice_items (
            invoice_id, description, quantity, unit_price, tax_rate, amount
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $stmt->execute([
            $invoice_id,
            $item['description'],
            $item['quantity'],
            $item['unit_price'],
            $item['tax_rate'],
            $item['amount']
        ]);
    }

    // Update quotation status if requested
    if ($update_status === 'accepted') {
        $stmt = $pdo->prepare("UPDATE quotations SET status = 'accepted', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$quotation_id]);
    }

    $pdo->commit();

    EntitlementService::incrementUsage($tenant_id, 'invoices', 1);

    echo json_encode([
        'success' => true,
        'message' => 'Quotation converted to invoice successfully',
        'invoice_id' => $invoice_id,
        'invoice_number' => $invoice_number
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>