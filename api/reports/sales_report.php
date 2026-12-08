<?php
require_once __DIR__ . '/../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = (int)($_SESSION['tenant_id'] ?? 1);
    
    // Get filter parameters
    $startDate  = trim($_GET['start_date'] ?? '');
    $endDate    = trim($_GET['end_date'] ?? '');
    $locationId = trim($_GET['location_id'] ?? '');
    $productId  = trim($_GET['product_id'] ?? '');
    $limit      = intval($_GET['limit'] ?? 100);
    
    $queryConditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "(o.status IN ('completed', 'paid') OR EXISTS (
            SELECT 1 FROM payments py 
            WHERE py.order_no = o.order_no 
            AND py.order_no IS NOT NULL 
            AND py.order_no != '' 
            AND py.payment_status = 'success' 
            AND (py.is_refund = 0 OR py.is_refund IS NULL)
        ))"
    ];
    
    $queryParams = [$tenantId];
    
    // Add date range filter
    if (!empty($startDate) && !empty($endDate) && $startDate !== 'Invalid date' && $endDate !== 'Invalid date') {
        $queryConditions[] = "DATE(o.created_at) BETWEEN ? AND ?";
        $queryParams[] = $startDate;
        $queryParams[] = $endDate;
    }
    
    // Location / branch filter
    if (!empty($locationId) && $locationId !== 'all') {
        $queryConditions[] = "(o.location_id = ? OR o.branch_id = ?)";
        $queryParams[] = $locationId;
        $queryParams[] = $locationId;
    }
    
    // Product filter
    if (!empty($productId) && $productId !== 'all') {
        $queryConditions[] = "p.id = ?";
        $queryParams[] = $productId;
    }
    
    $whereClause = implode(' AND ', $queryConditions);
    
    $limitClause = "";
    if ($limit > 0) {
        $limitClause = "LIMIT " . intval($limit);
    }
    
    $stockSubquery = "COALESCE((
        SELECT SUM(ps2.current_stock) 
        FROM product_stocks ps2 
        WHERE ps2.product_id = p.id 
        AND ps2.tenant_id = p.tenant_id
        AND ps2.deleted_at IS NULL
    ), p.quantity, 0)";
    
    $stockParams = [];
    if (!empty($locationId) && $locationId !== 'all') {
        $stockSubquery = "COALESCE((
            SELECT ps2.current_stock 
            FROM product_stocks ps2 
            WHERE ps2.product_id = p.id 
            AND (ps2.location_id = ? OR ps2.branch_id = ?)
            AND ps2.tenant_id = p.tenant_id
            AND ps2.deleted_at IS NULL
            LIMIT 1
        ), 0)";
        $stockParams = [$locationId, $locationId];
    }
    
    $salesReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            {$stockSubquery} as instock_qty,
            COALESCE(b.name, 'N/A') as brand_name,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(SUM(oi.quantity), 0) as sold_qty,
            COALESCE(SUM(oi.total), 0) as sold_amount
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN categories c ON p.category_id = c.id
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, b.name, c.name
        HAVING sold_qty > 0
        ORDER BY sold_amount DESC, sold_qty DESC
        $limitClause
    ";
    
    $finalParams = array_merge($stockParams, $queryParams);
    
    $salesReportStmt = $pdo->prepare($salesReportQuery);
    $salesReportStmt->execute($finalParams);
    $salesData = $salesReportStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate summary
    $totalSoldQty = 0;
    $totalSoldAmount = 0;
    
    foreach ($salesData as $row) {
        $totalSoldQty += (float)$row['sold_qty'];
        $totalSoldAmount += (float)$row['sold_amount'];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $salesData,
        'summary' => [
            'total_sold_qty' => $totalSoldQty,
            'total_sold_amount' => $totalSoldAmount,
            'total_products' => count($salesData)
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Sales report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Sales report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}