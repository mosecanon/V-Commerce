<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_tasks');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Tasks</h4>
        <h6>Manage Tasks</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">Workspace</a></li><li class="breadcrumb-item active">Tasks</li>
          </ol>
        </nav>
      </div>
    </div>
<?php
$msg = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_task') {
    requirePermission('edit_tasks');
    $task_id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $priority = trim($_POST['priority'] ?? 'medium');
    $status = trim($_POST['status'] ?? 'todo');
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $description = trim($_POST['description'] ?? '');

    if (empty($title)) {
        $error = "Task title is required.";
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE tasks 
                SET title = ?, task_name = ?, priority = ?, status = ?, due_date = ?, description = ?
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$title, $title, $priority, $status, $due_date, $description, $task_id, $tenant_id]);
            $msg = "Task updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating task: " . $e->getMessage();
        }
    }
}

if (isset($_GET['action'])) {
    $act_id = (int)($_GET['id'] ?? 0);
    if ($_GET['action'] === 'status' && $act_id > 0) {
        requirePermission('edit_tasks');
        $new_status = trim($_GET['to'] ?? 'todo');
        $valid_statuses = ['todo', 'in_progress', 'review', 'done'];
        if (in_array($new_status, $valid_statuses)) {
            try {
                $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND tenant_id = ?")
                    ->execute([$new_status, $act_id, $tenant_id]);
                $msg = "Task status updated to " . str_replace('_', ' ', $new_status) . "!";
            } catch (Exception $e) {
                $error = "Error updating status: " . $e->getMessage();
            }
        }
    } elseif ($_GET['action'] === 'delete' && $act_id > 0) {
        requirePermission('delete_tasks');
        try {
            $pdo->prepare("DELETE FROM tasks WHERE id = ? AND tenant_id = ?")
                ->execute([$act_id, $tenant_id]);
            $msg = "Task deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting task: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

try {
    $sql = "SELECT t.*, COALESCE(t.title, t.task_name) AS title, u.name AS assigned_name, COALESCE(p.name, p.project_name) AS project_name FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id LEFT JOIN projects p ON t.project_id = p.id WHERE t.tenant_id = ?";
    $params = [$tenant_id];
    if ($search !== '') {
        $sql .= " AND (t.title LIKE ? OR t.task_name LIKE ? OR t.description LIKE ? OR t.priority LIKE ? OR t.status LIKE ?)";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    $sql .= " ORDER BY t.due_date ASC, t.priority DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $tasks = []; }
$priority_colors = ['high'=>'danger','medium'=>'warning','low'=>'info','critical'=>'dark'];
$status_colors = ['todo'=>'secondary','in_progress'=>'primary','review'=>'info','done'=>'success'];

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = count($tasks);
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_tasks = array_slice($tasks, $offset, $per_page);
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
  <i class="ti ti-check-circle me-2"></i> Task created and assigned successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php
  $todo = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') == 'todo'));
  $inprog = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') == 'in_progress'));
  $done = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') == 'done'));
  ?>
  <div class="col-md-3"><div class="card text-center border-0 shadow-sm"><div class="card-body py-3"><div class="text-secondary fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= $todo ?></div><small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">To Do</small></div></div></div>
  <div class="col-md-3"><div class="card text-center border-0 shadow-sm"><div class="card-body py-3"><div class="text-primary fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= $inprog ?></div><small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">In Progress</small></div></div></div>
  <div class="col-md-3"><div class="card text-center border-0 shadow-sm"><div class="card-body py-3"><div class="text-success fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= $done ?></div><small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Done</small></div></div></div>
  <div class="col-md-3"><div class="card text-center border-0 shadow-sm"><div class="card-body py-3"><div class="text-dark fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= count($tasks) ?></div><small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Tasks</small></div></div></div>
</div>

<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold">All Tasks</h5>
    <div class="d-flex align-items-center flex-wrap gap-2">
      <!-- Search Input -->
      <form method="GET" class="d-flex align-items-center">
        <div class="input-group input-group-sm" style="width: 250px;">
          <input type="text" name="search" id="taskSearchInput" class="form-control" placeholder="Search tasks..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterTasks(this.value)">
          <?php if (!empty($search)): ?>
            <a href="workspace-tasks.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
          <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
        </div>
      </form>

      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('tasksTable', 'workspace_tasks.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('tasksTable', 'workspace_tasks')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php if (hasPermission('create_tasks')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">
        <i class="ti ti-plus me-1"></i> Add Task
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="tasksTable">
        <thead class="table-light">
          <tr><th>#</th><th>Task</th><th>Project</th><th>Assigned To</th><th>Priority</th><th>Due Date</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($paged_tasks)): ?>
          <tr id="noTasksRow"><td colspan="8" class="text-center text-muted py-5">No tasks found. Click "Add Task" to create one.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_tasks as $i => $t): ?>
          <tr class="task-row">
            <td><?= $offset + $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($t['title'] ?? $t['task_name'] ?? $t['name'] ?? '') ?></strong></td>
            <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
            <td><?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></td>
            <td><span class="badge bg-<?= $priority_colors[$t['priority'] ?? 'low'] ?? 'secondary' ?>"><?= ucfirst($t['priority'] ?? 'low') ?></span></td>
            <td><?= !empty($t['due_date']) ? date('d M Y', strtotime($t['due_date'])) : '—' ?></td>
            <td><span class="badge bg-<?= $status_colors[$t['status'] ?? 'todo'] ?? 'secondary' ?>"><?= str_replace('_', ' ', ucfirst($t['status'] ?? 'todo')) ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if (($t['status'] ?? 'todo') !== 'done' && hasPermission('edit_tasks')): ?>
                  <?php
                    $next_st = ($t['status'] ?? 'todo') === 'todo' ? 'in_progress' : (($t['status'] ?? 'todo') === 'in_progress' ? 'review' : 'done');
                    $next_lbl = ($next_st === 'in_progress') ? 'Start' : (($next_st === 'review') ? 'Review' : 'Complete');
                  ?>
                  <a href="workspace-tasks.php?action=status&id=<?= $t['id'] ?>&to=<?= $next_st ?>" class="btn btn-sm btn-outline-success" title="Move to <?= str_replace('_', ' ', $next_st) ?>">
                    <i class="ti ti-arrow-right"></i> <?= $next_lbl ?>
                  </a>
                <?php endif; ?>
                <?php if (hasPermission('edit_tasks')): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditTaskModal(<?= json_encode($t, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                  <i class="ti ti-edit"></i>
                </button>
                <?php endif; ?>
                <?php if (hasPermission('delete_tasks')): ?>
                <a href="workspace-tasks.php?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this task?')">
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
        Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> tasks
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

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Task</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/tasks/create.php">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <input type="hidden" name="created_by" value="<?= $user_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Task Title *</label>
              <input type="text" name="title" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Priority</label>
              <select name="priority" class="form-select">
                <option value="low">Low</option><option value="medium" selected>Medium</option>
                <option value="high">High</option><option value="critical">Critical</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Due Date</label>
              <input type="date" name="due_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add Task</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Task</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="workspace-tasks.php">
        <input type="hidden" name="action" value="edit_task">
        <input type="hidden" name="id" id="edit_task_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Task Title *</label>
              <input type="text" name="title" id="edit_task_title" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Priority</label>
              <select name="priority" id="edit_task_priority" class="form-select">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" id="edit_task_status" class="form-select">
                <option value="todo">To Do</option>
                <option value="in_progress">In Progress</option>
                <option value="review">Review</option>
                <option value="done">Done</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Due Date</label>
              <input type="date" name="due_date" id="edit_task_due_date" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" id="edit_task_description" class="form-control" rows="3"></textarea>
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
function openEditTaskModal(t) {
    document.getElementById('edit_task_id').value = t.id || '';
    document.getElementById('edit_task_title').value = t.title || t.task_name || '';
    document.getElementById('edit_task_priority').value = t.priority || 'medium';
    document.getElementById('edit_task_status').value = t.status || 'todo';
    document.getElementById('edit_task_due_date').value = t.due_date || '';
    document.getElementById('edit_task_description').value = t.description || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editTaskModal'));
    modal.show();
}

function liveFilterTasks(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#tasksTable tbody tr.task-row');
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
