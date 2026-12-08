<?php
if (php_sapi_name() !== 'cli') {
    $cronSecret = getenv('CRON_SECRET_KEY') ?: 'vcommerce_cron_sec_8f93';
    $authKey = $_GET['key'] ?? '';
    if (!hash_equals($cronSecret, $authKey)) {
        http_response_code(403);
        die("Access denied: Invalid cron authorization key.\n");
    }
}
require_once '../inc/dbconn.php';
require_once '../inc/MpesaService.php';

// Run this cron job every 5 minutes to verify pending transactions

try {
    // Get pending or unverified transactions older than 5 minutes
    $stmt = $pdo->prepare("
        SELECT mt.*, t.id as tenant_id, t.mpesa_consumer_key, 
               t.mpesa_consumer_secret, t.mpesa_shortcode, t.mpesa_passkey,
               t.mpesa_environment
        FROM mpesa_transactions mt
        JOIN tenants t ON mt.tenant_id = t.id
        WHERE mt.status IN ('unverified', 'pending')
        AND mt.created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        AND mt.verification_attempts < 3
        LIMIT 50
    ");
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($transactions as $transaction) {
        try {
            $tenantId = $transaction['tenant_id'];
            $mpesaReceipt = $transaction['mpesa_receipt'];
            
            // Initialize M-Pesa service for this tenant
            $mpesa = new MpesaService($tenantId);
            
            // Query transaction status
            $result = $mpesa->queryTransaction($mpesaReceipt);
            
            if (isset($result['ResultCode']) && $result['ResultCode'] === '0') {
                // Transaction verified successfully
                $transactionAmount = $result['Amount'] ?? 0;
                $originalAmount = $transaction['amount'];
                
                // Verify amount matches
                if (abs($transactionAmount - $originalAmount) <= 1) {
                    // Update transaction status
                    $updateStmt = $pdo->prepare("
                        UPDATE mpesa_transactions 
                        SET status = 'verified',
                            phone_number = ?,
                            transaction_date = ?,
                            raw_response = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $updateStmt->execute([
                        $result['PhoneNumber'] ?? '',
                        $result['TransactionDate'] ?? '',
                        json_encode($result),
                        $transaction['id']
                    ]);
                    
                    // Update payment status if it's pending_verification
                    $updatePayment = $pdo->prepare("
                        UPDATE payments 
                        SET payment_status = 'success',
                            updated_at = NOW()
                        WHERE reference = ? AND tenant_id = ? 
                        AND payment_status = 'pending_verification'
                    ");
                    $updatePayment->execute([$mpesaReceipt, $tenantId]);
                    
                    error_log("Auto-verified transaction: {$mpesaReceipt}");
                }
            } else {
                // Transaction still not found or failed
                // Increment verification attempts
                $updateAttempts = $pdo->prepare("
                    UPDATE mpesa_transactions 
                    SET verification_attempts = verification_attempts + 1,
                        last_verification_attempt = NOW(),
                        raw_response = ?
                    WHERE id = ?
                ");
                $updateAttempts->execute([
                    json_encode($result),
                    $transaction['id']
                ]);
                
                // If max attempts reached, mark as failed
                if ($transaction['verification_attempts'] + 1 >= 3) {
                    $updateStatus = $pdo->prepare("
                        UPDATE mpesa_transactions 
                        SET status = 'failed',
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $updateStatus->execute([$transaction['id']]);
                    
                    // Also update payment status
                    $updatePayment = $pdo->prepare("
                        UPDATE payments 
                        SET payment_status = 'failed',
                            updated_at = NOW()
                        WHERE reference = ? AND tenant_id = ?
                    ");
                    $updatePayment->execute([$mpesaReceipt, $tenantId]);
                    
                    error_log("Transaction failed after 3 attempts: {$mpesaReceipt}");
                }
            }
            
        } catch (Exception $e) {
            error_log("Error verifying transaction {$transaction['mpesa_receipt']}: " . $e->getMessage());
            continue;
        }
        
        // Small delay to avoid rate limiting
        usleep(100000); // 0.1 second
    }
    
    echo "Processed " . count($transactions) . " transactions\n";
    
} catch (Exception $e) {
    error_log("Cron job error: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}