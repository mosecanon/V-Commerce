<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-salaries')); 
    exit; 
}

requirePermission('create_salaries');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($tenant_id <= 0) {
    header('Location: ' . url('hr-salaries') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

$hrCheck = EntitlementService::canUseHR($tenant_id);
if (!$hrCheck['allowed']) {
    header('Location: ' . url('hr-salaries') . '?error=' . urlencode($hrCheck['message']) . '&upgrade=1&feature=hr');
    exit;
}

try {
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $base   = (float)($_POST['base_salary'] ?? 0);
    $allow  = (float)($_POST['allowances'] ?? 0);
    $deduct = (float)($_POST['deductions'] ?? 0);
    $net    = $base + $allow - $deduct;
    $stmt = $pdo->prepare("INSERT INTO salaries (tenant_id, user_id, employee_id, base_salary, allowances, deductions, net_salary, pay_date, pay_month, status, notes) VALUES (?,?,?,?,?,?,?,?,?,'paid',?)");
    $stmt->execute([
        $tenant_id,
        $emp_id,
        $emp_id,
        $base, $allow, $deduct, $net,
        $_POST['pay_date'] ?? date('Y-m-d'),
        $_POST['pay_month'] ?? date('F Y'),
        $_POST['notes'] ?? '',
    ]);
    // Post to ledger
    try {
        $catRow = $pdo->prepare("SELECT id FROM transaction_categories WHERE name='Payroll' AND tenant_id = ? LIMIT 1");
        $catRow->execute([$tenant_id]);
        $cat_id = $catRow->fetchColumn() ?: null;
        $pdo->prepare("INSERT INTO transactions (tenant_id, category_id, reference_no, description, credit, debit, payment_method, created_by) VALUES (?,?,?,?,0,?,?,?)")
            ->execute([$tenant_id, $cat_id, 'SAL-'.strtoupper(uniqid()), 'Salary: '.($_POST['pay_month']??''), $net, 'Bank Transfer', $user_id]);
    } catch(Exception $le) {}
    header('Location: ' . url('hr-salaries') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('hr-salaries') . '?error=' . urlencode($e->getMessage()));
}
exit;
