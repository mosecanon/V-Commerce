<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_invoices');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$status_filter = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;

// Summary Stats
try {
    $stats = $pdo->prepare("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status IN ('draft','sent') THEN total_amount ELSE 0 END) AS outstanding,
        SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) AS received,
        SUM(CASE WHEN status = 'overdue' THEN total_amount ELSE 0 END) AS overdue
        FROM invoices WHERE tenant_id = ?");
    $stats->execute([$tenant_id]);
    $s = $stats->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $s = ['total'=>0,'outstanding'=>0,'received'=>0,'overdue'=>0]; }

// Fetch Invoices ordered by issue date DESC
try {
    $where = ["i.tenant_id = ?"];
    $params = [$tenant_id];

    if (!empty($status_filter)) {
        $where[] = "i.status = ?";
        $params[] = $status_filter;
    }

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $where[] = "(i.invoice_number LIKE ? OR c.name LIKE ? OR i.customer_name LIKE ? OR i.client_name LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $whereSql = implode(' AND ', $where);

    // Count for pagination
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM invoices i WHERE $whereSql");
    $cStmt->execute($params);
    $total_items = (int)$cStmt->fetchColumn();

    $total_pages = max(1, ceil($total_items / $per_page));
    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT i.*, c.name AS customer_name
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE $whereSql
        ORDER BY COALESCE(i.issue_date, i.invoice_date, i.created_at) DESC, i.id DESC
        LIMIT $per_page OFFSET $offset
    ");
    $stmt->execute($params);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $invoices = [];
    $total_items = 0;
    $total_pages = 1;
    $offset = 0;
}

