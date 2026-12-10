<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_salaries');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Payroll & Salaries</h4>
        <h6>Manage Payroll & Salaries</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">HR</a></li><li class="breadcrumb-item active">Salaries</li>
          </ol>
        </nav>
      </div>
    </div>
<?php
$msg = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_salary') {
    requirePermission('edit_salaries');
    $sal_id = (int)($_POST['id'] ?? 0);
    $emp_id = (int)($_POST['employee_id'] ?? 0);
    $base   = (float)($_POST['base_salary'] ?? 0);
    $allow  = (float)($_POST['allowances'] ?? 0);
    $deduct = (float)($_POST['deductions'] ?? 0);
    $net    = $base + $allow - $deduct;
    $pay_date = trim($_POST['pay_date'] ?? date('Y-m-d'));
    $pay_month = trim($_POST['pay_month'] ?? date('F Y'));
    $status = trim($_POST['status'] ?? 'pending');
    $notes = trim($_POST['notes'] ?? '');

    try {
        $uStmt = $pdo->prepare("
            UPDATE salaries 
            SET employee_id = ?, base_salary = ?, allowances = ?, deductions = ?, net_salary = ?, pay_date = ?, pay_month = ?, status = ?, notes = ?, updated_at = NOW()
            WHERE id = ? AND tenant_id = ?
        ");
        $uStmt->execute([$emp_id, $base, $allow, $deduct, $net, $pay_date, $pay_month, $status, $notes, $sal_id, $tenant_id]);
        $msg = "Salary record #$sal_id updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating salary: " . $e->getMessage();
    }
}

