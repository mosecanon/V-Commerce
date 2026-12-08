<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_GET['id']) || !isset($_SESSION['tenant_id'])) {
    echo json_encode(['status'=>'error','message'=>'Invalid request']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$product_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT 
            p.id AS product_id,
            p.name,
            p.sku,
            p.price,
            p.cost,
            p.unit,
            p.reorder_level AS product_reorder_level,
            p.updated_at AS last_price_update,
            u1.name AS updated_by_name,
            ps.location_id,
            l.name AS location_name,
            ps.opening_stock,
            ps.stock_in,
            ps.stock_out,
            ps.current_stock,
            ps.reorder_level,
            ps.last_updated,
            ps.last_cost,
            ps.reserved,
            ps.allocated,
            ps.on_hold,
            ps.valuation_method,
            ps.currency,
            ps.created_by,
            u2.name AS created_by_name
        FROM products p
        LEFT JOIN product_stocks ps 
            ON p.id = ps.product_id AND p.tenant_id = ps.tenant_id
        LEFT JOIN locations l 
            ON ps.location_id = l.id
        LEFT JOIN users u1 
            ON ps.updated_by = u1.id
        LEFT JOIN users u2 
            ON ps.created_by = u2.id
        WHERE p.id = :pid AND p.tenant_id = :tid
    ");
    $stmt->execute(['pid'=>$product_id, 'tid'=>$tenant_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo json_encode(['status'=>'error','message'=>'No records found']);
        exit;
    }

    echo json_encode(['status'=>'success','data'=>$rows]);

} catch (Exception $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
