<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../vendor/autoload.php'; // Composer autoload

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    $exportFormat = $_POST['export_format'] ?? 'excel';
    
    // Get filter parameters
    $locationId = $_POST['location_id'] ?? null;
    $categoryId = $_POST['category_id'] ?? null;
    $productId = $_POST['product_id'] ?? null;
    $unit = $_POST['unit'] ?? null;

    // Build WHERE conditions
    $conditions = [
        "p.tenant_id = ?",
        "p.status = 1",
        "ps.tenant_id = ?",
        "l.tenant_id = ?",
        "ps.deleted_at IS NULL",
        "l.deleted_at IS NULL"
    ];
    
    $params = [$tenantId, $tenantId, $tenantId];
    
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
    
    // Product filter
    if ($productId && $productId !== 'all') {
        $conditions[] = "p.id = ?";
        $params[] = $productId;
    }
    
    // Unit filter
    if ($unit && $unit !== 'all') {
        $conditions[] = "p.unit = ?";
        $params[] = $unit;
    }
    
    $whereClause = implode(' AND ', $conditions);

    // Get inventory data
    $inventoryQuery = "
        SELECT 
            p.id,
            p.sku,
            p.name,
            p.unit,
            p.reorder_level,
            p.cost,
            COALESCE(c.name, 'N/A') as category_name,
            COALESCE(b.name, 'N/A') as brand_name,
            l.id as location_id,
            l.name as location_name,
            l.type as location_type,
            ps.current_stock,
            ps.stock_in,
            ps.stock_out,
            ps.reserved,
            ps.allocated,
            ps.on_hold,
            -- Calculate available stock (current - reserved - allocated - on_hold)
            (ps.current_stock - COALESCE(ps.reserved, 0) - COALESCE(ps.allocated, 0) - COALESCE(ps.on_hold, 0)) as available_stock,
            -- Stock value
            (ps.current_stock * COALESCE(ps.last_cost, p.cost)) as stock_value,
            -- Stock status
            CASE 
                WHEN ps.current_stock <= 0 THEN 'Out of Stock'
                WHEN ps.current_stock <= p.reorder_level THEN 'Low Stock'
                ELSE 'In Stock'
            END as stock_status
        FROM products p
        INNER JOIN product_stocks ps ON p.id = ps.product_id
        INNER JOIN locations l ON ps.location_id = l.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE $whereClause
        ORDER BY l.name ASC, p.name ASC
    ";
    
    $inventoryStmt = $pdo->prepare($inventoryQuery);
    $inventoryStmt->execute($params);
    $inventoryData = $inventoryStmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate summary
    $totalProducts = count($inventoryData);
    $totalItems = 0;
    $totalValue = 0;
    $outOfStockCount = 0;
    $lowStockCount = 0;
    
    foreach ($inventoryData as $row) {
        $totalItems += $row['current_stock'];
        $totalValue += $row['stock_value'];
        
        if ($row['current_stock'] <= 0) {
            $outOfStockCount++;
        } elseif ($row['current_stock'] <= $row['reorder_level']) {
            $lowStockCount++;
        }
    }

    // Export based on format
    switch ($exportFormat) {
        case 'pdf':
            exportInventoryPDF($inventoryData, $totalProducts, $totalItems, $totalValue, $outOfStockCount, $lowStockCount);
            break;
        case 'excel':
            exportInventoryExcel($inventoryData, $totalProducts, $totalItems, $totalValue, $outOfStockCount, $lowStockCount);
            break;
        default:
            throw new Exception('Unsupported export format');
    }

} catch (Exception $e) {
    error_log("Inventory export error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Export failed: ' . $e->getMessage()
    ]);
}

