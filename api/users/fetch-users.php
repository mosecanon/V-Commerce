<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? null;
    if (!$tenantId) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    // Get parameters with defaults
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = isset($_GET['per_page']) ? min(max(1, intval($_GET['per_page'])), 100) : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    
    $offset = ($page - 1) * $per_page;

    // Build WHERE clause
    $where_conditions = ["u.tenant_id = :tenant_id", "(u.deleted_at IS NULL)"];
    $params = [':tenant_id' => $tenantId];
    
    if ($status !== 'all' && $status !== '') {
        if ($status == '1') {
            $where_conditions[] = "(u.status = 1 OR u.status = '1' OR u.status = 'success' OR u.status = 'active')";
        } else {
            $where_conditions[] = "(u.status = 0 OR u.status = '0' OR u.status = 'inactive' OR u.status = 'suspended' OR u.status IS NULL)";
        }
    }
    
    // Search functionality
    if (!empty($search)) {
        $where_conditions[] = "(u.name LIKE :search OR u.email LIKE :search2 OR u.phone LIKE :search3)";
        $searchTerm = "%{$search}%";
        $params[':search'] = $searchTerm;
        $params[':search2'] = $searchTerm;
        $params[':search3'] = $searchTerm;
    }
    
    $where_clause = implode(' AND ', $where_conditions);

    // Get total records count
    $count_sql = "SELECT COUNT(*) as total 
                  FROM users u
                  WHERE $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetch()['total'];
    $total_pages = $per_page > 0 ? (int)ceil($total_records / $per_page) : 0;

    // Get paginated data
    $sql = "SELECT 
                u.id AS user_id, 
                u.name AS username, 
                u.phone, 
                u.email, 
                u.role,
                COALESCE(r.name, u.role, 'Staff') AS role_name, 
                u.status,
                u.created_at
            FROM users u
            LEFT JOIN roles r ON (u.role = r.id OR u.role = r.name)
            WHERE $where_clause 
            ORDER BY u.created_at DESC 
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format response
    $formatted_data = [];
    foreach ($users as $user) {
        $isActive = ($user['status'] == 1 || $user['status'] === 'success' || $user['status'] === 'active');
        $formatted_data[] = [
            'id' => (int)$user['user_id'],
            'username' => $user['username'] ?: 'User #' . $user['user_id'],
            'phone' => $user['phone'] ?: '-',
            'email' => $user['email'] ?: '-',
            'role_name' => ucfirst($user['role_name'] ?: 'Staff'),
            'status' => $isActive ? 1 : 0,
            'created_at' => !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '-'
        ];
    }

    $from = $total_records > 0 ? $offset + 1 : 0;
    $to = min($offset + $per_page, $total_records);

    echo json_encode([
        'success' => true,
        'data' => $formatted_data,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'per_page' => $per_page,
            'from' => $from,
            'to' => $to
        ]
    ]);

} catch (Exception $e) {
    error_log("Fetch users error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load users'
    ]);
}