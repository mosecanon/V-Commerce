<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-salaries')); 
    exit; 
}

requirePermission('create_salaries');

// AJAX mode (Process Salary modal submits without a page reload and shows a
// modern success dialog). Non-AJAX requests keep the legacy redirect flow.
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || (isset($_POST['ajax']) && $_POST['ajax'] === '1')
    || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($tenant_id <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid tenant session. Please sign in again.']);
        exit;
    }
    header('Location: ' . url('hr-salaries') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

$hrCheck = EntitlementService::canUseHR($tenant_id);
if (!$hrCheck['allowed']) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $hrCheck['message']]);
        exit;
    }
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
    $salaryId = (int)$pdo->lastInsertId(); // capture now: the ledger insert below moves lastInsertId
    // Post to ledger
    try {
        $catRow = $pdo->prepare("SELECT id FROM transaction_categories WHERE name='Payroll' AND tenant_id = ? LIMIT 1");
        $catRow->execute([$tenant_id]);
        $cat_id = $catRow->fetchColumn() ?: null;
        $pdo->prepare("INSERT INTO transactions (tenant_id, category_id, reference_no, description, credit, debit, payment_method, created_by) VALUES (?,?,?,?,0,?,?,?)")
            ->execute([$tenant_id, $cat_id, 'SAL-'.strtoupper(uniqid()), 'Salary: '.($_POST['pay_month']??''), $net, 'Bank Transfer', $user_id]);
    } catch(Exception $le) {}

    if ($isAjax) {
        $salStmt = $pdo->prepare("SELECT s.*, e.name AS emp_name, e.department FROM salaries s LEFT JOIN employees e ON s.employee_id = e.id WHERE s.id = ? AND s.tenant_id = ?");
        $salStmt->execute([$salaryId, $tenant_id]);
        $salary = $salStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $salaryId, 'status' => 'paid'];
        $salary['base_salary_formatted'] = format_currency($salary['base_salary'] ?? 0);
        $salary['allowances_formatted'] = format_currency($salary['allowances'] ?? 0);
        $salary['deductions_formatted'] = format_currency($salary['deductions'] ?? 0);
        $salary['net_salary_formatted'] = format_currency($salary['net_salary'] ?? 0);

        $totStmt = $pdo->prepare("SELECT COALESCE(SUM(net_salary), 0) FROM salaries WHERE tenant_id = ?");
        $totStmt->execute([$tenant_id]);
        $totalPayroll = (float)($totStmt->fetchColumn() ?: 0);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Salary processed and recorded successfully!',
            'salary' => $salary,
            'stats' => [
                'total_payroll' => $totalPayroll,
                'total_payroll_formatted' => format_currency($totalPayroll),
            ],
            'can_edit' => hasPermission('edit_salaries'),
            'can_delete' => hasPermission('delete_salaries'),
        ]);
        exit;
    }

    header('Location: ' . url('hr-salaries') . '?created=1');
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . url('hr-salaries') . '?error=' . urlencode($e->getMessage()));
}
exit;
