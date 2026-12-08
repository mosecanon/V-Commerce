<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get filter parameters
    $locationId = $_POST['location_id'] ?? $_GET['location_id'] ?? null;
    $categoryId = $_POST['category_id'] ?? $_GET['category_id'] ?? null;
    $brandId = $_POST['brand_id'] ?? $_GET['brand_id'] ?? null;
    $productId = $_POST['product_id'] ?? $_GET['product_id'] ?? null;
    $alertStatus = $_POST['alert_status'] ?? $_GET['alert_status'] ?? 'all';
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 50);
    $offset = ($page - 1) * $perPage;

    // Build WHERE conditions
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "ps.tenant_id = ?",
        "l.tenant_id = ?",
        "ps.deleted_at IS NULL",
        "l.deleted_at IS NULL",
        "ps.current_stock IS NOT NULL"
    ];
    
    $params = [$tenantId, $tenantId, $tenantId];
    $countParams = [$tenantId, $tenantId, $tenantId];
    
    // Alert status filter
    if ($alertStatus !== 'all') {
        switch ($alertStatus) {
            case 'out_of_stock':
                $conditions[] = "ps.current_stock <= 0";
                break;
            case 'below_reorder':
                $conditions[] = "ps.current_stock > 0";
                $conditions[] = "ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level)";
                break;
            case 'low_stock':
                $conditions[] = "ps.current_stock > COALESCE(ps.reorder_level, p.reorder_level)";
                $conditions[] = "ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5)";
                break;
            case 'normal_stock':
                $conditions[] = "ps.current_stock > (COALESCE(ps.reorder_level, p.reorder_level) * 1.5)";
                break;
        }
    } else {
        // Show only products that need attention (out of stock or below/near reorder level)
        $conditions[] = "(ps.current_stock <= 0 OR ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5))";
    }
    
    // Location filter
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "ps.location_id = ?";
        $params[] = $locationId;
        $countParams[] = $locationId;
    }
    
    // Category filter
    if ($categoryId && $categoryId !== 'all') {
        $conditions[] = "p.category_id = ?";
        $params[] = $categoryId;
        $countParams[] = $categoryId;
    }
    
    // Brand filter
    if ($brandId && $brandId !== 'all') {
        $conditions[] = "p.brand_id = ?";
        $params[] = $brandId;
        $countParams[] = $brandId;
    }
    
    // Product filter
    if ($productId && $productId !== 'all') {
        $conditions[] = "p.id = ?";
        $params[] = $productId;
        $countParams[] = $productId;
    }
    
    $whereClause = implode(' AND ', $conditions);

    // Count query for pagination
    $countQuery = "
        SELECT COUNT(DISTINCT CONCAT(p.id, '-', ps.location_id))
        FROM products p
        INNER JOIN product_stocks ps ON p.id = ps.product_id
        INNER JOIN locations l ON ps.location_id = l.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
    ";
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($countParams);
    $totalCount = $countStmt->fetchColumn();
    $totalPages = ceil($totalCount / $perPage);

    // Main quantity alert report query
    $alertReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.reorder_level as product_reorder_level,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            l.id as location_id,
            l.name as location_name,
            l.type as location_type,
            ps.current_stock,
            ps.reorder_level as location_reorder_level,
            ps.reserved,
            ps.allocated,
            ps.on_hold,
            -- Calculate available stock (current - reserved - allocated - on_hold)
            (ps.current_stock - COALESCE(ps.reserved, 0) - COALESCE(ps.allocated, 0) - COALESCE(ps.on_hold, 0)) as available_stock,
            -- Use location reorder level if set, otherwise product reorder level
            COALESCE(ps.reorder_level, p.reorder_level) as effective_reorder_level,
            -- Stock status
            CASE 
                WHEN ps.current_stock <= 0 THEN 'Out of Stock'
                WHEN ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level) THEN 'Below Reorder Level'
                WHEN ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5) THEN 'Low Stock'
                ELSE 'Normal Stock'
            END as stock_status,
            -- Stock value
            (ps.current_stock * COALESCE(ps.last_cost, p.cost)) as stock_value,
            -- Days of stock remaining (based on average sales if available)
            NULL as days_of_stock_remaining
        FROM products p
        INNER JOIN product_stocks ps ON p.id = ps.product_id
        INNER JOIN locations l ON ps.location_id = l.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
        ORDER BY 
            CASE 
                WHEN ps.current_stock <= 0 THEN 1
                WHEN ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level) THEN 2
                WHEN ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5) THEN 3
                ELSE 4
            END,
            ps.current_stock ASC,
            l.name ASC,
            p.name ASC
        LIMIT " . intval($perPage) . " OFFSET " . intval($offset) . "
    ";
    
    $stmt = $pdo->prepare($alertReportQuery);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $summary = [
        'total_products' => count($products),
        'out_of_stock_count' => 0,
        'below_reorder_count' => 0,
        'low_stock_count' => 0,
        'normal_stock_count' => 0,
        'total_stock_value' => 0,
        'total_items' => 0
    ];
    
    foreach ($products as $product) {
        $summary['total_items'] += $product['current_stock'];
        $summary['total_stock_value'] += $product['stock_value'];
        
        switch ($product['stock_status']) {
            case 'Out of Stock':
                $summary['out_of_stock_count']++;
                break;
            case 'Below Reorder Level':
                $summary['below_reorder_count']++;
                break;
            case 'Low Stock':
                $summary['low_stock_count']++;
                break;
            case 'Normal Stock':
                $summary['normal_stock_count']++;
                break;
        }
    }

    echo json_encode([
        'success' => true,
        'data' => $products,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_records' => $totalCount,
            'total_pages' => $totalPages
        ],
        'summary' => $summary
    ]);
    
} catch (PDOException $e) {
    error_log("Quantity alert report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Quantity alert report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>