$status_colors = ['draft'=>'secondary','sent'=>'info','paid'=>'success','overdue'=>'danger','cancelled'=>'dark','partial'=>'warning'];
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Client Invoices</h4>
        <h6>B2B Invoice &amp; Revenue Management</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <!-- Export Dropdown -->
        <?php if (hasPermission('export_invoices')): ?>
        <div class="dropdown">
          <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="ti ti-download me-1"></i> Export
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToCSV('invoicesTable', 'invoices_export.csv')"><i class="ti ti-file-spreadsheet me-2 text-success"></i> Export as CSV</a></li>
            <li><a class="dropdown-item" href="javascript:void(0);" onclick="exportTableToExcel('invoicesTable', 'invoices_export')"><i class="ti ti-file-text me-2 text-primary"></i> Export as Excel</a></li>
          </ul>
        </div>
        <?php endif; ?>

        <?php if (class_exists('EntitlementService') && EntitlementService::isFreePlan($tenant_id)): 
            $invEnt = EntitlementService::checkEntitlement($tenant_id, 'invoices');
            $badgeCls = $invEnt['allowed'] ? (($invEnt['used'] >= 24) ? 'bg-warning-subtle text-warning border-warning' : 'bg-light text-muted border') : 'bg-danger-subtle text-danger border-danger';
        ?>
        <span class="badge <?= $badgeCls ?> border px-2 py-2 fs-12 d-inline-flex align-items-center gap-1" title="Free Plan monthly allowance">
            <i class="ti ti-file-invoice"></i> <?= $invEnt['used'] ?> / <?= $invEnt['limit'] ?> Invoices this month
        </span>
        <?php endif; ?>

        <?php if (hasPermission('create_invoices')): ?>
        <a href="<?= url('crm-invoices/create') ?>" class="btn btn-primary">
          <i class="ti ti-plus me-1"></i> New Invoice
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
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Total Invoices</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-warning fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['outstanding'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Outstanding</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-success fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['received'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Paid / Received</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="text-danger fw-bolder" style="font-size: 1.85rem !important; font-weight: 800; line-height: 1.2;"><?= format_currency($s['overdue'] ?? 0) ?></div>
            <small class="text-muted fw-bold text-uppercase" style="font-size:11px; letter-spacing:0.5px;">Overdue</small>
          </div>
        </div>
      </div>
    </div>

    <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="ti ti-check-circle me-2"></i> Invoice created and saved successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold">All Client Invoices</h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="input-group input-group-sm" style="width: 250px;">
              <input type="text" name="search" id="invoiceSearchInput" class="form-control" placeholder="Search invoice #, customer..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterInvoices(this.value)">
              <?php if (!empty($search)): ?>
                <a href="crm-invoices.php<?= !empty($status_filter) ? '?status=' . urlencode($status_filter) : '' ?>" class="btn btn-outline-secondary" title="Clear Search"><i class="ti ti-x"></i></a>
              <?php endif; ?>
              <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
            </div>
            <select class="form-select form-select-sm" name="status" style="width:140px;" onchange="this.form.submit()">
              <option value="">All Statuses</option>
              <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Draft</option>
              <option value="sent" <?= $status_filter === 'sent' ? 'selected' : '' ?>>Sent</option>
              <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
              <option value="overdue" <?= $status_filter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
              <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
          </form>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 table-custom-data" id="invoicesTable">
            <thead class="table-light">
              <tr>
                <th>Invoice #</th>
                <th>Customer</th>
                <th>Issue Date</th>
                <th>Due Date</th>
                <th>Amount</th>
                <th>Paid</th>
                <th>Balance</th>
                <th>Stock</th>
                <th>Template</th>
                <th>Status</th>
                <th class="text-end no-export">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($invoices)): ?>
              <tr>
                <td colspan="11" class="text-center text-muted py-5">
                  <i class="ti ti-receipt-off fs-1 d-block mb-2 opacity-50"></i>
                  No invoices found matching criteria.
                </td>
              </tr>
              <?php else: ?>
              <?php foreach ($invoices as $inv): ?>
              <?php 
                $balance = ($inv['total_amount'] ?? 0) - ($inv['paid_amount'] ?? 0);
                $issue_dt = $inv['issue_date'] ?: ($inv['invoice_date'] ?: $inv['created_at']);
              ?>
              <tr class="invoice-row">
                <td><strong><?= htmlspecialchars((string)($inv['invoice_number'] ?? $inv['invoice_no'] ?? '')) ?></strong></td>
                <td><?= htmlspecialchars((string)($inv['customer_name'] ?: ($inv['client_name'] ?? 'N/A'))) ?></td>
                <td><?= !empty($issue_dt) ? date('d M Y', strtotime($issue_dt)) : '—' ?></td>
                <td><?= !empty($inv['due_date']) ? date('d M Y', strtotime($inv['due_date'])) : '—' ?></td>
                <td class="fw-bold"><?= format_currency($inv['total_amount'] ?? 0) ?></td>
                <td class="text-success"><?= format_currency($inv['paid_amount'] ?? 0) ?></td>
                <td class="<?= $balance > 0 ? 'text-danger fw-bold' : 'text-success' ?>"><?= format_currency(max(0, $balance)) ?></td>
                <td>
                  <?php if ($inv['deduct_stock'] ?? 0): ?>
                    <span class="badge bg-warning"><i class="ti ti-check me-1"></i>Yes</span>
                  <?php else: ?>
                    <span class="badge bg-light text-muted border">No</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge bg-light text-dark border"><?= ucfirst((string)($inv['template'] ?? 'modern')) ?></span></td>
                <td><span class="badge bg-<?= $status_colors[$inv['status'] ?? 'draft'] ?? 'secondary' ?>"><?= ucfirst((string)($inv['status'] ?? 'draft')) ?></span></td>
                <td class="text-end no-export">
                  <div class="btn-group btn-group-sm">
                    <a href="<?= url('crm-invoices/view/' . $inv['id']) ?>" class="btn btn-outline-primary" title="View"><i class="ti ti-eye"></i></a>
                    <?php if (hasPermission('print_invoices')): ?>
                    <a href="<?= url('download_pdf.php?type=invoice&id=' . $inv['id']) ?>" class="btn btn-outline-danger" title="Download PDF" target="_blank"><i class="ti ti-file-type-pdf"></i></a>
                    <?php endif; ?>
                    <?php if (hasPermission('edit_invoices')): ?>
                    <a href="<?= url('crm-invoices/edit/' . $inv['id']) ?>" class="btn btn-outline-secondary" title="Edit"><i class="ti ti-edit"></i></a>
                    <?php endif; ?>
                    <?php if (($inv['status'] ?? '') === 'paid' || ($inv['paid_amount'] ?? 0) > 0): ?>
                    <a href="crm-receipt-view.php?invoice_id=<?= $inv['id'] ?>" class="btn btn-outline-success" title="View / Print Official Receipt"><i class="ti ti-receipt"></i></a>
                    <?php endif; ?>
                    <?php if (($inv['status'] ?? 'draft') !== 'paid' && hasPermission('edit_invoices')): ?>
                    <button type="button" class="btn btn-outline-success" title="Record Payment / Mark Paid" onclick='openInvoicePaymentModal(<?= htmlspecialchars(json_encode([
                        "id" => $inv["id"],
                        "invoice_number" => $inv["invoice_number"] ?? $inv["invoice_no"] ?? ("INV-" . $inv["id"]),
                        "total_amount" => (float)$inv["total_amount"],
                        "paid_amount" => (float)($inv["paid_amount"] ?? 0),
                        "balance" => max(0, (float)$inv["total_amount"] - (float)($inv["paid_amount"] ?? 0)),
                        "customer_name" => $inv["customer_name"] ?: "Customer"
                    ]), ENT_QUOTES, "UTF-8") ?>)'><i class="ti ti-cash"></i></button>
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
            Showing <?= $total_items > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= number_format($total_items) ?> invoices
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
function liveFilterInvoices(query) {
    var filter = (query || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#invoicesTable tbody tr.invoice-row');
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

<!-- Record Invoice Payment Modal (Invoices List) -->
<div class="modal fade" id="listPaymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title text-white fw-bold">
          <i class="ti ti-cash me-2"></i> Record Invoice Payment
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="listPaymentForm">
        <input type="hidden" name="invoice_id" id="modalInvId">
        <div class="modal-body p-4">
          <div class="mb-3 text-center p-3 bg-light rounded border">
            <h6 class="fw-bold mb-1" id="modalInvTitle">Invoice #INV-0000</h6>
            <div class="text-muted small" id="modalCustName">Client Name</div>
            <div class="d-flex justify-content-around mt-2 pt-2 border-top">
              <div><small class="text-muted d-block">Total</small><strong id="modalInvTotal">KSh 0.00</strong></div>
              <div><small class="text-muted d-block">Paid</small><strong class="text-success" id="modalInvPaid">KSh 0.00</strong></div>
              <div><small class="text-muted d-block">Balance Due</small><strong class="text-danger" id="modalInvBal">KSh 0.00</strong></div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Payment Amount <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" name="amount" id="modalPayAmtInput" class="form-control form-control-lg fw-bold text-success" required oninput="calcListRemaining(this.value)">
            <div class="d-flex justify-content-between mt-1">
              <button type="button" class="btn btn-xs btn-outline-success" id="modalBtnFullPay">Full Balance</button>
              <small class="text-muted" id="modalRemainingNotice">Settle in full</small>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Mode of Payment</label>
            <div class="row g-2">
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="listModeMpesa" value="mpesa" checked onchange="toggleListMode('mpesa')">
                <label class="btn btn-outline-success w-100 py-2 d-flex flex-column align-items-center" for="listModeMpesa">
                  <i class="ti ti-device-mobile fs-4 mb-1"></i>
                  <span class="fw-bold fs-12">M-Pesa</span>
                </label>
              </div>
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="listModeBank" value="bank" onchange="toggleListMode('bank')">
                <label class="btn btn-outline-primary w-100 py-2 d-flex flex-column align-items-center" for="listModeBank">
                  <i class="ti ti-building-bank fs-4 mb-1"></i>
                  <span class="fw-bold fs-12">Bank</span>
                </label>
              </div>
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="listModeCash" value="cash" onchange="toggleListMode('cash')">
                <label class="btn btn-outline-warning w-100 py-2 d-flex flex-column align-items-center" for="listModeCash">
                  <i class="ti ti-cash fs-4 mb-1"></i>
                  <span class="fw-bold fs-12">Cash</span>
                </label>
              </div>
            </div>
          </div>

          <div class="mb-3" id="listTxCodeWrapper">
            <label class="form-label fw-bold" id="listTxCodeLabel">M-Pesa Transaction Code (Optional)</label>
            <input type="text" name="transaction_code" id="listTxCodeInput" class="form-control font-monospace text-uppercase" placeholder="e.g. QHD456XYZ9">
            <small class="text-muted" id="listTxCodeSub">Safaricom 10-character code</small>
          </div>

          <div class="mb-3 d-none" id="listCashWrapper">
            <label class="form-label fw-bold">Cash Received (Optional)</label>
            <input type="number" step="0.01" name="cash_tendered" id="listCashTendered" class="form-control" placeholder="Tendered amount" oninput="calcListChange(this.value)">
            <small class="text-muted d-block mt-1" id="listChangeDueNotice">Change: KSh 0.00</small>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small text-muted">Payment Date</label>
              <input type="datetime-local" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d\TH:i') ?>">
            </div>
            <div class="col-6">
              <label class="form-label small text-muted">Notes / Memo</label>
              <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional notes">
            </div>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="listChkReceipt" checked>
            <label class="form-check-label small fw-semibold" for="listChkReceipt">
              View official receipt immediately after recording
            </label>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="listSubmitBtn">
            <span class="btn-text"><i class="ti ti-check me-1"></i> Record &amp; Generate Receipt</span>
            <span class="spinner-border spinner-border-sm d-none" id="listPaymentSpinner"></span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let currentModalMaxBal = 0;

function openInvoicePaymentModal(inv) {
  currentModalMaxBal = inv.balance || 0;
  document.getElementById('modalInvId').value = inv.id;
  document.getElementById('modalInvTitle').innerText = 'Invoice #' + inv.invoice_number;
  document.getElementById('modalCustName').innerText = inv.customer_name || 'Customer';
  document.getElementById('modalInvTotal').innerText = '<?= $activeCurrency ?? "KSh" ?> ' + (inv.total_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
  document.getElementById('modalInvPaid').innerText = '<?= $activeCurrency ?? "KSh" ?> ' + (inv.paid_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
  document.getElementById('modalInvBal').innerText = '<?= $activeCurrency ?? "KSh" ?> ' + currentModalMaxBal.toLocaleString(undefined, {minimumFractionDigits: 2});

  document.getElementById('modalPayAmtInput').value = currentModalMaxBal;
  document.getElementById('modalPayAmtInput').max = currentModalMaxBal;
  calcListRemaining(currentModalMaxBal);

  document.getElementById('modalBtnFullPay').onclick = function() {
    document.getElementById('modalPayAmtInput').value = currentModalMaxBal;
    calcListRemaining(currentModalMaxBal);
  };

  new bootstrap.Modal(document.getElementById('listPaymentModal')).show();
}

function calcListRemaining(val) {
  const p = parseFloat(val) || 0;
  const rem = Math.max(0, currentModalMaxBal - p);
  const notice = document.getElementById('modalRemainingNotice');
  if (rem <= 0.001) {
    notice.innerHTML = '<span class="text-success fw-bold">&#10003; Settle in full</span>';
  } else {
    notice.innerHTML = '<span class="text-warning fw-bold">Partial (Bal: ' + rem.toLocaleString(undefined, {minimumFractionDigits: 2}) + ')</span>';
  }
}

function toggleListMode(mode) {
  const txWrap = document.getElementById('listTxCodeWrapper');
  const cashWrap = document.getElementById('listCashWrapper');
  const txLbl = document.getElementById('listTxCodeLabel');
  const txInput = document.getElementById('listTxCodeInput');
  const txSub = document.getElementById('listTxCodeSub');

  if (mode === 'mpesa') {
    txWrap.classList.remove('d-none');
    cashWrap.classList.add('d-none');
    txLbl.innerText = 'M-Pesa Transaction Code (Optional)';
    txInput.placeholder = 'e.g. QHD456XYZ9';
    txSub.innerText = 'Safaricom 10-character code';
  } else if (mode === 'bank') {
    txWrap.classList.remove('d-none');
    cashWrap.classList.add('d-none');
    txLbl.innerText = 'Bank Wire Reference (Optional)';
    txInput.placeholder = 'e.g. TXN-998822 or FT240...';
    txSub.innerText = 'Bank wire / RTGS / EFT transaction reference';
  } else if (mode === 'cash') {
    txWrap.classList.add('d-none');
    cashWrap.classList.remove('d-none');
  }
}

function calcListChange(val) {
  const tendered = parseFloat(val) || 0;
  const pay = parseFloat(document.getElementById('modalPayAmtInput').value) || 0;
  const change = Math.max(0, tendered - pay);
  document.getElementById('listChangeDueNotice').innerText = 'Change: <?= $activeCurrency ?? "KSh" ?> ' + change.toLocaleString(undefined, {minimumFractionDigits: 2});
}

document.getElementById('listPaymentForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = document.getElementById('listSubmitBtn');
  const spinner = document.getElementById('listPaymentSpinner');
  const btnText = btn.querySelector('.btn-text');

  btn.disabled = true;
  spinner.classList.remove('d-none');
  btnText.innerText = 'Processing...';

  const formData = new FormData(this);

  fetch('api/invoices/record-payment.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const redirectReceipt = document.getElementById('listChkReceipt').checked;
      if (redirectReceipt && (data.uuid || data.payment_id)) {
        window.location.href = data.uuid ? ('receipt/' + data.uuid) : ('crm-receipt-view.php?id=' + data.payment_id);
      } else {
        window.location.reload();
      }
    } else {
      alert(data.message || 'Error recording payment.');
      btn.disabled = false;
      spinner.classList.add('d-none');
      btnText.innerHTML = '<i class="ti ti-check me-1"></i> Record &amp; Generate Receipt';
    }
  })
  .catch(err => {
    console.error('Payment error:', err);
    alert('An unexpected network error occurred.');
    btn.disabled = false;
    spinner.classList.add('d-none');
    btnText.innerHTML = '<i class="ti ti-check me-1"></i> Record &amp; Generate Receipt';
  });
});
</script>
<?php include_once 'inc/footer.php'; ?>