function exportInventoryExcel($data, $totalProducts, $totalItems, $totalValue, $outOfStockCount, $lowStockCount) {
    // Create new Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator('Super POS System')
        ->setLastModifiedBy('Super POS System')
        ->setTitle('Inventory Report')
        ->setSubject('Inventory Data Export')
        ->setDescription('Inventory report generated by Super POS System');
    
    // HEADER SECTION
    $sheet->setCellValue('A1', 'INVENTORY REPORT');
    $sheet->mergeCells('A1:J1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $sheet->setCellValue('A2', 'Generated:');
    $sheet->setCellValue('B2', date('Y-m-d H:i:s'));
    $sheet->setCellValue('A3', 'Total Products:');
    $sheet->setCellValue('B3', $totalProducts);
    $sheet->setCellValue('A4', 'Total Items:');
    $sheet->setCellValue('B4', $totalItems);
    $sheet->setCellValue('D2', 'Total Value:');
    $sheet->setCellValue('E2', $totalValue);
    $sheet->setCellValue('D3', 'Out of Stock:');
    $sheet->setCellValue('E3', $outOfStockCount);
    $sheet->setCellValue('D4', 'Low Stock:');
    $sheet->setCellValue('E4', $lowStockCount);
    
    // Format summary values
    $sheet->getStyle('E2')->getNumberFormat()->setFormatCode('"₦"#,##0.00');
    
    // COLUMN HEADERS
    $headerRow = 6;
    $headers = ['SKU', 'Product Name', 'Category', 'Brand', 'Location', 'Unit', 'Current Stock', 'Available Stock', 'Stock Value', 'Status'];
    
    foreach ($headers as $index => $header) {
        $cell = chr(65 + $index) . $headerRow;
        $sheet->setCellValue($cell, $header);
        $sheet->getStyle($cell)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
    }
    
    // DATA ROWS - Collect data for dynamic sizing
    $currentRow = $headerRow + 1;
    $maxLengths = [
        'sku' => 0,
        'name' => 0,
        'category' => 0,
        'brand' => 0,
        'location' => 0
    ];
    
    foreach ($data as $row) {
        // Track maximum lengths for dynamic column sizing
        $maxLengths['sku'] = max($maxLengths['sku'], strlen($row['sku']));
        $maxLengths['name'] = max($maxLengths['name'], strlen($row['name']));
        $maxLengths['category'] = max($maxLengths['category'], strlen($row['category_name']));
        $maxLengths['brand'] = max($maxLengths['brand'], strlen($row['brand_name']));
        $maxLengths['location'] = max($maxLengths['location'], strlen($row['location_name']));
        
        $sheet->setCellValue('A' . $currentRow, $row['sku']);
        $sheet->setCellValue('B' . $currentRow, $row['name']);
        $sheet->setCellValue('C' . $currentRow, $row['category_name']);
        $sheet->setCellValue('D' . $currentRow, $row['brand_name']);
        $sheet->setCellValue('E' . $currentRow, $row['location_name']);
        $sheet->setCellValue('F' . $currentRow, $row['unit']);
        $sheet->setCellValue('G' . $currentRow, $row['current_stock']);
        $sheet->setCellValue('H' . $currentRow, $row['available_stock']);
        $sheet->setCellValue('I' . $currentRow, $row['stock_value']);
        $sheet->setCellValue('J' . $currentRow, $row['stock_status']);
        
        // Format numbers
        $sheet->getStyle('G' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
        $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
        $sheet->getStyle('I' . $currentRow)->getNumberFormat()->setFormatCode('"KES "#,##0.00');
        
        // Color code stock status
        $statusCell = 'J' . $currentRow;
        switch ($row['stock_status']) {
            case 'Out of Stock':
                $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FF0000');
                break;
            case 'Low Stock':
                $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('FFA500');
                break;
            case 'In Stock':
                $sheet->getStyle($statusCell)->getFont()->getColor()->setRGB('008000');
                break;
        }
        
        // Alternate row coloring
        if ($currentRow % 2 == 0) {
            $sheet->getStyle('A' . $currentRow . ':J' . $currentRow)
                ->getFill()->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('F8F9FA');
        }
        
        $currentRow++;
    }
    
    // DYNAMIC COLUMN WIDTHS BASED ON CONTENT
    setInventoryColumnWidths($sheet, $maxLengths, count($data));
    
    // SUMMARY ROW
    $summaryRow = $currentRow + 1;
    $sheet->setCellValue('A' . $summaryRow, 'TOTAL SUMMARY');
    $sheet->mergeCells('A' . $summaryRow . ':F' . $summaryRow);
    $sheet->setCellValue('G' . $summaryRow, $totalItems);
    $sheet->setCellValue('I' . $summaryRow, $totalValue);
    
    $sheet->getStyle('A' . $summaryRow . ':J' . $summaryRow)->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '27AE60']],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
    ]);
    
    $sheet->getStyle('I' . $summaryRow)->getNumberFormat()->setFormatCode('"KES"#,##0.00');
    
    // Apply borders to all data cells
    $lastDataRow = $currentRow - 1;
    $sheet->getStyle('A6:J' . $lastDataRow)->getBorders()
        ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    
    // Set print settings
    $sheet->getPageSetup()
        ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
        ->setPaperSize(PageSetup::PAPERSIZE_A4)
        ->setFitToWidth(1)
        ->setFitToHeight(0);
    
    // Set headers and output
    $filename = "inventory_report_" . date('Y-m-d_H-i-s') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/**
 * Set dynamic column widths for inventory report
 */
