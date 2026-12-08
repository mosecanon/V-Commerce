<?php
// api/customers/export.php
require_once '../../inc/dbconn.php';

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$location_id = $_SESSION['location_id'] ?? 0;

if (!$tenant_id) {
    // If unauthorized, show error in export file
    header('Content-Type: text/plain');
    echo "Unauthorized access";
    exit;
}
error_log("Export - Session ID: " . session_id());
error_log("Export - Session data: " . json_encode($_SESSION));

error_log("Export - Tenant ID: " . $tenant_id);
error_log("Export - Location ID: " . $location_id);

if (!$tenant_id) {
    // If unauthorized, show error in export file
    header('Content-Type: text/plain');
    echo "Unauthorized access. Tenant ID not found in session.";
    exit;
}

// Get parameters
$export  = $_GET['export'] ?? 'excel';
$search  = $_GET['search'] ?? '';
$status  = $_GET['status'] ?? '';
$type    = $_GET['type'] ?? '';
$country = $_GET['country'] ?? '';
$city    = $_GET['city'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

error_log("Export - Received params: " . json_encode($_GET));
// Validate export format
if (!in_array($export, ['csv', 'excel', 'xls'])) {
    $export = 'excel'; // default to excel
}

try {
    // Build WHERE clause
    $whereConditions = ["c.tenant_id = :tenant_id", "c.status != 'deleted'"];
    $params = ['tenant_id' => $tenant_id];

    if ($location_id) {
        $whereConditions[] = "c.location_id = :location_id";
        $params['location_id'] = $location_id;
    }

    if (!empty($search)) {
        $whereConditions[] = "(c.first_name LIKE :search OR c.last_name LIKE :search OR 
                               c.business_name LIKE :search OR c.email LIKE :search OR 
                               c.phone LIKE :search OR c.customer_code LIKE :search OR
                               c.id_number LIKE :search OR c.tax_pin LIKE :search)";
        $params['search'] = "%$search%";
    }

    if (!empty($status) && $status !== 'all') {
        $whereConditions[] = "c.status = :status";
        $params['status'] = $status;
    }

    if (!empty($type) && $type !== 'all') {
        $whereConditions[] = "c.customer_type = :type";
        $params['type'] = $type;
    }

    if (!empty($country)) {
        $whereConditions[] = "c.country = :country";
        $params['country'] = $country;
    }

    if (!empty($city)) {
        $whereConditions[] = "c.city = :city";
        $params['city'] = $city;
    }

    if (!empty($date_from)) {
        $whereConditions[] = "DATE(c.created_at) >= :date_from";
        $params['date_from'] = $date_from;
    }

    if (!empty($date_to)) {
        $whereConditions[] = "DATE(c.created_at) <= :date_to";
        $params['date_to'] = $date_to;
    }

    $whereClause = implode(' AND ', $whereConditions);

    // Fetch ALL customer records
    $sql = "
        SELECT 
            c.id,
            c.customer_code,
            c.customer_type,
            c.first_name,
            c.last_name,
            c.business_name,
            c.email,
            c.phone,
            c.alt_phone,
            c.country,
            c.county,
            c.city,
            c.address_line1,
            c.address_line2,
            c.postal_code,
            c.credit_limit,
            c.current_balance,
            c.points_balance,
            c.total_spent,
            c.last_purchase_date,
            c.id_number,
            c.tax_pin,
            c.date_of_birth,
            c.gender,
            c.status,
            c.notes,
            DATE(c.created_at) as created_date,
            DATE(c.updated_at) as updated_date
        FROM customers c
        WHERE {$whereClause}
        ORDER BY c.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = $stmt -> rowCount();

    // Debug: Check if data is fetched
    if (empty($customers)) {
        // If no data, still create export file with header only
        error_log("No customers found for export. Filters: " . json_encode($_GET));
    }

    // Export based on format
    if ($export === 'csv') {
        exportCSV($customers);
    } else {
        //exportExcel($customers);
        print_r($customers);
    }

} catch (PDOException $e) {
    error_log("Export error: " . $e->getMessage());
    // Create error file
    header('Content-Type: text/plain');
    echo "Export Error: " . $e->getMessage();
    exit;
}

