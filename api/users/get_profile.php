<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

$user_id   = $_SESSION['uid'] ?? null;
$tenant_id = $_SESSION['tenant_id'] ?? null;

if (!$user_id || !$tenant_id) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.profile_image,
            r.name AS role_name
        FROM users u
        INNER JOIN roles r ON u.role = r.id
        WHERE u.id = :user_id AND u.tenant_id = :tenant_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user_id, ':tenant_id' => $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo json_encode(['status' => 'success', 'data' => $user]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