function setInventoryColumnWidths($sheet, $maxLengths, $dataCount) {
    // Base widths (minimum widths)
    $baseWidths = [
        'sku' => 15,
        'name' => 25,
        'category' => 18,
        'brand' => 18,
        'location' => 20,
        'unit' => 10,
        'current_stock' => 15,
        'available_stock' => 15,
        'stock_value' => 15,
        'status' => 12
    ];
    
    // Calculate dynamic widths based on content
    $skuWidth = max($baseWidths['sku'], min(30, $maxLengths['sku'] * 1.2 + 2));
    $nameWidth = max($baseWidths['name'], min(35, $maxLengths['name'] * 0.8 + 5));
    $categoryWidth = max($baseWidths['category'], min(22, $maxLengths['category'] * 0.9 + 3));
    $brandWidth = max($baseWidths['brand'], min(22, $maxLengths['brand'] * 0.9 + 3));
    $locationWidth = max($baseWidths['location'], min(25, $maxLengths['location'] * 0.9 + 3));
    
    // Set column widths
    $sheet->getColumnDimension('A')->setWidth($skuWidth);          // SKU
    $sheet->getColumnDimension('B')->setWidth($nameWidth);         // Product Name
    $sheet->getColumnDimension('C')->setWidth($categoryWidth);     // Category
    $sheet->getColumnDimension('D')->setWidth($brandWidth);        // Brand
    $sheet->getColumnDimension('E')->setWidth($locationWidth);     // Location
    $sheet->getColumnDimension('F')->setWidth($baseWidths['unit']);           // Unit
    $sheet->getColumnDimension('G')->setWidth($baseWidths['current_stock']);  // Current Stock
    $sheet->getColumnDimension('H')->setWidth($baseWidths['available_stock']); // Available Stock
    $sheet->getColumnDimension('I')->setWidth($baseWidths['stock_value']);    // Stock Value
    $sheet->getColumnDimension('J')->setWidth($baseWidths['status']);         // Status
    
    // Enable text wrapping for long content
    $sheet->getStyle('B:B')->getAlignment()->setWrapText(true); // Product Name
    $sheet->getStyle('C:C')->getAlignment()->setWrapText(true); // Category
    $sheet->getStyle('D:D')->getAlignment()->setWrapText(true); // Brand
    $sheet->getStyle('E:E')->getAlignment()->setWrapText(true); // Location
}

