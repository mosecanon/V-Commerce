<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/permission_helper.php';
requirePermission('write_roles');

$data = json_decode(file_get_contents('php://input'), true);

$roleId = (int)($data['role_id'] ?? 0);
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);
$permissionIds = $data['permission_ids'] ?? [];
$granted = (int)($data['granted'] ?? 0);

if ($tenantId <= 0 || $roleId <= 0 || empty($permissionIds)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters or unauthorized']);
    exit;
}

// Verify role belongs to tenant
$rCheck = $pdo->prepare("SELECT id FROM roles WHERE id = ? AND tenant_id = ?");
$rCheck->execute([$roleId, $tenantId]);
if (!$rCheck->fetchColumn()) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid role']);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO role_permissions (role_id, tenant_id, permission_id, granted)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE granted = VALUES(granted)
    ");

    foreach ($permissionIds as $pid) {
        $stmt->execute([$roleId, $tenantId, (int)$pid, $granted]);
    }

    $pdo->commit();
    if (function_exists('cache_forget')) {
        cache_forget("tenant:{$tenantId}:role:{$roleId}:granted_perms");
    }
    if (function_exists('cache_bump')) {
        cache_bump('permissions', $tenantId);
    }
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
