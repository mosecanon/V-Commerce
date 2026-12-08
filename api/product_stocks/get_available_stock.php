<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$tenant_id   = (int)$_SESSION['tenant_id'];
$product_id  = (int)($_GET['product_id'] ?? 0);
$location_id = (int)($_GET['location_id'] ?? 0);

if (!$product_id || !$location_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT current_stock, price, last_cost
        FROM product_stocks
        WHERE tenant_id = ? AND product_id = ? AND location_id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([$tenant_id, $product_id, $location_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode([
            'status'  => 'success',
            'available' => 0,
            'price'     => 0,
            'cost'      => 0,
        ]);
        exit;
    }

    echo json_encode([
        'status'    => 'success',
        'available' => (float)$row['current_stock'],
        'price'     => (float)$row['price'],
        'cost'      => (float)$row['last_cost'],
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}