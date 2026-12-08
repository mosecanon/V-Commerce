<?php
require_once '../../inc/dbconn.php';

// Set headers
header('Content-Type: application/json');
$userId   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
// Get raw POST data
$rawData = file_get_contents('php://input');
$rawData = '
{
            "Body": {
                "stkCallback": {
                    "MerchantRequestID": "d95d-49a2-9d76-ea0acf7ebd6b5343054",
                    "CheckoutRequestID": "ws_CO_07012026011428664741575274",
                    "ResultCode": 0,
                    "ResultDesc": "The service request is processed successfully.",
                    "CallbackMetadata": {
                        "Item": [
                            {
                                "Name": "Amount",
                                "Value": 1
                            },
                            {
                                "Name": "MpesaReceiptNumber",
                                "Value": "UA7PV2X7KP"
                            },
                            {
                                "Name": "TransactionDate",
                                "Value": 20260107005559
                            },
                            {
                                "Name": "PhoneNumber",
                                "Value": 254741575274
                            }
                        ]
                    }
                }
            }
        }
';

$callback = json_decode($rawData, true);

file_put_contents(
   'mpesa_callback.log',
    date('Y-m-d H:i:s') . " " . $rawData . PHP_EOL,
    FILE_APPEND
);

// Initialize response
$response = ['ResultCode' => 0, 'ResultDesc' => 'Success'];

