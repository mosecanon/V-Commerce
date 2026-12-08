<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'], $_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)$_SESSION['uid'];
$action    = $_POST['action'] ?? '';

// ============================================================
// INITIATE TRANSFER
// ============================================================
if ($action === 'initiate_transfer') {
    $product_id  = (int)($_POST['product_id'] ?? 0);
    $from_id     = (int)($_POST['from_location_id'] ?? 0);
    $to_id       = (int)($_POST['to_location_id'] ?? 0);
    $qty         = (float)($_POST['qty'] ?? 0);
    $notes       = trim($_POST['notes'] ?? '');

    if (!$product_id || !$from_id || !$to_id || $qty <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please fill all fields with valid values']);
        exit;
    }
    if ($from_id === $to_id) {
        echo json_encode(['success' => false, 'message' => 'Source and destination must be different']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Verify both locations belong to tenant
        $chk = $pdo->prepare("
            SELECT id, name, type FROM locations
            WHERE tenant_id = ? AND id IN (?, ?) AND status = 1 AND deleted_at IS NULL
        ");
        $chk->execute([$tenant_id, $from_id, $to_id]);
        $locs = $chk->fetchAll(PDO::FETCH_ASSOC);
        if (count($locs) !== 2) {
            throw new Exception('Invalid source or destination location');
        }

        // Lock the source stock row
        $srcStmt = $pdo->prepare("
            SELECT * FROM product_stocks
            WHERE tenant_id = ? AND product_id = ? AND location_id = ?
              AND deleted_at IS NULL
            FOR UPDATE
        ");
        $srcStmt->execute([$tenant_id, $product_id, $from_id]);
        $src = $srcStmt->fetch(PDO::FETCH_ASSOC);

        if (!$src) {
            throw new Exception('No stock found for this product at the source branch');
        }
        $available = (float)$src['current_stock'];
        if ($available < $qty) {
            throw new Exception("Insufficient stock. Available: {$available}");
        }

        // Generate transfer number
        $transferNo = 'TRF-' . date('Ymd') . '-' . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        // Insert transfer header
        $ins = $pdo->prepare("
            INSERT INTO stock_transfers
              (tenant_id, transfer_no, from_location_id, to_location_id, status,
               requested_by, requested_at, notes)
            VALUES
              (:tid, :no, :from, :to, 'shipped', :uid, NOW(), :notes)
        ");
        $ins->execute([
            'tid'   => $tenant_id,
            'no'    => $transferNo,
            'from'  => $from_id,
            'to'    => $to_id,
            'uid'   => $user_id,
            'notes' => $notes ?: null,
        ]);
        $transfer_id = (int)$pdo->lastInsertId();

        // Insert transfer item
        $pdo->prepare("
            INSERT INTO stock_transfer_items
              (transfer_id, product_id, qty_requested, qty_shipped, qty_received, cost_per_unit)
            VALUES (?, ?, ?, ?, 0, ?)
        ")->execute([$transfer_id, $product_id, $qty, $qty, $src['last_cost']]);

        // ---- Debit source: adjust stock_out ----
        $pdo->prepare("
            UPDATE product_stocks
            SET stock_out = stock_out + :qty,
                updated_by = :uid,
                version = version + 1,
                last_updated = NOW(),
                updated_at = NOW()
            WHERE id = :sid
        ")->execute(['qty' => $qty, 'uid' => $user_id, 'sid' => $src['id']]);

        $newSrc = (float)$src['current_stock'] - $qty;

        // Ledger row
        $pdo->prepare("
            INSERT INTO stock_movements
              (tenant_id, product_id, location_id, movement_type, qty,
               previous_stock, new_stock, cost_per_unit,
               reference_type, reference_id, notes, created_by, created_at)
            VALUES
              (:tid, :pid, :lid, 'transfer_out', :qty,
               :prev, :new, :cost,
               'stock_transfer', :ref, :notes, :uid, NOW())
        ")->execute([
            'tid'   => $tenant_id,
            'pid'   => $product_id,
            'lid'   => $from_id,
            'qty'   => $qty,
            'prev'  => $src['current_stock'],
            'new'   => $newSrc,
            'cost'  => $src['last_cost'],
            'ref'   => $transfer_id,
            'notes' => "Transfer out to {$to_id} ({$transferNo})",
            'uid'   => $user_id,
        ]);

        $pdo->commit();

        cache_bump('stocks', $tenant_id);

        echo json_encode([
            'success'     => true,
            'message'     => "Transfer {$transferNo} initiated. Awaiting receipt at destination.",
            'transfer_id' => $transfer_id,
            'transfer_no' => $transferNo,
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// RECEIVE TRANSFER
// ============================================================
if ($action === 'receive_transfer') {
    $transfer_id = (int)($_POST['transfer_id'] ?? 0);
    if (!$transfer_id) {
        echo json_encode(['success' => false, 'message' => 'Missing transfer id']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $tStmt = $pdo->prepare("
            SELECT * FROM stock_transfers
            WHERE id = ? AND tenant_id = ? AND status = 'shipped'
            FOR UPDATE
        ");
        $tStmt->execute([$transfer_id, $tenant_id]);
        $transfer = $tStmt->fetch(PDO::FETCH_ASSOC);
        if (!$transfer) {
            throw new Exception('Transfer not found or already received');
        }

        $items = $pdo->prepare("
            SELECT * FROM stock_transfer_items WHERE transfer_id = ?
        ");
        $items->execute([$transfer_id]);
        $lines = $items->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lines as $line) {
            $pid = (int)$line['product_id'];
            $qty = (float)$line['qty_shipped'];
            $to  = (int)$transfer['to_location_id'];

            // Ensure a product_stocks row exists at destination
            $dstStmt = $pdo->prepare("
                SELECT * FROM product_stocks
                WHERE tenant_id = ? AND product_id = ? AND location_id = ?
                FOR UPDATE
            ");
            $dstStmt->execute([$tenant_id, $pid, $to]);
            $dst = $dstStmt->fetch(PDO::FETCH_ASSOC);

            if (!$dst) {
                $pdo->prepare("
                    INSERT INTO product_stocks
                      (tenant_id, product_id, location_id,
                       opening_stock, stock_in, stock_out,
                       price, last_cost, created_by, updated_by,
                       last_updated, updated_at)
                    VALUES (?, ?, ?, 0, 0, 0, 0, ?, ?, ?, NOW(), NOW())
                ")->execute([
                    $tenant_id, $pid, $to,
                    $line['cost_per_unit'], $user_id, $user_id
                ]);
                $dstStmt->execute([$tenant_id, $pid, $to]);
                $dst = $dstStmt->fetch(PDO::FETCH_ASSOC);
            }

            // Credit destination
            $pdo->prepare("
                UPDATE product_stocks
                SET stock_in = stock_in + :qty,
                    last_cost = COALESCE(:cost, last_cost),
                    updated_by = :uid,
                    version = version + 1,
                    last_updated = NOW(),
                    updated_at = NOW()
                WHERE id = :sid
            ")->execute([
                'qty'  => $qty,
                'cost' => $line['cost_per_unit'],
                'uid'  => $user_id,
                'sid'  => $dst['id'],
            ]);

            $newDst = (float)$dst['current_stock'] + $qty;

            // Ledger
            $pdo->prepare("
                INSERT INTO stock_movements
                  (tenant_id, product_id, location_id, movement_type, qty,
                   previous_stock, new_stock, cost_per_unit,
                   reference_type, reference_id, notes, created_by, created_at)
                VALUES
                  (:tid, :pid, :lid, 'transfer_in', :qty,
                   :prev, :new, :cost,
                   'stock_transfer', :ref, :notes, :uid, NOW())
            ")->execute([
                'tid'   => $tenant_id,
                'pid'   => $pid,
                'lid'   => $to,
                'qty'   => $qty,
                'prev'  => $dst['current_stock'],
                'new'   => $newDst,
                'cost'  => $line['cost_per_unit'],
                'ref'   => $transfer_id,
                'notes' => "Transfer in ({$transfer['transfer_no']})",
                'uid'   => $user_id,
            ]);

            // Mark item received
            $pdo->prepare("
                UPDATE stock_transfer_items
                SET qty_received = :qty
                WHERE id = :id
            ")->execute(['qty' => $qty, 'id' => $line['id']]);
        }

        // Mark transfer received
        $pdo->prepare("
            UPDATE stock_transfers
            SET status = 'received',
                received_by = :uid,
                received_at = NOW()
            WHERE id = :id
        ")->execute(['uid' => $user_id, 'id' => $transfer_id]);

        $pdo->commit();

        cache_bump('stocks', $tenant_id);

        echo json_encode([
            'success' => true,
            'message' => "Transfer {$transfer['transfer_no']} received successfully.",
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// PENDING TRANSFERS LIST (for a "Receive" UI)
// ============================================================
if ($action === 'pending_transfers') {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                t.id, t.transfer_no, t.status,
                t.requested_at, t.shipped_at,
                fl.name AS from_name,
                tl.name AS to_name,
                u.name  AS requested_by_name,
                (SELECT COUNT(*) FROM stock_transfer_items WHERE transfer_id = t.id) AS item_count,
                (SELECT SUM(qty_shipped) FROM stock_transfer_items WHERE transfer_id = t.id) AS total_qty
            FROM stock_transfers t
            LEFT JOIN locations fl ON fl.id = t.from_location_id
            LEFT JOIN locations tl ON tl.id = t.to_location_id
            LEFT JOIN users u ON u.id = t.requested_by
            WHERE t.tenant_id = ? AND t.status = 'shipped'
            ORDER BY t.shipped_at DESC
            LIMIT 100
        ");
        $stmt->execute([$tenant_id]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================================
// PENDING TRANSFERS COUNT (for badge)
// ============================================================
if ($action === 'pending_transfers_count') {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM stock_transfers
            WHERE tenant_id = ? AND status = 'shipped'
        ");
        $stmt->execute([$tenant_id]);
        echo json_encode([
            'success' => true,
            'count'   => (int)$stmt->fetchColumn()
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0, 'message' => $e->getMessage()]);
    }
    exit;
}


// ============================================================
// REJECT TRANSFER
// ============================================================
if ($action === 'reject_transfer') {
    $transfer_id = (int)($_POST['transfer_id'] ?? 0);
    $reason      = trim($_POST['reason'] ?? '');

    if (!$transfer_id) {
        echo json_encode(['success' => false, 'message' => 'Missing transfer id']);
        exit;
    }
    if ($reason === '') {
        echo json_encode(['success' => false, 'message' => 'Rejection reason is required']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $tStmt = $pdo->prepare("
            SELECT * FROM stock_transfers
            WHERE id = ? AND tenant_id = ? AND status = 'shipped'
            FOR UPDATE
        ");
        $tStmt->execute([$transfer_id, $tenant_id]);
        $transfer = $tStmt->fetch(PDO::FETCH_ASSOC);
        if (!$transfer) {
            throw new Exception('Transfer not found or already processed');
        }

        // Fetch items and reverse the source's stock_out for each
        $items = $pdo->prepare("SELECT * FROM stock_transfer_items WHERE transfer_id = ?");
        $items->execute([$transfer_id]);
        $lines = $items->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lines as $line) {
            $pid  = (int)$line['product_id'];
            $qty  = (float)$line['qty_shipped'];
            $from = (int)$transfer['from_location_id'];

            // Lock the source row
            $srcStmt = $pdo->prepare("
                SELECT * FROM product_stocks
                WHERE tenant_id = ? AND product_id = ? AND location_id = ?
                FOR UPDATE
            ");
            $srcStmt->execute([$tenant_id, $pid, $from]);
            $src = $srcStmt->fetch(PDO::FETCH_ASSOC);

            if (!$src) {
                // Very unusual — the source row disappeared. Skip but log.
                continue;
            }

            // Reverse the stock_out that was applied on initiate
            $pdo->prepare("
                UPDATE product_stocks
                SET stock_out = GREATEST(stock_out - :qty, 0),
                    updated_by = :uid,
                    version = version + 1,
                    last_updated = NOW(),
                    updated_at = NOW()
                WHERE id = :sid
            ")->execute(['qty' => $qty, 'uid' => $user_id, 'sid' => $src['id']]);

            $newSrc = (float)$src['current_stock'] + $qty;

            // Ledger row — reversal
            $pdo->prepare("
                INSERT INTO stock_movements
                  (tenant_id, product_id, location_id, movement_type, qty,
                   previous_stock, new_stock, cost_per_unit,
                   reference_type, reference_id, notes, created_by, created_at)
                VALUES
                  (:tid, :pid, :lid, 'correction', :qty,
                   :prev, :new, :cost,
                   'transfer_reject', :ref, :notes, :uid, NOW())
            ")->execute([
                'tid'   => $tenant_id,
                'pid'   => $pid,
                'lid'   => $from,
                'qty'   => $qty,
                'prev'  => $src['current_stock'],
                'new'   => $newSrc,
                'cost'  => $line['cost_per_unit'],
                'ref'   => $transfer_id,
                'notes' => "Rejected transfer ({$transfer['transfer_no']}): {$reason}",
                'uid'   => $user_id,
            ]);
        }

        // Mark the transfer rejected
        $pdo->prepare("
            UPDATE stock_transfers
            SET status = 'rejected',
                notes = CONCAT(COALESCE(notes, ''), '\n[REJECTED] ', :reason),
                received_by = :uid,
                received_at = NOW()
            WHERE id = :id
        ")->execute(['reason' => $reason, 'uid' => $user_id, 'id' => $transfer_id]);

        $pdo->commit();

        cache_bump('stocks', $tenant_id);

        echo json_encode([
            'success' => true,
            'message' => "Transfer {$transfer['transfer_no']} rejected. Stock returned to source."
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);