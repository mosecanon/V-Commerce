<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_quotations');
include_once 'inc/navigation.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));
$currentTemplate = $_GET['template'] ?? null;

$stmt = $pdo->prepare("
    SELECT q.*, 
           COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), q.client_name, q.customer_name) AS customer_name, 
           COALESCE(c.email, q.client_email, q.customer_email) AS customer_email, 
           COALESCE(c.phone, q.client_phone, q.customer_phone) AS customer_phone, 
           COALESCE(c.address, c.address_line1, q.client_address, q.customer_address) AS customer_address,
           COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name, 
           COALESCE(cp.email, t.email) AS comp_email, 
           COALESCE(cp.phone, t.phone) AS comp_phone, 
           COALESCE(cp.address, t.address) AS comp_address, 
           cp.tax_pin,
           COALESCE(cp.logo, t.logo) AS comp_logo
    FROM quotations q
    LEFT JOIN customers c ON q.customer_id = c.id
    LEFT JOIN company_profile cp ON cp.tenant_id = q.tenant_id
    LEFT JOIN tenants t ON t.id = q.tenant_id
    WHERE q.id = ? AND q.tenant_id = ?
    ORDER BY cp.id DESC
    LIMIT 1
");
$stmt->execute([$id, $tenant_id]);
$quote = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quote) {
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Quotation not found or access denied.</div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

$template = $currentTemplate ?: ($quote['template'] ?? 'modern');
if (!in_array($template, ['modern','premium','minimal','corporate','creative','african'])) {
    $template = 'modern';
}

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($quote['tenant_id'] ?? $tenant_id) : ['code'=>'KES','symbol'=>'KSh'];
$activeCurrency = $currInfo['code'];
$activeSymbol   = $currInfo['symbol'];

// Fetch quotation items with product name if linked
$itemStmt = $pdo->prepare("
    SELECT qi.*, p.name AS product_name 
    FROM quotation_items qi 
    LEFT JOIN products p ON qi.product_id = p.id 
    WHERE qi.quotation_id = ?
    ORDER BY qi.sort_order ASC, qi.id ASC
");
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$status_colors = [
    'draft'     => 'secondary',
    'sent'      => 'info',
    'accepted'  => 'success',
    'rejected'  => 'danger',
    'declined'  => 'danger',
    'expired'   => 'warning',
    'cancelled' => 'dark'
];
$statusKey = strtolower((string)($quote['status'] ?? 'draft'));

$templateColors = [
    'modern'    => '#176FB8',
    'premium'   => '#B45309',
    'minimal'   => '#334155',
    'corporate' => '#1E3A8A',
    'creative'  => '#7C3AED',
    'african'   => '#C2410C'
];
$themeColor = $templateColors[$template] ?? '#176FB8';

$totalAmt = (float)($quote['total_amount'] ?? 0);
$subtotal = (float)($quote['subtotal'] ?? $totalAmt);
$taxAmt   = (float)($quote['tax_amount'] ?? 0);
$discAmt  = (float)($quote['discount_amount'] ?? 0);

$quoteNo = $quote['quotation_number'] ?? ('QTN-' . $id);
$pdfDownloadUrl = !empty($quote['uuid']) 
    ? url('pdf/quote/' . $quote['uuid'] . '?template=' . $template)
    : url('download_pdf.php?type=quotation&id=' . $id . '&template=' . $template);
$pdfPreviewUrl  = !empty($quote['uuid']) 
    ? url('pdf/quote/' . $quote['uuid'] . '?template=' . $template . '&view=1')
    : url('download_pdf.php?type=quotation&id=' . $id . '&template=' . $template . '&view=1');

// Pre-fill share text without web download links - official PDF is shared/attached directly
$validUntilStr = !empty($quote['valid_until']) ? date('d M Y', strtotime($quote['valid_until'])) : '30 Days from issue';
$shareText = "Hello " . ($quote['customer_name'] ?: 'Valued Client') . ",\nHere is your official Quotation #{$quoteNo} from " . ($quote['company_name'] ?: 'V-Commerce') . ".\nTotal Estimate: {$activeCurrency} " . number_format($totalAmt, 2) . "\nValidity: Valid until " . $validUntilStr . "\n\nPlease find your official quotation PDF attached.";
$waShareUrl = "https://wa.me/" . preg_replace('/[^0-9]/', '', (string)$quote['customer_phone']) . "?text=" . urlencode($shareText);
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
.stamp-accepted {
  border-color: #10b981;
  color: #10b981;
  background: rgba(16, 185, 129, 0.08);
}
.stamp-declined, .stamp-rejected {
  border-color: #ef4444;
  color: #ef4444;
  background: rgba(239, 68, 68, 0.08);
}
.stamp-expired {
  border-color: #f59e0b;
  color: #f59e0b;
  background: rgba(245, 158, 11, 0.08);
}
.stamp-sent {
  border-color: #2563eb;
  color: #2563eb;
  background: rgba(37, 99, 235, 0.08);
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
  padding: 22px 26px;
  border-radius: 4px;
  margin-bottom: 24px;
  border-left: 6px solid #60a5fa;
}
.tpl-creative .top-header-band {
  background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%);
  color: #ffffff;
  padding: 24px 26px;
  border-radius: 12px;
  margin-bottom: 24px;
}
.tpl-african .top-header-band {
  background: linear-gradient(135deg, #7c2d12 0%, #c2410c 70%, #d97706 100%);
  color: #ffffff;
  padding: 22px 26px;
  border-radius: 8px;
  margin-bottom: 24px;
  border-bottom: 3px solid #fdba74;
}

.table-items th {
  background-color: <?= $themeColor ?> !important;
  color: #ffffff !important;
  text-transform: uppercase;
  font-size: 11px;
  letter-spacing: 0.8px;
  padding: 10px 14px;
  border: none;
}
.tpl-minimal .table-items th {
  background-color: #f1f5f9 !important;
  color: #0f172a !important;
  border-bottom: 2px solid #0f172a;
}

.total-payable-card {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  color: #ffffff;
  border-radius: 8px;
  padding: 16px 20px;
  margin-top: 15px;
}
.total-payable-card .total-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #94a3b8;
}
.total-payable-card .total-amount {
  font-size: 20px;
  font-weight: 800;
  color: #38bdf8;
  white-space: nowrap !important;
}

/* Nav tabs styling */
.preview-nav-tabs .nav-link {
  font-weight: 600;
  color: #64748b;
  border: none;
  border-bottom: 2px solid transparent;
  padding: 10px 18px;
}
.preview-nav-tabs .nav-link.active {
  color: <?= $themeColor ?>;
  border-bottom: 2px solid <?= $themeColor ?>;
  background: transparent;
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

@media print {
  body * { visibility: hidden; }
  .a4-paper, .a4-paper * { visibility: visible; }
  .a4-paper {
    position: absolute;
    left: 0;
    top: 0;
    width: 100% !important;
    max-width: 100% !important;
    box-shadow: none !important;
    border: none !important;
    padding: 0 !important;
  }
}
</style>

<div class="page-wrapper">
  <div class="content">
    
    <!-- Top Action Header -->
    <div class="page-header d-print-none mb-3">
      <div class="d-flex justify-content-between align-items-center w-100 flex-wrap gap-2">
        <div class="page-title">
          <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 fw-bold">Quotation #<?= htmlspecialchars((string)$quoteNo) ?></h4>
            <span class="badge bg-<?= $status_colors[$statusKey] ?? 'secondary' ?> text-uppercase px-2 py-1 fs-11">
              <?= ucfirst($statusKey) ?>
            </span>
          </div>
          <h6 class="text-muted mb-0"><a href="<?= url('crm-quotes') ?>">Quotations</a> &raquo; Live PDF &amp; Document Preview</h6>
        </div>

        <div class="page-btn d-flex align-items-center gap-2 flex-wrap">
          
          <!-- Template Picker Dropdown -->
          <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
              <i class="ti ti-palette me-1"></i> Style: <strong class="text-primary"><?= ucfirst($template) ?></strong>
            </button>
            <ul class="dropdown-menu dropdown-menu-end template-dropdown-menu">
              <li><h6 class="dropdown-header text-uppercase text-muted fs-11 px-2 mb-1">Choose PDF Template Style</h6></li>
              <?php foreach (['modern'=>'Modern Blue', 'premium'=>'Premium Gold', 'minimal'=>'Minimal Clean', 'corporate'=>'Corporate Navy', 'creative'=>'Creative Violet', 'african'=>'African Amber'] as $tKey => $tLabel): 
                $isTplActive = ($template === $tKey);
              ?>
              <li>
                <a class="template-dropdown-item <?= $isTplActive ? 'is-active' : '' ?>" href="<?= url('crm-quotes/view/' . $id) ?>?template=<?= $tKey ?>">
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

          <!-- High-Conversion Share Dropdown (Shares PDF Directly - No Links) -->
          <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle shadow-sm" data-bs-toggle="dropdown">
              <i class="ti ti-share me-1"></i> <strong>Share Quote</strong>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px;">
              <li>
                <a class="dropdown-item py-2 rounded text-success fw-semibold" href="javascript:void(0);" onclick="shareDocumentPdf('Quotation_<?= htmlspecialchars($quoteNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareText)) ?>', '<?= preg_replace('/[^0-9]/', '', (string)$quote['customer_phone']) ?>')">
                  <i class="ti ti-brand-whatsapp fs-5 me-2"></i> Share to WhatsApp (PDF)
                </a>
              </li>
              <li>
                <a class="dropdown-item py-2 rounded text-primary fw-semibold" href="#" data-bs-toggle="modal" data-bs-target="#emailQuoteShareModal">
                  <i class="ti ti-mail fs-5 me-2"></i> Share via Email (PDF Attached)
                </a>
              </li>
              <li><hr class="dropdown-divider my-1"></li>
              <li>
                <a class="dropdown-item py-2 rounded text-dark" href="javascript:void(0)" onclick="shareDocumentPdf('Quotation_<?= htmlspecialchars($quoteNo) ?>.pdf', '<?= $pdfDownloadUrl ?>', '<?= addslashes(rawurlencode($shareText)) ?>', '')">
                  <i class="ti ti-device-mobile-message fs-5 me-2"></i> Native Device Share (PDF)
                </a>
              </li>
            </ul>
          </div>

          <!-- Download PDF -->
          <a href="<?= $pdfDownloadUrl ?>" class="btn btn-success shadow-sm" target="_blank">
            <i class="ti ti-download me-1"></i> Download PDF
          </a>

          <!-- Print Document -->
          <button class="btn btn-outline-dark" onclick="window.print()">
            <i class="ti ti-printer me-1"></i> Print
          </button>

          <!-- Edit Quotation -->
          <?php if (hasPermission('edit_quotations') || hasPermission('create_quotations')): ?>
          <a href="<?= url('crm-quotes/edit/' . $id) ?>" class="btn btn-outline-warning">
            <i class="ti ti-edit me-1"></i> Edit
          </a>
          <?php endif; ?>

          <!-- Convert to Invoice Button -->
          <?php if (hasPermission('create_invoices')): ?>
          <a href="<?= url('crm-quotes/convert/' . $id) ?>" class="btn btn-outline-success" onclick="return confirm('Convert this quotation into an official customer invoice?')">
            <i class="ti ti-receipt me-1"></i> Convert to Invoice
          </a>
          <?php endif; ?>

        </div>
      </div>
    </div>

    <!-- Alert Banners -->
    <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-print-none" role="alert">
      <div class="d-flex align-items-center">
        <i class="ti ti-circle-check fs-4 me-2"></i>
        <div>
          <strong>Quotation #<?= htmlspecialchars((string)$quoteNo) ?> Created Successfully!</strong>
          <span class="d-block small text-muted">A live PDF preview is rendered below. You can immediately share via WhatsApp or Email, or download the official PDF.</span>
        </div>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-info alert-dismissible fade show shadow-sm border-0 d-print-none" role="alert">
      <i class="ti ti-check-circle me-1"></i> <strong>Quotation updated successfully!</strong>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- View Mode Tabs (Realistic Document Canvas vs PDF Stream) -->
    <ul class="nav nav-tabs preview-nav-tabs mb-3 d-print-none" role="tablist">
      <li class="nav-item">
        <button class="nav-link active" id="tab-canvas-btn" data-bs-toggle="tab" data-bs-target="#tabCanvas" type="button" role="tab">
          <i class="ti ti-file-text me-1"></i> Document Paper Preview (<?= ucfirst($template) ?>)
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" id="tab-pdf-btn" data-bs-toggle="tab" data-bs-target="#tabPdf" type="button" role="tab" onclick="loadQuotePdfIframe()">
          <i class="ti ti-file-search me-1"></i> Embedded PDF Engine Stream
        </button>
      </li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content">
      
      <!-- TAB 1: REALISTIC A4 DOCUMENT PAPER PREVIEW -->
      <div class="tab-pane fade show active" id="tabCanvas" role="tabpanel">
        <div class="document-canvas-container">
          <div class="a4-paper tpl-<?= $template ?>" id="printablePaper">
            
            <!-- Authentic Status Stamp -->
            <?php if ($statusKey === 'accepted'): ?>
              <div class="paper-stamp stamp-accepted">ACCEPTED</div>
            <?php elseif ($statusKey === 'declined' || $statusKey === 'rejected'): ?>
              <div class="paper-stamp stamp-declined">DECLINED</div>
            <?php elseif ($statusKey === 'expired'): ?>
              <div class="paper-stamp stamp-expired">EXPIRED</div>
            <?php elseif ($statusKey === 'sent'): ?>
              <div class="paper-stamp stamp-sent">SENT</div>
            <?php else: ?>
              <div class="paper-stamp stamp-draft">DRAFT</div>
            <?php endif; ?>

            <!-- Template Header Band -->
            <div class="top-header-band">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div style="max-width: 65%;">
                  <?php if (!empty($quote['comp_logo']) && file_exists($quote['comp_logo'])): ?>
                    <img src="<?= htmlspecialchars((string)$quote['comp_logo']) ?>" style="max-height:55px; max-width:180px; margin-bottom:8px; object-fit:contain;" alt="Logo"><br>
                  <?php endif; ?>
                  <h3 class="fw-bolder mb-1" style="<?= $template === 'minimal' ? 'color: #0f172a;' : 'color: inherit;' ?>">
                    <?= htmlspecialchars((string)($quote['company_name'] ?: 'V-Commerce Enterprise')) ?>
                  </h3>
                  <div class="small opacity-85" style="line-height: 1.4; <?= $template === 'minimal' ? 'color: #64748b;' : '' ?>">
                    <?= nl2br(htmlspecialchars((string)($quote['comp_address'] ?: ''))) ?><br>
                    <?= htmlspecialchars((string)($quote['comp_email'] ?: '')) ?> &bull; <?= htmlspecialchars((string)($quote['comp_phone'] ?: '')) ?>
                    <?php if (!empty($quote['tax_pin'])): ?>
                      <br>Tax PIN: <strong><?= htmlspecialchars((string)$quote['tax_pin']) ?></strong>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="text-end">
                  <h2 class="text-uppercase fw-bold mb-0" style="letter-spacing:1px; <?= $template === 'minimal' ? 'color: #0f172a;' : 'color: inherit;' ?>">QUOTATION</h2>
                  <div class="fs-14 fw-bold opacity-90">#<?= htmlspecialchars((string)$quoteNo) ?></div>
                  <div class="mt-2 small opacity-75">Active Style: <strong><?= ucfirst($template) ?></strong></div>
                </div>
              </div>
            </div>

            <!-- Subject / Scope Bar (if present) -->
            <?php if (!empty($quote['subject'])): ?>
            <div class="p-3 mb-4 rounded border-start border-4" style="background:#f8fafc; border-color: <?= $themeColor ?> !important;">
              <div class="small text-muted text-uppercase fw-bold" style="font-size:10px;">Subject / Scope:</div>
              <strong class="text-dark fs-14"><?= htmlspecialchars((string)$quote['subject']) ?></strong>
            </div>
            <?php endif; ?>

            <!-- Customer & Validity Meta Grid -->
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100">
                  <div class="text-uppercase text-muted fw-bold small mb-2" style="font-size:10px; letter-spacing:0.5px;">Quotation Prepared For</div>
                  <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars((string)($quote['customer_name'] ?: 'Valued Client')) ?></h5>
                  <?php if (!empty($quote['customer_address'])): ?>
                    <p class="text-muted small mb-1"><?= nl2br(htmlspecialchars((string)$quote['customer_address'])) ?></p>
                  <?php endif; ?>
                  <div class="small text-muted">
                    <?php if (!empty($quote['customer_email'])): ?>
                      <i class="ti ti-mail me-1"></i><?= htmlspecialchars((string)$quote['customer_email']) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($quote['customer_phone'])): ?>
                      <i class="ti ti-phone me-1"></i><?= htmlspecialchars((string)$quote['customer_phone']) ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100">
                  <div class="text-uppercase text-muted fw-bold small mb-2" style="font-size:10px; letter-spacing:0.5px;">Validity &amp; Terms</div>
                  <table class="table table-sm table-borderless mb-0 small">
                    <tr>
                      <td class="text-muted ps-0">Issue Date:</td>
                      <td class="text-end fw-semibold pe-0">
                        <?= !empty($quote['issue_date']) ? date('d M Y', strtotime($quote['issue_date'])) : date('d M Y', strtotime($quote['created_at'])) ?>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted ps-0">Valid Until:</td>
                      <td class="text-end fw-bold text-danger pe-0">
                        <?= !empty($quote['valid_until']) ? date('d M Y', strtotime($quote['valid_until'])) : '30 Days from issue' ?>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted ps-0">Status:</td>
                      <td class="text-end fw-bold pe-0 text-uppercase" style="color: <?= $themeColor ?>;">
                        <?= htmlspecialchars((string)$statusKey) ?>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted ps-0">Currency:</td>
                      <td class="text-end fw-semibold pe-0"><?= htmlspecialchars($activeCurrency . ' (' . $activeSymbol . ')') ?></td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>

            <!-- Line Items Table -->
            <div class="table-responsive mb-4">
              <table class="table table-items table-bordered align-middle mb-0">
                <thead>
                  <tr>
                    <th style="width: 45px;" class="text-center">#</th>
                    <th>Description &amp; Specifications</th>
                    <th style="width: 90px;" class="text-center">Qty</th>
                    <th style="width: 140px;" class="text-end">Unit Rate</th>
                    <th style="width: 80px;" class="text-center">Tax</th>
                    <th style="width: 150px;" class="text-end">Line Total</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($items)): ?>
                  <tr>
                    <td class="text-center">1</td>
                    <td>
                      <strong><?= htmlspecialchars((string)($quote['subject'] ?: 'Quoted Products & Services')) ?></strong>
                    </td>
                    <td class="text-center">1.0</td>
                    <td class="text-end"><?= format_currency($totalAmt, $activeCurrency) ?></td>
                    <td class="text-center">—</td>
                    <td class="text-end fw-bold"><?= format_currency($totalAmt, $activeCurrency) ?></td>
                  </tr>
                  <?php else: ?>
                  <?php foreach ($items as $idx => $it): ?>
                  <tr>
                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                    <td>
                      <div class="fw-bold text-dark">
                        <?= htmlspecialchars((string)($it['item_description'] ?: ($it['description'] ?: 'Quoted Item'))) ?>
                      </div>
                      <?php if (!empty($it['product_name']) && $it['product_name'] !== $it['item_description']): ?>
                        <small class="badge bg-light text-muted border py-0 px-1 me-1">Product: <?= htmlspecialchars((string)$it['product_name']) ?></small>
                      <?php endif; ?>
                      <?php if (!empty($it['item_details'])): ?>
                        <div class="small text-muted mt-1" style="line-height: 1.35;"><?= nl2br(htmlspecialchars((string)$it['item_details'])) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="text-center"><?= number_format((float)($it['quantity'] ?? 1), 1) ?></td>
                    <td class="text-end"><?= format_currency((float)($it['unit_price'] ?? 0), $activeCurrency) ?></td>
                    <td class="text-center text-muted">
                      <?= ((float)($it['tax_rate'] ?? 0)) > 0 ? ((float)$it['tax_rate'] . '%') : '—' ?>
                    </td>
                    <td class="text-end fw-bold"><?= format_currency((float)($it['line_total'] ?? 0), $activeCurrency) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Totals & Notes Section -->
            <div class="row g-4 justify-content-between align-items-start">
              <!-- Left: Notes & Payment Terms -->
              <div class="col-md-6 col-lg-6">
                <?php if (!empty($quote['notes'])): ?>
                <div class="p-3 bg-light rounded border mb-3">
                  <div class="text-uppercase text-muted fw-bold small mb-1" style="font-size:10px;">Terms, Conditions &amp; Notes</div>
                  <div class="small text-dark" style="white-space: pre-line;"><?= htmlspecialchars((string)$quote['notes']) ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($quote['payment_instructions'])): ?>
                <div class="p-3 rounded border border-success bg-success bg-opacity-10">
                  <div class="text-uppercase text-success fw-bold small mb-1" style="font-size:10px;"><i class="ti ti-cash me-1"></i>Payment Instructions</div>
                  <div class="small text-dark" style="white-space: pre-line;"><?= htmlspecialchars((string)$quote['payment_instructions']) ?></div>
                </div>
                <?php endif; ?>
              </div>

              <!-- Right: Subtotal, Tax, Discount, Total Payable Card -->
              <div class="col-md-6 col-lg-6">
                <div class="p-3 border rounded bg-light">
                  <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Subtotal:</span>
                    <strong class="text-dark text-nowrap"><?= format_currency($subtotal, $activeCurrency) ?></strong>
                  </div>
                  <?php if ($taxAmt > 0): ?>
                  <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Tax / VAT:</span>
                    <strong class="text-dark text-nowrap"><?= format_currency($taxAmt, $activeCurrency) ?></strong>
                  </div>
                  <?php endif; ?>
                  <?php if ($discAmt > 0): ?>
                  <div class="d-flex justify-content-between mb-2 small text-danger">
                    <span>Discount:</span>
                    <strong class="text-nowrap">-<?= format_currency($discAmt, $activeCurrency) ?></strong>
                  </div>
                  <?php endif; ?>

                  <!-- Prominent Total Payable Display -->
                  <div class="total-payable-card">
                    <div class="total-label">Total Estimate Payable</div>
                    <div class="total-amount"><?= format_currency($totalAmt, $activeCurrency) ?></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Footer Note -->
            <div class="text-center text-muted small mt-5 pt-3 border-top">
              This quotation is valid until <?= $validUntilStr ?> &bull; Thank you for considering <?= htmlspecialchars((string)($quote['company_name'] ?: 'V-Commerce')) ?>
            </div>

          </div>
        </div>
      </div>

      <!-- TAB 2: EMBEDDED PDF ENGINE STREAM -->
      <div class="tab-pane fade" id="tabPdf" role="tabpanel">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="ti ti-file-certificate me-2 text-primary"></i>Live Dompdf Engine Stream</span>
            <a href="<?= $pdfDownloadUrl ?>" class="btn btn-sm btn-primary" target="_blank">
              <i class="ti ti-external-link me-1"></i> Open in New Tab
            </a>
          </div>
          <div class="card-body p-0" id="quotePdfIframeWrapper">
            <div class="text-center py-5 text-muted">
              <div class="spinner-border text-primary mb-2" role="status"></div>
              <div>Streaming official Quotation PDF engine...</div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ====================================================================== -->
