<?php
// ======================================================================
// V-COMMERCE OFFLINE SYNC PULL
// Pulls product catalogue and pricing updates from the cloud down to local
// ======================================================================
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

try {
    $cloudUrl = SyncEngine::getSetting($pdo, $tenantId, 'cloud_api_url', 'https://v-commerce.veen.africa/api/sync');
    $lastSync = SyncEngine::getSetting($pdo, $tenantId, 'last_pull_timestamp', '2000-01-01 00:00:00');
    $syncKey  = SyncEngine::getSetting($pdo, $tenantId, 'cloud_sync_key', '');
    $deviceId = SyncEngine::getDeviceId($pdo, $tenantId);

    $endpoint = rtrim($cloudUrl, '/') . '/cloud_export.php?since=' . urlencode($lastSync);

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-Device-Id: ' . $deviceId,
        'X-Tenant-Id: ' . $tenantId,
        'X-Sync-Key: '  . $syncKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode >= 400) {
        echo json_encode([
            'success' => false,
            'offline' => true,
            'message' => 'Cloud server unreachable. Continuing with local product cache.'
        ]);
        exit;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['success'])) {
        echo json_encode([
            'success' => false,
            'message' => $data['error'] ?? 'Could not retrieve catalog updates'
        ]);
        exit;
    }

    $products = $data['products'] ?? [];
    $updatedCount = 0;

    if (!empty($products)) {
        $pdo->beginTransaction();
        $upd = $pdo->prepare("
            UPDATE products 
            SET price = :price, name = :name, sku = :sku, updated_at = NOW()
            WHERE id = :id AND tenant_id = :tid
        ");
        foreach ($products as $p) {
            $upd->execute([
                'price' => $p['price'],
                'name'  => $p['name'],
                'sku'   => $p['sku'] ?? '',
                'id'    => $p['id'],
                'tid'   => $tenantId
            ]);
            $updatedCount++;
        }
        $pdo->commit();
    }

    SyncEngine::setSetting($pdo, $tenantId, 'last_pull_timestamp', date('Y-m-d H:i:s'));

    echo json_encode([
        'success' => true,
        'message' => "Catalog refreshed. {$updatedCount} items synced.",
        'updated' => $updatedCount,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
