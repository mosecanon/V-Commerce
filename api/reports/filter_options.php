<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get locations
    $locationsQuery = "SELECT id, name FROM locations WHERE tenant_id = ? AND status = 1 ORDER BY name";
    $locationsStmt = $pdo->prepare($locationsQuery);
    $locationsStmt->execute([$tenantId]);
    $locations = $locationsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get products (limited to 100 for performance)
    $productsQuery = "
        SELECT id, name, sku 
        FROM products 
        WHERE tenant_id = ? AND status = 1 
        ORDER BY name 
        LIMIT 100
    ";
    $productsStmt = $pdo->prepare($productsQuery);
    $productsStmt->execute([$tenantId]);
    $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories
    $categoriesQuery = "
        SELECT id, name 
        FROM categories 
        WHERE tenant_id = ? AND status = 1 
        ORDER BY name
    ";
    $categoriesStmt = $pdo->prepare($categoriesQuery);
    $categoriesStmt->execute([$tenantId]);
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get brands
    $brandsQuery = "
        SELECT id, name 
        FROM brands 
        WHERE tenant_id = ? AND status = 1 
        ORDER BY name
    ";
    $brandsStmt = $pdo->prepare($brandsQuery);
    $brandsStmt->execute([$tenantId]);
    $brands = $brandsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'locations' => $locations,
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Filter options error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load filter options'
    ]);
}
?>