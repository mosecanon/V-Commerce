<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('taxes'));
    exit;
}

requirePermission('edit_taxes');

try {
    $id = (int)($_POST['id'] ?? 0);
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $rate = (float)($_POST['rate'] ?? 0);
    $type = in_array($_POST['type'] ?? '', ['percentage', 'fixed']) ? $_POST['type'] : 'percentage';
    $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

    if (!$id || empty($name)) {
        throw new Exception("Invalid tax configuration parameters.");
    }

    $stmt = $pdo->prepare("
        UPDATE taxes 
        SET name = ?, tax_name = ?, rate = ?, type = ?, status = ? 
        WHERE id = ? AND tenant_id = ?
    ");
    $stmt->execute([$name, $name, $rate, $type, $status, $id, $tenantId]);

    header('Location: ' . url('taxes') . '?updated=1');
} catch (Exception $e) {
    header('Location: ' . url('taxes') . '?error=' . urlencode($e->getMessage()));
}
exit;
