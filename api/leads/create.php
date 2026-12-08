<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('leads')); 
    exit; 
}

requirePermission('create_leads');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('leads') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO leads (tenant_id, name, email, phone, company, value, source, status, owner_id, details, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([
        $tenant_id,
        $_POST['name'] ?? '',
        $_POST['email'] ?? '',
        $_POST['phone'] ?? '',
        $_POST['company'] ?? '',
        (float)($_POST['value'] ?? 0),
        $_POST['source'] ?? 'Other',
        $_POST['status'] ?? 'New',
        (int)($_POST['assigned_to'] ?? ($_POST['owner_id'] ?? 0)),
        $_POST['notes'] ?? ($_POST['details'] ?? ''),
    ]);
    header('Location: ' . url('leads') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('leads') . '?error=' . urlencode($e->getMessage()));
}
exit;
