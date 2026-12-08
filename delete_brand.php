<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id = $_SESSION['uid'];
$id = intval($_POST['id']);
$password = $_POST['password'] ?? '';

// Verify user password
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
$stmt->execute([$user_id, $tenant_id]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Invalid password"]);
    exit;
}

// Fetch brand before delete for logging
$stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ? AND tenant_id = ?");
$stmt->execute([$id, $tenant_id]);
$brand = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$brand) {
    echo json_encode(["success" => false, "message" => "Brand not found"]);
    exit;
}

// Delete brand
$stmt = $pdo->prepare("DELETE FROM brands WHERE id = ? AND tenant_id = ?");
$stmt->execute([$id, $tenant_id]);

// Log deletion
$stmt = $pdo->prepare("
    INSERT INTO deletion_logs (tenant_id, user_id, entity_type, entity_id, entity_name, deleted_data) 
    VALUES (?, ?, 'brand', ?, ?, ?)
");
$stmt->execute([$tenant_id, $user_id, $id, $brand['name'], json_encode($brand)]);

echo json_encode(["success" => true]);
