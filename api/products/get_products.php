<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get query parameters with defaults
    $simple = isset($_GET['simple']) ? filter_var($_GET['simple'], FILTER_VALIDATE_BOOLEAN) : false;
    $active_only = isset($_GET['active_only']) ? filter_var($_GET['active_only'], FILTER_VALIDATE_BOOLEAN) : true;
    $search = $_GET['search'] ?? null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 1000;
    
    // Build base conditions
    $conditions = ["p.tenant_id = ?"];
    $params = [$tenantId];
    
    // Active products filter
    if ($active_only) {
        $conditions[] = "p.status = 1";
    }
    
    // Search filter
    if ($search && !empty(trim($search))) {
        $conditions[] = "(p.name LIKE ? OR p.sku LIKE ?)";
        $searchTerm = "%" . trim($search) . "%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $whereClause = implode(' AND ', $conditions);
    
    // Simple query for dropdowns (optimized)
    if ($simple) {
        $query = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.price,
                p.quantity as instock_qty,
                COALESCE(b.name, 'N/A') as brand_name,
                COALESCE(c.name, 'N/A') as category_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE $whereClause
            ORDER BY p.name ASC
            LIMIT ?
        ";
    } else {
        // Full product details
        $query = "
            SELECT 
                p.id,
                p.sku,
                p.name,
                p.description,
                p.unit,
                p.price,
                p.cost,
                p.quantity as instock_qty,
                p.reorder_level,
                p.barcode,
                p.images,
                p.status,
                p.created_at,
                COALESCE(b.name, 'N/A') as brand_name,
                COALESCE(c.name, 'N/A') as category_name
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE $whereClause
            ORDER BY p.name ASC
            LIMIT ?
        ";
    }
    
    $params[] = $limit;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process images for full query
    if (!$simple) {
        foreach ($products as &$product) {
            $product['images'] = $this->parseImages($product['images']);
        }
        unset($product);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $products,
        'total' => count($products),
        'filters_applied' => [
            'simple' => $simple,
            'active_only' => $active_only,
            'search' => $search,
            'limit' => $limit
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Products API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error loading products: ' . $e->getMessage()
    ]);
}

/**
 * Parse images JSON string into array
 */
function parseImages($imagesJson) {
    if (empty($imagesJson)) {
        return [];
    }
    
    try {
        $images = json_decode($imagesJson, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($images)) ? $images : [];
    } catch (Exception $e) {
        return [];
    }
}
?>