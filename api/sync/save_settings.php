<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/SyncEngine.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['tenant_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];
$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: $_POST;

$cloudUrl = trim($data['cloud_url'] ?? '');
$syncKey  = trim($data['sync_key'] ?? '');

if (!empty($cloudUrl)) {
    SyncEngine::setSetting($pdo, $tenantId, 'cloud_api_url', $cloudUrl);
}
if ($syncKey !== '') {
    SyncEngine::setSetting($pdo, $tenantId, 'cloud_sync_key', $syncKey);
}

echo json_encode([
    'success' => true,
    'message' => 'Sync configuration saved.'
]);
