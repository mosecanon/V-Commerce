<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$format = $_GET['export'] ?? 'csv';
$getAll = $_GET['all'] ?? false;

// Build query (similar to get_subcategories.php but without pagination)
$query = "
    SELECT sc.id, sc.name, sc.description, sc.status, 
           sc.created_at, c.name AS category_name
    FROM subcategories sc
    JOIN categories c ON sc.category_id = c.id
    WHERE sc.tenant_id = ?
";

$params = [$tenant_id];

// Apply filters if present
if (!empty($_GET['search'])) {
    $query .= " AND (sc.name LIKE ? OR sc.description LIKE ? OR c.name LIKE ?)";
    $searchTerm = "%{$_GET['search']}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($_GET['category_id']) && $_GET['category_id'] !== 'all') {
    $query .= " AND sc.category_id = ?";
    $params[] = $_GET['category_id'];
}

if (!empty($_GET['status']) && $_GET['status'] !== 'all') {
    $query .= " AND sc.status = ?";
    $params[] = $_GET['status'];
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

switch ($format) {
    case 'csv':
        exportCSV($data);
        break;
    case 'excel':
        exportExcel($data);
        break;
    case 'pdf':
        exportPDF($data);
        break;
}

function exportCSV($data) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subcategories.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Category', 'Subcategory', 'Description', 'Status', 'Created At']);
    $i = 1;
    foreach ($data as $row) {
        fputcsv($output, [
            $i++,
            $row['category_name'],
            $row['name'],
            $row['description'] ?? '',
            $row['status'] ? 'Active' : 'Inactive',
            $row['created_at']
        ]);
    }
    
    fclose($output);
}

function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="subcategories.xls"');
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Category</th><th>Subcategory</th><th>Description</th><th>Status</th><th>Created At</th></tr>";
    
    foreach ($data as $row) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['category_name']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>{$row['description']}</td>";
        echo "<td>" . ($row['status'] ? 'Active' : 'Inactive') . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}