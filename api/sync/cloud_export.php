<?php
// ======================================================================
// V-COMMERCE CLOUD EXPORT ENDPOINT
// Serves product updates to offline POS clients
// ======================================================================
require_once __DIR__ . '/../../inc/dbconn.php';
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$headers = getallheaders();
$tenantId = (int)($headers['X-Tenant-Id'] ?? $headers['x-tenant-id'] ?? ($_GET['tenant_id'] ?? 0));
$syncKey  = trim($headers['X-Sync-Key'] ?? $headers['x-sync-key'] ?? ($_GET['sync_key'] ?? ''));
$since    = trim($_GET['since'] ?? '2000-01-01 00:00:00');

if ($tenantId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing tenant ID']);
    exit;
}

// Verify sync key or active authenticated session for this tenant
$kStmt = $pdo->prepare("SELECT setting_value FROM sync_settings WHERE tenant_id = ? AND setting_key = 'cloud_sync_key' LIMIT 1");
$kStmt->execute([$tenantId]);
$configuredKey = $kStmt->fetchColumn();

$isAuthorized = false;
if (!empty($configuredKey) && !empty($syncKey) && hash_equals((string)$configuredKey, (string)$syncKey)) {
    $isAuthorized = true;
} elseif (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] === $tenantId) {
    $isAuthorized = true;
}

if (!$isAuthorized) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Authentication required to export catalog data']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name, sku, barcode, price, cost, category_id, updated_at 
        FROM products 
        WHERE tenant_id = ? AND (updated_at > ? OR created_at > ?)
        LIMIT 200
    ");
    $stmt->execute([$tenantId, $since, $since]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'   => true,
        'products'  => $products,
        'count'     => count($products),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
