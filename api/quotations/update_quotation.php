<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $quotation_id = intval($input['id']);
    
    // Check if quotation exists and belongs to tenant
    $stmt = $pdo->prepare("SELECT id FROM quotations WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$quotation_id, $_SESSION['tenant_id']]);
    if (!$stmt->fetch()) {
        throw new Exception('Quotation not found or access denied');
    }
    
    // Update quotation
    $stmt = $pdo->prepare("
        UPDATE quotations SET
            quotation_date = ?,
            valid_until = ?,
            payment_terms = ?,
            customer_id = ?,
            customer_name = ?,
            customer_email = ?,
            customer_phone = ?,
            subtotal = ?,
            tax_amount = ?,
            discount = ?,
            discount_type = ?,
            total_amount = ?,
            notes = ?,
            terms_conditions = ?,
            status = ?,
            updated_at = NOW()
        WHERE id = ? AND tenant_id = ?
    ");
    
    $stmt->execute([
        $input['quotation_date'],
        $input['valid_until'],
        $input['payment_terms'],
        $input['customer_id'] ?: null,
        $input['customer_name'],
        $input['customer_email'] ?: null,
        $input['customer_phone'] ?: null,
        $input['subtotal'],
        $input['tax_amount'],
        $input['discount'],
        $input['discount_type'],
        $input['total_amount'],
        $input['notes'] ?: null,
        $input['terms_conditions'],
        $input['status'],
        $quotation_id,
        $_SESSION['tenant_id']
    ]);
    
    // Delete existing items
    $stmt = $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?");
    $stmt->execute([$quotation_id]);
    
    // Insert new items
    if (!empty($input['items'])) {
        $stmt = $pdo->prepare("
            INSERT INTO quotation_items 
            (quotation_id, description, quantity, unit_price, tax_rate, tax_amount, amount, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($input['items'] as $index => $item) {
            $itemAmount = $item['quantity'] * $item['unit_price'];
            $itemTaxAmount = $itemAmount * ($item['tax_rate'] / 100);
            
            $stmt->execute([
                $quotation_id,
                $item['description'],
                $item['quantity'],
                $item['unit_price'],
                $item['tax_rate'],
                $itemTaxAmount,
                $itemAmount,
                $index
            ]);
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Quotation updated successfully',
        'quotation_id' => $quotation_id
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>