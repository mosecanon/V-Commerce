<?php
namespace Vpay\Core;

require_once '../../inc/dbconn.php';

class VpayIntent {
    private $pdo;
    private $tenant_id;
    private $location_id;
    private $user_id;
    
    public function __construct($tenant_id, $location_id, $user_id) {
        global $pdo;
        $this->pdo = $pdo;
        $this->tenant_id = $tenant_id;
        $this->location_id = $location_id;
        $this->user_id = $user_id;
    }
    
    /**
     * Create a new payment intent
     */
    public function createIntent($order_no, $amount, $payment_method): array {
        try {
            // Get tenant payment mode
            $tenant = $this->getTenantPaymentMode();
            $mode = $tenant['payment_mode'];
            
            // Validate order
            $order = $this->validateOrder($order_no, $amount);
            if (!$order['valid']) {
                return ['success' => false, 'error' => $order['error']];
            }
            
            // Generate references
            $intent_reference = VpayConfig::generateReference('INT');
            $ledger_reference = VpayConfig::generateLedgerReference();
            
            $this->pdo->beginTransaction();
            
            // Create payment intent
            $stmt = $this->pdo->prepare("
                INSERT INTO payment_intents 
                (tenant_id, intent_reference, order_no, amount, payment_method, mode, 
                 status, initiated_by, location_id, metadata, created_at, expires_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))
            ");
            
            $metadata = json_encode([
                'order_id' => $order['order_id'],
                'tenant_mode' => $mode,
                'created_by_user' => $this->user_id
            ]);
            
            $stmt->execute([
                $this->tenant_id,
                $intent_reference,
                $order_no,
                $amount,
                $payment_method,
                $mode,
                VpayConfig::STATUS_CREATED,
                $this->user_id,
                $this->location_id,
                $metadata
            ]);
            
            // Create initial ledger entry
            $this->createLedgerEntry($intent_reference, $ledger_reference, $payment_method, $mode, $amount);
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'intent_reference' => $intent_reference,
                'ledger_reference' => $ledger_reference,
                'mode' => $mode,
                'payment_method' => $payment_method,
                'amount' => $amount,
                'order_no' => $order_no
            ];
            
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => 'System error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Process cash payment
     */
    public function processCashPayment($intent_reference, $cash_received): array {
        try {
            $intent = $this->getIntent($intent_reference);
            if (!$intent) {
                return ['success' => false, 'error' => 'Payment intent not found'];
            }
            
            if ($intent['payment_method'] !== VpayConfig::METHOD_CASH) {
                return ['success' => false, 'error' => 'Invalid payment method for cash processing'];
            }
            
            if ($intent['status'] !== VpayConfig::STATUS_CREATED) {
                return ['success' => false, 'error' => 'Intent already processed'];
            }
            
            $amount = floatval($intent['amount']);
            $change_due = max(0, $cash_received - $amount);
            
            if ($cash_received < $amount) {
                return ['success' => false, 'error' => 'Cash received is less than order amount'];
            }
            
            $this->pdo->beginTransaction();
            
            // Update intent with cash details
            $stmt = $this->pdo->prepare("
                UPDATE payment_intents 
                SET status = ?, cash_received = ?, change_due = ?, updated_at = NOW()
                WHERE intent_reference = ? AND tenant_id = ?
            ");
            $stmt->execute([
                VpayConfig::STATUS_PENDING,
                $cash_received,
                $change_due,
                $intent_reference,
                $this->tenant_id
            ]);
            
            // Get ledger reference
            $ledger = $this->getLedgerByIntent($intent_reference);
            
            // Update ledger entry
            $this->updateLedgerEntry($ledger['ledger_reference'], VpayConfig::LEDGER_CASH_PAYMENT, VpayConfig::STATUS_COMPLETED, [
                'cash_received' => $cash_received,
                'change_due' => $change_due
            ]);
            
            // Complete the payment
            $result = $this->completePayment($intent_reference, [
                'type' => 'cash',
                'cash_received' => $cash_received,
                'change_due' => $change_due
            ]);
            
            $this->pdo->commit();
            
            return $result;
            
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Initiate M-Pesa STK Push (Managed mode)
     */
    public function initiateMpesaPayment($intent_reference, $phone_number): array {
        try {
            $intent = $this->getIntent($intent_reference);
            if (!$intent) {
                return ['success' => false, 'error' => 'Payment intent not found'];
            }
            
            if ($intent['payment_method'] !== VpayConfig::METHOD_MPESA) {
                return ['success' => false, 'error' => 'Invalid payment method'];
            }
            
            if ($intent['mode'] !== VpayConfig::MODE_MANAGED) {
                return ['success' => false, 'error' => 'M-Pesa STK Push only available in managed mode'];
            }
            
            // Validate phone number
            $phone = $this->formatPhoneNumber($phone_number);
            if (!$phone) {
                return ['success' => false, 'error' => 'Invalid phone number format'];
            }
            
            // Check if tenant has own Daraja credentials
            $tenant = $this->getTenantPaymentMode();
            $hasOwnCredentials = $this->tenantHasDarajaCredentials();
            
            // Update intent with phone number and credentials source
            $metadata = $intent['metadata'] ? json_decode($intent['metadata'], true) : [];
            $metadata['credentials_source'] = $hasOwnCredentials ? 'tenant' : 'vpay';
            $metadata['phone'] = $phone;
            
            $stmt = $this->pdo->prepare("
                UPDATE payment_intents 
                SET status = ?, phone_number = ?, metadata = ?, updated_at = NOW()
                WHERE intent_reference = ? AND tenant_id = ?
            ");
            $stmt->execute([
                VpayConfig::STATUS_PENDING,
                $phone,
                json_encode($metadata),
                $intent_reference,
                $this->tenant_id
            ]);
            
            // Initiate Daraja STK Push
            $daraja = new DarajaService($this->tenant_id);
            $result = $daraja->initiateSTKPush($intent_reference, $phone, $intent['amount']);
            
            if ($result['success']) {
                // Update intent with Daraja reference
                $update = $this->pdo->prepare("
                    UPDATE payment_intents 
                    SET daraja_checkout_id = ?, checkout_request_id = ?, 
                        metadata = JSON_SET(COALESCE(metadata, '{}'), '$.source', ?),
                        updated_at = NOW()
                    WHERE intent_reference = ?
                ");
                $update->execute([
                    $result['checkout_id'],
                    $result['checkout_request_id'],
                    $result['source'],
                    $intent_reference
                ]);
                
                return [
                    'success' => true,
                    'message' => 'STK Push sent successfully',
                    'checkout_request_id' => $result['checkout_request_id'],
                    'credentials_source' => $result['source']
                ];
            } else {
                // Mark intent as failed
                $this->updateIntentStatus($intent_reference, VpayConfig::STATUS_FAILED, $result['error']);
                return ['success' => false, 'error' => $result['error']];
            }
            
        } catch (\Exception $e) {
            return ['success' => false, 'error' => 'M-Pesa initiation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Check if tenant has own Daraja credentials
     */
    private function tenantHasDarajaCredentials(): bool {
        $stmt = $this->pdo->prepare("
            SELECT daraja_consumer_key, daraja_consumer_secret, daraja_tested
            FROM tenants 
            WHERE id = ? AND daraja_tested = 1
        ");
        $stmt->execute([$this->tenant_id]);
        $tenant = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if (!$tenant) {
            return false;
        }
        
        // Check if credentials are present and not empty
        $hasKey = !empty($tenant['daraja_consumer_key']);
        $hasSecret = !empty($tenant['daraja_consumer_secret']);
        $isTested = (bool)($tenant['daraja_tested'] ?? false);
        
        return $hasKey && $hasSecret && $isTested;
    }
        
    /**
     * Record external M-Pesa payment (Recorded mode)
     */
    public function recordExternalMpesa($intent_reference, $mpesa_code): array {
        try {
            $intent = $this->getIntent($intent_reference);
            if (!$intent) {
                return ['success' => false, 'error' => 'Payment intent not found'];
            }
            
            if ($intent['mode'] !== VpayConfig::MODE_RECORDED) {
                return ['success' => false, 'error' => 'External recording only available in recorded mode'];
            }
            
            // Validate M-Pesa code format
            if (!$this->validateMpesaCode($mpesa_code)) {
                return ['success' => false, 'error' => 'Invalid M-Pesa transaction code format'];
            }
            
            $this->pdo->beginTransaction();
            
            // Update intent with external reference
            $stmt = $this->pdo->prepare("
                UPDATE payment_intents 
                SET status = ?, external_reference = ?, mpesa_receipt = ?, updated_at = NOW()
                WHERE intent_reference = ? AND tenant_id = ?
            ");
            $stmt->execute([
                VpayConfig::STATUS_PENDING,
                $mpesa_code,
                $mpesa_code,
                $intent_reference,
                $this->tenant_id
            ]);
            
            // Get ledger reference
            $ledger = $this->getLedgerByIntent($intent_reference);
            
            // Update ledger entry for external recorded payment
            $this->updateLedgerEntry($ledger['ledger_reference'], VpayConfig::LEDGER_EXTERNAL_RECORDED, VpayConfig::STATUS_COMPLETED, [
                'mpesa_receipt' => $mpesa_code,
                'external_reference' => $mpesa_code
            ]);
            
            // Complete the payment
            $result = $this->completePayment($intent_reference, [
                'type' => 'external_mpesa',
                'mpesa_receipt' => $mpesa_code
            ]);
            
            $this->pdo->commit();
            
            return $result;
            
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Complete payment and update order
     */
    private function completePayment($intent_reference, $payment_details = []): array {
        try {
            $intent = $this->getIntent($intent_reference);
            if (!$intent) {
                return ['success' => false, 'error' => 'Intent not found'];
            }
            
            // Update intent to completed
            $stmt = $this->pdo->prepare("
                UPDATE payment_intents 
                SET status = ?, updated_at = NOW()
                WHERE intent_reference = ? AND tenant_id = ?
            ");
            $stmt->execute([
                VpayConfig::STATUS_COMPLETED,
                $intent_reference,
                $this->tenant_id
            ]);
            
            // Get ledger reference
            $ledger = $this->getLedgerByIntent($intent_reference);
            
            // Update stock (asynchronously for performance)
            $this->updateStockAsync($intent['order_no']);
            
            // Record in payments table for backward compatibility
            $payment_id = $this->recordLegacyPayment($intent, $ledger['ledger_reference'], $payment_details);
            
            // Mark order as paid
            $this->markOrderAsPaid($intent['order_no']);
            
            // For managed payments, trigger settlement
            if ($intent['mode'] === VpayConfig::MODE_MANAGED) {
                $this->triggerSettlement($intent, $ledger['ledger_reference']);
            }
            
            return [
                'success' => true,
                'intent_reference' => $intent_reference,
                'ledger_reference' => $ledger['ledger_reference'],
                'order_no' => $intent['order_no'],
                'payment_id' => $payment_id,
                'receipt_url' => "receipt.php?order_no=" . urlencode($intent['order_no'])
            ];
            
        } catch (\Exception $e) {
            return ['success' => false, 'error' => 'Payment completion failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get payment intent
     */
    private function getIntent($intent_reference): ?array {
        $stmt = $this->pdo->prepare("
            SELECT * FROM payment_intents 
            WHERE intent_reference = ? AND tenant_id = ?
        ");
        $stmt->execute([$intent_reference, $this->tenant_id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Get tenant payment mode
     */
    private function getTenantPaymentMode(): array {
        $stmt = $this->pdo->prepare("
            SELECT payment_mode, vpay_managed, settlement_profile 
            FROM tenants WHERE id = ?
        ");
        $stmt->execute([$this->tenant_id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: [
            'payment_mode' => VpayConfig::MODE_MANAGED,
            'vpay_managed' => true,
            'settlement_profile' => VpayConfig::SETTLEMENT_NEAR_INSTANT
        ];
    }
    
    /**
     * Validate order before payment
     */
    private function validateOrder($order_no, $amount): array {
        $stmt = $this->pdo->prepare("
            SELECT id, total, status, location_id 
            FROM orders 
            WHERE order_no = ? AND tenant_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$order_no, $this->tenant_id]);
        $order = $stmt->fetch(\PDO::FETCH_ASSOC);
        
        if (!$order) {
            return ['valid' => false, 'error' => 'Order not found'];
        }
        
        if ($order['status'] === 'paid' || $order['status'] === 'completed') {
            return ['valid' => false, 'error' => 'Order already paid'];
        }
        
        if (abs(floatval($order['total']) - floatval($amount)) > 0.01) {
            return ['valid' => false, 'error' => 'Amount mismatch with order total'];
        }
        
        // Check for existing payment intent for this order
        $check = $this->pdo->prepare("
            SELECT id FROM payment_intents 
            WHERE order_no = ? AND tenant_id = ? 
            AND status IN (?, ?, ?)
        ");
        $check->execute([
            $order_no,
            $this->tenant_id,
            VpayConfig::STATUS_PENDING,
            VpayConfig::STATUS_PROCESSING,
            VpayConfig::STATUS_COMPLETED
        ]);
        
        if ($check->fetch()) {
            return ['valid' => false, 'error' => 'Payment already in progress for this order'];
        }
        
        return [
            'valid' => true,
            'order_id' => $order['id'],
            'total' => $order['total']
        ];
    }
    
    /**
     * Create ledger entry
     */
    private function createLedgerEntry($intent_reference, $ledger_reference, $payment_method, $mode, $amount): bool {
        $entry_type = $payment_method === VpayConfig::METHOD_CASH 
            ? VpayConfig::LEDGER_CASH_PAYMENT
            : ($mode === VpayConfig::MODE_MANAGED 
                ? VpayConfig::LEDGER_CUSTOMER_DEBIT 
                : VpayConfig::LEDGER_EXTERNAL_RECORDED);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO vpay_ledger 
            (tenant_id, ledger_reference, intent_reference, entry_type, amount, 
             currency, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([
            $this->tenant_id,
            $ledger_reference,
            $intent_reference,
            $entry_type,
            $amount,
            'KES',
            'pending'
        ]);
    }
    
    /**
     * Update ledger entry
     */
    private function updateLedgerEntry($ledger_reference, $entry_type, $status, $metadata = []): bool {
        $stmt = $this->pdo->prepare("
            UPDATE vpay_ledger 
            SET entry_type = ?, status = ?, completed_at = NOW(), metadata = ?
            WHERE ledger_reference = ? AND tenant_id = ?
        ");
        
        return $stmt->execute([
            $entry_type,
            $status,
            json_encode($metadata),
            $ledger_reference,
            $this->tenant_id
        ]);
    }
    
    /**
     * Get ledger by intent reference
     */
    private function getLedgerByIntent($intent_reference): ?array {
        $stmt = $this->pdo->prepare("
            SELECT * FROM vpay_ledger 
            WHERE intent_reference = ? AND tenant_id = ?
        ");
        $stmt->execute([$intent_reference, $this->tenant_id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Format phone number for M-Pesa
     */
    private function formatPhoneNumber($phone): string {
        $phone = preg_replace('/\D/', '', $phone);
        
        if (strlen($phone) === 9 && substr($phone, 0, 1) === '7') {
            return '254' . $phone;
        } elseif (strlen($phone) === 10 && substr($phone, 0, 2) === '07') {
            return '254' . substr($phone, 1);
        } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return $phone;
        }
        
        return '';
    }
    
    /**
     * Validate M-Pesa code format
     */
    private function validateMpesaCode($code): bool {
        return preg_match('/^[A-Z0-9]{10}$/', $code) === 1;
    }
    
    /**
     * Update stock asynchronously (for performance with multiple 200+ cashiers)
     */
    private function updateStockAsync($order_no): void {
        try {
            $queueManager = new \Vpay\Queue\QueueManager();
            
            // Enqueue stock update job
            $jobId = $queueManager->enqueue('stock_update', [
                'order_no' => $order_no,
                'location_id' => $this->location_id,
                'intent_reference' => $this->current_intent_reference ?? ''
            ], $this->tenant_id, 0); // No delay
            
            if ($jobId) {
                error_log("Stock update job enqueued: {$jobId} for order: {$order_no}");
            } else {
                // Fallback to immediate processing if queue fails
                error_log("Queue failed, falling back to immediate stock update for order: {$order_no}");
                $this->updateStockImmediate($order_no);
            }
            
        } catch (\Exception $e) {
            // Critical: if queue fails, update immediately
            error_log("Queue system error: " . $e->getMessage());
            $this->updateStockImmediate($order_no);
        }
    }

    /**
     * Immediate stock update (fallback)
     */
    private function updateStockImmediate($order_no): void {
        try {
            $stockService = new \Vpay\Queue\StockService($this->tenant_id);
            $success = $stockService->updateStockFromOrder($order_no, $this->location_id);
            
            if (!$success) {
                error_log("Immediate stock update failed for order: {$order_no}");
                // Don't throw - payment is already recorded in ledger
            }
        } catch (\Exception $e) {
            error_log("Critical: Immediate stock update failed: " . $e->getMessage());
            // Log but don't fail payment - ledger is already updated
        }
    }

    /**
     * Complete stock update immediately (legacy compatibility)
     */
    private function updateStock($order_no): void {
        $this->updateStockImmediate($order_no);
    }
    
    /**
     * Record legacy payment for backward compatibility
     */
    private function recordLegacyPayment($intent, $ledger_reference, $payment_details): int {
        $method = $intent['payment_method'];
        $reference = '';
        
        if ($method === VpayConfig::METHOD_MPESA && $intent['mode'] === VpayConfig::MODE_MANAGED) {
            $reference = $intent['mpesa_receipt'] ?? '';
        } elseif ($method === VpayConfig::METHOD_MPESA && $intent['mode'] === VpayConfig::MODE_RECORDED) {
            $reference = $intent['external_reference'] ?? '';
        }
        
        $stmt = $this->pdo->prepare("
            INSERT INTO payments 
            (tenant_id, order_no, amount, cash_received, change_due, method, 
             reference, payment_status, intent_reference, ledger_reference, mode, 
             settlement_status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $this->tenant_id,
            $intent['order_no'],
            $intent['amount'],
            $intent['cash_received'] ?? null,
            $intent['change_due'] ?? null,
            $method,
            $reference,
            'success',
            $intent['intent_reference'],
            $ledger_reference,
            $intent['mode'],
            $intent['mode'] === VpayConfig::MODE_MANAGED ? 'pending' : 'settled'
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Mark order as paid
     */
    private function markOrderAsPaid($order_no): bool {
        $stmt = $this->pdo->prepare("
            UPDATE orders 
            SET status = 'completed', paid_at = NOW() 
            WHERE order_no = ? AND tenant_id = ?
        ");
        return $stmt->execute([$order_no, $this->tenant_id]);
    }
    
    /**
     * Trigger settlement for managed payments
     */
    private function triggerSettlement($intent, $ledger_reference): void {
        // Settlement engine would run asynchronously
        // This is a placeholder for the settlement logic
        if ($intent['mode'] === VpayConfig::MODE_MANAGED) {
            // Add to settlement queue
            $this->queueSettlement($intent, $ledger_reference);
        }
    }
    
    /**
     * Queue settlement for processing
     */
    private function queueSettlement($intent, $ledger_reference): void {
        // In production, add to a job queue
        // For now, we'll just record that settlement is pending
    }
    
    /**
     * Update intent status
     */
    private function updateIntentStatus($intent_reference, $status, $error = null): bool {
        $stmt = $this->pdo->prepare("
            UPDATE payment_intents 
            SET status = ?, metadata = JSON_SET(COALESCE(metadata, '{}'), '$.error', ?)
            WHERE intent_reference = ? AND tenant_id = ?
        ");
        return $stmt->execute([$status, $error, $intent_reference, $this->tenant_id]);
    }
}