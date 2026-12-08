<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
        throw new Exception('User not authenticated');
    }

    if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
        throw new Exception('User session expired');
    }

    $tenant_id = $_SESSION['tenant_id'];
    $user_id = $_SESSION['uid'];
    $action = $_POST['action'] ?? '';

    if ($action !== 'delete_supplier') {
        throw new Exception('Invalid action');
    }

    $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
    $password = $_POST['password'] ?? '';

    // Validation
    if ($supplier_id <= 0) {
        throw new Exception('Invalid supplier ID');
    }

    if (empty($password)) {
        throw new Exception('Password is required');
    }

    // Verify user password
    $user_sql = "SELECT id, password, name FROM users WHERE id = ? AND tenant_id = ? AND status = 1";
    $user_stmt = $pdo->prepare($user_sql);
    $user_stmt->execute([$user_id, $tenant_id]);
    $user = $user_stmt->fetch();

    if (!$user) {
        throw new Exception('User not found or inactive');
    }

    // Verify password - adjust according to your password hashing method
    if (!password_verify($password, $user['password'])) {
        throw new Exception('Invalid password. Please try again.');
    }

    // Get complete supplier data before deletion for logging
    $supplier_sql = "SELECT * FROM suppliers WHERE id = ? AND tenant_id = ?";
    $supplier_stmt = $pdo->prepare($supplier_sql);
    $supplier_stmt->execute([$supplier_id, $tenant_id]);
    $supplier = $supplier_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$supplier) {
        throw new Exception('Supplier not found or access denied');
    }

    // Start transaction to ensure both deletion and logging happen together
    $pdo->beginTransaction();

    try {
        // Log the deletion first
        $log_sql = "INSERT INTO deletion_logs 
                    (tenant_id, user_id, entity_type, entity_id, entity_name, deleted_data, restored, deleted_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 0, NOW())";
        
        $log_stmt = $pdo->prepare($log_sql);
        
        // Prepare the data for logging
        $entity_name = $supplier['name'];
        $deleted_data = json_encode([
            'supplier' => $supplier,
            'deleted_by_user_id' => $user_id,
            'deleted_by_user_name' => $user['name'],
            'deletion_time' => date('Y-m-d H:i:s')
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $log_result = $log_stmt->execute([
            $tenant_id,
            $user_id,
            'supplier',
            $supplier_id,
            $entity_name,
            $deleted_data
        ]);

        if (!$log_result) {
            throw new Exception('Failed to log deletion activity');
        }

        // Perform the deletion
        $delete_sql = "DELETE FROM suppliers WHERE id = ? AND tenant_id = ?";
        $delete_stmt = $pdo->prepare($delete_sql);
        $delete_result = $delete_stmt->execute([$supplier_id, $tenant_id]);

        if (!$delete_result || $delete_stmt->rowCount() === 0) {
            throw new Exception('Failed to delete supplier from database');
        }

        // Commit transaction
        $pdo->commit();

        $response['success'] = true;
        $response['message'] = "Supplier '{$supplier['name']}' has been deleted successfully";
        $response['log_id'] = $pdo->lastInsertId();

    } catch (Exception $e) {
        // Rollback transaction if anything fails
        $pdo->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    error_log("Database error in supplier-delete.php: " . $e->getMessage());
    $response['message'] = 'A database error occurred while deleting the supplier.';
}

echo json_encode($response);
?>