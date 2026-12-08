<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';
require_once '../../vpay/core/VpayIntent.php';
require_once '../../vpay/services/DarajaService.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $intent_reference = $data['intent_reference'] ?? null;
    $phone_number = $data['phone_number'] ?? null;
    
    if (!$intent_reference || !$phone_number) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    $location_id = $_SESSION['location_id'] ?? 1;
    $user_id = $_SESSION['user_id'] ?? 1;
    
    $vpay = new \Vpay\Core\VpayIntent($tenant_id, $location_id, $user_id);
    $result = $vpay->initiateMpesaPayment($intent_reference, $phone_number);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}