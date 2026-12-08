<?php
// DEBUG-FRIENDLY stock upsert endpoint
// WARNING: This file enables display_errors and returns exception traces.
// Remove or reduce verbosity in production.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {

    // DB connection - adjust path if needed
    require_once '../../inc/dbconn.php';

    // Defensive: check $pdo exists
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException('Database connection ($pdo) not available. Check inc/dbconn.php');
    }

    // auth check
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized', 'debug' => 'Missing session tenant_id or uid']);
        exit;
    }

    $tenant_id = (int)$_SESSION['tenant_id'];
    $user_id = (int)$_SESSION['uid'];

    // inputs (coerce and sanitize)
    $product_id    = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $location_id   = isset($_POST['location_id']) ? (int)$_POST['location_id'] : 0;
    $quantity      = isset($_POST['quantity']) ? (float)$_POST['quantity'] : 0.0;
    $movement_type = isset($_POST['movement_type']) ? trim($_POST['movement_type']) : 'adjustment';
    $cost_per_unit = isset($_POST['cost_per_unit']) && $_POST['cost_per_unit'] !== '' ? (float)$_POST['cost_per_unit'] : null;
    $reference     = isset($_POST['reference']) ? trim($_POST['reference']) : null;
    $notes         = isset($_POST['notes']) ? trim($_POST['notes']) : null;
    $warehouse_id  = isset($_POST['warehouse_id']) ? (int)$_POST['warehouse_id'] : 0;

    // basic validation
    if ($product_id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing product_id']);
        exit;
    }
    if ($location_id <= 0) {
        $location_id =  $warehouse_id;  
    }
    if ($quantity <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Quantity must be > 0']);
        exit;
    }

    // Determine sign
    $is_in = in_array($movement_type, ['purchase','transfer_in','return','opening']);
    $qty_change = $is_in ? $quantity : -$quantity;

    // Start transaction
    $pdo->beginTransaction();

    // Select the product_stocks row (lock it)
    // Explicitly select columns we need including generated current_stock
    $select = $pdo->prepare("
        SELECT id, opening_stock, stock_in, stock_out, current_stock, last_cost
        FROM product_stocks
        WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
        FOR UPDATE
    ");
    $select->execute(['tid' => $tenant_id, 'pid' => $product_id, 'lid' => $location_id]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    $previous_stock = 0.0;
    $new_stock = 0.0;
    $stock_id = null;

    if (!$row) {
        // Create initial stock row
        $opening = 0.0;
        $stock_in = $is_in ? $quantity : 0.0;
        $stock_out = $is_in ? 0.0 : $quantity;

        $insert = $pdo->prepare("
            INSERT INTO product_stocks
              (tenant_id, product_id, location_id, opening_stock, stock_in, stock_out, reorder_level, last_cost, created_by, updated_by, last_updated)
            VALUES
              (:tid, :pid, :lid, :opening, :sin, :sout, 0, :last_cost, :u, :u, NOW())
        ");
        $insert->execute([
            'tid' => $tenant_id,
            'pid' => $product_id,
            'lid' => $location_id,
            'opening' => $opening,
            'sin' => $stock_in,
            'sout' => $stock_out,
            'last_cost' => $cost_per_unit,
            'u' => $user_id
        ]);

        $stock_id = (int)$pdo->lastInsertId();
        $previous_stock = $opening;
        $new_stock = $opening + $stock_in - $stock_out;
    } else {
        $stock_id = (int)$row['id'];
        // Note: current_stock is a generated column; if null, compute
        $previous_stock = isset($row['current_stock']) ? (float)$row['current_stock'] : ((float)$row['opening_stock'] + (float)$row['stock_in'] - (float)$row['stock_out']);
        $new_stock = $previous_stock + $qty_change;

        // Prevent negative stock if desired
        $allow_negative = false; // toggle as needed
        if (!$allow_negative && $new_stock < 0) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Insufficient stock (would go negative)', 'previous_stock' => $previous_stock, 'attempted_change' => $qty_change]);
            exit;
        }

        if ($is_in) {
            $upd = $pdo->prepare("
                UPDATE product_stocks
                SET stock_in = stock_in + :q,
                    last_cost = COALESCE(:cost, last_cost),
                    updated_by = :u,
                    version = version + 1,
                    last_updated = NOW()
                WHERE id = :id
            ");
            $upd->execute(['q' => $quantity, 'cost' => $cost_per_unit, 'u' => $user_id, 'id' => $stock_id]);
        } else {
            $upd = $pdo->prepare("
                UPDATE product_stocks
                SET stock_out = stock_out + :q,
                    updated_by = :u,
                    version = version + 1,
                    last_updated = NOW()
                WHERE id = :id
            ");
            $upd->execute(['q' => $quantity, 'u' => $user_id, 'id' => $stock_id]);
        }
    }

    // Insert audit trail
    $ins = $pdo->prepare("
        INSERT INTO stock_movements
          (tenant_id, product_id, location_id, movement_type, qty, previous_stock, new_stock, cost_per_unit, reference_type, reference_id, notes, created_by, created_at)
        VALUES
          (:tid, :pid, :lid, :mt, :qty, :prev, :new, :cost, :ref_type, :ref_id, :notes, :u, NOW())
    ");
    $ins->execute([
        'tid' => $tenant_id,
        'pid' => $product_id,
        'lid' => $location_id,
        'mt'  => $movement_type,
        'qty' => $quantity,
        'prev'=> $previous_stock,
        'new' => $new_stock,
        'cost'=> $cost_per_unit,
        'ref_type' => $reference ? 'manual' : null,
        'ref_id'   => null,
        'notes'    => $notes,
        'u' => $user_id
    ]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Stock updated',
        'stock_id' => $stock_id,
        'previous_stock' => $previous_stock,
        'current_stock' => $new_stock
    ]);
    exit;

} catch (Throwable $e) {
    // Roll back if in transaction
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);

    // Log server-side
    error_log('Stock upsert error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

    // Return detailed debug JSON for immediate debugging. Remove in production.
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error: ' . $e->getMessage(),
        'type' => get_class($e),
        'trace' => $e->getTrace()
    ]);
    exit;
}
