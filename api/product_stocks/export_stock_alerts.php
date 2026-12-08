<?php
require_once '../../inc/dbconn.php';

class StockAlertsExport {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Export stock alerts to Excel
     */
    public function exportToExcel($tenant_id, $filters = []) {
        try {
            // Validate tenant access
            if (!$this->validateTenantAccess($tenant_id)) {
                return ['success' => false, 'error' => 'Access denied'];
            }
            
            // Get all filtered data (no pagination for export)
            $query = "
                SELECT 
                    ps.id,
                    p.name as product_name,
                    p.sku,
                    COALESCE(c.name, 'Uncategorized') as category_name,
                    l.name as location_name,
                    l.type as location_type,
                    ps.current_stock,
                    ps.reorder_level,
                    ps.price,
                    ps.last_updated,
                    CASE 
                        WHEN ps.current_stock <= 0 THEN 'Out of Stock'
                        WHEN ps.current_stock <= ps.reorder_level THEN 'Low Stock'
                        ELSE 'Normal'
                    END as stock_status,
                    CASE 
                        WHEN ps.current_stock <= 0 THEN 'Critical'
                        WHEN ps.current_stock <= ps.reorder_level THEN 'Warning'
                        ELSE 'Normal'
                    END as alert_level
                FROM product_stocks ps
                INNER JOIN products p ON ps.product_id = p.id 
                LEFT JOIN categories c ON p.category_id = c.id 
                INNER JOIN locations l ON ps.location_id = l.id
                WHERE ps.tenant_id = :tenant_id 
                AND p.tenant_id = :tenant_id2
                AND l.tenant_id = :tenant_id3
                AND ps.current_stock <= ps.reorder_level
                AND l.deleted_at IS NULL
            ";
            
            $params = [
                'tenant_id' => $tenant_id,
                'tenant_id2' => $tenant_id,
                'tenant_id3' => $tenant_id
            ];
            
            // Apply filters
            $filterConditions = $this->buildFilterConditions($filters, $params);
            if ($filterConditions) {
                $query .= " AND " . $filterConditions;
            }
            
            // Order by stock level (most critical first)
            $query .= " ORDER BY ps.current_stock ASC, ps.last_updated DESC";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Generate Excel file
            return $this->generateExcel($items, $filters);
            
        } catch (PDOException $e) {
            error_log("Export PDO error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        } catch (Exception $e) {
            error_log("Export error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to export data'];
        }
    }
    
    /**
     * Build filter conditions for export
     */
    private function buildFilterConditions($filters, &$params) {
        $conditions = [];
        
        // Warehouse filter
        if (isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '' && $filters['warehouse_id'] !== null) {
            $conditions[] = "ps.location_id = :warehouse_id AND l.type = 'warehouse'";
            $params['warehouse_id'] = (int)$filters['warehouse_id'];
        }
        
        // Store filter
        if (isset($filters['store_id']) && $filters['store_id'] !== '' && $filters['store_id'] !== null) {
            $conditions[] = "ps.location_id = :store_id AND l.type IN ('branch', 'store')";
            $params['store_id'] = (int)$filters['store_id'];
        }
        
        // Category filter
        if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
            $conditions[] = "p.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }
        
        // Search filter
        if (!empty($filters['search']) && trim($filters['search']) !== '') {
            $conditions[] = "(p.name LIKE :search OR p.sku LIKE :search2)";
            $searchTerm = "%" . trim($filters['search']) . "%";
            $params['search'] = $searchTerm;
            $params['search2'] = $searchTerm;
        }
        
        return implode(' AND ', $conditions);
    }
    
    /**
     * Generate Excel file using PHP
     */
    private function generateExcel($data, $filters) {
        // Set headers for Excel file download
        $filename = $this->generateFilename($filters);
        
        // Generate Excel content
        $excelContent = $this->generateExcelContent($data, $filters);
        
        // Return file content
        return [
            'success' => true,
            'filename' => $filename,
            'content' => $excelContent,
            'content_type' => 'application/vnd.ms-excel'
        ];
    }
    
    /**
     * Generate filename based on filters
     */
    private function generateFilename($filters) {
        $parts = ['Stock-Alerts'];
        
        if (!empty($filters['search'])) {
            $parts[] = 'Search-' . substr($filters['search'], 0, 20);
        }
        
        if (!empty($filters['category_id'])) {
            $parts[] = 'Category-' . $filters['category_id'];
        }
        
        if (!empty($filters['warehouse_id'])) {
            $parts[] = 'Warehouse-' . $filters['warehouse_id'];
        }
        
        if (!empty($filters['store_id'])) {
            $parts[] = 'Store-' . $filters['store_id'];
        }
        
        $date = date('Y-m-d_H-i-s');
        $parts[] = $date;
        
        return implode('-', $parts) . '.xls';
    }
    
    /**
     * Generate Excel file content
     */
    private function generateExcelContent($data, $filters) {
        // Start Excel content
        $excel = "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">\n";
        $excel .= "<head>\n";
        $excel .= "<meta charset=\"UTF-8\">\n";
        $excel .= "<style>\n";
        $excel .= "table { border-collapse: collapse; width: 100%; }\n";
        $excel .= "th { background-color: #4CAF50; color: white; font-weight: bold; padding: 8px; border: 1px solid #ddd; text-align: left; }\n";
        $excel .= "td { padding: 8px; border: 1px solid #ddd; }\n";
        $excel .= ".critical { background-color: #ffcccc; }\n";
        $excel .= ".warning { background-color: #fff3cd; }\n";
        $excel .= ".normal { background-color: #d4edda; }\n";
        $excel .= ".header { background-color: #f2f2f2; font-size: 16px; font-weight: bold; padding: 10px; }\n";
        $excel .= "</style>\n";
        $excel .= "</head>\n";
        $excel .= "<body>\n";
        
        // Add header with filter information
        $excel .= "<div class=\"header\">Stock Alerts Report</div>\n";
        $excel .= "<div style=\"margin-bottom: 20px; padding: 10px; background-color: #f8f9fa;\">\n";
        $excel .= "<strong>Generated:</strong> " . date('Y-m-d H:i:s') . "<br>\n";
        $excel .= "<strong>Total Items:</strong> " . count($data) . "<br>\n";
        
        if (!empty($filters['search'])) {
            $excel .= "<strong>Search Term:</strong> " . htmlspecialchars($filters['search']) . "<br>\n";
        }
        
        if (!empty($filters['warehouse_id']) || !empty($filters['store_id']) || !empty($filters['category_id'])) {
            $excel .= "<strong>Filters Applied:</strong> ";
            $filterParts = [];
            if (!empty($filters['warehouse_id'])) $filterParts[] = "Warehouse Filter";
            if (!empty($filters['store_id'])) $filterParts[] = "Store Filter";
            if (!empty($filters['category_id'])) $filterParts[] = "Category Filter";
            $excel .= implode(", ", $filterParts) . "<br>\n";
        }
        
        $excel .= "</div>\n";
        
        // Create table
        $excel .= "<table>\n";
        $excel .= "<thead>\n";
        $excel .= "<tr>\n";
        $excel .= "<th>#</th>\n";
        $excel .= "<th>Product Name</th>\n";
        $excel .= "<th>SKU</th>\n";
        $excel .= "<th>Category</th>\n";
        $excel .= "<th>Location</th>\n";
        $excel .= "<th>Location Type</th>\n";
        $excel .= "<th>Current Stock</th>\n";
        $excel .= "<th>Reorder Level</th>\n";
        $excel .= "<th>Stock Status</th>\n";
        $excel .= "<th>Alert Level</th>\n";
        $excel .= "<th>Price</th>\n";
        $excel .= "<th>Last Updated</th>\n";
        $excel .= "</tr>\n";
        $excel .= "</thead>\n";
        $excel .= "<tbody>\n";
        
        // Add data rows
        $counter = 1;
        foreach ($data as $row) {
            $rowClass = strtolower($row['alert_level']);
            $excel .= "<tr class=\"$rowClass\">\n";
            $excel .= "<td>" . $counter++ . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['product_name']) . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['sku']) . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['category_name']) . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['location_name']) . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['location_type']) . "</td>\n";
            $excel .= "<td>" . $row['current_stock'] . "</td>\n";
            $excel .= "<td>" . $row['reorder_level'] . "</td>\n";
            $excel .= "<td>" . $row['stock_status'] . "</td>\n";
            $excel .= "<td>" . $row['alert_level'] . "</td>\n";
            $excel .= "<td>" . number_format($row['price'], 2) . "</td>\n";
            $excel .= "<td>" . $row['last_updated'] . "</td>\n";
            $excel .= "</tr>\n";
        }
        
        $excel .= "</tbody>\n";
        $excel .= "</table>\n";
        
        // Add summary
        if (!empty($data)) {
            $criticalCount = array_filter($data, function($item) {
                return $item['alert_level'] === 'Critical';
            });
            $warningCount = array_filter($data, function($item) {
                return $item['alert_level'] === 'Warning';
            });
            
            $excel .= "<div style=\"margin-top: 20px; padding: 10px; background-color: #f8f9fa;\">\n";
            $excel .= "<strong>Summary:</strong><br>\n";
            $excel .= "Critical Items (Out of Stock): " . count($criticalCount) . "<br>\n";
            $excel .= "Warning Items (Low Stock): " . count($warningCount) . "<br>\n";
            $excel .= "Total Low Stock Items: " . count($data) . "\n";
            $excel .= "</div>\n";
        }
        
        $excel .= "</body>\n";
        $excel .= "</html>";
        
        return $excel;
    }
    
    /**
     * Validate tenant access
     */
    private function validateTenantAccess($tenant_id) {
        session_start();
        $session_tenant_id = $_SESSION['tenant_id'] ?? null;
        
        if (!$session_tenant_id || $session_tenant_id != $tenant_id) {
            error_log("Tenant access denied for export: session_tenant_id=$session_tenant_id, requested_tenant_id=$tenant_id");
            return false;
        }
        
        return true;
    }
}

// Handle export request
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    session_start();
    $tenant_id = $_SESSION['tenant_id'] ?? null;
    
    if (!$tenant_id) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Authentication required']);
        exit;
    }
    
    // Collect filters from request
    $filters = [];
    $filterKeys = ['warehouse_id', 'store_id', 'category_id', 'search'];
    
    foreach ($filterKeys as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '' && $_GET[$key] !== 'undefined') {
            $filters[$key] = $_GET[$key];
        }
    }
    
    try {
        $export = new StockAlertsExport($pdo);
        $result = $export->exportToExcel($tenant_id, $filters);
        
        if ($result['success']) {
            // Set headers for file download
            header('Content-Type: ' . $result['content_type']);
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            header('Content-Length: ' . strlen($result['content']));
            header('Cache-Control: max-age=0');
            
            echo $result['content'];
        } else {
            // Return error as JSON
            header('Content-Type: application/json');
            echo json_encode($result);
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Export failed: ' . $e->getMessage()]);
    }
    exit;
}
?>