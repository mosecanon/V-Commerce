<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));

$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND tenant_id = ?");
$stmt->execute([$id, $tenant_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Project not found.</div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

$taskStmt = $pdo->prepare("SELECT * FROM tasks WHERE project_id = ? ORDER BY due_date ASC");
$taskStmt->execute([$id]);
$tasks = $taskStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4><?= htmlspecialchars($project['name'] ?? 'Project') ?></h4>
        <h6><a href="<?= url('projects') ?>">Projects</a> &raquo; Overview</h6>
      </div>
      <div class="page-btn">
        <a href="<?= url('projects') ?>" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i> Back</a>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-8">
        <div class="card mb-4">
          <div class="card-header"><h5 class="mb-0">About Project</h5></div>
          <div class="card-body">
            <p><?= nl2br(htmlspecialchars($project['description'] ?? 'No description provided.')) ?></p>
            <div class="mb-2"><strong>Progress:</strong> <?= $project['progress'] ?? 0 ?>%</div>
            <div class="progress mb-3" style="height:10px;">
              <div class="progress-bar bg-primary" style="width:<?= $project['progress'] ?? 0 ?>%"></div>
            </div>
            <div class="row g-2 text-muted small">
              <div class="col-6"><strong>Client:</strong> <?= htmlspecialchars($project['client'] ?? '-') ?></div>
              <div class="col-6"><strong>Budget:</strong> <?= format_currency($project['budget'] ?? 0) ?></div>
              <div class="col-6"><strong>Start Date:</strong> <?= $project['start_date'] ?? '-' ?></div>
              <div class="col-6"><strong>Deadline:</strong> <?= $project['deadline'] ?? '-' ?></div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Project Tasks (<?= count($tasks) ?>)</h5>
            <a href="<?= url('workspace-tasks') ?>" class="btn btn-sm btn-primary"><i class="ti ti-plus me-1"></i> Add Task</a>
          </div>
          <div class="card-body">
            <ul class="list-group list-group-flush">
              <?php if (empty($tasks)): ?>
                <li class="list-group-item text-muted text-center py-3">No tasks attached to this project yet.</li>
              <?php else: ?>
                <?php foreach ($tasks as $t): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <strong><?= htmlspecialchars($t['title'] ?? '') ?></strong>
                    <div class="small text-muted">Due: <?= $t['due_date'] ?? '-' ?></div>
                  </div>
                  <span class="badge bg-<?= ($t['status'] ?? '') == 'done' ? 'success' : 'primary' ?>"><?= ucfirst($t['status'] ?? 'todo') ?></span>
                </li>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card">
          <div class="card-header"><h6 class="mb-0">Status</h6></div>
          <div class="card-body">
            <span class="badge bg-primary fs-6 mb-3"><?= $project['status'] ?? 'Planning' ?></span>
            <div class="text-muted small">Created on <?= isset($project['created_at']) ? date('d M Y', strtotime($project['created_at'])) : '-' ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
