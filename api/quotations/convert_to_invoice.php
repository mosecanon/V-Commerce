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

    // Get quotation details with customer info
    $stmt = $pdo->prepare("
        SELECT 
            q.*,
            c.customer_type,
            c.first_name,
            c.last_name,
            c.business_name,
            c.email as customer_email,
            c.phone as customer_phone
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
    if ($quotation['status'] === 'cancelled' || $quotation['status'] === 'expired') {
        throw new Exception('Cannot convert ' . $quotation['status'] . ' quotation to invoice');
    }

    // Get quotation items
    $stmt = $pdo->prepare("
        SELECT * FROM quotation_items 
        WHERE quotation_id = ? 
        ORDER BY sort_order, id
    ");
    $stmt->execute([$quotation_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new Exception('Cannot convert quotation with no items');
    }

    // Generate invoice number
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM invoices 
        WHERE tenant_id = ? AND invoice_number LIKE ?
    ");
    $year = date('Y');
    $month = date('m');
    $stmt->execute([$tenant_id, "INV-$year-$month-%"]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = ($result['count'] ?? 0) + 1;
    $invoice_number = sprintf("INV-%s-%s-%04d", $year, $month, $count);

    // Calculate due date (default to 30 days from invoice date)
    $invoice_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+30 days'));

    // Determine customer name for invoice
    $customer_name = '';
    if ($quotation['customer_id']) {
        $customer_name = $quotation['customer_type'] === 'business' 
            ? $quotation['business_name'] 
            : trim($quotation['first_name'] . ' ' . $quotation['last_name']);
    }
    if (empty($customer_name)) {
        $customer_name = $quotation['customer_name'] ?? 'Customer';
    }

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
        $quotation['customer_id'] ?: null,
        $customer_name,
        $invoice_number,
        $invoice_date,
        $due_date,
        $quotation['payment_terms'] ?? 'net_30',
        $quotation['subtotal'] ?? 0,
        $quotation['tax_amount'] ?? 0,
        $quotation['discount'] ?? 0,
        $quotation['discount_type'] ?? 'fixed',
        $quotation['total_amount'] ?? 0,
        $quotation['total_amount'] ?? 0, // amount_due = total_amount initially
        $quotation['notes'] ?? null,
        $user_id
    ]);

    $invoice_id = $pdo->lastInsertId();

    // Insert invoice items
    $stmt = $pdo->prepare("
        INSERT INTO invoice_items (
            invoice_id, description, quantity, unit_price, tax_rate, amount
        ) VALUES (
            ?, ?, ?, ?, ?, ?
        )
    ");

    foreach ($items as $item) {
        $stmt->execute([
            $invoice_id,
            $item['description'],
            $item['quantity'],
            $item['unit_price'],
            $item['tax_rate'] ?? 0,
            $item['amount'] ?? ($item['quantity'] * $item['unit_price'])
        ]);
    }

    // Update quotation status to 'accepted' (optional)
    $stmt = $pdo->prepare("
        UPDATE quotations 
        SET status = 'accepted', updated_at = NOW() 
        WHERE id = ? AND tenant_id = ?
    ");
    $stmt->execute([$quotation_id, $tenant_id]);

    // Log the conversion (optional - if you have an activity log table)
    /*
    $stmt = $pdo->prepare("
        INSERT INTO activity_log (tenant_id, user_id, action, description, created_at)
        VALUES (?, ?, 'convert_quotation', ?, NOW())
    ");
    $description = "Converted quotation {$quotation['quotation_number']} to invoice {$invoice_number}";
    $stmt->execute([$tenant_id, $user_id, $description]);
    */

    $pdo->commit();

    EntitlementService::incrementUsage($tenant_id, 'invoices', 1);

    echo json_encode([
        'success' => true,
        'message' => 'Quotation converted to invoice successfully',
        'invoice_id' => $invoice_id,
        'invoice_number' => $invoice_number,
        'quotation_id' => $quotation_id,
        'quotation_number' => $quotation['quotation_number']
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Convert to invoice error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>