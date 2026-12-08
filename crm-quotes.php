<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_quotations');
include_once 'inc/navigation.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;

// Summary Stats
try {
    $stats = $pdo->prepare("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Draft' THEN total_amount ELSE 0 END) AS draft_val,
        SUM(CASE WHEN status = 'Accepted' THEN total_amount ELSE 0 END) AS accepted_val,
        SUM(CASE WHEN status = 'Expired' THEN total_amount ELSE 0 END) AS expired_val
        FROM quotations WHERE tenant_id = ?");
    $stats->execute([$tenant_id]);
    $s = $stats->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $s = ['total'=>0,'draft_val'=>0,'accepted_val'=>0,'expired_val'=>0]; }

$msg = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    requirePermission('delete_quotations');
    $del_id = (int)($_GET['id'] ?? 0);
    if ($del_id > 0) {
        try {
            $pdo->prepare("DELETE FROM quotations WHERE id = ? AND tenant_id = ?")->execute([$del_id, $tenant_id]);
            $msg = "Quotation deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting quotation: " . $e->getMessage();
        }
    }
}

// Quotations Query ordered by issue date DESC
try {
    $where = ["q.tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($status_filter)) {
        $where[] = "q.status = ?";
        $params[] = $status_filter;
    }

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $where[] = "(q.quotation_number LIKE ? OR c.name LIKE ? OR q.customer_name LIKE ? OR q.client_name LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $whereSql = implode(' AND ', $where);

    // Count for pagination
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM quotations q WHERE $whereSql");
    $cStmt->execute($params);
    $total_items = (int)$cStmt->fetchColumn();

    $total_pages = max(1, ceil($total_items / $per_page));
    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT q.*, c.name AS customer_name 
        FROM quotations q 
        LEFT JOIN customers c ON q.customer_id = c.id 
        WHERE $whereSql 
        ORDER BY COALESCE(q.issue_date, q.quotation_date, q.created_at) DESC, q.id DESC
        LIMIT $per_page OFFSET $offset
    ");
    $stmt->execute($params);
    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $quotes = [];
    $total_items = 0;
    $total_pages = 1;
    $offset = 0;
}

