<?php
/**
 * Process Paystack Refund Automatically
 * Handles M-Pesa and card refunds via Paystack API
 * VPOS - Veen Africa
 */

require_once '../../inc/dbconn.php';
require_once '../payments/paystack_config.php';

header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$user_id = $_SESSION['uid'] ?? 0;

if (!$tenant_id || !$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $refund_id = $input['refund_id'] ?? 0;
    $password = trim($input['password'] ?? '');

    if (!$refund_id) {
        throw new Exception('Refund ID is required');
    }

    if (!$password) {
        throw new Exception('Password is required for authorization');
    }

    // Verify user password
    $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        throw new Exception('Incorrect password');
    }

    // Start transaction
    $pdo->beginTransaction();

    // Get refund details
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            p.transaction_id as payment_transaction_id,
            p.reference as payment_reference,
            p.method as payment_method,
            p.amount as payment_amount,
            o.order_no,
            t.email as tenant_email,
            t.currency
        FROM refunds r
        JOIN payments p ON r.payment_id = p.id
        JOIN orders o ON r.order_no = o.order_no
        JOIN tenants t ON r.tenant_id = t.id
        WHERE r.id = :refund_id 
          AND r.tenant_id = :tenant_id
          AND r.status = 'approved'
    ");
    $stmt->execute([
        'refund_id' => $refund_id,
        'tenant_id' => $tenant_id
    ]);

    $refund = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$refund) {
        throw new Exception('Refund not found or not approved');
    }

    // Check if payment method supports Paystack refund
    if (!in_array($refund['refund_method'], ['mpesa', 'paystack', 'card'])) {
        throw new Exception('This refund method does not support automatic processing. Please process manually.');
    }

    // Check if payment has Paystack transaction reference
    if (empty($refund['payment_transaction_id']) && empty($refund['payment_reference'])) {
        throw new Exception('Original payment does not have a Paystack transaction reference');
    }

    $transaction_ref = $refund['payment_transaction_id'] ?: $refund['payment_reference'];

    // Process refund via Paystack
    $paystackResponse = processPaystackRefund([
        'transaction_reference' => $transaction_ref,
        'amount' => $refund['refund_amount'],
        'currency' => $refund['currency'] ?? 'KES',
        'reason' => $refund['reason'],
        'merchant_note' => 'VPOS Refund #' . $refund['id']
    ]);

    if (!$paystackResponse['status']) {
        throw new Exception('Paystack refund failed: ' . $paystackResponse['message']);
    }

    $paystackData = $paystackResponse['data'];

    // Update refund record with Paystack details
    $updateStmt = $pdo->prepare("
        UPDATE refunds
        SET 
            status = 'completed',
            completed_at = NOW(),
            completed_by = :user_id,
            paystack_refund_id = :paystack_refund_id,
            paystack_status = :paystack_status,
            paystack_response = :paystack_response,
            auto_processed = 1
        WHERE id = :refund_id
    ");

    $updateStmt->execute([
        'user_id' => $user_id,
        'paystack_refund_id' => $paystackData['id'] ?? null,
        'paystack_status' => $paystackData['status'] ?? 'pending',
        'paystack_response' => json_encode($paystackData),
        'refund_id' => $refund_id
    ]);

    // Update payment record
    $paymentStmt = $pdo->prepare("
        UPDATE payments
        SET 
            refund_status = 'full',
            refund_id = :refund_id,
            refunded_at = NOW()
        WHERE id = :payment_id
    ");
    $paymentStmt->execute([
        'refund_id' => $refund_id,
        'payment_id' => $refund['payment_id']
    ]);

    // Update order status
    $orderStmt = $pdo->prepare("
        UPDATE orders
        SET status = 'cancelled'
        WHERE order_no = :order_no AND tenant_id = :tenant_id
    ");
    $orderStmt->execute([
        'order_no' => $refund['order_no'],
        'tenant_id' => $tenant_id
    ]);

    // Create refund payment record for audit trail
    $refundPaymentStmt = $pdo->prepare("
        INSERT INTO payments (
            tenant_id, order_no, amount, method, reference, 
            transaction_id, payment_status, is_refund, 
            original_payment_id, refund_id, created_at
        ) VALUES (
            :tenant_id, :order_no, :amount, :method, :reference,
            :transaction_id, 'success', 1,
            :original_payment_id, :refund_id, NOW()
        )
    ");

    $refundPaymentStmt->execute([
        'tenant_id' => $tenant_id,
        'order_no' => $refund['order_no'],
        'amount' => -$refund['refund_amount'], // Negative amount for refund
        'method' => $refund['refund_method'],
        'reference' => 'REFUND_' . $refund['id'],
        'transaction_id' => $paystackData['id'] ?? null,
        'original_payment_id' => $refund['payment_id'],
        'refund_id' => $refund_id
    ]);

    // Commit transaction
    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Refund processed successfully via Paystack',
        'data' => [
            'refund_id' => $refund_id,
            'paystack_refund_id' => $paystackData['id'] ?? null,
            'paystack_status' => $paystackData['status'] ?? 'pending',
            'amount' => $refund['refund_amount'],
            'currency' => $refund['currency'] ?? 'KES'
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

