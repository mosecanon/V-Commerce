<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../inc/dbconn.php';

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

header('Content-Type: application/json');

// ---- Cache ---------------------------------------------------------------
$redis = function_exists('cache_client') ? cache_client() : null;
if (!$redis && class_exists('Predis\Client')) {
    try {
        $redis = new Predis\Client(['scheme' => 'tcp', 'host' => '127.0.0.1', 'port' => 6379, 'timeout' => 0.5]);
        $redis->ping();
    } catch (Exception $e) {
        $redis = null;
    }
}

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(["success" => false, "error" => "Not authenticated"]);
    exit;
}

// ---- Inputs --------------------------------------------------------------
$page     = max(1, (int)($_GET['page']     ?? 1));
$per_page = (int)($_GET['per_page'] ?? 20);
if ($per_page < 1)   $per_page = 20;
if ($per_page > 200) $per_page = 200;

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$offset = ($page - 1) * $per_page;

// ---- Cache key -----------------------------------------------------------
$version = 1;
if ($redis) {
    try { $version = (int)($redis->get("tenant:{$tenant_id}:categories:version") ?: 1); }
    catch (Exception $e) { $version = 1; }
}
$cacheKey = sprintf(
    "tenant:%d:categories:v%d:p%d:pp%d:s%s:st%s",
    $tenant_id, $version, $page, $per_page, md5($search), $status
);

if ($redis) {
    try {
        $cached = $redis->get($cacheKey);
        if ($cached) { echo $cached; exit; }
    } catch (Exception $e) {}
}

// ---- Query ---------------------------------------------------------------
$where  = ["tenant_id = :tenant_id"];
$params = [':tenant_id' => $tenant_id];

if ($search !== '') {
    $where[] = "(name LIKE :search OR slug LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($status !== '' && $status !== null) {
    $where[] = "status = :status";
    $params[':status'] = (int)$status;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

try {
    // Total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM categories $whereSql");
    $countStmt->execute($params);
    $total_items = (int)$countStmt->fetchColumn();

    $total_pages = $per_page > 0 ? (int)ceil($total_items / $per_page) : 0;

    // Page data
    $dataStmt = $pdo->prepare(
        "SELECT id, name, slug, status, created_at
         FROM categories
         $whereSql
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) {
        $dataStmt->bindValue($k, $v);
    }
    $dataStmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
    $dataStmt->execute();
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']     = (int)$r['id'];
        $r['status'] = (int)$r['status'];
    }
    unset($r);

    $response = json_encode([
        "success"    => true,
        "data"       => $rows,
        "pagination" => [
            "current_page" => $page,
            "per_page"     => $per_page,
            "total_items"  => $total_items,
            "total_pages"  => $total_pages,
            "has_next"     => $page < $total_pages,
            "has_prev"     => $page > 1,
        ],
    ]);

    if ($redis) {
        try { $redis->setex($cacheKey, 300, $response); } catch (Exception $e) {}
    }
    echo $response;

} catch (PDOException $e) {
    error_log("get_categories failed: " . $e->getMessage());
    echo json_encode(["success" => false, "error" => "Failed to load categories"]);
}