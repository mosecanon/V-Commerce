<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

try {
    // Check authentication
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $tenantId = $_SESSION['tenant_id'];
    $currentUserId = $_SESSION['user_id'];
    $userId = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }
    
    // Prevent deactivating self
    if ($userId == $currentUserId) {
        echo json_encode(['success' => false, 'message' => 'You cannot deactivate your own account']);
        exit;
    }
    
    // Get user details before deactivation
    $getUserSql = "SELECT id, name, email, phone, role, status, created_at 
                   FROM users 
                   WHERE id = ? AND tenant_id = ?";
    $getUserStmt = $pdo->prepare($getUserSql);
    $getUserStmt->execute([$userId, $tenantId]);
    $user = $getUserStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found or unauthorized']);
        exit;
    }
    
    // Check if user is already inactive
    if ($user['status'] == 0) {
        echo json_encode(['success' => false, 'message' => 'User is already inactive']);
        exit;
    }
    
    // Store old values for logging
    $oldValues = [
        'status' => $user['status'],
        'updated_at' => $user['updated_at'] ?? null
    ];
    
    // Deactivate user (set status to 0)
    $deactivateSql = "UPDATE users SET 
                      status = 0, 
                      updated_at = NOW() 
                      WHERE id = ? AND tenant_id = ?";
    
    $deactivateStmt = $pdo->prepare($deactivateSql);
    $success = $deactivateStmt->execute([$userId, $tenantId]);
    
    if ($success) {
        // Prepare new values for logging
        $newValues = [
            'status' => 0,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Log the action in action_logs table
        $logSql = "INSERT INTO action_logs 
                   (tenant_id, user_id, action_type, target_table, target_id, description, old_values, new_values, ip_address, user_agent) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $logStmt = $pdo->prepare($logSql);
        
        // Prepare description
        $description = "Deactivated user: {$user['name']} ({$user['email']})";
        
        // Execute log insert
        $logSuccess = $logStmt->execute([
            $tenantId,
            $currentUserId,
            'user_deactivated',
            'users',
            $userId,
            $description,
            json_encode($oldValues),
            json_encode($newValues),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        
        if ($logSuccess) {
            echo json_encode([
                'success' => true,
                'message' => 'User deactivated successfully'
            ]);
        } else {
            // User was deactivated but logging failed
            error_log('Failed to log user deactivation for user ID: ' . $userId);
            echo json_encode([
                'success' => true,
                'message' => 'User deactivated (log failed)'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to deactivate user'
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Deactivate user error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}