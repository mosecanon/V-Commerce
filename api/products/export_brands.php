<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $format = $_GET['export'] ?? 'csv';
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? 'all';
    $sort = $_GET['sort'] ?? 'latest';
    
    // Build query
    $query = "SELECT id, name, slug, description, status, created_at 
              FROM brands 
              WHERE tenant_id = :tenant_id";
    
    $params = ['tenant_id' => $tenant_id];

    if (!empty($search)) {
        $query .= " AND (name LIKE :search OR slug LIKE :search OR description LIKE :search)";
        $params['search'] = "%$search%";
    }

    if ($status !== 'all') {
        $query .= " AND status = :status";
        $params['status'] = (int)$status;
    }

    switch ($sort) {
        case 'ascending':
            $query .= " ORDER BY name ASC";
            break;
        case 'descending':
            $query .= " ORDER BY name DESC";
            break;
        case 'latest':
        default:
            $query .= " ORDER BY created_at DESC";
            break;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

    switch ($format) {
        case 'csv':
            exportCSV($brands);
            break;
        case 'excel':
            exportExcel($brands);
            break;
        case 'pdf':
            exportPDF($brands);
            break;
        default:
            exportCSV($brands);
    }

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function exportCSV($data) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="brands_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");
    
    // Headers
    fputcsv($output, ['ID', 'Brand Name', 'Slug', 'Description', 'Status', 'Created Date']);
    $i = 1;
    foreach ($data as $row) {
        fputcsv($output, [
            $i++,
            $row['name'],
            $row['slug'],
            $row['description'] ?? '',
            $row['status'] ? 'Active' : 'Inactive',
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}

function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="brands_' . date('Y-m-d') . '.xls"');
    
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<style>';
    echo 'td { padding: 5px; border: 1px solid #ddd; }';
    echo 'th { background-color: #f8f9fa; padding: 8px; border: 1px solid #ddd; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<table border="1">';
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Brand Name</th>';
    echo '<th>Slug</th>';
    echo '<th>Description</th>';
    echo '<th>Status</th>';
    echo '<th>Created Date</th>';
    echo '</tr>';
    
    foreach ($data as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id']) . '</td>';
        echo '<td>' . htmlspecialchars($row['name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['slug']) . '</td>';
        echo '<td>' . htmlspecialchars($row['description'] ?? '') . '</td>';
        echo '<td>' . ($row['status'] ? 'Active' : 'Inactive') . '</td>';
        echo '<td>' . htmlspecialchars($row['created_at']) . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    exit;
}