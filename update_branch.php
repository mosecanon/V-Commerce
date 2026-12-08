<?php
require_once "inc/dbconn.php";
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$tenant_id = intval($_SESSION['tenant_id']);
$id = intval($_POST['id'] ?? 0);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$status = trim($_POST['status'] ?? '1');

// Validate
if ($id <= 0 || $name === '' || $phone === '') {
    echo json_encode(['success' => false, 'msg' => 'Required fields missing']);
    exit;
}

// Handle logo upload if exists
$logoFile = null;
if (!empty($_FILES['logo']['name'])) {
    $uploadDir = __DIR__ . "../uploads/{$tenant_id}_tenant/branches/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $filename = uniqid() . "_" . basename($_FILES['logo']['name']);
    $targetFile = $uploadDir . $filename;

    if (move_uploaded_file($_FILES['logo']['tmp_name'], $targetFile)) {
        $logoFile = $filename;
    } else {
        echo json_encode(['success' => false, 'msg' => 'Logo upload failed']);
        exit;
    }
}

// Build SQL
$sql = "UPDATE branches SET name=:name, email=:email, phone=:phone, address=:address, status=:status";
$params = [
    ':name' => $name,
    ':email' => $email,
    ':phone' => $phone,
    ':address' => $address,
    ':status' => $status,
    ':id' => $id,
    ':tenant_id' => $tenant_id
];

if ($logoFile) {
    $sql .= ", logo=:logo";
    $params[':logo'] = $logoFile;
}

$sql .= " WHERE id=:id AND tenant_id=:tenant_id";

$stmt = $pdo->prepare($sql);
if ($stmt->execute($params)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'msg' => 'Database update failed']);
}
