<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Unauthorized access');
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;
$export_type = isset($_GET['export']) ? $_GET['export'] : 'excel';
$selected_ids = isset($_GET['ids']) ? explode(',', $_GET['ids']) : [];

try {
    // Build query based on filters or selected IDs
    if (!empty($selected_ids)) {
        // Export selected invoices
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $sql = "
            SELECT 
                i.*,
                c.customer_type,
                c.first_name,
                c.last_name,
                c.business_name,
                c.email as customer_email,
                c.phone as customer_phone,
                c.address_line1,
                c.address_line2,
                c.city,
                c.county,
                c.country,
                c.postal_code
            FROM invoices i
            LEFT JOIN customers c ON i.customer_id = c.id
            WHERE i.tenant_id = ? AND i.id IN ($placeholders) AND i.deleted_at IS NULL
            ORDER BY i.created_at DESC
        ";
        
        $params = array_merge([$tenant_id], $selected_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        // Export filtered invoices
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $customer_filter = isset($_GET['customer']) ? $_GET['customer'] : 'all';
        $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'last7days';
        
        $sql = "
            SELECT 
                i.*,
                c.customer_type,
                c.first_name,
                c.last_name,
                c.business_name,
                c.email as customer_email,
                c.phone as customer_phone,
                c.address_line1,
                c.address_line2,
                c.city,
                c.county,
                c.country,
                c.postal_code
            FROM invoices i
            LEFT JOIN customers c ON i.customer_id = c.id
            WHERE i.tenant_id = ? AND i.deleted_at IS NULL
        ";
        
        $params = [$tenant_id];
        
        // Apply search filter
        if (!empty($search)) {
            $sql .= " AND (
                i.invoice_number LIKE ? 
                OR c.business_name LIKE ? 
                OR CONCAT(c.first_name, ' ', c.last_name) LIKE ?
                OR c.email LIKE ?
            )";
            $search_param = "%$search%";
            $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
        }
        
        // Apply customer filter
        if ($customer_filter !== 'all') {
            if ($customer_filter === 'business') {
                $sql .= " AND c.customer_type = 'business'";
            } elseif ($customer_filter === 'individual') {
                $sql .= " AND c.customer_type = 'individual'";
            } else {
                $sql .= " AND i.customer_id = ?";
                $params[] = $customer_filter;
            }
        }
        
        // Apply status filter
        if ($status_filter !== 'all') {
            $sql .= " AND i.status = ?";
            $params[] = $status_filter;
        }
        
        // Apply sorting
        switch ($sort) {
            case 'recently':
                $sql .= " ORDER BY i.created_at DESC";
                break;
            case 'last7days':
            case 'last30days':
                $sql .= " ORDER BY i.created_at DESC";
                break;
            default:
                $sql .= " ORDER BY i.created_at DESC";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
    
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($invoices)) {
        die('No invoices to export');
    }
    
    // Create spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set headers
    $headers = [
        'A1' => 'Invoice No',
        'B1' => 'Customer',
        'C1' => 'Customer Type',
        'D1' => 'Invoice Date',
        'E1' => 'Due Date',
        'F1' => 'Subtotal',
        'G1' => 'Tax',
        'H1' => 'Discount',
        'I1' => 'Total',
        'J1' => 'Paid',
        'K1' => 'Amount Due',
        'L1' => 'Status',
        'M1' => 'Email',
        'N1' => 'Phone',
        'O1' => 'Address'
    ];
    
    foreach ($headers as $cell => $value) {
        $sheet->setCellValue($cell, $value);
    }
    
    // Style headers
    $headerStyle = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '667EEA'],
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
    ];
    $sheet->getStyle('A1:O1')->applyFromArray($headerStyle);
    
    // Add data
    $row = 2;
    foreach ($invoices as $invoice) {
        $customerName = $invoice['customer_type'] === 'business' 
            ? $invoice['business_name'] 
            : trim($invoice['first_name'] . ' ' . $invoice['last_name']);
        
        $address = array_filter([
            $invoice['address_line1'],
            $invoice['address_line2'],
            trim($invoice['city'] . ', ' . $invoice['county'] . ' ' . $invoice['postal_code']),
            $invoice['country']
        ]);
        
        $sheet->setCellValue('A' . $row, $invoice['invoice_number']);
        $sheet->setCellValue('B' . $row, $customerName);
        $sheet->setCellValue('C' . $row, ucfirst($invoice['customer_type'] ?? 'N/A'));
        $sheet->setCellValue('D' . $row, date('Y-m-d', strtotime($invoice['invoice_date'])));
        $sheet->setCellValue('E' . $row, date('Y-m-d', strtotime($invoice['due_date'])));
        $sheet->setCellValue('F' . $row, $invoice['subtotal'] ?? 0);
        $sheet->setCellValue('G' . $row, $invoice['tax_amount'] ?? 0);
        $sheet->setCellValue('H' . $row, $invoice['discount'] ?? 0);
        $sheet->setCellValue('I' . $row, $invoice['total_amount'] ?? 0);
        $sheet->setCellValue('J' . $row, $invoice['amount_paid'] ?? 0);
        $sheet->setCellValue('K' . $row, $invoice['amount_due'] ?? $invoice['total_amount']);
        $sheet->setCellValue('L' . $row, ucfirst($invoice['status']));
        $sheet->setCellValue('M' . $row, $invoice['customer_email']);
        $sheet->setCellValue('N' . $row, $invoice['customer_phone']);
        $sheet->setCellValue('O' . $row, implode(', ', $address));
        
        $row++;
    }
    
    // Auto-size columns
    foreach (range('A', 'O') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Format currency columns
    $currencyColumns = ['F', 'G', 'H', 'I', 'J', 'K'];
    foreach ($currencyColumns as $col) {
        $sheet->getStyle($col . '2:' . $col . ($row-1))
            ->getNumberFormat()
            ->setFormatCode('$#,##0.00');
    }
    
    // Generate filename
    $filename = 'invoices_' . date('Y-m-d_His');
    
    // Set headers for download
    if ($export_type === 'csv') {
        $writer = new Csv($spreadsheet);
        $filename .= '.csv';
        header('Content-Type: text/csv');
    } else {
        $writer = new Xlsx($spreadsheet);
        $filename .= '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
    
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer->save('php://output');
    exit;
    
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage());
    die('Error exporting invoices: ' . $e->getMessage());
}
?>