<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('employees')); 
    exit; 
}

requirePermission('create_employees');

// AJAX mode (Add Employee modal submits without a page reload and shows a
// modern success dialog). Non-AJAX requests keep the legacy redirect flow.
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || (isset($_POST['ajax']) && $_POST['ajax'] === '1')
    || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid tenant session. Please sign in again.']);
        exit;
    }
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

    if ($isAjax) {
        $newId = (int)$pdo->lastInsertId();
        $empStmt = $pdo->prepare("SELECT * FROM employees WHERE id = ? AND tenant_id = ?");
        $empStmt->execute([$newId, $tenant_id]);
        $employee = $empStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'id' => $newId,
            'employee_code' => $emp_code,
            'status' => 'active',
        ];
        $employee['salary_formatted'] = format_currency($employee['salary'] ?? 0);

        $statsStmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active FROM employees WHERE tenant_id = ?");
        $statsStmt->execute([$tenant_id]);
        $statsRow = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'active' => 0];
        $deptStmt = $pdo->prepare("SELECT COUNT(DISTINCT department) AS dept_count FROM employees WHERE tenant_id = ? AND department IS NOT NULL AND department <> ''");
        $deptStmt->execute([$tenant_id]);
        $deptCount = (int)($deptStmt->fetchColumn() ?: 0);
        $totalAfter = (int)$statsRow['total'];

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Employee added successfully!',
            'employee' => $employee,
            'stats' => [
                'total' => $totalAfter,
                'active' => (int)$statsRow['active'],
                'departments' => $deptCount,
            ],
            'next_employee_code' => 'EMP-' . str_pad($totalAfter + 1, 4, '0', STR_PAD_LEFT),
            'can_edit' => hasPermission('edit_employees'),
            'can_delete' => hasPermission('delete_employees'),
        ]);
        exit;
    }

    header('Location: ' . url('employees') . '?created=1');
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . url('employees') . '?error=' . urlencode($e->getMessage()));
}
exit;
