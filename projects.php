<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_projects');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Projects Board</h4>
        <h6>Manage Projects Board</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">Workspace</a></li><li class="breadcrumb-item active">Projects</li>
          </ol>
        </nav>
      </div>
    </div>
<?php
$msg = $_SESSION['flash_msg'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_msg'], $_SESSION['flash_error']);

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_project') {
    requirePermission('edit_projects');
    $proj_id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $client = trim($_POST['client'] ?? '');
    $status = trim($_POST['status'] ?? 'Planning');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d');
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
    $budget = (float)($_POST['budget'] ?? 0);
    $progress = (int)($_POST['progress'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        $_SESSION['flash_error'] = "Project Name is required.";
        header('Location: ' . url('projects'));
        exit;
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE projects 
                SET name = ?, project_name = ?, client = ?, status = ?, start_date = ?, deadline = ?, end_date = ?, budget = ?, progress = ?, description = ?, updated_at = NOW()
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$name, $name, $client, $status, $start_date, $deadline, $deadline, $budget, $progress, $description, $proj_id, $tenant_id]);
            $_SESSION['flash_msg'] = "Project details updated successfully!";
            header('Location: ' . url('projects'));
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Error updating project: " . $e->getMessage();
            header('Location: ' . url('projects'));
            exit;
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_projects');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM projects WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $_SESSION['flash_msg'] = "Project deleted successfully!";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Error deleting project: " . $e->getMessage();
        }
    }
    header('Location: ' . url('projects'));
    exit;
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

