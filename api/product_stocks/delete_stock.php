<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';

if (!isset($_SESSION['tenant_id'], $_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)$_SESSION['uid'];
$id        = (int)($_POST['id'] ?? 0);
$password  = trim($_POST['password'] ?? '');

if (!$id || !$password) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Invalid input.']);
    exit;
}

try {
    // ---- Verify password ----
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :uid AND tenant_id = :tid");
    $stmt->execute(['uid' => $user_id, 'tid' => $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        throw new Exception('Incorrect password.');
    }

    // ---- Ensure record exists (scoped to tenant) ----
    $check = $pdo->prepare("
        SELECT id, product_id, location_id 
        FROM product_stocks 
        WHERE id = :id AND tenant_id = :tid AND deleted_at IS NULL
        LIMIT 1
    ");
    $check->execute(['id' => $id, 'tid' => $tenant_id]);
    $record = $check->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        throw new Exception('Stock record not found.');
    }

    // ---- Soft delete ----
    $del = $pdo->prepare("
        UPDATE product_stocks
        SET deleted_at = NOW(),
            updated_by = :uid,
            updated_at = NOW()
        WHERE id = :id AND tenant_id = :tid
    ");
    $del->execute(['id' => $id, 'tid' => $tenant_id, 'uid' => $user_id]);

    // ---- Invalidate caches ----
    cache_bump('stocks', $tenant_id);
    cache_bump('products', $tenant_id);

    echo json_encode(['status' => 'success', 'message' => 'Stock record deleted.']);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}