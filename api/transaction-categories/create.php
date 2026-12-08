<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('create_transactions');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . url('transaction-categories')); exit; }

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('transaction-categories') . '?error=Invalid+tenant+session');
    exit;
}

try {
    $name = trim($_POST['name'] ?? '');
    $type = ucfirst(strtolower($_POST['type'] ?? 'Credit'));
    $stmt = $pdo->prepare("INSERT INTO transaction_categories (tenant_id, name, category_name, type, description, status) VALUES (?,?,?,?,?,'active')");
    $stmt->execute([
        $tenant_id,
        $name,
        $name,
        $type,
        $_POST['description'] ?? '',
    ]);
    header('Location: ' . url('transaction-categories') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('transaction-categories') . '?error=' . urlencode($e->getMessage()));
}
exit;
