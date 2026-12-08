<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id = $_SESSION['uid'];

try {
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST; // Fallback to POST data
    }
    
    // Validate required parameters
    if (!isset($input['ids']) || !isset($input['password'])) {
        throw new Exception('Missing required parameters');
    }
    
    $ids = $input['ids'];
    $password = $input['password'];
    
    if (empty($ids)) {
        throw new Exception('No brands selected');
    }
    
    if (empty($password)) {
        throw new Exception('Password is required');
    }
    
    // Verify user password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$user_id, $tenant_id]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        throw new Exception('Invalid password');
    }
    
    // Ensure all IDs are integers
    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, function($id) {
        return $id > 0;
    });
    
    if (empty($ids)) {
        throw new Exception('Invalid brand IDs');
    }
    
    // Fetch brands before deletion for logging
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $query = "SELECT * FROM brands WHERE id IN ($placeholders) AND tenant_id = ?";
    $params = array_merge($ids, [$tenant_id]);
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($brands)) {
        throw new Exception('No brands found for deletion');
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Delete brands
        $deleteQuery = "DELETE FROM brands WHERE id IN ($placeholders) AND tenant_id = ?";
        $deleteParams = array_merge($ids, [$tenant_id]);
        
        $deleteStmt = $pdo->prepare($deleteQuery);
        $deleteStmt->execute($deleteParams);
        $deletedCount = $deleteStmt->rowCount();
        
        // Log each deletion
        $logStmt = $pdo->prepare("
            INSERT INTO deletion_logs 
            (tenant_id, user_id, entity_type, entity_id, entity_name, deleted_data, deleted_at) 
            VALUES (?, ?, 'brand', ?, ?, ?, NOW())
        ");
        
        foreach ($brands as $brand) {
            $logStmt->execute([
                $tenant_id,
                $user_id,
                $brand['id'],
                $brand['name'],
                json_encode($brand, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        // Log user activity
        $activityStmt = $pdo->prepare("
            INSERT INTO user_activities 
            (tenant_id, user_id, activity_type, description, ip_address, user_agent, created_at) 
            VALUES (?, ?, 'bulk_delete', ?, ?, ?, NOW())
        ");
        
        $activityStmt->execute([
            $tenant_id,
            $user_id,
            "Deleted {$deletedCount} brands: " . implode(', ', array_column($brands, 'name')),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Brands deleted successfully',
            'deleted' => $deletedCount,
            'logged' => count($brands)
        ]);
        
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        throw new Exception('Transaction failed: ' . $e->getMessage());
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}