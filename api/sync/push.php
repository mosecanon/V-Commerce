<?php
// ======================================================================
// V-COMMERCE OFFLINE SYNC PUSH
// Uploads pending offline transactions to the cloud backup server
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
    // 1. Fetch pending items from sync_queue
    $stmt = $pdo->prepare("
        SELECT id, action_type, record_ref, payload 
        FROM sync_queue 
        WHERE tenant_id = ? AND status = 'pending' 
        ORDER BY id ASC 
        LIMIT 50
    ");
    $stmt->execute([$tenantId]);
    $pendingRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($pendingRows)) {
        echo json_encode([
            'success'   => true,
            'message'   => 'Nothing to sync. Everything is up to date.',
            'synced'    => 0,
            'remaining' => 0
        ]);
        exit;
    }

    $cloudUrl = SyncEngine::getSetting($pdo, $tenantId, 'cloud_api_url', 'https://v-commerce.veen.africa/api/sync');
    $syncKey  = SyncEngine::getSetting($pdo, $tenantId, 'cloud_sync_key', '');
    $deviceId = SyncEngine::getDeviceId($pdo, $tenantId);

    $endpoint = rtrim($cloudUrl, '/') . '/cloud_receiver.php';

    // 2. Format batch payload
    $batch = [];
    foreach ($pendingRows as $row) {
        $batch[] = [
            'id'          => $row['id'],
            'action_type' => $row['action_type'],
            'record_ref'  => $row['record_ref'],
            'data'        => json_decode($row['payload'], true)
        ];
    }

    $postData = json_encode([
        'tenant_id' => $tenantId,
        'device_id' => $deviceId,
        'sync_key'  => $syncKey,
        'batch'     => $batch
    ]);

    // 3. Dispatch via cURL
    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Device-Id: ' . $deviceId,
        'X-Tenant-Id: ' . $tenantId
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Allow custom/local certs

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode >= 500 || $httpCode === 0) {
        echo json_encode([
            'success'  => false,
            'offline'  => true,
            'message'  => 'Cloud server unreachable. Transactions remain safely queued locally.',
            'error'    => $curlError ?: "HTTP Code $httpCode",
            'pending'  => count($pendingRows)
        ]);
        exit;
    }

    $result = json_decode($response, true);
    if (!is_array($result) || empty($result['success'])) {
        $msg = $result['error'] ?? 'Cloud rejected batch.';
        echo json_encode([
            'success'  => false,
            'message'  => 'Sync failed: ' . $msg,
            'response' => $result
        ]);
        exit;
    }

    // 4. Mark successfully processed records as synced
    $processedRefs = $result['processed_refs'] ?? [];
    if (!empty($processedRefs)) {
        $inQuery = implode(',', array_fill(0, count($processedRefs), '?'));
        $upd = $pdo->prepare("
            UPDATE sync_queue 
            SET status = 'synced', synced_at = NOW(), last_error = NULL 
            WHERE tenant_id = ? AND record_ref IN ($inQuery)
        ");
        $params = array_merge([$tenantId], $processedRefs);
        $upd->execute($params);
    }

    SyncEngine::setSetting($pdo, $tenantId, 'last_sync_timestamp', date('Y-m-d H:i:s'));

    // Count remaining pending
    $remStmt = $pdo->prepare("SELECT COUNT(*) FROM sync_queue WHERE tenant_id = ? AND status = 'pending'");
    $remStmt->execute([$tenantId]);
    $remaining = (int)$remStmt->fetchColumn();

    echo json_encode([
        'success'   => true,
        'message'   => 'Backup sync completed successfully.',
        'synced'    => count($processedRefs),
        'remaining' => $remaining,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
