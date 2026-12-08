<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$format = $_GET['export'] ?? 'csv';
$getAll = isset($_GET['all']) && $_GET['all'] === 'true';

// Get filter parameters (same as get_stocks.php)
$sort_by = $_GET['sort_by'] ?? 'ps.last_updated';
$sort_dir = strtoupper($_GET['sort_dir'] ?? 'DESC');
$query = trim($_GET['query'] ?? '');
$location_type = $_GET['location_type'] ?? '';

$validSort = ['product_name', 'location_name', 'current_stock', 'last_updated'];
if (!in_array($sort_by, $validSort)) $sort_by = 'ps.last_updated';
if (!in_array($sort_dir, ['ASC', 'DESC'])) $sort_dir = 'DESC';

$where = ["ps.tenant_id = :tid"];
$params = ['tid' => $tenant_id];

if ($query !== '') {
    $where[] = "(p.name LIKE :q OR l.name LIKE :q)";
    $params['q'] = "%$query%";
}
if ($location_type !== '') {
    $where[] = "l.type = :lt";
    $params['lt'] = $location_type;
}

$whereSQL = implode(" AND ", $where);

try {
    // Main query without pagination for export
    $stmt = $pdo->prepare("
        SELECT 
            ps.id,
            l.name AS location_name,
            l.type AS location_type,
            p.name AS product_name,
            ps.last_updated,
            u.name AS updated_by_name,
            ps.stock_in,
            ps.stock_out,
            ps.reorder_level,
            (ps.current_stock - (ps.stock_in - ps.stock_out)) AS previous_qty,
            ps.current_stock,
            ps.price,
            (ps.current_stock * ps.price) AS total_value
        FROM product_stocks ps
        LEFT JOIN locations l ON ps.location_id = l.id
        LEFT JOIN products p ON ps.product_id = p.id
        LEFT JOIN users u ON ps.updated_by = u.id
        WHERE $whereSQL
        ORDER BY $sort_by $sort_dir
    ");

    foreach ($params as $k => $v) {
        $stmt->bindValue(":$k", $v);
    }
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'No data to export']);
        exit;
    }

    switch ($format) {
        case 'csv':
            exportCSV($rows);
            break;
        case 'excel':
            exportExcel($rows);
            break;
        case 'pdf':
            exportPDF($rows);
            break;
        default:
            exportCSV($rows);
    }

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function exportCSV($data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="stock_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");
    
    // Headers
    $headers = [
        'ID',
        'Location Name',
        'Location Type',
        'Product Name',
        'Last Updated',
        'Updated By',
        'Stock In',
        'Stock Out',
        'Reorder Level',
        'Previous Quantity',
        'Current Stock',
        'Price (KES)',
        'Total Value (KES)'
    ];
    fputcsv($output, $headers);
    
    // Data rows
    $i = 1;
    foreach ($data as $row) {
        fputcsv($output, [
            $i++,
            $row['location_name'],
            ucfirst($row['location_type']),
            $row['product_name'],
            $row['last_updated'],
            $row['updated_by_name'] ?? '—',
            $row['stock_in'],
            $row['stock_out'],
            $row['reorder_level'],
            $row['previous_qty'] ?? 0,
            $row['current_stock'],
            number_format($row['price'], 2),
            number_format($row['total_value'], 2)
        ]);
    }
    
    fclose($output);
    exit;
}

function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="stock_report_' . date('Y-m-d') . '.xls"');
    
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<style>';
    echo 'td { padding: 5px; border: 1px solid #ddd; font-family: Arial, sans-serif; }';
    echo 'th { background-color: #f8f9fa; padding: 8px; border: 1px solid #ddd; font-weight: bold; }';
    echo '.number { text-align: right; }';
    echo '.currency { text-align: right; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<table border="1">';
    
    // Headers
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Location Name</th>';
    echo '<th>Location Type</th>';
    echo '<th>Product Name</th>';
    echo '<th>Last Updated</th>';
    echo '<th>Updated By</th>';
    echo '<th>Stock In</th>';
    echo '<th>Stock Out</th>';
    echo '<th>Reorder Level</th>';
    echo '<th>Previous Qty</th>';
    echo '<th>Current Stock</th>';
    echo '<th>Price (KES)</th>';
    echo '<th>Total Value (KES)</th>';
    echo '</tr>';
    
    // Data rows
    foreach ($data as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id']) . '</td>';
        echo '<td>' . htmlspecialchars($row['location_name']) . '</td>';
        echo '<td>' . htmlspecialchars(ucfirst($row['location_type'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['product_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['last_updated']) . '</td>';
        echo '<td>' . htmlspecialchars($row['updated_by_name'] ?? '—') . '</td>';
        echo '<td class="number">' . htmlspecialchars($row['stock_in']) . '</td>';
        echo '<td class="number">' . htmlspecialchars($row['stock_out']) . '</td>';
        echo '<td class="number">' . htmlspecialchars($row['reorder_level']) . '</td>';
        echo '<td class="number">' . htmlspecialchars($row['previous_qty'] ?? 0) . '</td>';
        echo '<td class="number">' . htmlspecialchars($row['current_stock']) . '</td>';
        echo '<td class="currency">' . number_format($row['price'], 2) . '</td>';
        echo '<td class="currency">' . number_format($row['total_value'], 2) . '</td>';
        echo '</tr>';
    }
    
    // Totals row
    $totalStock = array_sum(array_column($data, 'current_stock'));
    $totalValue = array_sum(array_column($data, 'total_value'));
    
    echo '<tr style="font-weight: bold; background-color: #f8f9fa;">';
    echo '<td colspan="10" style="text-align: right;">Totals:</td>';
    echo '<td class="number">' . number_format($totalStock, 2) . '</td>';
    echo '<td></td>';
    echo '<td class="currency">KES ' . number_format($totalValue, 2) . '</td>';
    echo '</tr>';
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    exit;
}