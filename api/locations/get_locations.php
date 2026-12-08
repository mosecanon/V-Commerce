<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

if ($tenant_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name, type, code, address 
        FROM locations 
        WHERE tenant_id = ? 
          AND status = 1 
          AND deleted_at IS NULL
        ORDER BY 
          CASE type 
            WHEN 'warehouse' THEN 1 
            WHEN 'branch' THEN 2 
            WHEN 'depot' THEN 3 
            ELSE 4 
          END,
          name ASC
    ");
    $stmt->execute([$tenant_id]);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Add display label with icon
    foreach ($locations as &$loc) {
        $icon = match($loc['type']) {
            'warehouse' => '🏭',
            'branch'    => '🏪',
            'depot'     => '📦',
            default     => '📍'
        };
        $loc['label'] = $icon . ' ' . $loc['name'];
    }
    unset($loc);

    // Warehouse → branch links (scoped to this tenant)
    $linkStmt = $pdo->prepare("
        SELECT wbl.warehouse_id, wbl.branch_id
        FROM warehouse_branch_links wbl
        INNER JOIN locations w ON w.id = wbl.warehouse_id AND w.tenant_id = ?
        INNER JOIN locations b ON b.id = wbl.branch_id  AND b.tenant_id = ?
    ");
    $linkStmt->execute([$tenant_id, $tenant_id]);
    $links = $linkStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'   => true,
        'locations' => $locations,
        'links'     => $links
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}