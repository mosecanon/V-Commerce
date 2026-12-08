<?php
require_once __DIR__ . '/../../inc/dbconn.php';

while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');
ini_set('display_errors', 0);

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$redis = function_exists('cache_client') ? cache_client() : null;

$search      = trim($_GET['search'] ?? '');
$category_id = $_GET['category_id'] ?? 'all';
$status      = $_GET['status'] ?? 'all';
$page        = max(1, (int)($_GET['page'] ?? 1));
$limit       = (int)($_GET['limit'] ?? 10);
if ($limit < 1)   $limit = 10;
if ($limit > 200) $limit = 200;
$offset      = ($page - 1) * $limit;

// ---- Cache key ----
$version = 1;
if ($redis) {
    try { $version = (int)($redis->get("tenant:{$tenant_id}:subcategories:version") ?: 1); }
    catch (Exception $e) { $version = 1; }
}

$cacheKey = sprintf(
    "tenant:%d:subcategories:v%d:p%d:l%d:s%s:c%s:st%s",
    $tenant_id, $version, $page, $limit, md5($search), $category_id, $status
);

if ($redis) {
    try {
        $cached = $redis->get($cacheKey);
        if ($cached) { echo $cached; exit; }
    } catch (Exception $e) {}
}

try {
    $where  = ["s.tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];

    if ($search !== '') {
        $where[] = "(s.name LIKE :search OR s.description LIKE :search2 OR c.name LIKE :search3)";
        $term = "%{$search}%";
        $params[':search']  = $term;
        $params[':search2'] = $term;
        $params[':search3'] = $term;
    }
    if ($category_id !== 'all' && $category_id !== '') {
        $where[] = "s.category_id = :category_id";
        $params[':category_id'] = (int)$category_id;
    }
    if ($status !== 'all' && $status !== '') {
        $where[] = "s.status = :status";
        $params[':status'] = (int)$status;
    }

    $whereClause = implode(' AND ', $where);

    // Count
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM subcategories s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $totalItems = (int)$countStmt->fetchColumn();
    $totalPages = $limit > 0 ? (int)ceil($totalItems / $limit) : 0;

    // Data
    $sql = "
        SELECT
            s.id, s.name, '' AS slug, s.description, s.status, s.created_at,
            s.category_id,
            c.name AS category_name
        FROM subcategories s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE $whereClause
        ORDER BY s.id DESC
        LIMIT :limit OFFSET :offset
    ";
    $dataStmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $dataStmt->bindValue($k, $v);
    }
    $dataStmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']          = (int)$r['id'];
        $r['status']      = (int)$r['status'];
        $r['category_id'] = (int)$r['category_id'];
    }
    unset($r);

    $response = json_encode([
        'success'     => true,
        'data'        => $rows,
        'total'       => $totalItems,
        'page'        => $page,
        'limit'       => $limit,
        'total_pages' => $totalPages,
    ]);

    if ($redis) {
        try { $redis->setex($cacheKey, 300, $response); } catch (Exception $e) {}
    }

    echo $response;

} catch (PDOException $e) {
    error_log("get_subcategories error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to load subcategories']);
}