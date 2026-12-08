<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
if (!hasPermission('read_transactions') && !hasPermission('read_accounting')) {
    requirePermission('read_transactions');
}
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Seed default categories if empty for this tenant
try {
    if ($tenant_id > 0) {
        $count_check_stmt = $pdo->prepare("SELECT COUNT(*) FROM transaction_categories WHERE tenant_id = ?");
        $count_check_stmt->execute([$tenant_id]);
        if ((int)$count_check_stmt->fetchColumn() === 0) {
            $defaults = [
                ['POS Sales', 'Credit', 'Automatic entries from POS checkout'],
                ['Invoice Payments', 'Credit', 'Payments received for client invoices'],
                ['Other Income', 'Credit', 'Miscellaneous income'],
                ['Expenses', 'Debit', 'General business expenses'],
                ['Payroll', 'Debit', 'Staff salaries and wages'],
                ['Refunds', 'Debit', 'Customer refunds and returns'],
                ['Stock Purchase', 'Debit', 'Inventory procurement costs'],
                ['Utilities', 'Debit', 'Electricity, water, internet bills'],
                ['Rent', 'Debit', 'Office/premises rental'],
            ];
            $ins = $pdo->prepare("INSERT INTO transaction_categories (name, category_name, type, description, status, tenant_id) VALUES (?, ?, ?, ?, 'active', ?)");
            foreach ($defaults as $d) $ins->execute([$d[0], $d[0], $d[1], $d[2], $tenant_id]);
        }
    }
} catch (Exception $e) {}

$msg = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_category') {
    requirePermission('edit_transactions');
    $cat_id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? 'Credit');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'active');

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        try {
            $uStmt = $pdo->prepare("
                UPDATE transaction_categories 
                SET name = ?, category_name = ?, type = ?, description = ?, status = ?
                WHERE id = ? AND tenant_id = ?
            ");
            $uStmt->execute([$name, $name, $type, $description, $status, $cat_id, $tenant_id]);
            $msg = "Ledger category updated successfully!";
        } catch (Exception $e) {
            $error = "Error updating category: " . $e->getMessage();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_transactions');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM transaction_categories WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $msg = "Category deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting category: " . $e->getMessage();
        }
    }
}

$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

