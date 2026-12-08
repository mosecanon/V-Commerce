<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
    exit;
}

try {
    // --- Fetch target record ---
    $stmt = $pdo->prepare("
        SELECT 
            psm.*,
            pr.name AS product_name,
            u.name AS requested_by_name,
            loc.name AS location_name,
            loc.type AS location_type
        FROM pending_stock_movements psm
        LEFT JOIN products pr ON pr.id = psm.product_id
        LEFT JOIN users u ON u.id = psm.requested_by
        LEFT JOIN locations loc ON loc.id = psm.location_id
        WHERE psm.tenant_id = :tid AND psm.id = :id
        LIMIT 1
    ");
    $stmt->execute(['tid' => $tenant_id, 'id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        echo json_encode(['status' => 'error', 'message' => 'Record not found']);
        exit;
    }

    // --- Fetch all locations for that tenant ---
    $locStmt = $pdo->prepare("
        SELECT 
            id, 
            name, 
            type 
        FROM locations 
        WHERE tenant_id = :tid AND status = '1'
        ORDER BY name ASC
    ");
    $locStmt->execute(['tid' => $tenant_id]);
    $locations = $locStmt->fetchAll(PDO::FETCH_ASSOC);

    // --- Format: add label like "Veen Store | Warehouse" ---
    foreach ($locations as &$loc) {
        $loc['label'] = $loc['name'] . ' | ' . ucfirst($loc['type']);
    }

    echo json_encode([
        'status' => 'success',
        'data' => $data,
        'locations' => $locations
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
