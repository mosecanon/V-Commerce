<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

try {
    // Get categories
    $catStmt = $pdo->prepare("SELECT id, name FROM categories WHERE tenant_id = ? AND status = 1 ORDER BY name");
    $catStmt->execute([$tenant_id]);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get brands
    $brandStmt = $pdo->prepare("SELECT id, name FROM brands WHERE tenant_id = ? AND status = 1 ORDER BY name");
    $brandStmt->execute([$tenant_id]);
    $brands = $brandStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get users
    $userStmt = $pdo->prepare("SELECT id, name FROM users WHERE tenant_id = ? AND status = 1 ORDER BY name");
    $userStmt->execute([$tenant_id]);
    $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'categories' => $categories,
            'brands' => $brands,
            'users' => $users
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Filters error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to load filters']);
}
?>