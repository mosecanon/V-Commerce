<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-leaves')); 
    exit; 
}

requirePermission('create_leaves');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('hr-leaves') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $stmt = $pdo->prepare("INSERT INTO leaves (tenant_id, user_id, employee_id, leave_type, start_date, end_date, days, reason, status) VALUES (?,?,?,?,?,?,?,?,'pending')");
    $stmt->execute([
        $tenant_id,
        $emp_id,
        $emp_id,
        $_POST['leave_type'] ?? 'Annual',
        $_POST['start_date'] ?? date('Y-m-d'),
        $_POST['end_date'] ?? date('Y-m-d'),
        (int)($_POST['days'] ?? 1),
        $_POST['reason'] ?? '',
    ]);
    header('Location: ' . url('hr-leaves') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('hr-leaves') . '?error=' . urlencode($e->getMessage()));
}
exit;
