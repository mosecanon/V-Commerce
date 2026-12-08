<?php
include_once 'inc/dbconn.php';
global $pdo;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$rawIdentifier = trim($_GET['uuid'] ?? ($_GET['id'] ?? ($_GET['params'][0] ?? '')));
$invoice_id = (int)($_GET['invoice_id'] ?? 0);

if (empty($rawIdentifier) && $invoice_id > 0) {
    // Fetch latest payment for this invoice
    $pStmt = $pdo->prepare("SELECT uuid FROM invoice_payments WHERE invoice_id = ? " . ($tenant_id > 0 ? "AND tenant_id = ?" : "") . " ORDER BY id DESC LIMIT 1");
    $pStmt->execute($tenant_id > 0 ? [$invoice_id, $tenant_id] : [$invoice_id]);
    $rawIdentifier = (string)$pStmt->fetchColumn();
}

if (empty($rawIdentifier)) {
    echo "<div class='alert alert-danger m-4'>Receipt reference not provided.</div>";
    exit;
}

$isUuid = preg_match('/^[0-9a-fA-F\-]{36}$/', $rawIdentifier);
$isLoggedIn = !empty($_SESSION['uid']) && !empty($_SESSION['tenant_id']);

// If accessed by numeric ID without login, require authentication to protect IDOR
if (!$isUuid && !$isLoggedIn) {
    require_once __DIR__ . '/api/auth/permission_helper.php';
    requirePermission('read_invoices');
}

if ($isLoggedIn) {
    include_once 'inc/navigation.php';
}

if ($isUuid) {
    $stmt = $pdo->prepare("
        SELECT ip.*, 
               i.invoice_number, i.total_amount, i.paid_amount, i.amount_due, i.status AS invoice_status,
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), i.client_name, i.customer_name) AS customer_name,
               COALESCE(c.email, i.client_email) AS customer_email,
               COALESCE(c.phone, i.client_phone) AS customer_phone,
               COALESCE(c.address, c.address_line1, i.client_address) AS customer_address,
               COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name,
               COALESCE(cp.email, t.email) AS comp_email,
               COALESCE(cp.phone, t.phone) AS comp_phone,
               COALESCE(cp.address, t.address) AS comp_address,
               cp.tax_pin,
               COALESCE(cp.logo, t.logo) AS comp_logo,
               u.name AS user_name, u.username
        FROM invoice_payments ip
        INNER JOIN invoices i ON ip.invoice_id = i.id
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = ip.tenant_id
        LEFT JOIN tenants t ON t.id = ip.tenant_id
        LEFT JOIN users u ON ip.created_by = u.id
        WHERE ip.uuid = ?
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute([$rawIdentifier]);
} else {
    $id = (int)$rawIdentifier;
    $stmt = $pdo->prepare("
        SELECT ip.*, 
               i.invoice_number, i.total_amount, i.paid_amount, i.amount_due, i.status AS invoice_status,
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), i.client_name, i.customer_name) AS customer_name,
               COALESCE(c.email, i.client_email) AS customer_email,
               COALESCE(c.phone, i.client_phone) AS customer_phone,
               COALESCE(c.address, c.address_line1, i.client_address) AS customer_address,
               COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name,
               COALESCE(cp.email, t.email) AS comp_email,
               COALESCE(cp.phone, t.phone) AS comp_phone,
               COALESCE(cp.address, t.address) AS comp_address,
               cp.tax_pin,
               COALESCE(cp.logo, t.logo) AS comp_logo,
               u.name AS user_name, u.username
        FROM invoice_payments ip
        INNER JOIN invoices i ON ip.invoice_id = i.id
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = ip.tenant_id
        LEFT JOIN tenants t ON t.id = ip.tenant_id
        LEFT JOIN users u ON ip.created_by = u.id
        WHERE ip.id = ? " . ($tenant_id > 0 ? "AND ip.tenant_id = ?" : "") . "
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute($tenant_id > 0 ? [$id, $tenant_id] : [$id]);
}
$rcp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rcp) {
    echo "<div class='alert alert-danger m-4'>Official Receipt not found or access denied.</div>";
    if ($isLoggedIn) include_once 'inc/footer.php';
    exit;
}

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($rcp['tenant_id']) : ['code'=>'KES','symbol'=>'KSh'];
$symbol = $currInfo['symbol'] ?: 'KSh';
$receiptNo = $rcp['receipt_no'] ?: ('RCP-' . str_pad($rcp['id'], 5, '0', STR_PAD_LEFT));
$invNum = $rcp['invoice_number'] ?: ('INV-' . $rcp['invoice_id']);
$datePaid = !empty($rcp['paid_at']) ? date('d M Y, h:i A', strtotime($rcp['paid_at'])) : date('d M Y, h:i A');

