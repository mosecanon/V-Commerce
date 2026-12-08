<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
header('Content-Type: application/json');

$tenant_id   = (int)($_SESSION['tenant_id'] ?? 0);
$location_id = (int)($_SESSION['location_id'] ?? 0);

if ($tenant_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Please log in']);
    exit;
}

if (!hasPermission('read_sales') && !hasPermission('all_sales')) {
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: You do not have permission to view sales returns']);
    exit;
}

// Get parameters
$page        = max(1, (int)($_GET['page'] ?? 1));
$limit       = max(10, min(100, (int)($_GET['limit'] ?? 50)));
$search      = trim($_GET['search'] ?? '');
$status      = trim($_GET['status'] ?? '');
$refund_status = trim($_GET['refund_status'] ?? '');
$customer_id = trim($_GET['customer_id'] ?? '');
$date_from   = trim($_GET['date_from'] ?? '');
$date_to     = trim($_GET['date_to'] ?? '');
$export      = trim($_GET['export'] ?? '');
$all         = trim($_GET['all'] ?? '');

$offset = ($page - 1) * $limit;

try {
    // Build WHERE conditions
    $where = ["r.tenant_id = :tenant_id", "r.deleted_at IS NULL"];
    $params = [
        'tenant_id' => $tenant_id
    ];

    // Filter by branch/location if requested or restricted role
    $req_location = (int)($_GET['location_id'] ?? 0);
    if ($req_location > 0) {
        $where[] = "r.location_id = :location_id";
        $params['location_id'] = $req_location;
    } elseif ($location_id > 0 && !in_array(strtolower($_SESSION['role_name'] ?? ''), ['owner', 'super admin', 'admin']) && !hasPermission('all_branches')) {
        $where[] = "r.location_id = :location_id";
        $params['location_id'] = $location_id;
    }

    if (!empty($search)) {
        $where[] = "(r.return_no LIKE :search OR r.order_no LIKE :search OR r.product_name LIKE :search OR c.first_name LIKE :search)";
        $params['search'] = "%$search%";
    }

    if (!empty($status) && $status !== 'all') {
        $where[] = "r.status = :status";
        $params['status'] = $status;
    }

    if (!empty($refund_status) && $refund_status !== 'all') {
        $where[] = "r.refund_status = :refund_status";
        $params['refund_status'] = $refund_status;
    }

    if (!empty($customer_id) && $customer_id !== 'all') {
        $where[] = "r.customer_id = :customer_id";
        $params['customer_id'] = $customer_id;
    }

    if (!empty($date_from)) {
        $where[] = "DATE(r.created_at) >= :date_from";
        $params['date_from'] = $date_from;
    }

    if (!empty($date_to)) {
        $where[] = "DATE(r.created_at) <= :date_to";
        $params['date_to'] = $date_to;
    }

    $whereClause = implode(' AND ', $where);

    // For export, get all records
    if ($export || $all) {
        $limit = 10000; // Large number for export
        $offset = 0;
    }

    // Count total returns
    $countSql = "SELECT COUNT(*) as total FROM returns r LEFT JOIN customers c ON r.customer_id = c.id WHERE $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Fetch returns
    $sql = "
        SELECT 
            r.id,
            r.return_no,
            r.order_no,
            r.product_name,
            r.return_qty,
            r.return_condition,
            r.return_reason,
            r.total,
            r.refund_method,
            r.refund_status,
            r.status,
            r.restock_status,
            r.created_at,
            r.customer_id,
            CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
            c.email,
            c.phone,
            c.profile_image
        FROM returns r
        LEFT JOIN customers c ON r.customer_id = c.id
        WHERE $whereClause
        ORDER BY r.created_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    foreach ($params as $key => $value) {
        if ($key === 'tenant_id' || $key === 'location_id' || $key === 'customer_id') {
            $stmt->bindValue(":$key", $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(":$key", $value);
        }
    }
    
    $stmt->execute();
    $returns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // For export, send CSV directly
    if ($export === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="returns_export_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Add headers
        fputcsv($output, [
            'Return No', 'Order No', 'Product', 'Quantity', 'Customer', 
            'Status', 'Refund Status', 'Total', 'Refund Method', 
            'Return Reason', 'Date Created'
        ]);
        
        foreach ($returns as $row) {
            fputcsv($output, [
                $row['return_no'],
                $row['order_no'],
                $row['product_name'],
                $row['return_qty'],
                $row['customer_name'],
                $row['status'],
                $row['refund_status'],
                $row['total'],
                $row['refund_method'],
                $row['return_reason'],
                $row['created_at']
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    // For Excel export
    if ($export === 'excel') {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="returns_export_' . date('Y-m-d') . '.xls"');
        
        echo '<table border="1">';
        echo '<tr>';
        echo '<th>Return No</th><th>Order No</th><th>Product</th><th>Quantity</th><th>Customer</th>';
        echo '<th>Status</th><th>Refund Status</th><th>Total</th><th>Refund Method</th><th>Return Reason</th><th>Date Created</th>';
        echo '</tr>';
        
        foreach ($returns as $row) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['return_no']) . '</td>';
            echo '<td>' . htmlspecialchars($row['order_no']) . '</td>';
            echo '<td>' . htmlspecialchars($row['product_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['return_qty']) . '</td>';
            echo '<td>' . htmlspecialchars($row['customer_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['status']) . '</td>';
            echo '<td>' . htmlspecialchars($row['refund_status']) . '</td>';
            echo '<td>' . htmlspecialchars($row['total']) . '</td>';
            echo '<td>' . htmlspecialchars($row['refund_method']) . '</td>';
            echo '<td>' . htmlspecialchars($row['return_reason']) . '</td>';
            echo '<td>' . htmlspecialchars($row['created_at']) . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        exit;
    }

    // Return JSON for normal requests
    echo json_encode([
        'status' => 'success',
        'data' => $returns,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}