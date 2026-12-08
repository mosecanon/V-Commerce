<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$customer_id = (int)($_GET['customer_id'] ?? 0);

if (!$tenant_id || !$customer_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT pr.*, 
               u.name AS user_name, u.username,
               i.invoice_number
        FROM payment_reminders pr
        LEFT JOIN users u ON pr.sent_by = u.id
        LEFT JOIN invoices i ON pr.invoice_id = i.id
        WHERE pr.customer_id = ? AND pr.tenant_id = ?
        ORDER BY pr.id DESC
        LIMIT 50
    ");
    $stmt->execute([$customer_id, $tenant_id]);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $reminders
    ]);
    exit;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
