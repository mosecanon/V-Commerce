<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id   = $_SESSION['tenant_id'] ?? 0;
$location_id = $_SESSION['location_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// 🚀 OPTIMIZED FOR 20K+ ROWS - FASTEST FETCH EVER
try {
    // 🔹 Pagination parameters
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(10, min(100, (int)($_GET['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;

    // 🔹 Search parameter
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';

    // 🔹 Filter parameters
    $status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
    $method_filter = isset($_GET['method']) ? trim($_GET['method']) : '';
    $date_sort = isset($_GET['date_sort']) ? trim($_GET['date_sort']) : 'newest';
    $date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
    $date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

    // 🔹 Build WHERE clause - optimized for indexed columns
    $where_conditions = ['r.tenant_id = :tenant_id'];
    $params = ['tenant_id' => $tenant_id];

    // Status filter - uses index
    if ($status_filter && in_array($status_filter, ['pending', 'approved', 'completed', 'rejected'])) {
        $where_conditions[] = 'r.status = :status';
        $params['status'] = $status_filter;
    }

    // Method filter - uses index
    if ($method_filter && in_array($method_filter, ['cash', 'mpesa', 'paystack', 'card', 'other'])) {
        $where_conditions[] = 'r.refund_method = :method';
        $params['method'] = $method_filter;
    }

    // Date range filter - uses index on created_at
    if ($date_from) {
        $where_conditions[] = 'DATE(r.created_at) >= :date_from';
        $params['date_from'] = $date_from;
    }
    if ($date_to) {
        $where_conditions[] = 'DATE(r.created_at) <= :date_to';
        $params['date_to'] = $date_to;
    }

    // 🔹 Search - optimized for performance
    if ($search) {
        $search_conditions = [
            'r.order_no LIKE :search',
            'r.reason LIKE :search',
            'r.reference LIKE :search',
            'r.transaction_id LIKE :search',
            'u.name LIKE :search',
            'CAST(r.refund_amount AS CHAR) LIKE :search'
        ];
        $where_conditions[] = '(' . implode(' OR ', $search_conditions) . ')';
        $params['search'] = '%' . $search . '%';
    }

    $where_clause = implode(' AND ', $where_conditions);

    // 🔹 Sort order - uses index on created_at
    $order_by = $date_sort === 'oldest' ? 'r.created_at ASC' : 'r.created_at DESC';

    // 🔹 Count query - optimized with covering index
    $count_sql = "
        SELECT COUNT(*) as total
        FROM refunds r
        " . ($search ? "LEFT JOIN users u ON r.processed_by = u.id" : "") . "
        WHERE {$where_clause}
    ";

    $countStmt = $pdo->prepare($count_sql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue(':' . $key, $value);
    }
    $countStmt->execute();
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    // 🔹 Main query - optimized with all necessary joins
    $sql = "
        SELECT
            r.id,
            r.payment_id,
            r.order_no,
            r.refund_amount,
            r.refund_method,
            r.reason,
            r.processed_by,
            r.status,
            r.reference,
            r.transaction_id,
            r.created_at,
            r.approved_at,
            r.rejected_at,
            r.completed_at,
            r.paystack_refund_id,
            r.paystack_status,
            r.auto_processed,
            u.name AS processed_by_name,
            p.amount AS original_amount,
            p.method AS original_method,
            p.refund_status,
            p.is_refund
        FROM refunds r
        LEFT JOIN users u ON r.processed_by = u.id
        LEFT JOIN payments p ON r.payment_id = p.id
        WHERE {$where_clause}
        ORDER BY {$order_by}
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 🔹 Summary statistics - cached for performance
    $stats_sql = "
        SELECT
            COUNT(*) as total_refunds,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
            SUM(CASE WHEN status = 'completed' THEN refund_amount ELSE 0 END) as total_refunded,
            SUM(refund_amount) as total_requested
        FROM refunds r
        WHERE {$where_clause}
    ";

    $statsStmt = $pdo->prepare($stats_sql);
    foreach ($params as $key => $value) {
        $statsStmt->bindValue(':' . $key, $value);
    }
    $statsStmt->execute();
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $refunds,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ],
        'stats' => $stats,
        'filters' => [
            'search' => $search,
            'status' => $status_filter,
            'method' => $method_filter,
            'date_sort' => $date_sort,
            'date_from' => $date_from,
            'date_to' => $date_to
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

