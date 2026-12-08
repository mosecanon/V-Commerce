<?php
require_once __DIR__ . '/inc/dbconn.php';

while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
$tenantId = $_SESSION['tenant_id'] ?? 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.role, u.email, u.phone, u.status, COALESCE(r.name, u.role, 'N/A') AS role_name 
    FROM users u 
    LEFT JOIN roles r ON (u.role = r.id OR u.role = r.name)
    WHERE u.id = ? AND (u.tenant_id = ? OR ? = 0)
    LIMIT 1
");
$stmt->execute([$id, $tenantId, $tenantId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo json_encode([
        'success' => true,
        'data' => [
            'id'        => (int)$user['id'],
            'name'      => $user['name'],
            'role'      => $user['role'],
            'role_name' => $user['role_name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'status'    => ($user['status'] == 1 || $user['status'] === 'success' || $user['status'] === 'active') ? 1 : 0,
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'User not found'
    ]);
}
