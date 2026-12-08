<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id   = $_SESSION['tenant_id'];
$product_id  = (int)($_GET['product_id'] ?? 0);
$location_id = (int)($_GET['location_id'] ?? 0);

if ($product_id <= 0 || $location_id <= 0) {
    echo json_encode(['status'=>'error','message'=>'Missing product_id or location_id']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        p.price   AS base_price,
        p.cost    AS base_cost,
        ps.price  AS branch_price,
        ps.last_cost AS branch_cost
    FROM products p
    LEFT JOIN product_stocks ps 
        ON ps.product_id = p.id 
       AND ps.location_id = :lid 
       AND ps.tenant_id = :tid
    WHERE p.id = :pid AND p.tenant_id = :tid
    LIMIT 1
");
$stmt->execute(['lid'=>$location_id, 'tid'=>$tenant_id, 'pid'=>$product_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['status'=>'error','message'=>'Product not found']);
    exit;
}

$branch_price = (float)($row['branch_price'] ?? 0);
$base_price   = (float)($row['base_price'] ?? 0);
$branch_cost  = (float)($row['branch_cost'] ?? 0);
$base_cost    = (float)($row['base_cost'] ?? 0);

$price  = $branch_price > 0 ? $branch_price : $base_price;
$cost   = $branch_cost  > 0 ? $branch_cost  : $base_cost;
$source = $branch_price > 0 ? 'branch' : 'global';

echo json_encode([
    'status'  => 'success',
    'price'   => $price,
    'cost'    => $cost,
    'source'  => $source,
    'branch_price' => $branch_price,
    'base_price'   => $base_price,
]);