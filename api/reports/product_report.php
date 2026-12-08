<?php
require_once __DIR__ . '/../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = (int)($_SESSION['tenant_id'] ?? 1);
    
    // Get filter parameters
    $startDate  = trim($_POST['start_date'] ?? $_GET['start_date'] ?? '');
    $endDate    = trim($_POST['end_date'] ?? $_GET['end_date'] ?? '');
    $locationId = trim($_POST['location_id'] ?? $_GET['location_id'] ?? '');
    $categoryId = trim($_POST['category_id'] ?? $_GET['category_id'] ?? '');
    $brandId    = trim($_POST['brand_id'] ?? $_GET['brand_id'] ?? '');
    $productId  = trim($_POST['product_id'] ?? $_GET['product_id'] ?? '');
    $page       = max(1, intval($_GET['page'] ?? 1));
    $perPage    = intval($_GET['per_page'] ?? 50);
    $offset     = ($page - 1) * $perPage;

    // Build WHERE conditions
    $conditions = [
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
    
    // Date range filter
    if (!empty($startDate) && !empty($endDate) && $startDate !== 'Invalid date' && $endDate !== 'Invalid date') {
        $conditions[] = "DATE(o.created_at) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    }
    
    // Location / Branch filter
    if (!empty($locationId) && $locationId !== 'all') {
        $conditions[] = "(o.location_id = ? OR o.branch_id = ?)";
        $params[] = $locationId;
        $params[] = $locationId;
    }
    
    // Category filter
    if (!empty($categoryId) && $categoryId !== 'all') {
        $conditions[] = "p.category_id = ?";
        $params[] = $categoryId;
    }
    
    // Brand filter
    if (!empty($brandId) && $brandId !== 'all') {
        $conditions[] = "p.brand_id = ?";
        $params[] = $brandId;
    }
    
    // Product filter
    if (!empty($productId) && $productId !== 'all') {
        $conditions[] = "p.id = ?";
        $params[] = $productId;
    }
    
    $whereClause = implode(' AND ', $conditions);

    // Dynamic stock subquery: branch stock if branch filtered, or sum of all branch stocks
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

    // 1. Overall Summary Query
    $summaryQuery = "
        SELECT 
            COUNT(DISTINCT p.id) as total_products,
            COALESCE(SUM(oi.quantity), 0) as total_ordered,
            COALESCE(SUM(oi.total), 0) as total_revenue,
            COALESCE(SUM(oi.total - (oi.quantity * COALESCE(p.cost, 0))), 0) as total_profit
        FROM products p
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE $whereClause
    ";
    $summaryStmt = $pdo->prepare($summaryQuery);
    $summaryStmt->execute($params);
    $summaryData = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: [
        'total_products' => 0,
        'total_ordered' => 0,
        'total_revenue' => 0,
        'total_profit' => 0
    ];

    $totalCount = (int)($summaryData['total_products'] ?? 0);
    $totalPages = ceil($totalCount / $perPage);

    // 2. Paginated Products Query
    $productReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.price,
            p.cost,
            {$stockSubquery} as instock_qty,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            COALESCE(SUM(oi.quantity), 0) as total_ordered,
            COALESCE(SUM(oi.total), 0) as total_revenue,
            COUNT(DISTINCT o.id) as order_count,
            (COALESCE(SUM(oi.total), 0) - (COALESCE(SUM(oi.quantity), 0) * COALESCE(p.cost, 0))) as total_profit,
            CASE 
                WHEN COALESCE(SUM(oi.total), 0) > 0 THEN 
                    ((COALESCE(SUM(oi.total), 0) - (COALESCE(SUM(oi.quantity), 0) * COALESCE(p.cost, 0))) / COALESCE(SUM(oi.total), 0)) * 100 
                ELSE 0 
            END as profit_margin
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, p.price, p.cost, c.name, b.name
        HAVING total_ordered > 0
        ORDER BY total_revenue DESC, total_ordered DESC
        LIMIT " . intval($perPage) . " OFFSET " . intval($offset) . "
    ";
    
    $finalParams = array_merge($stockParams, $params);
    $stmt = $pdo->prepare($productReportQuery);
    $stmt->execute($finalParams);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totRev = (float)($summaryData['total_revenue'] ?? 0);
    $totProf = (float)($summaryData['total_profit'] ?? 0);
    $avgMargin = ($totRev > 0) ? (($totProf / $totRev) * 100) : 0;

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
            'total_products' => $totalCount,
            'total_ordered'  => (float)($summaryData['total_ordered'] ?? 0),
            'total_revenue'  => $totRev,
            'total_profit'   => $totProf,
            'average_margin' => $avgMargin
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Product report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Product report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}