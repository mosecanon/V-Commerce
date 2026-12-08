<?php
require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/auth.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$tenant_id = $_SESSION['tenant_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    if ($action === 'upsert_stock_and_price') {
        $product_id = (int)$_POST['product_id'];
        $location_id = (int)$_POST['location_id'];
        $qty = (float)$_POST['quantity'];
        $cost = (float)($_POST['cost_per_unit'] ?? 0);
        $selling_price = (float)$_POST['selling_price'];
        $movement_type = $_POST['movement_type'] ?? 'purchase';

        if (!$product_id || !$location_id || $qty <= 0) {
            throw new Exception('Product, Location, and valid Quantity are required.');
        }

        $pdo->beginTransaction();

        // 1. Update the current stock and wholesale cost in product_stocks
        // We use stock_in for purchases/opening
        $stock_change = ($movement_type === 'sale') ? -$qty : $qty;
        
        $stmt = $pdo->prepare("INSERT INTO product_stocks (tenant_id, product_id, location_id, stock_in, last_cost) 
                               VALUES (?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE stock_in = stock_in + VALUES(stock_in), last_cost = VALUES(last_cost)");
        $stmt->execute([$tenant_id, $product_id, $location_id, $stock_change, $cost]);

        // 2. Update the Selling Price for this specific branch
        $priceStmt = $pdo->prepare("UPDATE product_stocks SET price = ?, last_price_update = NOW() WHERE tenant_id = ? AND product_id = ? AND location_id = ?");
        $priceStmt->execute([$selling_price, $tenant_id, $product_id, $location_id]);

        // 3. Record the movement for auditing
        $s_stmt = $pdo->prepare("SELECT current_stock FROM product_stocks WHERE product_id = ? AND location_id = ?");
        $s_stmt->execute([$product_id, $location_id]);
        $current = (float)$s_stmt->fetchColumn();

        $m_stmt = $pdo->prepare("INSERT INTO stock_movements (tenant_id, product_id, location_id, movement_type, qty, previous_stock, new_stock, cost_per_unit, created_by) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $m_stmt->execute([$tenant_id, $product_id, $location_id, $movement_type, $stock_change, ($current - $stock_change), $current, $cost, $user_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Stock and Price updated successfully for this branch.']);
    } 
    else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
