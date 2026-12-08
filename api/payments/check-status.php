<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Simple authentication check
    if (!isset($_SESSION['tenant_id'])) {
        throw new Exception('Authentication required');
    }
    
    $intentRef = $_GET['intent_ref'] ?? null;
    if (!$intentRef) {
        throw new Exception('Missing intent reference');
    }
    
    $tenantId = $_SESSION['tenant_id'];
    
    // Get intent status
    $stmt = $pdo->prepare("
        SELECT pi.*, p.id as payment_id, p.payment_status
        FROM payment_intents pi
        LEFT JOIN payments p ON pi.order_no = p.order_no AND pi.tenant_id = p.tenant_id
        WHERE pi.intent_reference = ? AND pi.tenant_id = ?
    ");
    $stmt->execute([$intentRef, $tenantId]);
    $intent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$intent) {
        throw new Exception('Payment intent not found');
    }
    
    $response = [
        'intent_reference' => $intent['intent_reference'],
        'order_no' => $intent['order_no'],
        'status' => $intent['status'],
        'payment_method' => $intent['payment_method']
    ];
    
    // If completed, add receipt URL
    if ($intent['status'] === 'completed' || $intent['payment_status'] === 'success') {
        $response['receipt_url'] = "receipt.php?order_no=" . urlencode($intent['order_no']);
        
        // Add payment details if available
        if ($intent['payment_id']) {
            $paymentStmt = $pdo->prepare("
                SELECT method, reference, created_at 
                FROM payments WHERE id = ?
            ");
            $paymentStmt->execute([$intent['payment_id']]);
            $payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($payment) {
                $response['payment'] = $payment;
            }
        }
    }
    
    // Add error if failed
    if ($intent['status'] === 'failed') {
        $metadata = $intent['metadata'] ? json_decode($intent['metadata'], true) : [];
        if (isset($metadata['error'])) {
            $response['error'] = $metadata['error'];
        }
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}