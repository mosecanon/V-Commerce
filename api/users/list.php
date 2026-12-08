<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $roleFilter = isset($_GET['role']) ? trim($_GET['role']) : '';

    // Base query
    $sql = "
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            r.name AS role_name,
            u.status,
            u.created_at
        FROM users u
        LEFT JOIN roles r 
            ON (r.name = u.role OR r.id = u.role)
            AND r.tenant_id = u.tenant_id
        WHERE 1=1
    ";
    $params = [];

    // Tenant filter
    if ($tenant_id > 0) {
        $sql .= " AND u.tenant_id = ?";
        $params[] = $tenant_id;
    }

    // Role filter
    if ($roleFilter !== '') {
        $sql .= " AND (u.role = ? OR r.name = ?)";
        $params[] = $roleFilter;
        $params[] = $roleFilter;
    }

    $sql .= " ORDER BY u.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'count' => count($users),
        'data' => $users,
        'extra' => $roleFilter
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
