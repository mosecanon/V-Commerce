<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_leads');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Action Handlers
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'delete' && !empty($_GET['id'])) {
    requirePermission('delete_leads');
    $delId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$delId, $tenant_id]);
        echo "<script>window.location.href='" . url('leads') . "?msg=deleted';</script>";
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($action === 'convert' && !empty($_GET['id'])) {
    requirePermission('edit_leads');
    $leadId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$leadId, $tenant_id]);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($lead) {
            $cust_code = 'CUST-' . date('Ymd') . '-' . rand(100, 999);
            $cStmt = $pdo->prepare("INSERT INTO customers (tenant_id, customer_code, name, email, phone, company, status, created_at) VALUES (?,?,?,?,?,?,'active',NOW())");
            $cStmt->execute([$tenant_id, $cust_code, $lead['name'], $lead['email'], $lead['phone'], $lead['company']]);
            $uStmt = $pdo->prepare("UPDATE leads SET status = 'Won', updated_at = NOW() WHERE id = ?");
            $uStmt->execute([$leadId]);
            echo "<script>window.location.href='" . url('customers') . "?converted=1';</script>";
            exit;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($action === 'edit_lead' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('edit_leads');
    $leadId = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE leads SET name = ?, company = ?, email = ?, phone = ?, value = ?, source = ?, status = ?, details = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
        $stmt->execute([
            trim($_POST['name'] ?? ''),
            trim($_POST['company'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['phone'] ?? ''),
            (float)($_POST['value'] ?? 0),
            $_POST['source'] ?? 'Other',
            $_POST['status'] ?? 'New',
            $_POST['notes'] ?? ($_POST['details'] ?? ''),
            $leadId,
            $tenant_id
        ]);
        echo "<script>window.location.href='" . url('leads') . "?msg=updated';</script>";
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$search = trim($_GET['search'] ?? '');
$status_colors = ['New'=>'primary','Contacted'=>'info','Qualified'=>'warning','Proposal'=>'secondary','Won'=>'success','Lost'=>'danger'];

// Fetch all leads or search-filtered leads
try {
    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE tenant_id = ? AND (name LIKE ? OR company LIKE ? OR email LIKE ? OR phone LIKE ?) ORDER BY created_at DESC");
        $stmt->execute([$tenant_id, "%$search%", "%$search%", "%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE tenant_id = ? ORDER BY created_at DESC");
        $stmt->execute([$tenant_id]);
    }
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $leads = [];
}

// Stats
$total_leads = count($leads);
$won_leads = count(array_filter($leads, fn($l) => in_array($l['status'] ?? '', ['Qualified', 'Won'])));
$pipeline_val = array_sum(array_column($leads, 'value'));

// Pagination logic
$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$total_items = $total_leads;
$total_pages = max(1, ceil($total_items / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$paged_leads = array_slice($leads, $offset, $per_page);
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Leads Pipeline</h4>
        <h6>Manage Sales Leads, Inquiries & Customer Opportunities</h6>
      </div>
      <div class="page-btn">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Home</a></li><li class="breadcrumb-item"><a href="javascript:void(0)">CRM</a></li><li class="breadcrumb-item active">Leads</li>
          </ol>
        </nav>
      </div>
    </div>

    <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="ti ti-check-circle me-2"></i> Lead added to pipeline successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="ti ti-check-circle me-2"></i> Lead details updated successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
      <i class="ti ti-info-circle me-2"></i> Lead removed from pipeline.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php elseif (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="ti ti-alert-triangle me-2"></i> <?= htmlspecialchars($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="card border-0 shadow-sm text-center">
          <div class="card-body py-3">
            <div class="text-primary fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($total_leads) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Leads</small>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm text-center">
          <div class="card-body py-3">
            <div class="text-success fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= number_format($won_leads) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Qualified / Won</small>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm text-center">
          <div class="card-body py-3">
            <div class="text-info fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($pipeline_val) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Pipeline Value</small>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 bg-white">
        <h5 class="mb-0 fw-bold"><i class="ti ti-speakerphone me-2 text-primary"></i>All Leads</h5>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <form method="GET" class="d-flex align-items-center">
            <div class="input-group" style="max-width: 260px;">
              <span class="input-group-text bg-light border-end-0"><i class="ti ti-search text-muted"></i></span>
              <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search leads..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterLeads(this.value)">
            </div>
            <?php if (!empty($search)): ?>
              <a href="<?= url('leads') ?>" class="btn btn-outline-secondary btn-sm ms-2" title="Clear Search"><i class="ti ti-x"></i></a>
            <?php endif; ?>
          </form>
          <?php if (hasPermission('export_leads')): ?>
          <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
              <i class="ti ti-download me-1"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('leadsTable', 'leads_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
              <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('leadsTable', 'leads_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php if (hasPermission('create_leads')): ?>
          <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLeadModal">
            <i class="ti ti-plus me-1"></i> Add Lead
          </button>
          <?php endif; ?>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 table-custom-data" id="leadsTable">
            <thead class="table-light">
              <tr>
                <th style="width: 50px;">#</th>
                <th>Name</th>
                <th>Company</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Value</th>
                <th>Source</th>
                <th>Status</th>
                <th>Date</th>
                <th class="text-end" style="width: 140px;">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($paged_leads)): ?>
            <tr class="no-leads-row"><td colspan="10" class="text-center text-muted py-5"><i class="ti ti-speakerphone-off fs-1 d-block mb-2 text-muted"></i>No leads found in pipeline.</td></tr>
            <?php else: ?>
            <?php foreach ($paged_leads as $i => $l): ?>
              <tr class="lead-row">
                <td><?= $offset + $i + 1 ?></td>
                <td><strong class="lead-name text-dark"><?= htmlspecialchars((string)($l['name'] ?? '')) ?></strong></td>
                <td class="lead-company"><?= htmlspecialchars((string)($l['company'] ?? '—')) ?></td>
                <td class="lead-email"><?= htmlspecialchars((string)($l['email'] ?? '—')) ?></td>
                <td class="lead-phone"><?= htmlspecialchars((string)($l['phone'] ?? '—')) ?></td>
                <td class="fw-bold text-primary"><?= format_currency((float)($l['value'] ?? 0)) ?></td>
                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($l['source'] ?? 'Direct')) ?></span></td>
                <td><span class="badge bg-<?= $status_colors[$l['status']] ?? 'secondary' ?> lead-status"><?= htmlspecialchars((string)($l['status'] ?? 'New')) ?></span></td>
                <td><?= date('d M Y', strtotime($l['created_at'] ?? 'now')) ?></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <?php if (($l['status'] ?? '') !== 'Won' && hasPermission('edit_leads')): ?>
                    <a href="?action=convert&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-success" 
                      onclick="return confirm('Convert lead \'<?= htmlspecialchars(addslashes((string)$l['name']), ENT_QUOTES) ?>\' to an active Customer?');" 
                      title="Convert to Customer">
                      <i class="ti ti-user-check"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (hasPermission('edit_leads')): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-lead" 
                      data-bs-toggle="modal" data-bs-target="#editLeadModal"
                      data-id="<?= $l['id'] ?>"
                      data-name="<?= htmlspecialchars((string)($l['name'] ?? ''), ENT_QUOTES) ?>"
                      data-company="<?= htmlspecialchars((string)($l['company'] ?? ''), ENT_QUOTES) ?>"
                      data-email="<?= htmlspecialchars((string)($l['email'] ?? ''), ENT_QUOTES) ?>"
                      data-phone="<?= htmlspecialchars((string)($l['phone'] ?? ''), ENT_QUOTES) ?>"
                      data-value="<?= (float)($l['value'] ?? 0) ?>"
                      data-source="<?= htmlspecialchars((string)($l['source'] ?? 'Other'), ENT_QUOTES) ?>"
                      data-status="<?= htmlspecialchars((string)($l['status'] ?? 'New'), ENT_QUOTES) ?>"
                      data-details="<?= htmlspecialchars((string)($l['details'] ?? ''), ENT_QUOTES) ?>"
                      title="Edit Lead">
                      <i class="ti ti-edit"></i>
                    </button>
                    <?php endif; ?>
                    <?php if (hasPermission('delete_leads')): ?>
                    <a href="?action=delete&id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-danger" 
                      onclick="return confirm('Are you sure you want to delete lead \'<?= htmlspecialchars(addslashes((string)$l['name']), ENT_QUOTES) ?>\'?');" 
                      title="Delete Lead">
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

        <!-- Custom Pagination -->
        <div class="pagination-container p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div class="text-muted small">
            Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> leads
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

    <!-- Add Lead Modal -->
    <div class="modal fade" id="addLeadModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-user-plus me-2 text-primary"></i>Add New Lead</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="api/leads/create.php">
            <input type="hidden" name="tenant_id" value="<?= $tenant_id ?>">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control" placeholder="e.g. John Doe" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Company</label>
                  <input type="text" name="company" class="form-control" placeholder="Company Name">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Email</label>
                  <input type="email" name="email" class="form-control" placeholder="john@example.com">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Phone</label>
                  <input type="text" name="phone" class="form-control" placeholder="+254 700 000 000">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Lead Value</label>
                  <input type="number" name="value" step="0.01" class="form-control" value="0.00">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Source</label>
                  <select name="source" class="form-select">
                    <option value="Website">Website</option>
                    <option value="Referral">Referral</option>
                    <option value="Social Media">Social Media</option>
                    <option value="Cold Call">Cold Call</option>
                    <option value="Email">Email</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Status</label>
                  <select name="status" class="form-select">
                    <option value="New">New</option>
                    <option value="Contacted">Contacted</option>
                    <option value="Qualified">Qualified</option>
                    <option value="Proposal">Proposal</option>
                    <option value="Won">Won</option>
                    <option value="Lost">Lost</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Assigned To (User ID)</label>
                  <input type="number" name="assigned_to" class="form-control" value="<?= $user_id ?>">
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Notes / Details</label>
                  <textarea name="notes" class="form-control" rows="3" placeholder="Context about customer needs, project scope..."></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Save Lead</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Edit Lead Modal -->
    <div class="modal fade" id="editLeadModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
          <div class="modal-header">
            <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Lead</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="">
            <input type="hidden" name="action" value="edit_lead">
            <input type="hidden" name="id" id="edit_lead_id" value="">
            <div class="modal-body p-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" id="edit_lead_name" class="form-control" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Company</label>
                  <input type="text" name="company" id="edit_lead_company" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Email</label>
                  <input type="email" name="email" id="edit_lead_email" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Phone</label>
                  <input type="text" name="phone" id="edit_lead_phone" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Lead Value</label>
                  <input type="number" name="value" id="edit_lead_value" step="0.01" class="form-control">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Source</label>
                  <select name="source" id="edit_lead_source" class="form-select">
                    <option value="Website">Website</option>
                    <option value="Referral">Referral</option>
                    <option value="Social Media">Social Media</option>
                    <option value="Cold Call">Cold Call</option>
                    <option value="Email">Email</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Status</label>
                  <select name="status" id="edit_lead_status" class="form-select">
                    <option value="New">New</option>
                    <option value="Contacted">Contacted</option>
                    <option value="Qualified">Qualified</option>
                    <option value="Proposal">Proposal</option>
                    <option value="Won">Won</option>
                    <option value="Lost">Lost</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">Notes / Details</label>
                  <textarea name="details" id="edit_lead_details" class="form-control" rows="3"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1"></i> Update Lead</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function liveFilterLeads(query) {
  var term = query.toLowerCase().trim();
  var rows = document.querySelectorAll('.lead-row');
  rows.forEach(function(row) {
    var text = row.textContent.toLowerCase();
    row.style.display = text.indexOf(term) !== -1 ? '' : 'none';
  });
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.btn-edit-lead').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('edit_lead_id').value = this.getAttribute('data-id') || '';
      document.getElementById('edit_lead_name').value = this.getAttribute('data-name') || '';
      document.getElementById('edit_lead_company').value = this.getAttribute('data-company') || '';
      document.getElementById('edit_lead_email').value = this.getAttribute('data-email') || '';
      document.getElementById('edit_lead_phone').value = this.getAttribute('data-phone') || '';
      document.getElementById('edit_lead_value').value = this.getAttribute('data-value') || '0.00';
      document.getElementById('edit_lead_source').value = this.getAttribute('data-source') || 'Other';
      document.getElementById('edit_lead_status').value = this.getAttribute('data-status') || 'New';
      document.getElementById('edit_lead_details').value = this.getAttribute('data-details') || '';
    });
  });
});
</script>

<?php include_once 'inc/footer.php'; ?>

