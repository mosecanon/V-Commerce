<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/MpesaService.php'; 

header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Simple authentication check
    if (!isset($_SESSION['user_id'], $_SESSION['tenant_id'])) {
        throw new Exception('Authentication required');
    }
    
    $data = json_decode(file_get_contents("php://input"), true);
    $intentReference = $data['intent_reference'] ?? null;
    $phoneNumber = $data['phone_number'] ?? null;
    $amount = $data['amount'] ?? null;
    
    if (!$intentReference || !$phoneNumber || !$amount) {
        throw new Exception('Missing required fields');
    }
    
    $tenantId = $_SESSION['tenant_id'];
    
    // Get intent
    $stmt = $pdo->prepare("
        SELECT * FROM payment_intents 
        WHERE intent_reference = ? AND tenant_id = ? AND status = 'created'
    ");
    $stmt->execute([$intentReference, $tenantId]);
    $intent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$intent) {
        throw new Exception('Invalid payment intent');
    }
    
    // Check if tenant has M-Pesa enabled
    $tenantStmt = $pdo->prepare("
        SELECT mpesa_enabled, mpesa_tested 
        FROM tenants WHERE id = ?
    ");
    $tenantStmt->execute([$tenantId]);
    $tenant = $tenantStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tenant || !$tenant['mpesa_enabled'] || !$tenant['mpesa_tested']) {
        throw new Exception('M-Pesa is not configured or enabled for this tenant');
    }
    
    // Initiate STK Push
    $mpesa = new MpesaService($tenantId);
    $result = $mpesa->initiateSTKPush($phoneNumber, $amount, $intentReference, 'POS Payment');
    
    if ($result['success']) {
        // Update intent
        $update = $pdo->prepare("
            UPDATE payment_intents 
            SET status = 'pending', 
                phone_number = ?,
                checkout_request_id = ?,
                metadata = JSON_SET(COALESCE(metadata, '{}'), '$.merchant_request_id', ?)
            WHERE intent_reference = ?
        ");
        $update->execute([
            $phoneNumber,
            $result['checkout_request_id'],
            $result['merchant_request_id'],
            $intentReference
        ]);
        
        // Record in mpesa_transactions
        $stmt = $pdo->prepare("
            INSERT INTO mpesa_transactions 
            (tenant_id, order_no, transaction_type, amount, phone_number, 
             checkout_request_id, merchant_request_id, status, created_at)
            VALUES (?, ?, 'stk_push', ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([
            $tenantId, $intent['order_no'], $amount, $phoneNumber,
            $result['checkout_request_id'], $result['merchant_request_id']
        ]);
        
        echo json_encode([
            'success' => true,
            'checkout_request_id' => $result['checkout_request_id'],
            'customer_message' => $result['customer_message']
        ]);
    } else {
        // Update intent as failed
        $pdo->prepare("UPDATE payment_intents SET status = 'failed' WHERE intent_reference = ?")
            ->execute([$intentReference]);
        
        throw new Exception($result['error']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}