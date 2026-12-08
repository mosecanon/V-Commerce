<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $format = $_GET['export'] ?? 'csv';

    // --- Get filter parameters ---
    $search = $_GET['search'] ?? '';
    $location_id = $_GET['location_id'] ?? '';
    $status = $_GET['status'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';

    // --- Build WHERE clause ---
    $where = ["psm.tenant_id = :tid"];
    $params = ['tid' => $tenant_id];

    if (!empty($search)) {
        $where[] = "(pr.name LIKE :search OR loc.name LIKE :search OR u.name LIKE :search)";
        $params['search'] = "%$search%";
    }

    if (!empty($location_id)) {
        $where[] = "psm.location_id = :location_id";
        $params['location_id'] = $location_id;
    }

    if (!empty($status)) {
        $where[] = "psm.status = :status";
        $params['status'] = $status;
    }

    if (!empty($date_from)) {
        $where[] = "DATE(psm.requested_at) >= :date_from";
        $params['date_from'] = $date_from;
    }
    if (!empty($date_to)) {
        $where[] = "DATE(psm.requested_at) <= :date_to";
        $params['date_to'] = $date_to;
    }

    $whereSQL = implode(" AND ", $where);

    // --- Main query without pagination ---
    $sql = "
        SELECT 
            psm.id,
            psm.qty,
            psm.status,
            psm.movement_type,
            psm.requested_at AS created_at,
            psm.notes,
            psm.cost_per_unit,
            psm.reference,
            psm.rejection_reason,
            psm.approved_at,
            u.name AS person,
            pr.name AS product_name,
            loc.name AS location_name,
            loc.type AS location_type
        FROM pending_stock_movements psm
        LEFT JOIN users u ON u.id = psm.requested_by
        LEFT JOIN products pr ON pr.id = psm.product_id
        LEFT JOIN locations loc ON loc.id = psm.location_id
        WHERE $whereSQL
        ORDER BY psm.requested_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($data)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'No data to export']);
        exit;
    }

    switch ($format) {
        case 'csv':
            exportCSV($data);
            break;
        case 'excel':
            exportExcel($data);
            break;
        default:
            exportCSV($data);
    }

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function exportCSV($data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pending_stocks_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    
    // Headers
    $headers = [
        'ID',
        'Location',
        'Location Type',
        'Product',
        'Staff Name',
        'Date',
        'Quantity',
        'Movement Type',
        'Status',
        'Notes',
        'Cost per Unit',
        'Reference',
        'Rejection Reason',
        'Approved At'
    ];
    fputcsv($output, $headers);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['id'],
            $row['location_name'],
            ucfirst($row['location_type']),
            $row['product_name'],
            $row['person'],
            $row['created_at'],
            $row['qty'],
            $row['movement_type'],
            ucfirst($row['status']),
            $row['notes'] ?? '',
            $row['cost_per_unit'],
            $row['reference'] ?? '',
            $row['rejection_reason'] ?? '',
            $row['approved_at'] ?? ''
        ]);
    }
    
    fclose($output);
    exit;
}

function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="pending_stocks_' . date('Y-m-d') . '.xls"');
    
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<style>';
    echo 'td { padding: 5px; border: 1px solid #ddd; }';
    echo 'th { background-color: #f8f9fa; padding: 8px; border: 1px solid #ddd; }';
    echo '.status-pending { color: #ffc107; }';
    echo '.status-approved { color: #198754; }';
    echo '.status-rejected { color: #dc3545; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<table border="1">';
    
    // Headers
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Location</th>';
    echo '<th>Location Type</th>';
    echo '<th>Product</th>';
    echo '<th>Staff Name</th>';
    echo '<th>Date</th>';
    echo '<th>Quantity</th>';
    echo '<th>Movement Type</th>';
    echo '<th>Status</th>';
    echo '<th>Notes</th>';
    echo '<th>Cost per Unit</th>';
    echo '<th>Reference</th>';
    echo '<th>Rejection Reason</th>';
    echo '<th>Approved At</th>';
    echo '</tr>';
    
    foreach ($data as $row) {
        $statusClass = 'status-' . $row['status'];
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id']) . '</td>';
        echo '<td>' . htmlspecialchars($row['location_name']) . '</td>';
        echo '<td>' . htmlspecialchars(ucfirst($row['location_type'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['product_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['person']) . '</td>';
        echo '<td>' . htmlspecialchars($row['created_at']) . '</td>';
        echo '<td>' . htmlspecialchars($row['qty']) . '</td>';
        echo '<td>' . htmlspecialchars($row['movement_type']) . '</td>';
        echo '<td class="' . $statusClass . '">' . htmlspecialchars(ucfirst($row['status'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['notes'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['cost_per_unit']) . '</td>';
        echo '<td>' . htmlspecialchars($row['reference'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['rejection_reason'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['approved_at'] ?? '') . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    exit;
}