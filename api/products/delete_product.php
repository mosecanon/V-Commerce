<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';  

header('Content-Type: application/json');

// Get tenant ID from session
$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

// Get user ID from session
$user_id = $_SESSION['uid'] ?? null;
if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'User not authenticated']);
    exit;
}

try {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        // Try regular POST
        $product_id = $_POST['id'] ?? null;
        $password = $_POST['password'] ?? null;
    } else {
        $product_id = $input['id'] ?? null;
        $password = $input['password'] ?? null;
    }
    
    if (!$product_id) {
        echo json_encode(['success' => false, 'error' => 'Product ID is required']);
        exit;
    }
    
    if (empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Password is required to delete this product']);
        exit;
    }
    
    // Verify product exists and belongs to this tenant
    $checkStmt = $pdo->prepare("SELECT id, name, sku FROM products WHERE id = ? AND tenant_id = ?");
    $checkStmt->execute([$product_id, $tenant_id]);
    $product = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Product not found or you do not have permission to delete it']);
        exit;
    }
    
    // Verify user's password
    $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $userStmt->execute([$user_id, $tenant_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'error' => 'Incorrect password. Please try again.']);
        exit;
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // 1. Delete product images from database
        $imgStmt = $pdo->prepare("SELECT filename FROM product_images WHERE product_id = ?");
        $imgStmt->execute([$product_id]);
        $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Delete image files from server
        foreach ($images as $image) {
            $filePath = "product_images/" . $image;
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }
        
        // Delete image records
        $delImgStmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
        $delImgStmt->execute([$product_id]);
        
        // 2. Delete product inventory (if table exists)
        try {
            $delInvStmt = $pdo->prepare("DELETE FROM product_inventory WHERE product_id = ? AND tenant_id = ?");
            $delInvStmt->execute([$product_id, $tenant_id]);
        } catch (PDOException $e) {
            // Table might not exist, ignore
        }
        
        // 3. Delete product stocks (if table exists)
        try {
            $delStockStmt = $pdo->prepare("DELETE FROM product_stocks WHERE product_id = ? AND tenant_id = ?");
            $delStockStmt->execute([$product_id, $tenant_id]);
        } catch (PDOException $e) {
            // Table might not exist, ignore
        }
        
        // 4. Delete product variations (if table exists)
        try {
            $delVarStmt = $pdo->prepare("DELETE FROM product_variations WHERE product_id = ? AND tenant_id = ?");
            $delVarStmt->execute([$product_id, $tenant_id]);
        } catch (PDOException $e) {
            // Table might not exist, ignore
        }
        
        // 5. Finally delete the product
        $delProductStmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND tenant_id = ?");
        $delProductStmt->execute([$product_id, $tenant_id]);
        
        // Commit transaction
        $pdo->commit();
        cache_bump('products', $tenant_id);
        echo json_encode([
            'success' => true,
            'message' => 'Product "' . $product['name'] . '" deleted successfully'
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        throw $e;
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Error: ' . $e->getMessage()
    ]);
}
?>