<?php
require '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    // Get user ID from GET or POST
    $id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
    
    if ($id <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid user ID"
        ]);
        exit;
    }
    
    // Check tenant ownership if needed
    $tenantId = $_SESSION['tenant_id'] ?? null;
    
    if ($tenantId) {
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.role, u.email, u.phone, u.status, COALESCE(r.name, u.role, 'N/A') as role_name 
                               FROM users u 
                               LEFT JOIN roles r ON (u.role = r.id OR u.role = r.name)
                               WHERE u.id = ? AND u.tenant_id = ?");
        $stmt->execute([$id, $tenantId]);
    } else {
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.role, u.email, u.phone, u.status, COALESCE(r.name, u.role, 'N/A') as role_name 
                               FROM users u 
                               LEFT JOIN roles r ON (u.role = r.id OR u.role = r.name)
                               WHERE u.id = ?");
        $stmt->execute([$id]);
    }
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo json_encode([
            'success' => true,
            'data' => [
                'id'     => (int)$user['id'],
                'name'   => $user['name'],
                'role'   => $user['role'],
                'role_name' => $user['role_name'] ?? 'N/A',
                'email'  => $user['email'],
                'phone'  => $user['phone'],
                'status' => ($user['status'] == 1 || $user['status'] === 'success' || $user['status'] === 'active') ? 1 : 0,
            ]
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "User not found"
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Get user error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "Database error occurred"
    ]);
} catch (Exception $e) {
    error_log("Get user error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "An error occurred"
    ]);
}
exit;