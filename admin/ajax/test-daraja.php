<?php
require_once '../../inc/auth.php';
require_once '../../inc/dbconn.php';
require_once '../../vpay/services/DarajaService.php';

header('Content-Type: application/json');

try {
    $action = $_POST['action'] ?? '';
    
    if ($action !== 'test_daraja') {
        throw new Exception('Invalid action');
    }
    
    $consumerKey = $_POST['consumer_key'] ?? '';
    $consumerSecret = $_POST['consumer_secret'] ?? '';
    $shortcode = $_POST['shortcode'] ?? '';
    $passkey = $_POST['passkey'] ?? '';
    $isLive = $_POST['is_live'] ?? '0';
    $tenantId = $_POST['tenant_id'] ?? null;
    
    // If testing for a specific tenant, update their credentials temporarily
    if ($tenantId) {
        // Store credentials in session for testing
        $_SESSION['test_credentials'] = [
            'daraja_consumer_key' => $consumerKey,
            'daraja_consumer_secret' => $consumerSecret,
            'daraja_shortcode' => $shortcode,
            'daraja_passkey' => $passkey,
            'is_daraja_live' => $isLive
        ];
    }
    
    // Create DarajaService with test credentials
    $daraja = new \Vpay\Services\DarajaService($tenantId);
    $result = $daraja->testCredentials();
    
    // Also get config source info
    $sourceInfo = $daraja->getConfigSource();
    
    echo json_encode(array_merge($result, $sourceInfo));
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Test failed: ' . $e->getMessage()
    ]);
}