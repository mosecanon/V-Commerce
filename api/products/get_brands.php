<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(["success" => false, "message" => "Authentication required"]);
    exit;
}

try {
    // Get pagination parameters
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = (int)($_GET['limit'] ?? 10);
    if ($limit < 1) $limit = 10;
    if ($limit > 200) $limit = 200;
    $offset = ($page - 1) * $limit;

    // Get filter parameters
    $search = trim($_GET['search'] ?? '');
    $status = $_GET['status'] ?? 'all';
    $sort = $_GET['sort'] ?? 'latest';

    $where = ["tenant_id = :tenant_id"];
    $params = [':tenant_id' => $tenant_id];

    // Apply search filter
    if ($search !== '') {
        $where[] = "(name LIKE :search OR slug LIKE :search OR description LIKE :search)";
        $params[':search'] = "%{$search}%";
    }

    // Apply status filter
    if ($status !== 'all' && $status !== '') {
        $where[] = "status = :status";
        $params[':status'] = (int)$status;
    }

    $whereClause = implode(' AND ', $where);

    // Count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM brands WHERE $whereClause");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Sorting
    $orderClause = "ORDER BY created_at DESC";
    switch ($sort) {
        case 'ascending':
            $orderClause = "ORDER BY name ASC";
            break;
        case 'descending':
            $orderClause = "ORDER BY name DESC";
            break;
        case 'latest':
        default:
            $orderClause = "ORDER BY created_at DESC";
            break;
    }

    $query = "SELECT id, name, created_at, status, slug, description 
              FROM brands 
              WHERE $whereClause
              $orderClause
              LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $brands,
        "total" => $total,
        "page" => $page,
        "total_pages" => $limit > 0 ? (int)ceil($total / $limit) : 0,
        "limit" => $limit
    ]);

} catch (Exception $e) {
    error_log("get_brands error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "Failed to load brands"
    ]);
}