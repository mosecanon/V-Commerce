<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$q         = trim($_GET['q'] ?? '');
$exclude   = (int)($_GET['exclude'] ?? 0);
$limit     = min(50, max(5, (int)($_GET['limit'] ?? 20)));

try {
    $sql = "
        SELECT id, name, type, code
        FROM locations
        WHERE tenant_id = ? 
          AND status = 1 
          AND deleted_at IS NULL
    ";
    $params = [$tenant_id];

    if ($exclude > 0) {
        $sql .= " AND id <> ?";
        $params[] = $exclude;
    }

    if ($q !== '') {
        $sql .= " AND (name LIKE ? OR code LIKE ?)";
        $params[] = "%{$q}%";
        $params[] = "%{$q}%";
    }

    $sql .= " ORDER BY 
                CASE type 
                  WHEN 'warehouse' THEN 1 
                  WHEN 'branch' THEN 2 
                  WHEN 'depot' THEN 3 
                  ELSE 4 
                END,
                name ASC
              LIMIT {$limit}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($locations as &$loc) {
        $loc['id'] = (int)$loc['id'];
        $prefix = $loc['type'] === 'warehouse' ? '🏭 '
                : ($loc['type'] === 'branch' ? '🏪 ' : '📦 ');
        $loc['label'] = $prefix . $loc['name'];
        $loc['type_badge'] = ucfirst($loc['type']);
    }
    unset($loc);

    echo json_encode(['success' => true, 'data' => $locations]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}