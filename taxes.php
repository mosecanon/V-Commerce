<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_taxes');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Search & Filter
$search = trim($_GET['search'] ?? '');
$searchParam = "%{$search}%";

// Total count
$total_count = 0;
try {
    if (!empty($search)) {
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM taxes WHERE tenant_id = ? AND (name LIKE ? OR tax_name LIKE ? OR rate LIKE ?)");
        $cStmt->execute([$tenant_id, $searchParam, $searchParam, $searchParam]);
    } else {
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM taxes WHERE tenant_id = ?");
        $cStmt->execute([$tenant_id]);
    }
    $total_count = (int)$cStmt->fetchColumn();
} catch (Exception $e) {}

// Pagination
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total_pages = max(1, ceil($total_count / $per_page));

try {
    if (!empty($search)) {
        $stmt = $pdo->prepare("
            SELECT id, COALESCE(name, tax_name) AS name, tax_name, rate, type, status 
            FROM taxes 
            WHERE tenant_id = ? AND (name LIKE ? OR tax_name LIKE ? OR rate LIKE ?)
            ORDER BY COALESCE(name, tax_name)
            LIMIT $per_page OFFSET $offset
        ");
        $stmt->execute([$tenant_id, $searchParam, $searchParam, $searchParam]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, COALESCE(name, tax_name) AS name, tax_name, rate, type, status 
            FROM taxes 
            WHERE tenant_id = ? 
            ORDER BY COALESCE(name, tax_name)
            LIMIT $per_page OFFSET $offset
        ");
        $stmt->execute([$tenant_id]);
    }
    $taxes_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $taxes_list = [];
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Tax Rates & Compliance</h4>
        <h6>Configure Value Added Tax (VAT), Consumption & Sales Taxes</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToCSV('taxesTable', 'tax_rates.csv')"><i class="ti ti-file-type-csv me-2 text-primary"></i> Export to CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToExcel('taxesTable', 'tax_rates.xlsx')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export to Excel</a></li>
          </ul>
        </div>
        <?php if (hasPermission('create_taxes')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaxModal">
          <i class="ti ti-plus me-1"></i> Add Tax Rate
        </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (isset($_GET['created'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Tax rate created successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['updated'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Tax rate updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['deleted'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Tax rate deleted successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-5 me-2"></i><strong>Error:</strong> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

      <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <h5 class="mb-0 fw-bold"><i class="ti ti-percentage me-2 text-primary"></i>Active Tax Rules</h5>
          <div class="search-input position-relative" style="min-width: 250px;">
            <form method="GET" class="d-flex align-items-center mb-0">
              <input type="text" name="search" id="taxSearchInput" class="form-control form-control-sm pe-4" placeholder="Search tax name, rate..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterTaxes(this.value)">
              <?php if (!empty($search)): ?>
                <a href="taxes.php" class="btn btn-sm btn-link text-muted position-absolute end-0 me-1" title="Clear Search"><i class="ti ti-x"></i></a>
              <?php endif; ?>
            </form>
          </div>
        </div>
        <span class="badge bg-light text-secondary border px-3 py-2">
          Page <?= $page ?> of <?= $total_pages ?> &bull; <?= number_format($total_count) ?> Total
        </span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom-data mb-0" id="taxesTable">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Tax Name</th>
                <th>Rate (%)</th>
                <th>Calculation Type</th>
                <th>Status</th>
                <th class="text-end" style="width: 120px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($taxes_list)): ?>
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">
                    No tax rates configured yet. Click "Add Tax Rate" to define VAT or sales tax.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($taxes_list as $i => $tax): ?>
                <tr>
                  <td><?= $offset + $i + 1 ?></td>
                  <td class="fw-bold text-dark"><?= htmlspecialchars((string)($tax['name'] ?? $tax['tax_name'] ?? '')) ?></td>
                  <td class="fw-bold text-primary"><?= htmlspecialchars((string)($tax['rate'] ?? '0')) ?>%</td>
                  <td>
                    <span class="badge bg-light text-dark border px-2 py-1">
                      <?= ucfirst((string)($tax['type'] ?? 'percentage')) ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge bg-<?= ($tax['status'] ?? 'active') == 'active' ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= ($tax['status'] ?? 'active') == 'active' ? 'success' : 'secondary' ?> border px-2 py-1">
                      <?= ucfirst((string)($tax['status'] ?? 'active')) ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <?php if (hasPermission('edit_taxes')): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick='openEditTaxModal(<?= json_encode($tax) ?>)' title="Edit Tax">
                      <i class="ti ti-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if (hasPermission('delete_taxes')): ?>
                    <a href="api/taxes/delete.php?id=<?= $tax['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this tax rate?')" title="Delete Tax">
                      <i class="ti ti-trash"></i>
                    </a>
                    <?php endif; ?>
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
          Showing <?= min($total_count, $offset + 1) ?> to <?= min($total_count, $offset + count($taxes_list)) ?> of <?= number_format($total_count) ?> tax rates
        </div>
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $page - 1 ?>"><i class="ti ti-chevron-left me-1"></i> Previous</a>
            </li>
            <li class="page-item disabled">
              <span class="page-link text-dark fw-bold">Page <?= $page ?> of <?= $total_pages ?></span>
            </li>
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $page + 1 ?>">Next <i class="ti ti-chevron-right ms-1"></i></a>
            </li>
          </ul>
        </nav>
      </div>
    </div>

    <!-- Add Tax Modal -->
    <div class="modal fade" id="addTaxModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-percentage me-2 text-primary"></i>Add Tax Rate</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/taxes/create.php">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label fw-semibold">Tax Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. VAT (16%)" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Rate (%) <span class="text-danger">*</span></label>
                <input type="number" name="rate" class="form-control" step="0.01" min="0" max="100" placeholder="16.00" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Calculation Type</label>
                <select name="type" class="form-select">
                  <option value="percentage">Percentage (%)</option>
                  <option value="fixed">Fixed Amount</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Tax</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Tax Modal -->
    <div class="modal fade" id="editTaxModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Tax Rate</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/taxes/update.php">
            <input type="hidden" name="id" id="editTaxId">
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label fw-semibold">Tax Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="editTaxName" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Rate (%) <span class="text-danger">*</span></label>
                <input type="number" name="rate" id="editTaxRate" class="form-control" step="0.01" min="0" max="100" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Calculation Type</label>
                <select name="type" id="editTaxType" class="form-select">
                  <option value="percentage">Percentage (%)</option>
                  <option value="fixed">Fixed Amount</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" id="editTaxStatus" class="form-select">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Update Tax</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function openEditTaxModal(tax) {
  if (!tax) return;
  document.getElementById('editTaxId').value = tax.id;
  document.getElementById('editTaxName').value = tax.name || tax.tax_name || '';
  document.getElementById('editTaxRate').value = tax.rate || '0';
  document.getElementById('editTaxType').value = tax.type || 'percentage';
  document.getElementById('editTaxStatus').value = tax.status || 'active';
  
  new bootstrap.Modal(document.getElementById('editTaxModal')).show();
}

function liveFilterTaxes(query) {
  var term = (query || '').toLowerCase().trim();
  var rows = document.querySelectorAll('#taxesTable tbody tr');
  rows.forEach(function(row) {
    var txt = row.innerText.toLowerCase();
    row.style.display = txt.includes(term) ? '' : 'none';
  });
}
</script>

<?php include_once 'inc/footer.php'; ?>
