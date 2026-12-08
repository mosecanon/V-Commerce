<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $projCheck = EntitlementService::canCreateProject($tenant_id);
        if (!$projCheck['allowed']) {
            throw new Exception($projCheck['message']);
        }

        $stmt = $pdo->prepare("
            INSERT INTO projects (tenant_id, name, client, status, start_date, deadline, budget, progress, description, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,NOW())
        ");
        $stmt->execute([
            $tenant_id,
            $_POST['name'] ?? '',
            $_POST['client'] ?? '',
            $_POST['status'] ?? 'Planning',
            $_POST['start_date'] ?? date('Y-m-d'),
            $_POST['deadline'] ?? null,
            (float)($_POST['budget'] ?? 0),
            (int)($_POST['progress'] ?? 0),
            $_POST['description'] ?? ''
        ]);
        $_SESSION['flash_msg'] = "Project created and initialized successfully!";
        header('Location: ' . url('projects'));
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>New Project</h4>
        <h6><a href="<?= url('projects') ?>">Projects</a> &raquo; Create</h6>
      </div>
    </div>

    <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card" style="max-width:800px;">
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Project Name *</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Client Name</label>
              <input type="text" name="client" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option>Planning</option>
                <option>In Progress</option>
                <option>On Hold</option>
                <option>Completed</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Deadline</label>
              <input type="date" name="deadline" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Budget</label>
              <input type="number" step="0.01" name="budget" class="form-control" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Progress (%)</label>
              <input type="number" min="0" max="100" name="progress" class="form-control" value="0">
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="4"></textarea>
            </div>
          </div>
          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Create Project</button>
            <a href="<?= url('projects') ?>" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
