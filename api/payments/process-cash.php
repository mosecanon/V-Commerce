<?php
// ============================================================
// Cash payment processing
// ============================================================
require_once '../../inc/dbconn.php';
require_once '../../inc/resolve_location.php';

// Never let PHP warnings/notices pollute the JSON response
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // ---- Auth ----
    if (!isset($_SESSION['tenant_id'])) {
        throw new Exception('Please sign in.');
    }

    $tenantId = (int)$_SESSION['tenant_id'];
    $userId   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        throw new Exception('Session expired. Please sign in again.');
    }

    // ---- Resolve working branch (never trusts $_SESSION['location_id']) ----
    $loc = resolveWorkingLocation($pdo, $tenantId, $userId);
    if (!$loc) {
        throw new Exception('No branch configured for this business yet.');
    }
    $locationId = (int)$loc['location_id'];

    // ---- Parse input ----
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new Exception('Invalid request body.');
    }

    $orderNo      = trim($data['order_no'] ?? '');
    $amount       = (float)($data['amount'] ?? 0);
    $cashReceived = isset($data['cash_received']) ? (float)$data['cash_received'] : null;
    $changeDue    = isset($data['change_due']) ? (float)$data['change_due'] : 0;

    if ($orderNo === '' || $amount <= 0) {
        throw new Exception('Missing required fields.');
    }
    if ($cashReceived === null) {
        throw new Exception('Cash received is required.');
    }
    if ($cashReceived < $amount) {
        throw new Exception('Cash received must be at least the order total.');
    }

    // ---- Transaction ----
    $pdo->beginTransaction();

    // Lock the order row
    $orderStmt = $pdo->prepare("
        SELECT id, total, status, created_by, location_id
        FROM orders
        WHERE order_no = ? AND tenant_id = ?
        FOR UPDATE
    ");
    $orderStmt->execute([$orderNo, $tenantId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception('Order not found.');
    }
    if ($order['status'] === 'completed') {
        throw new Exception('Order already paid.');
    }

    // Prefer the location stored on the order (in case it differs)
    if (!empty($order['location_id'])) {
        $locationId = (int)$order['location_id'];
    }

    // Duplicate payment guard
    $chk = $pdo->prepare("
        SELECT id FROM payments
        WHERE order_no = ? AND tenant_id = ?
        LIMIT 1
    ");
    $chk->execute([$orderNo, $tenantId]);
    if ($chk->fetch()) {
        throw new Exception('Payment already recorded for this order.');
    }

    // ---- Record payment ----
    $paymentStmt = $pdo->prepare("
        INSERT INTO payments
        (tenant_id, order_no, amount, cash_received, change_due, method,
        processed_by, payment_status, created_at)
        VALUES (?, ?, ?, ?, ?, 'cash', ?, 'success', NOW())
    ");
    $paymentStmt->execute([
        $tenantId,
        $orderNo,
        $amount,
        $cashReceived,
        $changeDue,
        $userId,       
    ]);

    // ---- Mark order completed ----
    $upd = $pdo->prepare("
        UPDATE orders
        SET status = 'completed', paid_at = NOW()
        WHERE order_no = ? AND tenant_id = ?
    ");
    $upd->execute([$orderNo, $tenantId]);

    EntitlementService::incrementUsage($tenantId, 'pos_transactions', 1);

    // ---- Deduct stock for each line item ----
    $itemsStmt = $pdo->prepare("
        SELECT product_id, SUM(quantity) AS total_qty
        FROM order_items
        WHERE order_id = ?
        GROUP BY product_id
    ");
    $itemsStmt->execute([$order['id']]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $productId = (int)$item['product_id'];
        $quantity  = (float)$item['total_qty'];

        if ($productId <= 0 || $quantity <= 0) continue;

        // Lock the stock row for this branch
        $stockStmt = $pdo->prepare("
            SELECT id, current_stock, stock_out
            FROM product_stocks
            WHERE tenant_id = ? 
              AND location_id = ? 
              AND product_id = ?
              AND deleted_at IS NULL
            FOR UPDATE
        ");
        $stockStmt->execute([$tenantId, $locationId, $productId]);
        $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);

        if (!$stock) {
            throw new Exception("Stock record not found for product ID {$productId} at this branch.");
        }
        if ((float)$stock['current_stock'] < $quantity) {
            throw new Exception("Insufficient stock for product ID {$productId} (available: {$stock['current_stock']}).");
        }

        $prevStock = (float)$stock['current_stock'];

        // ✅ Only touch stock_out — current_stock is a GENERATED column
        $updStock = $pdo->prepare("
            UPDATE product_stocks
            SET stock_out = stock_out + :qty,
                updated_by = :uid,
                version = version + 1,
                last_updated = NOW(),
                updated_at = NOW()
            WHERE id = :sid
        ");
        $updStock->execute([
            'qty' => $quantity,
            'uid' => $userId,
            'sid' => $stock['id'],
        ]);

        // ---- Append to immutable ledger ----
        $ledger = $pdo->prepare("
            INSERT INTO stock_movements
              (tenant_id, product_id, location_id, movement_type, qty,
               previous_stock, new_stock, cost_per_unit,
               reference_type, reference_id, notes, created_by, created_at)
            VALUES
              (:tid, :pid, :lid, 'sale', :qty,
               :prev, :new, NULL,
               'order', :ref, :notes, :uid, NOW())
        ");
        $ledger->execute([
            'tid'   => $tenantId,
            'pid'   => $productId,
            'lid'   => $locationId,
            'qty'   => $quantity,
            'prev'  => $prevStock,
            'new'   => $prevStock - $quantity,
            'ref'   => $order['id'],
            'notes' => "Sale via cash (Order {$orderNo})",
            'uid'   => $userId,
        ]);
    }

    $pdo->commit();

    // ---- Enqueue order for offline-to-cloud backup sync ----
    require_once __DIR__ . '/../../inc/SyncEngine.php';
    SyncEngine::enqueueOrder($pdo, $tenantId, $orderNo);

    // ---- Invalidate cache so manage-stocks sees the new stock ----
    $cacheFile = __DIR__ . '/../../inc/cache.php';
    if (file_exists($cacheFile)) {
        require_once $cacheFile;
        if (function_exists('cache_bump')) {
            cache_bump('stocks', $tenantId);
            cache_bump('products', $tenantId);
        }
        if (function_exists('cache_forget')) {
            cache_forget("tenant:{$tenantId}:dashboard_data");
        }
    }

    echo json_encode([
        'success'     => true,
        'message'     => 'Cash payment processed successfully.',
        'receipt_url' => 'receipt.php?order_no=' . urlencode($orderNo),
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("process-cash error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}