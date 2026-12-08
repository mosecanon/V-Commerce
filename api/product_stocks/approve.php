<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';

if (!isset($_GET['id']) || !isset($_SESSION['tenant_id'])) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Invalid request']);
    exit;
}

$id = (int)$_GET['id'];
$tenant_id = $_SESSION['tenant_id'];
$approver  = $_SESSION['uid'];

try {
    $pdo->beginTransaction();

    // 🔒 Lock the pending row
    $q = $pdo->prepare("
        SELECT * FROM pending_stock_movements 
        WHERE id = :id AND tenant_id = :tid AND status = 'pending' 
        FOR UPDATE
    ");
    $q->execute(['id' => $id, 'tid' => $tenant_id]);
    $row = $q->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new Exception('Not found or already handled');
    }

    // 🔒 Lock (or create) the product_stocks row
    $check = $pdo->prepare("
        SELECT * FROM product_stocks 
        WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid 
        LIMIT 1 
        FOR UPDATE
    ");
    $check->execute([
        'tid' => $tenant_id,
        'pid' => $row['product_id'],
        'lid' => $row['location_id']
    ]);
    $stock = $check->fetch(PDO::FETCH_ASSOC);

    if (!$stock) {
        // Create with the movement's cost/price as seed
        $insert_stock = $pdo->prepare("
            INSERT INTO product_stocks 
                (tenant_id, product_id, location_id, opening_stock, stock_in, stock_out, 
                 reorder_level, price, last_cost, created_by, updated_by, last_updated, updated_at)
            VALUES 
                (:tid, :pid, :lid, 0, 0, 0, 0, :price, :cost, :cb, :ub, NOW(), NOW())
        ");
        $insert_stock->execute([
            'tid'   => $tenant_id,
            'pid'   => $row['product_id'],
            'lid'   => $row['location_id'],
            'price' => $row['selling_price'] ?? 0,
            'cost'  => $row['cost_per_unit'] ?? 0,
            'cb'    => $row['requested_by'],
            'ub'    => $approver
        ]);

        $check->execute([
            'tid' => $tenant_id,
            'pid' => $row['product_id'],
            'lid' => $row['location_id']
        ]);
        $stock = $check->fetch(PDO::FETCH_ASSOC);
    }

    // Determine direction
    $inbound = in_array(strtolower($row['movement_type']), 
        ['opening','purchase','transfer_in','return','adjustment','add','in','receive']);
    $qty = (float)$row['qty'];

    // 🧮 Apply to product_stocks
    if ($inbound) {
        $pdo->prepare("
            UPDATE product_stocks 
            SET stock_in = stock_in + :qty,
                last_cost = COALESCE(:cost, last_cost),
                price = CASE 
                    WHEN :price IS NOT NULL AND :price > 0 THEN :price 
                    ELSE price 
                END,
                last_price_update = CASE 
                    WHEN :price IS NOT NULL AND :price > 0 THEN NOW() 
                    ELSE last_price_update 
                END,
                updated_by = :approver,
                version = version + 1,
                last_updated = NOW(),
                updated_at = NOW()
            WHERE id = :sid
        ")->execute([
            'qty'      => $qty,
            'cost'     => $row['cost_per_unit'],
            'price'    => $row['selling_price'],
            'approver' => $approver,
            'sid'      => $stock['id']
        ]);
    } else {
        $pdo->prepare("
            UPDATE product_stocks 
            SET stock_out = stock_out + :qty,
                updated_by = :approver,
                version = version + 1,
                last_updated = NOW(),
                updated_at = NOW()
            WHERE id = :sid
        ")->execute([
            'qty'      => $qty,
            'approver' => $approver,
            'sid'      => $stock['id']
        ]);
    }

    // 📊 Recompute new_stock after update
    $recheck = $pdo->prepare("SELECT current_stock FROM product_stocks WHERE id = ?");
    $recheck->execute([$stock['id']]);
    $final_stock = (float)$recheck->fetchColumn();

    // 🧾 Write to stock_movements ledger
    $insert = $pdo->prepare("
        INSERT INTO stock_movements 
            (tenant_id, product_id, location_id, movement_type, qty, 
             previous_stock, new_stock, cost_per_unit, reference_type, reference_id, 
             notes, created_by, created_at)
        VALUES 
            (:tid, :pid, :lid, :mt, :qty, :prev, :new, :cost, 'pending_movement', :refid, 
             :notes, :cb, NOW())
    ");
    $insert->execute([
        'tid'   => $tenant_id,
        'pid'   => $row['product_id'],
        'lid'   => $row['location_id'],
        'mt'    => $row['movement_type'],
        'qty'   => $qty,
        'prev'  => $row['previous_stock'],
        'new'   => $final_stock,
        'cost'  => $row['cost_per_unit'],
        'refid' => $id,
        'notes' => $row['notes'],
        'cb'    => $approver
    ]);

    // ✅ Mark pending as approved
    $pdo->prepare("
        UPDATE pending_stock_movements 
        SET status = 'approved', 
            approved_by = :u, 
            approved_at = NOW(), 
            applied_at = NOW(),
            new_stock = :new
        WHERE id = :id
    ")->execute([
        'u'   => $approver,
        'new' => $final_stock,
        'id'  => $id
    ]);

    $pdo->commit();

    // 🔄 Invalidate caches
    cache_bump('stocks', (int)$tenant_id);
    cache_bump('products', (int)$tenant_id);

    // Enqueue for offline-to-cloud backup sync
    require_once __DIR__ . '/../../inc/SyncEngine.php';
    SyncEngine::enqueueStockMovement($pdo, (int)$tenant_id, (int)$id);

    echo json_encode([
        'status'  => 'success', 
        'message' => 'Stock approved and updated.',
        'new_stock' => $final_stock
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}