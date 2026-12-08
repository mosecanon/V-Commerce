<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    
    // Get parameters with defaults
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = isset($_GET['per_page']) ? min(max(1, intval($_GET['per_page'])), 100) : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Custom filters
    $type = isset($_GET['type']) ? $_GET['type'] : 'all';
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    
    $offset = ($page - 1) * $per_page;

    // Validate type filter
    $allowed_types = ['warehouse', 'depot', 'branch'];
    if ($type !== 'all' && !in_array($type, $allowed_types)) {
        $type = 'all';
    }
    
    // Validate status filter
    if ($status !== 'all') {
        $status = $status == '1' ? 1 : 0;
    }

    // Build WHERE clause
    $where_conditions = ["tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];
    
    if ($type !== 'all') {
        $where_conditions[] = "type = :type";
        $params[':type'] = $type;
    }
    
    if ($status !== 'all') {
        $where_conditions[] = "status = :status";
        $params[':status'] = $status;
    }
    
    // Search functionality
    if (!empty($search)) {
        $where_conditions[] = "(name LIKE :search OR code LIKE :search OR email LIKE :search OR phone LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    $where_clause = implode(' AND ', $where_conditions);

    // Get total records count
    $count_sql = "SELECT COUNT(*) as total FROM locations WHERE $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Get paginated data
    $sql = "SELECT id, tenant_id, name, code, type, address, contact_person, phone, email, logo, status, created_at
            FROM locations 
            WHERE $where_clause 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset";
    
    $params[':limit'] = $per_page;
    $params[':offset'] = $offset;
    
    $stmt = $pdo->prepare($sql);
    
    // Bind parameters with correct types
    foreach ($params as $key => $value) {
        $param_type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($key, $value, $param_type);
    }
    
    $stmt->execute();
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format response
    $formatted_data = [];
    foreach ($locations as $location) {
        $formatted_data[] = [
            'id' => $location['id'],
            'logo' => $location['logo'] ? '../../uploads/locations/' . $location['logo'] : null,
            'name' => $location['name'],
            'code' => $location['code'],
            'type' => $location['type'],
            'address' => $location['address'],
            'email' => $location['email'],
            'phone' => $location['phone'],
            'contact_person' => $location['contact_person'],
            'created_at' => date('d M Y', strtotime($location['created_at'])),
            'status' => $location['status']
        ];
    }

    $response = [
        'success' => true,
        'data' => $formatted_data,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'per_page' => $per_page,
            'from' => $offset + 1,
            'to' => min($offset + $per_page, $total_records)
        ]
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    error_log('Database error in locations/list.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}