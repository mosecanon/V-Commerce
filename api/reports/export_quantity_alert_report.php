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
    $locationId = $_POST['location_id'] ?? null;
    $categoryId = $_POST['category_id'] ?? null;
    $brandId = $_POST['brand_id'] ?? null;
    $productId = $_POST['product_id'] ?? null;
    $alertStatus = $_POST['alert_status'] ?? null;

    // Debug logging
    error_log("Quantity Alert Export parameters received:");
    error_log("Location ID: " . $locationId);
    error_log("Category ID: " . $categoryId);
    error_log("Brand ID: " . $brandId);
    error_log("Product ID: " . $productId);
    error_log("Alert Status: " . $alertStatus);
    error_log("Export Format: " . $exportFormat);

    // Build WHERE conditions
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "ps.tenant_id = ?",
        "l.tenant_id = ?",
        "ps.deleted_at IS NULL",
        "l.deleted_at IS NULL",
        "ps.current_stock IS NOT NULL"
    ];
    
    $params = [$tenantId, $tenantId, $tenantId];
    
    // Alert status filter
    if ($alertStatus && $alertStatus !== 'all') {
        switch ($alertStatus) {
            case 'out_of_stock':
                $conditions[] = "ps.current_stock <= 0";
                break;
            case 'below_reorder':
                $conditions[] = "ps.current_stock > 0";
                $conditions[] = "ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level)";
                break;
            case 'low_stock':
                $conditions[] = "ps.current_stock > COALESCE(ps.reorder_level, p.reorder_level)";
                $conditions[] = "ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5)";
                break;
            case 'normal_stock':
                $conditions[] = "ps.current_stock > (COALESCE(ps.reorder_level, p.reorder_level) * 1.5)";
                break;
        }
    } else {
        // Show only products that need attention (out of stock or below/near reorder level)
        $conditions[] = "(ps.current_stock <= 0 OR ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5))";
    }
    
    // Location filter
    if ($locationId && $locationId !== 'all') {
        $conditions[] = "ps.location_id = ?";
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

    // Get quantity alert data
    $alertReportQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.images,
            p.reorder_level as product_reorder_level,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            l.id as location_id,
            l.name as location_name,
            l.type as location_type,
            ps.current_stock,
            ps.reorder_level as location_reorder_level,
            ps.reserved,
            ps.allocated,
            ps.on_hold,
            -- Calculate available stock (current - reserved - allocated - on_hold)
            (ps.current_stock - COALESCE(ps.reserved, 0) - COALESCE(ps.allocated, 0) - COALESCE(ps.on_hold, 0)) as available_stock,
            -- Use location reorder level if set, otherwise product reorder level
            COALESCE(ps.reorder_level, p.reorder_level) as effective_reorder_level,
            -- Stock status
            CASE 
                WHEN ps.current_stock <= 0 THEN 'Out of Stock'
                WHEN ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level) THEN 'Below Reorder Level'
                WHEN ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5) THEN 'Low Stock'
                ELSE 'Normal Stock'
            END as stock_status,
            -- Stock value
            (ps.current_stock * COALESCE(ps.last_cost, p.cost)) as stock_value
        FROM products p
        INNER JOIN product_stocks ps ON p.id = ps.product_id
        INNER JOIN locations l ON ps.location_id = l.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
        GROUP BY p.id, p.sku, p.name, p.images, p.quantity, p.reorder_level, c.name, b.name, l.id, l.name, l.type, ps.current_stock, ps.reorder_level, ps.reserved, ps.allocated, ps.on_hold, ps.last_cost, p.cost
        ORDER BY 
            CASE 
                WHEN ps.current_stock <= 0 THEN 1
                WHEN ps.current_stock <= COALESCE(ps.reorder_level, p.reorder_level) THEN 2
                WHEN ps.current_stock <= (COALESCE(ps.reorder_level, p.reorder_level) * 1.5) THEN 3
                ELSE 4
            END,
            ps.current_stock ASC,
            l.name ASC,
            p.name ASC
    ";
    
    $stmt = $pdo->prepare($alertReportQuery);
    $stmt->execute($params);
    $productData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $totalProducts = count($productData);
    $outOfStockCount = 0;
    $belowReorderCount = 0;
    $lowStockCount = 0;
    $normalStockCount = 0;
    $totalStockValue = 0;
    $totalItems = 0;
    
    foreach ($productData as $row) {
        $totalItems += $row['current_stock'];
        $totalStockValue += $row['stock_value'];
        
        switch ($row['stock_status']) {
            case 'Out of Stock':
                $outOfStockCount++;
                break;
            case 'Below Reorder Level':
                $belowReorderCount++;
                break;
            case 'Low Stock':
                $lowStockCount++;
                break;
            case 'Normal Stock':
                $normalStockCount++;
                break;
        }
    }

    error_log("Quantity Alert Export data found: " . count($productData) . " records");

    // Export based on format
    switch ($exportFormat) {
        case 'pdf':
            exportQuantityAlertPDF($productData, $totalProducts, $outOfStockCount, $belowReorderCount, $lowStockCount, $normalStockCount, $totalItems, $totalStockValue);
            break;
        case 'excel':
            exportQuantityAlertExcel($productData, $totalProducts, $outOfStockCount, $belowReorderCount, $lowStockCount, $normalStockCount, $totalItems, $totalStockValue);
            break;
        default:
            throw new Exception('Unsupported export format: ' . $exportFormat);
    }

} catch (Exception $e) {
    error_log("Quantity alert export error: " . $e->getMessage());
    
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

function exportQuantityAlertExcel($data, $totalProducts, $outOfStockCount, $belowReorderCount, $lowStockCount, $normalStockCount, $totalItems, $totalStockValue) {
    // Create new Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator('Super POS System')
        ->setLastModifiedBy('Super POS System')
        ->setTitle('Product Quantity Alert Report')
        ->setSubject('Product Quantity Alert Data Export');

    // HEADER SECTION
    $sheet->setCellValue('A1', 'PRODUCT QUANTITY ALERT REPORT');
    $sheet->mergeCells('A1:J1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $sheet->setCellValue('A2', 'Generated:');
    $sheet->setCellValue('B2', date('Y-m-d H:i:s'));
    
    // Summary statistics
    $sheet->setCellValue('D2', 'Total Products:');
    $sheet->setCellValue('E2', $totalProducts);
    $sheet->setCellValue('D3', 'Total Items:');
    $sheet->setCellValue('E3', $totalItems);
    $sheet->setCellValue('F2', 'Out of Stock:');
    $sheet->setCellValue('G2', $outOfStockCount);
    $sheet->setCellValue('F3', 'Below Reorder:');
    $sheet->setCellValue('G3', $belowReorderCount);
    $sheet->setCellValue('H2', 'Low Stock:');
    $sheet->setCellValue('I2', $lowStockCount);
    $sheet->setCellValue('H3', 'Normal Stock:');
    $sheet->setCellValue('I3', $normalStockCount);
    $sheet->setCellValue('J2', 'Total Value:');
    $sheet->setCellValue('J3', $totalStockValue);

    // Format summary values
    $sheet->getStyle('J3')->getNumberFormat()->setFormatCode('"KES "#,##0.00');

    // COLUMN HEADERS
    $headerRow = 6;
    $headers = ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Location Type', 'Current Stock', 'Available Stock', 'Reorder Level', 'Reserved', 'Allocated', 'On Hold', 'Stock Value', 'Status'];
    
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
        $sheet->setCellValue('A' . $currentRow, 'No quantity alert data found for the selected criteria');
        $sheet->mergeCells('A' . $currentRow . ':N' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    } else {
        foreach ($data as $row) {
            $sheet->setCellValue('A' . $currentRow, $row['sku']);
            $sheet->setCellValue('B' . $currentRow, $row['name']);
            $sheet->setCellValue('C' . $currentRow, $row['category_name']);
            $sheet->setCellValue('D' . $currentRow, $row['brand_name']);
            $sheet->setCellValue('E' . $currentRow, $row['location_name']);
            $sheet->setCellValue('F' . $currentRow, $row['location_type']);
            $sheet->setCellValue('G' . $currentRow, $row['current_stock']);
            $sheet->setCellValue('H' . $currentRow, $row['available_stock']);
            $sheet->setCellValue('I' . $currentRow, $row['effective_reorder_level']);
            $sheet->setCellValue('J' . $currentRow, $row['reserved']);
            $sheet->setCellValue('K' . $currentRow, $row['allocated']);
            $sheet->setCellValue('L' . $currentRow, $row['on_hold']);
            $sheet->setCellValue('M' . $currentRow, $row['stock_value']);
            $sheet->setCellValue('N' . $currentRow, $row['stock_status']);
            
            // Format numbers
            $sheet->getStyle('G' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('I' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('J' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('K' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('L' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle('M' . $currentRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
            
            // Color code status
            $statusCell = 'N' . $currentRow;
            switch ($row['stock_status']) {
                case 'Out of Stock':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FF0000');
                    break;
                case 'Below Reorder Level':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FFA500');
                    break;
                case 'Low Stock':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('1E90FF');
                    break;
                case 'Normal Stock':
                    $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('008000');
                    break;
            }
            
            // Color code current stock based on status
            $stockCell = 'G' . $currentRow;
            if ($row['current_stock'] <= 0) {
                $sheet->getStyle($stockCell)->getFont()->getColor()->setRGB('FF0000');
            } elseif ($row['current_stock'] <= $row['effective_reorder_level']) {
                $sheet->getStyle($stockCell)->getFont()->getColor()->setRGB('FFA500');
            } elseif ($row['current_stock'] <= ($row['effective_reorder_level'] * 1.5)) {
                $sheet->getStyle($stockCell)->getFont()->getColor()->setRGB('1E90FF');
            } else {
                $sheet->getStyle($stockCell)->getFont()->getColor()->setRGB('008000');
            }
            
            // Alternate row coloring
            if ($currentRow % 2 == 0) {
                $sheet->getStyle('A' . $currentRow . ':N' . $currentRow)
                    ->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8F9FA');
            }
            
            $currentRow++;
        }
        
        // SUMMARY ROW
        $summaryRow = $currentRow + 1;
        $sheet->setCellValue('A' . $summaryRow, 'TOTAL SUMMARY');
        $sheet->mergeCells('A' . $summaryRow . ':F' . $summaryRow);
        $sheet->setCellValue('G' . $summaryRow, $totalItems);
        $sheet->setCellValue('H' . $summaryRow, '');
        $sheet->setCellValue('I' . $summaryRow, '');
        $sheet->setCellValue('J' . $summaryRow, '');
        $sheet->setCellValue('K' . $summaryRow, '');
        $sheet->setCellValue('L' . $summaryRow, '');
        $sheet->setCellValue('M' . $summaryRow, $totalStockValue);
        $sheet->setCellValue('N' . $summaryRow, sprintf('Out: %d | Below: %d | Low: %d | Normal: %d', 
            $outOfStockCount, $belowReorderCount, $lowStockCount, $normalStockCount));
        
        $sheet->getStyle('A' . $summaryRow . ':N' . $summaryRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '27AE60']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        
        $sheet->getStyle('G' . $summaryRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $sheet->getStyle('M' . $summaryRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
    }
    
    // Auto-size columns
    foreach (range('A', 'N') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Apply borders to all data cells
    if (!empty($data)) {
        $lastDataRow = $currentRow - 1;
        $sheet->getStyle('A6:N' . $lastDataRow)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
    
    // Set headers and output
    $filename = "product_quantity_alert_report_" . date('Y-m-d_H-i-s') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

function exportQuantityAlertPDF($data, $totalProducts, $outOfStockCount, $belowReorderCount, $lowStockCount, $normalStockCount, $totalItems, $totalStockValue) {
    // For PDF export, we'll create a CSV as fallback
    // You can replace this with actual TCPDF code if you have the library installed
    
    $filename = "product_quantity_alert_report_" . date('Y-m-d_H-i-s') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['PRODUCT QUANTITY ALERT REPORT']);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Products:', $totalProducts]);
    fputcsv($output, ['Total Items:', $totalItems]);
    fputcsv($output, ['Total Stock Value:', 'KES ' . number_format($totalStockValue, 2)]);
    fputcsv($output, ['Out of Stock:', $outOfStockCount]);
    fputcsv($output, ['Below Reorder Level:', $belowReorderCount]);
    fputcsv($output, ['Low Stock:', $lowStockCount]);
    fputcsv($output, ['Normal Stock:', $normalStockCount]);
    fputcsv($output, []); // Empty line
    
    // Data headers
    fputcsv($output, ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Location Type', 'Current Stock', 'Available Stock', 'Reorder Level', 'Reserved', 'Allocated', 'On Hold', 'Stock Value', 'Status']);
    
    // Data rows
    if (empty($data)) {
        fputcsv($output, ['No quantity alert data found for the selected criteria']);
    } else {
        foreach ($data as $row) {
            fputcsv($output, [
                $row['sku'],
                $row['name'],
                $row['category_name'],
                $row['brand_name'],
                $row['location_name'],
                $row['location_type'],
                number_format($row['current_stock'], 2),
                number_format($row['available_stock'], 2),
                number_format($row['effective_reorder_level'], 2),
                number_format($row['reserved'], 2),
                number_format($row['allocated'], 2),
                number_format($row['on_hold'], 2),
                'KES ' . number_format($row['stock_value'], 2),
                $row['stock_status']
            ]);
        }
    }
    
    fclose($output);
    exit;
}