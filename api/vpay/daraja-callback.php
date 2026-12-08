<?php
require_once '../../inc/dbconn.php';
require_once '../../vpay/core/VpayConfig.php';
require_once '../../vpay/core/VpayIntent.php';
require_once '../../vpay/services/DarajaService.php';

// Daraja STK Push callback endpoint
$callback_data = json_decode(file_get_contents('php://input'), true);

file_put_contents('daraja_callback.log', date('Y-m-d H:i:s') . ' - ' . json_encode($callback_data) . "\n", FILE_APPEND);

if (isset($callback_data['Body']['stkCallback'])) {
    $callback = $callback_data['Body']['stkCallback'];
    $checkout_request_id = $callback['CheckoutRequestID'] ?? '';
    $result_code = $callback['ResultCode'] ?? '';
    $result_desc = $callback['ResultDesc'] ?? '';
    
    if ($result_code === '0') {
        // Success - extract M-Pesa receipt
        $callback_metadata = $callback['CallbackMetadata']['Item'] ?? [];
        $mpesa_receipt = '';
        $amount = 0;
        $phone = '';
        
        foreach ($callback_metadata as $item) {
            if ($item['Name'] === 'MpesaReceiptNumber') {
                $mpesa_receipt = $item['Value'] ?? '';
            } elseif ($item['Name'] === 'Amount') {
                $amount = $item['Value'] ?? 0;
            } elseif ($item['Name'] === 'PhoneNumber') {
                $phone = $item['Value'] ?? '';
            }
        }
        
        // Find intent by checkout_request_id
        global $pdo;
        $stmt = $pdo->prepare("
            SELECT pi.*, t.tenant_id 
            FROM payment_intents pi
            INNER JOIN tenants t ON pi.tenant_id = t.id
            WHERE pi.checkout_request_id = ?
        ");
        $stmt->execute([$checkout_request_id]);
        $intent = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if ($intent) {
            // Update intent with M-Pesa receipt
            $update = $pdo->prepare("
                UPDATE payment_intents 
                SET mpesa_receipt = ?, status = ?, updated_at = NOW()
                WHERE intent_reference = ?
            ");
            $update->execute([
                $mpesa_receipt,
                \Vpay\Core\VpayConfig::STATUS_PROCESSING,
                $intent['intent_reference']
            ]);
            
            // Verify the transaction
            $daraja = new \Vpay\Services\DarajaService($intent['tenant_id']);
            $verification = $daraja->verifyTransaction($checkout_request_id);
            
            if ($verification['success']) {
                // Complete the payment
                $vpay = new \Vpay\Core\VpayIntent(
                    $intent['tenant_id'],
                    $intent['location_id'],
                    $intent['initiated_by']
                );
                
                // Get ledger reference
                $ledger_stmt = $pdo->prepare("
                    SELECT ledger_reference FROM vpay_ledger 
                    WHERE intent_reference = ?
                ");
                $ledger_stmt->execute([$intent['intent_reference']]);
                $ledger = $ledger_stmt->fetch(\PDO::FETCH_ASSOC);
                
                if ($ledger) {
                    // Update ledger
                    $vpay->updateLedgerEntry(
                        $ledger['ledger_reference'],
                        \Vpay\Core\VpayConfig::LEDGER_CUSTOMER_DEBIT,
                        \Vpay\Core\VpayConfig::STATUS_COMPLETED,
                        [
                            'mpesa_receipt' => $mpesa_receipt,
                            'phone' => $phone,
                            'amount' => $amount
                        ]
                    );
                    
                    // Complete payment
                    $result = $vpay->completePayment($intent['intent_reference'], [
                        'type' => 'mpesa_managed',
                        'mpesa_receipt' => $mpesa_receipt,
                        'phone' => $phone
                    ]);
                    
                    if ($result['success']) {
                        // Send webhook notification if needed
                        http_response_code(200);
                        echo json_encode(['status' => 'success']);
                    }
                }
            }
        }
    } else {
        // Transaction failed
        // Update intent status to failed
        $stmt = $pdo->prepare("
            UPDATE payment_intents 
            SET status = ?, metadata = JSON_SET(COALESCE(metadata, '{}'), '$.error', ?)
            WHERE checkout_request_id = ?
        ");
        $stmt->execute([
            \Vpay\Core\VpayConfig::STATUS_FAILED,
            $result_desc,
            $checkout_request_id
        ]);
        
        http_response_code(200);
        echo json_encode(['status' => 'failed', 'reason' => $result_desc]);
    }
}

http_response_code(200);
echo json_encode(['status' => 'received']);