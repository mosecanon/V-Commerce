<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('hr-leaves')); 
    exit; 
}

requirePermission('create_leaves');

// AJAX mode (Request Leave modal submits without a page reload and shows a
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
    $leaveId = (int)$pdo->lastInsertId();

    if ($isAjax) {
        $leaveStmt = $pdo->prepare("SELECT l.*, e.name AS emp_name FROM leaves l LEFT JOIN employees e ON l.employee_id = e.id WHERE l.id = ? AND l.tenant_id = ?");
        $leaveStmt->execute([$leaveId, $tenant_id]);
        $leave = $leaveStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $leaveId, 'status' => 'pending'];
        $leave['start_date_formatted'] = !empty($leave['start_date']) ? date('d M Y', strtotime($leave['start_date'])) : '';
        $leave['end_date_formatted'] = !empty($leave['end_date']) ? date('d M Y', strtotime($leave['end_date'])) : '';

        $statsStmt = $pdo->prepare("SELECT status, COUNT(*) AS c FROM leaves WHERE tenant_id = ? GROUP BY status");
        $statsStmt->execute([$tenant_id]);
        $byStatus = [];
        $totalLeaves = 0;
        foreach ($statsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byStatus[strtolower((string)$row['status'])] = (int)$row['c'];
            $totalLeaves += (int)$row['c'];
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Leave request submitted successfully!',
            'leave' => $leave,
            'stats' => [
                'pending' => $byStatus['pending'] ?? 0,
                'approved' => $byStatus['approved'] ?? 0,
                'total' => $totalLeaves,
            ],
            'can_approve' => hasPermission('approve_leaves'),
            'can_reject' => hasPermission('reject_leaves'),
            'can_edit' => hasPermission('edit_leaves'),
            'can_delete' => hasPermission('delete_leaves'),
        ]);
        exit;
    }

    header('Location: ' . url('hr-leaves') . '?created=1');
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . url('hr-leaves') . '?error=' . urlencode($e->getMessage()));
}
exit;
