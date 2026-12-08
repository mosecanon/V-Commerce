<?php
// ============================================================
// Branch stocks list — with Redis cache + filters
// ============================================================
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$redis = cache_client();

// ---- Inputs ----
$page          = max(1, (int)($_GET['page'] ?? 1));
$perPage       = (int)($_GET['per_page'] ?? 50);
if ($perPage < 1)   $perPage = 50;
if ($perPage > 200) $perPage = 200;
$offset = ($page - 1) * $perPage;

$search        = trim($_GET['search'] ?? '');
$location_id   = ($_GET['location_id'] ?? '') !== '' ? (int)$_GET['location_id'] : null;
$location_type = trim($_GET['location_type'] ?? '');
$stock_status  = trim($_GET['stock_status'] ?? ''); // in_stock|low_stock|out_of_stock

$sort_by  = $_GET['sort_by'] ?? 'last_updated';
$sort_dir = strtoupper($_GET['sort_dir'] ?? 'DESC');

$validSort = [
    'product_name','location_name','current_stock','last_updated','price','stock_value'
];
if (!in_array($sort_by, $validSort, true)) $sort_by = 'last_updated';
if (!in_array($sort_dir, ['ASC','DESC'], true)) $sort_dir = 'DESC';

// ---- Cache version (bumped by cache_bump('stocks', $tenant_id)) ----
$version = 1;
if ($redis) {
    try { $version = (int)($redis->get("tenant:{$tenant_id}:stocks:version") ?: 1); }
    catch (Exception $e) { $version = 1; }
}

$cacheKey = sprintf(
    "tenant:%d:stocks:v%d:list:p%d:pp%d:s%s:l%s:lt%s:ss%s:sb%s:sd%s",
    $tenant_id, $version, $page, $perPage,
    md5($search),
    $location_id ?? 'a',
    $location_type ?: 'a',
    $stock_status ?: 'a',
    $sort_by, $sort_dir
);

if ($redis) {
    try {
        $cached = $redis->get($cacheKey);
        if ($cached) { echo $cached; exit; }
    } catch (Exception $e) { /* fall through */ }
}

try {
    // ---- Build WHERE ----
    $where  = ["ps.tenant_id = :tid", "ps.deleted_at IS NULL"];
    $params = [':tid' => $tenant_id];

    if ($search !== '') {
        $where[] = "(p.name LIKE :q OR p.sku LIKE :q OR l.name LIKE :q)";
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
    if ($stock_status !== '') {
        switch ($stock_status) {
            case 'in_stock':
                $where[] = "ps.current_stock > ps.reorder_level";
                break;
            case 'low_stock':
                $where[] = "ps.current_stock <= ps.reorder_level AND ps.current_stock > 0";
                break;
            case 'out_of_stock':
                $where[] = "ps.current_stock <= 0";
                break;
        }
    }

    $whereSQL = implode(' AND ', $where);

    // ---- Count ----
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        WHERE {$whereSQL}
    ");
    $countStmt->execute($params);
    $totalItems = (int)$countStmt->fetchColumn();
    $totalPages = $perPage > 0 ? (int)ceil($totalItems / $perPage) : 0;

    // ---- Sort expression ----
    $sortExpr = match($sort_by) {
        'product_name'   => 'p.name',
        'location_name'  => 'l.name',
        'current_stock'  => 'ps.current_stock',
        'price'          => 'ps.price',
        'stock_value'    => '(ps.current_stock * COALESCE(NULLIF(ps.price,0), p.price))',
        default          => 'ps.last_updated',
    };

    // ---- Data ----
    $sql = "
        SELECT
            ps.id,
            ps.product_id,
            ps.location_id,
            ps.opening_stock,
            ps.stock_in,
            ps.stock_out,
            ps.current_stock,
            ps.reorder_level,
            ps.price           AS branch_price,
            ps.last_cost,
            ps.last_updated,
            ps.updated_by,
            p.name             AS product_name,
            p.sku              AS sku,
            p.unit             AS unit,
            p.price            AS base_price,
            p.cost             AS base_cost,
            p.images           AS images,
            l.name             AS location_name,
            l.type             AS location_type,
            u.name             AS updated_by_name
        FROM product_stocks ps
        INNER JOIN products  p ON p.id = ps.product_id
        INNER JOIN locations l ON l.id = ps.location_id
        LEFT  JOIN users     u ON u.id = ps.updated_by
        WHERE {$whereSQL}
        ORDER BY {$sortExpr} {$sort_dir}
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ---- Normalise ----
    $pageQty = 0.0;
    $pageValue = 0.0;

    foreach ($rows as &$r) {
        $r['id']             = (int)$r['id'];
        $r['product_id']     = (int)$r['product_id'];
        $r['location_id']    = (int)$r['location_id'];
        $r['opening_stock']  = (float)$r['opening_stock'];
        $r['stock_in']       = (float)$r['stock_in'];
        $r['stock_out']      = (float)$r['stock_out'];
        $r['current_stock']  = (float)$r['current_stock'];
        $r['reorder_level']  = (float)$r['reorder_level'];
        $r['branch_price']   = (float)$r['branch_price'];
        $r['base_price']     = (float)$r['base_price'];
        $r['last_cost']      = (float)$r['last_cost'];

        // Effective price = branch price if > 0, else base
        $effective = $r['branch_price'] > 0 ? $r['branch_price'] : $r['base_price'];
        $r['effective_price'] = $effective;
        $r['stock_value']     = $effective * $r['current_stock'];

        $pageQty   += $r['current_stock'];
        $pageValue += $r['stock_value'];
    }
    unset($r);

    $response = json_encode([
        'status' => 'success',
        'data'   => $rows,
        'total'  => $totalItems,
        'page'   => $page,
        'limit'  => $perPage,
        'pages'  => $totalPages,
        'totals' => [
            'total_qty'   => $pageQty,
            'total_value' => $pageValue,
        ]
    ]);

    // ---- Cache write (short TTL) ----
    if ($redis) {
        try { $redis->setex($cacheKey, 180, $response); } catch (Exception $e) {}
    }

    echo $response;

} catch (PDOException $e) {
    error_log("get_stocks PDO error: " . $e->getMessage());
    echo json_encode(['status'=>'error','message'=>'Database error']);
} catch (Exception $e) {
    error_log("get_stocks error: " . $e->getMessage());
    echo json_encode(['status'=>'error','message'=>'Server error']);
}