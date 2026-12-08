<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id   = (int)$_SESSION['tenant_id'];
$user_id     = (int)$_SESSION['uid'];
$product_id  = (int)($_POST['product_id'] ?? 0);
$location_id = (int)($_POST['location_id'] ?? 0);
$price       = isset($_POST['price']) ? (float)$_POST['price'] : null;
$cost        = isset($_POST['cost_per_unit']) && $_POST['cost_per_unit'] !== '' 
               ? (float)$_POST['cost_per_unit'] : null;

if ($product_id <= 0 || $location_id <= 0) {
    echo json_encode(['status'=>'error','message'=>'Missing product_id or location_id']);
    exit;
}
if ($price === null || $price < 0) {
    echo json_encode(['status'=>'error','message'=>'Invalid price']);
    exit;
}

// Verify product & location belong to tenant
$chk = $pdo->prepare("SELECT 1 FROM products WHERE id=? AND tenant_id=? LIMIT 1");
$chk->execute([$product_id, $tenant_id]);
if (!$chk->fetchColumn()) {
    echo json_encode(['status'=>'error','message'=>'Invalid product']);
    exit;
}
$chk = $pdo->prepare("SELECT 1 FROM locations WHERE id=? AND tenant_id=? AND status=1 LIMIT 1");
$chk->execute([$location_id, $tenant_id]);
if (!$chk->fetchColumn()) {
    echo json_encode(['status'=>'error','message'=>'Invalid location']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO product_stocks 
            (tenant_id, product_id, location_id, opening_stock, stock_in, stock_out,
             price, last_cost, last_price_update, created_by, updated_by, last_updated, updated_at)
        VALUES 
            (:tid, :pid, :lid, 0, 0, 0, :price, :cost, NOW(), :uid, :uid, NOW(), NOW())
        ON DUPLICATE KEY UPDATE
            price = VALUES(price),
            last_cost = COALESCE(VALUES(last_cost), last_cost),
            last_price_update = NOW(),
            updated_by = VALUES(updated_by),
            version = version + 1,
            last_updated = NOW(),
            updated_at = NOW()
    ");
    $stmt->execute([
        'tid'   => $tenant_id,
        'pid'   => $product_id,
        'lid'   => $location_id,
        'price' => $price,
        'cost'  => $cost,
        'uid'   => $user_id
    ]);

    // 🔄 Invalidate caches
    cache_bump('stocks', $tenant_id);
    cache_bump('products', $tenant_id);

    echo json_encode(['status'=>'success','message'=>'Branch price updated']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}