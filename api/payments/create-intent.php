<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Check if user is logged in (simple session check)
    if (!isset($_SESSION['user_id'], $_SESSION['tenant_id'])) {
        throw new Exception('Authentication required. Please login.');
    }
    
    $data = json_decode(file_get_contents("php://input"), true);
    $orderNo = $data['order_no'] ?? null;
    $amount = $data['amount'] ?? null;
    $paymentMethod = $data['payment_method'] ?? null;
    
    if (!$orderNo || !$amount || !$paymentMethod) {
        throw new Exception('Missing required fields');
    }
    
    $tenantId = $_SESSION['tenant_id'];
    $userId = $_SESSION['user_id'];
    $locationId = $_SESSION['location_id'] ?? null;
    
    // Generate intent reference
    $intentReference = 'INT_' . time() . '_' . bin2hex(random_bytes(4));
    
    $stmt = $pdo->prepare("
        INSERT INTO payment_intents 
        (tenant_id, intent_reference, order_no, amount, payment_method, 
         status, initiated_by, location_id, created_at, expires_at)
        VALUES (?, ?, ?, ?, ?, 'created', ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))
    ");
    
    $stmt->execute([
        $tenantId, $intentReference, $orderNo, $amount, $paymentMethod,
        $userId, $locationId
    ]);
    
    echo json_encode([
        'success' => true,
        'intent_reference' => $intentReference,
        'message' => 'Payment intent created'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}