<?php
require_once __DIR__ . '/inc/dbconn.php';

while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');

$tenantId = $_SESSION['tenant_id'] ?? 0;
if (!$tenantId) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$id       = (int)($_POST['id'] ?? 0);
$name     = trim($_POST['name'] ?? '');
$role     = trim($_POST['role'] ?? ($_POST['role_id'] ?? ''));
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$status   = isset($_POST['status']) && ($_POST['status'] == '1' || $_POST['status'] === 'on' || $_POST['status'] === true) ? 1 : 0;
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

if ($id <= 0 || empty($name) || empty($email)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Required fields missing']);
    exit;
}

if (!empty($password)) {
    if (!empty($confirm) && $password !== $confirm) {
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Passwords do not match']);
        exit;
    }
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET name=?, role=?, email=?, phone=?, status=?, password=?, updated_at=NOW() WHERE id=? AND tenant_id=?");
    $stmt->execute([$name, $role, $email, $phone, $status, $hashed, $id, $tenantId]);
} else {
    $stmt = $pdo->prepare("UPDATE users SET name=?, role=?, email=?, phone=?, status=?, updated_at=NOW() WHERE id=? AND tenant_id=?");
    $stmt->execute([$name, $role, $email, $phone, $status, $id, $tenantId]);
}

echo json_encode(['success' => true, 'status' => 'success', 'message' => 'User updated successfully']);
