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
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

try {
    // Build WHERE clause
    $where_conditions = ["tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($search)) {
        $where_conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $search_term = "%$search%";
        array_push($params, $search_term, $search_term, $search_term);
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get all suppliers data
    $sql = "SELECT 
                id,
                name,
                email,
                phone,
                address,
                created_at
            FROM suppliers 
            WHERE $where_clause 
            ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for export
    $export_data = [];
    foreach ($suppliers as $supplier) {
        $export_data[] = [
            'Code' => 'SU' . str_pad($supplier['id'], 4, '0', STR_PAD_LEFT),
            'Supplier Name' => $supplier['name'],
            'Email' => $supplier['email'],
            'Phone' => $supplier['phone'],
            'Address' => $supplier['address'],
            'Country' => 'Kenya',
            'Status' => 'Active',
            'Created Date' => date('Y-m-d H:i:s', strtotime($supplier['created_at']))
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
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=suppliers_' . date('Y-m-d') . '.csv');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fwrite($output, "\xEF\xBB\xBF");
    
    // Add headers
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }
    
    // Add data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

function exportExcel($data) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=suppliers_' . date('Y-m-d') . '.xls');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Add BOM for UTF-8
    echo "\xEF\xBB\xBF";
    
    // Start HTML table for Excel
    echo '<table border="1">';
    
    // Add headers
    if (!empty($data)) {
        echo '<tr>';
        foreach (array_keys($data[0]) as $header) {
            echo '<th style="background-color: #f2f2f2; font-weight: bold;">' . htmlspecialchars($header) . '</th>';
        }
        echo '</tr>';
    }
    
    // Add data rows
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
?>