<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid tenant session']);
    exit;
}

try {
    // Get filter parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;
    
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $customer_filter = isset($_GET['customer']) ? $_GET['customer'] : 'all';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'last7days';
    
    // Build base query
    $sql = "
        SELECT 
            i.*,
            c.customer_type,
            c.first_name,
            c.last_name,
            c.business_name,
            c.email as customer_email
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE i.tenant_id = :tenant_id AND i.deleted_at IS NULL
    ";
    
    $count_sql = "
        SELECT COUNT(*) as total 
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE i.tenant_id = :tenant_id AND i.deleted_at IS NULL
    ";
    
    $params = [':tenant_id' => $tenant_id];
    
    // Apply search filter
    if (!empty($search)) {
        $sql .= " AND (
            i.invoice_number LIKE :search 
            OR c.business_name LIKE :search 
            OR CONCAT(c.first_name, ' ', c.last_name) LIKE :search
            OR c.email LIKE :search
        )";
        $count_sql .= " AND (
            i.invoice_number LIKE :search 
            OR c.business_name LIKE :search 
            OR CONCAT(c.first_name, ' ', c.last_name) LIKE :search
            OR c.email LIKE :search
        )";
        $params[':search'] = "%$search%";
    }
    
    // Apply customer filter
    if ($customer_filter !== 'all') {
        if ($customer_filter === 'business') {
            $sql .= " AND c.customer_type = 'business'";
            $count_sql .= " AND c.customer_type = 'business'";
        } elseif ($customer_filter === 'individual') {
            $sql .= " AND c.customer_type = 'individual'";
            $count_sql .= " AND c.customer_type = 'individual'";
        } else {
            // Filter by specific customer ID
            $sql .= " AND i.customer_id = :customer_id";
            $count_sql .= " AND i.customer_id = :customer_id";
            $params[':customer_id'] = $customer_filter;
        }
    }
    
    // Apply status filter
    if ($status_filter !== 'all') {
        $sql .= " AND i.status = :status";
        $count_sql .= " AND i.status = :status";
        $params[':status'] = $status_filter;
    }
    
    // Apply sorting
    switch ($sort) {
        case 'recently':
            $sql .= " ORDER BY i.created_at DESC";
            break;
        case 'last7days':
            $sql .= " ORDER BY ABS(DATEDIFF(i.created_at, NOW())) ASC";
            break;
        case 'last30days':
            $sql .= " ORDER BY ABS(DATEDIFF(i.created_at, NOW())) ASC";
            break;
        default:
            $sql .= " ORDER BY i.created_at DESC";
    }
    
    // Add pagination
    $sql .= " LIMIT :limit OFFSET :offset";
    
    // Get total count
    $count_stmt = $pdo->prepare($count_sql);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get paginated results
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unique customers for filter dropdown
    $customer_stmt = $pdo->prepare("
        SELECT 
            id,
            customer_type,
            business_name,
            first_name,
            last_name
        FROM customers 
        WHERE tenant_id = ? AND deleted_at IS NULL
        ORDER BY 
            CASE 
                WHEN customer_type = 'business' THEN business_name 
                ELSE CONCAT(first_name, ' ', last_name) 
            END
    ");
    $customer_stmt->execute([$tenant_id]);
    $all_customers = $customer_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Separate business and individual customers
    $customers = [
        'business' => [],
        'individual' => []
    ];
    
    foreach ($all_customers as $customer) {
        if ($customer['customer_type'] === 'business') {
            $customers['business'][] = $customer;
        } else {
            $customers['individual'][] = $customer;
        }
    }

    echo json_encode([
        'success' => true,
        'invoices' => $invoices,
        'total' => (int)$total,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($total / $limit),
        'customers' => $customers,
        'filters' => [
            'search' => $search,
            'customer' => $customer_filter,
            'status' => $status_filter,
            'sort' => $sort
        ]
    ]);

} catch (Exception $e) {
    error_log("Error fetching invoices: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching invoices: ' . $e->getMessage()
    ]);
}
?>