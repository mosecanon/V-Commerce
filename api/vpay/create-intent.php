<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';
require_once '../../vpay/core/VpayIntent.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $order_no = $data['order_no'] ?? null;
    $amount = $data['amount'] ?? null;
    $payment_method = $data['payment_method'] ?? null;
    
    if (!$order_no || !$amount || !$payment_method) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    $location_id = $_SESSION['location_id'] ?? 1;
    $user_id = $_SESSION['user_id'] ?? 1;
    
    $vpay = new \Vpay\Core\VpayIntent($tenant_id, $location_id, $user_id);
    $result = $vpay->createIntent($order_no, $amount, $payment_method);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}