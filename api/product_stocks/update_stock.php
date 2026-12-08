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
$price     = isset($_POST['price']) && $_POST['price'] !== '' ? (float)$_POST['price'] : null;
$reorder   = isset($_POST['reorder_level']) && $_POST['reorder_level'] !== '' ? (float)$_POST['reorder_level'] : null;
$stockIn   = isset($_POST['stock_in']) && $_POST['stock_in'] !== '' ? (float)$_POST['stock_in'] : null;
$stockOut  = isset($_POST['stock_out']) && $_POST['stock_out'] !== '' ? (float)$_POST['stock_out'] : null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid record ID.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // ---- Lock the row + verify tenant ----
    $fetch = $pdo->prepare("
        SELECT * FROM product_stocks 
        WHERE id = :id AND tenant_id = :tid AND deleted_at IS NULL 
        LIMIT 1 
        FOR UPDATE
    ");
    $fetch->execute(['id' => $id, 'tid' => $tenant_id]);
    $row = $fetch->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new Exception('Stock record not found.');
    }

    // ---- Compute deltas on stock_in / stock_out ----
    $newStockIn  = $stockIn  !== null ? $stockIn  : (float)$row['stock_in'];
    $newStockOut = $stockOut !== null ? $stockOut : (float)$row['stock_out'];
    $newReorder  = $reorder  !== null ? $reorder  : (float)$row['reorder_level'];
    $newPrice    = $price    !== null ? $price    : (float)$row['price'];

    $deltaIn  = $newStockIn  - (float)$row['stock_in'];
    $deltaOut = $newStockOut - (float)$row['stock_out'];

    // ---- Update (never touch current_stock — it's generated) ----
    $upd = $pdo->prepare("
        UPDATE product_stocks 
        SET stock_in      = :si,
            stock_out     = :so,
            reorder_level = :rl,
            price         = :price,
            last_price_update = CASE WHEN :price_changed = 1 THEN NOW() ELSE last_price_update END,
            updated_by    = :uid,
            version       = version + 1,
            last_updated  = NOW(),
            updated_at    = NOW()
        WHERE id = :id AND tenant_id = :tid
    ");
    $upd->execute([
        'si'            => $newStockIn,
        'so'            => $newStockOut,
        'rl'            => $newReorder,
        'price'         => $newPrice,
        'price_changed' => ($price !== null && (float)$price !== (float)$row['price']) ? 1 : 0,
        'uid'           => $user_id,
        'id'            => $id,
        'tid'           => $tenant_id,
    ]);

    // ---- Audit row: one per delta direction ----
    $productId  = (int)$row['product_id'];
    $locationId = (int)$row['location_id'];
    $prevStock  = (float)$row['current_stock'];

    if ($deltaIn != 0.0) {
        $log = $pdo->prepare("
            INSERT INTO stock_movements 
                (tenant_id, product_id, location_id, movement_type, qty,
                 previous_stock, new_stock, cost_per_unit,
                 reference_type, reference_id, notes, created_by, created_at)
            VALUES
                (:tid, :pid, :lid, 'adjustment', :qty,
                 :prev, :new, :cost,
                 'manual_edit', :rid, :notes, :uid, NOW())
        ");
        $log->execute([
            'tid'   => $tenant_id,
            'pid'   => $productId,
            'lid'   => $locationId,
            'qty'   => $deltaIn,
            'prev'  => $prevStock,
            'new'   => $prevStock + $deltaIn,
            'cost'  => $row['last_cost'],
            'rid'   => $id,
            'notes' => 'Manual edit: stock_in adjusted',
            'uid'   => $user_id,
        ]);
        $prevStock += $deltaIn;
    }

    if ($deltaOut != 0.0) {
        $log = $pdo->prepare("
            INSERT INTO stock_movements 
                (tenant_id, product_id, location_id, movement_type, qty,
                 previous_stock, new_stock, cost_per_unit,
                 reference_type, reference_id, notes, created_by, created_at)
            VALUES
                (:tid, :pid, :lid, 'adjustment', :qty,
                 :prev, :new, :cost,
                 'manual_edit', :rid, :notes, :uid, NOW())
        ");
        $log->execute([
            'tid'   => $tenant_id,
            'pid'   => $productId,
            'lid'   => $locationId,
            'qty'   => $deltaOut,
            'prev'  => $prevStock,
            'new'   => $prevStock - $deltaOut,
            'cost'  => $row['last_cost'],
            'rid'   => $id,
            'notes' => 'Manual edit: stock_out adjusted',
            'uid'   => $user_id,
        ]);
    }

    $pdo->commit();

    // ---- Invalidate caches ----
    cache_bump('stocks', $tenant_id);
    cache_bump('products', $tenant_id);

    echo json_encode(['status' => 'success', 'message' => 'Stock updated.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}