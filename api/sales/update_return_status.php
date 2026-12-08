<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('approve_returns');
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'] ?? 0;
$status = $data['status'] ?? '';
$password = trim($data['password'] ?? '');
$user_id = (int)($_SESSION['uid'] ?? 0);
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);

if (!$id || !$status || ($status !== 'pending' && !$password)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

if (!in_array($status, ['approved', 'rejected', 'pending'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
    exit;
}

try {
    // 🔹 Only check password if approving/rejecting
    if ($status !== 'pending') {
        $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $userStmt->execute([$user_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Incorrect password']);
            exit;
        }
    }

    // 🔹 Fetch return details
    $stmt = $pdo->prepare("
        SELECT product_id, location_id, return_qty, tenant_id
        FROM returns
        WHERE id = ? AND tenant_id = ?
        LIMIT 1
    ");
    $stmt->execute([$id, $tenant_id]);
    $return = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$return) {
        echo json_encode(['status' => 'error', 'message' => 'Return not found']);
        exit;
    }

    // 🔹 Begin transaction
    $pdo->beginTransaction();

    // 🔹 Update return status
    $update = $pdo->prepare("
        UPDATE returns
        SET status = :status,
            approved_at = CASE WHEN :status = 'approved' THEN NOW() ELSE approved_at END,
            approved_by = CASE WHEN :status = 'approved' THEN :user_id ELSE approved_by END
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $update->execute([
        'status' => $status,
        'user_id' => $user_id,
        'id' => $id,
        'tenant_id' => $tenant_id
    ]);

    // 🔹 If approved, increment on_hold stock
    if ($status === 'approved') {
        $stockUpdate = $pdo->prepare("
            UPDATE product_stocks
            SET on_hold = on_hold + :qty
            WHERE product_id = :product_id
              AND location_id = :location_id
              AND tenant_id = :tenant_id
        ");
        $stockUpdate->execute([
            'qty' => $return['return_qty'],
            'product_id' => $return['product_id'],
            'location_id' => $return['location_id'],
            'tenant_id' => $tenant_id
        ]);
    }

    // 🔹 If undo (set to pending), decrement on_hold stock
    if ($status === 'pending') {
        $stockUpdate = $pdo->prepare("
            UPDATE product_stocks
            SET on_hold = GREATEST(on_hold - :qty, 0),
                stock_in = stock_in - :qty
            WHERE product_id = :product_id
              AND location_id = :location_id
              AND tenant_id = :tenant_id
        ");
        $stockUpdate->execute([
            'qty' => $return['return_qty'],
            'product_id' => $return['product_id'],
            'location_id' => $return['location_id'],
            'tenant_id' => $tenant_id
        ]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Return status updated successfully']);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
