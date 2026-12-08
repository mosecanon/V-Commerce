<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_transactions');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Calculate totals
$total_credit = 0; 
$total_debit = 0;
$total_count = 0;

try {
    $sStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_cnt,
            COALESCE(SUM(credit), 0) as total_cr,
            COALESCE(SUM(debit), 0) as total_dr
        FROM transactions 
        WHERE tenant_id = ?
    ");
    $sStmt->execute([$tenant_id]);
    $sData = $sStmt->fetch(PDO::FETCH_ASSOC);
    if ($sData) {
        $total_count  = (int)$sData['total_cnt'];
        $total_credit = (float)$sData['total_cr'];
        $total_debit  = (float)$sData['total_dr'];
    }
} catch (Exception $e) {}

$net = $total_credit - $total_debit;

$msg = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_transaction') {
    requirePermission('edit_transactions');
    $txn_id = (int)($_POST['id'] ?? 0);
    $ref_no = trim($_POST['reference_no'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $type = trim($_POST['type'] ?? 'credit');
    $debit = ($type === 'debit') ? (float)($_POST['debit'] ?? 0) : 0;
    $credit = ($type === 'credit') ? (float)($_POST['credit'] ?? 0) : 0;
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $date = !empty($_POST['transaction_date']) ? $_POST['transaction_date'] : date('Y-m-d');

    if (empty($description)) {
        $error = "Transaction description is required.";
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE transactions 
                SET reference_no = ?, description = ?, category_id = ?, transaction_category_id = ?, debit = ?, credit = ?, payment_method = ?, date = ?, updated_at = NOW()
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$ref_no, $description, $category_id, $category_id, $debit, $credit, $payment_method, $date, $txn_id, $tenant_id]);
            $msg = "Ledger transaction updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating transaction: " . $e->getMessage();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_transactions');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM transactions WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $msg = "Ledger transaction deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting transaction: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

// Pagination
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// Fetch paginated transactions
try {
    $sql = "
      SELECT t.*, COALESCE(tc.name, tc.category_name, 'General') AS cat_name 
      FROM transactions t
      LEFT JOIN transaction_categories tc ON (t.category_id = tc.id OR t.transaction_category_id = tc.id)
      WHERE t.tenant_id = ?
    ";
    $countSql = "
      SELECT COUNT(*)
      FROM transactions t
      LEFT JOIN transaction_categories tc ON (t.category_id = tc.id OR t.transaction_category_id = tc.id)
      WHERE t.tenant_id = ?
    ";
    $params = [$tenant_id];
    $countParams = [$tenant_id];

    if ($search !== '') {
        $whereSearch = " AND (t.reference_no LIKE ? OR t.description LIKE ? OR tc.name LIKE ? OR tc.category_name LIKE ? OR t.payment_method LIKE ?)";
        $sql .= $whereSearch;
        $countSql .= $whereSearch;
        for ($k = 0; $k < 5; $k++) {
            $params[] = $searchParam;
            $countParams[] = $searchParam;
        }
    }

    $cStmt = $pdo->prepare($countSql);
    $cStmt->execute($countParams);
    $filtered_count = (int)$cStmt->fetchColumn();

    $sql .= " ORDER BY COALESCE(t.date, t.created_at) DESC LIMIT $per_page OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $txns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_pages = max(1, ceil($filtered_count / $per_page));
} catch (Exception $e) {
    $txns = [];
    $filtered_count = 0;
    $total_pages = 1;
}

// Categories for modal
try {
    $cats = $pdo->prepare("SELECT id, COALESCE(name, category_name) AS name FROM transaction_categories WHERE tenant_id = ? ORDER BY COALESCE(name, category_name)");
    $cats->execute([$tenant_id]);
    $categories = $cats->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">General Ledger & Transactions</h4>
        <h6>Double-entry Ledger Audit, Cash Inflow & Outflow Tracking</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <?php if (hasPermission('export_transactions')): ?>
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToCSV('transactionsTable', 'transactions.csv')"><i class="ti ti-file-type-csv me-2 text-primary"></i> Export to CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToExcel('transactionsTable', 'transactions.xlsx')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export to Excel</a></li>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (hasPermission('create_transactions')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTxnModal">
          <i class="ti ti-plus me-1"></i> Add Transaction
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
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Transaction logged to general ledger successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-5 me-2"></i><strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Summary KPI Cards with Large Bold Numbers -->
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-success border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Total Credits (Income)</span>
                <h3 class="fw-bolder text-success mb-0 mt-2" style="font-size:28px;"><?= format_currency($total_credit) ?></h3>
              </div>
              <div class="rounded-circle bg-success bg-opacity-10 text-success p-3">
                <i class="ti ti-arrow-down-left fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-danger border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Total Debits (Expenses)</span>
                <h3 class="fw-bolder text-danger mb-0 mt-2" style="font-size:28px;"><?= format_currency($total_debit) ?></h3>
              </div>
              <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-3">
                <i class="ti ti-arrow-up-right fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-<?= $net >= 0 ? 'primary' : 'warning' ?> border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Net Balance (<?= $net >= 0 ? 'Surplus' : 'Deficit' ?>)</span>
                <h3 class="fw-bolder text-<?= $net >= 0 ? 'primary' : 'warning' ?> mb-0 mt-2" style="font-size:28px;"><?= format_currency(abs($net)) ?></h3>
              </div>
              <div class="rounded-circle bg-<?= $net >= 0 ? 'primary' : 'warning' ?> bg-opacity-10 text-<?= $net >= 0 ? 'primary' : 'warning' ?> p-3">
                <i class="ti ti-scale fs-2"></i>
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
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Ledger Records</span>
                <h3 class="fw-bolder text-dark mb-0 mt-2" style="font-size:32px;"><?= number_format($total_count) ?></h3>
              </div>
              <div class="rounded-circle bg-info bg-opacity-10 text-info p-3">
                <i class="ti ti-book fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ledger Table Card -->
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-bold"><i class="ti ti-book-2 me-2 text-primary"></i>General Ledger Entries</h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <!-- Search Input -->
          <form method="GET" class="d-flex align-items-center">
            <div class="input-group input-group-sm" style="width: 250px;">
              <input type="text" name="search" id="txnSearchInput" class="form-control" placeholder="Search ref, description..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterTransactions(this.value)">
              <?php if (!empty($search)): ?>
                <a href="transactions.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
              <?php endif; ?>
              <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
            </div>
          </form>

          <span class="badge bg-light text-secondary border px-3 py-2">
            Page <?= $page ?> of <?= $total_pages ?> &bull; <?= number_format($filtered_count) ?> Total Entries
          </span>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom-data mb-0" id="transactionsTable">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Date</th>
                <th>Ref No</th>
                <th>Description</th>
                <th>Category</th>
                <th class="text-danger">Debit</th>
                <th class="text-success">Credit</th>
                <th>Method</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($txns)): ?>
                <tr id="noTxnRow">
                  <td colspan="9" class="text-center py-4 text-muted">
                    <i class="ti ti-arrows-exchange fs-1 d-block mb-2 text-muted"></i>
                    No ledger transactions recorded yet.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($txns as $i => $tx): ?>
                <tr class="txn-row">
                  <td><?= $offset + $i + 1 ?></td>
                  <td><?= date('d M Y', strtotime($tx['date'] ?? $tx['created_at'] ?? 'now')) ?></td>
                  <td class="fw-bold text-dark txn-ref"><?= htmlspecialchars((string)($tx['reference_no'] ?? '-')) ?></td>
                  <td class="txn-desc"><?= htmlspecialchars((string)($tx['description'] ?? '')) ?></td>
                  <td class="txn-cat">
                    <span class="badge bg-light text-dark border px-2 py-1">
                      <?= htmlspecialchars((string)($tx['cat_name'] ?? 'General')) ?>
                    </span>
                  </td>
                  <td class="text-danger fw-bold"><?= $tx['debit'] > 0 ? format_currency((float)$tx['debit']) : '-' ?></td>
                  <td class="text-success fw-bold"><?= $tx['credit'] > 0 ? format_currency((float)$tx['credit']) : '-' ?></td>
                  <td class="txn-method">
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                      <?= htmlspecialchars((string)($tx['payment_method'] ?? 'Cash')) ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <?php if (hasPermission('edit_transactions')): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditTxnModal(<?= json_encode($tx, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                        <i class="ti ti-edit"></i>
                      </button>
                      <?php endif; ?>
                      <?php if (hasPermission('delete_transactions')): ?>
                      <a href="transactions.php?action=delete&id=<?= $tx['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this ledger transaction?')">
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
          Showing <?= min($filtered_count, $offset + 1) ?> to <?= min($filtered_count, $offset + count($txns)) ?> of <?= number_format($filtered_count) ?> entries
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

    <!-- Add Transaction Modal -->
    <div class="modal fade" id="addTxnModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-arrows-exchange me-2 text-primary"></i>Add Ledger Entry</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/transactions/create.php">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <input type="hidden" name="created_by" value="<?= $user_id ?>">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Entry Type</label>
                  <select name="type" class="form-select" onchange="toggleAmountFields(this.value)">
                    <option value="credit">Credit (Income / Revenue Inflow)</option>
                    <option value="debit">Debit (Expense / Payment Outflow)</option>
                  </select>
                </div>
                <div class="col-md-6" id="credit_field">
                  <label class="form-label fw-semibold text-success">Credit Amount *</label>
                  <input type="number" name="credit" class="form-control" step="0.01" value="0.00">
                </div>
                <div class="col-md-6" id="debit_field" style="display:none">
                  <label class="form-label fw-semibold text-danger">Debit Amount *</label>
                  <input type="number" name="debit" class="form-control" step="0.01" value="0.00">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Category</label>
                  <select name="category_id" class="form-select">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars((string)($cat['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Payment Method</label>
                  <select name="payment_method" class="form-select">
                    <option value="Cash">Cash</option>
                    <option value="M-Pesa">M-Pesa</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Card">Card</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Description *</label>
                  <input type="text" name="description" class="form-control" placeholder="e.g. Settlement for March inventory restock" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Reference No</label>
                  <input type="text" name="reference_no" class="form-control" placeholder="Auto-generated if empty">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Date</label>
                  <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Entry</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Transaction Modal -->
    <div class="modal fade" id="editTxnModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Ledger Entry</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="transactions.php">
            <input type="hidden" name="action" value="edit_transaction">
            <input type="hidden" name="id" id="edit_txn_id">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Entry Type</label>
                  <select name="type" id="edit_txn_type" class="form-select" onchange="toggleEditAmountFields(this.value)">
                    <option value="credit">Credit (Income / Revenue Inflow)</option>
                    <option value="debit">Debit (Expense / Payment Outflow)</option>
                  </select>
                </div>
                <div class="col-md-6" id="edit_credit_field">
                  <label class="form-label fw-semibold text-success">Credit Amount *</label>
                  <input type="number" name="credit" id="edit_txn_credit" class="form-control" step="0.01" value="0.00">
                </div>
                <div class="col-md-6" id="edit_debit_field" style="display:none">
                  <label class="form-label fw-semibold text-danger">Debit Amount *</label>
                  <input type="number" name="debit" id="edit_txn_debit" class="form-control" step="0.01" value="0.00">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Category</label>
                  <select name="category_id" id="edit_txn_category_id" class="form-select">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars((string)($cat['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Payment Method</label>
                  <select name="payment_method" id="edit_txn_payment_method" class="form-select">
                    <option value="Cash">Cash</option>
                    <option value="M-Pesa">M-Pesa</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Card">Card</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Description *</label>
                  <input type="text" name="description" id="edit_txn_description" class="form-control" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Reference No</label>
                  <input type="text" name="reference_no" id="edit_txn_reference_no" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Date</label>
                  <input type="date" name="transaction_date" id="edit_txn_date" class="form-control">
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
    function toggleAmountFields(type) {
      document.getElementById('credit_field').style.display = type === 'credit' ? '' : 'none';
      document.getElementById('debit_field').style.display  = type === 'debit'  ? '' : 'none';
    }

    function toggleEditAmountFields(type) {
      document.getElementById('edit_credit_field').style.display = type === 'credit' ? '' : 'none';
      document.getElementById('edit_debit_field').style.display  = type === 'debit'  ? '' : 'none';
    }

    function openEditTxnModal(tx) {
        document.getElementById('edit_txn_id').value = tx.id || '';
        var isDebit = parseFloat(tx.debit || 0) > 0;
        document.getElementById('edit_txn_type').value = isDebit ? 'debit' : 'credit';
        toggleEditAmountFields(isDebit ? 'debit' : 'credit');
        document.getElementById('edit_txn_credit').value = tx.credit || 0;
        document.getElementById('edit_txn_debit').value = tx.debit || 0;
        document.getElementById('edit_txn_category_id').value = tx.category_id || tx.transaction_category_id || '';
        document.getElementById('edit_txn_payment_method').value = tx.payment_method || 'Cash';
        document.getElementById('edit_txn_description').value = tx.description || '';
        document.getElementById('edit_txn_reference_no').value = tx.reference_no || '';
        document.getElementById('edit_txn_date').value = tx.date ? tx.date.substring(0, 10) : (tx.created_at ? tx.created_at.substring(0, 10) : '');

        var modal = new bootstrap.Modal(document.getElementById('editTxnModal'));
        modal.show();
    }

    function liveFilterTransactions(query) {
        var filter = (query || '').toLowerCase().trim();
        var rows = document.querySelectorAll('#transactionsTable tbody tr.txn-row');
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
