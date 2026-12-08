<?php
// ======================================================================
// V-COMMERCE OFFLINE SYNC STATUS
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
    $status = SyncEngine::getStatus($pdo, $tenantId);
    
    // Internet connectivity check via reliable DNS/web hosts
    $isOnline = false;
    $checkHosts = [
        ['host' => '1.1.1.1', 'port' => 80],
        ['host' => '8.8.8.8', 'port' => 53],
        ['host' => 'www.google.com', 'port' => 80]
    ];
    foreach ($checkHosts as $chk) {
        $sock = @fsockopen($chk['host'], $chk['port'], $errno, $errstr, 1);
        if ($sock) {
            $isOnline = true;
            fclose($sock);
            break;
        }
    }

    // Cloud backup endpoint reachability
    $cloudReachable = false;
    $cloudUrl = $status['cloud_url'];
    if (!empty($cloudUrl)) {
        $parsed = parse_url($cloudUrl);
        if (!empty($parsed['host'])) {
            $cHost = $parsed['host'];
            $cPort = $parsed['port'] ?? (($parsed['scheme'] ?? 'https') === 'https' ? 443 : 80);
            $sockC = @fsockopen($cHost, $cPort, $errnoC, $errstrC, 1);
            if ($sockC) {
                $cloudReachable = true;
                fclose($sockC);
            }
        }
    }

    echo json_encode([
        'success'         => true,
        'online'          => $isOnline,
        'cloud_reachable' => $cloudReachable,
        'pending_count'   => $status['pending_count'],
        'last_sync'       => $status['last_sync'],
        'cloud_url'       => $status['cloud_url'],
        'has_sync_key'    => $status['has_sync_key'],
        'device_id'       => $status['device_id']
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
