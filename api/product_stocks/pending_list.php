<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];

    // --- Get filter parameters ---
    $search = $_GET['search'] ?? '';
    $location_id = $_GET['location_id'] ?? '';
    $status = $_GET['status'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // --- Pagination parameters ---
    $limit = isset($_GET['limit']) ? max(10, (int)$_GET['limit']) : 50;
    $page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($page - 1) * $limit;

    // --- Build WHERE clause ---
    $where = ["psm.tenant_id = :tid"];
    $params = ['tid' => $tenant_id];

    // Search filter
    if (!empty($search)) {
        $where[] = "(pr.name LIKE :search OR loc.name LIKE :search OR u.name LIKE :search)";
        $params['search'] = "%$search%";
    }

    // Location filter
    if (!empty($location_id)) {
        $where[] = "psm.location_id = :location_id";
        $params['location_id'] = $location_id;
    }

    // Status filter
    if (!empty($status)) {
        $where[] = "psm.status = :status";
        $params['status'] = $status;
    }

    // Date range filter
    if (!empty($date_from)) {
        $where[] = "DATE(psm.requested_at) >= :date_from";
        $params['date_from'] = $date_from;
    }
    if (!empty($date_to)) {
        $where[] = "DATE(psm.requested_at) <= :date_to";
        $params['date_to'] = $date_to;
    }

    $whereSQL = implode(" AND ", $where);

    // --- Main query ---
    $sql = "
        SELECT 
            psm.id,
            psm.product_id,
            psm.qty,
            psm.status,
            psm.movement_type,
            psm.requested_at AS created_at,
            psm.notes,
            psm.cost_per_unit,
            psm.reference,
            psm.reference_id,
            psm.rejection_reason,
            psm.location_id,
            psm.approved_by,
            psm.approved_at,
            psm.selling_price,
            u.name AS person,
            pr.name AS product_name,
            loc.name AS location_name
        FROM pending_stock_movements psm
        LEFT JOIN users u ON u.id = psm.requested_by
        LEFT JOIN products pr ON pr.id = psm.product_id
        LEFT JOIN locations loc ON loc.id = psm.location_id
        WHERE $whereSQL
        ORDER BY psm.requested_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- Get total count ---
    $countSql = "SELECT COUNT(*) FROM pending_stock_movements psm
                 LEFT JOIN users u ON u.id = psm.requested_by
                 LEFT JOIN products pr ON pr.id = psm.product_id
                 LEFT JOIN locations loc ON loc.id = psm.location_id
                 WHERE $whereSQL";
    
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue(":$key", $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    echo json_encode([
        'status' => 'success',
        'page'   => $page,
        'limit'  => $limit,
        'total'  => $total,
        'pages'  => ceil($total / $limit),
        'data'   => $data
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("DB Error (pending_list.php): " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
} catch (Exception $e) {
    http_response_code(500);
    error_log("Server Error (pending_list.php): " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Server error']);
}