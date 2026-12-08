<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);

    $order_no        = $data['order_no'] ?? null;
    $amount          = $data['amount'] ?? null;
    $method          = $data['method'] ?? null;
    $reference       = $data['reference'] ?? null;
    $tenant_id       = $_SESSION['tenant_id'] ?? 1;
    $status          = $data['status'] ?? 'success';
    $transaction_id  = $data['transaction'] ?? null;
    $location_id     = $_SESSION['location_id'] ?? 1;
    $cash_received   = $data['cash_received'] ?? null;
    $change_due      = $data['change_due'] ?? null;

    if (!$order_no || !$amount || !$method) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
        exit;
    }

    $pdo->beginTransaction();

    // 🔒 Lock order row to prevent race conditions
    $stmt = $pdo->prepare("SELECT id, total, status, location_id, created_by FROM orders WHERE order_no = ? FOR UPDATE");
    $stmt->execute([$order_no]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Order not found.']);
        exit;
    }

    // 🚫 Prevent duplicate payments (idempotency check)
    $check = $pdo->prepare("SELECT id FROM payments WHERE order_no = ?");
    $check->execute([$order_no]);
    if ($check->fetch()) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Payment already recorded for this order.']);
        exit;
    }

    if ($order['status'] === 'paid') {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Order already marked as paid.']);
        exit;
    }

    // ✅ Record payment
    $insert = $pdo->prepare("
        INSERT INTO payments 
        (order_no, amount, cash_received, change_due, method, reference, transaction_id, payment_status, tenant_id, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insert->execute([
        $order_no, $amount, $cash_received, $change_due,
        $method, $reference, $transaction_id, $status, $tenant_id
    ]);

    // 🧾 Fetch all items and check stock
    $itemsStmt = $pdo->prepare("
        SELECT product_id, SUM(quantity) AS total_qty 
        FROM order_items 
        WHERE order_id = ? 
        GROUP BY product_id
    ");
    $itemsStmt->execute([$order['id']]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $product_id = $item['product_id'];
        $qty        = $item['total_qty'];

        // 🔒 Lock stock row
        $stockStmt = $pdo->prepare("
            SELECT id, current_stock 
            FROM product_stocks 
            WHERE tenant_id = ? AND location_id = ? AND product_id = ? 
            FOR UPDATE
        ");
        $stockStmt->execute([$tenant_id, $location_id, $product_id]);
        $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);

        if (!$stock) {
            $pdo->rollBack();
            echo json_encode([
                'status' => 'error',
                'message' => "Stock record not found for product ID {$product_id}. Please restock before processing this sale."
            ]);
            exit;
        }

        // ❗ Check stock
        if ($stock['current_stock'] < $qty) {
            $pdo->rollBack();
            echo json_encode([
                'status' => 'error',
                'message' => "Insufficient stock for product ID {$product_id}. Please restock this item before completing the sale."
            ]);
            exit;
        }

        // 📦 Deduct stock
        $prevStock = $stock['current_stock'];
        $updateStock = $pdo->prepare("
            UPDATE product_stocks 
            SET stock_out = stock_out + ?, current_stock = current_stock - ? 
            WHERE id = ?
        ");
        $updateStock->execute([$qty, $qty, $stock['id']]);

        // 📋 Record movement
        $insertMovement = $pdo->prepare("
            INSERT INTO pending_stock_movements 
            (tenant_id, product_id, location_id, movement_type, qty, previous_stock, new_stock, reference, reference_id, requested_by, status, updated_by)
            VALUES (?, ?, ?, 'sale', ?, ?, ?, ?, ?, ?, 'approved', ?)
        ");
        $insertMovement->execute([
            $tenant_id,
            $product_id,
            $location_id,
            $qty,
            $prevStock,
            $prevStock - $qty,
            $order_no,
            $order['id'],
            $order['created_by'],
            $order['created_by']
        ]);
    }

    // 💰 Mark order as paid
    $update = $pdo->prepare("UPDATE orders SET status = 'completed', paid_at = NOW() WHERE order_no = ?");
    $update->execute([$order_no]);

    EntitlementService::incrementUsage($tenant_id, 'pos_transactions', 1);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Payment recorded and stock updated successfully.',
        'receipt_url' => "receipt.php?order_no=" . urlencode($order_no)
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();

    // Optional: in production, log instead of exposing full message
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Throwable $t) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => 'Unexpected server error: ' . $t->getMessage()
    ]);
}
