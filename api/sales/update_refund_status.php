<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'] ?? 0;
$status = $data['status'] ?? '';
$password = trim($data['password'] ?? '');
$user_id = $_SESSION['uid'] ?? 0;
$tenant_id = $_SESSION['tenant_id'] ?? 0;

if (!$id || !$status || ($status !== 'pending' && !$password)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

if (!in_array($status, ['approved', 'rejected', 'pending', 'completed'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
    exit;
}

try {
    // 🔹 Only check password if approving/rejecting/completing
    if ($status !== 'pending') {
        $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $userStmt->execute([$user_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Incorrect password']);
            exit;
        }
    }

    // 🔹 Fetch refund details with order info
    $stmt = $pdo->prepare("
        SELECT r.id, r.payment_id, r.refund_amount, r.refund_method,
               r.tenant_id, r.status as current_status, r.order_no
        FROM refunds r
        WHERE r.id = ? AND r.tenant_id = ?
        LIMIT 1
    ");
    $stmt->execute([$id, $tenant_id]);
    $refund = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$refund) {
        echo json_encode(['status' => 'error', 'message' => 'Refund not found']);
        exit;
    }

    // 🔹 Begin transaction
    $pdo->beginTransaction();

    // 🔹 Update refund status
    $updateFields = [];
    $updateParams = [
        'status' => $status,
        'id' => $id,
        'tenant_id' => $tenant_id
    ];

    if ($status === 'approved') {
        $updateFields[] = "approved_at = NOW()";
        $updateFields[] = "approved_by = :user_id";
        $updateParams['user_id'] = $user_id;
    } elseif ($status === 'completed') {
        $updateFields[] = "completed_at = NOW()";
        $updateFields[] = "completed_by = :user_id";
        $updateParams['user_id'] = $user_id;
    } elseif ($status === 'rejected') {
        $updateFields[] = "rejected_at = NOW()";
        $updateFields[] = "rejected_by = :user_id";
        $updateParams['user_id'] = $user_id;
    }

    $updateFieldsStr = !empty($updateFields) ? ', ' . implode(', ', $updateFields) : '';

    $update = $pdo->prepare("
        UPDATE refunds
        SET status = :status $updateFieldsStr
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $update->execute($updateParams);

    // 🔹 If completed, update payment and order status + create audit trail
    if ($status === 'completed') {
        // Update payment with full refund tracking
        $paymentUpdate = $pdo->prepare("
            UPDATE payments
            SET refunded_at = NOW(),
                refund_status = 'full',
                refund_id = :refund_id
            WHERE id = :payment_id
        ");
        $paymentUpdate->execute([
            'refund_id' => $id,
            'payment_id' => $refund['payment_id']
        ]);

        // Update order status to cancelled
        $orderUpdate = $pdo->prepare("
            UPDATE orders
            SET status = 'cancelled'
            WHERE order_no = :order_no AND tenant_id = :tenant_id
        ");
        $orderUpdate->execute([
            'order_no' => $refund['order_no'],
            'tenant_id' => $tenant_id
        ]);

        // Create refund payment record for audit trail
        $refundPaymentStmt = $pdo->prepare("
            INSERT INTO payments (
                tenant_id, order_no, amount, method, reference,
                payment_status, is_refund, original_payment_id,
                refund_id, created_at
            ) VALUES (
                :tenant_id, :order_no, :amount, :method, :reference,
                'success', 1, :original_payment_id, :refund_id, NOW()
            )
        ");

        $refundPaymentStmt->execute([
            'tenant_id' => $tenant_id,
            'order_no' => $refund['order_no'],
            'amount' => -$refund['refund_amount'], // Negative for refund
            'method' => $refund['refund_method'],
            'reference' => 'REFUND_' . $id,
            'original_payment_id' => $refund['payment_id'],
            'refund_id' => $id
        ]);
    }

    // 🔹 If undo (set to pending), clear approval/rejection timestamps
    if ($status === 'pending') {
        $clearUpdate = $pdo->prepare("
            UPDATE refunds
            SET approved_at = NULL,
                approved_by = NULL,
                rejected_at = NULL,
                rejected_by = NULL,
                completed_at = NULL,
                completed_by = NULL
            WHERE id = :id AND tenant_id = :tenant_id
        ");
        $clearUpdate->execute(['id' => $id, 'tenant_id' => $tenant_id]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Refund status updated successfully']);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

