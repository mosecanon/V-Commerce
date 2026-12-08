<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/resolve_location.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    failJson(401, 'Please sign in to view products.');
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    failJson(401, 'Session expired. Please sign in again.');
}

// ---- Resolve working branch (never trusts $_SESSION['location_id']) ----
$loc = resolveWorkingLocation($pdo, $tenant_id, $user_id);

if (!$loc) {
    echo json_encode([
        'status'        => 'no_location',
        'message'       => 'No branch has been created for this business yet. Please add a branch to view products.',
        'data'          => [],
        'location_id'   => 0,
        'location_name' => null,
    ]);
    exit;
}

$location_id = (int)$loc['location_id'];

// ---- Filters ----
$category_id = $_GET['category_id'] ?? 'all';
$search      = trim($_GET['search'] ?? '');
$limit       = min(200, max(20, (int)($_GET['limit'] ?? 60)));

try {
    $version = function_exists('cache_get_version') ? cache_get_version('stocks', $tenant_id) : 1;
    $cacheKey = sprintf(
        "tenant:%d:stocks:v%d:fetch:lid_%d:cat_%s:s_%s:lim_%d",
        $tenant_id, $version, $location_id,
        $category_id, md5($search), $limit
    );

    $fetchDb = function() use ($pdo, $tenant_id, $location_id, $category_id, $search, $limit) {
        $where  = ["p.tenant_id = :tid", "p.status = 1"];
        $params = [':tid' => $tenant_id, ':lid' => $location_id];

        if ($category_id !== '' && $category_id !== 'all') {
            $where[] = "p.category_id = :cat";
            $params[':cat'] = (int)$category_id;
        }
        if ($search !== '') {
            $where[] = "(p.name LIKE :q OR p.sku LIKE :q OR p.barcode LIKE :q)";
            $params[':q'] = "%{$search}%";
        }

        $whereSQL = implode(' AND ', $where);

        $sql = "
            SELECT
                p.id, p.name, p.sku, p.slug, p.unit, p.images, p.barcode,
                p.category_id, c.name AS category_name,
                p.brand_id, b.name AS brand_name,

                COALESCE(ps.current_stock, 0) AS current_stock,
                COALESCE(ps.reorder_level, 0) AS reorder_level,

                CASE
                    WHEN ps.price IS NOT NULL AND ps.price > 0 THEN ps.price
                    ELSE p.price
                END AS price,

                p.price AS base_price,
                COALESCE(ps.last_cost, p.cost, 0) AS cost,
                CASE WHEN ps.price IS NOT NULL AND ps.price > 0 THEN 1 ELSE 0 END AS has_branch_price,
                CASE WHEN ps.id IS NOT NULL THEN 1 ELSE 0 END AS has_stock_row

            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands     b ON b.id = p.brand_id
            LEFT JOIN product_stocks ps
                ON ps.product_id = p.id
               AND ps.location_id = :lid
               AND ps.tenant_id = :tid
               AND ps.deleted_at IS NULL
            WHERE {$whereSQL}
            ORDER BY
                CASE WHEN COALESCE(ps.current_stock, 0) > 0 THEN 0 ELSE 1 END,
                p.name ASC
            LIMIT {$limit}
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dbRows as &$r) {
            $r['id']               = (int)$r['id'];
            $r['price']            = (float)$r['price'];
            $r['base_price']       = (float)$r['base_price'];
            $r['cost']             = (float)$r['cost'];
            $r['current_stock']    = (float)$r['current_stock'];
            $r['reorder_level']    = (float)$r['reorder_level'];
            $r['has_branch_price'] = (int)$r['has_branch_price'];
            $r['has_stock_row']    = (int)$r['has_stock_row'];

            $r['image_url'] = '';
            if (!empty($r['images'])) {
                $raw = trim($r['images']);
                if ($raw !== '' && $raw[0] === '[') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded[0])) {
                        $r['image_url'] = 'product_images/' . ltrim($decoded[0], '/');
                    }
                } else {
                    $parts = array_filter(array_map('trim', explode(',', $raw)));
                    if (!empty($parts)) {
                        $first = array_values($parts)[0];
                        $r['image_url'] = 'product_images/' . ltrim($first, '/');
                    }
                }
            }
        }
        unset($r);

        return $dbRows;
    };

    if (function_exists('cache_remember')) {
        $rows = cache_remember($cacheKey, 300, $fetchDb);
    } else {
        $rows = $fetchDb();
    }

    echo json_encode([
        'status'        => 'success',
        'location_id'   => $location_id,
        'location_name' => $loc['name'],
        'location_type' => $loc['type'],
        'resolved_from' => $loc['source'],
        'count'         => count($rows),
        'data'          => $rows,
    ]);

} catch (PDOException $e) {
    error_log("fetch.php PDO error: " . $e->getMessage());
    failJson(500, 'Database error while loading products.');
} catch (Exception $e) {
    error_log("fetch.php error: " . $e->getMessage());
    failJson(500, 'Server error while loading products.');
}