<!-- ====================================================================== -->
<!-- EMAIL SHARE MODAL (PDF Attached Directly - No Links)                   -->
<!-- ====================================================================== -->
<div class="modal fade" id="emailQuoteShareModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title text-white fw-bold">
          <i class="ti ti-mail me-2"></i> Share Quotation via Email (PDF Attached)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label fw-bold">Recipient Email</label>
          <input type="email" id="emailQuoteRecipient" class="form-control" value="<?= htmlspecialchars((string)$quote['customer_email']) ?>" placeholder="client@example.com">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Subject</label>
          <input type="text" id="emailQuoteSubject" class="form-control" value="Official Quotation #<?= htmlspecialchars($quoteNo) ?> from <?= htmlspecialchars((string)($quote['company_name'] ?: 'V-Commerce')) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Message Preview</label>
          <textarea id="emailQuoteMessage" class="form-control" rows="5"><?= htmlspecialchars($shareText) ?></textarea>
        </div>
        <div class="p-2.5 rounded bg-light border d-flex align-items-center gap-2 mb-2">
          <i class="ti ti-file-text text-danger fs-3"></i>
          <div>
            <div class="fw-bold fs-13 text-dark">Quotation_<?= htmlspecialchars($quoteNo) ?>.pdf</div>
            <div class="small text-success fw-semibold"><i class="ti ti-paperclip me-1"></i>Official PDF document attached directly (No web links)</div>
          </div>
        </div>
        <div id="emailQuoteAlert" class="mt-2" style="display:none;"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary fw-bold" id="btnSendQuoteEmail" onclick="dispatchQuoteEmailWithPdf('<?= !empty($quote['uuid']) ? $quote['uuid'] : $quote['id'] ?>')">
          <i class="ti ti-send me-1"></i> Send Email with PDF
        </button>
      </div>
    </div>
  </div>
</div>

<script>
// Toggle Live PDF Iframe
let quotePdfLoaded = false;
function loadQuotePdfIframe() {
  if (quotePdfLoaded) return;
  const wrapper = document.getElementById('quotePdfIframeWrapper');
  wrapper.innerHTML = `<iframe src="<?= $pdfPreviewUrl ?>" style="width:100%; height:850px; border:none;" title="Quotation PDF Stream"></iframe>`;
  quotePdfLoaded = true;
}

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
function dispatchQuoteEmailWithPdf(docRef) {
  const btn = document.getElementById('btnSendQuoteEmail');
  const alertBox = document.getElementById('emailQuoteAlert');
  const recipient = document.getElementById('emailQuoteRecipient').value.trim();
  const subject = document.getElementById('emailQuoteSubject').value.trim();
  const message = document.getElementById('emailQuoteMessage').value.trim();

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
  formData.append('type', 'quote');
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
        const modal = bootstrap.Modal.getInstance(document.getElementById('emailQuoteShareModal'));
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

<?php include_once 'inc/footer.php'; ?>
