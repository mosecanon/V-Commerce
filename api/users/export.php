<?php
require_once '../../inc/dbconn.php';

// Check authentication
if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
    die('Access denied');
}

$tenantId = $_SESSION['tenant_id'];

// Get export parameters
$export_type = isset($_GET['type']) ? $_GET['type'] : 'csv';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

try {
    // Build WHERE clause
    $where_conditions = ["u.tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenantId];

    if (!empty($search)) {
        $where_conditions[] = "(u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($status !== 'all') {
        $status_value = $status == '1' ? 1 : 0;
        $where_conditions[] = "u.status = :status";
        $params[':status'] = $status_value;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get all users data
    $sql = "SELECT 
                u.id,
                u.name AS username,
                u.phone,
                u.email,
                r.name AS role_name,
                u.status,
                u.created_at
            FROM users u
            LEFT JOIN roles r ON u.role = r.id
            WHERE $where_clause 
            ORDER BY u.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for export
    $export_data = [];
    foreach ($users as $user) {
        $export_data[] = [
            'User ID' => $user['id'],
            'Username' => $user['username'],
            'Phone' => $user['phone'],
            'Email' => $user['email'],
            'Role' => $user['role_name'] ?? 'N/A',
            'Status' => $user['status'] == 1 ? 'Active' : 'Inactive',
            'Created Date' => date('Y-m-d H:i:s', strtotime($user['created_at']))
        ];
    }

    // Export based on type
    if ($export_type === 'excel') {
        exportExcel($export_data);
    } else {
        exportCSV($export_data);
    }

} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}

function exportCSV($data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_' . date('Y-m-d') . '.xls');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "\xEF\xBB\xBF";
    echo '<table border="1">';
    
    if (!empty($data)) {
        echo '<tr style="background-color: #f2f2f2;">';
        foreach (array_keys($data[0]) as $header) {
            echo '<th style="font-weight: bold; padding: 8px;">' . htmlspecialchars($header) . '</th>';
        }
        echo '</tr>';
    }
    
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    exit;
}