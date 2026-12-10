<?php
/**
 * Product tour completion endpoint.
 * POST action=complete_tour (+ CSRF) → marks tour_seen_at for the current user.
 * GET  action=tour_status → {seen: bool}
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

function tour_json($data) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    echo json_encode($data);
    exit;
}

$uid = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    tour_json(['success' => false, 'message' => 'Please sign in.']);
}

$action = trim((string)($_REQUEST['action'] ?? ''));

try {
    if ($action === 'complete_tour') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !vc_csrf_check()) {
            tour_json(['success' => false, 'message' => 'Security check failed.']);
        }
        $stmt = $pdo->prepare("SELECT user_id FROM user_preferences WHERE user_id = ? LIMIT 1");
        $stmt->execute([$uid]);
        if ($stmt->fetchColumn()) {
            $pdo->prepare("UPDATE user_preferences SET tour_seen_at = NOW() WHERE user_id = ?")->execute([$uid]);
        } else {
            $pdo->prepare("INSERT INTO user_preferences (user_id, tour_seen_at) VALUES (?, NOW())")->execute([$uid]);
        }
        tour_json(['success' => true]);
    }

    if ($action === 'tour_status') {
        $stmt = $pdo->prepare("SELECT tour_seen_at FROM user_preferences WHERE user_id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $seenAt = $stmt->fetchColumn();
        tour_json(['success' => true, 'seen' => !empty($seenAt), 'seen_at' => $seenAt ?: null]);
    }

    tour_json(['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $e) {
    error_log('tour.php error: ' . $e->getMessage());
    tour_json(['success' => false, 'message' => 'Something went wrong.']);
}
