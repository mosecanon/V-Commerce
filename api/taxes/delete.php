<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('delete_taxes');

$id = (int)($_GET['id'] ?? 0);
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);

if ($id > 0 && $tenant_id > 0) {
    try { 
        $pdo->prepare("DELETE FROM taxes WHERE id = ? AND tenant_id = ?")->execute([$id, $tenant_id]); 
    } catch(Exception $e){}
}
header('Location: ../../taxes.php?deleted=1');
exit;
