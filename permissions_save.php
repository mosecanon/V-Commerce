<?php
require "inc/dbconn.php";

$role_id   = intval($_POST['role_id'] ?? 0);
$tenant_id = $_SESSION['tenant_id'] ?? 0;
$perms     = $_POST['permissions'] ?? [];

if (!$role_id || !$tenant_id) {
    echo json_encode(["success" => false, "msg" => "Invalid request"]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Delete old role permissions (safety: scoped by tenant)
    $stmt = $pdo->prepare("DELETE rp FROM role_permissions rp 
                           JOIN roles r ON rp.role_id = r.id 
                           WHERE rp.role_id = :role_id AND r.tenant_id = :tenant_id");
    $stmt->execute([
        'role_id'   => $role_id,
        'tenant_id' => $tenant_id
    ]);

    // Insert new
    $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id, tenant_id) 
                           VALUES (:role_id, :permission_id, :tenant_id)");

    foreach ($perms as $pid) {
        $stmt->execute([
            'role_id'       => $role_id,
            'permission_id' => intval($pid),
            'tenant_id'     => $tenant_id
        ]);
    }

    $pdo->commit();

    if (function_exists('cache_bump')) {
        cache_bump('permissions', $tenant_id);
    }

    echo json_encode(["success" => true, "msg" => "Permissions updated"]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "msg" => "Error: " . $e->getMessage()]);
}