// Pagination
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// Fetch paginated categories
try {
    $sql = "
        SELECT id, COALESCE(name, category_name) AS name, category_name, type, description, status 
        FROM transaction_categories 
        WHERE tenant_id = ?
    ";
    $countSql = "SELECT COUNT(*) FROM transaction_categories WHERE tenant_id = ?";
    $params = [$tenant_id];
    $countParams = [$tenant_id];

    if ($search !== '') {
        $whereSearch = " AND (name LIKE ? OR category_name LIKE ? OR description LIKE ? OR type LIKE ?)";
        $sql .= $whereSearch;
        $countSql .= $whereSearch;
        for ($k = 0; $k < 4; $k++) {
            $params[] = $searchParam;
            $countParams[] = $searchParam;
        }
    }

    $cStmt = $pdo->prepare($countSql);
    $cStmt->execute($countParams);
    $filtered_count = (int)$cStmt->fetchColumn();

    $sql .= " ORDER BY type, COALESCE(name, category_name) LIMIT $per_page OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_pages = max(1, ceil($filtered_count / $per_page));
} catch (Exception $e) {
    $cats = [];
    $filtered_count = 0;
    $total_pages = 1;
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Ledger Categories</h4>
        <h6>Accounting Categories for Double-entry Classification</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <?php if (hasPermission('export_transactions')): ?>
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToCSV('categoriesTable', 'ledger_categories.csv')"><i class="ti ti-file-type-csv me-2 text-primary"></i> Export to CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToExcel('categoriesTable', 'ledger_categories.xlsx')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export to Excel</a></li>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (hasPermission('create_transactions')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCatModal">
          <i class="ti ti-plus me-1"></i> Add Category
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
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Ledger category created successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['deleted'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Category removed.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-5 me-2"></i><strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-bold"><i class="ti ti-category-2 me-2 text-primary"></i>Chart of Ledger Categories</h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <!-- Search Input -->
          <form method="GET" class="d-flex align-items-center">
            <div class="input-group input-group-sm" style="width: 250px;">
              <input type="text" name="search" id="catSearchInput" class="form-control" placeholder="Search category, type..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterCategories(this.value)">
              <?php if (!empty($search)): ?>
                <a href="transaction-categories.php" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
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
          <table class="table table-hover table-custom-data mb-0" id="categoriesTable">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Category Name</th>
                <th>Classification Type</th>
                <th>Description</th>
                <th>Status</th>
                <th class="text-end" style="width: 120px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cats)): ?>
                <tr id="noCatRow">
                  <td colspan="6" class="text-center py-4 text-muted">
                    No categories defined. Click "Add Category" to create one.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($cats as $i => $cat): 
                  $isCredit = (strtolower($cat['type'] ?? '') === 'credit');
                ?>
                <tr class="cat-row">
                  <td><?= $offset + $i + 1 ?></td>
                  <td class="fw-bold text-dark cat-name"><?= htmlspecialchars((string)($cat['name'] ?? $cat['category_name'] ?? '')) ?></td>
                  <td class="cat-type">
                    <span class="badge <?= $isCredit ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
                      <?= $isCredit ? 'Credit (Income)' : 'Debit (Expense)' ?>
                    </span>
                  </td>
                  <td class="text-muted cat-desc"><?= htmlspecialchars((string)($cat['description'] ?? '')) ?></td>
                  <td class="cat-status">
                    <span class="badge bg-<?= ($cat['status'] ?? 'active') == 'active' ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= ($cat['status'] ?? 'active') == 'active' ? 'success' : 'secondary' ?> border px-2 py-1">
                      <?= ucfirst((string)($cat['status'] ?? 'active')) ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <?php if (hasPermission('edit_transactions')): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary" title="Edit" onclick='openEditCatModal(<?= json_encode($cat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                        <i class="ti ti-edit"></i>
                      </button>
                      <?php endif; ?>
                      <?php if (hasPermission('delete_transactions')): ?>
                      <a href="api/transaction-categories/delete.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this category?')" title="Delete">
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
          Showing <?= min($filtered_count, $offset + 1) ?> to <?= min($filtered_count, $offset + count($cats)) ?> of <?= number_format($filtered_count) ?> categories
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

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCatModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-category me-2 text-primary"></i>Add Category</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/transaction-categories/create.php">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Software Subscriptions" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Classification Type <span class="text-danger">*</span></label>
                <select name="type" class="form-select">
                  <option value="Credit">Credit (Income / Revenue)</option>
                  <option value="Debit">Debit (Expense / Cost)</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Optional notes about this ledger bucket..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCatModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Category</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="transaction-categories.php">
            <input type="hidden" name="action" value="edit_category">
            <input type="hidden" name="id" id="edit_cat_id">
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="edit_cat_name" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Classification Type <span class="text-danger">*</span></label>
                <select name="type" id="edit_cat_type" class="form-select">
                  <option value="Credit">Credit (Income / Revenue)</option>
                  <option value="Debit">Debit (Expense / Cost)</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" id="edit_cat_status" class="form-select">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" id="edit_cat_description" class="form-control" rows="2"></textarea>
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
    function openEditCatModal(cat) {
        document.getElementById('edit_cat_id').value = cat.id || '';
        document.getElementById('edit_cat_name').value = cat.name || cat.category_name || '';
        document.getElementById('edit_cat_type').value = cat.type || 'Credit';
        document.getElementById('edit_cat_status').value = cat.status || 'active';
        document.getElementById('edit_cat_description').value = cat.description || '';

        var modal = new bootstrap.Modal(document.getElementById('editCatModal'));
        modal.show();
    }

    function liveFilterCategories(query) {
        var filter = (query || '').toLowerCase().trim();
        var rows = document.querySelectorAll('#categoriesTable tbody tr.cat-row');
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
