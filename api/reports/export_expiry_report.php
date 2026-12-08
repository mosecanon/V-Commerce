<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    $exportFormat = $_POST['export_format'] ?? 'excel';
    
    // Get filter parameters from POST
    $startDate = $_POST['start_date'] ?? null;
    $endDate = $_POST['end_date'] ?? null;
    $locationId = $_POST['location_id'] ?? null;
    $categoryId = $_POST['category_id'] ?? null;
    $brandId = $_POST['brand_id'] ?? null;
    $productId = $_POST['product_id'] ?? null;
    $expiryStatus = $_POST['expiry_status'] ?? null;

    // Debug logging
    error_log("Expiry Export parameters received:");
    error_log("Start Date: " . $startDate);
    error_log("End Date: " . $endDate);
    error_log("Location ID: " . $locationId);
    error_log("Category ID: " . $categoryId);
    error_log("Brand ID: " . $brandId);
    error_log("Product ID: " . $productId);
    error_log("Expiry Status: " . $expiryStatus);
    error_log("Export Format: " . $exportFormat);

    // Build WHERE conditions - treat '0000-00-00' as NULL
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "(p.expiry_date IS NOT NULL AND p.expiry_date != '0000-00-00' AND p.expiry_date != '')"
    ];
    
    $params = [$tenantId];
    
    // Date range filter for expiry date
    if ($startDate && $endDate) {
        $conditions[] = "DATE(p.expiry_date) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    }
    
    // Expiry status filter
    if ($expiryStatus && $expiryStatus !== 'all') {
        $today = date('Y-m-d');
        switch ($expiryStatus) {
            case 'expired':
                $conditions[] = "p.expiry_date < ?";
                $params[] = $today;
                break;
            case 'expiring_soon':
                $next30Days = date('Y-m-d', strtotime('+30 days'));
                $conditions[] = "p.expiry_date BETWEEN ? AND ?";
                $params[] = $today;
                $params[] = $next30Days;
                break;
            case 'future':
                $next30Days = date('Y-m-d', strtotime('+30 days'));
                $conditions[] = "p.expiry_date > ?";
                $params[] = $next30Days;
                break;
            case 'no_expiry':
                $conditions[] = "(p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '')";
                break;
        }
    }
    
    // Location filter (through product stocks)
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "ps.location_id = ?";
        $conditions[] = "ps.current_stock > 0";
        $params[] = $locationId;
    }
    
    // Category filter
    if ($categoryId && $categoryId !== 'all') {
        $conditions[] = "p.category_id = ?";
        $params[] = $categoryId;
    }
    
    // Brand filter
    if ($brandId && $brandId !== 'all') {
        $conditions[] = "p.brand_id = ?";
        $params[] = $brandId;
    }
    
    // Product filter
    if ($productId && $productId !== 'all') {
        $conditions[] = "p.id = ?";
        $params[] = $productId;
    }
    
    $whereClause = implode(' AND ', $conditions);

    // Get product expiry data
    $expiryReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.quantity as instock_qty,
            p.manufactured_date,
            p.expiry_date,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            COALESCE(l.name, 'N/A') as location_name,
            -- Calculate days until expiry (handle invalid dates)
            CASE 
                WHEN p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '' THEN NULL
                ELSE DATEDIFF(p.expiry_date, CURDATE())
            END as days_until_expiry,
            -- Expiry status (handle invalid dates)
            CASE 
                WHEN p.expiry_date IS NULL OR p.expiry_date = '0000-00-00' OR p.expiry_date = '' THEN 'No Expiry Date'
                WHEN p.expiry_date < CURDATE() THEN 'Expired'
                WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 30 THEN 'Expiring Soon'
                ELSE 'Future'
            END as expiry_status,
            -- Stock information
            COALESCE(ps.current_stock, p.quantity) as current_stock,
            COALESCE(ps.reserved, 0) as reserved_stock,
            COALESCE(ps.allocated, 0) as allocated_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN product_stocks ps ON p.id = ps.product_id
        LEFT JOIN locations l ON ps.location_id = l.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, p.quantity, p.manufactured_date, p.expiry_date, c.name, b.name, l.name, ps.current_stock, ps.reserved, ps.allocated
        ORDER BY 
            CASE 
                WHEN p.expiry_date < CURDATE() THEN 1
                WHEN DATEDIFF(p.expiry_date, CURDATE()) <= 30 THEN 2
                ELSE 3
            END,
            p.expiry_date ASC
    ";
    
    $stmt = $pdo->prepare($expiryReportQuery);
    $stmt->execute($params);
    $productData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $totalProducts = count($productData);
    $totalOrdered = 0;
    $totalRevenue = 0;
    $totalProfit = 0;
    $expiredCount = 0;
    $expiringSoonCount = 0;
    $futureCount = 0;
    $noExpiryCount = 0;
    $totalStock = 0;
    
    foreach ($productData as $row) {
        $totalStock += $row['current_stock'];
        
        switch ($row['expiry_status']) {
            case 'Expired':
                $expiredCount++;
                break;
            case 'Expiring Soon':
                $expiringSoonCount++;
                break;
            case 'Future':
                $futureCount++;
                break;
            case 'No Expiry Date':
                $noExpiryCount++;
                break;
        }
    }

    error_log("Expiry Export data found: " . count($productData) . " records");

    // Export based on format
    switch ($exportFormat) {
        case 'pdf':
            exportExpiryReportPDF($productData, $totalProducts, $expiredCount, $expiringSoonCount, $futureCount, $noExpiryCount, $totalStock, $startDate, $endDate);
            break;
        case 'excel':
            exportExpiryReportExcel($productData, $totalProducts, $expiredCount, $expiringSoonCount, $futureCount, $noExpiryCount, $totalStock, $startDate, $endDate);
            break;
        default:
            throw new Exception('Unsupported export format: ' . $exportFormat);
    }

} catch (Exception $e) {
    error_log("Product expiry export error: " . $e->getMessage());
    
    // Return JSON error for debugging
    if (empty($exportFormat)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Export failed: ' . $e->getMessage(),
            'debug' => [
                'session_tenant_id' => $_SESSION['tenant_id'] ?? 'not_set',
                'post_data' => $_POST
            ]
        ]);
    } else {
        // For actual export requests, show simple error
        die('Export failed: ' . $e->getMessage());
    }
}

