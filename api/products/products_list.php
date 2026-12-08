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

// ---- Redis (graceful fallback) --------------------------------------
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
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

// ---- Inputs ---------------------------------------------------------
$search     = trim($_GET['search'] ?? '');
$category   = isset($_GET['category'])    && $_GET['category']    !== '' ? (int)$_GET['category']    : null;
$subcategory= isset($_GET['subcategory']) && $_GET['subcategory'] !== '' ? (int)$_GET['subcategory'] : null;
$brand      = isset($_GET['brand'])       && $_GET['brand']       !== '' ? (int)$_GET['brand']       : null;
$created_by = isset($_GET['created_by'])  && $_GET['created_by']  !== '' ? (int)$_GET['created_by']  : null;
$status     = $_GET['status'] ?? '1';
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = (int)($_GET['per_page'] ?? 50);
if ($perPage < 1)   $perPage = 50;
if ($perPage > 200) $perPage = 200;
$offset     = ($page - 1) * $perPage;

// ---- Cache key (includes version + subcategory) ---------------------
$version = 1;
if ($redis) {
    try { $version = (int)($redis->get("tenant:{$tenant_id}:products:version") ?: 1); }
    catch (Exception $e) { $version = 1; }
}

$cacheKey = sprintf(
    "tenant:%d:products:v%d:list:p%d:pp%d:s%s:c%s:sc%s:b%s:u%s:st%s",
    $tenant_id, $version, $page, $perPage,
    md5($search),
    $category    ?? 'a',
    $subcategory ?? 'a',
    $brand       ?? 'a',
    $created_by  ?? 'a',
    $status
);

// ---- Try cache ------------------------------------------------------
if ($redis) {
    try {
        $cached = $redis->get($cacheKey);
        if ($cached) { echo $cached; exit; }
    } catch (Exception $e) { /* fall through */ }
}

// ---- Build WHERE ----------------------------------------------------
try {
    $where  = ["p.tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];

    if ($search !== '') {
        $where[] = "(p.name LIKE :search OR p.sku LIKE :search2 OR p.barcode LIKE :search3)";
        $term = "%{$search}%";
        $params[':search']  = $term;
        $params[':search2'] = $term;
        $params[':search3'] = $term;
    }
    if ($category !== null) {
        $where[] = "p.category_id = :category_id";
        $params[':category_id'] = $category;
    }
    if ($subcategory !== null) {
        $where[] = "p.subcategory_id = :subcategory_id";
        $params[':subcategory_id'] = $subcategory;
    }
    if ($brand !== null) {
        $where[] = "p.brand_id = :brand_id";
        $params[':brand_id'] = $brand;
    }
    if ($created_by !== null) {
        $where[] = "p.created_by = :created_by";
        $params[':created_by'] = $created_by;
    }
    if ($status !== '') {
        $where[] = "p.status = :status";
        $params[':status'] = (int)$status;
    }

    $whereClause = implode(' AND ', $where);

    // ---- Count ------------------------------------------------------
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereClause");
    $countStmt->execute($params);
    $totalItems = (int)$countStmt->fetchColumn();
    $totalPages = $perPage > 0 ? (int)ceil($totalItems / $perPage) : 0;

    // ---- Data -------------------------------------------------------
    $sql = "
        SELECT
            p.id, p.sku, p.slug, p.name, p.description, p.unit,
            p.price, p.cost, p.quantity, p.reorder_level, p.barcode,
            p.images, p.status, p.created_at, p.updated_at,
            p.category_id, p.subcategory_id, p.brand_id,
            c.name AS category_name,
            s.name AS subcategory_name,
            b.name AS brand_name,
            u.name AS created_by_name,
            u.profile_image AS created_by_avatar
        FROM products p
        LEFT JOIN categories    c ON p.category_id    = c.id
        LEFT JOIN subcategories s ON p.subcategory_id = s.id
        LEFT JOIN brands        b ON p.brand_id       = b.id
        LEFT JOIN users         u ON p.created_by     = u.id
        WHERE $whereClause
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    $dataStmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $dataStmt->bindValue($k, $v);
    }
    $dataStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $dataStmt->execute();
    $products = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    // ---- Normalise --------------------------------------------------
    foreach ($products as &$product) {
        $product['id']             = (int)$product['id'];
        $product['price']          = (float)$product['price'];
        $product['cost']           = (float)$product['cost'];
        $product['quantity']       = (int)$product['quantity'];
        $product['status']         = (int)$product['status'];
        $product['category_id']    = $product['category_id']    !== null ? (int)$product['category_id']    : null;
        $product['subcategory_id'] = $product['subcategory_id'] !== null ? (int)$product['subcategory_id'] : null;
        $product['brand_id']       = $product['brand_id']       !== null ? (int)$product['brand_id']       : null;

        // images column can be a JSON array OR a comma-separated string
        $product['image'] = 'assets/img/products/placeholder.png';
        if (!empty($product['images'])) {
            $raw = trim($product['images']);

            if ($raw[0] === '[') {
                // JSON array form
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded[0])) {
                    $product['image'] = 'product_images/' . ltrim($decoded[0], '/');
                }
            } else {
                // Comma-separated form
                $parts = array_filter(array_map('trim', explode(',', $raw)));
                if (!empty($parts)) {
                    $first = array_values($parts)[0];
                    $product['image'] = 'product_images/' . ltrim($first, '/');
                }
            }
        }
    }
    unset($product);

    $response = json_encode([
        'success'    => true,
        'data'       => $products,
        'pagination' => [
            'current_page' => $page,
            'per_page'     => $perPage,
            'total_items'  => $totalItems,
            'total_pages'  => $totalPages,
            'has_next'     => $page < $totalPages,
            'has_prev'     => $page > 1,
        ],
    ]);

    // ---- Cache write -------------------------------------------------
    if ($redis) {
        try { $redis->setex($cacheKey, 300, $response); }
        catch (Exception $e) { /* ignore */ }
    }

    echo $response;

} catch (PDOException $e) {
    error_log("products_list PDO error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
} catch (Exception $e) {
    error_log("products_list error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to load products']);
}