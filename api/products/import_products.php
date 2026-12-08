<?php
require_once '../../inc/dbconn.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'preview';
$update_existing = isset($_POST['update_existing']) ? (bool)$_POST['update_existing'] : true;
$skip_invalid = isset($_POST['skip_invalid']) ? (bool)$_POST['skip_invalid'] : true;

try {
    if ($action === 'preview') {
        // Preview mode - just validate file
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('No file uploaded or upload error. Error code: ' . $_FILES['file']['error']);
        }
        
        $file = $_FILES['file']['tmp_name'];
        $filename = $_FILES['file']['name'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        // Parse file
        $data = [];
        $errors = [];
        
        if ($extension === 'csv') {
            $data = parseCSV($file);
        } elseif (in_array($extension, ['xlsx', 'xls'])) {
            $data = parseExcel($file, $extension);
        } else {
            throw new Exception('Unsupported file format. Please use Excel (.xlsx, .xls) or CSV files.');
        }
        
        if (empty($data)) {
            throw new Exception('The file appears to be empty or could not be read.');
        }
        
        // Remove header row (first row)
        $headers = array_shift($data);
        
        // Validate and preview
        $total_rows = count($data);
        $valid_rows = 0;
        
        // Simple validation
        foreach ($data as $index => $row) {
            // Check if it has minimum required columns
            if (isset($row[0]) && isset($row[1]) && isset($row[2]) && isset($row[4]) && isset($row[5])) {
                $valid_rows++;
            }
        }
        
        // Sample preview data (first 5 rows)
        $preview_data = array_slice($data, 0, 5);
        
        echo json_encode([
            'success' => true,
            'total_rows' => $total_rows,
            'valid_rows' => $valid_rows,
            'import_count' => $valid_rows, // This would need actual database checking
            'update_count' => 0,
            'data' => $preview_data,
            'headers' => $headers
        ]);
        
    } else if ($action === 'import') {
        // Import mode
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('No file uploaded or upload error');
        }
        
        $file = $_FILES['file']['tmp_name'];
        $filename = $_FILES['file']['name'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        // Parse file
        $data = [];
        if ($extension === 'csv') {
            $data = parseCSV($file);
        } elseif (in_array($extension, ['xlsx', 'xls'])) {
            $data = parseExcel($file, $extension);
        } else {
            throw new Exception('Unsupported file format');
        }
        
        if (empty($data)) {
            throw new Exception('The file appears to be empty or could not be read.');
        }
        
        // Remove header row
        array_shift($data);
        
        // Import products
        $results = importProducts($data, $tenant_id, $user_id, $update_existing, $skip_invalid);
        
        echo json_encode([
            'success' => true,
            'imported_count' => $results['imported'],
            'updated_count' => $results['updated'],
            'skipped_count' => $results['skipped'],
            'failed_count' => $results['failed'],
            'errors' => $results['errors']
        ]);
        
    } else {
        throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

function parseCSV($file) {
    $rows = [];
    if (($handle = fopen($file, "r")) !== FALSE) {
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $rows[] = $data;
        }
        fclose($handle);
    }
    return $rows;
}

function parseExcel($file, $extension) {
    // Check if PhpSpreadsheet is available
    $rows = [];
    
    // Simple fallback for now - you need to install PhpSpreadsheet
    // For temporary solution, convert Excel to CSV if needed
    if ($extension === 'xlsx' || $extension === 'xls') {
        // Try to use shell_exec to convert with libreoffice or ssconvert
        $csv_file = tempnam(sys_get_temp_dir(), 'csv_');
        
        if ($extension === 'xlsx') {
            $command = "xlsx2csv \"$file\" \"$csv_file\"";
        } else {
            $command = "xls2csv \"$file\" \"$csv_file\"";
        }
        
        @exec($command, $output, $return_var);
        
        if ($return_var === 0 && file_exists($csv_file)) {
            $rows = parseCSV($csv_file);
            unlink($csv_file);
        } else {
            // Fallback: Try to read as CSV anyway (might work for simple files)
            $rows = parseCSV($file);
        }
    }
    
    return $rows;
}

function importProducts($data, $tenant_id, $user_id, $update_existing, $skip_invalid) {
    global $pdo;
    
    $results = [
        'imported' => 0,
        'updated' => 0,
        'skipped' => 0,
        'failed' => 0,
        'errors' => []
    ];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        foreach ($data as $index => $row) {
            $row_num = $index + 2; // +2 because: +1 for 0-index, +1 for header row
            
            try {
                // Skip empty rows
                if (empty(array_filter($row))) {
                    $results['skipped']++;
                    continue;
                }
                
                // Validate required fields - adjust indexes based on your template
                // SKU, Product Name, Category, Price, Quantity are required
                if (!isset($row[0]) || trim($row[0]) === '' || 
                    !isset($row[1]) || trim($row[1]) === '' ||
                    !isset($row[2]) || trim($row[2]) === '' ||
                    !isset($row[4]) || trim($row[4]) === '' ||
                    !isset($row[5]) || trim($row[5]) === '') {
                    
                    if ($skip_invalid) {
                        $results['skipped']++;
                        $results['errors'][] = "Row $row_num: Missing required fields";
                        continue;
                    } else {
                        throw new Exception("Missing required fields");
                    }
                }
                
                // Map columns based on template
                $sku = trim($row[0]);
                $name = trim($row[1]);
                $category_name = trim($row[2]);
                $brand_name = isset($row[3]) ? trim($row[3]) : '';
                $price = (float)str_replace(',', '', trim($row[4]));
                $quantity = (int)trim($row[5]);
                $unit = isset($row[6]) ? trim($row[6]) : 'pcs';
                $cost = isset($row[7]) && trim($row[7]) !== '' ? (float)str_replace(',', '', trim($row[7])) : 0;
                $description = isset($row[8]) ? trim($row[8]) : null;
                $barcode = isset($row[9]) ? trim($row[9]) : null;
                $reorder_level = isset($row[10]) && trim($row[10]) !== '' ? (int)trim($row[10]) : 0;
                $tax_rate = isset($row[11]) && trim($row[11]) !== '' ? (float)trim($row[11]) : 0;
                $status = isset($row[12]) && trim($row[12]) !== '' ? (int)trim($row[12]) : 1;
                
                // Validate data
                if ($price <= 0) {
                    throw new Exception("Price must be greater than 0");
                }
                
                if ($quantity < 0) {
                    throw new Exception("Quantity cannot be negative");
                }
                
                // Get category ID
                $catStmt = $pdo->prepare("SELECT id FROM categories WHERE tenant_id = ? AND LOWER(name) = LOWER(?)");
                $catStmt->execute([$tenant_id, $category_name]);
                $category = $catStmt->fetch();
                
                if (!$category) {
                    // Create category if not exists
                    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($category_name));
                    $insertCat = $pdo->prepare("INSERT INTO categories (tenant_id, name, slug, status, created_by, created_at) VALUES (?, ?, ?, 1, ?, NOW())");
                    $insertCat->execute([$tenant_id, $category_name, $slug, $user_id]);
                    $category_id = $pdo->lastInsertId();
                } else {
                    $category_id = $category['id'];
                }
                
                // Get brand ID if provided
                $brand_id = null;
                if (!empty($brand_name)) {
                    $brandStmt = $pdo->prepare("SELECT id FROM brands WHERE tenant_id = ? AND LOWER(name) = LOWER(?)");
                    $brandStmt->execute([$tenant_id, $brand_name]);
                    $brand = $brandStmt->fetch();
                    
                    if (!$brand) {
                        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($brand_name));
                        $insertBrand = $pdo->prepare("INSERT INTO brands (tenant_id, name, slug, status, created_by, created_at) VALUES (?, ?, ?, 1, ?, NOW())");
                        $insertBrand->execute([$tenant_id, $brand_name, $slug, $user_id]);
                        $brand_id = $pdo->lastInsertId();
                    } else {
                        $brand_id = $brand['id'];
                    }
                }
                
                // Check if product exists
                $checkStmt = $pdo->prepare("SELECT id FROM products WHERE tenant_id = ? AND sku = ?");
                $checkStmt->execute([$tenant_id, $sku]);
                $existing = $checkStmt->fetch();
                
                if ($existing && $update_existing) {
                    // Update existing product
                    $updateStmt = $pdo->prepare("
                        UPDATE products SET 
                            name = ?, 
                            category_id = ?, 
                            brand_id = ?, 
                            price = ?, 
                            cost = ?, 
                            quantity = quantity + ?, 
                            reorder_level = ?, 
                            unit = ?, 
                            description = ?, 
                            barcode = ?, 
                            tax_rate = ?, 
                            status = ?, 
                            updated_by = ?, 
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $updateStmt->execute([
                        $name, $category_id, $brand_id, $price, $cost, $quantity, 
                        $reorder_level, $unit, $description, $barcode, $tax_rate, 
                        $status, $user_id, $existing['id']
                    ]);
                    $results['updated']++;
                    
                } else if (!$existing) {
                    // Insert new product
                    $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) . '-' . uniqid();
                    
                    $insertStmt = $pdo->prepare("
                        INSERT INTO products (
                            tenant_id, category_id, brand_id, sku, name, slug, 
                            description, unit, price, cost, quantity, reorder_level, 
                            barcode, tax_rate, status, created_by, updated_by, created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    
                    $insertStmt->execute([
                        $tenant_id, $category_id, $brand_id, $sku, $name, $slug,
                        $description, $unit, $price, $cost, $quantity, $reorder_level,
                        $barcode, $tax_rate, $status, $user_id, $user_id
                    ]);
                    
                    $results['imported']++;
                    
                } else {
                    // Skip existing product (no update)
                    $results['skipped']++;
                    $results['errors'][] = "Row $row_num: SKU '$sku' already exists and update not enabled";
                }
                
            } catch (Exception $e) {
                if ($skip_invalid) {
                    $results['skipped']++;
                    $results['errors'][] = "Row $row_num: " . $e->getMessage();
                } else {
                    throw $e;
                }
            }
        }
        
        $pdo->commit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
    return $results;
}
?>