<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get filter parameters
    $startDate = $_POST['start_date'] ?? $_GET['start_date'] ?? null;
    $endDate = $_POST['end_date'] ?? $_GET['end_date'] ?? null;
    $locationId = $_POST['location_id'] ?? $_GET['location_id'] ?? null;
    $categoryId = $_POST['category_id'] ?? $_GET['category_id'] ?? null;
    $brandId = $_POST['brand_id'] ?? $_GET['brand_id'] ?? null;
    $productId = $_POST['product_id'] ?? $_GET['product_id'] ?? null;
    $expiryStatus = $_POST['expiry_status'] ?? $_GET['expiry_status'] ?? 'all';
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 50);
    $offset = ($page - 1) * $perPage;

    // Build WHERE conditions - treat '0000-00-00' as NULL
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "(p.expiry_date IS NOT NULL AND p.expiry_date != '0000-00-00' AND p.expiry_date != '')"
    ];
    
    $params = [$tenantId];
    $countParams = [$tenantId];
    
    // Date range filter for expiry date
    if ($startDate && $endDate) {
        $conditions[] = "DATE(p.expiry_date) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
        $countParams[] = $startDate;
        $countParams[] = $endDate;
    }
    
    // Expiry status filter
    if ($expiryStatus !== 'all') {
        $today = date('Y-m-d');
        switch ($expiryStatus) {
            case 'expired':
                $conditions[] = "p.expiry_date < ?";
                $params[] = $today;
                $countParams[] = $today;
                break;
            case 'expiring_soon':
                $next30Days = date('Y-m-d', strtotime('+30 days'));
                $conditions[] = "p.expiry_date BETWEEN ? AND ?";
                $params[] = $today;
                $params[] = $next30Days;
                $countParams[] = $today;
                $countParams[] = $next30Days;
                break;
            case 'future':
                $next30Days = date('Y-m-d', strtotime('+30 days'));
                $conditions[] = "p.expiry_date > ?";
                $params[] = $next30Days;
                $countParams[] = $next30Days;
                break;
            case 'no_expiry':
                $conditions[] = "(p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '')";
                break;
        }
    }
    
    // Location filter (through product stocks)
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "ps.location_id = ?";
        $conditions[] = "ps.current_stock > 0";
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
        SELECT COUNT(DISTINCT p.id) 
        FROM products p
        LEFT JOIN product_stocks ps ON p.id = ps.product_id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
    ";
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($countParams);
    $totalCount = $countStmt->fetchColumn();
    $totalPages = ceil($totalCount / $perPage);

    // Main product expiry report query
    $expiryReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.quantity as instock_qty,
            p.manufactured_date,
            p.expiry_date,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            COALESCE(l.name, 'N/A') as location_name,
            -- Calculate days until expiry (handle invalid dates)
            CASE 
                WHEN p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '' THEN NULL
                ELSE DATEDIFF(p.expiry_date, CURDATE())
            END as days_until_expiry,
            -- Expiry status (handle invalid dates)
            CASE 
                WHEN p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '' THEN 'No Expiry Date'
                WHEN p.expiry_date < CURDATE() THEN 'Expired'
                WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 30 THEN 'Expiring Soon'
                ELSE 'Future'
            END as expiry_status,
            -- Stock information
            COALESCE(ps.current_stock, p.quantity) as current_stock,
            COALESCE(ps.reserved, 0) as reserved_stock,
            COALESCE(ps.allocated, 0) as allocated_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN product_stocks ps ON p.id = ps.product_id
        LEFT JOIN locations l ON ps.location_id = l.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, p.quantity, p.manufactured_date, p.expiry_date, c.name, b.name, l.name, ps.current_stock, ps.reserved, ps.allocated
        ORDER BY 
            CASE 
                WHEN p.expiry_date < CURDATE() THEN 1
                WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 30 THEN 2
                ELSE 3
            END,
            p.expiry_date ASC
        LIMIT " . intval($perPage) . " OFFSET " . intval($offset) . "
    ";
    
    $stmt = $pdo->prepare($expiryReportQuery);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $summary = [
        'total_products' => count($products),
        'expired_count' => 0,
        'expiring_soon_count' => 0,
        'future_count' => 0,
        'no_expiry_count' => 0,
        'total_stock' => 0
    ];
    
    foreach ($products as $product) {
        $summary['total_stock'] += $product['current_stock'];
        
        switch ($product['expiry_status']) {
            case 'Expired':
                $summary['expired_count']++;
                break;
            case 'Expiring Soon':
                $summary['expiring_soon_count']++;
                break;
            case 'Future':
                $summary['future_count']++;
                break;
            case 'No Expiry Date':
                $summary['no_expiry_count']++;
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
    error_log("Product expiry report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Product expiry report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>