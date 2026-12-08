<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    // ✅ Check if logged in
    $user_id   = $_SESSION['uid'] ?? null;
    $tenant_id = $_SESSION['tenant_id'] ?? null;

    if (!$user_id || !$tenant_id) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    // ✅ Validate input
    $permission_name = $_GET['permission'] ?? null;
    if (!$permission_name) {
        echo json_encode(['status' => 'error', 'message' => 'Missing permission name']);
        exit;
    }

    // ✅ Get user role
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id AND tenant_id = :tenant_id");
    $stmt->execute([':id' => $user_id, ':tenant_id' => $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    $role_id = $user['role'];

    // ✅ Check permission mapping
    $sql = "
        SELECT rp.granted
        FROM role_permissions rp
        INNER JOIN permissions p ON p.id = rp.permission_id
        WHERE 
            rp.role_id = :role_id 
            AND rp.tenant_id = :tenant_id 
            AND p.name = :permission_name
            AND rp.granted = 1
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':role_id' => $role_id,
        ':tenant_id' => $tenant_id,
        ':permission_name' => $permission_name
    ]);

    $allowed = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'granted' => $allowed ? true : false,
        'permission' => $permission_name
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
