<?php
require_once '../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = 1;//$_POST['tenant_id'] ?? null;
$location_id =2;// $_POST['location_id'] ?? null;
$user_id =1;// $_POST['user_id'] ?? null;

if (!$tenant_id || !$location_id || !$user_id) {
  echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
  exit;
}

$stmt = $pdo->prepare("
  SELECT order_no, total, created_at 
  FROM orders 
  WHERE tenant_id = ? AND location_id = ? AND created_by = ? 
  ORDER BY id DESC LIMIT 1
");
$stmt->execute([$tenant_id, $location_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if ($order) {
  echo json_encode(['status' => 'success', 'order' => $order]);
} else {
  echo json_encode(['status' => 'error', 'message' => 'No recent order found.']);
}
?>
