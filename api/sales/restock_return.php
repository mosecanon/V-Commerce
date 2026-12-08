<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php'; 
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('approve_returns');
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'] ?? 0;
$password = trim($data['password'] ?? '');
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id = (int)($_SESSION['uid'] ?? 0);

if (!$id || !$password) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

try {
    // ✅ Verify user password before proceeding
    $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $userStmt->execute([$user_id, $tenant_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect password']);
        exit;
    }

    $pdo->beginTransaction();

    // 🔹 Fetch return (tenant-safe)
    $stmt = $pdo->prepare("
        SELECT id, product_id, location_id, return_qty, restock_status, tenant_id
        FROM returns
        WHERE id = ? AND tenant_id = ?
        LIMIT 1
    ");
    $stmt->execute([$id, $tenant_id]);
    $return = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$return) {
        throw new Exception("Return not found or does not belong to this tenant");
    }
    if ($return['restock_status'] === 'restocked') {
        throw new Exception("Already restocked");
    }

    // 🔹 Capture old stock data before update
    $oldStockStmt = $pdo->prepare("
        SELECT current_stock, on_hold
        FROM product_stocks
        WHERE product_id = ? AND location_id = ? AND tenant_id = ?
        LIMIT 1
    ");
    $oldStockStmt->execute([$return['product_id'], $return['location_id'], $tenant_id]);
    $oldStock = $oldStockStmt->fetch(PDO::FETCH_ASSOC);

    // 🔹 Move from on_hold → current_stock
    $update = $pdo->prepare("
        UPDATE product_stocks
        SET stock_in = stock_in + :qty,
            on_hold = GREATEST(on_hold - :qty, 0)
        WHERE product_id = :product_id
          AND location_id = :location_id
          AND tenant_id = :tenant_id
    ");
    $update->execute([
        'qty' => $return['return_qty'],
        'product_id' => $return['product_id'],
        'location_id' => $return['location_id'],
        'tenant_id' => $tenant_id
    ]);

    // 🔹 Fetch new stock data after update
    $newStockStmt = $pdo->prepare("
        SELECT current_stock, on_hold
        FROM product_stocks
        WHERE product_id = ? AND location_id = ? AND tenant_id = ?
        LIMIT 1
    ");
    $newStockStmt->execute([$return['product_id'], $return['location_id'], $tenant_id]);
    $newStock = $newStockStmt->fetch(PDO::FETCH_ASSOC);

    // 🔹 Mark return as restocked
    $restock = $pdo->prepare("
        UPDATE returns
        SET restock_status = 'restocked',
            restocked_at = NOW(),
            restocked_by = :user_id
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $restock->execute([
        'id' => $id,
        'tenant_id' => $tenant_id,
        'user_id' => $user_id
    ]);

    // 🔹 Log the restock action
    $description = sprintf(
        "User #%d restocked Return #%d (Product #%d, Qty %d, Location #%d)",
        $user_id,
        $id,
        $return['product_id'],
        $return['return_qty'],
        $return['location_id']
    );

    log_action(
        $pdo,
        $tenant_id,
        $user_id,
        'return_restocked',
        'returns',
        $id,
        $description,
        ['stock_before' => $oldStock],
        ['stock_after' => $newStock]
    );

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Return restocked successfully']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
