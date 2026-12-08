<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['status'=>'error','message'=>'Missing id']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            ps.*,
            ps.price AS branch_price,
            p.name   AS product_name,
            p.sku    AS sku,
            p.unit   AS unit,
            p.price  AS base_price,
            p.cost   AS base_cost,
            l.name   AS location_name,
            l.type   AS location_type,
            u.name   AS updated_by_name
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        LEFT  JOIN users     u ON u.id = ps.updated_by
        WHERE ps.id = :id AND ps.tenant_id = :tid
        LIMIT 1
    ");
    $stmt->execute(['id' => $id, 'tid' => $tenant_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['status'=>'error','message'=>'Not found']);
        exit;
    }

    // Normalise
    $row['id']            = (int)$row['id'];
    $row['product_id']    = (int)$row['product_id'];
    $row['location_id']   = (int)$row['location_id'];
    $row['opening_stock'] = (float)$row['opening_stock'];
    $row['stock_in']      = (float)$row['stock_in'];
    $row['stock_out']     = (float)$row['stock_out'];
    $row['current_stock'] = (float)$row['current_stock'];
    $row['reorder_level'] = (float)$row['reorder_level'];
    $row['branch_price']  = (float)$row['branch_price'];
    $row['base_price']    = (float)$row['base_price'];
    $row['last_cost']     = (float)$row['last_cost'];

    echo json_encode(['status'=>'success','data'=>$row]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}