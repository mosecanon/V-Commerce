<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_expenditures');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Stats calculation
$total_exp = 0;
$total_count = 0;
$this_month_exp = 0;
$cash_exp = 0;

try {
    $sStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_cnt, 
            COALESCE(SUM(amount), 0) as total_amt,
            COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURRENT_DATE()) AND YEAR(expense_date) = YEAR(CURRENT_DATE()) THEN amount ELSE 0 END), 0) as month_amt,
            COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash_amt
        FROM expenditures 
        WHERE tenant_id = ?
    ");
    $sStmt->execute([$tenant_id]);
    $sData = $sStmt->fetch(PDO::FETCH_ASSOC);
    if ($sData) {
        $total_count = (int)$sData['total_cnt'];
        $total_exp = (float)$sData['total_amt'];
        $this_month_exp = (float)$sData['month_amt'];
        $cash_exp = (float)$sData['cash_amt'];
    }
} catch (Exception $e) {}

$msg = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_expenditure') {
    requirePermission('edit_expenditures');
    $exp_id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Other');
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $expense_date = !empty($_POST['expense_date']) ? $_POST['expense_date'] : date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    if (empty($title) || $amount <= 0) {
        $error = "Valid Title and Amount greater than zero are required.";
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE expenditures 
                SET title = ?, category = ?, amount = ?, payment_method = ?, expense_date = ?, notes = ?, updated_at = NOW()
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$title, $category, $amount, $payment_method, $expense_date, $notes, $exp_id, $tenant_id]);
            $msg = "Expenditure record updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating expenditure: " . $e->getMessage();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_expenditures');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM expenditures WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $msg = "Expenditure record deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting expenditure: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

