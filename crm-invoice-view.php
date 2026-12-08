<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_invoices');
include_once 'inc/navigation.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));
$currentTemplate = $_GET['template'] ?? null;

$stmt = $pdo->prepare("
    SELECT i.*, 
           COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), i.client_name, i.customer_name) AS customer_name, 
           COALESCE(c.email, i.client_email) AS customer_email, 
           COALESCE(c.phone, i.client_phone) AS customer_phone, 
           COALESCE(c.address, c.address_line1, i.client_address) AS customer_address,
           COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name, 
           COALESCE(cp.email, t.email) AS comp_email, 
           COALESCE(cp.phone, t.phone) AS comp_phone, 
           COALESCE(cp.address, t.address) AS comp_address, 
           cp.tax_pin,
           COALESCE(cp.logo, t.logo) AS comp_logo
    FROM invoices i
    LEFT JOIN customers c ON i.customer_id = c.id
    LEFT JOIN company_profile cp ON cp.tenant_id = i.tenant_id
    LEFT JOIN tenants t ON t.id = i.tenant_id
    WHERE i.id = ? AND i.tenant_id = ?
    ORDER BY cp.id DESC
    LIMIT 1
");
$stmt->execute([$id, $tenant_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Invoice not found or access denied.</div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

$template = $currentTemplate ?: ($invoice['template'] ?? 'modern');
if (!in_array($template, ['modern','premium','minimal','corporate','creative','african'])) {
    $template = 'modern';
}

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($invoice['tenant_id'] ?? $tenant_id) : ['code'=>'KES','symbol'=>'KSh'];
$activeCurrency = $currInfo['code'];
$activeSymbol   = $currInfo['symbol'];

$itemStmt = $pdo->prepare("
    SELECT ii.*, p.name AS product_name 
    FROM invoice_items ii 
    LEFT JOIN products p ON ii.product_id = p.id 
    WHERE ii.invoice_id = ?
    ORDER BY ii.sort_order ASC, ii.id ASC
");
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payments for this invoice
$payStmt = $pdo->prepare("
    SELECT ip.*, u.name AS user_name, u.username 
    FROM invoice_payments ip
    LEFT JOIN users u ON ip.created_by = u.id
    WHERE ip.invoice_id = ? AND ip.tenant_id = ?
    ORDER BY ip.id DESC
");
$payStmt->execute([$id, $tenant_id]);
$payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);
$latestPayment = !empty($payments) ? $payments[0] : null;

$status_colors = ['draft'=>'secondary','sent'=>'info','paid'=>'success','overdue'=>'danger','cancelled'=>'dark','partial'=>'warning'];
$statusKey = strtolower((string)($invoice['status'] ?? 'draft'));

$templateColors = [
    'modern'    => '#176FB8',
    'premium'   => '#B45309',
    'minimal'   => '#334155',
    'corporate' => '#1E3A8A',
    'creative'  => '#7C3AED',
    'african'   => '#C2410C'
];
$themeColor = $templateColors[$template] ?? '#176FB8';

$totalAmt = (float)($invoice['total_amount'] ?? 0);
$paidAmt  = (float)($invoice['amount_paid'] ?: ($invoice['paid_amount'] ?? 0));
$balDue   = max(0, $totalAmt - $paidAmt);

$invoiceNo = $invoice['invoice_number'] ?? $invoice['invoice_no'] ?? ('INV-' . $id);
$pdfDownloadUrl = !empty($invoice['uuid']) 
    ? url('pdf/invoice/' . $invoice['uuid'] . '?template=' . $template)
    : url('download_pdf.php?type=invoice&id=' . $id . '&template=' . $template);
$pdfPreviewUrl  = !empty($invoice['uuid']) 
    ? url('pdf/invoice/' . $invoice['uuid'] . '?template=' . $template . '&view=1')
    : url('download_pdf.php?type=invoice&id=' . $id . '&template=' . $template . '&view=1');

// Pre-fill share text without web download links - official PDF is shared/attached directly
$shareText = "Hello " . ($invoice['customer_name'] ?: 'Valued Client') . ",\nHere is your official Invoice #{$invoiceNo} from " . ($invoice['company_name'] ?: 'V-Commerce') . ".\nTotal Amount: {$activeCurrency} " . number_format($totalAmt, 2) . "\nBalance Due: {$activeCurrency} " . number_format($balDue, 2) . "\nDue Date: " . (!empty($invoice['due_date']) ? date('d M Y', strtotime($invoice['due_date'])) : 'Due on receipt') . "\n\nPlease find your official invoice PDF attached.";
$waShareUrl = "https://wa.me/" . preg_replace('/[^0-9]/', '', (string)$invoice['customer_phone']) . "?text=" . urlencode($shareText);
?>

<!-- Include html2canvas for instant rendering if needed -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<style>
/* In-Page Action Header & Dropdowns: elevated above document paper (z-index: 1) but below global header (z-index: 1040) */
.page-header {
  position: relative;
  z-index: 15;
}
.page-header .dropdown-menu {
  z-index: 25 !important;
}

/* Realistic A4 Document Paper Canvas */
.document-canvas-container {
  display: flex;
  justify-content: center;
  padding: 15px 0 40px;
  background: #f1f5f9;
  border-radius: 12px;
  position: relative;
  z-index: 1;
}
.a4-paper {
  width: 100%;
  max-width: 840px;
  min-height: 1100px;
  background: #ffffff;
  box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08), 0 5px 15px rgba(15, 23, 42, 0.04);
  border-radius: 8px;
  padding: 45px 50px;
  position: relative;
  border: 1px solid #e2e8f0;
  transition: all 0.25s ease;
  z-index: 1;
}
.paper-stamp {
  position: absolute;
  top: 36px;
  left: 50%;
  transform: translateX(-50%) rotate(-6deg);
  border: 3.5px solid;
  border-radius: 8px;
  padding: 6px 24px;
  font-weight: 800;
  font-size: 15px;
  text-transform: uppercase;
  letter-spacing: 2px;
  pointer-events: none;
  z-index: 1; /* Keep inside document paper, never bleed above dropdown menus */
  opacity: 0.95;
  text-align: center;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.stamp-paid {
  border-color: #10b981;
  color: #10b981;
  background: rgba(16, 185, 129, 0.08);
}
.stamp-partial {
  border-color: #f59e0b;
  color: #f59e0b;
  background: rgba(245, 158, 11, 0.08);
}
.stamp-overdue {
  border-color: #ef4444;
  color: #ef4444;
  background: rgba(239, 68, 68, 0.08);
}
.stamp-draft {
  border-color: #64748b;
  color: #64748b;
  background: rgba(100, 116, 139, 0.08);
}

/* Template Specific Themes */
.tpl-modern .top-header-band {
  background: <?= $themeColor ?>;
  color: #ffffff;
  padding: 20px 24px;
  border-radius: 8px;
  margin-bottom: 24px;
}
.tpl-premium .top-header-band {
  background: linear-gradient(135deg, #78350f 0%, #b45309 50%, #d97706 100%);
  color: #ffffff;
  padding: 22px 26px;
  border-radius: 6px;
  margin-bottom: 24px;
  border-bottom: 3px solid #fef3c7;
}
.tpl-minimal .top-header-band {
  background: #ffffff;
  color: #0f172a;
  padding: 10px 0 20px 0;
  border-bottom: 2px solid #0f172a;
  margin-bottom: 24px;
}
.tpl-corporate .top-header-band {
  background: #1e3a8a;
  color: #ffffff;
  padding: 22px 24px;
  border-radius: 4px;
  border-top: 4px solid #3b82f6;
  margin-bottom: 24px;
}
.tpl-creative .top-header-band {
  background: linear-gradient(135deg, #581c87 0%, #7c3aed 100%);
  color: #ffffff;
  padding: 22px 26px;
  border-radius: 12px;
  margin-bottom: 24px;
}
.tpl-african .top-header-band {
  background: #c2410c;
  color: #ffffff;
  padding: 20px 24px;
  border-radius: 4px;
  border-bottom: 4px solid #f97316;
  margin-bottom: 24px;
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

/* Custom High-Contrast Template Picker Styles */
.template-dropdown-menu {
  min-width: 260px !important;
  padding: 8px !important;
  border-radius: 10px !important;
  border: 1px solid #cbd5e1 !important;
  box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
  background: #ffffff !important;
}
.template-dropdown-item {
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  padding: 9px 12px !important;
  border-radius: 7px !important;
  margin-bottom: 3px !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  text-decoration: none !important;
  color: #334155 !important;
  background: transparent !important;
  border: 1.5px solid transparent !important;
  transition: all 0.15s ease-in-out !important;
}
.template-dropdown-item:last-child {
  margin-bottom: 0 !important;
}
.template-dropdown-item:hover {
  background: #f1f5f9 !important;
  color: #0f172a !important;
}
.template-dropdown-item.is-active {
  background: #eff6ff !important;
  border-color: #3b82f6 !important;
  color: #1d4ed8 !important;
  font-weight: 700 !important;
  box-shadow: 0 1px 3px rgba(37, 99, 235, 0.1) !important;
}
.template-dropdown-item.is-active .tpl-name {
  color: #1d4ed8 !important;
  font-weight: 700 !important;
}
.template-dropdown-item .tpl-name {
  color: #334155;
  font-weight: 500;
}
.template-dropdown-item:hover .tpl-name {
  color: #0f172a !important;
}

/* Clean, Proportional Invoice Summary Card */
.invoice-summary-card {
  background: #ffffff !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: 10px !important;
  padding: 16px 18px !important;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04) !important;
}
.summary-table {
  width: 100% !important;
  margin-bottom: 6px !important;
  border-collapse: collapse !important;
}
.summary-table td {
  padding: 4px 0 !important;
  font-size: 13px !important;
  border: none !important;
}
.summary-table .summary-sub-label {
  color: #64748b !important;
  font-weight: 500 !important;
}
.summary-table .summary-sub-val {
  color: #0f172a !important;
  font-weight: 600 !important;
  text-align: right !important;
  white-space: nowrap !important;
}
.summary-divider {
  height: 1px !important;
  background: #e2e8f0 !important;
  margin: 10px 0 !important;
}
.summary-stat-row {
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  padding: 9px 12px !important;
  border-radius: 7px !important;
  margin-bottom: 8px !important;
}
.summary-stat-row:last-child {
  margin-bottom: 0 !important;
}
.summary-total-row {
  background: #f8fafc !important;
  border: 1.5px solid #cbd5e1 !important;
}
.summary-total-row .stat-label {
  font-size: 14px !important;
  font-weight: 700 !important;
  color: #0f172a !important;
  letter-spacing: -0.2px;
}
.summary-total-row .stat-val {
  font-size: 16.5px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
  white-space: nowrap !important;
  letter-spacing: -0.3px;
}
.summary-due-row {
  background: #fef2f2 !important;
  border: 1.5px solid #fecaca !important;
}
.summary-due-row .stat-label {
  font-size: 14px !important;
  font-weight: 700 !important;
  color: #991b1b !important;
  letter-spacing: -0.2px;
}
.summary-due-row .stat-val {
  font-size: 16.5px !important;
  font-weight: 800 !important;
  color: #dc2626 !important;
  white-space: nowrap !important;
  letter-spacing: -0.3px;
}
.summary-settled-row {
  background: #f0fdf4 !important;
  border: 1.5px solid #bbf7d0 !important;
}
.summary-settled-row .stat-label {
  font-size: 14px !important;
  font-weight: 700 !important;
  color: #166534 !important;
  letter-spacing: -0.2px;
}
.summary-settled-row .stat-val {
  font-size: 16.5px !important;
  font-weight: 800 !important;
  color: #15803d !important;
  white-space: nowrap !important;
  letter-spacing: -0.3px;
}

@media print {
  @page { margin: 10mm; size: auto; }
  body, html { background: #fff !important; color: #000 !important; margin: 0 !important; padding: 0 !important; }
  .sidebar, .header, .page-header, .page-btn, .breadcrumb, footer, .d-print-none, .main-wrapper > .header, .sidebar-inner, .nav-tabs, #pdfIframeWrapper, .payments-card-section {
    display: none !important;
  }
  .page-wrapper { margin: 0 !important; padding: 0 !important; width: 100% !important; }
  .content { padding: 0 !important; }
  .document-canvas-container { padding: 0 !important; background: transparent !important; }
  .a4-paper { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: 100% !important; }
}
</style>

<div class="page-wrapper">
  <div class="content">

    <!-- Top Action Bar -->
    <div class="page-header d-print-none mb-3">
      <div class="page-title">
        <div class="d-flex align-items-center gap-2">
          <h4 class="mb-0">Invoice #<?= htmlspecialchars((string)$invoiceNo) ?></h4>
          <span class="badge bg-<?= $status_colors[$statusKey] ?? 'secondary' ?> fs-11 px-3 py-1 text-uppercase">
            <?= ucfirst($statusKey) ?>
          </span>
        </div>
        <h6><a href="<?= url('crm-invoices') ?>">Invoices</a> &raquo; Live Document Preview &amp; Industrial Operations</h6>
      </div>

      <div class="page-btn d-flex align-items-center gap-2 flex-wrap">
        <!-- Template Picker Dropdown -->
        <div class="dropdown">
          <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" title="Change Visual Template">
            <i class="ti ti-palette me-1"></i> Template: <strong><?= ucfirst($template) ?></strong>
          </button>
          <ul class="dropdown-menu dropdown-menu-end template-dropdown-menu">
            <li><h6 class="dropdown-header text-uppercase text-muted fs-11 px-2 mb-1">Select Visual PDF Style</h6></li>
            <?php foreach (['modern'=>'Modern Blue', 'premium'=>'Premium Gold', 'minimal'=>'Minimal Clean', 'corporate'=>'Corporate Navy', 'creative'=>'Creative Violet', 'african'=>'African Amber'] as $tKey => $tLabel): 
              $isTplActive = ($template === $tKey);
            ?>
            <li>
              <a class="template-dropdown-item <?= $isTplActive ? 'is-active' : '' ?>" href="<?= url('crm-invoices/view/' . $id) ?>?template=<?= $tKey ?>">
                <span class="d-flex align-items-center gap-2">
                  <span class="rounded-circle border" style="width:13px; height:13px; background:<?= $templateColors[$tKey] ?>; display:inline-block; flex-shrink:0;"></span>
                  <span class="tpl-name"><?= $tLabel ?></span>
                </span>
                <?php if ($isTplActive): ?>
                  <span class="badge bg-primary text-white px-2 py-0.5" style="font-size: 10px; font-weight: 700;">
                    <i class="ti ti-check me-0.5"></i>Active
                  </span>
                <?php endif; ?>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Share Button (WhatsApp, Email, Native Share - No Links, Shares PDF Directly) -->
        <div class="dropdown">
          <button class="btn btn-success text-white dropdown-toggle" data-bs-toggle="dropdown" id="shareBtnDropdown">
            <i class="ti ti-share me-1"></i> Share Invoice
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px;">
            <li>
              <a class="dropdown-item text-success fw-bold py-2" href="javascript:void(0);" onclick="shareDocumentPdf('Invoice_<?= htmlspecialchars($invoiceNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareText)) ?>', '<?= preg_replace('/[^0-9]/', '', (string)$invoice['customer_phone']) ?>')">
                <i class="ti ti-brand-whatsapp me-2 fs-5"></i> Share via WhatsApp (PDF)
              </a>
            </li>
            <li>
              <a class="dropdown-item text-primary fw-bold py-2" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#emailShareModal">
                <i class="ti ti-mail me-2 fs-5"></i> Share via Email (PDF Attached)
              </a>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
              <a class="dropdown-item py-2" href="javascript:void(0);" onclick="shareDocumentPdf('Invoice_<?= htmlspecialchars($invoiceNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareText)) ?>', '')">
                <i class="ti ti-device-mobile-message me-2 fs-5"></i> Native Device Share (PDF)
              </a>
            </li>
          </ul>
        </div>

        <?php if (hasPermission('print_invoices')): ?>
        <!-- Download PDF -->
        <a href="<?= url('download_pdf.php?type=invoice&id=' . $id . '&template=' . $template) ?>" class="btn btn-primary" target="_blank" title="Download High-Res PDF">
          <i class="ti ti-download me-1"></i> Download PDF
        </a>

        <!-- Print -->
        <button class="btn btn-outline-secondary" onclick="printExactDocument('printSection')">
          <i class="ti ti-printer me-1"></i> Print
        </button>
        <?php endif; ?>

        <?php if (!empty($payments)): ?>
        <?php if (count($payments) === 1): ?>
          <a href="<?= !empty($payments[0]['uuid']) ? url('receipt/' . $payments[0]['uuid']) : url('crm-receipts/view/' . $payments[0]['id']) ?>" class="btn btn-outline-success" title="View / Print Official Receipt">
            <i class="ti ti-receipt me-1"></i> View Receipt
          </a>
        <?php else: ?>
          <div class="dropdown">
            <button class="btn btn-outline-success dropdown-toggle d-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false" title="Select receipt to view / print">
              <i class="ti ti-receipt me-1"></i> Receipts (<?= count($payments) ?>)
            </button>
            <ul class="dropdown-menu dropdown-menu-end receipt-dropdown-menu">
              <li>
                <div class="d-flex align-items-center justify-content-between px-2 py-1 mb-2 border-bottom pb-2">
                  <span class="text-uppercase fs-11 fw-bold text-muted">
                    <i class="ti ti-receipt me-1"></i> Select Receipt to View / Print
                  </span>
                  <span class="badge bg-light text-muted border fs-11">Total: <?= count($payments) ?></span>
                </div>
              </li>
              <?php foreach ($payments as $pIdx => $p): 
                $rcpUrl = !empty($p['uuid']) ? url('receipt/' . $p['uuid']) : url('crm-receipts/view/' . $p['id']);
                $numFromEnd = count($payments) - $pIdx;
                $isLatest = ($pIdx === 0);
              ?>
              <li>
                <a class="receipt-dropdown-item <?= $isLatest ? 'is-selected' : '' ?>" href="<?= $rcpUrl ?>">
                  <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-1">
                      <i class="ti <?= $isLatest ? 'ti-circle-check-filled text-success' : 'ti-receipt text-muted' ?> fs-5 me-1"></i>
                      <span class="r-title">Receipt #<?= htmlspecialchars($p['receipt_no'] ?: ('RCP-' . $p['id'])) ?></span>
                      <?php if ($isLatest): ?>
                        <span class="badge bg-success text-white ms-1 px-2 py-1" style="font-size: 10px; font-weight: 700;">#<?= $numFromEnd ?> Latest</span>
                      <?php else: ?>
                        <span class="badge bg-light text-secondary border ms-1 px-2 py-1" style="font-size: 10px;">#<?= $numFromEnd ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="r-amount">
                      <?= format_currency($p['amount_paid'], $activeCurrency) ?>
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
        <?php endif; ?>

        <?php if ($statusKey !== 'paid' && hasPermission('edit_invoices')): ?>
        <!-- Record Payment Modal Trigger -->
        <button type="button" class="btn btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
          <i class="ti ti-cash me-1"></i> <?= $statusKey === 'partial' ? 'Settle Balance / Pay' : 'Record Payment / Mark Paid' ?>
        </button>
        <?php endif; ?>

        <?php if (hasPermission('edit_invoices')): ?>
        <a href="<?= url('crm-invoices/edit/' . $id) ?>" class="btn btn-outline-warning" title="Edit Invoice Items & Terms">
          <i class="ti ti-edit me-1"></i> Edit
        </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Alert Banners -->
    <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show d-print-none shadow-sm" role="alert">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <i class="ti ti-check-circle me-2 fs-5"></i> 
          <strong>Invoice created successfully!</strong> Here is your live, production-grade PDF preview. You can share it to WhatsApp or Email directly above.
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-info alert-dismissible fade show d-print-none shadow-sm" role="alert">
      <i class="ti ti-check-circle me-2"></i> <strong>Invoice updated successfully!</strong>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- View Mode Nav Tabs (Paper Canvas vs Live PDF Engine) -->
    <ul class="nav nav-pills mb-3 d-print-none justify-content-center gap-2" id="previewViewTabs" role="tablist">
      <li class="nav-item">
        <button class="nav-link active fw-bold px-4" id="paper-tab" data-bs-toggle="pill" data-bs-target="#paperViewPane" type="button" role="tab">
          <i class="ti ti-file-text me-1"></i> Real Document Paper Preview
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link fw-bold px-4" id="pdf-tab" data-bs-toggle="pill" data-bs-target="#pdfViewPane" type="button" role="tab" onclick="loadPdfIframe()">
          <i class="ti ti-file-type-pdf me-1"></i> Embedded PDF Engine Stream
        </button>
      </li>
    </ul>

    <div class="tab-content" id="previewTabContent">

      <!-- TAB 1: Live A4 Document Paper Canvas -->
      <div class="tab-pane fade show active" id="paperViewPane" role="tabpanel">
        <div class="document-canvas-container">
          <div class="a4-paper tpl-<?= $template ?>" id="printSection">

            <!-- Dynamic Watermark Stamp -->
            <?php if ($statusKey === 'paid'): ?>
              <div class="paper-stamp stamp-paid">
                &#10003; PAID IN FULL<br>
                <small style="font-size:9px; letter-spacing:1px; display:block;"><?= !empty($latestPayment['paid_at']) ? date('d M Y', strtotime($latestPayment['paid_at'])) : date('d M Y') ?></small>
              </div>
            <?php elseif ($statusKey === 'partial'): ?>
              <div class="paper-stamp stamp-partial">
                PARTIALLY PAID<br>
                <small style="font-size:9px; letter-spacing:1px; display:block;">Bal: <?= $activeSymbol ?> <?= number_format($balDue, 2) ?></small>
              </div>
            <?php elseif ($statusKey === 'overdue'): ?>
              <div class="paper-stamp stamp-overdue">
                OVERDUE
              </div>
            <?php else: ?>
              <div class="paper-stamp stamp-draft">
                <?= strtoupper($statusKey) ?>
              </div>
            <?php endif; ?>

            <!-- Invoice Top Header Band -->
            <div class="top-header-band d-flex justify-content-between align-items-start flex-wrap gap-3">
              <div>
                <?php if (!empty($invoice['comp_logo']) && file_exists($invoice['comp_logo'])): ?>
                  <img src="<?= htmlspecialchars((string)$invoice['comp_logo']) ?>" alt="Logo" style="max-height: 52px; max-width: 180px; margin-bottom: 8px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));" class="mb-2"><br>
                <?php endif; ?>
                <h3 class="fw-bolder mb-1" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:#fff;' : 'color:' . $themeColor . ';' ?>">
                  <?= htmlspecialchars((string)($invoice['company_name'] ?: 'V-Commerce Enterprise')) ?>
                </h3>
                <p class="mb-0 small" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:rgba(255,255,255,0.85);' : 'color:#64748b;' ?>">
                  <?= nl2br(htmlspecialchars((string)($invoice['comp_address'] ?: ''))) ?>
                </p>
                <p class="mb-0 small" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:rgba(255,255,255,0.85);' : 'color:#64748b;' ?>">
                  <?= htmlspecialchars((string)($invoice['comp_email'] ?: '')) ?> &bull; <?= htmlspecialchars((string)($invoice['comp_phone'] ?: '')) ?>
                </p>
                <?php if (!empty($invoice['tax_pin'])): ?>
                <p class="mb-0 small" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:rgba(255,255,255,0.9);' : 'color:#64748b;' ?>">
                  PIN / Tax ID: <strong><?= htmlspecialchars((string)$invoice['tax_pin']) ?></strong>
                </p>
                <?php endif; ?>
              </div>

              <div class="text-md-end">
                <h1 class="text-uppercase mb-1" style="letter-spacing: 2px; font-weight: 800; font-size: 2rem; <?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:#fff;' : 'color:' . $themeColor . ';' ?>">
                  INVOICE
                </h1>
                <div class="fw-bold fs-16 mb-1" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:rgba(255,255,255,0.95);' : 'color:#0f172a;' ?>">
                  #<?= htmlspecialchars((string)$invoiceNo) ?>
                </div>
                <span class="badge bg-<?= $status_colors[$statusKey] ?? 'secondary' ?> fs-10 px-3 py-1 text-uppercase">
                  <?= ucfirst($statusKey) ?>
                </span>
                <?php if ($invoice['deduct_stock'] ?? 0): ?>
                  <span class="badge bg-warning text-dark fs-10 px-2 py-1 ms-1"><i class="ti ti-package me-1"></i>Stock Deducted</span>
                <?php endif; ?>
                <div class="small mt-2" style="<?= in_array($template, ['modern','premium','corporate','creative','african']) ? 'color:rgba(255,255,255,0.75);' : 'color:#94a3b8;' ?>">
                  Style: <strong class="text-uppercase"><?= $template ?></strong>
                </div>
              </div>
            </div>

            <!-- Customer & Terms Meta Grid -->
            <div class="row mb-4 g-3">
              <div class="col-md-6">
                <div class="p-3 border rounded bg-light h-100">
                  <div class="text-muted text-uppercase fw-bold small mb-2" style="letter-spacing:0.8px;">Billed To:</div>
                  <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars((string)($invoice['customer_name'] ?: 'Valued Customer')) ?></h5>
                  <?php if (!empty($invoice['customer_address'])): ?>
                  <p class="text-muted mb-1 small"><?= nl2br(htmlspecialchars((string)$invoice['customer_address'])) ?></p>
                  <?php endif; ?>
                  <p class="text-muted mb-0 small">
                    <?= htmlspecialchars((string)$invoice['customer_email']) ?>
                    <?= !empty($invoice['customer_phone']) ? ' &bull; ' . htmlspecialchars((string)$invoice['customer_phone']) : '' ?>
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 border rounded bg-light h-100">
                  <div class="text-muted text-uppercase fw-bold small mb-2" style="letter-spacing:0.8px;">Invoice Schedule &amp; Terms:</div>
                  <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Issue Date:</span>
                    <span class="fw-semibold"><?= !empty($invoice['issue_date']) ? date('d M Y', strtotime($invoice['issue_date'])) : (!empty($invoice['invoice_date']) ? date('d M Y', strtotime($invoice['invoice_date'])) : date('d M Y', strtotime($invoice['created_at']))) ?></span>
                  </div>
                  <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Due Date:</span>
                    <span class="fw-bold <?= $balDue > 0 ? 'text-danger' : 'text-success' ?>">
                      <?= !empty($invoice['due_date']) && $invoice['due_date'] !== '0000-00-00' ? date('d M Y', strtotime($invoice['due_date'])) : 'Due on receipt' ?>
                    </span>
                  </div>
                  <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Payment Terms:</span>
                    <span class="fw-semibold text-uppercase"><?= htmlspecialchars(str_replace('_', ' ', $invoice['payment_terms'] ?? 'Due on Receipt')) ?></span>
                  </div>
                  <div class="d-flex justify-content-between small">
                    <span class="text-muted">Currency:</span>
                    <span class="fw-bold" style="color: <?= $themeColor ?>;"><?= htmlspecialchars($activeCurrency . ' (' . $activeSymbol . ')') ?></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Line Items Table -->
            <div class="table-responsive mb-4">
              <table class="table table-bordered mb-0">
                <thead class="text-uppercase small text-white" style="background-color: <?= $themeColor ?>;">
                  <tr>
                    <th style="width:45px;">#</th>
                    <th>Item Description</th>
                    <th class="text-center" style="width:85px;">Qty</th>
                    <th class="text-end" style="width:135px;">Unit Rate</th>
                    <th class="text-center" style="width:85px;">Tax</th>
                    <th class="text-end" style="width:150px;">Line Total</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($items)): ?>
                  <tr>
                    <td>1</td>
                    <td><strong>Standard Invoiced Services / Goods</strong></td>
                    <td class="text-center">1.0</td>
                    <td class="text-end"><?= format_currency($invoice['subtotal'] ?? $invoice['total_amount'] ?? 0, $activeCurrency) ?></td>
                    <td class="text-center">—</td>
                    <td class="text-end fw-bold"><?= format_currency($invoice['total_amount'] ?? 0, $activeCurrency) ?></td>
                  </tr>
                  <?php else: ?>
                  <?php foreach ($items as $idx => $it): ?>
                  <tr>
                    <td><?= $idx + 1 ?></td>
                    <td>
                      <strong><?= htmlspecialchars((string)($it['product_name'] ?: ($it['item_description'] ?: ($it['description'] ?: 'Item ' . ($idx + 1))))) ?></strong>
                      <?php if (!empty($it['item_details'])): ?>
                      <div class="text-muted small"><?= nl2br(htmlspecialchars((string)$it['item_details'])) ?></div>
                      <?php elseif (!empty($it['description']) && !empty($it['product_name'])): ?>
                      <div class="text-muted small"><?= nl2br(htmlspecialchars((string)$it['description'])) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="text-center"><?= number_format((float)($it['quantity'] ?? ($it['qty'] ?? 1)), 1) ?></td>
                    <td class="text-end"><?= format_currency($it['unit_price'] ?? ($it['price'] ?? 0), $activeCurrency) ?></td>
                    <td class="text-center"><?= ($it['tax_rate'] ?? 0) > 0 ? ($it['tax_rate'] . '%') : '—' ?></td>
                    <td class="text-end fw-bold"><?= format_currency($it['total'] ?? ($it['amount'] ?? 0), $activeCurrency) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Totals & Notes -->
            <div class="row g-4 mb-4 justify-content-between align-items-start">
              <div class="col-md-6 col-lg-6">
                <?php if (!empty($invoice['notes'] ?: $invoice['note'])): ?>
                <div class="p-3 bg-light rounded border mb-3">
                  <h6 class="fw-bold small text-uppercase text-muted mb-2">Terms, Conditions &amp; Notes:</h6>
                  <p class="mb-0 small" style="white-space: pre-line;"><?= htmlspecialchars((string)($invoice['notes'] ?: $invoice['note'])) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($invoice['payment_instructions'])): ?>
                <div class="p-3 rounded border border-success bg-success bg-opacity-10">
                  <h6 class="fw-bold small text-uppercase text-success mb-2"><i class="ti ti-cash me-1"></i>Payment Instructions:</h6>
                  <p class="mb-0 small text-dark" style="white-space: pre-line;"><?= htmlspecialchars((string)$invoice['payment_instructions']) ?></p>
                </div>
                <?php endif; ?>
              </div>

              <!-- Right: Structured, High-Contrast Totals & Balance Due Card -->
              <div class="col-md-6 col-lg-6">
                <div class="invoice-summary-card">
                  <table class="summary-table">
                    <tbody>
                      <tr>
                        <td class="summary-sub-label">Subtotal:</td>
                        <td class="summary-sub-val"><?= format_currency($invoice['subtotal'] ?? $invoice['sub_total'] ?? $invoice['total_amount'] ?? 0, $activeCurrency) ?></td>
                      </tr>
                      <?php if (($invoice['tax_amount'] ?? 0) > 0): ?>
                      <tr>
                        <td class="summary-sub-label">Tax / VAT:</td>
                        <td class="summary-sub-val"><?= format_currency($invoice['tax_amount'], $activeCurrency) ?></td>
                      </tr>
                      <?php endif; ?>
                      <?php if (($invoice['discount_amount'] ?? 0) > 0): ?>
                      <tr>
                        <td class="summary-sub-label text-danger">Discount:</td>
                        <td class="summary-sub-val text-danger">-<?= format_currency($invoice['discount_amount'], $activeCurrency) ?></td>
                      </tr>
                      <?php endif; ?>
                      <?php if ($paidAmt > 0): ?>
                      <tr>
                        <td class="summary-sub-label text-success">Paid / Settled:</td>
                        <td class="summary-sub-val text-success"><?= format_currency($paidAmt, $activeCurrency) ?></td>
                      </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>

                  <div class="summary-divider"></div>

                  <!-- Total Amount Row -->
                  <div class="summary-stat-row summary-total-row">
                    <span class="stat-label">Total Amount:</span>
                    <span class="stat-val"><?= format_currency($totalAmt, $activeCurrency) ?></span>
                  </div>

                  <!-- Balance Due Row -->
                  <?php if ($balDue > 0): ?>
                  <div class="summary-stat-row summary-due-row">
                    <span class="stat-label">Balance Due:</span>
                    <span class="stat-val"><?= format_currency($balDue, $activeCurrency) ?></span>
                  </div>
                  <?php else: ?>
                  <div class="summary-stat-row summary-settled-row">
                    <span class="stat-label">Balance:</span>
                    <span class="stat-val"><i class="ti ti-circle-check text-success me-1"></i>Settled (0.00)</span>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Footer Note -->
            <div class="text-center text-muted small pt-3 border-top">
              Official Invoice &bull; Generated via V-Commerce Enterprise &bull; Thank you for your business.
            </div>

          </div>
        </div>
      </div>

      <!-- TAB 2: Embedded Direct PDF Stream Engine -->
      <div class="tab-pane fade" id="pdfViewPane" role="tabpanel">
        <div class="card shadow-sm border-0">
          <div class="card-body p-0">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom bg-light">
              <span class="fw-bold small text-muted"><i class="ti ti-file-type-pdf text-danger me-1"></i> Live Dompdf Binary Stream</span>
              <a href="<?= $pdfDownloadUrl ?>" class="btn btn-sm btn-primary" target="_blank">
                <i class="ti ti-external-link me-1"></i> Open in Full Browser Tab
              </a>
            </div>
            <div style="height: 850px; width: 100%; background: #525659;" id="pdfIframeWrapper">
              <div class="text-center py-5 text-white" id="pdfLoadingText">
                <div class="spinner-border text-light mb-3"></div>
                <p>Loading real PDF stream...</p>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Payment Ledger & Official Receipts Section -->
    <div class="card shadow-sm mt-4 payments-card-section d-print-none">
      <div class="card-header d-flex justify-content-between align-items-center bg-light">
        <h5 class="mb-0 fw-bold">
          <i class="ti ti-receipt text-success me-2"></i> Payment History &amp; Official Receipts
        </h5>
        <?php if ($statusKey !== 'paid' && hasPermission('edit_invoices')): ?>
        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
          <i class="ti ti-plus me-1"></i> Record New Payment
        </button>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($payments)): ?>
        <div class="text-center py-4 text-muted">
          <i class="ti ti-receipt-off fs-2 d-block mb-1 opacity-50"></i>
          No payments recorded yet for this invoice.
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light small">
              <tr>
                <th>Receipt #</th>
                <th>Date &amp; Time</th>
                <th>Payment Mode</th>
                <th>Transaction Code / Ref</th>
                <th>Processed By</th>
                <th class="text-end">Amount Paid</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
              <tr>
                <td>
                  <strong class="text-primary"><?= htmlspecialchars($p['receipt_no'] ?: ('RCP-' . $p['id'])) ?></strong>
                </td>
                <td><?= date('d M Y, h:i A', strtotime($p['paid_at'])) ?></td>
                <td>
                  <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                    <?= htmlspecialchars($p['mode_of_payment']) ?>
                  </span>
                </td>
                <td>
                  <?php if (!empty($p['transaction_code'])): ?>
                    <span class="badge bg-dark font-monospace"><?= htmlspecialchars($p['transaction_code']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($p['user_name'] ?: ($p['username'] ?: 'System')) ?></td>
                <td class="text-end fw-bold text-success">
                  <?= format_currency($p['amount_paid'], $activeCurrency) ?>
                </td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <a href="<?= !empty($p['uuid']) ? url('receipt/' . $p['uuid']) : url('crm-receipts/view/' . $p['id']) ?>" class="btn btn-outline-primary" title="View &amp; Print Receipt">
                      <i class="ti ti-receipt me-1"></i> Receipt
                    </a>
                    <a href="<?= !empty($p['uuid']) ? url('pdf/receipt/' . $p['uuid']) : url('download_receipt_pdf.php?id=' . $p['id']) ?>" class="btn btn-outline-danger" title="Download PDF" target="_blank">
                      <i class="ti ti-file-type-pdf"></i>
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<!-- ====================================================================== -->
<!-- 1. RECORD PAYMENT MODAL (M-Pesa, Bank, Cash, Partial Payments)        -->
<!-- ====================================================================== -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title text-white fw-bold">
          <i class="ti ti-cash me-2"></i> Record Invoice Payment
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="recordPaymentForm">
        <input type="hidden" name="invoice_id" value="<?= $id ?>">
        <div class="modal-body p-4">
          <!-- Summary Balances -->
          <div class="row g-2 mb-3 text-center">
            <div class="col-4">
              <div class="p-2 border rounded bg-light">
                <small class="text-muted d-block" style="font-size:11px;">Total Invoice</small>
                <strong class="fs-13 text-dark"><?= format_currency($totalAmt, $activeCurrency) ?></strong>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 border rounded bg-light">
                <small class="text-muted d-block" style="font-size:11px;">Already Paid</small>
                <strong class="fs-13 text-success"><?= format_currency($paidAmt, $activeCurrency) ?></strong>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 border rounded bg-light">
                <small class="text-muted d-block" style="font-size:11px;">Balance Due</small>
                <strong class="fs-13 text-danger" id="modalBalDue"><?= format_currency($balDue, $activeCurrency) ?></strong>
              </div>
            </div>
          </div>

          <!-- Payment Amount Field -->
          <div class="mb-3">
            <label class="form-label fw-bold">Payment Amount (<?= htmlspecialchars($activeSymbol) ?>) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text fw-bold"><?= htmlspecialchars($activeSymbol) ?></span>
              <input type="number" step="0.01" min="0.01" max="<?= $balDue ?>" name="amount" id="payAmountInput" class="form-control form-control-lg fw-bold text-success" value="<?= $balDue ?>" required oninput="calcRemainingBalance(this.value)">
            </div>
            <!-- Preset Quick Buttons -->
            <div class="d-flex gap-2 mt-2">
              <button type="button" class="btn btn-xs btn-outline-success" onclick="setPayAmount(<?= $balDue ?>)">Full Balance</button>
              <?php if ($balDue > 1): ?>
              <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setPayAmount(<?= round($balDue / 2, 2) ?>)">50% Partial</button>
              <?php endif; ?>
              <small class="ms-auto text-muted align-self-center" id="payRemainingText">Settle in full</small>
            </div>
          </div>

          <!-- Mode of Payment -->
          <div class="mb-3">
            <label class="form-label fw-bold">Mode of Payment <span class="text-danger">*</span></label>
            <div class="row g-2">
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="modeMpesa" value="mpesa" checked onchange="toggleModeFields('mpesa')">
                <label class="btn btn-outline-success w-100 py-2 d-flex flex-column align-items-center" for="modeMpesa">
                  <i class="ti ti-device-mobile fs-3 mb-1"></i>
                  <span class="fw-bold fs-12">M-Pesa</span>
                </label>
              </div>
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="modeBank" value="bank" onchange="toggleModeFields('bank')">
                <label class="btn btn-outline-primary w-100 py-2 d-flex flex-column align-items-center" for="modeBank">
                  <i class="ti ti-building-bank fs-3 mb-1"></i>
                  <span class="fw-bold fs-12">Bank</span>
                </label>
              </div>
              <div class="col-4">
                <input type="radio" class="btn-check" name="payment_mode" id="modeCash" value="cash" onchange="toggleModeFields('cash')">
                <label class="btn btn-outline-warning w-100 py-2 d-flex flex-column align-items-center" for="modeCash">
                  <i class="ti ti-cash fs-3 mb-1"></i>
                  <span class="fw-bold fs-12">Cash</span>
                </label>
              </div>
            </div>
          </div>

          <!-- Dynamic Transaction / Reference Code -->
          <div class="mb-3" id="fieldTxCodeWrapper">
            <label class="form-label fw-bold" id="lblTxCode">M-Pesa Transaction Code (Optional)</label>
            <input type="text" name="transaction_code" id="txtTransactionCode" class="form-control font-monospace text-uppercase" placeholder="e.g. QHD456XYZ9">
            <small class="text-muted" id="subTxCode">Safaricom 10-character confirmation code</small>
          </div>

          <!-- Cash Received Calculator (Visible only when Cash is selected) -->
          <div class="mb-3 d-none" id="fieldCashTenderedWrapper">
            <label class="form-label fw-bold">Cash Received (Optional)</label>
            <div class="input-group">
              <span class="input-group-text"><?= htmlspecialchars($activeSymbol) ?></span>
              <input type="number" step="0.01" name="cash_tendered" id="txtCashTendered" class="form-control" placeholder="Amount handed by customer" oninput="calcChangeDue(this.value)">
            </div>
            <div class="small text-muted mt-1" id="changeDueText">Change due: <?= htmlspecialchars($activeSymbol) ?> 0.00</div>
          </div>

          <!-- Payment Date & Memo -->
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label small text-muted">Payment Date</label>
              <input type="datetime-local" name="payment_date" class="form-control form-control-sm" value="<?= date('Y-m-d\TH:i') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small text-muted">Payment Memo / Note</label>
              <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Direct transfer, till receipt">
            </div>
          </div>

          <!-- Auto-Redirect Checkbox -->
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="chkRedirectReceipt" checked>
            <label class="form-check-label small fw-semibold" for="chkRedirectReceipt">
              Immediately generate and view official payment receipt
            </label>
          </div>

        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="btnSubmitPayment">
            <span class="btn-text"><i class="ti ti-check me-1"></i> Record &amp; Generate Receipt</span>
            <span class="spinner-border spinner-border-sm d-none" id="paymentSpinner"></span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ====================================================================== -->
<!-- 2. EMAIL SHARE MODAL (PDF Attached Directly - No Links)                 -->
<!-- ====================================================================== -->
<div class="modal fade" id="emailShareModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title text-white fw-bold">
          <i class="ti ti-mail me-2"></i> Share Invoice via Email (PDF Attached)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label fw-bold">Recipient Email</label>
          <input type="email" id="emailRecipient" class="form-control" value="<?= htmlspecialchars((string)$invoice['customer_email']) ?>" placeholder="client@example.com">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Subject</label>
          <input type="text" id="emailSubject" class="form-control" value="Official Invoice #<?= htmlspecialchars($invoiceNo) ?> from <?= htmlspecialchars((string)($invoice['company_name'] ?: 'V-Commerce')) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Message Preview</label>
          <textarea id="emailMessage" class="form-control" rows="5"><?= htmlspecialchars($shareText) ?></textarea>
        </div>
        <div class="p-2.5 rounded bg-light border d-flex align-items-center gap-2 mb-2">
          <i class="ti ti-file-text text-danger fs-3"></i>
          <div>
            <div class="fw-bold fs-13 text-dark">Invoice_<?= htmlspecialchars($invoiceNo) ?>.pdf</div>
            <div class="small text-success fw-semibold"><i class="ti ti-paperclip me-1"></i>Official PDF document attached directly (No web links)</div>
          </div>
        </div>
        <div id="emailInvoiceAlert" class="mt-2" style="display:none;"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary fw-bold" id="btnSendInvoiceEmail" onclick="dispatchInvoiceEmailWithPdf('<?= !empty($invoice['uuid']) ? $invoice['uuid'] : $invoice['id'] ?>')">
          <i class="ti ti-send me-1"></i> Send Email with PDF
        </button>
      </div>
    </div>
  </div>
</div>

<script>
// Toggle Live PDF Iframe
let pdfLoaded = false;
function loadPdfIframe() {
  if (pdfLoaded) return;
  const wrapper = document.getElementById('pdfIframeWrapper');
  wrapper.innerHTML = `<iframe src="<?= $pdfPreviewUrl ?>" style="width:100%; height:850px; border:none;" title="Invoice PDF Stream"></iframe>`;
  pdfLoaded = true;
}

// Payment Modal Helpers
const totalBal = <?= $balDue ?>;
function setPayAmount(val) {
  document.getElementById('payAmountInput').value = val;
  calcRemainingBalance(val);
}

function calcRemainingBalance(val) {
  const p = parseFloat(val) || 0;
  const rem = Math.max(0, totalBal - p);
  const textEl = document.getElementById('payRemainingText');
  if (rem <= 0.001) {
    textEl.innerHTML = '<span class="text-success fw-bold">&#10003; Settle in full</span>';
  } else {
    textEl.innerHTML = `<span class="text-warning fw-bold">Partial (Remaining: <?= htmlspecialchars($activeSymbol) ?> ${rem.toLocaleString(undefined, {minimumFractionDigits: 2})})</span>`;
  }
}

function toggleModeFields(mode) {
  const wrapper = document.getElementById('fieldTxCodeWrapper');
  const lbl = document.getElementById('lblTxCode');
  const sub = document.getElementById('subTxCode');
  const input = document.getElementById('txtTransactionCode');
  const cashWrapper = document.getElementById('fieldCashTenderedWrapper');

  if (mode === 'mpesa') {
    wrapper.classList.remove('d-none');
    cashWrapper.classList.add('d-none');
    lbl.innerText = 'M-Pesa Transaction Code (Optional)';
    input.placeholder = 'e.g. QHD456XYZ9';
    sub.innerText = 'Safaricom 10-character confirmation code';
  } else if (mode === 'bank') {
    wrapper.classList.remove('d-none');
    cashWrapper.classList.add('d-none');
    lbl.innerText = 'Bank Reference / Confirmation Code (Optional)';
    input.placeholder = 'e.g. TXN-998822 or FT240...';
    sub.innerText = 'Bank wire / RTGS / EFT transaction reference';
  } else if (mode === 'cash') {
    wrapper.classList.add('d-none');
    cashWrapper.classList.remove('d-none');
  }
}

function calcChangeDue(tendered) {
  const t = parseFloat(tendered) || 0;
  const pay = parseFloat(document.getElementById('payAmountInput').value) || 0;
  const change = Math.max(0, t - pay);
  document.getElementById('changeDueText').innerText = 'Change due: <?= htmlspecialchars($activeSymbol) ?> ' + change.toLocaleString(undefined, {minimumFractionDigits: 2});
}

// AJAX Form Submit for Payment
document.getElementById('recordPaymentForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const form = this;
  const btn = document.getElementById('btnSubmitPayment');
  const spinner = document.getElementById('paymentSpinner');
  const btnText = btn.querySelector('.btn-text');

  btn.disabled = true;
  spinner.classList.remove('d-none');
  btnText.innerText = 'Processing...';

  const formData = new FormData(form);

  fetch('api/invoices/record-payment.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const redirectReceipt = document.getElementById('chkRedirectReceipt').checked;
      if (redirectReceipt && (data.uuid || data.payment_id)) {
        window.location.href = data.uuid ? ('receipt/' + data.uuid) : ('crm-receipt-view.php?id=' + data.payment_id);
      } else {
        window.location.href = '<?= url("crm-invoices/view/" . $id) ?>?updated=1';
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

// Direct PDF Document Sharing (File-based share, zero links)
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
function dispatchInvoiceEmailWithPdf(docRef) {
  const btn = document.getElementById('btnSendInvoiceEmail');
  const alertBox = document.getElementById('emailInvoiceAlert');
  const recipient = document.getElementById('emailRecipient').value.trim();
  const subject = document.getElementById('emailSubject').value.trim();
  const message = document.getElementById('emailMessage').value.trim();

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
  formData.append('type', 'invoice');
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
        const modal = bootstrap.Modal.getInstance(document.getElementById('emailShareModal'));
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

// Print Handler
function printExactDocument(elementId) {
  window.print();
}
</script>

<?php include_once 'inc/footer.php'; ?>
