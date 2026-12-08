<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('taxes')); 
    exit; 
}

requirePermission('create_taxes');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('taxes') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $name = trim($_POST['name'] ?? '');
    if (empty($name)) {
        throw new Exception('Tax Name is required.');
    }
    $stmt = $pdo->prepare("INSERT INTO taxes (tenant_id, name, tax_name, rate, type, status) VALUES (?,?,?,?,?,?)");
    $stmt->execute([
        $tenant_id,
        $name,
        $name,
        (float)($_POST['rate'] ?? 0),
        $_POST['type'] ?? 'percentage',
        $_POST['status'] ?? 'active',
    ]);
    header('Location: ' . url('taxes') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('taxes') . '?error=' . urlencode($e->getMessage()));
}
exit;
