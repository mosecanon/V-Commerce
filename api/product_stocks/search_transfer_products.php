<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id   = (int)$_SESSION['tenant_id'];
$q           = trim($_GET['q'] ?? '');
$location_id = (int)($_GET['location_id'] ?? 0);
$limit       = min(30, max(5, (int)($_GET['limit'] ?? 20)));

try {
    // If a source branch is selected → only products that have stock there
    if ($location_id > 0) {
        $sql = "
            SELECT 
                p.id,
                p.name,
                p.sku,
                p.unit,
                ps.current_stock AS available,
                ps.price         AS branch_price,
                ps.last_cost     AS branch_cost
            FROM products p
            INNER JOIN product_stocks ps 
                ON ps.product_id = p.id 
               AND ps.location_id = :lid
               AND ps.tenant_id = :tid
               AND ps.deleted_at IS NULL
               AND ps.current_stock > 0
            WHERE p.tenant_id = :tid AND p.status = 1
        ";
        $params = ['tid' => $tenant_id, 'lid' => $location_id];

        if ($q !== '') {
            $sql .= " AND (p.name LIKE :q OR p.sku LIKE :q)";
            $params['q'] = "%{$q}%";
        }

        $sql .= " ORDER BY p.name ASC LIMIT {$limit}";
    } else {
        // No source yet → return any active products
        $sql = "
            SELECT 
                p.id, p.name, p.sku, p.unit,
                NULL AS available,
                p.price AS branch_price,
                p.cost  AS branch_cost
            FROM products p
            WHERE p.tenant_id = :tid AND p.status = 1
        ";
        $params = ['tid' => $tenant_id];

        if ($q !== '') {
            $sql .= " AND (p.name LIKE :q OR p.sku LIKE :q)";
            $params['q'] = "%{$q}%";
        }

        $sql .= " ORDER BY p.name ASC LIMIT {$limit}";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Normalize types
    foreach ($rows as &$r) {
        $r['id']            = (int)$r['id'];
        $r['available']     = $r['available'] !== null ? (float)$r['available'] : null;
        $r['branch_price']  = (float)$r['branch_price'];
        $r['branch_cost']   = (float)$r['branch_cost'];
    }
    unset($r);

    echo json_encode([
        'success' => true,
        'data'    => $rows,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}