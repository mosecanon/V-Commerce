<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

$response = ['success' => false, 'message' => '', 'suppliers' => [], 'pagination' => []];

try {
    if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
        throw new Exception('User not authenticated');
    }

    $tenant_id = $_SESSION['tenant_id'];
    
    // Get parameters with default values
    $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
    $per_page = isset($_POST['per_page']) ? min(max(1, intval($_POST['per_page'])), 100) : 10;
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    $status = isset($_POST['status']) ? $_POST['status'] : 'all';

    $offset = ($page - 1) * $per_page;

    // Build WHERE clause
    $where_conditions = ["tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($search)) {
        $where_conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $search_term = "%$search%";
        array_push($params, $search_term, $search_term, $search_term);
    }

    // Since status column doesn't exist in your table, we'll ignore status filter for now
    // or you can implement it differently if needed

    $where_clause = implode(' AND ', $where_conditions);

    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM suppliers WHERE $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Get suppliers data - using integers directly in LIMIT and OFFSET
    $sql = "SELECT 
                id,
                name,
                email,
                phone,
                address,
                created_at
            FROM suppliers 
            WHERE $where_clause 
            ORDER BY created_at DESC 
            LIMIT $per_page OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Add the missing fields that the frontend expects
    foreach ($suppliers as &$supplier) {
        $supplier['code'] = 'SU' . str_pad($supplier['id'], 4, '0', STR_PAD_LEFT);
        $supplier['country'] = 'Kenya'; // Default value
        $supplier['status'] = 1; // Default active status
    }

    $response['success'] = true;
    $response['suppliers'] = $suppliers;
    $response['pagination'] = [
        'current_page' => $page,
        'total_pages' => $total_pages,
        'total' => $total_records,
        'per_page' => $per_page,
        'from' => $offset + 1,
        'to' => min($offset + $per_page, $total_records)
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $response['message'] = 'A database error occurred: ' . $e->getMessage();
}

echo json_encode($response);
?>