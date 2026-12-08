<?php
require_once __DIR__ . '/../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
    $offset = ($page - 1) * $limit;

    // Build WHERE conditions
    $whereConditions = ["(c.status != 'deleted' OR c.status IS NULL)"];
    $params = [];

    if ($tenant_id > 0) {
        $whereConditions[] = "c.tenant_id = ?";
        $params[] = $tenant_id;
    }

    if (!empty($search)) {
        $whereConditions[] = "(c.name LIKE ? OR c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.customer_code LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($status !== 'all' && !empty($status)) {
        $whereConditions[] = "c.status = ?";
        $params[] = $status;
    }

    $whereClause = implode(' AND ', $whereConditions);

    // Count total records
    $countSql = "SELECT COUNT(*) as total FROM customers c WHERE $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();

    // Get customers data
    $sql = "SELECT 
                c.id,
                c.customer_code,
                c.name,
                c.first_name,
                c.last_name,
                c.email,
                c.phone,
                c.country,
                c.city,
                c.address,
                c.status,
                c.profile_image,
                c.current_balance,
                c.total_spent,
                c.created_at,
                COALESCE(inv_stats.total_invoiced, 0) AS total_invoiced,
                COALESCE(inv_stats.total_paid, 0) AS total_paid,
                COALESCE(inv_stats.total_owing, 0) AS total_owing,
                COALESCE(inv_stats.unpaid_count, 0) AS unpaid_invoices_count
            FROM customers c 
            LEFT JOIN (
                SELECT 
                    customer_id, tenant_id,
                    SUM(total_amount) AS total_invoiced,
                    SUM(paid_amount) AS total_paid,
                    SUM(CASE WHEN status != 'cancelled' AND is_deleted = 0 THEN (total_amount - paid_amount) ELSE 0 END) AS total_owing,
                    SUM(CASE WHEN status NOT IN ('paid', 'cancelled') AND is_deleted = 0 AND (total_amount - paid_amount) > 0 THEN 1 ELSE 0 END) AS unpaid_count
                FROM invoices
                WHERE is_deleted = 0
                GROUP BY customer_id, tenant_id
            ) inv_stats ON inv_stats.customer_id = c.id AND inv_stats.tenant_id = c.tenant_id
            WHERE $whereClause 
            ORDER BY c.created_at DESC 
            LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);
    
    $paramIndex = 1;
    foreach ($params as $param) {
        $stmt->bindValue($paramIndex++, $param);
    }
    $stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
    $stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($customers as &$cust) {
        if (empty($cust['first_name']) && !empty($cust['name'])) {
            $parts = explode(' ', trim($cust['name']), 2);
            $cust['first_name'] = $parts[0] ?? '';
            $cust['last_name'] = $parts[1] ?? '';
        } elseif (empty($cust['name'])) {
            $cust['name'] = trim(($cust['first_name'] ?? '') . ' ' . ($cust['last_name'] ?? ''));
        }
    }
    unset($cust);

    $totalPages = $limit > 0 ? ceil($totalRecords / $limit) : 1;

    echo json_encode([
        'success' => true,
        'data' => [
            'customers' => $customers,
            'pagination' => [
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'total' => $totalRecords,
                'from' => $totalRecords > 0 ? $offset + 1 : 0,
                'to' => min($offset + $limit, $totalRecords)
            ]
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}