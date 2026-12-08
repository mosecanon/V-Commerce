<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $customerId = intval($_POST['id'] ?? 0);
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    $userId = (int)($_SESSION['uid'] ?? 0);
    
    if ($customerId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
        exit;
    }
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'User session expired. Please log in again.']);
        exit;
    }

    if (!hasPermission('delete_customers') && !hasPermission('write_customers')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized: You lack permission to delete customers.']);
        exit;
    }

    // Optional password verification if password was passed
    $password = trim($_POST['password'] ?? '');
    if (!empty($password)) {
        $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
        if ($user && !password_verify($password, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid password confirmation']);
            exit;
        }
    }

    // Check if customer exists
    $checkStmt = $pdo->prepare("
        SELECT id, name, first_name, last_name, customer_code 
        FROM customers 
        WHERE id = ? AND (status != 'deleted' OR status IS NULL)
          AND tenant_id = ?
    ");
    $checkStmt->execute([$customerId, $tenantId]);
    $customer = $checkStmt->fetch();
    
    if (!$customer) {
        echo json_encode(['success' => false, 'message' => 'Customer not found or already deleted']);
        exit;
    }

    // Soft delete
    $deleteStmt = $pdo->prepare("
        UPDATE customers 
        SET 
            status = 'deleted',
            deleted_at = NOW(),
            updated_at = NOW(),
            updated_by = ?
        WHERE id = ?
    ");
    
    $deleteStmt->execute([$userId, $customerId]);
    $custName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?: ($customer['name'] ?? 'Customer');
    
    echo json_encode([
        'success' => true, 
        'message' => 'Customer deleted successfully',
        'customer_name' => $custName,
        'customer_code' => $customer['customer_code'] ?? ''
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}