<?php
require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

header('Content-Type: application/json');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$message_id = (int)($_REQUEST['message_id'] ?? 0);

try {
    if ($message_id > 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO chat_announcement_reads (tenant_id, user_id, message_id) VALUES (?, ?, ?)");
        $stmt->execute([$tenant_id, $user_id, $message_id]);
    } else {
        // Mark all announcements read for this user
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO chat_announcement_reads (tenant_id, user_id, message_id)
            SELECT ?, ?, id FROM chat_messages 
            WHERE tenant_id = ? AND room = 'announcements'
        ");
        $stmt->execute([$tenant_id, $user_id, $tenant_id]);
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