$amtPaid = (float)$rcp['amount_paid'];
$invTotal = (float)$rcp['total_amount'];
$invPaid = (float)$rcp['paid_amount'];
$invBal = max(0, $invTotal - $invPaid);

// Fetch all installment payments for this invoice to let user select any receipt
$allPStmt = $pdo->prepare("
    SELECT id, uuid, receipt_no, amount_paid, mode_of_payment, transaction_code, paid_at 
    FROM invoice_payments 
    WHERE invoice_id = ? 
    ORDER BY id ASC
");
$allPStmt->execute([$rcp['invoice_id']]);
$allPayments = $allPStmt->fetchAll(PDO::FETCH_ASSOC);

// Clean PDF Download URL
$pdfDownloadUrl = !empty($rcp['uuid']) 
    ? url('pdf/receipt/' . $rcp['uuid']) 
    : url('download_receipt_pdf.php?id=' . $rcp['id']);

// Clean share text without web download links - PDF file is shared/attached directly
$shareCleanText = "Official Payment Receipt #{$receiptNo} from {$rcp['company_name']}\nAmount Paid: {$symbol} " . number_format($amtPaid, 2) . "\nInvoice: #{$invNum}\nMode: {$rcp['mode_of_payment']}" . ($rcp['transaction_code'] ? " (Ref: {$rcp['transaction_code']})" : "") . "\n\nPlease find the official PDF attached.";
$waText = urlencode($shareCleanText);
?>

<style>
/* In-Page Action Header & Dropdowns: elevated above document paper (z-index: 1) but below global header (z-index: 1040) */
.page-header {
  position: relative;
  z-index: 15;
}
.page-header .dropdown-menu {
  z-index: 25 !important;
}

.receipt-wrapper-paper {
  max-width: 780px;
  margin: 0 auto;
  background: #ffffff;
  border-radius: 12px;
  box-shadow: 0 15px 35px rgba(0,0,0,0.08), 0 3px 10px rgba(0,0,0,0.04);
  padding: 45px 50px;
  position: relative;
  border: 1px solid #e2e8f0;
  z-index: 1;
}
/* Centered Verified Stamp as requested by user */
.receipt-stamp-watermark {
  position: absolute;
  top: 36px;
  left: 50%;
  transform: translateX(-50%) rotate(-6deg);
  border: 3.5px solid #10b981;
  color: #10b981;
  font-size: 15px;
  font-weight: 800;
  text-transform: uppercase;
  padding: 6px 22px;
  border-radius: 8px;
  letter-spacing: 2px;
  opacity: 0.92;
  pointer-events: none;
  text-align: center;
  background: rgba(16, 185, 129, 0.06);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.12);
  z-index: 1; /* Keep inside receipt paper, never bleed above dropdown menus */
}
.hero-amount-card {
  background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
  border: 2px solid #86efac;
  border-radius: 12px;
  padding: 24px;
  text-align: center;
  margin-bottom: 30px;
}
/* High-contrast, polished receipt dropdown */
.receipt-dropdown-menu {
  min-width: 390px !important;
  max-width: 440px;
  padding: 10px !important;
  border-radius: 12px !important;
  border: 1px solid #cbd5e1 !important;
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.15), 0 4px 12px rgba(15, 23, 42, 0.08) !important;
  background: #ffffff !important;
}
.receipt-dropdown-item {
  display: block !important;
  text-decoration: none !important;
  padding: 11px 14px !important;
  border-radius: 9px !important;
  margin-bottom: 7px !important;
  border: 1.5px solid #e2e8f0 !important;
  background: #ffffff !important;
  transition: all 0.18s ease-in-out !important;
  color: #1e293b !important;
}
.receipt-dropdown-item:last-child {
  margin-bottom: 0 !important;
}
.receipt-dropdown-item:hover {
  background: #f8fafc !important;
  border-color: #94a3b8 !important;
  color: #0f172a !important;
  transform: translateY(-1px);
}
.receipt-dropdown-item.is-selected {
  background: #ecfdf5 !important;
  border-color: #059669 !important;
  box-shadow: 0 2px 6px rgba(5, 150, 105, 0.12) !important;
}
.receipt-dropdown-item.is-selected:hover {
  background: #d1fae5 !important;
  border-color: #047857 !important;
}
.receipt-dropdown-item.is-selected .r-title {
  color: #065f46 !important;
  font-weight: 700 !important;
}
.receipt-dropdown-item.is-selected .r-amount {
  color: #047857 !important;
  font-weight: 800 !important;
}
.receipt-dropdown-item.is-selected .r-meta {
  color: #065f46 !important;
  font-weight: 500 !important;
}
.receipt-dropdown-item .r-title {
  color: #1e293b !important;
  font-weight: 600;
  font-size: 13.5px;
}
.receipt-dropdown-item .r-amount {
  color: #0f172a !important;
  font-weight: 700;
  font-size: 14.5px;
}
.receipt-dropdown-item .r-meta {
  color: #64748b !important;
  font-size: 11.5px;
}
@media print {
  @page { size: auto; margin: 10mm; }
  body, html { background: #fff !important; color: #000 !important; }
  .sidebar, .header, .page-header, .page-btn, .breadcrumb, footer, .d-print-none, .main-wrapper > .header {
    display: none !important;
  }
  .page-wrapper { margin: 0 !important; padding: 0 !important; }
  .content { padding: 0 !important; }
  .receipt-wrapper-paper {
    box-shadow: none !important;
    border: none !important;
    padding: 0 !important;
    max-width: 100% !important;
  }
}
</style>

<div class="<?= $isLoggedIn ? 'page-wrapper' : 'p-3 p-md-5 bg-light min-vh-100' ?>">
  <div class="<?= $isLoggedIn ? 'content' : 'container' ?>">
    <div class="page-header d-print-none mb-3">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="page-title">
          <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 fw-bold">Receipt #<?= htmlspecialchars($receiptNo) ?></h4>
            <span class="badge bg-success px-2 py-1 fs-11 text-uppercase">&#10003; Paid &amp; Verified</span>
          </div>
          <h6 class="text-muted mb-0">
            <?php if ($isLoggedIn): ?>
              <a href="<?= url('crm-invoices') ?>">Invoices</a> &raquo; 
              <a href="<?= url('crm-invoices/view/' . $rcp['invoice_id']) ?>">Invoice #<?= htmlspecialchars($invNum) ?></a> &raquo; 
            <?php endif; ?>
            Official Payment Receipt
          </h6>
        </div>

        <div class="page-btn d-flex align-items-center gap-2 flex-wrap">
          <?php if ($isLoggedIn): ?>
          <a href="<?= url('crm-invoices/view/' . $rcp['invoice_id']) ?>" class="btn btn-outline-secondary">
            <i class="ti ti-arrow-left me-1"></i> Back to Invoice
          </a>
          <?php endif; ?>

          <!-- Receipt Selector Dropdown if multiple payments -->
          <?php if (!empty($allPayments) && count($allPayments) > 1): ?>
          <div class="dropdown">
            <button class="btn btn-outline-success dropdown-toggle d-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false" title="Switch installment receipt">
              <i class="ti ti-history me-1"></i> <span>Select Receipt (<?= count($allPayments) ?>)</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end receipt-dropdown-menu">
              <li>
                <div class="d-flex align-items-center justify-content-between px-2 py-1 mb-2 border-bottom pb-2">
                  <span class="text-uppercase fs-11 fw-bold text-muted">
                    <i class="ti ti-receipt me-1"></i> Installments (<?= count($allPayments) ?>)
                  </span>
                  <span class="badge bg-light text-muted border fs-11">Inv #<?= htmlspecialchars($invNum) ?></span>
                </div>
              </li>
              <?php foreach ($allPayments as $pIdx => $p): 
                $pUrl = !empty($p['uuid']) ? url('receipt/' . $p['uuid']) : url('crm-receipts/view/' . $p['id']);
                $isCurr = ($p['id'] == $rcp['id']);
              ?>
              <li>
                <a class="receipt-dropdown-item <?= $isCurr ? 'is-selected' : '' ?>" href="<?= $pUrl ?>">
                  <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-1">
                      <i class="ti <?= $isCurr ? 'ti-circle-check-filled text-success' : 'ti-receipt text-muted' ?> fs-5 me-1"></i>
                      <span class="r-title">Receipt #<?= htmlspecialchars($p['receipt_no']) ?></span>
                      <?php if ($isCurr): ?>
                        <span class="badge bg-success text-white ms-1 px-2 py-1" style="font-size: 10px; font-weight: 700;">#<?= $pIdx + 1 ?> Active</span>
                      <?php else: ?>
                        <span class="badge bg-light text-secondary border ms-1 px-2 py-1" style="font-size: 10px;">#<?= $pIdx + 1 ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="r-amount">
                      <?= $symbol ?> <?= number_format($p['amount_paid'], 2) ?>
                    </div>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-1.5 r-meta">
                    <span><i class="ti ti-calendar me-1"></i><?= date('d M Y, h:i A', strtotime($p['paid_at'])) ?></span>
                    <span class="text-uppercase fw-semibold">
                      <i class="ti ti-credit-card me-1"></i><?= htmlspecialchars($p['mode_of_payment']) ?>
                      <?= !empty($p['transaction_code']) ? ' &bull; ' . htmlspecialchars($p['transaction_code']) : '' ?>
                    </span>
                  </div>
                </a>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <!-- Print Receipt -->
          <button class="btn btn-outline-primary" onclick="window.print()">
            <i class="ti ti-printer me-1"></i> Print Receipt
          </button>

          <!-- Download PDF -->
          <a href="<?= $pdfDownloadUrl ?>" class="btn btn-primary shadow-sm" target="_blank">
            <i class="ti ti-download me-1"></i> Download PDF
          </a>

          <!-- Share Dropdown (Shares PDF Directly) -->
          <div class="dropdown">
            <button class="btn btn-outline-info dropdown-toggle" data-bs-toggle="dropdown">
              <i class="ti ti-share me-1"></i> Share PDF
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px;">
              <li>
                <a class="dropdown-item text-success fw-semibold py-2" href="javascript:void(0);" onclick="shareDocumentPdf('Receipt_<?= htmlspecialchars($receiptNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareCleanText)) ?>', '<?= preg_replace('/[^0-9]/', '', $rcp['customer_phone'] ?? '') ?>')">
                  <i class="ti ti-brand-whatsapp me-2 fs-5"></i> Send PDF to WhatsApp
                </a>
              </li>
              <li>
                <a class="dropdown-item text-primary fw-semibold py-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#emailReceiptModal">
                  <i class="ti ti-mail me-2 fs-5"></i> Send via Email (PDF Attached)
                </a>
              </li>
              <li><hr class="dropdown-divider my-1"></li>
              <li>
                <a class="dropdown-item py-2" href="javascript:void(0);" onclick="shareDocumentPdf('Receipt_<?= htmlspecialchars($receiptNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareCleanText)) ?>', '')">
                  <i class="ti ti-device-mobile-message me-2 fs-5"></i> Native Device Share (PDF)
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Live Receipt Canvas Paper -->
    <div class="receipt-wrapper-paper mb-5" id="receiptPaper">
      
      <!-- Centered Paid & Verified Stamp -->
      <div class="receipt-stamp-watermark">&#10003; PAID &bull; VERIFIED</div>

      <!-- Top Header -->
      <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4 flex-wrap gap-3">
        <div>
          <?php if (!empty($rcp['comp_logo']) && file_exists($rcp['comp_logo'])): ?>
            <img src="<?= htmlspecialchars((string)$rcp['comp_logo']) ?>" alt="Logo" style="max-height: 55px; max-width: 180px;" class="mb-2"><br>
          <?php endif; ?>
          <h3 class="fw-bolder mb-1 text-dark"><?= htmlspecialchars((string)$rcp['company_name']) ?></h3>
          <p class="text-muted mb-0 small"><?= nl2br(htmlspecialchars((string)$rcp['comp_address'])) ?></p>
          <p class="text-muted mb-0 small"><?= htmlspecialchars((string)$rcp['comp_email']) ?> &bull; <?= htmlspecialchars((string)$rcp['comp_phone']) ?></p>
          <?php if (!empty($rcp['tax_pin'])): ?>
            <p class="text-muted mb-0 small">Tax PIN / ID: <strong><?= htmlspecialchars((string)$rcp['tax_pin']) ?></strong></p>
          <?php endif; ?>
        </div>
        <div class="text-md-end">
          <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1 text-uppercase fw-bold fs-12 mb-1 d-inline-block">
            Official Receipt
          </span>
          <div class="fw-bold fs-18 text-dark mb-1">#<?= htmlspecialchars($receiptNo) ?></div>
          <div class="text-muted small">Date: <strong><?= $datePaid ?></strong></div>
          <div class="text-muted small mt-1">Invoice: <strong>#<?= htmlspecialchars($invNum) ?></strong></div>
        </div>
      </div>

      <!-- Hero Highlighted Amount -->
      <div class="hero-amount-card">
        <div class="text-uppercase text-success fw-bold small mb-1" style="letter-spacing:1px;">
          Amount Paid &amp; Received
        </div>
        <h1 class="fw-bolder text-success mb-1 display-5" style="letter-spacing:-1px;">
          <?= htmlspecialchars($symbol) ?> <?= number_format($amtPaid, 2) ?>
        </h1>
        <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
          <span class="badge bg-success px-3 py-1 fs-12 text-uppercase">
            <i class="ti ti-check me-1"></i> <?= htmlspecialchars($rcp['mode_of_payment']) ?>
          </span>
          <?php if (!empty($rcp['transaction_code'])): ?>
            <span class="badge bg-dark px-3 py-1 fs-12 font-monospace">
              Ref / Code: <?= htmlspecialchars($rcp['transaction_code']) ?>
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Meta Grid -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <h6 class="text-muted text-uppercase fw-bold small mb-2">Payment Received From:</h6>
            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars((string)($rcp['customer_name'] ?: 'Valued Client')) ?></h5>
            <?php if (!empty($rcp['customer_address'])): ?>
              <p class="text-muted mb-1 small"><?= nl2br(htmlspecialchars((string)$rcp['customer_address'])) ?></p>
            <?php endif; ?>
            <p class="text-muted mb-0 small">
              <?= htmlspecialchars((string)$rcp['customer_email']) ?>
              <?= !empty($rcp['customer_phone']) ? ' &bull; ' . htmlspecialchars((string)$rcp['customer_phone']) : '' ?>
            </p>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 border rounded bg-light h-100">
            <h6 class="text-muted text-uppercase fw-bold small mb-2">Transaction Details:</h6>
            <div class="d-flex justify-content-between mb-1 small">
              <span class="text-muted">Payment Mode:</span>
              <span class="fw-bold text-dark"><?= htmlspecialchars((string)$rcp['mode_of_payment']) ?></span>
            </div>
            <?php if (!empty($rcp['transaction_code'])): ?>
            <div class="d-flex justify-content-between mb-1 small">
              <span class="text-muted">Tx / Auth Code:</span>
              <span class="fw-bold font-monospace text-dark"><?= htmlspecialchars((string)$rcp['transaction_code']) ?></span>
            </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between mb-1 small">
              <span class="text-muted">Payment Date:</span>
              <span class="fw-semibold text-dark"><?= $datePaid ?></span>
            </div>
            <div class="d-flex justify-content-between small">
              <span class="text-muted">Receipt Status:</span>
              <span class="badge bg-success">Cleared &amp; Confirmed</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Settlement Ledger Table -->
      <div class="table-responsive mb-4">
        <table class="table table-bordered mb-0">
          <thead class="table-light text-uppercase small">
            <tr>
              <th>Description / Purpose</th>
              <th class="text-end" style="width:140px;">Invoice Total</th>
              <th class="text-end" style="width:150px;">This Settlement</th>
              <th class="text-end" style="width:150px;">Balance Remaining</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>
                <strong>Payment for Invoice #<?= htmlspecialchars($invNum) ?></strong>
                <?php if (!empty($rcp['notes'])): ?>
                  <div class="text-muted small mt-1"><i class="ti ti-notes me-1"></i>Memo: <?= htmlspecialchars($rcp['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end fw-semibold"><?= htmlspecialchars($symbol) ?> <?= number_format($invTotal, 2) ?></td>
              <td class="text-end fw-bolder text-success fs-15"><?= htmlspecialchars($symbol) ?> <?= number_format($amtPaid, 2) ?></td>
              <td class="text-end fw-bold <?= $invBal > 0 ? 'text-danger' : 'text-success' ?>">
                <?= htmlspecialchars($symbol) ?> <?= number_format($invBal, 2) ?>
                <?php if ($invBal <= 0): ?>
                  <span class="badge bg-success-subtle text-success ms-1 small">Paid in Full</span>
                <?php endif; ?>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Payment Breakdown History (If multiple installments) -->
      <?php if (!empty($allPayments) && count($allPayments) > 1): ?>
      <div class="mb-4 p-3 bg-light rounded border">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold text-uppercase small text-muted mb-0"><i class="ti ti-history me-1"></i>All Payments on Invoice #<?= htmlspecialchars($invNum) ?>:</h6>
          <span class="small text-muted">Select any receipt to view / print</span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered bg-white mb-0">
            <thead class="table-light small">
              <tr>
                <th>Receipt #</th>
                <th>Date Paid</th>
                <th>Method</th>
                <th>Reference</th>
                <th class="text-end">Amount Paid</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($allPayments as $pIdx => $pItem): 
                $pItemUrl = !empty($pItem['uuid']) ? url('receipt/' . $pItem['uuid']) : url('crm-receipts/view/' . $pItem['id']);
                $isCurrent = ($pItem['id'] == $rcp['id']);
              ?>
              <tr class="<?= $isCurrent ? 'table-success' : '' ?>">
                <td>
                  <strong><?= htmlspecialchars($pItem['receipt_no']) ?></strong>
                  <?= $isCurrent ? '<span class="badge bg-success ms-1">Active</span>' : '' ?>
                </td>
                <td><?= date('d M Y, h:i A', strtotime($pItem['paid_at'])) ?></td>
                <td><?= htmlspecialchars($pItem['mode_of_payment']) ?></td>
                <td class="font-monospace small"><?= htmlspecialchars($pItem['transaction_code'] ?: '—') ?></td>
                <td class="text-end fw-bold"><?= htmlspecialchars($symbol) ?> <?= number_format($pItem['amount_paid'], 2) ?></td>
                <td class="text-center">
                  <?php if (!$isCurrent): ?>
                    <a href="<?= $pItemUrl ?>" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;">
                      <i class="ti ti-printer me-1"></i> Print This
                    </a>
                  <?php else: ?>
                    <button class="btn btn-xs btn-success py-0 px-2" style="font-size:11px;" onclick="window.print()">
                      <i class="ti ti-printer me-1"></i> Print Now
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Signature & Authenticity Block -->
      <div class="row pt-4 mt-4 border-top g-4">
        <div class="col-6">
          <div class="small text-muted text-uppercase fw-bold mb-3">Issued &amp; Certified By:</div>
          <div class="fw-bold text-dark fs-14"><?= htmlspecialchars($rcp['user_name'] ?: ($rcp['username'] ?: 'Authorized Officer')) ?></div>
          <div class="small text-muted"><?= htmlspecialchars((string)$rcp['company_name']) ?> Accounts &amp; Finance</div>
        </div>
        <div class="col-6 text-end">
          <div class="small text-muted text-uppercase fw-bold mb-3">Customer Acknowledgement:</div>
          <div class="fw-bold text-dark fs-14"><?= htmlspecialchars((string)($rcp['customer_name'] ?: 'Customer Representative')) ?></div>
          <div class="small text-muted">Official System Issued Copy</div>
        </div>
      </div>

      <div class="text-center text-muted small mt-4 pt-3 border-top">
        This is an official computer-generated receipt from <?= htmlspecialchars((string)$rcp['company_name']) ?> &bull; No signature required.
      </div>
    </div>
  </div>
</div>

<!-- Email Receipt Modal (PDF Attached directly) -->
<div class="modal fade" id="emailReceiptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title text-white fw-bold">
          <i class="ti ti-mail me-2"></i> Send Receipt via Email (PDF Attached)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label fw-bold">Recipient Email</label>
          <input type="email" id="emailReceiptTo" class="form-control" value="<?= htmlspecialchars((string)($rcp['customer_email'] ?? '')) ?>" placeholder="client@example.com">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Subject</label>
          <input type="text" id="emailReceiptSubject" class="form-control" value="Official Payment Receipt #<?= htmlspecialchars($receiptNo) ?> from <?= htmlspecialchars((string)$rcp['company_name']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Message</label>
          <textarea id="emailReceiptMessage" class="form-control" rows="4">Dear <?= htmlspecialchars($rcp['customer_name'] ?: 'Valued Client') ?>,&#10;&#10;Thank you for your payment of <?= $symbol ?> <?= number_format($amtPaid, 2) ?> towards Invoice #<?= htmlspecialchars($invNum) ?>.&#10;&#10;Please find your official payment receipt PDF attached to this email.</textarea>
        </div>
        <div class="p-2.5 rounded bg-light border d-flex align-items-center gap-2 mb-2">
          <i class="ti ti-file-text text-danger fs-3"></i>
          <div>
            <div class="fw-bold fs-13 text-dark">Receipt_<?= htmlspecialchars($receiptNo) ?>.pdf</div>
            <div class="small text-success fw-semibold"><i class="ti ti-paperclip me-1"></i>Official PDF document attached directly (No web links)</div>
          </div>
        </div>
        <div id="emailReceiptAlert" class="mt-2" style="display:none;"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-success fw-bold" id="btnSendReceiptEmail" onclick="sendReceiptEmailWithPdf('<?= !empty($rcp['uuid']) ? $rcp['uuid'] : $rcp['id'] ?>')">
          <i class="ti ti-send me-1"></i> Send Email with PDF
        </button>
      </div>
    </div>
  </div>
</div>

<script>
// Direct PDF Document Sharing (File-based share, no URL links)
async function shareDocumentPdf(filename, pdfUrl, cleanTextEncoded, phone) {
  const cleanText = decodeURIComponent(cleanTextEncoded);
  try {
    if (navigator.canShare) {
      const resp = await fetch(pdfUrl);
      const blob = await resp.blob();
      const file = new File([blob], filename, { type: 'application/pdf' });
      if (navigator.canShare({ files: [file] })) {
        await navigator.share({
          files: [file],
          title: filename,
          text: cleanText
        });
        return;
      }
    }
  } catch (e) {
    if (e.name !== 'AbortError') {
      console.warn('Native file share exception:', e);
    } else {
      return;
    }
  }

  // Fallback: download the PDF file and open WhatsApp with clean message (no link)
  const a = document.createElement('a');
  a.href = pdfUrl;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);

  if (phone) {
    alert('PDF downloaded! Attach this PDF directly to your WhatsApp chat.');
    window.open(`https://wa.me/${phone}?text=${cleanTextEncoded}`, '_blank');
  } else {
    alert('Official PDF downloaded! You can now attach this PDF directly to any messaging or email app.');
  }
}

// Send Email with PDF Attached via AJAX
function sendReceiptEmailWithPdf(docRef) {
  const btn = document.getElementById('btnSendReceiptEmail');
  const alertBox = document.getElementById('emailReceiptAlert');
  const recipient = document.getElementById('emailReceiptTo').value.trim();
  const subject = document.getElementById('emailReceiptSubject').value.trim();
  const message = document.getElementById('emailReceiptMessage').value.trim();

  if (!recipient) {
    alertBox.style.display = 'block';
    alertBox.className = 'alert alert-danger py-2 px-3 small';
    alertBox.innerText = 'Please enter a valid recipient email address.';
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Attaching PDF & Sending...';
  alertBox.style.display = 'none';

  const formData = new FormData();
  formData.append('type', 'receipt');
  formData.append('id', docRef);
  formData.append('recipient', recipient);
  formData.append('subject', subject);
  formData.append('message', message);

  fetch('<?= url("ajax/send_document_email.php") ?>', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    btn.disabled = false;
    btn.innerHTML = '<i class="ti ti-send me-1"></i> Send Email with PDF';
    alertBox.style.display = 'block';
    if (data.success) {
      alertBox.className = 'alert alert-success py-2 px-3 small';
      alertBox.innerHTML = '<i class="ti ti-check me-1"></i> ' + (data.message || 'Email sent successfully with PDF attached!');
      setTimeout(() => {
        const modal = bootstrap.Modal.getInstance(document.getElementById('emailReceiptModal'));
        if (modal) modal.hide();
      }, 2000);
    } else {
      alertBox.className = 'alert alert-danger py-2 px-3 small';
      alertBox.innerHTML = '<i class="ti ti-alert-circle me-1"></i> ' + (data.message || 'Failed to send email.');
    }
  })
  .catch(err => {
    btn.disabled = false;
    btn.innerHTML = '<i class="ti ti-send me-1"></i> Send Email with PDF';
    alertBox.style.display = 'block';
    alertBox.className = 'alert alert-danger py-2 px-3 small';
    alertBox.innerText = 'Network error: ' + err.message;
  });
}
</script>

<?php if ($isLoggedIn): include_once 'inc/footer.php'; endif; ?>
