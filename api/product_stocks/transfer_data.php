<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];

try {
    // Products (only those that have ANY stock in this tenant)
    $p = $pdo->prepare("
        SELECT DISTINCT p.id, p.name, p.sku, p.unit
        FROM products p
        INNER JOIN product_stocks ps ON ps.product_id = p.id
        WHERE p.tenant_id = ? 
          AND p.status = 1 
          AND ps.deleted_at IS NULL
          AND ps.current_stock > 0
        ORDER BY p.name ASC
        LIMIT 500
    ");
    $p->execute([$tenant_id]);
    $products = $p->fetchAll(PDO::FETCH_ASSOC);

    // Locations (branches + warehouses + depots, active only)
    $l = $pdo->prepare("
        SELECT id, name, type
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
    $l->execute([$tenant_id]);
    $locations = $l->fetchAll(PDO::FETCH_ASSOC);

    // Add emoji/icon prefix
    foreach ($locations as &$loc) {
        $prefix = $loc['type'] === 'warehouse' ? '🏭 '
                : ($loc['type'] === 'branch' ? '🏪 ' : '📦 ');
        $loc['label'] = $prefix . $loc['name'];
    }
    unset($loc);

    echo json_encode([
        'success'   => true,
        'products'  => $products,
        'branches'  => $locations,   // kept name for compat
        'locations' => $locations,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}