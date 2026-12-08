<?php
require_once '../../inc/dbconn.php';

// Check if PhpSpreadsheet is installed
if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
    // Use PhpSpreadsheet to create a proper Excel file
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set headers
    $headers = [
        'SKU *',
        'Product Name *', 
        'Category *',
        'Brand',
        'Price *',
        'Quantity *',
        'Unit',
        'Cost',
        'Description',
        'Barcode',
        'Reorder Level',
        'Tax Rate (%)',
        'Status (1=Active, 0=Inactive)'
    ];
    
    // Add headers to first row
    $sheet->fromArray($headers, NULL, 'A1');
    
    // Add sample data
    $sampleData = [
        ['SKU-001', 'Sample Product 1', 'Electronics', 'Samsung', 100.00, 50, 'pcs', 80.00, 'Sample description', '123456789012', 10, 16.00, 1],
        ['SKU-002', 'Sample Product 2', 'Clothing', 'Nike', 45.99, 100, 'pcs', 35.00, 'Another sample', '', 20, 8.00, 1]
    ];
    
    $sheet->fromArray($sampleData, NULL, 'A2');
    
    // Auto size columns
    foreach (range('A', 'M') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Set header style for required fields
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => '4CAF50']],
        'font' => ['color' => ['rgb' => 'FFFFFF']]
    ];
    
    $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);
    
    // Output
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="products_import_template.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
    
} else {
    // Fallback: Create a simple CSV template
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="products_import_template.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Headers
    fputcsv($output, [
        'SKU *',
        'Product Name *', 
        'Category *',
        'Brand',
        'Price *',
        'Quantity *',
        'Unit',
        'Cost',
        'Description',
        'Barcode',
        'Reorder Level',
        'Tax Rate (%)',
        'Status (1=Active, 0=Inactive)'
    ]);
    
    // Sample data
    fputcsv($output, ['SKU-001', 'Sample Product 1', 'Electronics', 'Samsung', '100.00', '50', 'pcs', '80.00', 'Sample description', '123456789012', '10', '16.00', '1']);
    fputcsv($output, ['SKU-002', 'Sample Product 2', 'Clothing', 'Nike', '45.99', '100', 'pcs', '35.00', 'Another sample', '', '20', '8.00', '1']);
    
    fclose($output);
    exit;
}
?>