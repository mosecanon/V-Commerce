<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('workspace-tasks')); 
    exit; 
}

requirePermission('create_tasks');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($tenant_id <= 0) {
    header('Location: ' . url('workspace-tasks') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

try {
    $title = $_POST['title'] ?? '';
    $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $stmt = $pdo->prepare("INSERT INTO tasks (tenant_id, title, task_name, priority, due_date, description, status, created_by, created_at) VALUES (?,?,?,?,?,?,'todo',?,NOW())");
    $stmt->execute([
        $tenant_id,
        $title,
        $title,
        $_POST['priority'] ?? 'medium',
        $dueDate,
        $_POST['description'] ?? '',
        $user_id,
    ]);
    header('Location: ' . url('workspace-tasks') . '?created=1');
} catch (Exception $e) {
    header('Location: ' . url('workspace-tasks') . '?error=' . urlencode($e->getMessage()));
}
exit;
