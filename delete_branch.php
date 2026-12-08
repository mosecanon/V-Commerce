<?php
require_once "inc/dbconn.php";
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'], $_SESSION['uid'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$tenant_id = intval($_SESSION['tenant_id']);
$user_id   = intval($_SESSION['uid']);
$branch_id = intval($_POST['id'] ?? 0);
$password  = $_POST['password'] ?? '';

if ($branch_id <= 0 || $password === '') {
    echo json_encode(['success' => false, 'msg' => 'Missing data']);
    exit;
}

// Verify password
$stmt = $pdo->prepare("SELECT password FROM users WHERE id=:uid AND tenant_id=:tid LIMIT 1");
$stmt->execute([':uid' => $user_id, ':tid' => $tenant_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'msg' => 'Incorrect password']);
    exit;
}

// Delete branch
$stmt = $pdo->prepare("DELETE FROM branches WHERE id=:bid AND tenant_id=:tid");
if ($stmt->execute([':bid' => $branch_id, ':tid' => $tenant_id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'msg' => 'Failed to delete branch']);
}
