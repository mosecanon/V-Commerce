<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';
require_once '../../vpay/core/VpayIntent.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $intent_reference = $data['intent_reference'] ?? null;
    $mpesa_code = $data['mpesa_code'] ?? null;
    
    if (!$intent_reference || !$mpesa_code) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }
    
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    $location_id = $_SESSION['location_id'] ?? 1;
    $user_id = $_SESSION['user_id'] ?? 1;
    
    $vpay = new \Vpay\Core\VpayIntent($tenant_id, $location_id, $user_id);
    $result = $vpay->recordExternalMpesa($intent_reference, $mpesa_code);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}