try {
    // Check if this is an STK Push callback from Safaricom
    if (isset($callback['Body']['stkCallback'])) {
        $stkCallback = $callback['Body']['stkCallback'];
        $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? '';
        $resultCode = $stkCallback['ResultCode'] ?? '';
        $resultDesc = $stkCallback['ResultDesc'] ?? '';
        $merchantRequestId = $stkCallback['MerchantRequestID'] ?? '';
        
        // Log the callback details
        error_log("STK Callback Received: CheckoutID={$checkoutRequestId}, ResultCode={$resultCode}, Desc={$resultDesc}");
        
        // Find the payment intent by checkout request ID
        $stmt = $pdo->prepare("
            SELECT pi.*, t.name as tenant_name 
            FROM payment_intents pi
            JOIN tenants t ON pi.tenant_id = t.id
            WHERE pi.checkout_request_id = ? 
            AND pi.status IN ('pending', 'processing')
        ");
        $stmt->execute([$checkoutRequestId]);
        $paymentIntent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($paymentIntent) {
            $tenantId = $paymentIntent['tenant_id'];
            $orderNo = $paymentIntent['order_no'];
            $amount = $paymentIntent['amount'];
            
            // Convert resultCode to string for comparison if it's integer
            if (is_int($resultCode)) {
                $resultCodeStr = (string)$resultCode;
            } else {
                $resultCodeStr = $resultCode;
            }
            
            if ($resultCodeStr === '0') {
                // ✅ SUCCESS - Payment completed
                $items = $stkCallback['CallbackMetadata']['Item'] ?? [];
                $mpesaReceipt = '';
                $transactionAmount = 0;
                $phoneNumber = '';
                $transactionDate = '';
                
                foreach ($items as $item) {
                    if ($item['Name'] === 'MpesaReceiptNumber') {
                        $mpesaReceipt = $item['Value'] ?? '';
                    } elseif ($item['Name'] === 'Amount') {
                        $transactionAmount = $item['Value'] ?? 0;
                    } elseif ($item['Name'] === 'PhoneNumber') {
                        $phoneNumber = $item['Value'] ?? '';
                    } elseif ($item['Name'] === 'TransactionDate') {
                        $transactionDate = $item['Value'] ?? '';
                    }
                }
                
                // Format phone number (ensure it's in 254 format)
                if (!empty($phoneNumber)) {
                    $phoneNumber = formatPhoneNumberForDb($phoneNumber);
                }
                
                // Format transaction date (convert from integer to MySQL datetime)
                if (!empty($transactionDate) && is_numeric($transactionDate)) {
                    $transactionDate = formatMpesaDate($transactionDate);
                }
                
                // Verify amount matches (allow small differences)
                $amountDiff = abs($transactionAmount - $amount);
                if ($amountDiff > 1) {
                    // Log amount mismatch but still process
                    error_log("Amount mismatch for CheckoutID {$checkoutRequestId}: Expected {$amount}, received {$transactionAmount}");
                    
                    // Update payment intent with warning
                    $updateIntent = $pdo->prepare("
                        UPDATE payment_intents 
                        SET status = 'completed', 
                            metadata = JSON_SET(
                                COALESCE(metadata, '{}'), 
                                '$.mpesa_receipt', ?,
                                '$.phone_number', ?,
                                '$.transaction_date', ?,
                                '$.callback_time', NOW(),
                                '$.amount_mismatch', ?,
                                '$.expected_amount', ?,
                                '$.received_amount', ?
                            ),
                            updated_at = NOW()
                        WHERE checkout_request_id = ?
                    ");
                    $updateIntent->execute([
                        $mpesaReceipt, $phoneNumber, $transactionDate,
                        $amountDiff, $amount, $transactionAmount,
                        $checkoutRequestId
                    ]);
                }
                
                // Start transaction
                $pdo->beginTransaction();
                
                // 1. Update mpesa_transactions table
                $updateTransaction = $pdo->prepare("
                    UPDATE mpesa_transactions 
                    SET mpesa_receipt = ?, phone_number = ?, transaction_date = ?,
                        amount = ?, status = 'completed', raw_response = ?,
                        updated_at = NOW()
                    WHERE checkout_request_id = ? AND tenant_id = ?
                ");
                $updateTransaction->execute([
                    $mpesaReceipt, $phoneNumber, $transactionDate,
                    $transactionAmount, json_encode($stkCallback),
                    $checkoutRequestId, $tenantId
                ]);
                
                // 2. Update payment_intents table (if not already updated)
                if ($amountDiff <= 1) {
                    $updateIntent = $pdo->prepare("
                        UPDATE payment_intents 
                        SET status = 'completed', 
                            metadata = JSON_SET(
                                COALESCE(metadata, '{}'), 
                                '$.mpesa_receipt', ?,
                                '$.phone_number', ?,
                                '$.transaction_date', ?,
                                '$.callback_time', NOW()
                            ),
                            updated_at = NOW()
                        WHERE checkout_request_id = ?
                    ");
                    $updateIntent->execute([
                        $mpesaReceipt, $phoneNumber, $transactionDate,
                        $checkoutRequestId
                    ]);
                }
                
                // 3. Check if payment already recorded (idempotency)
                $checkPayment = $pdo->prepare("
                    SELECT id FROM payments 
                    WHERE order_no = ? AND tenant_id = ? AND method = 'mpesa'
                    AND reference = ?
                ");
                $checkPayment->execute([$orderNo, $tenantId, $mpesaReceipt]);
                
                if (!$checkPayment->fetch()) {
                    // 4. Record payment
                    $insertPayment = $pdo->prepare("
                        INSERT INTO payments 
                        (tenant_id, order_no, amount, cash_received, change_due, 
                         method, reference, transaction_id, payment_status, created_at)
                        VALUES (?, ?, ?, NULL, NULL, 'mpesa', ?, ?, 'success', NOW())
                    ");
                    $insertPayment->execute([
                        $tenantId, $orderNo, $transactionAmount, 
                        $mpesaReceipt, $mpesaReceipt
                    ]);
                    
                    $paymentId = $pdo->lastInsertId();
                    
                    // 5. Update order status
                    $updateOrder = $pdo->prepare("
                        UPDATE orders 
                        SET status = 'completed', paid_at = NOW(), 
                            payment_id = ?, updated_at = NOW()
                        WHERE order_no = ? AND tenant_id = ?
                        AND (status = 'pending' OR status = 'processing')
                    ");
                    $updateOrder->execute([$paymentId, $orderNo, $tenantId]);
                    
                    // 6. Update stock (if you have this logic)
                    $orderStmt = $pdo->prepare("
                        SELECT id, created_by FROM orders 
                        WHERE order_no = ? AND tenant_id = ? AND status = 'completed'
                    ");
                    $orderStmt->execute([$orderNo, $tenantId]);
                    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($order) {
                        // Get order items
                        $itemsStmt = $pdo->prepare("
                            SELECT product_id, SUM(quantity) AS total_qty 
                            FROM order_items 
                            WHERE order_id = ? 
                            GROUP BY product_id
                        ");
                        $itemsStmt->execute([$order['id']]);
                        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        $locationId = $paymentIntent['location_id'] ?? 1;
                        
                        foreach ($items as $item) {
                            $productId = $item['product_id'];
                            $quantity = $item['total_qty'];
                            
                            // Update stock
                            $updateStock = $pdo->prepare("
                                UPDATE product_stocks 
                                SET stock_out = stock_out + ?, 
                                    current_stock = current_stock - ?,
                                    updated_at = NOW()
                                WHERE tenant_id = ? AND location_id = ? AND product_id = ?
                            ");
                            $updateStock->execute([
                                $quantity, $quantity,
                                $tenantId, $locationId, $productId
                            ]);
                            
                            // Record stock movement
                            $stockStmt = $pdo->prepare("
                                SELECT current_stock FROM product_stocks 
                                WHERE tenant_id = ? AND location_id = ? AND product_id = ?
                            ");
                            $stockStmt->execute([$tenantId, $locationId, $productId]);
                            $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($stock) {
                                $insertMovement = $pdo->prepare("
                                    INSERT INTO pending_stock_movements 
                                    (tenant_id, product_id, location_id, movement_type, qty, 
                                     previous_stock, new_stock, reference, reference_id, 
                                     requested_by, status, updated_by, created_at)
                                    VALUES (?, ?, ?, 'sale', ?, ?, ?, ?, ?, ?, 'approved', ?, NOW())
                                ");
                                $insertMovement->execute([
                                    $tenantId,
                                    $productId,
                                    $locationId,
                                    $quantity,
                                    $stock['current_stock'] + $quantity,
                                    $stock['current_stock'],
                                    $orderNo,
                                    $order['id'],
                                    $order['created_by'],
                                    $order['created_by']
                                ]);
                            }
                        }
                    }
                }
                
                $pdo->commit();
                
                // Log success
                error_log("✅ STK Push SUCCESS: Order {$orderNo}, Receipt {$mpesaReceipt}, Amount: {$transactionAmount}");
                
                $response['ResultDesc'] = 'Payment processed successfully';
                
            } else {
                // ❌ FAILED - Payment failed
                // Map M-Pesa error codes to human-readable messages
                $errorMessages = [
                    1 => 'Insufficient funds',
                    1032 => 'Request cancelled by user',
                    1037 => 'Request timeout - User cannot be reached',
                    1014 => 'Invalid M-Pesa PIN',
                    2001 => 'Transaction declined by user',
                    2006 => 'Transaction failed',
                    2009 => 'Duplicate transaction',
                    2010 => 'Invalid account',
                    2011 => 'Invalid amount',
                    2012 => 'Invalid phone number',
                    2013 => 'Invalid transaction'
                ];
                
                $errorMessage = $errorMessages[$resultCode] ?? $resultDesc;
                
                // Update mpesa_transactions with detailed error
                $updateTransaction = $pdo->prepare("
                    UPDATE mpesa_transactions 
                    SET status = 'failed', 
                        raw_response = JSON_SET(
                            COALESCE(raw_response, '{}'), 
                            '$.error', ?,
                            '$.result_code', ?,
                            '$.result_desc', ?,
                            '$.error_message', ?,
                            '$.callback_time', NOW()
                        ),
                        updated_at = NOW()
                    WHERE checkout_request_id = ? AND tenant_id = ?
                ");
                $updateTransaction->execute([
                    $resultDesc, $resultCode, $resultDesc, $errorMessage,
                    $checkoutRequestId, $tenantId
                ]);
                
                // Update payment_intents
                $updateIntent = $pdo->prepare("
                    UPDATE payment_intents 
                    SET status = 'failed', 
                        metadata = JSON_SET(
                            COALESCE(metadata, '{}'), 
                            '$.error', ?,
                            '$.result_code', ?,
                            '$.result_desc', ?,
                            '$.error_message', ?,
                            '$.callback_time', NOW()
                        ),
                        updated_at = NOW()
                    WHERE checkout_request_id = ?
                ");
                $updateIntent->execute([
                    $resultDesc, $resultCode, $resultDesc, $errorMessage,
                    $checkoutRequestId
                ]);
                
                // Log failure with details
                error_log("❌ STK Push FAILED: Order {$orderNo}, ResultCode: {$resultCode}, Error: {$errorMessage}");
                
                // Also update order status if it's still pending
                $updateOrderStatus = $pdo->prepare("
                    UPDATE orders 
                    SET status = 'cancelled', 
                        notes = CONCAT(COALESCE(notes, ''), ' M-Pesa payment failed: ', ?),
                        updated_at = NOW()
                    WHERE order_no = ? AND tenant_id = ? 
                    AND status IN ('pending', 'processing')
                ");
                $updateOrderStatus->execute([$errorMessage, $orderNo, $tenantId]);
                
                $response['ResultDesc'] = 'Payment failed: ' . $errorMessage;
            }
        } else {
            // No matching payment intent found
            error_log("⚠️ No payment intent found for checkout_request_id: {$checkoutRequestId}");
            
            // Check if transaction already processed
            $checkProcessed = $pdo->prepare("
                SELECT status FROM mpesa_transactions 
                WHERE checkout_request_id = ? LIMIT 1
            ");
            $checkProcessed->execute([$checkoutRequestId]);
            $existing = $checkProcessed->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                error_log("ℹ️ Transaction already processed with status: " . $existing['status']);
            }
            
            $response['ResultDesc'] = 'No matching transaction found';
        }
    } 
    
    // Handle C2B validation/confirmation (for backward compatibility)
    elseif (isset($callback['TransactionType'])) {
        // This is a C2B (Customer to Business) callback
        // Handle paybill/till payments directly to merchant
        
        $transactionType = $callback['TransactionType'] ?? '';
        $transID = $callback['TransID'] ?? '';
        $transAmount = $callback['TransAmount'] ?? 0;
        $billRefNumber = $callback['BillRefNumber'] ?? '';
        $msisdn = $callback['MSISDN'] ?? '';
        $resultCode = $callback['ResultCode'] ?? 0;
        
        // For C2B validation (when customer initiates payment)
        if ($transactionType === 'Pay Bill' || $transactionType === 'Buy Goods and Services') {
            
            if ($resultCode === 0) {
                // C2B Confirmation - Payment successful
                if (!empty($billRefNumber)) {
                    // Try to match with an order
                    $stmt = $pdo->prepare("
                        SELECT id, tenant_id, total 
                        FROM orders 
                        WHERE order_no = ? AND status = 'pending'
                        LIMIT 1
                    ");
                    $stmt->execute([$billRefNumber]);
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($order) {
                        $pdo->beginTransaction();
                        
                        // Record C2B transaction
                        $insertC2B = $pdo->prepare("
                            INSERT INTO mpesa_transactions 
                            (tenant_id, order_no, transaction_type, amount, mpesa_receipt, 
                             phone_number, transaction_date, status, raw_response, created_at)
                            VALUES (?, ?, 'c2b', ?, ?, ?, NOW(), 'completed', ?, NOW())
                        ");
                        $insertC2B->execute([
                            $order['tenant_id'], $billRefNumber, $transAmount, $transID,
                            $msisdn, json_encode($callback)
                        ]);
                        
                        // Record payment
                        $insertPayment = $pdo->prepare("
                            INSERT INTO payments 
                            (tenant_id, order_no, amount, method, reference, 
                             transaction_id, payment_status, created_at)
                            VALUES (?, ?, ?, 'mpesa', ?, ?, 'success', NOW())
                        ");
                        $insertPayment->execute([
                            $order['tenant_id'], $billRefNumber, $transAmount,
                            $transID, $transID
                        ]);
                        
                        // Update order
                        $updateOrder = $pdo->prepare("
                            UPDATE orders 
                            SET status = 'completed', paid_at = NOW() 
                            WHERE id = ?
                        ");
                        $updateOrder->execute([$order['id']]);
                        
                        $pdo->commit();
                        
                        error_log("✅ C2B payment processed: Order {$billRefNumber}, Receipt {$transID}");
                    }
                }
            } else {
                // C2B payment failed
                error_log("❌ C2B payment failed: TransactionID {$transID}, ResultCode {$resultCode}");
            }
        }
    } 
    else {
        // Unknown callback format
        error_log("❓ Unknown callback format received: " . json_encode($callback));
        $response['ResultDesc'] = 'Unknown callback format';
    }
    
} catch (Exception $e) {
    // Log error but still return success to Safaricom
    error_log("🚨 M-Pesa callback error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    $response['ResultDesc'] = 'Error processing callback: ' . $e->getMessage();
}

// Always return success to Safaricom (this is important!)
echo json_encode($response);

/**
 * Helper function to format phone number for database
 */
function formatPhoneNumberForDb($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    
    if (strlen($phone) === 9 && substr($phone, 0, 1) === '7') {
        return '254' . $phone;
    } elseif (strlen($phone) === 10 && substr($phone, 0, 2) === '07') {
        return '254' . substr($phone, 1);
    } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
        return $phone;
    }
    
    return $phone;
}

/**
 * Helper function to format M-Pesa date (YYYYMMDDHHmmss) to MySQL datetime
 */
function formatMpesaDate($mpesaDate) {
    if (empty($mpesaDate) || !is_numeric($mpesaDate)) {
        return date('Y-m-d H:i:s');
    }
    
    $dateStr = (string)$mpesaDate;
    if (strlen($dateStr) === 14) {
        $year = substr($dateStr, 0, 4);
        $month = substr($dateStr, 4, 2);
        $day = substr($dateStr, 6, 2);
        $hour = substr($dateStr, 8, 2);
        $minute = substr($dateStr, 10, 2);
        $second = substr($dateStr, 12, 2);
        
        return "{$year}-{$month}-{$day} {$hour}:{$minute}:{$second}";
    }
    
    return date('Y-m-d H:i:s');
}