<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

try {
    if (!isset($_SESSION['tenant_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $tenantId = $_SESSION['tenant_id'];
    $userId = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = intval($_POST['role'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    
    if (empty($name) || empty($email) || empty($phone) || $role <= 0) {
        echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
        exit;
    }
    
    // Check if email already exists for another user
    $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? AND tenant_id = ?");
    $checkEmail->execute([$email, $userId, $tenantId]);
    
    if ($checkEmail->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    
    // Build update query
    $updateData = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'role' => $role,
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Add password if provided
    if (!empty($password)) {
        $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
    }
    
    // Prepare SET clause
    $setClause = [];
    $params = [];
    foreach ($updateData as $key => $value) {
        $setClause[] = "$key = ?";
        $params[] = $value;
    }
    
    // Add user ID and tenant ID to params
    $params[] = $userId;
    $params[] = $tenantId;
    
    $sql = "UPDATE users SET " . implode(', ', $setClause) . " WHERE id = ? AND tenant_id = ?";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute($params);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'User updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update user'
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Update user error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}