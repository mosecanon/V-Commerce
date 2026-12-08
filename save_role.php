<?php
require_once "inc/dbconn.php";
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('create_roles');

header("Content-Type: application/json");

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(["success" => false, "msg" => "Unauthorized"]);
    exit;
}

$tenant_id = intval($_SESSION['tenant_id']);

// Check role creation entitlement (Restricted on Free plan)
$roleCheck = EntitlementService::canCreateRole($tenant_id);
if (!$roleCheck['allowed']) {
    EntitlementService::respondLimitReached($roleCheck);
}

$name = trim($_POST['name'] ?? '');
$status = isset($_POST['status']) && $_POST['status'] === 'on' ? 'active' : 'inactive';

if ($name === '') {
    echo json_encode(["success" => false, "msg" => "Role name is required"]);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO roles (tenant_id, name, status) VALUES (:tenant_id, :name, :status)");
    $stmt->execute([
        ":tenant_id" => $tenant_id,
        ":name" => $name,
        ":status" => $status
    ]);
    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "msg" => "Error: " . $e->getMessage()]);
}
