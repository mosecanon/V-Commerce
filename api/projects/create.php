<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ' . url('projects')); 
    exit; 
}

requirePermission('create_projects');

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    header('Location: ' . url('projects') . '?error=' . urlencode('Invalid tenant session.'));
    exit;
}

// Check project entitlement limit (Free: 10 projects)
$projCheck = EntitlementService::canCreateProject($tenant_id);
if (!$projCheck['allowed']) {
    $_SESSION['flash_error'] = $projCheck['message'];
    header('Location: ' . url('projects') . '?upgrade=1&feature=projects');
    exit;
}

try {
    $name = $_POST['name'] ?? '';
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
    $stmt = $pdo->prepare("INSERT INTO projects (tenant_id, name, project_name, client, status, start_date, deadline, end_date, budget, progress, description, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())");
    $stmt->execute([
        $tenant_id,
        $name,
        $name,
        $_POST['client'] ?? '',
        $_POST['status'] ?? 'Planning',
        $_POST['start_date'] ?? date('Y-m-d'),
        $deadline,
        $deadline,
        (float)($_POST['budget'] ?? 0),
        (int)($_POST['progress'] ?? 0),
        $_POST['description'] ?? '',
    ]);
    $_SESSION['flash_msg'] = "Project created and initialized successfully!";
    header('Location: ' . url('projects'));
} catch (Exception $e) {
    $_SESSION['flash_error'] = "Error creating project: " . $e->getMessage();
    header('Location: ' . url('projects'));
}
exit;
