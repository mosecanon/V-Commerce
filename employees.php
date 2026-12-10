<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_employees');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Employees Directory</h4>
        <h6>Manage Staff, Departments &amp; Payroll Details</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">HR</a></li><li class="breadcrumb-item active">Employees</li>
          </ol>
        </nav>
      </div>
    </div>
<?php
$msg = '';
$error = '';

$hrCheck = EntitlementService::canUseHR($tenant_id, true);
if (!$hrCheck['allowed'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = $hrCheck['message'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_employee') {
    requirePermission('edit_employees');
    $emp_id = (int)($_POST['id'] ?? 0);
    $name   = trim($_POST['name'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $dept   = trim($_POST['department'] ?? '');
    $pos    = trim($_POST['position'] ?? '');
    $date_hired = !empty($_POST['date_hired']) ? $_POST['date_hired'] : null;
    $salary = (float)($_POST['salary'] ?? 0);
    $status = trim($_POST['status'] ?? 'active');

    if (empty($name) || empty($phone)) {
        $error = "Name and Phone Number are required fields.";
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE employees 
                SET name = ?, phone = ?, email = ?, department = ?, position = ?, date_hired = ?, salary = ?, status = ?
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$name, $phone, $email, $dept, $pos, $date_hired, $salary, $status, $emp_id, $tenant_id]);
            $msg = "Employee information updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating employee: " . $e->getMessage();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_employees');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM employees WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $msg = "Employee record deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting employee: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

try {
    $sql = "SELECT * FROM employees WHERE tenant_id = ?";
    $params = [$tenant_id];
    if ($search !== '') {
        $sql .= " AND (name LIKE ? OR employee_code LIKE ? OR email LIKE ? OR phone LIKE ? OR department LIKE ? OR position LIKE ?)";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $employees = [];
}

$next_emp_code = 'EMP-' . str_pad((count($employees) + 1), 4, '0', STR_PAD_LEFT);

// Stats
$total_emp = count($employees);
$active_emp = count(array_filter($employees, fn($e) => ($e['status'] ?? 'active') === 'active'));
$departments = count(array_unique(array_filter(array_column($employees, 'department'))));

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = $total_emp;
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_employees = array_slice($employees, $offset, $per_page);
?>

<?php if (!$hrCheck['allowed']): ?>
<div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm border-0" role="alert" style="border-radius: 12px; border-left: 5px solid #f59e0b !important; background: #fffbeb;">
  <div class="d-flex align-items-center">
    <i class="ti ti-lock fs-24 text-warning me-3 flex-shrink-0"></i>
    <div>
      <h6 class="mb-1 fw-bold text-dark">HR Access Period Ended</h6>
      <p class="mb-0 text-muted fs-13">Your introductory HR access period has ended. Upgrade your V-Commerce plan to continue adding employees and managing payroll.</p>
    </div>
  </div>
  <a href="<?= url('subscription') ?>" class="btn btn-warning text-dark fw-bold btn-sm px-3 shadow-sm"><i class="ti ti-crown me-1"></i>Upgrade Plan</a>
</div>
<?php elseif (!empty($hrCheck['trial_status']['is_trial'])): ?>
  <?php if (!empty($hrCheck['trial_status']['just_activated'])): ?>
  <div class="alert alert-info alert-dismissible fade show p-3 mb-3 border-0 shadow-sm" style="border-radius: 12px; background: #eff6ff;">
    <i class="ti ti-sparkles me-2 text-primary"></i><strong>HR trial started!</strong> You have <?= (int)($hrCheck['limit'] ?? (class_exists('EntitlementService') ? EntitlementService::getTrialDays() : 30)) ?> days of introductory access to explore full HR capabilities.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php else: ?>
  <div class="alert alert-light border d-flex align-items-center justify-content-between p-2 px-3 mb-3" style="border-radius: 10px;">
    <span class="fs-13 text-secondary"><i class="ti ti-clock me-1 text-primary"></i>HR Introductory Trial: <strong><?= $hrCheck['remaining'] ?> days remaining</strong></span>
    <a href="<?= url('subscription') ?>" class="btn btn-outline-primary btn-sm py-1 fs-12">Upgrade Plan</a>
  </div>
  <?php endif; ?>
<?php endif; ?>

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
  <i class="ti ti-check-circle me-2"></i> Employee record added and saved successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-primary fw-bolder" id="statTotalEmp" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($total_emp) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Employees</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-success fw-bolder" id="statActiveEmp" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($active_emp) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Active Staff</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-info fw-bolder" id="statDeptCount" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($departments) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Active Departments</small>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold">All Employees</h5>
    <div class="d-flex align-items-center flex-wrap gap-2">
      <!-- Search Input -->
      <form method="GET" class="d-flex align-items-center">
        <div class="input-group input-group-sm" style="width: 250px;">
          <input type="text" name="search" id="empSearchInput" class="form-control" placeholder="Search name, phone, dept..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterEmployees(this.value)">
          <?php if (!empty($search)): ?>
            <a href="employees.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
          <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
        </div>
      </form>

      <?php if (hasPermission('export_employees')): ?>
      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('employeesTable', 'employees_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('employeesTable', 'employees_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php endif; ?>
      <?php if (hasPermission('create_employees')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmpModal">
        <i class="ti ti-plus me-1"></i> Add Employee
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="employeesTable">
        <thead class="table-light">
          <tr><th>#</th><th>Code</th><th>Name</th><th>Department</th><th>Position</th><th>Email</th><th>Phone</th><th>Salary</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody id="employeesTableBody">
          <?php if (empty($paged_employees)): ?>
          <tr id="noEmpRow"><td colspan="10" class="text-center text-muted py-5">No employees registered yet.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_employees as $i => $e): ?>
          <tr class="emp-row">
            <td><?= $offset + $i + 1 ?></td>
            <td><span class="badge bg-light text-dark border fw-bold"><?= htmlspecialchars((string)($e['employee_code'] ?? '')) ?></span></td>
            <td><strong><?= htmlspecialchars((string)($e['name'] ?? '')) ?></strong></td>
            <td><?= htmlspecialchars((string)($e['department'] ?? 'General')) ?></td>
            <td><?= htmlspecialchars((string)($e['position'] ?? 'Staff')) ?></td>
            <td><?= htmlspecialchars((string)($e['email'] ?? '—')) ?></td>
            <td><span class="text-dark fw-bold"><?= htmlspecialchars((string)($e['phone'] ?? '—')) ?></span></td>
            <td><?= format_currency($e['salary'] ?? 0) ?></td>
            <td><span class="badge bg-<?= ($e['status'] ?? 'active') == 'active' ? 'success' : 'secondary' ?>"><?= ucfirst((string)($e['status'] ?? 'active')) ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if (hasPermission('edit_employees')): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditEmpModal(<?= json_encode($e, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                  <i class="ti ti-edit"></i>
                </button>
                <?php endif; ?>
                <?php if (hasPermission('delete_employees')): ?>
                <a href="employees.php?action=delete&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete employee <?= htmlspecialchars($e['name']) ?>?')">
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
        Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> employees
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

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmpModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/employees/create.php" id="addEmployeeForm">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-bold">Employee Code * <small class="text-muted">(Auto / Custom)</small></label>
              <input type="text" name="employee_code" class="form-control" value="<?= htmlspecialchars($next_emp_code) ?>" required>
            </div>
            <div class="col-md-8">
              <label class="form-label fw-bold">Full Name *</label>
              <input type="text" name="name" class="form-control" required placeholder="John Doe">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control" placeholder="employee@company.com">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Phone Number * <small class="text-danger">(Compulsory)</small></label>
              <input type="text" name="phone" class="form-control" required placeholder="+254 700 000 000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <input type="text" name="department" class="form-control" placeholder="e.g. Sales, Accounting, IT">
            </div>
            <div class="col-md-6">
              <label class="form-label">Position / Job Title</label>
              <input type="text" name="position" class="form-control" placeholder="e.g. Cashier, Accountant, Manager">
            </div>
            <div class="col-md-6">
              <label class="form-label">Date Hired</label>
              <input type="date" name="date_hired" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Monthly Base Salary</label>
              <input type="number" name="salary" class="form-control" step="0.01" value="0.00">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="addEmployeeSubmitBtn"><i class="ti ti-check me-1"></i> Save Employee</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Employee Modal -->
<div class="modal fade" id="editEmpModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Employee Information</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="employees.php">
        <input type="hidden" name="action" value="edit_employee">
        <input type="hidden" name="id" id="edit_emp_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-bold">Employee Code</label>
              <input type="text" id="edit_emp_code" class="form-control bg-light" readonly>
            </div>
            <div class="col-md-8">
              <label class="form-label fw-bold">Full Name *</label>
              <input type="text" name="name" id="edit_emp_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" id="edit_emp_email" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Phone Number *</label>
              <input type="text" name="phone" id="edit_emp_phone" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <input type="text" name="department" id="edit_emp_dept" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Position / Job Title</label>
              <input type="text" name="position" id="edit_emp_pos" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Date Hired</label>
              <input type="date" name="date_hired" id="edit_emp_date_hired" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Monthly Base Salary</label>
              <input type="number" name="salary" id="edit_emp_salary" class="form-control" step="0.01">
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select name="status" id="edit_emp_status" class="form-select">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="terminated">Terminated</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditEmpModal(emp) {
    document.getElementById('edit_emp_id').value = emp.id || '';
    document.getElementById('edit_emp_code').value = emp.employee_code || '';
    document.getElementById('edit_emp_name').value = emp.name || '';
    document.getElementById('edit_emp_email').value = emp.email || '';
    document.getElementById('edit_emp_phone').value = emp.phone || '';
    document.getElementById('edit_emp_dept').value = emp.department || '';
    document.getElementById('edit_emp_pos').value = emp.position || '';
    document.getElementById('edit_emp_date_hired').value = emp.date_hired || '';
    document.getElementById('edit_emp_salary').value = emp.salary || '0.00';
    document.getElementById('edit_emp_status').value = emp.status || 'active';
    
    var modal = new bootstrap.Modal(document.getElementById('editEmpModal'));
    modal.show();
}

function liveFilterEmployees(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#employeesTable tbody tr.emp-row');
    rows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        if (text.indexOf(filter) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

/* ---------- Add Employee: AJAX submit (no page reload) + modern success dialog ---------- */
function empEscapeHtml(value) {
    var d = document.createElement('div');
    d.textContent = (value === null || value === undefined) ? '' : String(value);
    return d.innerHTML;
}

function buildEmployeeRow(emp, canEdit, canDelete) {
    var tr = document.createElement('tr');
    tr.className = 'emp-row';
    var status = emp.status || 'active';
    var salaryText = emp.salary_formatted !== undefined && emp.salary_formatted !== null ? emp.salary_formatted : emp.salary;
    tr.innerHTML = '<td>1</td>'
        + '<td><span class="badge bg-light text-dark border fw-bold">' + empEscapeHtml(emp.employee_code || '') + '</span></td>'
        + '<td><strong>' + empEscapeHtml(emp.name || '') + '</strong></td>'
        + '<td>' + empEscapeHtml(emp.department || 'General') + '</td>'
        + '<td>' + empEscapeHtml(emp.position || 'Staff') + '</td>'
        + '<td>' + empEscapeHtml(emp.email || '—') + '</td>'
        + '<td><span class="text-dark fw-bold">' + empEscapeHtml(emp.phone || '—') + '</span></td>'
        + '<td>' + empEscapeHtml(salaryText) + '</td>'
        + '<td><span class="badge bg-' + (status === 'active' ? 'success' : 'secondary') + '">' + empEscapeHtml(status.charAt(0).toUpperCase() + status.slice(1)) + '</span></td>'
        + '<td class="text-end"><div class="d-inline-flex gap-1"></div></td>';

    var wrap = tr.querySelector('.d-inline-flex');
    if (canEdit) {
        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary';
        editBtn.title = 'Edit';
        editBtn.innerHTML = '<i class="ti ti-edit"></i>';
        editBtn.addEventListener('click', function () { openEditEmpModal(emp); });
        wrap.appendChild(editBtn);
    }
    if (canDelete) {
        var del = document.createElement('a');
        del.href = 'employees.php?action=delete&id=' + encodeURIComponent(emp.id || '');
        del.className = 'btn btn-sm btn-outline-danger';
        del.title = 'Delete';
        del.setAttribute('data-confirm', 'Are you sure you want to delete employee ' + (emp.name || '') + '?');
        del.innerHTML = '<i class="ti ti-trash"></i>';
        wrap.appendChild(del);
    }
    return tr;
}

(function () {
    var addForm = document.getElementById('addEmployeeForm');
    if (!addForm || !window.fetch) return; // progressive enhancement: plain POST otherwise

    addForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var btn = document.getElementById('addEmployeeSubmitBtn');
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
            if (res && res.success && res.employee) {
                // Update the table in place — no page reload.
                var tbody = document.getElementById('employeesTableBody');
                if (tbody) {
                    var noRow = document.getElementById('noEmpRow');
                    if (noRow) noRow.remove();
                    tbody.insertBefore(buildEmployeeRow(res.employee, res.can_edit, res.can_delete), tbody.firstChild);
                    tbody.querySelectorAll('tr.emp-row').forEach(function (row, idx) {
                        var firstCell = row.querySelector('td');
                        if (firstCell) firstCell.textContent = idx + 1;
                    });
                }
                if (res.stats) {
                    var elTotal = document.getElementById('statTotalEmp');
                    var elActive = document.getElementById('statActiveEmp');
                    var elDept = document.getElementById('statDeptCount');
                    if (elTotal) elTotal.textContent = Number(res.stats.total || 0).toLocaleString();
                    if (elActive) elActive.textContent = Number(res.stats.active || 0).toLocaleString();
                    if (elDept) elDept.textContent = Number(res.stats.departments || 0).toLocaleString();
                }

                // Close modal and reset for the next entry (with the next employee code).
                var modalEl = document.getElementById('addEmpModal');
                if (window.bootstrap && modalEl) {
                    var instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) instance.hide();
                }
                addForm.reset();
                var codeInput = addForm.querySelector('[name="employee_code"]');
                if (codeInput && res.next_employee_code) codeInput.value = res.next_employee_code;

                if (window.AppAlert) {
                    AppAlert.success(res.message || 'Employee added successfully!', 'Success');
                }
            } else {
                var message = (res && res.message) || 'Could not add employee. Please try again.';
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

  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
