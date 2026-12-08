<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('proposals')); 
    exit; 
}

requirePermission('create_proposals');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('proposals') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $prop_num = 'PROP-' . date('Ymd') . '-' . rand(1000, 9999);
    $stmt = $pdo->prepare("INSERT INTO proposals (tenant_id, proposal_number, customer_id, subject, total_amount, status, issue_date, valid_until, content, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([
        $tenant_id,
        $prop_num,
        (int)($_POST['customer_id'] ?? 0) ?: null,
        $_POST['subject'] ?? '',
        (float)($_POST['total_amount'] ?? 0),
        $_POST['status'] ?? 'Draft',
        $_POST['issue_date'] ?? date('Y-m-d'),
        !empty($_POST['valid_until']) ? $_POST['valid_until'] : null,
        $_POST['notes'] ?? ($_POST['content'] ?? ''),
    ]);
    header('Location: ' . url('proposals') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('proposals') . '?error=' . urlencode($e->getMessage()));
}
exit;
