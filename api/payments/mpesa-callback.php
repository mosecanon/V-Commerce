<?php
/**
 * M-Pesa webhook endpoint (STK Push callbacks + C2B PayBill/Till payments).
 *
 * URL registered with Safaricom per tenant:
 *   https://your-domain/api/payments/mpesa-callback.php?t=<tenant callback token>
 * The ?t= token (sha-256 hashed at rest) identifies and authenticates the
 * tenant; without it the tenant is resolved by shortcode / checkout id.
 * Every callback is recorded in mpesa_transactions (unique receipt = dedupe)
 * and auto-matched to a payment intent, POS order, or CRM invoice where possible.
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/MpesaVault.php';

header('Content-Type: application/json');

// Real payload from Safaricom (never override this with sample data).
$rawData = file_get_contents('php://input');
$callback = json_decode($rawData, true);
if (!is_array($callback)) $callback = [];

$requestIp = $_SERVER['REMOTE_ADDR'] ?? null;

// Resolve tenant by callback token (?t=...) when present.
$tenantByToken = null;
$tokenParam = trim((string)($_GET['t'] ?? ''));
if ($tokenParam !== '') {
    try {
        $tkStmt = $pdo->prepare("SELECT id FROM tenants WHERE mpesa_callback_token_hash = ? LIMIT 1");
        $tkStmt->execute([MpesaVault::hashCallbackToken($tokenParam)]);
        $tenantByToken = $tkStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$tenantByToken) {
            http_response_code(403);
            echo json_encode(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback token']);
            exit;
        }
    } catch (Throwable $e) {
        $tenantByToken = null;
    }
}

// Resolve tenant by BusinessShortCode (C2B) as a fallback.
function resolveTenantByShortcode($pdo, $shortcode) {
    $shortcode = trim((string)$shortcode);
    if ($shortcode === '') return null;
    $stmt = $pdo->prepare("
        SELECT id FROM tenants
        WHERE mpesa_shortcode = ? OR mpesa_till_number = ? OR daraja_shortcode = ?
        ORDER BY mpesa_enabled DESC, id ASC LIMIT 1
    ");
    $stmt->execute([$shortcode, $shortcode, $shortcode]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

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
                if ($updateTransaction->rowCount() === 0) {
                    // No row yet (e.g. STK initiated outside initiate-stk.php): record it now.
                    $insTx = $pdo->prepare("
                        INSERT IGNORE INTO mpesa_transactions
                        (tenant_id, order_no, transaction_type, amount, phone_number, checkout_request_id, merchant_request_id, mpesa_receipt, transaction_date, matched_type, matched_id, source, status, raw_response, created_at)
                        VALUES (?, ?, 'stk_push', ?, ?, ?, ?, ?, ?, 'payment_intent', ?, 'stk_callback', 'completed', ?, NOW())
                    ");
                    $insTx->execute([$tenantId, $orderNo, $transactionAmount, $phoneNumber, $checkoutRequestId, $merchantRequestId ?? '', $mpesaReceipt, $transactionDate ?: null, $paymentIntent['id'] ?? null, json_encode($stkCallback)]);
                }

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
                
                // Update mpesa_transactions with detailed error (store the full payload)
                $failedPayload = json_encode($stkCallback + ['_error_message' => $errorMessage, '_callback_time' => date('Y-m-d H:i:s')]);
                $updateTransaction = $pdo->prepare("
                    UPDATE mpesa_transactions
                    SET status = 'failed', raw_response = ?, updated_at = NOW()
                    WHERE checkout_request_id = ? AND tenant_id = ?
                ");
                $updateTransaction->execute([$failedPayload, $checkoutRequestId, $tenantId]);
                if ($updateTransaction->rowCount() === 0) {
                    $insFail = $pdo->prepare("
                        INSERT IGNORE INTO mpesa_transactions
                        (tenant_id, order_no, transaction_type, amount, phone_number, checkout_request_id, merchant_request_id, source, status, raw_response, created_at)
                        VALUES (?, ?, 'stk_push', ?, ?, ?, ?, 'stk_callback', 'failed', ?, NOW())
                    ");
                    $insFail->execute([$tenantId, $orderNo, $amount, '', $checkoutRequestId, $merchantRequestId ?? '', $failedPayload]);
                }
                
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
            } elseif ($tenantByToken) {
                // Record it anyway so staff can see/match it in M-Pesa Setup.
                $items = $stkCallback['CallbackMetadata']['Item'] ?? [];
                $meta = [];
                foreach ($items as $item) { $meta[$item['Name'] ?? ''] = $item['Value'] ?? null; }
                $insUnmatched = $pdo->prepare("
                    INSERT IGNORE INTO mpesa_transactions
                    (tenant_id, transaction_type, amount, phone_number, checkout_request_id, merchant_request_id, mpesa_receipt, transaction_date, source, status, raw_response, created_at)
                    VALUES (?, 'stk_push', ?, ?, ?, ?, ?, ?, 'stk_callback', ?, ?, NOW())
                ");
                $insUnmatched->execute([
                    (int)$tenantByToken['id'],
                    (float)($meta['Amount'] ?? 0),
                    (string)($meta['PhoneNumber'] ?? ''),
                    $checkoutRequestId,
                    $merchantRequestId ?? '',
                    (string)($meta['MpesaReceiptNumber'] ?? ''),
                    !empty($meta['TransactionDate']) ? formatMpesaDate((string)$meta['TransactionDate']) : null,
                    ((string)$resultCode === '0') ? 'completed' : 'failed',
                    json_encode($stkCallback),
                ]);
            }

            $response['ResultDesc'] = 'No matching transaction found';
        }
    } 
    
    // C2B (PayBill / Till) validation + confirmation callbacks.
    // Safaricom may call us twice for one payment (validation, then
    // confirmation): first sighting is recorded as 'pending', the second
    // sighting (or a confirmation carrying OrgAccountBalance) applies the
    // payment. Receipt numbers are unique, so retries are idempotent.
    elseif (isset($callback['TransactionType']) || isset($callback['TransID'])) {
        $transID       = trim((string)($callback['TransID'] ?? ''));
        $transAmount   = (float)($callback['TransAmount'] ?? 0);
        $billRefNumber = trim((string)($callback['BillRefNumber'] ?? ''));
        $businessCode  = trim((string)($callback['BusinessShortCode'] ?? ''));
        $msisdn        = trim((string)($callback['MSISDN'] ?? ''));
        $transTime     = !empty($callback['TransTime']) ? formatMpesaDate((string)$callback['TransTime']) : date('Y-m-d H:i:s');
        $isConfirmation = isset($callback['OrgAccountBalance']) && $callback['OrgAccountBalance'] !== '';

        $tenantRow = $tenantByToken ?: resolveTenantByShortcode($pdo, $businessCode);
        $response['ResultDesc'] = 'Accepted';

        if (!$tenantRow) {
            error_log("C2B callback with unknown shortcode {$businessCode} (TransID {$transID})");
        } elseif ($transID === '') {
            // Validation ping without a transaction id: accept and move on.
            $response['ResultDesc'] = 'Accepted';
        } else {
            $tenantId = (int)$tenantRow['id'];

            $seenStmt = $pdo->prepare("SELECT id, status FROM mpesa_transactions WHERE mpesa_receipt = ? LIMIT 1");
            $seenStmt->execute([$transID]);
            $seen = $seenStmt->fetch(PDO::FETCH_ASSOC);

            if ($seen && $seen['status'] === 'completed') {
                // Duplicate confirmation — already applied.
                $response['ResultDesc'] = 'Accepted';
            } elseif (!$seen && !$isConfirmation) {
                // First sighting = validation stage. Record as pending; the
                // confirmation call (or manual verification) completes it.
                $insPending = $pdo->prepare("
                    INSERT IGNORE INTO mpesa_transactions
                    (tenant_id, order_no, transaction_type, amount, phone_number, mpesa_receipt, transaction_date, business_shortcode, bill_ref_number, source, status, raw_response, created_at)
                    VALUES (?, ?, 'callback', ?, ?, ?, ?, ?, ?, 'c2b_callback', 'pending', ?, NOW())
                ");
                $insPending->execute([$tenantId, $billRefNumber, $transAmount, $msisdn, $transID, $transTime, $businessCode, $billRefNumber, json_encode($callback)]);
                error_log("C2B validation recorded pending: Tenant {$tenantId}, Ref {$billRefNumber}, Receipt {$transID}");
            } else {
                // Confirmation: apply the payment exactly once.
                $pdo->beginTransaction();
                try {
                    $matchedType = null;
                    $matchedId = null;
                    $appliedStatus = 'unverified';

                    // 1) CRM invoice matching (BillRefNumber = invoice number)
                    $invStmt = $pdo->prepare("SELECT * FROM invoices WHERE tenant_id = ? AND invoice_number = ? AND is_deleted = 0 LIMIT 1 FOR UPDATE");
                    $invStmt->execute([$tenantId, $billRefNumber]);
                    $inv = $invStmt->fetch(PDO::FETCH_ASSOC);

                    if ($inv) {
                        $totalAmt  = (float)($inv['total_amount'] ?? 0);
                        $curPaid   = (float)($inv['amount_paid'] ?: ($inv['paid_amount'] ?? 0));
                        $curBal    = max(0, $totalAmt - $curPaid);
                        $payAmount = min($transAmount, $curBal);

                        if ($payAmount > 0) {
                            $newPaid = $curPaid + $payAmount;
                            $newBal  = max(0, $totalAmt - $newPaid);
                            $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                            $payUuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
                            $pdo->prepare("
                                INSERT INTO invoice_payments
                                (tenant_id, uuid, invoice_id, receipt_no, amount_paid, mode_of_payment, transaction_code, transaction_details, notes, extra_info, created_by, paid_at)
                                VALUES (?, ?, ?, ?, ?, 'M-Pesa', ?, ?, ?, ?, ?, ?)
                            ")->execute([
                                $tenantId, $payUuid, (int)$inv['id'], $receiptNo, $payAmount,
                                $transID, "Tx Code: {$transID}", 'Auto-verified via M-Pesa C2B webhook',
                                json_encode(['mode' => 'M-Pesa', 'transaction_code' => $transID, 'source' => 'mpesa_webhook', 'previous_balance' => $curBal, 'new_balance' => $newBal]),
                                (int)($inv['created_by'] ?? 0) ?: null, $transTime,
                            ]);
                            $pdo->prepare("
                                UPDATE invoices SET status = ?, paid_amount = ?, amount_paid = ?, amount_due = ?,
                                    remaining_balance = ?, mode_of_payment = 'M-Pesa', transaction_details = ?, updated_at = NOW()
                                WHERE id = ? AND tenant_id = ?
                            ")->execute([($newBal <= 0.001 ? 'paid' : 'partial'), $newPaid, $newPaid, $newBal, $newBal, $transID, (int)$inv['id'], $tenantId]);

                            $matchedType = 'invoice';
                            $matchedId = (int)$inv['id'];
                            $appliedStatus = 'completed';
                            error_log("C2B matched invoice {$inv['invoice_number']} (Tenant {$tenantId}, Receipt {$transID}, KES {$payAmount})");
                        }
                    }

                    // 2) POS order matching (BillRefNumber = order number)
                    if ($matchedType === null) {
                        $ordStmt = $pdo->prepare("SELECT id, total FROM orders WHERE tenant_id = ? AND order_no = ? AND status IN ('pending','processing') LIMIT 1 FOR UPDATE");
                        $ordStmt->execute([$tenantId, $billRefNumber]);
                        $order = $ordStmt->fetch(PDO::FETCH_ASSOC);
                        if ($order) {
                            $pdo->prepare("
                                INSERT INTO payments (tenant_id, order_no, amount, method, reference, transaction_id, payment_status, created_at)
                                VALUES (?, ?, ?, 'mpesa', ?, ?, 'success', NOW())
                            ")->execute([$tenantId, $billRefNumber, $transAmount, $transID, $transID]);
                            $paymentId = (int)$pdo->lastInsertId();
                            $pdo->prepare("UPDATE orders SET status = 'completed', paid_at = NOW(), payment_id = ? WHERE id = ? AND tenant_id = ?")
                                ->execute([$paymentId, (int)$order['id'], $tenantId]);
                            $matchedType = 'order';
                            $matchedId = (int)$order['id'];
                            $appliedStatus = 'completed';
                            error_log("C2B matched order {$billRefNumber} (Tenant {$tenantId}, Receipt {$transID})");
                        }
                    }

                    // 3) Record / complete the transaction row (unique receipt)
                    if ($seen) {
                        $pdo->prepare("
                            UPDATE mpesa_transactions
                            SET status = ?, matched_type = ?, matched_id = ?, amount = ?, phone_number = ?,
                                business_shortcode = ?, bill_ref_number = ?, source = 'c2b_callback', raw_response = ?, updated_at = NOW()
                            WHERE id = ?
                        ")->execute([$appliedStatus, $matchedType, $matchedId, $transAmount, $msisdn, $businessCode, $billRefNumber, json_encode($callback), (int)$seen['id']]);
                    } else {
                        $pdo->prepare("
                            INSERT IGNORE INTO mpesa_transactions
                            (tenant_id, order_no, transaction_type, amount, phone_number, mpesa_receipt, transaction_date, business_shortcode, bill_ref_number, matched_type, matched_id, source, status, raw_response, created_at)
                            VALUES (?, ?, 'callback', ?, ?, ?, ?, ?, ?, ?, ?, 'c2b_callback', ?, ?, NOW())
                        ")->execute([$tenantId, $billRefNumber, $transAmount, $msisdn, $transID, $transTime, $businessCode, $billRefNumber, $matchedType, $matchedId, $appliedStatus, json_encode($callback)]);
                    }

                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log("C2B confirmation failed (Tenant {$tenantId}, Receipt {$transID}): " . $e->getMessage());
                }
            }
        }
    }
    else {
        // Unknown callback format
        error_log("❓ Unknown callback format received: " . json_encode($callback));
        $response['ResultDesc'] = 'Unknown callback format';
    }
    
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { try { $pdo->rollBack(); } catch (Throwable $ignored) {} }
    // Log error but still return success to Safaricom (retries are deduped by receipt)
    error_log("M-Pesa callback error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    $response['ResultDesc'] = 'Error processing callback';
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