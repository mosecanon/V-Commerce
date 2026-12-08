<?php
require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/auth.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$tenant_id = $_SESSION['tenant_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    if ($action === 'update_price') {
        $product_id = (int)$_POST['product_id'];
        $location_id = (int)$_POST['location_id'];
        $price = (float)$_POST['price'];

        $stmt = $pdo->prepare("UPDATE product_stocks SET price = ?, last_price_update = NOW() WHERE tenant_id = ? AND product_id = ? AND location_id = ?");
        $stmt->execute([$price, $tenant_id, $product_id, $location_id]);

        echo json_encode(['success' => true, 'message' => 'Price updated successfully']);
    } 
    elseif ($action === 'add_stock') {
        $product_id = (int)$_POST['product_id'];
        $location_id = (int)$_POST['location_id'];
        $qty = (float)$_POST['qty'];
        $cost = (float)($_POST['cost'] ?? 0);

        // 1. Update the current stock in product_stocks
        $stmt = $pdo->prepare("INSERT INTO product_stocks (tenant_id, product_id, location_id, stock_in, last_cost) 
                               VALUES (?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE stock_in = stock_in + VALUES(stock_in), last_cost = VALUES(last_cost)");
        $stmt->execute([$tenant_id, $product_id, $location_id, $qty, $cost]);

        // 2. Record the movement in stock_movements
        // Note: We need to fetch the stock before/after for the movement log
        $s_stmt = $pdo->prepare("SELECT current_stock FROM product_stocks WHERE product_id = ? AND location_id = ?");
        $s_stmt->execute([$product_id, $location_id]);
        $current = (float)$s_stmt->fetchColumn();

        $m_stmt = $pdo->prepare("INSERT INTO stock_movements (tenant_id, product_id, location_id, movement_type, qty, previous_stock, new_stock, cost_per_unit, created_by) 
                                 VALUES (?, ?, ?, 'purchase', ?, ?, ?, ?, ?)");
        $m_stmt->execute([$tenant_id, $product_id, $location_id, $qty, ($current - $qty), $current, $cost, $_SESSION['user_id']]);

        echo json_encode(['success' => true, 'message' => 'Stock added successfully']);
    }
    else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
