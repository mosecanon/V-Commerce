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
    $page       = max(1, intval($_GET['page'] ?? 1));
    $perPage    = intval($_GET['per_page'] ?? 25);
    $offset     = ($page - 1) * $perPage;

    $whereConditions = [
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
    $params = [$tenantId];
    
    // Date range
    if (!empty($startDate) && !empty($endDate) && $startDate !== 'Invalid date' && $endDate !== 'Invalid date') {
        $whereConditions[] = "DATE(o.created_at) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    }
    
    // Location filter
    if (!empty($locationId) && $locationId !== 'all') {
        $whereConditions[] = "(o.location_id = ? OR o.branch_id = ?)";
        $params[] = $locationId;
        $params[] = $locationId;
    }
    
    // Product filter
    if (!empty($productId) && $productId !== 'all') {
        $whereConditions[] = "p.id = ?";
        $params[] = $productId;
    }
    
    $whereClause = "WHERE " . implode(' AND ', $whereConditions);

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

    // 1. Overall Summary & Total Count Query
    $summaryQuery = "
        SELECT 
            COUNT(DISTINCT p.id) as total_products,
            COALESCE(SUM(oi.quantity), 0) as total_sold_qty,
            COALESCE(SUM(oi.total), 0) as total_sold_amount
        FROM products p
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        $whereClause
    ";
    $summaryStmt = $pdo->prepare($summaryQuery);
    $summaryStmt->execute($params);
    $summaryData = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [
        'total_products' => 0,
        'total_sold_qty' => 0,
        'total_sold_amount' => 0
    ];

    $totalCount = (int)($summaryData['total_products'] ?? 0);
    $totalPages = ceil($totalCount / $perPage);

    // 2. Paginated Products Query
    $query = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            COALESCE(b.name, 'N/A') as brand_name,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(SUM(oi.quantity), 0) as sold_qty,
            COALESCE(SUM(oi.total), 0) as sold_amount,
            {$stockSubquery} as instock_qty
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN categories c ON p.category_id = c.id
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, b.name, c.name
        HAVING sold_qty > 0
        ORDER BY sold_amount DESC, sold_qty DESC
        LIMIT $perPage OFFSET $offset
    ";

    $finalParams = array_merge($stockParams, $params);
    $stmt = $pdo->prepare($query);
    $stmt->execute($finalParams);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $products,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_records' => $totalCount,
            'total_pages' => $totalPages
        ],
        'summary' => [
            'total_sold_qty' => (float)($summaryData['total_sold_qty'] ?? 0),
            'total_sold_amount' => (float)($summaryData['total_sold_amount'] ?? 0),
            'total_products' => $totalCount
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}