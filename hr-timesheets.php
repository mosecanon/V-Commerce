<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_timesheets');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Actions: delete, approve, reject, edit (BEFORE navigation output)
$action = $_GET['action'] ?? '';
$action_id = (int)($_GET['id'] ?? 0);
if ($action_id > 0 && in_array($action, ['delete', 'approve', 'reject'])) {
    try {
        if ($action === 'delete') {
            requirePermission('delete_timesheets');
            $pdo->prepare("DELETE FROM timesheets WHERE id = ? AND tenant_id = ?")->execute([$action_id, $tenant_id]);
            header("Location: hr-timesheets.php?deleted=1");
            echo "<script>window.location.href='hr-timesheets.php?deleted=1';</script>";
            exit;
        } elseif ($action === 'approve') {
            requirePermission('approve_timesheets');
            $stmt = $pdo->prepare("UPDATE timesheets SET status = 'approved' WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$action_id, $tenant_id]);
            header("Location: hr-timesheets.php?updated=approved");
            echo "<script>window.location.href='hr-timesheets.php?updated=approved';</script>";
            exit;
        } elseif ($action === 'reject') {
            requirePermission('reject_timesheets');
            $stmt = $pdo->prepare("UPDATE timesheets SET status = 'rejected' WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$action_id, $tenant_id]);
            header("Location: hr-timesheets.php?updated=rejected");
            echo "<script>window.location.href='hr-timesheets.php?updated=rejected';</script>";
            exit;
        }
    } catch(Exception $e) {
        error_log("hr-timesheets action error: " . $e->getMessage());
        header("Location: hr-timesheets.php?error=" . urlencode($e->getMessage()));
        echo "<script>window.location.href='hr-timesheets.php?error=" . urlencode($e->getMessage()) . "';</script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_timesheet') {
    requirePermission('edit_timesheets');
    $edit_id = (int)($_POST['id'] ?? 0);
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $w_date = $_POST['work_date'] ?? date('Y-m-d');
    $hrs = (float)($_POST['hours_worked'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'submitted';

    try {
        $pdo->prepare("UPDATE timesheets SET employee_id = ?, user_id = ?, work_date = ?, hours_worked = ?, hours_logged = ?, description = ?, status = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$emp_id, $emp_id, $w_date, $hrs, $hrs, $desc, $status, $edit_id, $tenant_id]);
        header("Location: hr-timesheets.php?updated=1");
        echo "<script>window.location.href='hr-timesheets.php?updated=1';</script>";
        exit;
    } catch(Exception $e) {
        error_log("hr-timesheets edit error: " . $e->getMessage());
        header("Location: hr-timesheets.php?error=" . urlencode($e->getMessage()));
        echo "<script>window.location.href='hr-timesheets.php?error=" . urlencode($e->getMessage()) . "';</script>";
        exit;
    }
}

include_once 'inc/navigation.php';
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Timesheets</h4>
        <h6>Manage Timesheets</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">HR</a></li><li class="breadcrumb-item active">Timesheets</li>
          </ol>
        </nav>
      </div>
    </div>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'approved'): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i><strong>Approved!</strong> Timesheet log has been approved successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['updated']) && $_GET['updated'] === 'rejected'): ?>
      <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="ti ti-alert-triangle me-2"></i><strong>Rejected:</strong> Timesheet log has been marked as rejected.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['updated'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i>Timesheet record updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['deleted'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="ti ti-trash me-2"></i>Timesheet record deleted successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['created'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i>Timesheet log created successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="ti ti-alert-circle me-2"></i><?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
<?php
$search = trim($_GET['search'] ?? '');
try {
    $where = ["t.tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($search)) {
        $where[] = "(e.name LIKE ? OR t.description LIKE ? OR t.status LIKE ?)";
        $sTerm = "%$search%";
        $params[] = $sTerm;
        $params[] = $sTerm;
        $params[] = $sTerm;
    }

    $whereSql = implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT t.*, e.name AS emp_name
        FROM timesheets t
        LEFT JOIN employees e ON t.employee_id = e.id
        WHERE $whereSql
        ORDER BY t.work_date DESC
    ");
    $stmt->execute($params);
    $timesheets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $timesheets = [];
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS timesheets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT DEFAULT 0,
            employee_id INT NOT NULL,
            project_id INT,
            work_date DATE NOT NULL,
            hours_worked DECIMAL(5,2) DEFAULT 0,
            description TEXT,
            status VARCHAR(20) DEFAULT 'submitted',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (Exception $e2) {}
}
try {
    $emp_stmt = $pdo->prepare("SELECT id, name FROM employees WHERE tenant_id = ?");
    $emp_stmt->execute([$tenant_id]);
    $emp_list = $emp_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $emp_list = []; }
$total_hours = array_sum(array_column($timesheets, 'hours_worked'));

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = count($timesheets);
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_timesheets = array_slice($timesheets, $offset, $per_page);
?>

<?php if (isset($_GET['created'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Working hours logged and saved successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php elseif (isset($_GET['updated'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Timesheet log <?= htmlspecialchars($_GET['updated']) ?> successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php elseif (isset($_GET['deleted'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Timesheet log deleted successfully.
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-primary fw-bolder" id="statTotalHours" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($total_hours, 1) ?> hrs</div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Hours Logged</small>
      </div>
    </div>
  </div>
</div>
<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <h5 class="mb-0 fw-bold">Timesheet Logs</h5>
      <div class="search-input position-relative" style="min-width: 250px;">
        <form method="GET" class="d-flex align-items-center mb-0">
          <input type="text" name="search" id="timesheetSearchInput" class="form-control form-control-sm pe-4" placeholder="Search employee, description..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterTimesheets(this.value)">
          <?php if (!empty($search)): ?>
            <a href="hr-timesheets.php" class="btn btn-sm btn-link text-muted position-absolute end-0 me-1" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
        </form>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('timesheetsTable', 'timesheets_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('timesheetsTable', 'timesheets_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php if (hasPermission('create_timesheets')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTsModal">
        <i class="ti ti-plus me-1"></i> Log Time
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="timesheetsTable">
        <thead class="table-light">
          <tr><th>#</th><th>Employee</th><th>Date</th><th>Hours</th><th>Description</th><th>Status</th><th class="text-end" style="min-width: 140px;">Actions</th></tr>
        </thead>
        <tbody id="timesheetsTableBody">
          <?php if (empty($paged_timesheets)): ?>
          <tr id="noTimesheetsRow"><td colspan="7" class="text-center text-muted py-5">No timesheet records found.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_timesheets as $i => $t): ?>
          <tr>
            <td><?= $offset + $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($t['emp_name'] ?? '') ?></strong></td>
            <td><?= isset($t['work_date']) ? date('d M Y', strtotime($t['work_date'])) : '' ?></td>
            <td class="fw-bold text-primary"><?= number_format($t['hours_worked'] ?? 0, 1) ?> hrs</td>
            <td><?= htmlspecialchars(substr($t['description'] ?? '', 0, 50)) ?></td>
            <?php 
              $tsStatus = strtolower(trim($t['status'] ?? 'submitted'));
              $tsBadge = ($tsStatus === 'approved') ? 'success' : (($tsStatus === 'rejected') ? 'danger' : 'warning');
            ?>
            <td><span class="badge bg-<?= $tsBadge ?>"><?= ucfirst($tsStatus) ?></span></td>
            <td class="text-end text-nowrap">
              <?php if ($tsStatus !== 'approved' && hasPermission('approve_timesheets')): ?>
                <a href="hr-timesheets.php?action=approve&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success me-1" title="Approve Log"><i class="ti ti-check"></i></a>
              <?php endif; ?>
              <?php if ($tsStatus !== 'rejected' && hasPermission('reject_timesheets')): ?>
                <a href="hr-timesheets.php?action=reject&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Reject Log"><i class="ti ti-x"></i></a>
              <?php endif; ?>
              <?php if (hasPermission('edit_timesheets')): ?>
              <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick='openEditTsModal(<?= json_encode($t) ?>)' title="Edit Log"><i class="ti ti-edit"></i></button>
              <?php endif; ?>
              <?php if (hasPermission('delete_timesheets')): ?>
              <a href="hr-timesheets.php?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this timesheet log?')" title="Delete Log"><i class="ti ti-trash"></i></a>
              <?php endif; ?>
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
        Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> records
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if ($page > 1): ?>
          <a href="?page=<?= $page - 1 ?>" class="btn btn-outline-primary btn-sm"><i class="ti ti-chevron-left"></i> Previous</a>
        <?php else: ?>
          <button class="btn btn-outline-secondary btn-sm" disabled><i class="ti ti-chevron-left"></i> Previous</button>
        <?php endif; ?>

        <span class="badge bg-primary px-3 py-2">Page <?= $page ?> of <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
          <a href="?page=<?= $page + 1 ?>" class="btn btn-primary btn-sm">Next <i class="ti ti-chevron-right"></i></a>
        <?php else: ?>
          <button class="btn btn-secondary btn-sm" disabled>Next <i class="ti ti-chevron-right"></i></button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addTsModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Log Working Hours</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/timesheets/create.php" id="addTimesheetForm">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Employee *</label>
              <select name="employee_id" class="form-select" required>
                <option value="">-- Select --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['id'] ?>" <?= ($e['id'] == $user_id) ? 'selected' : '' ?>><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Work Date *</label>
              <input type="date" name="work_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Hours Worked *</label>
              <input type="number" name="hours_worked" class="form-control" step="0.5" min="0.5" max="24" required>
            </div>
            <div class="col-12">
              <label class="form-label">Task Description</label>
              <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="addTimesheetSubmitBtn">Save Log</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Timesheet Modal -->
<div class="modal fade" id="editTsModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Timesheet Log</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit_timesheet">
        <input type="hidden" name="id" id="editTsId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">Employee *</label>
              <select name="employee_id" id="editTsEmpId" class="form-select" required>
                <option value="">-- Select --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Work Date *</label>
              <input type="date" name="work_date" id="editTsDate" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Hours Worked *</label>
              <input type="number" name="hours_worked" id="editTsHours" class="form-control" step="0.5" min="0.5" max="24" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Status</label>
              <select name="status" id="editTsStatus" class="form-select">
                <option value="submitted">Submitted</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Task Description</label>
              <textarea name="description" id="editTsDesc" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Update Log</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditTsModal(ts) {
  if (!ts) return;
  document.getElementById('editTsId').value = ts.id;
  document.getElementById('editTsEmpId').value = ts.employee_id || '';
  document.getElementById('editTsDate').value = ts.work_date || '';
  document.getElementById('editTsHours').value = ts.hours_worked || 0;
  document.getElementById('editTsStatus').value = ts.status || 'submitted';
  document.getElementById('editTsDesc').value = ts.description || '';

  new bootstrap.Modal(document.getElementById('editTsModal')).show();
}

function liveFilterTimesheets(val) {
  const term = val.toLowerCase().trim();
  const rows = document.querySelectorAll('#timesheetsTable tbody tr');
  rows.forEach(r => {
    const text = r.textContent.toLowerCase();
    r.style.display = text.includes(term) ? '' : 'none';
  });
}

/* ---------- Log Time: AJAX submit (no page reload) + modern success dialog ---------- */
function tsEscapeHtml(value) {
    var d = document.createElement('div');
    d.textContent = (value === null || value === undefined) ? '' : String(value);
    return d.innerHTML;
}

function buildTimesheetRow(t, canApprove, canReject, canEdit, canDelete) {
    var tr = document.createElement('tr');
    tr.className = 'timesheet-row';
    var status = (t.status || 'submitted').toLowerCase();
    var badge = status === 'approved' ? 'success' : (status === 'rejected' ? 'danger' : 'warning');
    var desc = t.description || '';
    var descText = desc.length > 50 ? desc.substring(0, 50) : desc;
    tr.innerHTML = '<td>1</td>'
        + '<td><strong>' + tsEscapeHtml(t.emp_name || '') + '</strong></td>'
        + '<td>' + tsEscapeHtml(t.work_date_formatted || '') + '</td>'
        + '<td class="fw-bold text-primary">' + tsEscapeHtml(t.hours_formatted || '') + ' hrs</td>'
        + '<td>' + tsEscapeHtml(descText) + '</td>'
        + '<td><span class="badge bg-' + badge + '">' + tsEscapeHtml(status.charAt(0).toUpperCase() + status.slice(1)) + '</span></td>'
        + '<td class="text-end text-nowrap"></td>';

    var actions = tr.querySelector('td.text-end');
    if (status !== 'approved' && canApprove) {
        var approve = document.createElement('a');
        approve.href = 'hr-timesheets.php?action=approve&id=' + encodeURIComponent(t.id || '');
        approve.className = 'btn btn-sm btn-outline-success me-1';
        approve.title = 'Approve Log';
        approve.innerHTML = '<i class="ti ti-check"></i>';
        actions.appendChild(approve);
    }
    if (status !== 'rejected' && canReject) {
        var reject = document.createElement('a');
        reject.href = 'hr-timesheets.php?action=reject&id=' + encodeURIComponent(t.id || '');
        reject.className = 'btn btn-sm btn-outline-warning me-1';
        reject.title = 'Reject Log';
        reject.innerHTML = '<i class="ti ti-x"></i>';
        actions.appendChild(reject);
    }
    if (canEdit) {
        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary me-1';
        editBtn.title = 'Edit Log';
        editBtn.innerHTML = '<i class="ti ti-edit"></i>';
        editBtn.addEventListener('click', function () { openEditTsModal(t); });
        actions.appendChild(editBtn);
    }
    if (canDelete) {
        var del = document.createElement('a');
        del.href = 'hr-timesheets.php?action=delete&id=' + encodeURIComponent(t.id || '');
        del.className = 'btn btn-sm btn-outline-danger';
        del.title = 'Delete Log';
        del.setAttribute('data-confirm', 'Delete this timesheet log?');
        del.innerHTML = '<i class="ti ti-trash"></i>';
        actions.appendChild(del);
    }
    return tr;
}

(function () {
    var addForm = document.getElementById('addTimesheetForm');
    if (!addForm || !window.fetch) return; // progressive enhancement: plain POST otherwise

    addForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var btn = document.getElementById('addTimesheetSubmitBtn');
        var originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';
        }

        fetch(addForm.action, {
            method: 'POST',
            body: new FormData(addForm),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (response) {
            return response.text().then(function (text) {
                try { return JSON.parse(text); }
                catch (err) { throw new Error('Unexpected server response. Please try again.'); }
            });
        })
        .then(function (res) {
            if (res && res.success && res.timesheet) {
                var tbody = document.getElementById('timesheetsTableBody');
                if (tbody) {
                    var noRow = document.getElementById('noTimesheetsRow');
                    if (noRow) noRow.remove();
                    tbody.insertBefore(buildTimesheetRow(res.timesheet, res.can_approve, res.can_reject, res.can_edit, res.can_delete), tbody.children[0] || null);
                    tbody.querySelectorAll('tr.timesheet-row').forEach(function (row, idx) {
                        var firstCell = row.querySelector('td');
                        if (firstCell) firstCell.textContent = idx + 1;
                    });
                }
                if (res.stats) {
                    var elHours = document.getElementById('statTotalHours');
                    if (elHours && res.stats.total_hours_formatted) elHours.textContent = res.stats.total_hours_formatted;
                }

                var modalEl = document.getElementById('addTsModal');
                if (window.bootstrap && modalEl) {
                    var instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) instance.hide();
                }
                addForm.reset();

                if (window.AppAlert) {
                    AppAlert.success(res.message || 'Working hours logged and saved successfully!', 'Success');
                }
            } else {
                var message = (res && res.message) || 'Could not save timesheet log. Please try again.';
                if (window.AppAlert) { AppAlert.error(message); } else { alert(message); }
            }
        })
        .catch(function (err) {
            var message = (err && err.message) ? err.message : 'Network error. Please check your connection and try again.';
            if (window.AppAlert) { AppAlert.error(message); } else { alert(message); }
        })
        .finally(function () {
            if (btn) { btn.disabled = false; btn.innerHTML = originalBtnHtml; }
        });
    });
})();
</script>

<?php include_once 'inc/footer.php'; ?>
