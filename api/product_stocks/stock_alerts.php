<?php
// ============================================================
// Stock Alerts API — Low / Out of stock, per branch
// Redis-cached, paginated, filterable
// ============================================================
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

require_once '../../inc/dbconn.php';
require_once '../../inc/resolve_location.php';
require_once '../../inc/cache.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) session_start();

$redis = cache_client();

try {
    if (!isset($_SESSION['tenant_id'])) {
        throw new Exception('Authentication required');
    }

    $tenant_id = (int)$_SESSION['tenant_id'];
    $user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
    $action    = $_GET['action'] ?? '';

    switch ($action) {
        case 'get_alerts':
            echo json_encode(getLowStockAlerts($pdo, $redis, $tenant_id));
            break;
        case 'get_filters':
            echo json_encode(getFilterOptions($pdo, $tenant_id));
            break;
        case 'get_summary':
            echo json_encode(getStockSummary($pdo, $redis, $tenant_id));
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    error_log("stock_alerts error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// ============================================================
// Alerts list
// ============================================================
function getLowStockAlerts(PDO $pdo, $redis, int $tenant_id): array
{
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(200, max(10, (int)($_GET['per_page'] ?? 50)));
    $offset  = ($page - 1) * $perPage;

    $search        = trim($_GET['search'] ?? '');
    $location_id   = ($_GET['location_id'] ?? '') !== '' && $_GET['location_id'] !== 'all'
                     ? (int)$_GET['location_id'] : null;
    $location_type = trim($_GET['location_type'] ?? '');
    $category_id   = ($_GET['category_id'] ?? '') !== '' && $_GET['category_id'] !== 'all'
                     ? (int)$_GET['category_id'] : null;
    $status        = trim($_GET['status'] ?? '');
    $sort_by       = $_GET['sort_by'] ?? 'current_stock';
    $sort_dir      = strtoupper($_GET['sort_dir'] ?? 'ASC');

    // ---- Cache key ----
    $version = 1;
    if ($redis) {
        try { $version = (int)($redis->get("tenant:{$tenant_id}:stocks:version") ?: 1); }
        catch (Exception $e) { $version = 1; }
    }

    $cacheKey = sprintf(
        "tenant:%d:stock_alerts:v%d:list:p%d:pp%d:s%s:l%s:t%s:c%s:st%s:sb%s:sd%s",
        $tenant_id, $version, $page, $perPage,
        $search !== '' ? md5($search) : 'a',
        $location_id ?? 'a',
        $location_type ?: 'a',
        $category_id ?? 'a',
        $status ?: 'a',
        $sort_by, $sort_dir
    );

    if ($redis) {
        try {
            $cached = $redis->get($cacheKey);
            if ($cached) { return json_decode($cached, true); }
        } catch (Exception $e) {}
    }

    // ---- Build WHERE ----
    $where = [
        "ps.tenant_id = :tid",
        "p.tenant_id = :tid",
        "l.tenant_id = :tid",
        "ps.deleted_at IS NULL",
        "l.deleted_at IS NULL",
        "p.status = 1",
        "ps.current_stock <= ps.reorder_level",
    ];
    $params = [':tid' => $tenant_id];

    if ($status === 'out') {
        $where[] = "ps.current_stock <= 0";
    } elseif ($status === 'low') {
        $where[] = "ps.current_stock > 0";
    }

    if ($search !== '') {
        $where[] = "(p.name LIKE :q OR p.sku LIKE :q)";
        $params[':q'] = "%{$search}%";
    }
    if ($location_id !== null) {
        $where[] = "ps.location_id = :lid";
        $params[':lid'] = $location_id;
    }
    if ($location_type !== '') {
        $where[] = "l.type = :lt";
        $params[':lt'] = $location_type;
    }
    if ($category_id !== null) {
        $where[] = "p.category_id = :cid";
        $params[':cid'] = $category_id;
    }

    $whereSQL = implode(' AND ', $where);

    // ---- Sort ----
    $sortMap = [
        'current_stock' => 'ps.current_stock',
        'product_name'  => 'p.name',
        'location_name' => 'l.name',
        'reorder_level' => 'ps.reorder_level',
        'last_updated'  => 'ps.last_updated',
    ];
    $sortExpr = $sortMap[$sort_by] ?? 'ps.current_stock';
    if (!in_array($sort_dir, ['ASC', 'DESC'], true)) $sort_dir = 'ASC';

    // ---- Count ----
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        WHERE {$whereSQL}
    ");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $pages = $perPage > 0 ? (int)ceil($total / $perPage) : 0;

    // ---- Data ----
    $dataSql = "
        SELECT
            ps.id,
            ps.product_id,
            ps.location_id,
            ps.current_stock,
            ps.reorder_level,
            ps.stock_in,
            ps.stock_out,
            ps.price            AS branch_price,
            ps.last_cost,
            ps.last_updated,
            p.name              AS product_name,
            p.sku,
            p.unit,
            p.price             AS base_price,
            COALESCE(c.name, 'Uncategorized') AS category_name,
            l.name              AS location_name,
            l.type              AS location_type,
            CASE
                WHEN ps.price IS NOT NULL AND ps.price > 0 THEN ps.price
                ELSE p.price
            END AS effective_price,
            CASE
                WHEN ps.current_stock <= 0 THEN 'out'
                ELSE 'low'
            END AS stock_status
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        LEFT  JOIN categories c ON c.id = p.category_id
        WHERE {$whereSQL}
        ORDER BY {$sortExpr} {$sort_dir}, p.name ASC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']              = (int)$r['id'];
        $r['product_id']      = (int)$r['product_id'];
        $r['location_id']     = (int)$r['location_id'];
        $r['current_stock']   = (float)$r['current_stock'];
        $r['reorder_level']   = (float)$r['reorder_level'];
        $r['stock_in']        = (float)$r['stock_in'];
        $r['stock_out']       = (float)$r['stock_out'];
        $r['branch_price']    = (float)$r['branch_price'];
        $r['base_price']      = (float)$r['base_price'];
        $r['last_cost']       = (float)$r['last_cost'];
        $r['effective_price'] = (float)$r['effective_price'];
    }
    unset($r);

    $response = [
        'success' => true,
        'data'    => $rows,
        'pagination' => [
            'current_page' => $page,
            'per_page'     => $perPage,
            'total_items'  => $total,
            'total_pages'  => $pages,
            'has_next'     => $page < $pages,
            'has_prev'     => $page > 1,
        ],
    ];

    // ---- Cache write ----
    if ($redis) {
        try { $redis->setex($cacheKey, 180, json_encode($response)); } catch (Exception $e) {}
    }

    return $response;
}

// ============================================================
// Filter options (short TTL)
// ============================================================
function getFilterOptions(PDO $pdo, int $tenant_id): array
{
    // Categories rarely change — inline cache
    $locStmt = $pdo->prepare("
        SELECT id, name, type
        FROM locations
        WHERE tenant_id = ? AND status = 1 AND deleted_at IS NULL
        ORDER BY
            CASE type WHEN 'warehouse' THEN 1 WHEN 'branch' THEN 2 WHEN 'depot' THEN 3 ELSE 4 END,
            name
    ");
    $locStmt->execute([$tenant_id]);
    $locations = $locStmt->fetchAll(PDO::FETCH_ASSOC);

    $catStmt = $pdo->prepare("
        SELECT id, name
        FROM categories
        WHERE tenant_id = ? AND (status = 1 OR status IS NULL)
        ORDER BY name
    ");
    $catStmt->execute([$tenant_id]);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'success' => true,
        'data' => [
            'locations'  => $locations,
            'categories' => $categories,
        ],
    ];
}

// ============================================================
// Summary counts (cached longer)
// ============================================================
function getStockSummary(PDO $pdo, $redis, int $tenant_id): array
{
    $version = 1;
    if ($redis) {
        try { $version = (int)($redis->get("tenant:{$tenant_id}:stocks:version") ?: 1); }
        catch (Exception $e) { $version = 1; }
    }

    $cacheKey = "tenant:{$tenant_id}:stock_alerts:v{$version}:summary";

    if ($redis) {
        try {
            $cached = $redis->get($cacheKey);
            if ($cached) return json_decode($cached, true);
        } catch (Exception $e) {}
    }

    $stmt = $pdo->prepare("
        SELECT
            SUM(CASE WHEN ps.current_stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock,
            SUM(CASE WHEN ps.current_stock > 0 AND ps.current_stock <= ps.reorder_level THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN ps.current_stock <= ps.reorder_level THEN 1 ELSE 0 END) AS total_alerts
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        WHERE ps.tenant_id = ?
          AND p.tenant_id = ?
          AND l.tenant_id = ?
          AND ps.deleted_at IS NULL
          AND l.deleted_at IS NULL
          AND p.status = 1
          AND ps.current_stock <= ps.reorder_level
    ");
    $stmt->execute([$tenant_id, $tenant_id, $tenant_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $response = [
        'success' => true,
        'data' => [
            'out_of_stock' => (int)($row['out_of_stock'] ?? 0),
            'low_stock'    => (int)($row['low_stock'] ?? 0),
            'total_alerts' => (int)($row['total_alerts'] ?? 0),
        ],
    ];

    if ($redis) {
        try { $redis->setex($cacheKey, 120, json_encode($response)); } catch (Exception $e) {}
    }

    return $response;
}