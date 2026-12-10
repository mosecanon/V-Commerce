<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_leaves');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Handle Actions: approve, reject, delete, update (BEFORE navigation output to prevent headers-sent issues)
$action = $_GET['action'] ?? '';
$action_id = (int)($_GET['id'] ?? 0);
if ($action_id > 0 && in_array($action, ['approve', 'reject', 'delete'])) {
    try {
        if ($action === 'approve') {
            requirePermission('approve_leaves');
            $stmt = $pdo->prepare("UPDATE leaves SET status = 'approved', approved_by = ? WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$user_id, $action_id, $tenant_id]);
            header("Location: hr-leaves.php?updated=approved");
            echo "<script>window.location.href='hr-leaves.php?updated=approved';</script>";
            exit;
        } elseif ($action === 'reject') {
            requirePermission('reject_leaves');
            $stmt = $pdo->prepare("UPDATE leaves SET status = 'rejected', approved_by = ? WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$user_id, $action_id, $tenant_id]);
            header("Location: hr-leaves.php?updated=rejected");
            echo "<script>window.location.href='hr-leaves.php?updated=rejected';</script>";
            exit;
        } elseif ($action === 'delete') {
            requirePermission('delete_leaves');
            $pdo->prepare("DELETE FROM leaves WHERE id = ? AND tenant_id = ?")->execute([$action_id, $tenant_id]);
            header("Location: hr-leaves.php?deleted=1");
            echo "<script>window.location.href='hr-leaves.php?deleted=1';</script>";
            exit;
        }
    } catch(Exception $e) {
        error_log("hr-leaves action error: " . $e->getMessage());
        header("Location: hr-leaves.php?error=" . urlencode($e->getMessage()));
        echo "<script>window.location.href='hr-leaves.php?error=" . urlencode($e->getMessage()) . "';</script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_leave') {
    requirePermission('edit_leaves');
    $edit_id = (int)($_POST['id'] ?? 0);
    $l_type = trim($_POST['leave_type'] ?? 'Annual Leave');
    $s_date = $_POST['start_date'] ?? date('Y-m-d');
    $e_date = $_POST['end_date'] ?? date('Y-m-d');
    $days = max(1, (int)($_POST['days'] ?? 1));
    $reason = trim($_POST['reason'] ?? '');
    $l_status = in_array($_POST['status'] ?? '', ['pending', 'approved', 'rejected']) ? $_POST['status'] : 'pending';

    try {
        $pdo->prepare("UPDATE leaves SET leave_type = ?, start_date = ?, end_date = ?, days = ?, reason = ?, status = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$l_type, $s_date, $e_date, $days, $reason, $l_status, $edit_id, $tenant_id]);
        header("Location: hr-leaves.php?updated=1");
        echo "<script>window.location.href='hr-leaves.php?updated=1';</script>";
        exit;
    } catch(Exception $e) {
        error_log("hr-leaves edit error: " . $e->getMessage());
        header("Location: hr-leaves.php?error=" . urlencode($e->getMessage()));
        echo "<script>window.location.href='hr-leaves.php?error=" . urlencode($e->getMessage()) . "';</script>";
        exit;
    }
}

include_once 'inc/navigation.php';
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Leave Management</h4>
        <h6>Manage Leave Management</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">HR</a></li><li class="breadcrumb-item active">Leaves</li>
          </ol>
        </nav>
      </div>
    </div>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'approved'): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i><strong>Approved!</strong> Leave request has been approved successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['updated']) && $_GET['updated'] === 'rejected'): ?>
      <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="ti ti-alert-triangle me-2"></i><strong>Rejected:</strong> Leave request has been marked as rejected.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['updated'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i>Leave request updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['deleted'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="ti ti-trash me-2"></i>Leave request deleted successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['created'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-circle-check me-2"></i>Leave request submitted successfully.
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
    $where = ["l.tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($search)) {
        $where[] = "(e.name LIKE ? OR l.leave_type LIKE ? OR l.status LIKE ? OR l.reason LIKE ?)";
        $sTerm = "%$search%";
        $params[] = $sTerm;
        $params[] = $sTerm;
        $params[] = $sTerm;
        $params[] = $sTerm;
    }

    $whereSql = implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT l.*, e.name AS emp_name
        FROM leaves l
        LEFT JOIN employees e ON l.employee_id = e.id
        WHERE $whereSql
        ORDER BY l.created_at DESC
    ");
    $stmt->execute($params);
    $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $leaves = [];
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS leaves (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT DEFAULT 0,
            employee_id INT NOT NULL,
            leave_type VARCHAR(50) DEFAULT 'Annual',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            days INT DEFAULT 1,
            reason TEXT,
            status VARCHAR(20) DEFAULT 'pending',
            approved_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (Exception $e2) {}
}
$status_colors = ['pending'=>'warning','approved'=>'success','rejected'=>'danger'];
try {
    $emp_stmt = $pdo->prepare("SELECT id, name FROM employees WHERE tenant_id = ? AND status = 'active'");
    $emp_stmt->execute([$tenant_id]);
    $emp_list = $emp_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $emp_list = []; }

// Stats
$pending_leaves  = count(array_filter($leaves, fn($l) => ($l['status'] ?? '') === 'pending'));
$approved_leaves = count(array_filter($leaves, fn($l) => ($l['status'] ?? '') === 'approved'));
$total_leaves    = count($leaves);

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = $total_leaves;
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_leaves = array_slice($leaves, $offset, $per_page);
?>

<?php if (isset($_GET['created'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Leave request submitted successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php elseif (isset($_GET['updated'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Leave request <?= htmlspecialchars($_GET['updated']) ?> successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php elseif (isset($_GET['deleted'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <i class="ti ti-check-circle me-2"></i> Leave record deleted successfully.
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-warning fw-bolder" id="statPendingLeaves" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($pending_leaves) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Pending Approval</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-success fw-bolder" id="statApprovedLeaves" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($approved_leaves) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Approved Leaves</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-primary fw-bolder" id="statTotalLeaves" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($total_leaves) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Requests</small>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <h5 class="mb-0 fw-bold">Leave Requests</h5>
      <div class="search-input position-relative" style="min-width: 250px;">
        <form method="GET" class="d-flex align-items-center mb-0">
          <input type="text" name="search" id="leaveSearchInput" class="form-control form-control-sm pe-4" placeholder="Search employee, leave type..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterLeaves(this.value)">
          <?php if (!empty($search)): ?>
            <a href="hr-leaves.php" class="btn btn-sm btn-link text-muted position-absolute end-0 me-1" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
        </form>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if (hasPermission('export_leaves')): ?>
      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('leavesTable', 'leave_requests.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('leavesTable', 'leave_requests')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php endif; ?>
      <?php if (hasPermission('create_leaves')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLeaveModal">
        <i class="ti ti-plus me-1"></i> Request Leave
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="leavesTable">
        <thead class="table-light">
          <tr><th>#</th><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th class="text-end" style="min-width: 140px;">Actions</th></tr>
        </thead>
        <tbody id="leavesTableBody">
          <?php if (empty($paged_leaves)): ?>
          <tr id="noLeavesRow"><td colspan="9" class="text-center text-muted py-5">No leave requests found.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_leaves as $i => $l): ?>
          <tr>
            <td><?= $offset + $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($l['emp_name'] ?? '') ?></strong></td>
            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($l['leave_type'] ?? '') ?></span></td>
            <td><?= isset($l['start_date']) ? date('d M Y', strtotime($l['start_date'])) : '' ?></td>
            <td><?= isset($l['end_date']) ? date('d M Y', strtotime($l['end_date'])) : '' ?></td>
            <td class="fw-bold"><?= $l['days'] ?? 1 ?> days</td>
            <td><?= htmlspecialchars(substr($l['reason'] ?? '', 0, 40)) ?><?= strlen($l['reason'] ?? '') > 40 ? '...' : '' ?></td>
            <?php $lStatus = strtolower(trim($l['status'] ?? 'pending')); ?>
            <td><span class="badge bg-<?= $status_colors[$lStatus] ?? 'secondary' ?>"><?= ucfirst($lStatus) ?></span></td>
            <td class="text-end text-nowrap">
              <?php if ($lStatus === 'pending'): ?>
                <?php if (hasPermission('approve_leaves')): ?>
                <a href="hr-leaves.php?action=approve&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-success me-1" title="Approve Leave"><i class="ti ti-check"></i></a>
                <?php endif; ?>
                <?php if (hasPermission('reject_leaves')): ?>
                <a href="hr-leaves.php?action=reject&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Reject Leave"><i class="ti ti-x"></i></a>
                <?php endif; ?>
              <?php endif; ?>
              <?php if (hasPermission('edit_leaves')): ?>
              <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick='openEditLeaveModal(<?= json_encode($l) ?>)' title="Edit Leave"><i class="ti ti-edit"></i></button>
              <?php endif; ?>
              <?php if (hasPermission('delete_leaves')): ?>
              <a href="hr-leaves.php?action=delete&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this leave request?')" title="Delete Leave"><i class="ti ti-trash"></i></a>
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
<div class="modal fade" id="addLeaveModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Request Leave</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/leaves/create.php" id="addLeaveForm">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Employee *</label>
              <select name="employee_id" class="form-select" required>
                <option value="">-- Select --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Leave Type</label>
              <select name="leave_type" class="form-select">
                <option>Annual</option><option>Sick</option><option>Maternity</option>
                <option>Paternity</option><option>Unpaid</option><option>Emergency</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Days Requested</label>
              <input type="number" name="days" class="form-control" min="1" value="1">
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date *</label>
              <input type="date" name="start_date" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">End Date *</label>
              <input type="date" name="end_date" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Reason</label>
              <textarea name="reason" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="addLeaveSubmitBtn">Submit Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Leave Modal -->
<div class="modal fade" id="editLeaveModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Leave Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit_leave">
        <input type="hidden" name="id" id="editLeaveId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-bold">Employee</label>
              <input type="text" id="editLeaveEmpName" class="form-control" disabled readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Leave Type</label>
              <select name="leave_type" id="editLeaveType" class="form-select">
                <option value="Annual">Annual</option>
                <option value="Sick">Sick</option>
                <option value="Maternity">Maternity</option>
                <option value="Paternity">Paternity</option>
                <option value="Unpaid">Unpaid</option>
                <option value="Emergency">Emergency</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Days</label>
              <input type="number" name="days" id="editLeaveDays" class="form-control" min="1" value="1">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Start Date</label>
              <input type="date" name="start_date" id="editLeaveStart" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">End Date</label>
              <input type="date" name="end_date" id="editLeaveEnd" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Status</label>
              <select name="status" id="editLeaveStatus" class="form-select">
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Reason</label>
              <textarea name="reason" id="editLeaveReason" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Update Leave</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditLeaveModal(leave) {
  if (!leave) return;
  document.getElementById('editLeaveId').value = leave.id;
  document.getElementById('editLeaveEmpName').value = leave.emp_name || 'Staff';
  document.getElementById('editLeaveType').value = leave.leave_type || 'Annual';
  document.getElementById('editLeaveDays').value = leave.days || 1;
  document.getElementById('editLeaveStart').value = leave.start_date || '';
  document.getElementById('editLeaveEnd').value = leave.end_date || '';
  document.getElementById('editLeaveStatus').value = leave.status || 'pending';
  document.getElementById('editLeaveReason').value = leave.reason || '';

  new bootstrap.Modal(document.getElementById('editLeaveModal')).show();
}

function liveFilterLeaves(val) {
  const term = val.toLowerCase().trim();
  const rows = document.querySelectorAll('#leavesTable tbody tr');
  rows.forEach(r => {
    const text = r.textContent.toLowerCase();
    r.style.display = text.includes(term) ? '' : 'none';
  });
}

/* ---------- Request Leave: AJAX submit (no page reload) + modern success dialog ---------- */
function leaveEscapeHtml(value) {
    var d = document.createElement('div');
    d.textContent = (value === null || value === undefined) ? '' : String(value);
    return d.innerHTML;
}

function buildLeaveRow(l, canApprove, canReject, canEdit, canDelete) {
    var tr = document.createElement('tr');
    tr.className = 'leave-row';
    var status = (l.status || 'pending').toLowerCase();
    var badge = status === 'approved' ? 'success' : (status === 'rejected' ? 'danger' : 'warning');
    var reason = l.reason || '';
    var reasonText = reason.length > 40 ? reason.substring(0, 40) + '...' : reason;
    tr.innerHTML = '<td>1</td>'
        + '<td><strong>' + leaveEscapeHtml(l.emp_name || '') + '</strong></td>'
        + '<td><span class="badge bg-light text-dark border">' + leaveEscapeHtml(l.leave_type || '') + '</span></td>'
        + '<td>' + leaveEscapeHtml(l.start_date_formatted || '') + '</td>'
        + '<td>' + leaveEscapeHtml(l.end_date_formatted || '') + '</td>'
        + '<td class="fw-bold">' + leaveEscapeHtml(l.days || 1) + ' days</td>'
        + '<td>' + leaveEscapeHtml(reasonText) + '</td>'
        + '<td><span class="badge bg-' + badge + '">' + leaveEscapeHtml(status.charAt(0).toUpperCase() + status.slice(1)) + '</span></td>'
        + '<td class="text-end text-nowrap"></td>';

    var actions = tr.querySelector('td.text-end');
    if (status === 'pending' && canApprove) {
        var approve = document.createElement('a');
        approve.href = 'hr-leaves.php?action=approve&id=' + encodeURIComponent(l.id || '');
        approve.className = 'btn btn-sm btn-outline-success me-1';
        approve.title = 'Approve Leave';
        approve.innerHTML = '<i class="ti ti-check"></i>';
        actions.appendChild(approve);
    }
    if (status === 'pending' && canReject) {
        var reject = document.createElement('a');
        reject.href = 'hr-leaves.php?action=reject&id=' + encodeURIComponent(l.id || '');
        reject.className = 'btn btn-sm btn-outline-warning me-1';
        reject.title = 'Reject Leave';
        reject.innerHTML = '<i class="ti ti-x"></i>';
        actions.appendChild(reject);
    }
    if (canEdit) {
        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary me-1';
        editBtn.title = 'Edit Leave';
        editBtn.innerHTML = '<i class="ti ti-edit"></i>';
        editBtn.addEventListener('click', function () { openEditLeaveModal(l); });
        actions.appendChild(editBtn);
    }
    if (canDelete) {
        var del = document.createElement('a');
        del.href = 'hr-leaves.php?action=delete&id=' + encodeURIComponent(l.id || '');
        del.className = 'btn btn-sm btn-outline-danger';
        del.title = 'Delete Leave';
        del.setAttribute('data-confirm', 'Are you sure you want to delete this leave request?');
        del.innerHTML = '<i class="ti ti-trash"></i>';
        actions.appendChild(del);
    }
    return tr;
}

(function () {
    var addForm = document.getElementById('addLeaveForm');
    if (!addForm || !window.fetch) return; // progressive enhancement: plain POST otherwise

    addForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var btn = document.getElementById('addLeaveSubmitBtn');
        var originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Submitting...';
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
            if (res && res.success && res.leave) {
                var tbody = document.getElementById('leavesTableBody');
                if (tbody) {
                    var noRow = document.getElementById('noLeavesRow');
                    if (noRow) noRow.remove();
                    tbody.insertBefore(buildLeaveRow(res.leave, res.can_approve, res.can_reject, res.can_edit, res.can_delete), tbody.children[0] || null);
                    tbody.querySelectorAll('tr.leave-row').forEach(function (row, idx) {
                        var firstCell = row.querySelector('td');
                        if (firstCell) firstCell.textContent = idx + 1;
                    });
                }
                if (res.stats) {
                    var elPending = document.getElementById('statPendingLeaves');
                    var elApproved = document.getElementById('statApprovedLeaves');
                    var elTotal = document.getElementById('statTotalLeaves');
                    if (elPending) elPending.textContent = Number(res.stats.pending || 0).toLocaleString();
                    if (elApproved) elApproved.textContent = Number(res.stats.approved || 0).toLocaleString();
                    if (elTotal) elTotal.textContent = Number(res.stats.total || 0).toLocaleString();
                }

                var modalEl = document.getElementById('addLeaveModal');
                if (window.bootstrap && modalEl) {
                    var instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) instance.hide();
                }
                addForm.reset();

                if (window.AppAlert) {
                    AppAlert.success(res.message || 'Leave request submitted successfully!', 'Success');
                }
            } else {
                var message = (res && res.message) || 'Could not submit leave request. Please try again.';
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
