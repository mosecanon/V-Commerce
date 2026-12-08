<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get filter parameters
    $locationId = $_GET['location_id'] ?? null;
    $categoryId = $_GET['category_id'] ?? null;
    $productId = $_GET['product_id'] ?? null;
    $unit = $_GET['unit'] ?? null;
    
    // Build WHERE conditions
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "ps.tenant_id = ?",
        "l.tenant_id = ?",
        "ps.deleted_at IS NULL",
        "l.deleted_at IS NULL"
    ];
    
    $params = [$tenantId, $tenantId, $tenantId];
    
    // Location filter
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "ps.location_id = ?";
        $params[] = $locationId;
    }
    
    // Category filter
    if ($categoryId && $categoryId !== 'all') {
        $conditions[] = "p.category_id = ?";
        $params[] = $categoryId;
    }
    
    // Product filter
    if ($productId && $productId !== 'all') {
        $conditions[] = "p.id = ?";
        $params[] = $productId;
    }
    
    // Unit filter
    if ($unit && $unit !== 'all') {
        $conditions[] = "p.unit = ?";
        $params[] = $unit;
    }
    
    $whereClause = implode(' AND ', $conditions);

    // Main inventory query with location information
    $inventoryQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.unit,
            p.reorder_level,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            l.id as location_id,
            l.name as location_name,
            l.type as location_type,
            ps.current_stock,
            ps.stock_in,
            ps.stock_out,
            ps.reserved,
            ps.allocated,
            ps.on_hold,
            -- Calculate available stock (current - reserved - allocated - on_hold)
            (ps.current_stock - COALESCE(ps.reserved, 0) - COALESCE(ps.allocated, 0) - COALESCE(ps.on_hold, 0)) as available_stock,
            -- Stock status
            CASE 
                WHEN ps.current_stock <= 0 THEN 'out_of_stock'
                WHEN ps.current_stock <= p.reorder_level THEN 'low_stock'
                ELSE 'in_stock'
            END as stock_status
        FROM products p
        INNER JOIN product_stocks ps ON p.id = ps.product_id
        INNER JOIN locations l ON ps.location_id = l.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
        ORDER BY l.name ASC, p.name ASC
    ";
    
    $stmt = $pdo->prepare($inventoryQuery);
    $stmt->execute($params);
    $inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $inventory
    ]);
    
} catch (PDOException $e) {
    error_log("Inventory report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Inventory report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>