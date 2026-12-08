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

    // Debug logging
    error_log("Export parameters received:");
    error_log("Start Date: " . $startDate);
    error_log("End Date: " . $endDate);
    error_log("Location ID: " . $locationId);
    error_log("Category ID: " . $categoryId);
    error_log("Brand ID: " . $brandId);
    error_log("Product ID: " . $productId);
    error_log("Export Format: " . $exportFormat);

    // Build WHERE conditions (same as product_report.php)
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "(o.status IN ('completed', 'paid') OR EXISTS (
            SELECT 1 FROM payments py 
            WHERE py.order_no = o.order_no 
            AND py.order_no IS NOT NULL 
            AND py.order_no != '' 
            AND py.payment_status = 'success' 
            AND (py.is_refund = 0 OR py.is_refund IS NULL)
        ))"
    ];
    
    $params = [$tenantId];
    
    // Date range filter
    if (!empty($startDate) && !empty($endDate) && $startDate !== 'Invalid date' && $endDate !== 'Invalid date') {
        $conditions[] = "DATE(o.created_at) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    }
    
    // Location filter
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "(o.location_id = ? OR o.branch_id = ?)";
        $params[] = $locationId;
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

    // Dynamic stock subquery: branch stock if branch filtered, or sum of all branch stocks
    $stockSubquery = "COALESCE((
        SELECT SUM(ps2.current_stock) 
        FROM product_stocks ps2 
        WHERE ps2.product_id = p.id 
        AND ps2.tenant_id = p.tenant_id
        AND ps2.deleted_at IS NULL
    ), p.quantity, 0)";
    
    $stockParams = [];
    if (!empty($locationId) && $locationId !== 'all') {
        $stockSubquery = "COALESCE((
            SELECT ps2.current_stock 
            FROM product_stocks ps2 
            WHERE ps2.product_id = p.id 
            AND (ps2.location_id = ? OR ps2.branch_id = ?)
            AND ps2.tenant_id = p.tenant_id
            AND ps2.deleted_at IS NULL
            LIMIT 1
        ), 0)";
        $stockParams = [$locationId, $locationId];
    }

    $locNameExpr = "'All Branches'";
    $locParams = [];
    if (!empty($locationId) && $locationId !== 'all') {
        $locNameExpr = "COALESCE((SELECT name FROM locations WHERE id = ? LIMIT 1), 'Branch #$locationId')";
        $locParams = [$locationId];
    }

    // Get product sales data (same query as product_report.php but without pagination)
    $productReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.price,
            p.cost,
            {$stockSubquery} as instock_qty,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            {$locNameExpr} as location_name,
            COALESCE(SUM(oi.quantity), 0) as total_ordered,
            COALESCE(SUM(oi.total), 0) as total_revenue,
            COUNT(DISTINCT o.id) as order_count,
            (COALESCE(SUM(oi.total), 0) - (COALESCE(SUM(oi.quantity), 0) * COALESCE(p.cost, 0))) as total_profit,
            CASE 
                WHEN COALESCE(SUM(oi.total), 0) > 0 THEN 
                    ((COALESCE(SUM(oi.total), 0) - (COALESCE(SUM(oi.quantity), 0) * COALESCE(p.cost, 0))) / COALESCE(SUM(oi.total), 0)) * 100 
                ELSE 0 
            END as profit_margin
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        INNER JOIN order_items oi ON p.id = oi.product_id
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, p.price, p.cost, c.name, b.name
        HAVING total_ordered > 0
        ORDER BY total_revenue DESC, total_ordered DESC
    ";
    
    $finalParams = array_merge($stockParams, $locParams, $params);
    $stmt = $pdo->prepare($productReportQuery);
    $stmt->execute($finalParams);
    $productData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $totalProducts = count($productData);
    $totalOrdered = 0;
    $totalRevenue = 0;
    $totalProfit = 0;
    $productsWithMargin = 0;
    $totalMargin = 0;
    
    foreach ($productData as $row) {
        $totalOrdered += floatval($row['total_ordered']);
        $totalRevenue += floatval($row['total_revenue']);
        $totalProfit += floatval($row['total_profit']);
        
        $margin = floatval($row['profit_margin']);
        if ($margin > 0) {
            $totalMargin += $margin;
            $productsWithMargin++;
        }
    }
    
    $averageMargin = $productsWithMargin > 0 ? round($totalMargin / $productsWithMargin, 2) : 0;

    error_log("Export data found: " . count($productData) . " records");

    // Export based on format
    switch ($exportFormat) {
        case 'pdf':
            exportProductReportPDF($productData, $totalProducts, $totalOrdered, $totalRevenue, $totalProfit, $averageMargin);
            break;
        case 'excel':
            exportProductReportExcel($productData, $totalProducts, $totalOrdered, $totalRevenue, $totalProfit, $averageMargin);
            break;
        default:
            throw new Exception('Unsupported export format: ' . $exportFormat);
    }

} catch (Exception $e) {
    error_log("Product report export error: " . $e->getMessage());
    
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

function exportProductReportExcel($data, $totalProducts, $totalOrdered, $totalRevenue, $totalProfit, $averageMargin) {
    // Create new Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator('Super POS System')
        ->setLastModifiedBy('Super POS System')
        ->setTitle('Product Sales Report')
        ->setSubject('Product Sales Data Export');

    // HEADER SECTION
    $sheet->setCellValue('A1', 'PRODUCT SALES REPORT');
    $sheet->mergeCells('A1:H1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    // Date range info
  
    
    $sheet->setCellValue('A2', 'Date Range:');
    $sheet->setCellValue('A3', 'Generated:');
    $sheet->setCellValue('B3', date('Y-m-d H:i:s'));
    
    // Summary statistics
    $sheet->setCellValue('D2', 'Total Products:');
    $sheet->setCellValue('E2', $totalProducts);
    $sheet->setCellValue('D3', 'Total Ordered:');
    $sheet->setCellValue('E3', $totalOrdered);
    $sheet->setCellValue('F2', 'Total Revenue:');
    $sheet->setCellValue('G2', $totalRevenue);
    $sheet->setCellValue('F3', 'Total Profit:');
    $sheet->setCellValue('G3', $totalProfit);
    $sheet->setCellValue('H2', 'Avg Margin:');
    $sheet->setCellValue('H3', $averageMargin . '%');
    
    // Format summary values
    $sheet->getStyle('G2')->getNumberFormat()->setFormatCode('"KES "#,##0.00');
    $sheet->getStyle('G3')->getNumberFormat()->setFormatCode('"KES "#,##0.00');

    // COLUMN HEADERS
    $headerRow = 6;
    $headers = ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Price', 'In Stock', 'Orders', 'Qty Sold', 'Revenue', 'Profit', 'Margin %'];
    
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
        $sheet->setCellValue('A' . $currentRow, 'No data found for the selected criteria');
        $sheet->mergeCells('A' . $currentRow . ':L' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    } else {
        foreach ($data as $row) {
            $sheet->setCellValue('A' . $currentRow, $row['sku']);
            $sheet->setCellValue('B' . $currentRow, $row['name']);
            $sheet->setCellValue('C' . $currentRow, $row['category_name']);
            $sheet->setCellValue('D' . $currentRow, $row['brand_name']);
            $sheet->setCellValue('E' . $currentRow, $row['location_name']);
            $sheet->setCellValue('F' . $currentRow, $row['price']);
            $sheet->setCellValue('G' . $currentRow, $row['instock_qty']);
            $sheet->setCellValue('H' . $currentRow, $row['order_count']);
            $sheet->setCellValue('I' . $currentRow, $row['total_ordered']);
            $sheet->setCellValue('J' . $currentRow, $row['total_revenue']);
            $sheet->setCellValue('K' . $currentRow, $row['total_profit']);
            $sheet->setCellValue('L' . $currentRow, $row['profit_margin'] / 100);
            
            // Format numbers
            $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
            $sheet->getStyle('J' . $currentRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
            $sheet->getStyle('K' . $currentRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
            $sheet->getStyle('L' . $currentRow)->getNumberFormat()->setFormatCode('0.00%;-0.00%;0.00%');
            
            // Color code profit margin
            $marginValue = floatval($row['profit_margin']);
            $marginCell = 'L' . $currentRow;
            
            if ($marginValue >= 30) {
                $sheet->getStyle($marginCell)->getFont()->getColor()->setRGB('008000');
            } elseif ($marginValue >= 15) {
                $sheet->getStyle($marginCell)->getFont()->getColor()->setRGB('FFA500');
            } else {
                $sheet->getStyle($marginCell)->getFont()->getColor()->setRGB('FF0000');
            }
            
            // Alternate row coloring
            if ($currentRow % 2 == 0) {
                $sheet->getStyle('A' . $currentRow . ':L' . $currentRow)
                    ->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8F9FA');
            }
            
            $currentRow++;
        }
        
        // SUMMARY ROW
        $summaryRow = $currentRow + 1;
        $sheet->setCellValue('A' . $summaryRow, 'TOTAL SUMMARY');
        $sheet->mergeCells('A' . $summaryRow . ':H' . $summaryRow);
        $sheet->setCellValue('I' . $summaryRow, $totalOrdered);
        $sheet->setCellValue('J' . $summaryRow, $totalRevenue);
        $sheet->setCellValue('K' . $summaryRow, $totalProfit);
        $sheet->setCellValue('L' . $summaryRow, $averageMargin / 100);
        
        $sheet->getStyle('A' . $summaryRow . ':L' . $summaryRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '27AE60']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        
        $sheet->getStyle('J' . $summaryRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
        $sheet->getStyle('K' . $summaryRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
        $sheet->getStyle('L' . $summaryRow)->getNumberFormat()->setFormatCode('0.00%;-0.00%;0.00%');
    }
    
    // Auto-size columns
    foreach (range('A', 'L') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Apply borders to all data cells
    if (!empty($data)) {
        $lastDataRow = $currentRow - 1;
        $sheet->getStyle('A6:L' . $lastDataRow)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
    
    // Set headers and output
    $filename = "product_sales_report_" . date('Y-m-d_H-i-s') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

function exportProductReportPDF($data, $totalProducts, $totalOrdered, $totalRevenue, $totalProfit, $averageMargin) {
    // For PDF export, we'll create a simple CSV as fallback since TCPDF might not be installed
    // You can replace this with actual TCPDF code if you have the library installed
    
    $filename = "product_sales_report_" . date('Y-m-d_H-i-s') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['PRODUCT SALES REPORT']);
    fputcsv($output, []); // Empty line
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Products:', $totalProducts]);
    fputcsv($output, ['Total Ordered:', $totalOrdered]);
    fputcsv($output, ['Total Revenue:', 'KES ' . number_format($totalRevenue, 2)]);
    fputcsv($output, ['Total Profit:', 'KES ' . number_format($totalProfit, 2)]);
    fputcsv($output, ['Average Margin:', number_format($averageMargin, 2) . '%']);
    fputcsv($output, []); // Empty line
    
    // Data headers
    fputcsv($output, ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Price', 'In Stock', 'Orders', 'Qty Sold', 'Revenue', 'Profit', 'Margin %']);
    
    // Data rows
    if (empty($data)) {
        fputcsv($output, ['No data found for the selected criteria']);
    } else {
        foreach ($data as $row) {
            fputcsv($output, [
                $row['sku'],
                $row['name'],
                $row['category_name'],
                $row['brand_name'],
                $row['location_name'],
                'KES ' . number_format($row['price'], 2),
                $row['instock_qty'],
                $row['order_count'],
                $row['total_ordered'],
                'KES ' . number_format($row['total_revenue'], 2),
                'KES ' . number_format($row['total_profit'], 2),
                number_format($row['profit_margin'], 2) . '%'
            ]);
        }
    }
    
    fclose($output);
    exit;
}