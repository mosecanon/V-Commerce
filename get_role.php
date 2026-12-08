<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    echo json_encode(["success" => false, "msg" => "Invalid request"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, status FROM roles WHERE id = ? AND tenant_id = ? LIMIT 1");
$stmt->execute([$id, $tenant_id]);
$role = $stmt->fetch(PDO::FETCH_ASSOC);

if ($role) {
    echo json_encode(["success" => true, "role" => $role]);
} else {
    echo json_encode(["success" => false, "msg" => "Role not found"]);
}
