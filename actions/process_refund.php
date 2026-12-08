<?php
require_once '../inc/dbconn.php';

try {
    $tenant_id = $_SESSION['tenant_id'] ?? null;
    $processed_by = $_SESSION['uid'] ?? null;

    $order_no = trim($_POST['order_no'] ?? '');
    $refund_amount = $_POST['refund_amount'] ?? null;
    $refund_method = $_POST['payment_method'] ?? null;
    $reason = trim($_POST['refund_reason'] ?? '');
    $transaction_id = trim($_POST['transaction_id'] ?? null);

    if (empty($tenant_id) || empty($order_no) || empty($refund_amount) || empty($refund_method)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }

    // --- Step 1: Verify payment exists ---
    $check = $pdo->prepare("
        SELECT id, amount, payment_status 
        FROM payments 
        WHERE order_no = :order_no AND tenant_id = :tenant_id
        LIMIT 1
    ");
    $check->execute([':order_no' => $order_no, ':tenant_id' => $tenant_id]);
    $payment = $check->fetch();

    if (!$payment) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid order number']);
        exit;
    }

    // --- Step 2: Prevent over-refund ---
    if ($refund_amount > $payment['amount']) {
        echo json_encode(['status' => 'error', 'message' => 'Refund amount cannot exceed original payment amount']);
        exit;
    }

    // --- Step 3: Prevent duplicate pending refund ---
    $dup = $pdo->prepare("
        SELECT COUNT(*) FROM refunds 
        WHERE order_no = :order_no AND tenant_id = :tenant_id AND status IN ('pending','approved')
    ");
    $dup->execute([':order_no' => $order_no, ':tenant_id' => $tenant_id]);
    $alreadyRefunded = $dup->fetchColumn();

    if ($alreadyRefunded > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Refund already requested or processed for this order']);
        exit;
    }

    // --- Step 4: Insert refund as PENDING ---
    $insert = $pdo->prepare("
        INSERT INTO refunds 
        (tenant_id, payment_id, order_no, refund_amount, refund_method, reason, processed_by, transaction_id, status)
        VALUES 
        (:tenant_id, :payment_id, :order_no, :refund_amount, :refund_method, :reason, :processed_by, :transaction_id, 'pending')
    ");

    $insert->execute([
        ':tenant_id' => $tenant_id,
        ':payment_id' => $payment['id'],
        ':order_no' => $order_no,
        ':refund_amount' => $refund_amount,
        ':refund_method' => $refund_method,
        ':reason' => $reason,
        ':processed_by' => $processed_by,
        ':transaction_id' => $transaction_id
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Refund request sent for approval']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