if (isset($_GET['action'])) {
    $action_id = (int)($_GET['id'] ?? 0);
    if ($_GET['action'] === 'pay' && $action_id > 0) {
        requirePermission('edit_salaries');
        try {
            $pdo->prepare("UPDATE salaries SET status = 'paid', updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$action_id, $tenant_id]);
            // Also fetch to log to transactions
            $salRow = $pdo->prepare("SELECT * FROM salaries WHERE id = ? AND tenant_id = ?");
            $salRow->execute([$action_id, $tenant_id]);
            $salData = $salRow->fetch(PDO::FETCH_ASSOC);
            if ($salData) {
                try {
                    $catRow = $pdo->prepare("SELECT id FROM transaction_categories WHERE name='Payroll' AND tenant_id = ? LIMIT 1");
                    $catRow->execute([$tenant_id]);
                    $cat_id = $catRow->fetchColumn() ?: null;
                    $pdo->prepare("INSERT INTO transactions (tenant_id, category_id, reference_no, description, debit, credit, payment_method, date, created_by) VALUES (?,?,?,?,0,?,?,NOW(),?)")
                        ->execute([$tenant_id, $cat_id, 'SAL-'.strtoupper(uniqid()), 'Salary Paid: '.($salData['pay_month'] ?? ''), (float)$salData['net_salary'], 'Bank Transfer', $user_id]);
                } catch(Exception $le) {}
            }
            $msg = "Salary marked as paid successfully!";
        } catch (Exception $e) {
            $error = "Error updating status: " . $e->getMessage();
        }
    } elseif ($_GET['action'] === 'delete' && $action_id > 0) {
        requirePermission('delete_salaries');
        try {
            $pdo->prepare("DELETE FROM salaries WHERE id = ? AND tenant_id = ?")->execute([$action_id, $tenant_id]);
            $msg = "Salary record deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting record: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

try {
    $sql = "
        SELECT s.*, e.name AS emp_name, e.department
        FROM salaries s
        LEFT JOIN employees e ON s.employee_id = e.id
        WHERE s.tenant_id = ?
    ";
    $params = [$tenant_id];
    if ($search !== '') {
        $sql .= " AND (e.name LIKE ? OR s.pay_month LIKE ? OR s.status LIKE ? OR e.department LIKE ?)";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    $sql .= " ORDER BY s.pay_date DESC, e.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $salaries = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $salaries = [];
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS salaries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT DEFAULT 0,
            employee_id INT NOT NULL,
            base_salary DECIMAL(15,2) DEFAULT 0,
            allowances DECIMAL(15,2) DEFAULT 0,
            deductions DECIMAL(15,2) DEFAULT 0,
            net_salary DECIMAL(15,2) DEFAULT 0,
            pay_date DATE,
            pay_month VARCHAR(20),
            status VARCHAR(20) DEFAULT 'pending',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (Exception $e2) {}
}
$total_payroll = array_sum(array_column($salaries, 'net_salary'));

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = count($salaries);
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_salaries = array_slice($salaries, $offset, $per_page);

// Get employees for modal
try {
    $emp_stmt = $pdo->prepare("SELECT id, name, salary AS base_salary FROM employees WHERE tenant_id = ? AND status = 'active'");
    $emp_stmt->execute([$tenant_id]);
    $emp_list = $emp_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $emp_list = []; }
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
  <i class="ti ti-check-circle me-2"></i> Salary processed and recorded successfully!
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <div class="text-primary fw-bolder" id="statTotalPayroll" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($total_payroll) ?></div>
        <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Payroll Disbursed</small>
      </div>
    </div>
  </div>
</div>
<div class="card shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold">Salary Records</h5>
    <div class="d-flex align-items-center flex-wrap gap-2">
      <!-- Search Input -->
      <form method="GET" class="d-flex align-items-center">
        <div class="input-group input-group-sm" style="width: 250px;">
          <input type="text" name="search" id="salarySearchInput" class="form-control" placeholder="Search employee, month..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterSalaries(this.value)">
          <?php if (!empty($search)): ?>
            <a href="hr-salaries.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
          <?php endif; ?>
          <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
        </div>
      </form>

      <?php if (hasPermission('export_salaries')): ?>
      <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
          <i class="ti ti-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('salariesTable', 'salaries_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
          <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('salariesTable', 'salaries_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
        </ul>
      </div>
      <?php endif; ?>
      <?php if (hasPermission('create_salaries')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSalModal">
        <i class="ti ti-plus me-1"></i> Process Salary
      </button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 table-custom-data" id="salariesTable">
        <thead class="table-light">
          <tr><th>#</th><th>Employee</th><th>Department</th><th>Pay Month</th><th>Base</th><th>Allowances</th><th>Deductions</th><th>Net Salary</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody id="salariesTableBody">
          <?php if (empty($paged_salaries)): ?>
          <tr id="noSalariesRow"><td colspan="10" class="text-center text-muted py-5">No salary records found.</td></tr>
          <?php else: ?>
          <?php foreach ($paged_salaries as $i => $s): ?>
          <tr class="salary-row">
            <td><?= $offset + $i + 1 ?></td>
            <td class="sal-emp"><strong><?= htmlspecialchars($s['emp_name'] ?? 'N/A') ?></strong></td>
            <td class="sal-dept"><?= htmlspecialchars($s['department'] ?? 'General') ?></td>
            <td class="sal-month"><?= htmlspecialchars($s['pay_month'] ?? '') ?></td>
            <td><?= format_currency($s['base_salary'] ?? 0) ?></td>
            <td class="text-success">+<?= format_currency($s['allowances'] ?? 0) ?></td>
            <td class="text-danger">-<?= format_currency($s['deductions'] ?? 0) ?></td>
            <td class="fw-bold text-primary"><?= format_currency($s['net_salary'] ?? 0) ?></td>
            <td class="sal-status"><span class="badge bg-<?= ($s['status'] ?? 'pending') == 'paid' ? 'success' : 'warning' ?>"><?= ucfirst($s['status'] ?? 'pending') ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <?php if (($s['status'] ?? 'pending') !== 'paid' && hasPermission('edit_salaries')): ?>
                  <a href="hr-salaries.php?action=pay&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-success" title="Mark Paid" onclick="return confirm('Mark this salary as paid and record to ledger?')">
                    <i class="ti ti-check"></i>
                  </a>
                <?php endif; ?>
                <?php if (hasPermission('edit_salaries')): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditSalModal(<?= json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                  <i class="ti ti-edit"></i>
                </button>
                <?php endif; ?>
                <?php if (hasPermission('delete_salaries')): ?>
                <a href="hr-salaries.php?action=delete&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this salary record?')">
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
        Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> records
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

<!-- Add Salary Modal -->
<div class="modal fade" id="addSalModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Process Salary</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="api/salaries/create.php" id="addSalaryForm">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Employee *</label>
              <select name="employee_id" class="form-select" required onchange="fillBaseSalary(this)">
                <option value="">-- Select Employee --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['id'] ?>" data-salary="<?= $e['base_salary'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Pay Month</label>
              <input type="text" name="pay_month" class="form-control" placeholder="e.g. September 2026" value="<?= date('F Y') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Pay Date</label>
              <input type="date" name="pay_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Base Salary</label>
              <input type="number" name="base_salary" id="base_salary" class="form-control" step="0.01" value="0">
            </div>
            <div class="col-md-4">
              <label class="form-label">Allowances</label>
              <input type="number" name="allowances" class="form-control" step="0.01" value="0">
            </div>
            <div class="col-md-4">
              <label class="form-label">Deductions</label>
              <input type="number" name="deductions" class="form-control" step="0.01" value="0">
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="addSalarySubmitBtn">Process Payment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Salary Modal -->
<div class="modal fade" id="editSalModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Salary Record</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="hr-salaries.php">
        <input type="hidden" name="action" value="edit_salary">
        <input type="hidden" name="id" id="edit_sal_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Employee *</label>
              <select name="employee_id" id="edit_sal_employee_id" class="form-select" required>
                <option value="">-- Select Employee --</option>
                <?php foreach ($emp_list as $e): ?>
                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Pay Month</label>
              <input type="text" name="pay_month" id="edit_sal_pay_month" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Pay Date</label>
              <input type="date" name="pay_date" id="edit_sal_pay_date" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Base Salary</label>
              <input type="number" name="base_salary" id="edit_sal_base_salary" class="form-control" step="0.01" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Allowances</label>
              <input type="number" name="allowances" id="edit_sal_allowances" class="form-control" step="0.01">
            </div>
            <div class="col-md-4">
              <label class="form-label">Deductions</label>
              <input type="number" name="deductions" id="edit_sal_deductions" class="form-control" step="0.01">
            </div>
            <div class="col-12">
              <label class="form-label">Status</label>
              <select name="status" id="edit_sal_status" class="form-select">
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" id="edit_sal_notes" class="form-control" rows="2"></textarea>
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
function fillBaseSalary(el) {
    var opt = el.options[el.selectedIndex];
    document.getElementById('base_salary').value = opt.getAttribute('data-salary') || 0;
}

function openEditSalModal(s) {
    document.getElementById('edit_sal_id').value = s.id || '';
    document.getElementById('edit_sal_employee_id').value = s.employee_id || '';
    document.getElementById('edit_sal_pay_month').value = s.pay_month || '';
    document.getElementById('edit_sal_pay_date').value = s.pay_date || '';
    document.getElementById('edit_sal_base_salary').value = s.base_salary || 0;
    document.getElementById('edit_sal_allowances').value = s.allowances || 0;
    document.getElementById('edit_sal_deductions').value = s.deductions || 0;
    document.getElementById('edit_sal_status').value = s.status || 'pending';
    document.getElementById('edit_sal_notes').value = s.notes || '';
    
    var modal = new bootstrap.Modal(document.getElementById('editSalModal'));
    modal.show();
}

function liveFilterSalaries(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#salariesTable tbody tr.salary-row');
    var visibleCount = 0;
    rows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        if (text.indexOf(filter) > -1) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
}

/* ---------- Process Salary: AJAX submit (no page reload) + modern success dialog ---------- */
function salEscapeHtml(value) {
    var d = document.createElement('div');
    d.textContent = (value === null || value === undefined) ? '' : String(value);
    return d.innerHTML;
}

function buildSalaryRow(s, canEdit, canDelete) {
    var tr = document.createElement('tr');
    tr.className = 'salary-row';
    var status = s.status || 'paid';
    tr.innerHTML = '<td>1</td>'
        + '<td class="sal-emp"><strong>' + salEscapeHtml(s.emp_name || 'N/A') + '</strong></td>'
        + '<td class="sal-dept">' + salEscapeHtml(s.department || 'General') + '</td>'
        + '<td class="sal-month">' + salEscapeHtml(s.pay_month || '') + '</td>'
        + '<td>' + salEscapeHtml(s.base_salary_formatted || '') + '</td>'
        + '<td class="text-success">+' + salEscapeHtml(s.allowances_formatted || '') + '</td>'
        + '<td class="text-danger">-' + salEscapeHtml(s.deductions_formatted || '') + '</td>'
        + '<td class="fw-bold text-primary">' + salEscapeHtml(s.net_salary_formatted || '') + '</td>'
        + '<td class="sal-status"><span class="badge bg-' + (status === 'paid' ? 'success' : 'warning') + '">' + salEscapeHtml(status.charAt(0).toUpperCase() + status.slice(1)) + '</span></td>'
        + '<td class="text-end"><div class="d-inline-flex gap-1"></div></td>';

    var wrap = tr.querySelector('.d-inline-flex');
    if (canEdit) {
        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary';
        editBtn.title = 'Edit';
        editBtn.innerHTML = '<i class="ti ti-edit"></i>';
        editBtn.addEventListener('click', function () { openEditSalModal(s); });
        wrap.appendChild(editBtn);
    }
    if (canDelete) {
        var del = document.createElement('a');
        del.href = 'hr-salaries.php?action=delete&id=' + encodeURIComponent(s.id || '');
        del.className = 'btn btn-sm btn-outline-danger';
        del.title = 'Delete';
        del.setAttribute('data-confirm', 'Are you sure you want to delete this salary record?');
        del.innerHTML = '<i class="ti ti-trash"></i>';
        wrap.appendChild(del);
    }
    return tr;
}

(function () {
    var addForm = document.getElementById('addSalaryForm');
    if (!addForm || !window.fetch) return; // progressive enhancement: plain POST otherwise

    addForm.addEventListener('submit', function (e) {
        e.preventDefault();

        var btn = document.getElementById('addSalarySubmitBtn');
        var originalBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Processing...';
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
            if (res && res.success && res.salary) {
                var tbody = document.getElementById('salariesTableBody');
                if (tbody) {
                    var noRow = document.getElementById('noSalariesRow');
                    if (noRow) noRow.remove();
                    tbody.insertBefore(buildSalaryRow(res.salary, res.can_edit, res.can_delete), tbody.children[0] || null);
                    tbody.querySelectorAll('tr.salary-row').forEach(function (row, idx) {
                        var firstCell = row.querySelector('td');
                        if (firstCell) firstCell.textContent = idx + 1;
                    });
                }
                if (res.stats) {
                    var elPayroll = document.getElementById('statTotalPayroll');
                    if (elPayroll && res.stats.total_payroll_formatted) elPayroll.textContent = res.stats.total_payroll_formatted;
                }

                var modalEl = document.getElementById('addSalModal');
                if (window.bootstrap && modalEl) {
                    var instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) instance.hide();
                }
                addForm.reset();

                if (window.AppAlert) {
                    AppAlert.success(res.message || 'Salary processed and recorded successfully!', 'Success');
                }
            } else {
                var message = (res && res.message) || 'Could not process salary. Please try again.';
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
