<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id   = $_SESSION['tenant_id'] ?? 0;
$location_id = $_SESSION['location_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Get parameters
$export      = $_GET['export'] ?? '';
$search      = $_GET['search'] ?? '';
$status      = $_GET['status'] ?? '';
$method      = $_GET['method'] ?? '';
$date_sort   = $_GET['date_sort'] ?? 'newest';
$date_from   = $_GET['date_from'] ?? '';
$date_to     = $_GET['date_to'] ?? '';

if (!in_array($export, ['csv', 'excel'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid export format']);
    exit;
}

try {
    // 🔹 Build WHERE clause - same as fetch_refunds.php
    $where_conditions = ['r.tenant_id = :tenant_id'];
    $params = ['tenant_id' => $tenant_id];

    // Status filter
    if ($status && in_array($status, ['pending', 'approved', 'completed', 'rejected'])) {
        $where_conditions[] = 'r.status = :status';
        $params['status'] = $status;
    }

    // Method filter
    if ($method && in_array($method, ['cash', 'mpesa', 'paystack', 'card', 'other'])) {
        $where_conditions[] = 'r.refund_method = :method';
        $params['method'] = $method;
    }

    // Date range filter
    if ($date_from) {
        $where_conditions[] = 'DATE(r.created_at) >= :date_from';
        $params['date_from'] = $date_from;
    }
    if ($date_to) {
        $where_conditions[] = 'DATE(r.created_at) <= :date_to';
        $params['date_to'] = $date_to;
    }

    // Search
    if ($search) {
        $search_conditions = [
            'r.order_no LIKE :search',
            'r.reason LIKE :search',
            'r.reference LIKE :search',
            'r.transaction_id LIKE :search',
            'u.name LIKE :search',
            'CAST(r.refund_amount AS CHAR) LIKE :search'
        ];
        $where_conditions[] = '(' . implode(' OR ', $search_conditions) . ')';
        $params['search'] = '%' . $search . '%';
    }

    $where_clause = implode(' AND ', $where_conditions);
    $order_by = $date_sort === 'oldest' ? 'r.created_at ASC' : 'r.created_at DESC';

    // 🔹 Fetch ALL records for export (no pagination)
    $sql = "
        SELECT
            r.id,
            r.order_no,
            r.refund_amount,
            r.refund_method,
            r.reason,
            r.status,
            r.reference,
            r.transaction_id,
            r.created_at,
            r.approved_at,
            r.rejected_at,
            r.completed_at,
            r.paystack_refund_id,
            r.paystack_status,
            r.auto_processed,
            u.name AS processed_by_name,
            p.amount AS original_amount,
            p.method AS original_method,
            p.refund_status,
            p.is_refund,
            c.first_name AS customer_first_name,
            c.last_name AS customer_last_name,
            c.email AS customer_email,
            c.phone AS customer_phone
        FROM refunds r
        LEFT JOIN users u ON r.processed_by = u.id
        LEFT JOIN payments p ON r.payment_id = p.id
        LEFT JOIN orders o ON r.order_no = o.order_no
        LEFT JOIN customers c ON o.customer_id = c.id
        WHERE {$where_clause}
        ORDER BY {$order_by}
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 🔹 Export based on format
    if ($export === 'csv') {
        exportCSV($refunds);
    } elseif ($export === 'excel') {
        exportExcel($refunds);
    }

} catch (PDOException $e) {
    error_log("Export error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Export failed: ' . $e->getMessage()]);
}

// 🔹 CSV Export Function
function exportCSV($data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="refunds_export_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 compatibility
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Headers
    $headers = [
        'ID', 'Order No', 'Refund Amount', 'Refund Method', 'Reason', 
        'Status', 'Customer Name', 'Customer Email', 'Customer Phone',
        'Reference', 'Transaction ID', 'Paystack Refund ID', 'Paystack Status',
        'Processed By', 'Created Date', 'Approved Date', 'Rejected Date', 
        'Completed Date', 'Original Amount', 'Original Method', 
        'Auto Processed', 'Refund Status', 'Is Refund'
    ];
    
    fputcsv($output, $headers);
    
    // Data rows
    foreach ($data as $row) {
        $customer_name = trim(($row['customer_first_name'] ?? '') . ' ' . ($row['customer_last_name'] ?? ''));
        
        $csv_row = [
            $row['id'] ?? '',
            $row['order_no'] ?? '',
            number_format($row['refund_amount'] ?? 0, 2),
            $row['refund_method'] ?? '',
            $row['reason'] ?? '',
            $row['status'] ?? '',
            $customer_name,
            $row['customer_email'] ?? '',
            $row['customer_phone'] ?? '',
            $row['reference'] ?? '',
            $row['transaction_id'] ?? '',
            $row['paystack_refund_id'] ?? '',
            $row['paystack_status'] ?? '',
            $row['processed_by_name'] ?? '',
            $row['created_at'] ?? '',
            $row['approved_at'] ?? '',
            $row['rejected_at'] ?? '',
            $row['completed_at'] ?? '',
            number_format($row['original_amount'] ?? 0, 2),
            $row['original_method'] ?? '',
            $row['auto_processed'] ? 'Yes' : 'No',
            $row['refund_status'] ?? '',
            $row['is_refund'] ? 'Yes' : 'No'
        ];
        
        fputcsv($output, $csv_row);
    }
    
    fclose($output);
    exit;
}

// 🔹 Excel Export Function
function exportExcel($data) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="refunds_export_' . date('Y-m-d_H-i-s') . '.xls"');
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Refunds Export</title>';
    echo '<style>';
    echo 'table { border-collapse: collapse; width: 100%; }';
    echo 'th { background-color: #4CAF50; color: white; font-weight: bold; padding: 8px; text-align: left; border: 1px solid #ddd; }';
    echo 'td { padding: 8px; border: 1px solid #ddd; }';
    echo 'tr:nth-child(even) { background-color: #f2f2f2; }';
    echo '.total { font-weight: bold; background-color: #e8f5e8; }';
    echo '.pending { color: #ff9800; }';
    echo '.approved { color: #4caf50; }';
    echo '.completed { color: #2196f3; }';
    echo '.rejected { color: #f44336; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    // Summary section
    $total_amount = 0;
    $pending_count = 0;
    $approved_count = 0;
    $completed_count = 0;
    $rejected_count = 0;
    
    foreach ($data as $row) {
        $total_amount += $row['refund_amount'] ?? 0;
        switch ($row['status'] ?? '') {
            case 'pending': $pending_count++; break;
            case 'approved': $approved_count++; break;
            case 'completed': $completed_count++; break;
            case 'rejected': $rejected_count++; break;
        }
    }
    
    echo '<h2>Refunds Export Summary</h2>';
    echo '<table>';
    echo '<tr><td>Export Date:</td><td>' . date('Y-m-d H:i:s') . '</td></tr>';
    echo '<tr><td>Total Records:</td><td>' . count($data) . '</td></tr>';
    echo '<tr><td>Total Refund Amount:</td><td>KES ' . number_format($total_amount, 2) . '</td></tr>';
    echo '<tr><td>Pending:</td><td>' . $pending_count . '</td></tr>';
    echo '<tr><td>Approved:</td><td>' . $approved_count . '</td></tr>';
    echo '<tr><td>Completed:</td><td>' . $completed_count . '</td></tr>';
    echo '<tr><td>Rejected:</td><td>' . $rejected_count . '</td></tr>';
    echo '</table>';
    echo '<br><br>';
    
    // Main data table
    echo '<table border="1">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Order No</th>';
    echo '<th>Refund Amount</th>';
    echo '<th>Refund Method</th>';
    echo '<th>Reason</th>';
    echo '<th>Status</th>';
    echo '<th>Customer Name</th>';
    echo '<th>Customer Email</th>';
    echo '<th>Customer Phone</th>';
    echo '<th>Reference</th>';
    echo '<th>Transaction ID</th>';
    echo '<th>Processed By</th>';
    echo '<th>Created Date</th>';
    echo '<th>Approved Date</th>';
    echo '<th>Completed Date</th>';
    echo '<th>Original Amount</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($data as $row) {
        $customer_name = trim(($row['customer_first_name'] ?? '') . ' ' . ($row['customer_last_name'] ?? ''));
        $status_class = $row['status'] ?? '';
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['order_no'] ?? '') . '</td>';
        echo '<td>KES ' . number_format($row['refund_amount'] ?? 0, 2) . '</td>';
        echo '<td>' . htmlspecialchars($row['refund_method'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['reason'] ?? '') . '</td>';
        echo '<td class="' . $status_class . '">' . htmlspecialchars($row['status'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($customer_name) . '</td>';
        echo '<td>' . htmlspecialchars($row['customer_email'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['customer_phone'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['reference'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['transaction_id'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['processed_by_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['created_at'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['approved_at'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['completed_at'] ?? '') . '</td>';
        echo '<td>KES ' . number_format($row['original_amount'] ?? 0, 2) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</body>';
    echo '</html>';
    
    exit;
}
?>