function exportExpiryReportExcel($data, $totalProducts, $expiredCount, $expiringSoonCount, $futureCount, $noExpiryCount, $totalStock, $startDate, $endDate) {
    // Create new Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator('Super POS System')
        ->setLastModifiedBy('Super POS System')
        ->setTitle('Product Expiry Report')
        ->setSubject('Product Expiry Data Export');

    // HEADER SECTION
    $sheet->setCellValue('A1', 'PRODUCT EXPIRY REPORT');
    $sheet->mergeCells('A1:J1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Date range info
    $dateRangeText = 'All Expiry Dates';
    if ($startDate && $endDate) {
        $dateRangeText = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
    }
    
    $sheet->setCellValue('A2', 'Expiry Date Range:');
    $sheet->setCellValue('B2', $dateRangeText);
    $sheet->setCellValue('A3', 'Generated:');
    $sheet->setCellValue('B3', date('Y-m-d H:i:s'));
    
    // Summary statistics
    $sheet->setCellValue('D2', 'Total Products:');
    $sheet->setCellValue('E2', $totalProducts);
    $sheet->setCellValue('D3', 'Total Stock:');
    $sheet->setCellValue('E3', $totalStock);
    $sheet->setCellValue('F2', 'Expired:');
    $sheet->setCellValue('G2', $expiredCount);
    $sheet->setCellValue('F3', 'Expiring Soon:');
    $sheet->setCellValue('G3', $expiringSoonCount);
    $sheet->setCellValue('H2', 'Future:');
    $sheet->setCellValue('I2', $futureCount);
    $sheet->setCellValue('H3', 'No Expiry:');
    $sheet->setCellValue('I3', $noExpiryCount);

    // COLUMN HEADERS
    $headerRow = 6;
    $headers = ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Current Stock', 'Manufactured Date', 'Expiry Date', 'Days Until Expiry', 'Status'];
    
    $column = 'A';
    foreach ($headers as $header) {
        $cell = $column . $headerRow;
        $sheet->setCellValue($cell, $header);
        $sheet->getStyle($cell)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $column++;
    }
    
    // DATA ROWS
    $currentRow = $headerRow + 1;
    
    if (empty($data)) {
        $sheet->setCellValue('A' . $currentRow, 'No expiry data found for the selected criteria');
        $sheet->mergeCells('A' . $currentRow . ':J' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    } else {
        foreach ($data as $row) {
            $sheet->setCellValue('A' . $currentRow, $row['sku']);
            $sheet->setCellValue('B' . $currentRow, $row['name']);
            $sheet->setCellValue('C' . $currentRow, $row['category_name']);
            $sheet->setCellValue('D' . $currentRow, $row['brand_name']);
            $sheet->setCellValue('E' . $currentRow, $row['location_name']);
            $sheet->setCellValue('F' . $currentRow, $row['current_stock']);
            $sheet->setCellValue('G' . $currentRow, $row['manufactured_date'] ? date('Y-m-d', strtotime($row['manufactured_date'])) : 'N/A');
            $sheet->setCellValue('H' . $currentRow, $row['expiry_date'] && $row['expiry_date'] !== '0000-00-00' ? date('Y-m-d', strtotime($row['expiry_date'])) : 'No expiry date');
            $sheet->setCellValue('I' . $currentRow, $row['days_until_expiry'] !== null ? $row['days_until_expiry'] : 'N/A');
            $sheet->setCellValue('J' . $currentRow, $row['expiry_status']);
            
            // Format numbers
            $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
            
            // Color code status
            $statusCell = 'J' . $currentRow;
            switch ($row['expiry_status']) {
                case 'Expired':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FF0000');
                    break;
                case 'Expiring Soon':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FFA500');
                    break;
                case 'Future':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('008000');
                    break;
                case 'No Expiry Date':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('666666');
                    break;
            }
            
            // Color code days until expiry
            $daysCell = 'I' . $currentRow;
            if ($row['days_until_expiry'] !== null) {
                $days = intval($row['days_until_expiry']);
                if ($days < 0) {
                    $sheet->getStyle($daysCell)->getFont()->getColor()->setRGB('FF0000');
                } elseif ($days <= 30) {
                    $sheet->getStyle($daysCell)->getFont()->getColor()->setRGB('FFA500');
                } else {
                    $sheet->getStyle($daysCell)->getFont()->getColor()->setRGB('008000');
                }
            }
            
            // Alternate row coloring
            if ($currentRow % 2 == 0) {
                $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)
                    ->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8F9FA');
            }
            
            $currentRow++;
        }
        
        // SUMMARY ROW
        $summaryRow = $currentRow + 1;
        $sheet->setCellValue('A' . $summaryRow, 'TOTAL SUMMARY');
        $sheet->mergeCells('A' . $summaryRow . ':E' . $summaryRow);
        $sheet->setCellValue('F' . $summaryRow, $totalStock);
        $sheet->setCellValue('G' . $summaryRow, '');
        $sheet->setCellValue('H' . $summaryRow, '');
        $sheet->setCellValue('I' . $summaryRow, '');
        $sheet->setCellValue('J' . $summaryRow, sprintf('Expired: %d | Soon: %d | Future: %d | No Expiry: %d', 
            $expiredCount, $expiringSoonCount, $futureCount, $noExpiryCount));
        
        $sheet->getStyle('A' . $summaryRow . ':J' . $summaryRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '27AE60']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        
        $sheet->getStyle('F' . $summaryRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
    }
    
    // Auto-size columns
    foreach (range('A', 'J') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Apply borders to all data cells
    if (!empty($data)) {
        $lastDataRow = $currentRow - 1;
        $sheet->getStyle('A6:J' . $lastDataRow)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
    
    // Set headers and output
    $filename = "product_expiry_report_" . date('Y-m-d_H-i-s') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

function exportExpiryReportPDF($data, $totalProducts, $expiredCount, $expiringSoonCount, $futureCount, $noExpiryCount, $totalStock, $startDate, $endDate) {
    // For PDF export, we'll create a CSV as fallback
    // You can replace this with actual TCPDF code if you have the library installed
    
    $filename = "product_expiry_report_" . date('Y-m-d_H-i-s') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['PRODUCT EXPIRY REPORT']);
    fputcsv($output, ['Expiry Date Range:', ($startDate && $endDate) ? $startDate . ' to ' . $endDate : 'All Expiry Dates']);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Products:', $totalProducts]);
    fputcsv($output, ['Total Stock:', $totalStock]);
    fputcsv($output, ['Expired Products:', $expiredCount]);
    fputcsv($output, ['Expiring Soon (30 days):', $expiringSoonCount]);
    fputcsv($output, ['Future Expiry:', $futureCount]);
    fputcsv($output, ['No Expiry Date:', $noExpiryCount]);
    fputcsv($output, []); // Empty line
    
    // Data headers
    fputcsv($output, ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Current Stock', 'Manufactured Date', 'Expiry Date', 'Days Until Expiry', 'Status']);
    
    // Data rows
    if (empty($data)) {
        fputcsv($output, ['No expiry data found for the selected criteria']);
    } else {
        foreach ($data as $row) {
            $daysText = 'N/A';
            if ($row['days_until_expiry'] !== null) {
                $days = intval($row['days_until_expiry']);
                $daysText = $days < 0 ? abs($days) . ' days ago' : $days . ' days';
            }
            
            fputcsv($output, [
                $row['sku'],
                $row['name'],
                $row['category_name'],
                $row['brand_name'],
                $row['location_name'],
                $row['current_stock'],
                $row['manufactured_date'] ? date('Y-m-d', strtotime($row['manufactured_date'])) : 'N/A',
                $row['expiry_date'] && $row['expiry_date'] !== '0000-00-00' ? date('Y-m-d', strtotime($row['expiry_date'])) : 'No expiry date',
                $daysText,
                $row['expiry_status']
            ]);
        }
    }
    
    fclose($output);
    exit;
}