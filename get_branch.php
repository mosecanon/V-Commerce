<?php
require_once "inc/dbconn.php";

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$tenant_id = intval($_SESSION['tenant_id']);
$id = intval($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, name, email, phone, address, status, logo FROM branches WHERE id = :id AND tenant_id = :tenant_id");
$stmt->execute([':id' => $id, ':tenant_id' => $tenant_id]);
$branch = $stmt->fetch(PDO::FETCH_ASSOC);

if ($branch) {
    // Build tenant_dir if needed for logos
    $branch['tenant_dir'] = $tenant_id; 
    echo json_encode(['success' => true, 'data' => $branch]);
} else {
    echo json_encode(['success' => false, 'msg' => 'Branch not found']);
}
