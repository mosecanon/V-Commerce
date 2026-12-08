<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';
require_once '../../vpay/core/VpayIntent.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    $intent_reference = $data['intent_reference'] ?? null;
    
    if (!$intent_reference) {
        echo json_encode(['success' => false, 'error' => 'Missing intent reference']);
        exit;
    }
    
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    $location_id = $_SESSION['location_id'] ?? 1;
    $user_id = $_SESSION['user_id'] ?? 1;
    
    // Check if payment is already completed
    $checkStmt = $pdo->prepare("
        SELECT status, order_no FROM payment_intents 
        WHERE intent_reference = ? AND tenant_id = ?
    ");
    $checkStmt->execute([$intent_reference, $tenant_id]);
    $intent = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$intent) {
        echo json_encode(['success' => false, 'error' => 'Payment intent not found']);
        exit;
    }
    
    if ($intent['status'] === 'completed') {
        echo json_encode([
            'success' => true,
            'message' => 'Payment already completed',
            'receipt_url' => "receipt.php?order_no=" . urlencode($intent['order_no'])
        ]);
        exit;
    }
    
    // Manually complete the payment
    $vpay = new \Vpay\Core\VpayIntent($tenant_id, $location_id, $user_id);
    
    // This is a simplified completion - in reality you'd have more logic
    $result = $vpay->completePayment($intent_reference, [
        'type' => 'manual_completion'
    ]);
    
    if (!empty($result['success'])) {
        EntitlementService::incrementUsage($tenant_id, 'pos_transactions', 1);
    }

    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Completion failed: ' . $e->getMessage()]);
}