function exportInventoryPDF($data, $totalProducts, $totalItems, $totalValue, $outOfStockCount, $lowStockCount) {
    // Create new PDF document
    $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Super POS System');
    $pdf->SetAuthor('Super POS System');
    $pdf->SetTitle('Inventory Report');
    $pdf->SetSubject('Inventory Data Export');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Set margins
    $pdf->SetMargins(10, 15, 10); // Reduced side margins for more space
    $pdf->SetAutoPageBreak(TRUE, 15);
    
    // Add a page
    $pdf->AddPage();
    
    // Title
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'INVENTORY REPORT', 0, 1, 'C');
    $pdf->Ln(5);
    
    // Report info
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1);
    $pdf->Cell(0, 6, 'Total Products: ' . $totalProducts . ' | Total Items: ' . number_format($totalItems) . ' | Total Value: KES ' . number_format($totalValue, 2), 0, 1);
    $pdf->Cell(0, 6, 'Stock Status: ' . $outOfStockCount . ' Out of Stock | ' . $lowStockCount . ' Low Stock | ' . ($totalProducts - $outOfStockCount - $lowStockCount) . ' In Stock', 0, 1);
    $pdf->Ln(10);
    
    // Calculate dynamic column widths based on actual content
    $columnWidths = calculateDynamicPDFColumnWidths($data);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 9);
    $header = ['SKU', 'Product Name', 'Category', 'Location', 'Unit', 'Stock', 'Available', 'Value', 'Status'];
    
    // Header background
    $pdf->SetFillColor(44, 62, 80);
    $pdf->SetTextColor(255);
    
    foreach ($header as $index => $head) {
        $pdf->Cell($columnWidths[$index], 8, $head, 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table data
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', '', 8);
    
    $fill = false;
    foreach ($data as $row) {
        // Check if we need a new page
        if ($pdf->GetY() > 180) { // 180mm from top, leaving space for footer
            $pdf->AddPage();
            // Redraw header on new page
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(44, 62, 80);
            $pdf->SetTextColor(255);
            foreach ($header as $index => $head) {
                $pdf->Cell($columnWidths[$index], 8, $head, 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetTextColor(0);
            $pdf->SetFont('helvetica', '', 8);
            $fill = false; // Reset fill pattern on new page
        }
        
        // Alternate row background
        if ($fill) {
            $pdf->SetFillColor(245, 245, 245);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        
        // Use actual content without truncation (columns will adjust)
        $sku = $row['sku'];
        $name = $row['name'];
        $category = $row['category_name'];
        $location = $row['location_name'];
        
        $pdf->Cell($columnWidths[0], 6, $sku, 1, 0, 'L', $fill);
        $pdf->Cell($columnWidths[1], 6, $name, 1, 0, 'L', $fill);
        $pdf->Cell($columnWidths[2], 6, $category, 1, 0, 'L', $fill);
        $pdf->Cell($columnWidths[3], 6, $location, 1, 0, 'L', $fill);
        $pdf->Cell($columnWidths[4], 6, $row['unit'], 1, 0, 'C', $fill);
        $pdf->Cell($columnWidths[5], 6, number_format($row['current_stock']), 1, 0, 'R', $fill);
        $pdf->Cell($columnWidths[6], 6, number_format($row['available_stock']), 1, 0, 'R', $fill);
        $pdf->Cell($columnWidths[7], 6, 'KES ' . number_format($row['stock_value'], 2), 1, 0, 'R', $fill);
        
        // Color code status
        switch ($row['stock_status']) {
            case 'Out of Stock':
                $pdf->SetTextColor(255, 0, 0);
                break;
            case 'Low Stock':
                $pdf->SetTextColor(255, 165, 0);
                break;
            case 'In Stock':
                $pdf->SetTextColor(0, 128, 0);
                break;
        }
        
        $pdf->Cell($columnWidths[8], 6, $row['stock_status'], 1, 0, 'C', $fill);
        $pdf->SetTextColor(0); // Reset color
        
        $pdf->Ln();
        $fill = !$fill;
    }
    
    // Summary row
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(39, 174, 96);
    $pdf->SetTextColor(255);
    
    $totalWidth = $columnWidths[0] + $columnWidths[1] + $columnWidths[2] + $columnWidths[3] + $columnWidths[4];
    $pdf->Cell($totalWidth, 8, 'TOTAL SUMMARY', 1, 0, 'C', true);
    $pdf->Cell($columnWidths[5], 8, number_format($totalItems), 1, 0, 'R', true);
    $pdf->Cell($columnWidths[6], 8, '', 1, 0, 'R', true);
    $pdf->Cell($columnWidths[7], 8, 'KES ' . number_format($totalValue, 2), 1, 0, 'R', true);
    $pdf->Cell($columnWidths[8], 8, '', 1, 0, 'C', true);
    
    // Output PDF
    $filename = "inventory_report_" . date('Y-m-d_H-i-s') . ".pdf";
    $pdf->Output($filename, 'D');
    exit;
}

/**
 * Calculate dynamic column widths based on actual content analysis
 */
function calculateDynamicPDFColumnWidths($data) {
    // Initialize max lengths for each column
    $maxLengths = [
        'sku' => 3, // Minimum width for "SKU" header
        'name' => 12, // Minimum width for "Product Name" header
        'category' => 8, // Minimum width for "Category" header
        'location' => 8, // Minimum width for "Location" header
        'unit' => 4, // Minimum width for "Unit" header
        'stock' => 5, // Minimum width for "Stock" header
        'available' => 9, // Minimum width for "Available" header
        'value' => 5, // Minimum width for "Value" header
        'status' => 6 // Minimum width for "Status" header
    ];
    
    // Analyze actual data content
    foreach ($data as $row) {
        $maxLengths['sku'] = max($maxLengths['sku'], strlen($row['sku']));
        $maxLengths['name'] = max($maxLengths['name'], strlen($row['name']));
        $maxLengths['category'] = max($maxLengths['category'], strlen($row['category_name']));
        $maxLengths['location'] = max($maxLengths['location'], strlen($row['location_name']));
        $maxLengths['unit'] = max($maxLengths['unit'], strlen($row['unit']));
        
        // For numeric columns, use reasonable fixed widths
        $stockStr = number_format($row['current_stock']);
        $availableStr = number_format($row['available_stock']);
        $valueStr = 'KES ' . number_format($row['stock_value'], 2);
        
        $maxLengths['stock'] = max($maxLengths['stock'], strlen($stockStr));
        $maxLengths['available'] = max($maxLengths['available'], strlen($availableStr));
        $maxLengths['value'] = max($maxLengths['value'], strlen($valueStr));
        $maxLengths['status'] = max($maxLengths['status'], strlen($row['stock_status']));
    }
    
    // Convert character lengths to mm widths
    // Approximate conversion: 1 character ≈ 1.5mm for font size 8
    $charToMm = 1.5;
    
    $widths = [];
    $widths[0] = max(15, min(40, $maxLengths['sku'] * $charToMm + 4)); // SKU: 15-40mm
    $widths[1] = max(25, min(60, $maxLengths['name'] * $charToMm + 6)); // Product Name: 25-60mm
    $widths[2] = max(20, min(40, $maxLengths['category'] * $charToMm + 4)); // Category: 20-40mm
    $widths[3] = max(20, min(40, $maxLengths['location'] * $charToMm + 4)); // Location: 20-40mm
    $widths[4] = max(12, min(20, $maxLengths['unit'] * $charToMm + 3)); // Unit: 12-20mm
    $widths[5] = max(15, min(25, $maxLengths['stock'] * $charToMm + 3)); // Stock: 15-25mm
    $widths[6] = max(15, min(25, $maxLengths['available'] * $charToMm + 3)); // Available: 15-25mm
    $widths[7] = max(18, min(30, $maxLengths['value'] * $charToMm + 4)); // Value: 18-30mm
    $widths[8] = max(15, min(25, $maxLengths['status'] * $charToMm + 3)); // Status: 15-25mm
    
    // Calculate total width
    $totalWidth = array_sum($widths);
    $pageWidth = 277; // A4 landscape width in mm (297 - 10 - 10 margins)
    
    // If total width exceeds page width, scale down proportionally
    if ($totalWidth > $pageWidth) {
        $scaleFactor = $pageWidth / $totalWidth;
        foreach ($widths as &$width) {
            $width = $width * $scaleFactor;
        }
    }
    
    // Ensure minimum widths are maintained after scaling
    $minWidths = [15, 25, 20, 20, 12, 15, 15, 18, 15];
    foreach ($widths as $index => &$width) {
        $width = max($minWidths[$index], $width);
    }
    
    return $widths;
}


/**
 * Calculate optimal PDF column widths for inventory report
 */
function calculateInventoryPDFColumnWidths($data) {
    // Analyze content lengths
    $maxSkuLength = 0;
    $maxNameLength = 0;
    $maxCategoryLength = 0;
    $maxLocationLength = 0;
    
    foreach ($data as $row) {
        $maxSkuLength = max($maxSkuLength, strlen($row['sku']));
        $maxNameLength = max($maxNameLength, strlen($row['name']));
        $maxCategoryLength = max($maxCategoryLength, strlen($row['category_name']));
        $maxLocationLength = max($maxLocationLength, strlen($row['location_name']));
    }
    
    // Dynamic widths based on content
    $skuWidth = min(25, max(15, $maxSkuLength * 0.7 + 5));
    $nameWidth = min(35, max(20, $maxNameLength * 0.6 + 5));
    $categoryWidth = min(20, max(15, $maxCategoryLength * 0.7 + 3));
    $locationWidth = min(22, max(15, $maxLocationLength * 0.7 + 3));
    
    return [
        $skuWidth,          // SKU
        $nameWidth,         // Product Name
        $categoryWidth,     // Category
        $locationWidth,     // Location
        12,                 // Unit
        15,                 // Stock
        15,                 // Available
        18,                 // Value
        15                  // Status
    ];
}
?>