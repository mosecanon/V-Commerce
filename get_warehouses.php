<?php
require 'inc/dbconn.php';

$branchId = $_POST['branch_id'] ?? 0;

$stmt = $pdo->prepare("SELECT id, name FROM warehouses WHERE branch_id = ? AND status = 1 ORDER BY name ASC");
$stmt->execute([$branchId]);
$warehouses = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($warehouses);
