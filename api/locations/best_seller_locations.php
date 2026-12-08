<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1;
    
    // Get query parameters with defaults
    $active_only = isset($_GET['active_only']) ? filter_var($_GET['active_only'], FILTER_VALIDATE_BOOLEAN) : true;
    $simple = isset($_GET['simple']) ? filter_var($_GET['simple'], FILTER_VALIDATE_BOOLEAN) : false;
    
    // Build base conditions
    $conditions = ["tenant_id = ?"];
    $params = [$tenantId];
    
    // Active locations filter
    if ($active_only) {
        $conditions[] = "status = 1";
    }
    
    // Exclude deleted items
    $conditions[] = "deleted_at IS NULL";
    
    $whereClause = implode(' AND ', $conditions);
    
    // Choose fields based on simple flag
    if ($simple) {
        $query = "
            SELECT 
                id,
                name,
                code,
                type
            FROM locations 
            WHERE $whereClause
            ORDER BY name ASC
        ";
    } else {
        $query = "
            SELECT 
                id,
                name,
                code,
                type,
                address,
                contact_person,
                phone,
                email,
                status,
                logo,
                created_at
            FROM locations 
            WHERE $whereClause
            ORDER BY name ASC
        ";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Add display name for simple mode
    if ($simple) {
        foreach ($locations as &$location) {
            $location['display_name'] = $location['name'];
            if ($location['code']) {
                $location['display_name'] .= " (" . $location['code'] . ")";
            }
        }
        unset($location);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $locations,
        'total' => count($locations)
    ]);
    
} catch (Exception $e) {
    error_log("Locations API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error loading locations: ' . $e->getMessage()
    ]);
}
?>