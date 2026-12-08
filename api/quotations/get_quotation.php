<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$quotation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$quotation_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quotation ID required']);
    exit;
}

try {
    // Get quotation details
    $stmt = $pdo->prepare("
        SELECT q.*, 
               c.id as customer_id, 
               c.first_name, 
               c.last_name, 
               c.business_name,
               c.customer_type,
               c.customer_code
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        WHERE q.id = ? AND q.tenant_id = ?
    ");
    $stmt->execute([$quotation_id, $_SESSION['tenant_id']]);
    $quotation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$quotation) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quotation not found']);
        exit;
    }
    
    // Get quotation items
    $stmt = $pdo->prepare("
        SELECT * FROM quotation_items 
        WHERE quotation_id = ? 
        ORDER BY sort_order, id
    ");
    $stmt->execute([$quotation_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'quotation' => $quotation,
        'items' => $items
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>