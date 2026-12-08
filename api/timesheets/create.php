<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-timesheets')); 
    exit; 
}

requirePermission('create_timesheets');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

$hrCheck = EntitlementService::canUseHR($tenant_id);
if (!$hrCheck['allowed']) {
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode($hrCheck['message']) . '&upgrade=1&feature=hr');
    exit;
}

try {
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $hrs = (float)($_POST['hours_worked'] ?? 0);
    $stmt = $pdo->prepare("INSERT INTO timesheets (tenant_id, user_id, employee_id, work_date, hours_logged, hours_worked, description, status) VALUES (?,?,?,?,?,?,?,'submitted')");
    $stmt->execute([
        $tenant_id,
        $emp_id,
        $emp_id,
        $_POST['work_date'] ?? date('Y-m-d'),
        $hrs,
        $hrs,
        $_POST['description'] ?? '',
    ]);
    header('Location: ' . url('hr-timesheets') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode($e->getMessage()));
}
exit;
