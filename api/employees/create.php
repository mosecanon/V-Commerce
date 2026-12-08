<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('employees')); 
    exit; 
}

requirePermission('create_employees');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('employees') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $phone = trim($_POST['phone'] ?? '');
    if (empty($phone)) {
        throw new Exception('Phone number is compulsory.');
    }
    $emp_code = trim($_POST['employee_code'] ?? '');
    if (empty($emp_code)) {
        $emp_code = 'EMP-' . date('ym') . '-' . strtoupper(substr(uniqid(), -4));
    }
    $stmt = $pdo->prepare("INSERT INTO employees (tenant_id, employee_code, name, email, phone, department, position, date_hired, salary, status) VALUES (?,?,?,?,?,?,?,?,?,'active')");
    $stmt->execute([
        $tenant_id,
        $emp_code,
        trim($_POST['name'] ?? ''),
        trim($_POST['email'] ?? ''),
        $phone,
        trim($_POST['department'] ?? ''),
        trim($_POST['position'] ?? ''),
        !empty($_POST['date_hired']) ? $_POST['date_hired'] : null,
        (float)($_POST['salary'] ?? 0),
    ]);
    header('Location: ' . url('employees') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('employees') . '?error=' . urlencode($e->getMessage()));
}
exit;
