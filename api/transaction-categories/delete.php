<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('delete_transactions');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);
if ($id > 0 && $tenant_id > 0) {
    try {
        $pdo->prepare("DELETE FROM transaction_categories WHERE id = ? AND tenant_id = ?")->execute([$id, $tenant_id]);
    } catch(Exception $e){}
}
header('Location: ../../transaction-categories.php?deleted=1');
exit;