$status_colors = ['Draft'=>'secondary','Sent'=>'info','Accepted'=>'success','Declined'=>'danger','Expired'=>'warning'];
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Quotations &amp; Estimates</h4>
        <h6>Manage Sales Quotations, Proposals &amp; Estimates</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <!-- Export Dropdown -->
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('quotesTable', 'quotations_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('quotesTable', 'quotations_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
          </ul>
        </div>

        <?php if (class_exists('EntitlementService') && EntitlementService::isFreePlan($tenant_id)): 
            $qEnt = EntitlementService::checkEntitlement($tenant_id, 'quotations');
            $badgeCls = $qEnt['allowed'] ? (($qEnt['used'] >= 16) ? 'bg-warning-subtle text-warning border-warning' : 'bg-light text-muted border') : 'bg-danger-subtle text-danger border-danger';
        ?>
        <span class="badge <?= $badgeCls ?> border px-2 py-2 fs-12 d-inline-flex align-items-center gap-1" title="Free Plan monthly allowance">
            <i class="ti ti-clipboard-list"></i> <?= $qEnt['used'] ?> / <?= $qEnt['limit'] ?> Quotations this month
        </span>
        <?php endif; ?>

        <?php if (hasPermission('create_quotations')): ?>
        <a href="<?= url('crm-quotes/create') ?>" class="btn btn-primary">
          <i class="ti ti-plus me-1"></i> New Quotation
        </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-primary fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($s['total'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Quotations</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-info fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['draft_val'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Draft / Pipeline</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-success fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['accepted_val'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Accepted Value</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-warning fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['expired_val'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Expired Value</small>
          </div>
        </div>
      </div>
    </div>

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
      <i class="ti ti-check-circle me-2"></i> Quotation created and saved successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold">All Quotations</h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="input-group input-group-sm" style="width: 250px;">
              <input type="text" name="search" id="quoteSearchInput" class="form-control" placeholder="Search quote #, customer..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterQuotes(this.value)">
              <?php if (!empty($search)): ?>
                <a href="crm-quotes.php<?= !empty($status_filter) ? '?status=' . urlencode($status_filter) : '' ?>" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
              <?php endif; ?>
              <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
            </div>
            <select class="form-select form-select-sm" name="status" style="width:140px;" onchange="this.form.submit()">
              <option value="">All Statuses</option>
              <option value="Draft" <?= $status_filter === 'Draft' ? 'selected' : '' ?>>Draft</option>
              <option value="Sent" <?= $status_filter === 'Sent' ? 'selected' : '' ?>>Sent</option>
              <option value="Accepted" <?= $status_filter === 'Accepted' ? 'selected' : '' ?>>Accepted</option>
              <option value="Declined" <?= $status_filter === 'Declined' ? 'selected' : '' ?>>Declined</option>
              <option value="Expired" <?= $status_filter === 'Expired' ? 'selected' : '' ?>>Expired</option>
            </select>
          </form>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 table-custom-data" id="quotesTable">
            <thead class="table-light">
              <tr>
                <th>Quote #</th>
                <th>Customer</th>
                <th>Subject</th>
                <th>Total Amount</th>
                <th>Template</th>
                <th>Status</th>
                <th>Issue Date</th>
                <th>Expiry Date</th>
                <th class="text-end no-export">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($quotes)): ?>
              <tr id="noQuotesRow">
                <td colspan="9" class="text-center text-muted py-5">
                  <i class="ti ti-file-dollar fs-1 d-block mb-2 opacity-50"></i>
                  No quotations found. Click "New Quotation" to create one.
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($quotes as $q): ?>
              <?php 
                $issue_dt = $q['issue_date'] ?: ($q['quotation_date'] ?: $q['created_at']);
              ?>
              <tr class="quote-row">
                <td><strong><?= htmlspecialchars((string)($q['quotation_number'] ?? $q['quote_no'] ?? '')) ?></strong></td>
                <td><?= htmlspecialchars((string)($q['customer_name'] ?: ($q['client_name'] ?? 'N/A'))) ?></td>
                <td><?= htmlspecialchars((string)($q['subject'] ?? 'Quotation')) ?></td>
                <td class="fw-bold"><?= format_currency($q['total_amount'] ?? $q['total'] ?? 0) ?></td>
                <td><span class="badge bg-light text-dark border"><?= ucfirst((string)($q['template'] ?? 'modern')) ?></span></td>
                <td><span class="badge bg-<?= $status_colors[$q['status'] ?? 'Draft'] ?? 'secondary' ?>"><?= $q['status'] ?? 'Draft' ?></span></td>
                <td><?= !empty($issue_dt) ? date('d M Y', strtotime($issue_dt)) : '—' ?></td>
                <td><?= !empty($q['valid_until']) ? date('d M Y', strtotime($q['valid_until'])) : (!empty($q['expiry_date']) ? date('d M Y', strtotime($q['expiry_date'])) : '—') ?></td>
                <td class="text-end no-export">
                  <div class="btn-group btn-group-sm">
                    <a href="<?= url('crm-quotes/view/' . $q['id']) ?>" class="btn btn-outline-primary" title="View"><i class="ti ti-eye"></i></a>
                    <?php if (hasPermission('edit_quotations') || hasPermission('create_quotations')): ?>
                    <a href="<?= url('crm-quotes/edit/' . $q['id']) ?>" class="btn btn-outline-warning" title="Edit"><i class="ti ti-edit"></i></a>
                    <?php endif; ?>
                    <?php if (hasPermission('create_invoices')): ?>
                    <a href="<?= url('crm-quotes/convert/' . $q['id']) ?>" class="btn btn-outline-success" title="Convert to Invoice" onclick="return confirm('Convert this quotation to an official invoice?')"><i class="ti ti-receipt"></i></a>
                    <?php endif; ?>
                    <a href="<?= url('download_pdf.php?type=quote&id=' . $q['id']) ?>" class="btn btn-outline-danger" title="Download PDF" target="_blank"><i class="ti ti-file-type-pdf"></i></a>
                    <?php if (hasPermission('delete_quotations')): ?>
                    <a href="crm-quotes.php?action=delete&id=<?= $q['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this quotation?')"><i class="ti ti-trash"></i></a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Custom Clean Pagination Bar matching Products -->
        <div class="pagination-container p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div class="text-muted small">
            Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> quotations
          </div>
          <div class="d-flex align-items-center gap-2">
            <?php 
            $queryParams = (!empty($status_filter) ? '&status=' . urlencode($status_filter) : '') . (!empty($search) ? '&search=' . urlencode($search) : '');
            ?>
            <?php if ($page > 1): ?>
              <a href="?page=<?= $page - 1 ?><?= $queryParams ?>" class="btn btn-outline-primary btn-sm"><i class="ti ti-chevron-left"></i> Previous</a>
            <?php else: ?>
              <button class="btn btn-outline-secondary btn-sm" disabled><i class="ti ti-chevron-left"></i> Previous</button>
            <?php endif; ?>

            <span class="badge bg-primary px-3 py-2">Page <?= $page ?> of <?= $total_pages ?></span>

            <?php if ($page < $total_pages): ?>
              <a href="?page=<?= $page + 1 ?><?= $queryParams ?>" class="btn btn-primary btn-sm">Next <i class="ti ti-chevron-right"></i></a>
            <?php else: ?>
              <button class="btn btn-secondary btn-sm" disabled>Next <i class="ti ti-chevron-right"></i></button>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<script>
function liveFilterQuotes(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#quotesTable tbody tr.quote-row');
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
<?php include_once 'inc/footer.php'; ?>
