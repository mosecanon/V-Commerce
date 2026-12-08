<?php
/**
 * API: Fast Email Unread Count Poller
 */
require_once __DIR__ . '/../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'unread' => 0]);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);
session_write_close();

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM email_messages WHERE tenant_id = ? AND user_id = ? AND folder = 'inbox' AND is_read = 0");
    $stmt->execute([$tenant_id, $user_id]);
    $unread = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'unread'  => $unread
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'unread' => 0, 'error' => $e->getMessage()]);
}
