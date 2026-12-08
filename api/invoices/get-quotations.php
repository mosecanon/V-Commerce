<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
$filters = isset($_POST['filters']) ? $_POST['filters'] : [];

$offset = ($page - 1) * $limit;

try {
    // Build WHERE clause
    $whereConditions = ["q.tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];
    
    // Customer filter
    if (!empty($filters['customer_id']) && $filters['customer_id'] !== 'all') {
        $whereConditions[] = "q.customer_id = :customer_id";
        $params[':customer_id'] = $filters['customer_id'];
    }
    
    // Status filter
    if (!empty($filters['status']) && $filters['status'] !== 'all') {
        $whereConditions[] = "q.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    // Search filter
    if (!empty($filters['search'])) {
        $whereConditions[] = "(q.quotation_number LIKE :search OR 
                               q.customer_name LIKE :search OR 
                               c.first_name LIKE :search OR 
                               c.last_name LIKE :search OR 
                               c.business_name LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    // Date range filter
    if (!empty($filters['date_range'])) {
        switch ($filters['date_range']) {
            case 'recently':
                $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'last30days':
                $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
            case 'last7days':
            default:
                $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
        }
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Get total records
    $countSql = "SELECT COUNT(*) as total FROM quotations q 
                 LEFT JOIN customers c ON q.customer_id = c.id 
                 WHERE $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get paginated data
    $sql = "SELECT 
                q.*,
                c.customer_type,
                c.first_name,
                c.last_name,
                c.business_name,
                c.email as customer_email,
                c.phone as customer_phone
            FROM quotations q
            LEFT JOIN customers c ON q.customer_id = c.id
            WHERE $whereClause
            ORDER BY q.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $quotations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'quotations' => $quotations,
        'total' => (int)$totalRecords,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($totalRecords / $limit)
    ]);
    
} catch (PDOException $e) {
    error_log("Get quotations error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>