try {
    $sql = "SELECT p.*, COALESCE(p.name, p.project_name) AS name, u.name AS manager_name FROM projects p LEFT JOIN users u ON (p.project_manager_id = u.id OR p.created_by = u.id) WHERE p.tenant_id = ?";
    $params = [$tenant_id];
    if ($search !== '') {
        $sql .= " AND (p.name LIKE ? OR p.project_name LIKE ? OR p.client LIKE ? OR p.description LIKE ? OR p.status LIKE ?)";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    $sql .= " ORDER BY p.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $projects = []; }
$status_colors = ['Planning'=>'info','In Progress'=>'primary','On Hold'=>'warning','Completed'=>'success','Cancelled'=>'danger'];

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = count($projects);
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_projects = array_slice($projects, $offset, $per_page);
?>

<?php if (!empty($msg)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> <?= htmlspecialchars($msg) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
  <i class="ti ti-alert-circle me-2"></i> <?= htmlspecialchars($error) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (isset($_GET['created'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Project created and initialized successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php foreach (['Planning','In Progress','On Hold','Completed'] as $st): ?>
  <?php $cnt = count(array_filter($projects, fn($p) => ($p['status'] ?? '') === $st)); ?>
  <div class="col-md-3">
    <div class="card text-center border-0 shadow-sm">
      <div class="card-body py-3">
        <div class="text-<?= $status_colors[$st] ?> fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= $cnt ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;"><?= $st ?></small>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold">All Projects</h5>
    <div class="d-flex align-items-center flex-wrap gap-2">
      <!-- Search Input -->
      <form method="GET" class="d-flex align-items-center">
        <div class="input-group input-group-sm" style="width: 250px;">
          <input type="text" name="search" id="projSearchInput" class="form-control" placeholder="Search project, client..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterProjects(this.value)">
          <?php if (!empty($search)): ?>
            <a href="<?= url('projects') ?>" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
          <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
        </div>
      </form>

      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('projectsTable', 'projects_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('projectsTable', 'projects_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php if (hasPermission('create_projects')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjModal">
        <i class="ti ti-plus me-1"></i> New Project
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="projectsTable">
        <thead class="table-light">
          <tr><th>#</th><th>Project Name</th><th>Client</th><th>Manager</th><th>Start</th><th>Deadline</th><th>Budget</th><th>Progress</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($paged_projects)): ?>
          <tr id="noProjRow"><td colspan="10" class="text-center text-muted py-5">No projects found. Click "New Project" to add one.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_projects as $i => $p): ?>
          <tr class="proj-row">
            <td><?= $offset + $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($p['name'] ?? $p['title'] ?? '') ?></strong></td>
            <td><?= htmlspecialchars($p['client'] ?? $p['client_name'] ?? '—') ?></td>
            <td><?= htmlspecialchars($p['manager_name'] ?? 'Unassigned') ?></td>
            <td><?= !empty($p['start_date']) ? date('d M Y', strtotime($p['start_date'])) : '—' ?></td>
            <td><?= !empty($p['deadline']) ? date('d M Y', strtotime($p['deadline'])) : (!empty($p['end_date']) ? date('d M Y', strtotime($p['end_date'])) : '—') ?></td>
            <td><?= format_currency($p['budget'] ?? 0) ?></td>
            <td style="min-width:120px;">
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height:8px;">
                  <div class="progress-bar bg-primary" style="width:<?= $p['progress'] ?? 0 ?>%"></div>
                </div>
                <small class="text-muted"><?= $p['progress'] ?? 0 ?>%</small>
              </div>
            </td>
            <td><span class="badge bg-<?= $status_colors[$p['status'] ?? 'Planning'] ?? 'secondary' ?>"><?= $p['status'] ?? 'Planning' ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if (hasPermission('edit_projects')): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditProjModal(<?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                  <i class="ti ti-edit"></i>
                </button>
                <?php endif; ?>
                <?php if (hasPermission('delete_projects')): ?>
                <a href="<?= url('projects') ?>?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete project: <?= htmlspecialchars($p['name'] ?? '') ?>?')">
                  <i class="ti ti-trash"></i>
                </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Custom Pagination matching Products -->
    <div class="pagination-container p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div class="text-muted small">
        Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> projects
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if ($page > 1): ?>
          <a href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline-primary btn-sm"><i class="ti ti-chevron-left"></i> Previous</a>
        <?php else: ?>
          <button class="btn btn-outline-secondary btn-sm" disabled><i class="ti ti-chevron-left"></i> Previous</button>
        <?php endif; ?>

        <span class="badge bg-primary px-3 py-2">Page <?= $page ?> of <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
          <a href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-primary btn-sm">Next <i class="ti ti-chevron-right"></i></a>
        <?php else: ?>
          <button class="btn btn-secondary btn-sm" disabled>Next <i class="ti ti-chevron-right"></i></button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Add Project Modal -->
<div class="modal fade" id="addProjModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">New Project</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/projects/create.php">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Project Name *</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Client / Customer</label>
              <input type="text" name="client" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option>Planning</option><option>In Progress</option>
                <option>On Hold</option><option>Completed</option>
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
              <input type="number" name="budget" class="form-control" step="0.01" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Initial Progress (%)</label>
              <input type="number" name="progress" class="form-control" min="0" max="100" value="0">
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Project</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Project Modal -->
<div class="modal fade" id="editProjModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Project</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= url('projects') ?>">
        <input type="hidden" name="action" value="edit_project">
        <input type="hidden" name="id" id="edit_proj_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Project Name *</label>
              <input type="text" name="name" id="edit_proj_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Client / Customer</label>
              <input type="text" name="client" id="edit_proj_client" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" id="edit_proj_status" class="form-select">
                <option value="Planning">Planning</option>
                <option value="In Progress">In Progress</option>
                <option value="On Hold">On Hold</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="date" name="start_date" id="edit_proj_start_date" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Deadline</label>
              <input type="date" name="deadline" id="edit_proj_deadline" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Budget</label>
              <input type="number" name="budget" id="edit_proj_budget" class="form-control" step="0.01">
            </div>
            <div class="col-md-6">
              <label class="form-label">Progress (%)</label>
              <input type="number" name="progress" id="edit_proj_progress" class="form-control" min="0" max="100">
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" id="edit_proj_description" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditProjModal(p) {
    document.getElementById('edit_proj_id').value = p.id || '';
    document.getElementById('edit_proj_name').value = p.name || p.project_name || '';
    document.getElementById('edit_proj_client').value = p.client || p.client_name || '';
    document.getElementById('edit_proj_status').value = p.status || 'Planning';
    document.getElementById('edit_proj_start_date').value = p.start_date || '';
    document.getElementById('edit_proj_deadline').value = p.deadline || p.end_date || '';
    document.getElementById('edit_proj_budget').value = p.budget || 0;
    document.getElementById('edit_proj_progress').value = p.progress || 0;
    document.getElementById('edit_proj_description').value = p.description || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editProjModal'));
    modal.show();
}

function liveFilterProjects(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#projectsTable tbody tr.proj-row');
    rows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        if (text.indexOf(filter) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>

  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
