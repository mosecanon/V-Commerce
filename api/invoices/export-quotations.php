<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;

if (!isset($_SESSION['tenant_id'])) {
    die('Unauthorized');
}

$tenant_id = $_SESSION['tenant_id'];
$format = $_POST['format'] ?? 'csv';
$type = $_POST['type'] ?? 'all';
$ids = $_POST['ids'] ?? [];
$filters = $_POST['filters'] ?? [];

try {
    // Build query based on export type
    if ($type === 'selected' && !empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT 
                    q.*,
                    c.customer_type,
                    c.first_name,
                    c.last_name,
                    c.business_name,
                    c.email as customer_email,
                    c.phone as customer_phone
                FROM quotations q
                LEFT JOIN customers c ON q.customer_id = c.id
                WHERE q.tenant_id = ? AND q.id IN ($placeholders)
                ORDER BY q.created_at DESC";
        
        $params = array_merge([$tenant_id], $ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
    } else {
        // Build with filters (similar to get-quotations.php)
        $whereConditions = ["q.tenant_id = ?"];
        $params = [$tenant_id];
        
        if (!empty($filters['customer_id']) && $filters['customer_id'] !== 'all') {
            $whereConditions[] = "q.customer_id = ?";
            $params[] = $filters['customer_id'];
        }
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $whereConditions[] = "q.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $whereConditions[] = "(q.quotation_number LIKE ? OR q.customer_name LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        
        // Date range filter
        if (!empty($filters['date_range'])) {
            switch ($filters['date_range']) {
                case 'recently':
                    $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case 'last30days':
                    $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case 'last7days':
                default:
                    $whereConditions[] = "q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
            }
        }
        
        $whereClause = implode(" AND ", $whereConditions);
        
        $sql = "SELECT 
                    q.*,
                    c.customer_type,
                    c.first_name,
                    c.last_name,
                    c.business_name,
                    c.email as customer_email,
                    c.phone as customer_phone
                FROM quotations q
                LEFT JOIN customers c ON q.customer_id = c.id
                WHERE $whereClause
                ORDER BY q.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
    
    $quotations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepare data for export
    $headers = [
        'Quotation #',
        'Date',
        'Valid Until',
        'Customer',
        'Customer Email',
        'Customer Phone',
        'Subtotal',
        'Tax',
        'Total',
        'Status',
        'Notes'
    ];
    
    $exportData = [];
    foreach ($quotations as $q) {
        $customerName = $q['customer_type'] === 'business' 
            ? $q['business_name'] 
            : trim($q['first_name'] . ' ' . $q['last_name']);
        
        $exportData[] = [
            $q['quotation_number'],
            date('Y-m-d', strtotime($q['quotation_date'])),
            date('Y-m-d', strtotime($q['valid_until'])),
            $customerName,
            $q['customer_email'],
            $q['customer_phone'],
            $q['subtotal'],
            $q['tax_amount'],
            $q['total_amount'],
            ucfirst($q['status']),
            $q['notes']
        ];
    }
    
    // Generate filename
    $filename = 'quotations_export_' . date('Y-m-d_His');
    
    if ($format === 'csv') {
        // Export as CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Cache-Control: max-age=0');
        
        $output = fopen('php://output', 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Add headers
        fputcsv($output, $headers);
        
        // Add data
        foreach ($exportData as $row) {
            // Format numbers for CSV
            $row[6] = number_format($row[6], 2); // Subtotal
            $row[7] = number_format($row[7], 2); // Tax
            $row[8] = number_format($row[8], 2); // Total
            fputcsv($output, $row);
        }
        
        fclose($output);
        
    } else {
        // Export as Excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Quotations');
        
        // Set headers with styling
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];
        
        $col = 'A';
        foreach ($headers as $headerIndex => $header) {
            $cell = $col . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->applyFromArray($headerStyle);
            $col++;
        }
        
        // Set data with styling
        $dataStyle = [
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC']
                ]
            ]
        ];
        
        $currencyStyle = [
            'numberFormat' => [
                'formatCode' => '"$"#,##0.00'
            ]
        ];
        
        $dateStyle = [
            'numberFormat' => [
                'formatCode' => 'yyyy-mm-dd'
            ]
        ];
        
        $row = 2;
        foreach ($exportData as $dataRow) {
            $col = 'A';
            foreach ($dataRow as $colIndex => $value) {
                $cell = $col . $row;
                
                // Set cell value
                $sheet->setCellValue($cell, $value);
                
                // Apply column-specific styling
                if ($colIndex >= 6 && $colIndex <= 8) { // Currency columns (Subtotal, Tax, Total)
                    $sheet->getStyle($cell)->applyFromArray($currencyStyle);
                } elseif ($colIndex == 1 || $colIndex == 2) { // Date columns
                    $sheet->getStyle($cell)->applyFromArray($dateStyle);
                }
                
                $col++;
            }
            
            // Apply row border style
            $sheet->getStyle('A' . $row . ':' . 'K' . $row)->applyFromArray($dataStyle);
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'K') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
        
        // Freeze header row
        $sheet->freezePane('A2');
        
        // Add auto-filter
        $sheet->setAutoFilter('A1:' . $col . '1');
        
        // Set headers for Excel download
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }
    
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage());
    
    // Return JSON error for AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'message' => 'Export failed: ' . $e->getMessage()
        ]);
    } else {
        die('Export failed: ' . $e->getMessage());
    }
}
?>