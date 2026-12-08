<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="products_export_' . date('Y-m-d_H-i-s') . '.xls"');

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

try {
    // Get filters
    $search = $_GET['search'] ?? '';
    $category = $_GET['category'] ?? '';
    $brand = $_GET['brand'] ?? '';
    $created_by = $_GET['created_by'] ?? '';
    $status = $_GET['status'] ?? '1';
    $selected_ids = isset($_GET['selected_ids']) ? explode(',', $_GET['selected_ids']) : [];
    $export_scope = $_GET['export_scope'] ?? 'all';
    $total_count = (int)($_GET['total_count'] ?? 0);
    
    // Build WHERE conditions
    $whereConditions = ["p.tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];
    
    // Add selected IDs filter
    if (!empty($selected_ids) && is_array($selected_ids)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $whereConditions[] = "p.id IN ($placeholders)";
        $params = array_merge($params, $selected_ids);
    } else {
        // Add other filters
        if ($search) {
            $whereConditions[] = "(p.name LIKE :search OR p.sku LIKE :search2)";
            $searchTerm = "%$search%";
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }
        
        if ($category) {
            $whereConditions[] = "p.category_id = :category_id";
            $params[':category_id'] = (int)$category;
        }
        
        if ($brand) {
            $whereConditions[] = "p.brand_id = :brand_id";
            $params[':brand_id'] = (int)$brand;
        }
        
        if ($created_by) {
            $whereConditions[] = "p.created_by = :created_by";
            $params[':created_by'] = (int)$created_by;
        }
        
        if ($status !== '') {
            $whereConditions[] = "p.status = :status";
            $params[':status'] = (int)$status;
        }
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get data
    $query = "
        SELECT 
            p.sku,
            p.name,
            COALESCE(c.name, 'Uncategorized') as category,
            COALESCE(b.name, 'No Brand') as brand,
            p.price,
            p.cost,
            p.quantity,
            p.reorder_level,
            p.unit,
            p.description,
            p.barcode,
            p.tax_rate,
            CASE p.status WHEN 1 THEN 'Active' ELSE 'Inactive' END as status,
            p.created_at,
            p.updated_at,
            u.name as created_by
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN users u ON p.created_by = u.id
        WHERE $whereClause
        ORDER BY p.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate Excel
    $excel = "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">\n";
    $excel .= "<head>\n";
    $excel .= "<meta charset=\"UTF-8\">\n";
    $excel .= "<style>\n";
    $excel .= "table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }\n";
    $excel .= "th { background-color: #4CAF50; color: white; font-weight: bold; padding: 12px; border: 1px solid #ddd; }\n";
    $excel .= "td { padding: 10px; border: 1px solid #ddd; }\n";
    $excel .= ".header { background-color: #f2f2f2; padding: 15px; margin-bottom: 20px; }\n";
    $excel .= ".summary { background-color: #e9ecef; padding: 15px; margin: 20px 0; border-radius: 5px; }\n";
    $excel .= "</style>\n";
    $excel .= "</head>\n";
    $excel .= "<body>\n";
    
    // Header
    $excel .= "<div class=\"header\">\n";
    $excel .= "<h2>Products Export</h2>\n";
    $excel .= "<p><strong>Generated:</strong> " . date('Y-m-d H:i:s') . "</p>\n";
    $excel .= "<p><strong>Export Scope:</strong> " . htmlspecialchars($export_scope) . " (" . count($products) . " products)</p>\n";
    
    if ($search) $excel .= "<p><strong>Search:</strong> " . htmlspecialchars($search) . "</p>\n";
    if ($category) $excel .= "<p><strong>Category Filter:</strong> Applied</p>\n";
    if ($brand) $excel .= "<p><strong>Brand Filter:</strong> Applied</p>\n";
    
    $excel .= "</div>\n";
    
    // Table
    $excel .= "<table>\n";
    $excel .= "<thead>\n";
    $excel .= "<tr>\n";
    $excel .= "<th>#</th>\n";
    $excel .= "<th>SKU</th>\n";
    $excel .= "<th>Product Name</th>\n";
    $excel .= "<th>Category</th>\n";
    $excel .= "<th>Brand</th>\n";
    $excel .= "<th>Price</th>\n";
    $excel .= "<th>Cost</th>\n";
    $excel .= "<th>Quantity</th>\n";
    $excel .= "<th>Reorder Level</th>\n";
    $excel .= "<th>Unit</th>\n";
    $excel .= "<th>Description</th>\n";
    $excel .= "<th>Barcode</th>\n";
    $excel .= "<th>Tax Rate %</th>\n";
    $excel .= "<th>Status</th>\n";
    $excel .= "<th>Created By</th>\n";
    $excel .= "<th>Created Date</th>\n";
    $excel .= "</tr>\n";
    $excel .= "</thead>\n";
    $excel .= "<tbody>\n";
    
    $counter = 1;
    foreach ($products as $product) {
        $excel .= "<tr>\n";
        $excel .= "<td>" . $counter++ . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['sku']) . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['name']) . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['category']) . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['brand']) . "</td>\n";
        $excel .= "<td>" . number_format($product['price'], 2) . "</td>\n";
        $excel .= "<td>" . number_format($product['cost'], 2) . "</td>\n";
        $excel .= "<td>" . $product['quantity'] . "</td>\n";
        $excel .= "<td>" . $product['reorder_level'] . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['unit']) . "</td>\n";
        $excel .= "<td>" . htmlspecialchars(substr($product['description'] ?? '', 0, 100)) . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['barcode']) . "</td>\n";
        $excel .= "<td>" . $product['tax_rate'] . "</td>\n";
        $excel .= "<td>" . $product['status'] . "</td>\n";
        $excel .= "<td>" . htmlspecialchars($product['created_by']) . "</td>\n";
        $excel .= "<td>" . $product['created_at'] . "</td>\n";
        $excel .= "</tr>\n";
    }
    
    $excel .= "</tbody>\n";
    $excel .= "</table>\n";
    
    // Summary
    $totalValue = array_reduce($products, function($carry, $item) {
        return $carry + ($item['price'] * $item['quantity']);
    }, 0);
    
    $activeCount = array_filter($products, function($item) {
        return $item['status'] === 'Active';
    });
    
    $excel .= "<div class=\"summary\">\n";
    $excel .= "<h4>Summary</h4>\n";
    $excel .= "<p>Total Products: " . count($products) . "</p>\n";
    $excel .= "<p>Active Products: " . count($activeCount) . "</p>\n";
    $excel .= "<p>Total Stock Value: $" . number_format($totalValue, 2) . "</p>\n";
    $excel .= "</div>\n";
    
    $excel .= "</body>\n";
    $excel .= "</html>";
    
    echo $excel;
    
} catch (Exception $e) {
    echo "Error generating export: " . $e->getMessage();
}
?>