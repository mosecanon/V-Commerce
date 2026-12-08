<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('delete_roles');
header('Content-Type: application/json');

$user_id   = (int)($_SESSION['uid'] ?? 0);
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$role_id   = (int)($_POST['id'] ?? 0);
$password  = $_POST['password'] ?? '';

if (!$user_id || !$role_id || !$password) {
    echo json_encode(["success" => false, "message" => "Missing or invalid data."]);
    exit;
}

// Step 1: Verify user password
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Invalid password entered."]);
    exit;
}

// Step 2: Delete role
$stmt = $pdo->prepare("DELETE FROM roles WHERE id = ? AND tenant_id = ?");
$deleted = $stmt->execute([$role_id, $tenant_id]);

echo json_encode([
    "success" => $deleted,
    "message" => $deleted ? "Role deleted successfully" : "Failed to delete role"
]);