// CSV Export Function
function exportCSV($data) {
    $filename = "customers_export_" . date('Y-m-d_H-i-s') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 compatibility
    //fputs($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    
    // Headers
    $headers = [
        'Customer ID',
        'Customer Code',
        'Type',
        'First Name',
        'Last Name',
        'Business Name',
        'Email',
        'Phone',
        'Alt Phone',
        'Country',
        'County',
        'City',
        'Address 1',
        'Address 2',
        'Postal Code',
        'Credit Limit',
        'Current Balance',
        'Points',
        'Total Spent',
        'ID Number',
        'Tax PIN',
        'Date of Birth',
        'Gender',
        'Status',
        'Last Purchase',
        'Created Date',
        'Updated Date',
        'Notes'
    ];
    
    //fputcsv($output, $headers);
    
    // Data rows
    foreach ($data as $row) {
        $csv_row = [
            $row['id'] ?? '',
            $row['customer_code'] ?? '',
            $row['customer_type'] ?? '',
            $row['first_name'] ?? '',
            $row['last_name'] ?? '',
            $row['business_name'] ?? '',
            $row['email'] ?? '',
            $row['phone'] ?? '',
            $row['alt_phone'] ?? '',
            $row['country'] ?? '',
            $row['county'] ?? '',
            $row['city'] ?? '',
            $row['address_line1'] ?? '',
            $row['address_line2'] ?? '',
            $row['postal_code'] ?? '',
            number_format($row['credit_limit'] ?? 0, 2),
            number_format($row['current_balance'] ?? 0, 2),
            $row['points_balance'] ?? 0,
            number_format($row['total_spent'] ?? 0, 2),
            $row['id_number'] ?? '',
            $row['tax_pin'] ?? '',
            $row['date_of_birth'] ?? '',
            $row['gender'] ?? '',
            $row['status'] ?? '',
            $row['last_purchase_date'] ?? '',
            $row['created_date'] ?? '',
            $row['updated_date'] ?? '',
            str_replace(["\r", "\n"], ' ', $row['notes'] ?? '') // Remove line breaks for CSV
        ];
        
        //fputcsv($output, $csv_row);
        print($output);
    }
    
    fclose($output);
    exit;
}

// Excel Export Function
function exportExcel($data) {
    $filename = "customers_export_" . date('Y-m-d_H-i-s') . ".xls";
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Start output
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel"
          xmlns="http://www.w3.org/TR/REC-html40">';
    
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Customers Export</title>';
    echo '<style>';
    echo 'td { mso-number-format:\@; }'; // Force text format for all cells
    echo '.number { mso-number-format:"#,##0.00"; }'; // Number format for currency
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Headers
    echo '<tr>';
    echo '<th>Customer ID</th>';
    echo '<th>Customer Code</th>';
    echo '<th>Type</th>';
    echo '<th>First Name</th>';
    echo '<th>Last Name</th>';
    echo '<th>Business Name</th>';
    echo '<th>Email</th>';
    echo '<th>Phone</th>';
    echo '<th>Alt Phone</th>';
    echo '<th>Country</th>';
    echo '<th>County</th>';
    echo '<th>City</th>';
    echo '<th>Address 1</th>';
    echo '<th>Address 2</th>';
    echo '<th>Postal Code</th>';
    echo '<th>Credit Limit</th>';
    echo '<th>Current Balance</th>';
    echo '<th>Points</th>';
    echo '<th>Total Spent</th>';
    echo '<th>ID Number</th>';
    echo '<th>Tax PIN</th>';
    echo '<th>Date of Birth</th>';
    echo '<th>Gender</th>';
    echo '<th>Status</th>';
    echo '<th>Last Purchase</th>';
    echo '<th>Created Date</th>';
    echo '<th>Updated Date</th>';
    echo '<th>Notes</th>';
    echo '</tr>';
    
    // Data rows
    foreach ($data as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['customer_code'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['customer_type'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['first_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['last_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['business_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['email'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['phone'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['alt_phone'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['country'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['county'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['city'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['address_line1'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['address_line2'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['postal_code'] ?? '') . '</td>';
        echo '<td class="number">' . number_format($row['credit_limit'] ?? 0, 2) . '</td>';
        echo '<td class="number">' . number_format($row['current_balance'] ?? 0, 2) . '</td>';
        echo '<td>' . ($row['points_balance'] ?? 0) . '</td>';
        echo '<td class="number">' . number_format($row['total_spent'] ?? 0, 2) . '</td>';
        echo '<td>' . htmlspecialchars($row['id_number'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['tax_pin'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['date_of_birth'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['gender'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['status'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['last_purchase_date'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['created_date'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($row['updated_date'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars(substr($row['notes'] ?? '', 0, 200)) . '</td>';
        echo '</tr>';
    }
    
    // Add summary row if there's data
    if (!empty($data)) {
        echo '<tr>';
        echo '<td colspan="15"><strong>Total Records: ' . count($data) . '</strong></td>';
        echo '<td class="number"><strong>' . number_format(array_sum(array_column($data, 'credit_limit')), 2) . '</strong></td>';
        echo '<td class="number"><strong>' . number_format(array_sum(array_column($data, 'current_balance')), 2) . '</strong></td>';
        echo '<td><strong>' . number_format(array_sum(array_column($data, 'points_balance')), 0) . '</strong></td>';
        echo '<td class="number"><strong>' . number_format(array_sum(array_column($data, 'total_spent')), 2) . '</strong></td>';
        echo '<td colspan="9"></td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    
    exit;
}
?>