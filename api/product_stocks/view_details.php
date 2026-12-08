<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_GET['id']) || !isset($_SESSION['tenant_id'])) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing ID or unauthorized']);
    exit;
}

$id = (int)$_GET['id'];
$tenant_id = $_SESSION['tenant_id'];

$stmt = $pdo->prepare("
    SELECT psm.*, 
           pr.name AS product_name,
           u1.name AS requested_by_name,
           u2.name AS approved_by_name,
           loc.name AS location_name
    FROM pending_stock_movements psm
    LEFT JOIN products pr ON pr.id = psm.product_id
    LEFT JOIN users u1 ON u1.id = psm.requested_by
    LEFT JOIN users u2 ON u2.id = psm.approved_by
    LEFT JOIN locations loc ON loc.id = psm.location_id
    WHERE psm.id = :id AND psm.tenant_id = :tid
");
$stmt->execute(['id'=>$id,'tid'=>$tenant_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo json_encode(['status'=>'error','message'=>'Not found']);
    exit;
}

echo json_encode(['status'=>'success','data'=>$data]);
