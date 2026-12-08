<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';

header('Content-Type: application/json');
try {
    $intent_ref = $_GET['intent_ref'] ?? null;
    
    if (!$intent_ref) {
        echo json_encode(['status' => 'error', 'error' => 'Missing intent reference']);
        exit;
    }
    
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    
    $stmt = $pdo->prepare("
        SELECT 
            status,
            payment_method,
            mode,
            external_reference,
            mpesa_receipt,
            metadata
        FROM payment_intents 
        WHERE intent_reference = ? AND tenant_id = ?
    ");
    $stmt->execute([$intent_ref, $tenant_id]);
    $intent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$intent) {
        echo json_encode(['status' => 'error', 'error' => 'Intent not found']);
        exit;
    }
    
    $response = [
        'status' => $intent['status'],
        'payment_method' => $intent['payment_method'],
        'mode' => $intent['mode']
    ];
    
    // If completed, get receipt URL
    if ($intent['status'] === 'completed') {
        // Get order number from metadata or separate query
        $orderStmt = $pdo->prepare("
            SELECT order_no FROM payment_intents 
            WHERE intent_reference = ? AND tenant_id = ?
        ");
        $orderStmt->execute([$intent_ref, $tenant_id]);
        $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            $response['receipt_url'] = "receipt.php?order_no=" . urlencode($order['order_no']);
        }
    }
    
    // If failed, get error from metadata
    if ($intent['status'] === 'failed' && $intent['metadata']) {
        $metadata = json_decode($intent['metadata'], true);
        if (isset($metadata['error'])) {
            $response['error'] = $metadata['error'];
        }
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'error' => 'Server error: ' . $e->getMessage()]);
}