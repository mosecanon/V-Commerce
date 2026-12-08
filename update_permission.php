<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('write_roles');
header('Content-Type: application/json');

function respond($status, $msg = '', $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'msg' => $msg], $extra));
    exit;
}

$roleId     = (int)($_POST['role_id'] ?? 0);
$tenantId   = (int)($_POST['tenant_id'] ?? 0);
$permId     = (int)($_POST['permission_id'] ?? 0);
$granted    = (int)($_POST['granted'] ?? 0);
$isAllowAll = (int)($_POST['is_allow_all'] ?? 0);

// ✅ Tenant check
if (empty($_SESSION['tenant_id']) || $_SESSION['tenant_id'] != $tenantId) {
    respond('error', 'Unauthorized tenant');
}

// ✅ Ensure role belongs to tenant
$stmt = $pdo->prepare("SELECT COUNT(*) FROM roles WHERE id=? AND tenant_id=?");
$stmt->execute([$roleId, $tenantId]);
if ($stmt->fetchColumn() == 0) {
    respond('error', 'Invalid role');
}

// ✅ Get module + name for this permission
$stmt = $pdo->prepare("SELECT module, name FROM permissions WHERE id=? LIMIT 1");
$stmt->execute([$permId]);
$permData = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$permData) respond('error', 'Invalid permission');

$module = $permData['module'];
$permName = $permData['name'];
$allowAllName = "all_" . $module;

try {
    $pdo->beginTransaction();

    // CASE 1: Allow All enabled
    if ($isAllowAll && $granted == 1 && $module) {
        $stmt = $pdo->prepare("
            DELETE rp FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id=? AND rp.tenant_id=? AND p.module=? AND p.name != ?
        ");
        $stmt->execute([$roleId, $tenantId, $module, $allowAllName]);
    }

    // CASE 2: Child toggled OFF while allow_all is active
    if (!$isAllowAll && $granted == 0 && $module) {
        $stmt = $pdo->prepare("
            SELECT rp.id 
            FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id=? AND rp.tenant_id=? AND p.module=? AND p.name=?
            LIMIT 1
        ");
        $stmt->execute([$roleId, $tenantId, $module, $allowAllName]);
        $allowAllId = $stmt->fetchColumn();

        if ($allowAllId) {
            $pdo->prepare("UPDATE role_permissions SET granted=0 WHERE id=?")
                ->execute([$allowAllId]);

            $children = $pdo->prepare("SELECT id FROM permissions WHERE module=? AND name != ?");
            $children->execute([$module, $allowAllName]);
            foreach ($children->fetchAll(PDO::FETCH_ASSOC) as $child) {
                $childGranted = ($child['id'] == $permId) ? 0 : 1;
                upsertPermission($pdo, $roleId, $tenantId, $child['id'], $childGranted);
            }
        }
    }

    // Default upsert
    upsertPermission($pdo, $roleId, $tenantId, $permId, $granted);

    $pdo->commit();
    if (function_exists('cache_forget')) {
        cache_forget("tenant:{$tenantId}:role:{$roleId}:granted_perms");
    }
    if (function_exists('cache_bump')) {
        cache_bump('permissions', $tenantId);
    }
    respond('success', '', ['granted' => $granted, 'is_allow_all' => $isAllowAll]);
} catch (Exception $e) {
    $pdo->rollBack();
    respond('error', $e->getMessage());
}

function upsertPermission($pdo, $roleId, $tenantId, $permId, $granted) {
    $stmt = $pdo->prepare("
        INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE granted = VALUES(granted)
    ");
    return $stmt->execute([$roleId, $permId, $tenantId, $granted]);
}
?>
