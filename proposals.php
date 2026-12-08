<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_proposals');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Action Handlers
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'delete' && !empty($_GET['id'])) {
    requirePermission('delete_proposals');
    $delId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM proposals WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$delId, $tenant_id]);
        echo "<script>window.location.href='" . url('proposals') . "?msg=deleted';</script>";
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($action === 'edit_proposal' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('edit_proposals');
    $propId = (int)($_POST['id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $customer_id = (int)($_POST['customer_id'] ?? 0) ?: null;
    $total_amount = (float)($_POST['total_amount'] ?? 0);
    $status = $_POST['status'] ?? 'Draft';
    $issue_date = !empty($_POST['issue_date']) ? $_POST['issue_date'] : date('Y-m-d');
    $valid_until = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;
    $content = $_POST['notes'] ?? ($_POST['content'] ?? '');

    try {
        $stmt = $pdo->prepare("UPDATE proposals SET subject = ?, customer_id = ?, total_amount = ?, status = ?, issue_date = ?, valid_until = ?, content = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$subject, $customer_id, $total_amount, $status, $issue_date, $valid_until, $content, $propId, $tenant_id]);
        echo "<script>window.location.href='" . url('proposals') . "?msg=updated';</script>";
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Status color badges
$status_colors = [
    'Draft' => 'secondary',
    'Sent' => 'info',
    'Accepted' => 'success',
    'Rejected' => 'danger',
    'Expired' => 'warning'
];

$search = trim($_GET['search'] ?? '');

// Stats calculation
$stat_total_count = 0;
$stat_total_value = 0;
$stat_accepted_value = 0;
$stat_pending_count = 0;

try {
    $sStmt = $pdo->prepare("SELECT COUNT(*) as total_cnt, COALESCE(SUM(total_amount), 0) as total_val, COALESCE(SUM(CASE WHEN status = 'Accepted' THEN total_amount ELSE 0 END), 0) as accepted_val, SUM(CASE WHEN status IN ('Draft', 'Sent') THEN 1 ELSE 0 END) as pending_cnt FROM proposals WHERE tenant_id = ?");
    $sStmt->execute([$tenant_id]);
    $sData = $sStmt->fetch(PDO::FETCH_ASSOC);
    if ($sData) {
        $stat_total_count = (int)$sData['total_cnt'];
        $stat_total_value = (float)$sData['total_val'];
        $stat_accepted_value = (float)$sData['accepted_val'];
        $stat_pending_count = (int)$sData['pending_cnt'];
    }
} catch (Exception $e) {}

// Search count if searching
$filtered_count = $stat_total_count;
if ($search !== '') {
    try {
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM proposals p LEFT JOIN customers c ON p.customer_id = c.id WHERE p.tenant_id = ? AND (p.subject LIKE ? OR p.proposal_number LIKE ? OR c.name LIKE ?)");
        $cStmt->execute([$tenant_id, "%$search%", "%$search%", "%$search%"]);
        $filtered_count = (int)$cStmt->fetchColumn();
    } catch (Exception $e) {}
}

// Pagination
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total_pages = max(1, ceil($filtered_count / $per_page));

// Fetch paginated proposals
try {
    if ($search !== '') {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS customer_name 
            FROM proposals p 
            LEFT JOIN customers c ON p.customer_id = c.id 
            WHERE p.tenant_id = ? 
              AND (p.subject LIKE ? OR p.proposal_number LIKE ? OR c.name LIKE ?)
            ORDER BY p.created_at DESC 
            LIMIT $per_page OFFSET $offset
        ");
        $stmt->execute([$tenant_id, "%$search%", "%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS customer_name 
            FROM proposals p 
            LEFT JOIN customers c ON p.customer_id = c.id 
            WHERE p.tenant_id = ? 
            ORDER BY p.created_at DESC 
            LIMIT $per_page OFFSET $offset
        ");
        $stmt->execute([$tenant_id]);
    }
    $proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $proposals = [];
}

// Customers for modal
try {
    $cust_stmt = $pdo->prepare("SELECT id, name FROM customers WHERE tenant_id = ? ORDER BY name");
    $cust_stmt->execute([$tenant_id]);
    $customers = $cust_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $customers = [];
}
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Proposals & Deals</h4>
        <h6>Manage Commercial Proposals, Quotations & Customer Deals</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <?php if (hasPermission('export_proposals')): ?>
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToCSV('proposalsTable', 'proposals.csv')"><i class="ti ti-file-type-csv me-2 text-primary"></i> Export to CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportTableToExcel('proposalsTable', 'proposals.xlsx')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export to Excel</a></li>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (hasPermission('create_proposals')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProposalModal">
          <i class="ti ti-plus me-1"></i> New Proposal
        </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (isset($_GET['created'])): ?>
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="ti ti-circle-check fs-5 me-2"></i><strong>Success!</strong> Proposal created successfully.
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
        <div class="card shadow-sm border-0 border-start border-primary border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Total Proposals</span>
                <h3 class="fw-bolder text-dark mb-0 mt-2" style="font-size:32px;"><?= number_format($stat_total_count) ?></h3>
              </div>
              <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                <i class="ti ti-file-description fs-2"></i>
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
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Pipeline Value</span>
                <h3 class="fw-bolder text-info mb-0 mt-2" style="font-size:28px;"><?= format_currency($stat_total_value) ?></h3>
              </div>
              <div class="rounded-circle bg-info bg-opacity-10 text-info p-3">
                <i class="ti ti-chart-bar fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0 border-start border-success border-4 mb-0">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Accepted Value</span>
                <h3 class="fw-bolder text-success mb-0 mt-2" style="font-size:28px;"><?= format_currency($stat_accepted_value) ?></h3>
              </div>
              <div class="rounded-circle bg-success bg-opacity-10 text-success p-3">
                <i class="ti ti-circle-check fs-2"></i>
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
                <span class="text-muted text-uppercase fw-semibold" style="font-size:12px; letter-spacing:0.5px;">Pending / Sent</span>
                <h3 class="fw-bolder text-warning mb-0 mt-2" style="font-size:32px;"><?= number_format($stat_pending_count) ?></h3>
              </div>
              <div class="rounded-circle bg-warning bg-opacity-10 text-warning p-3">
                <i class="ti ti-clock-hour-4 fs-2"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Data Table Card -->
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-bold"><i class="ti ti-file-text me-2 text-primary"></i>All Proposals & Deals</h5>
        <div class="d-flex align-items-center gap-2">
          <form method="GET" class="d-flex align-items-center">
            <div class="input-group" style="max-width: 280px;">
              <span class="input-group-text bg-light border-end-0"><i class="ti ti-search text-muted"></i></span>
              <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search proposals..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterProposals(this.value)">
            </div>
            <?php if (!empty($search)): ?>
              <a href="<?= url('proposals') ?>" class="btn btn-outline-secondary btn-sm ms-2" title="Clear Search"><i class="ti ti-x"></i></a>
            <?php endif; ?>
          </form>
          <span class="badge bg-light text-secondary border px-3 py-2">
            Page <?= $page ?> of <?= $total_pages ?> &bull; <?= number_format($filtered_count) ?> Total
          </span>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom-data mb-0" id="proposalsTable">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Subject</th>
                <th>Customer</th>
                <th>Total Value</th>
                <th>Status</th>
                <th>Issue Date</th>
                <th>Valid Until</th>
                <th class="text-end" style="width: 110px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($proposals)): ?>
                <tr class="no-proposals-row">
                  <td colspan="8" class="text-center py-4 text-muted">
                    <i class="ti ti-file-off fs-1 d-block mb-2 text-muted"></i>
                    No proposals recorded yet. Click "New Proposal" to create one.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($proposals as $i => $p): ?>
                <tr class="proposal-row">
                  <td><?= $offset + $i + 1 ?></td>
                  <td class="fw-bold text-dark proposal-subject"><?= htmlspecialchars((string)($p['subject'] ?? 'Untitled Proposal')) ?></td>
                  <td class="proposal-customer"><?= htmlspecialchars((string)($p['customer_name'] ?? 'Walk-in / None')) ?></td>
                  <td class="fw-bold text-primary"><?= format_currency((float)($p['total_amount'] ?? $p['amount'] ?? 0)) ?></td>
                  <td>
                    <span class="badge bg-<?= $status_colors[$p['status']] ?? 'secondary' ?> px-2 py-1 proposal-status">
                      <?= htmlspecialchars((string)($p['status'] ?? 'Draft')) ?>
                    </span>
                  </td>
                  <td><?= !empty($p['issue_date']) ? date('d M Y', strtotime($p['issue_date'])) : '-' ?></td>
                  <td><?= !empty($p['valid_until']) ? date('d M Y', strtotime($p['valid_until'])) : '-' ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <?php if (hasPermission('edit_proposals')): ?>
                      <button type="button" class="btn btn-sm btn-outline-primary btn-edit-proposal" 
                        data-bs-toggle="modal" data-bs-target="#editProposalModal"
                        data-id="<?= $p['id'] ?>"
                        data-subject="<?= htmlspecialchars((string)($p['subject'] ?? ''), ENT_QUOTES) ?>"
                        data-customer="<?= (int)($p['customer_id'] ?? 0) ?>"
                        data-amount="<?= (float)($p['total_amount'] ?? 0) ?>"
                        data-status="<?= htmlspecialchars((string)($p['status'] ?? 'Draft'), ENT_QUOTES) ?>"
                        data-issue="<?= htmlspecialchars((string)($p['issue_date'] ?? ''), ENT_QUOTES) ?>"
                        data-valid="<?= htmlspecialchars((string)($p['valid_until'] ?? ''), ENT_QUOTES) ?>"
                        data-content="<?= htmlspecialchars((string)($p['content'] ?? ''), ENT_QUOTES) ?>"
                        title="Edit Proposal">
                        <i class="ti ti-edit"></i>
                      </button>
                      <?php endif; ?>
                      <?php if (hasPermission('delete_proposals')): ?>
                      <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" 
                        onclick="return confirm('Are you sure you want to delete proposal \'<?= htmlspecialchars(addslashes((string)($p['subject'] ?? 'Proposal')), ENT_QUOTES) ?>\'?');" 
                        title="Delete Proposal">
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
          Showing <?= min($filtered_count, $offset + 1) ?> to <?= min($filtered_count, $offset + count($proposals)) ?> of <?= number_format($filtered_count) ?> proposals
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

    <!-- Add Proposal Modal -->
    <div class="modal fade" id="addProposalModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-file-plus me-2 text-primary"></i>New Proposal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/proposals/create.php">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Subject / Title <span class="text-danger">*</span></label>
                  <input type="text" name="subject" class="form-control" placeholder="e.g. Website Redesign & POS Integration Contract" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Customer</label>
                  <select name="customer_id" class="form-select">
                    <option value="">-- Select Customer --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars((string)($c['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Total Amount <span class="text-danger">*</span></label>
                  <input type="number" name="total_amount" class="form-control" step="0.01" placeholder="0.00" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Status</label>
                  <select name="status" class="form-select">
                    <option value="Draft">Draft</option>
                    <option value="Sent">Sent</option>
                    <option value="Accepted">Accepted</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Expired">Expired</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Issue Date</label>
                  <input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Valid Until</label>
                  <input type="date" name="valid_until" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Proposal Summary / Content</label>
                  <textarea name="notes" class="form-control" rows="3" placeholder="Provide context, terms or delivery timeline..."></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Proposal</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Proposal Modal -->
    <div class="modal fade" id="editProposalModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Proposal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="">
            <input type="hidden" name="action" value="edit_proposal">
            <input type="hidden" name="id" id="edit_prop_id" value="">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-semibold">Subject / Title <span class="text-danger">*</span></label>
                  <input type="text" name="subject" id="edit_prop_subject" class="form-control" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Customer</label>
                  <select name="customer_id" id="edit_prop_customer" class="form-select">
                    <option value="">-- Select Customer --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars((string)($c['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Total Amount <span class="text-danger">*</span></label>
                  <input type="number" name="total_amount" id="edit_prop_amount" class="form-control" step="0.01" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Status</label>
                  <select name="status" id="edit_prop_status" class="form-select">
                    <option value="Draft">Draft</option>
                    <option value="Sent">Sent</option>
                    <option value="Accepted">Accepted</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Expired">Expired</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Issue Date</label>
                  <input type="date" name="issue_date" id="edit_prop_issue" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Valid Until</label>
                  <input type="date" name="valid_until" id="edit_prop_valid" class="form-control">
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Proposal Summary / Content</label>
                  <textarea name="content" id="edit_prop_content" class="form-control" rows="3"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Update Proposal</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function liveFilterProposals(query) {
  var term = query.toLowerCase().trim();
  var rows = document.querySelectorAll('.proposal-row');
  rows.forEach(function(row) {
    var text = row.textContent.toLowerCase();
    row.style.display = text.indexOf(term) !== -1 ? '' : 'none';
  });
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.btn-edit-proposal').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('edit_prop_id').value = this.getAttribute('data-id') || '';
      document.getElementById('edit_prop_subject').value = this.getAttribute('data-subject') || '';
      document.getElementById('edit_prop_customer').value = this.getAttribute('data-customer') || '';
      document.getElementById('edit_prop_amount').value = this.getAttribute('data-amount') || '';
      document.getElementById('edit_prop_status').value = this.getAttribute('data-status') || 'Draft';
      document.getElementById('edit_prop_issue').value = this.getAttribute('data-issue') || '';
      document.getElementById('edit_prop_valid').value = this.getAttribute('data-valid') || '';
      document.getElementById('edit_prop_content').value = this.getAttribute('data-content') || '';
    });
  });
});
</script>

<?php include_once 'inc/footer.php'; ?>

