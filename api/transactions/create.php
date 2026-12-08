<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('create_transactions');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . url('transactions')); exit; }

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($tenant_id <= 0) {
    header('Location: ' . url('transactions') . '?error=Invalid+tenant+session');
    exit;
}

try {
    $type = $_POST['type'] ?? 'credit';
    $credit = $type === 'credit' ? (float)($_POST['credit'] ?? 0) : 0;
    $debit  = $type === 'debit'  ? (float)($_POST['debit'] ?? 0)  : 0;
    $cat_id = (int)($_POST['category_id'] ?? 0) ?: null;
    $stmt = $pdo->prepare("INSERT INTO transactions (tenant_id, category_id, transaction_category_id, reference_no, description, credit, debit, payment_method, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([
        $tenant_id,
        $cat_id,
        $cat_id,
        $_POST['reference_no'] ?? ('TXN-' . strtoupper(uniqid())),
        $_POST['description'] ?? '',
        $credit, $debit,
        $_POST['payment_method'] ?? 'Cash',
        $user_id,
    ]);
    header('Location: ' . url('transactions') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('transactions') . '?error=' . urlencode($e->getMessage()));
}
exit;
