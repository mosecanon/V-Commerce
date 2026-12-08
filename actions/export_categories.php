<?php
require_once '../inc/dbconn.php';

class CategoriesExport {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Export categories to Excel
     */
    public function exportToExcel($tenant_id, $filters = [], $page = 1, $perPage = 10000) {
        try {
            if (!$this->validateTenantAccess($tenant_id)) {
                return ['success' => false, 'error' => 'Access denied'];
            }
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM categories WHERE tenant_id = :tenant_id";
            $countParams = ['tenant_id' => $tenant_id];
            
            // Build data query
            $dataQuery = "
                SELECT 
                    id,
                    name,
                    slug,
                    status,
                    created_at,
                    updated_at
                FROM categories 
                WHERE tenant_id = :tenant_id
            ";
            $dataParams = ['tenant_id' => $tenant_id];
            
            // Apply filters
            $filterConditions = $this->buildFilterConditions($filters, $dataParams);
            if ($filterConditions) {
                $countQuery .= " AND " . $filterConditions;
                $dataQuery .= " AND " . $filterConditions;
            }
            
            // Get total count
            $stmt = $this->pdo->prepare($countQuery);
            $stmt->execute($countParams);
            $totalResult = $stmt->fetch();
            $totalItems = $totalResult['total'] ?? 0;
            
            // For exports, we might want to limit to reasonable size
            if ($totalItems > 10000 && empty($filters['selected_ids'])) {
                return [
                    'success' => false,
                    'error' => 'Too many categories to export ('.$totalItems.'). Please apply filters to reduce the dataset.'
                ];
            }
            
            // Add pagination for large datasets (process in chunks if needed)
            $offset = ($page - 1) * $perPage;
            $dataQuery .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $dataParams['limit'] = $perPage;
            $dataParams['offset'] = $offset;
            
            $stmt = $this->pdo->prepare($dataQuery);
            
            // Bind parameters
            foreach ($dataParams as $key => $value) {
                if ($key === 'limit' || $key === 'offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $this->generateExcel($categories, $filters, $totalItems, $page);
            
        } catch (PDOException $e) {
            error_log("Export PDO error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        } catch (Exception $e) {
            error_log("Export error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to export data'];
        }
    }
    
    /**
     * Build filter conditions
     */
    private function buildFilterConditions($filters, &$params) {
        $conditions = [];
        
        // Status filter
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $conditions[] = "status = :status";
            $params['status'] = (int)$filters['status'];
        }
        
        // Search filter
        if (!empty($filters['search']) && trim($filters['search']) !== '') {
            $conditions[] = "(name LIKE :search OR slug LIKE :search2)";
            $searchTerm = "%" . trim($filters['search']) . "%";
            $params['search'] = $searchTerm;
            $params['search2'] = $searchTerm;
        }
        
        // Selected IDs filter
        if (!empty($filters['selected_ids']) && is_array($filters['selected_ids'])) {
            $placeholders = [];
            foreach ($filters['selected_ids'] as $index => $id) {
                $key = "selected_id_" . $index;
                $placeholders[] = ":" . $key;
                $params[$key] = (int)$id;
            }
            if (!empty($placeholders)) {
                $conditions[] = "id IN (" . implode(', ', $placeholders) . ")";
            }
        }
        
        return implode(' AND ', $conditions);
    }
    
    /**
     * Generate Excel file
     */
    private function generateExcel($data, $filters) {
        $filename = $this->generateFilename($filters);
        $excelContent = $this->generateExcelContent($data, $filters);
        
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
        $parts = ['Categories-Export'];
        
        if (!empty($filters['search'])) {
            $parts[] = 'Search-' . substr($filters['search'], 0, 20);
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $statusText = $filters['status'] == 1 ? 'Active' : 'Inactive';
            $parts[] = $statusText;
        }
        
        $date = date('Y-m-d_H-i-s');
        $parts[] = $date;
        
        return implode('-', $parts) . '.xls';
    }
    
    /**
     * Generate Excel content
     */
    private function generateExcelContent($data, $filters) {
        $excel = "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">\n";
        $excel .= "<head>\n";
        $excel .= "<meta charset=\"UTF-8\">\n";
        $excel .= "<style>\n";
        $excel .= "table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }\n";
        $excel .= "th { background-color: #4CAF50; color: white; font-weight: bold; padding: 12px; border: 1px solid #ddd; text-align: left; }\n";
        $excel .= "td { padding: 10px; border: 1px solid #ddd; }\n";
        $excel .= ".active { background-color: #d4edda; color: #155724; }\n";
        $excel .= ".inactive { background-color: #f8d7da; color: #721c24; }\n";
        $excel .= ".header { background-color: #f2f2f2; font-size: 18px; font-weight: bold; padding: 15px; margin-bottom: 20px; }\n";
        $excel .= ".filter-info { background-color: #f8f9fa; padding: 10px; margin-bottom: 20px; border-left: 4px solid #4CAF50; }\n";
        $excel .= ".summary { background-color: #e9ecef; padding: 15px; margin-top: 20px; border-radius: 5px; }\n";
        $excel .= "</style>\n";
        $excel .= "</head>\n";
        $excel .= "<body>\n";
        
        // Header
        $excel .= "<div class=\"header\">Categories Export</div>\n";
        
        // Filter information
        $excel .= "<div class=\"filter-info\">\n";
        $excel .= "<strong>Generated:</strong> " . date('Y-m-d H:i:s') . "<br>\n";
        $excel .= "<strong>Total Categories:</strong> " . count($data) . "<br>\n";
        
        if (!empty($filters['search'])) {
            $excel .= "<strong>Search Term:</strong> " . htmlspecialchars($filters['search']) . "<br>\n";
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $statusText = $filters['status'] == 1 ? 'Active' : 'Inactive';
            $excel .= "<strong>Status Filter:</strong> " . $statusText . "<br>\n";
        }
        
        if (!empty($filters['selected_ids']) && is_array($filters['selected_ids'])) {
            $excel .= "<strong>Selected Items:</strong> " . count($filters['selected_ids']) . " categories<br>\n";
        }
        
        $excel .= "</div>\n";
        
        // Create table
        $excel .= "<table>\n";
        $excel .= "<thead>\n";
        $excel .= "<tr>\n";
        $excel .= "<th>#</th>\n";
        $excel .= "<th>Category ID</th>\n";
        $excel .= "<th>Category Name</th>\n";
        $excel .= "<th>Category Slug</th>\n";
        $excel .= "<th>Status</th>\n";
        $excel .= "<th>Created Date</th>\n";
        $excel .= "<th>Last Updated</th>\n";
        $excel .= "</tr>\n";
        $excel .= "</thead>\n";
        $excel .= "<tbody>\n";
        
        // Add data rows
        $counter = 1;
        foreach ($data as $row) {
            $statusClass = $row['status'] ? 'active' : 'inactive';
            $statusText = $row['status'] ? 'Active' : 'Inactive';
            
            $excel .= "<tr class=\"$statusClass\">\n";
            $excel .= "<td>" . $counter++ . "</td>\n";
            $excel .= "<td>" . $row['id'] . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['name']) . "</td>\n";
            $excel .= "<td>" . htmlspecialchars($row['slug']) . "</td>\n";
            $excel .= "<td>" . $statusText . "</td>\n";
            $excel .= "<td>" . date('d M Y', strtotime($row['created_at'])) . "</td>\n";
            $excel .= "<td>" . (!empty($row['updated_at']) ? date('d M Y', strtotime($row['updated_at'])) : 'Never') . "</td>\n";
            $excel .= "</tr>\n";
        }
        
        $excel .= "</tbody>\n";
        $excel .= "</table>\n";
        
        // Add summary
        if (!empty($data)) {
            $activeCount = array_filter($data, function($item) {
                return $item['status'] == 1;
            });
            $inactiveCount = array_filter($data, function($item) {
                return $item['status'] == 0;
            });
            
            $excel .= "<div class=\"summary\">\n";
            $excel .= "<strong>Summary:</strong><br>\n";
            $excel .= "Active Categories: " . count($activeCount) . "<br>\n";
            $excel .= "Inactive Categories: " . count($inactiveCount) . "<br>\n";
            $excel .= "Total Categories: " . count($data) . "\n";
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
        $session_tenant_id = $_SESSION['tenant_id'] ?? null;
        
        if (!$session_tenant_id || $session_tenant_id != $tenant_id) {
            error_log("Tenant access denied for categories export: session_tenant_id=$session_tenant_id, requested_tenant_id=$tenant_id");
            return false;
        }
        
        return true;
    }
}

// Handle export request
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    $tenant_id = $_SESSION['tenant_id'] ?? null;
    
    if (!$tenant_id) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Authentication required']);
        exit;
    }
    
    // Collect filters from request
    $filters = [];
    $filterKeys = ['status', 'search'];
    
    foreach ($filterKeys as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '' && $_GET[$key] !== 'undefined') {
            $filters[$key] = $_GET[$key];
        }
    }
    
    // Get selected IDs if exporting selected items
    if (isset($_GET['selected_ids']) && !empty($_GET['selected_ids'])) {
        $selectedIds = is_array($_GET['selected_ids']) ? $_GET['selected_ids'] : explode(',', $_GET['selected_ids']);
        $filters['selected_ids'] = array_filter($selectedIds, 'is_numeric');
    }
    
    try {
        $export = new CategoriesExport($pdo);
        $result = $export->exportToExcel($tenant_id, $filters);
        
        if ($result['success']) {
            // Set headers for file download
            header('Content-Type: ' . $result['content_type']);
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            header('Content-Length: ' . strlen($result['content']));
            header('Cache-Control: max-age=0');
            header('Pragma: public');
            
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