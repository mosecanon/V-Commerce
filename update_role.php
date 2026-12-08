<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('write_roles');
header('Content-Type: application/json');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id    = (int)($_POST['id'] ?? 0);
$name  = trim($_POST['name'] ?? '');
$status = isset($_POST['status']) && $_POST['status'] === 'on' ? 'active' : 'inactive';

if (!$id || $name === '') {
    echo json_encode(["success" => false, "msg" => "Role ID and Name are required."]);
    exit;
}

$stmt = $pdo->prepare("UPDATE roles SET name = ?, status = ? WHERE id = ? AND tenant_id = ?");
$updated = $stmt->execute([$name, $status, $id, $tenant_id]);

if ($updated) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "msg" => "Update failed"]);
}
