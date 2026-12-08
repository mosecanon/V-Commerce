<?php
require_once '../../inc/dbconn.php';

// Check authentication
if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
    die('Access denied');
}

$tenant_id = $_SESSION['tenant_id'];

// Get export parameters
$export_type = isset($_GET['type']) ? $_GET['type'] : 'csv';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : null;
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : null;

try {
    // Build WHERE clause
    $where_conditions = ["tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];

    if (!empty($search)) {
        $where_conditions[] = "(name LIKE :search OR code LIKE :search OR email LIKE :search OR phone LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($filter_type && in_array($filter_type, ['warehouse', 'depot', 'branch'])) {
        $where_conditions[] = "type = :filter_type";
        $params[':filter_type'] = $filter_type;
    }
    
    if ($filter_status !== null) {
        $status_value = $filter_status == '1' ? 1 : 0;
        $where_conditions[] = "status = :status";
        $params[':status'] = $status_value;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get all locations data
    $sql = "SELECT 
                id,
                name,
                code,
                type,
                address,
                contact_person,
                phone,
                email,
                status,
                created_at
            FROM locations 
            WHERE $where_clause 
            ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for export
    $export_data = [];
    foreach ($locations as $location) {
        $export_data[] = [
            'Code' => $location['code'],
            'Name' => $location['name'],
            'Type' => ucfirst($location['type']),
            'Address' => $location['address'],
            'Contact Person' => $location['contact_person'],
            'Phone' => $location['phone'],
            'Email' => $location['email'],
            'Status' => $location['status'] == 1 ? 'Active' : 'Inactive',
            'Created Date' => date('Y-m-d H:i:s', strtotime($location['created_at']))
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
    header('Content-Disposition: attachment; filename=locations_' . date('Y-m-d') . '.csv');
    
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
    header('Content-Disposition: attachment; filename=locations_' . date('Y-m-d') . '.xls');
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