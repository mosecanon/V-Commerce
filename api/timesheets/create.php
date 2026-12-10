<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-timesheets')); 
    exit; 
}

requirePermission('create_timesheets');

// AJAX mode (Log Time modal submits without a page reload and shows a modern
// success dialog). Non-AJAX requests keep the legacy redirect flow.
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
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

$hrCheck = EntitlementService::canUseHR($tenant_id);
if (!$hrCheck['allowed']) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $hrCheck['message']]);
        exit;
    }
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode($hrCheck['message']) . '&upgrade=1&feature=hr');
    exit;
}

try {
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $hrs = (float)($_POST['hours_worked'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    // task_name is NOT NULL with no default, though the UI doesn't use it — derive it from the description.
    $taskName = $desc !== '' ? mb_substr($desc, 0, 255) : 'Timesheet entry';
    $stmt = $pdo->prepare("INSERT INTO timesheets (tenant_id, user_id, employee_id, task_name, work_date, hours_logged, hours_worked, description, status) VALUES (?,?,?,?,?,?,?,?, 'submitted')");
    $stmt->execute([
        $tenant_id,
        $emp_id,
        $emp_id,
        $taskName,
        $_POST['work_date'] ?? date('Y-m-d'),
        $hrs,
        $hrs,
        $desc,
    ]);
    $timesheetId = (int)$pdo->lastInsertId();

    if ($isAjax) {
        $tsStmt = $pdo->prepare("SELECT t.*, e.name AS emp_name FROM timesheets t LEFT JOIN employees e ON t.employee_id = e.id WHERE t.id = ? AND t.tenant_id = ?");
        $tsStmt->execute([$timesheetId, $tenant_id]);
        $timesheet = $tsStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $timesheetId, 'status' => 'submitted'];
        $timesheet['work_date_formatted'] = !empty($timesheet['work_date']) ? date('d M Y', strtotime($timesheet['work_date'])) : '';
        $timesheet['hours_formatted'] = number_format((float)($timesheet['hours_worked'] ?? 0), 1);

        $totStmt = $pdo->prepare("SELECT COALESCE(SUM(hours_worked), 0) FROM timesheets WHERE tenant_id = ?");
        $totStmt->execute([$tenant_id]);
        $totalHours = (float)($totStmt->fetchColumn() ?: 0);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Working hours logged and saved successfully!',
            'timesheet' => $timesheet,
            'stats' => [
                'total_hours' => $totalHours,
                'total_hours_formatted' => number_format($totalHours, 1) . ' hrs',
            ],
            'can_approve' => hasPermission('approve_timesheets'),
            'can_reject' => hasPermission('reject_timesheets'),
            'can_edit' => hasPermission('edit_timesheets'),
            'can_delete' => hasPermission('delete_timesheets'),
        ]);
        exit;
    }

    header('Location: ' . url('hr-timesheets') . '?created=1');
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . url('hr-timesheets') . '?error=' . urlencode($e->getMessage()));
}
exit;