// Pagination
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// Fetch paginated expenditures
try {
    $sql = "SELECT * FROM expenditures WHERE tenant_id = ?";
    $countSql = "SELECT COUNT(*) FROM expenditures WHERE tenant_id = ?";
    $params = [$tenant_id];
    $countParams = [$tenant_id];

    if ($search !== '') {
        $sql .= " AND (title LIKE ? OR category LIKE ? OR payment_method LIKE ? OR notes LIKE ?)";
        $countSql .= " AND (title LIKE ? OR category LIKE ? OR payment_method LIKE ? OR notes LIKE ?)";
        for ($k = 0; $k < 4; $k++) {
            $params[] = $searchParam;
            $countParams[] = $searchParam;
        }
    }

    $cStmt = $pdo->prepare($countSql);
    $cStmt->execute($countParams);
    $filtered_count = (int)$cStmt->fetchColumn();

    $sql .= " ORDER BY COALESCE(expense_date, created_at) DESC LIMIT $per_page OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expenditures = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_pages = max(1, ceil($filtered_count / $per_page));
} catch (Exception $e) {
    $expenditures = [];
    $filtered_count = 0;
    $total_pages = 1;
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Expenditures & Operational Expenses</h4>
        <h6>Manage Business Expenses, Operational Costs & Payments</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <?php if (hasPermission('export_expenditures')): ?>
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToCSV('expendituresTable', 'expenditures.csv')"><i class="ti ti-file-type-csv me-2 text-primary"></i> Export to CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToExcel('expendituresTable', 'expenditures.xlsx')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export to Excel</a></li>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (hasPermission('create_expenditures')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExpModal">
          <i class="ti ti-plus me-1"></i> Add Expenditure
        </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($msg)): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-5 me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if (isset($_GET['created'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Expenditure recorded and posted to ledger.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-5 me-2"></i><strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- KPI Metric Cards with Large Numbers -->
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-danger border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Total Expenditures</span>
                <h3 class="fw-bolder text-danger mb-0 mt-2" style="font-size:28px;"><?= format_currency($total_exp) ?></h3>
              </div>
              <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-3">
                <i class="ti ti-cash-off fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-warning border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">This Month</span>
                <h3 class="fw-bolder text-warning mb-0 mt-2" style="font-size:28px;"><?= format_currency($this_month_exp) ?></h3>
              </div>
              <div class="rounded-circle bg-warning bg-opacity-10 text-warning p-3">
                <i class="ti ti-calendar-time fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-info border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Cash Outflow</span>
                <h3 class="fw-bolder text-info mb-0 mt-2" style="font-size:28px;"><?= format_currency($cash_exp) ?></h3>
              </div>
              <div class="rounded-circle bg-info bg-opacity-10 text-info p-3">
                <i class="ti ti-wallet fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-primary border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Expense Entries</span>
                <h3 class="fw-bolder text-dark mb-0 mt-2" style="font-size:32px;"><?= number_format($total_count) ?></h3>
              </div>
              <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                <i class="ti ti-receipt-2 fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Expenditures Table Card -->
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-bold"><i class="ti ti-list me-2 text-primary"></i>Expenditure Records</h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <!-- Search Input -->
          <form method="GET" class="d-flex align-items-center">
            <div class="input-group input-group-sm" style="width: 250px;">
              <input type="text" name="search" id="expSearchInput" class="form-control" placeholder="Search title, category..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterExpenditures(this.value)">
              <?php if (!empty($search)): ?>
                <a href="expenditures.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
              <?php endif; ?>
              <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
            </div>
          </form>

          <span class="badge bg-light text-secondary border px-3 py-2">
            Page <?= $page ?> of <?= $total_pages ?> &bull; <?= number_format($filtered_count) ?> Total
          </span>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom-data mb-0" id="expendituresTable">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Title / Description</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Payment Method</th>
                <th>Date</th>
                <th>Notes</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($expenditures)): ?>
                <tr id="noExpRow">
                  <td colspan="8" class="text-center py-4 text-muted">
                    <i class="ti ti-cash-off fs-1 d-block mb-2 text-muted"></i>
                    No expenditures logged yet. Click "Add Expenditure" to record one.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($expenditures as $i => $e): ?>
                <tr class="exp-row">
                  <td><?= $offset + $i + 1 ?></td>
                  <td class="fw-bold text-dark exp-title"><?= htmlspecialchars((string)($e['title'] ?? $e['description'] ?? 'Expense')) ?></td>
                  <td class="exp-cat">
                    <span class="badge bg-light text-dark border px-2 py-1">
                      <?= htmlspecialchars((string)($e['category'] ?? 'General')) ?>
                    </span>
                  </td>
                  <td class="text-danger fw-bolder" style="font-size:15px;"><?= format_currency((float)($e['amount'] ?? 0)) ?></td>
                  <td class="exp-method">
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                      <?= htmlspecialchars((string)($e['payment_method'] ?? 'Cash')) ?>
                    </span>
                  </td>
                  <td><?= !empty($e['expense_date']) ? date('d M Y', strtotime($e['expense_date'])) : (!empty($e['created_at']) ? date('d M Y', strtotime($e['created_at'])) : '-') ?></td>
                  <td class="text-muted small exp-notes"><?= htmlspecialchars((string)($e['notes'] ?? '')) ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <?php if (hasPermission('edit_expenditures')): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditExpModal(<?= json_encode($e, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                        <i class="ti ti-edit"></i>
                      </button>
                      <?php endif; ?>
                      <?php if (hasPermission('delete_expenditures')): ?>
                      <a href="expenditures.php?action=delete&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this expenditure?')">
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
      </div>
      <!-- Pagination Footer -->
      <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between py-3">
        <div class="text-muted small">
          Showing <?= min($filtered_count, $offset + 1) ?> to <?= min($filtered_count, $offset + count($expenditures)) ?> of <?= number_format($filtered_count) ?> entries
        </div>
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><i class="ti ti-chevron-left me-1"></i> Previous</a>
            </li>
            <li class="page-item disabled">
              <span class="page-link text-dark fw-bold">Page <?= $page ?> of <?= $total_pages ?></span>
            </li>
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">Next <i class="ti ti-chevron-right ms-1"></i></a>
            </li>
          </ul>
        </nav>
      </div>
    </div>

    <!-- Add Expenditure Modal -->
    <div class="modal fade" id="addExpModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-cash-off me-2 text-danger"></i>Add Expenditure</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="<?= url('api/expenditures/create.php') ?>" id="addExpForm">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <input type="hidden" name="created_by" value="<?= $user_id ?>">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Title / Description <span class="text-danger">*</span></label>
                  <input type="text" name="title" class="form-control" placeholder="e.g. Monthly Office Internet & Fibre Connection" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Category</label>
                  <select name="category" class="form-select">
                    <option value="Rent">Rent & Utilities</option>
                    <option value="Salaries">Staff Salaries & Allowances</option>
                    <option value="Supplies">Office & Store Supplies</option>
                    <option value="Marketing">Marketing & Advertising</option>
                    <option value="Transport">Transport & Logistics</option>
                    <option value="Maintenance">Maintenance & Repairs</option>
                    <option value="Other">Other Expenses</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                  <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Payment Method</label>
                  <select name="payment_method" class="form-select">
                    <option value="Cash">Cash</option>
                    <option value="M-Pesa">M-Pesa / Mobile Money</option>
                    <option value="Bank Transfer">Bank Transfer / EFT</option>
                    <option value="Card">Credit / Debit Card</option>
                    <option value="Cheque">Cheque</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Date</label>
                  <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Notes / Reference</label>
                  <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Paid via M-Pesa receipt #QWERTY1234"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-danger"><i class="ti ti-check me-1"></i> Save Expenditure</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Expenditure Modal -->
    <div class="modal fade" id="editExpModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Expenditure</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="expenditures.php">
            <input type="hidden" name="action" value="edit_expenditure">
            <input type="hidden" name="id" id="edit_exp_id">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Title / Description <span class="text-danger">*</span></label>
                  <input type="text" name="title" id="edit_exp_title" class="form-control" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Category</label>
                  <select name="category" id="edit_exp_category" class="form-select">
                    <option value="Rent">Rent & Utilities</option>
                    <option value="Salaries">Staff Salaries & Allowances</option>
                    <option value="Supplies">Office & Store Supplies</option>
                    <option value="Marketing">Marketing & Advertising</option>
                    <option value="Transport">Transport & Logistics</option>
                    <option value="Maintenance">Maintenance & Repairs</option>
                    <option value="Other">Other Expenses</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                  <input type="number" name="amount" id="edit_exp_amount" class="form-control" step="0.01" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Payment Method</label>
                  <select name="payment_method" id="edit_exp_payment_method" class="form-select">
                    <option value="Cash">Cash</option>
                    <option value="M-Pesa">M-Pesa / Mobile Money</option>
                    <option value="Bank Transfer">Bank Transfer / EFT</option>
                    <option value="Card">Credit / Debit Card</option>
                    <option value="Cheque">Cheque</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Date</label>
                  <input type="date" name="expense_date" id="edit_exp_expense_date" class="form-control">
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Notes / Reference</label>
                  <textarea name="notes" id="edit_exp_notes" class="form-control" rows="2"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script>
    function openEditExpModal(exp) {
        document.getElementById('edit_exp_id').value = exp.id || '';
        document.getElementById('edit_exp_title').value = exp.title || exp.description || '';
        document.getElementById('edit_exp_category').value = exp.category || 'Other';
        document.getElementById('edit_exp_amount').value = exp.amount || 0;
        document.getElementById('edit_exp_payment_method').value = exp.payment_method || 'Cash';
        document.getElementById('edit_exp_expense_date').value = exp.expense_date ? exp.expense_date.substring(0, 10) : '';
        document.getElementById('edit_exp_notes').value = exp.notes || '';
        
        var modal = new bootstrap.Modal(document.getElementById('editExpModal'));
        modal.show();
    }

    function liveFilterExpenditures(query) {
        var filter = (query || '').toLowerCase().trim();
        var rows = document.querySelectorAll('#expendituresTable tbody tr.exp-row');
        rows.forEach(function(row) {
            var text = row.innerText.toLowerCase();
            if (text.indexOf(filter) > -1) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    document.getElementById('addExpForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        var form = this;
        var submitBtn = form.querySelector('button[type="submit"]');
        var originalBtnHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        var formData = new FormData(form);
        formData.append('ajax', '1');

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) {
            return res.json().catch(function() {
                window.location.href = '<?= url("expenditures?created=1") ?>';
            });
        })
        .then(function(data) {
            if (!data) return;
            if (data.success) {
                var modalEl = document.getElementById('addExpModal');
                var modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Expenditure Recorded',
                        text: data.message || 'Expenditure saved successfully.',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.href = '<?= url("expenditures?created=1") ?>';
                    });
                } else {
                    window.location.href = '<?= url("expenditures?created=1") ?>';
                }
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error Saving Expenditure',
                        text: data.message || 'An error occurred while saving.'
                    });
                } else {
                    alert(data.message || 'An error occurred while saving.');
                }
            }
        })
        .catch(function(err) {
            form.submit();
        });
    });
    </script>

  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
