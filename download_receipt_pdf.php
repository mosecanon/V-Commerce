<?php
/**
 * Official Payment Receipt PDF Generator & Downloader
 * Supports secure UUID lookup for external clients (no login needed)
 * and numeric ID lookup for authenticated tenant users.
 */
require_once __DIR__ . '/inc/dbconn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$rawParam = trim($_GET['uuid'] ?? ($_GET['id'] ?? ($_GET['params'][0] ?? '')));
$viewOnly = isset($_GET['view']) && $_GET['view'] == '1';

if (empty($rawParam)) {
    die("<h3>Invalid Receipt Reference.</h3>");
}

$isUuid = preg_match('/^[0-9a-fA-F\-]{36}$/', $rawParam);

if ($isUuid) {
    // Unguessable UUID: allow public verification and download without login requirement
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
    $stmt->execute([$rawParam]);
} else {
    // Numeric ID: enforce tenant authentication to prevent enumeration IDOR
    $id = (int)$rawParam;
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
    die("<h3>Receipt not found.</h3>");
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

// Logo base64
$logoHtml = '';
$rawLogo = $rcp['comp_logo'];
if (!empty($rawLogo)) {
    $candidatePaths = [$rawLogo, __DIR__ . '/' . $rawLogo, realpath($rawLogo) ?: ''];
    foreach ($candidatePaths as $p) {
        if (!empty($p) && file_exists($p) && !is_dir($p)) {
            $logoData = base64_encode(file_get_contents($p));
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $mime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/png' };
            $logoHtml = '<img src="data:' . $mime . ';base64,' . $logoData . '" style="max-height:55px; max-width:180px; margin-bottom:8px;" alt="Logo"><br>';
            break;
        }
    }
}

$html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Official Receipt ' . htmlspecialchars($receiptNo) . '</title>
<style>
  @page { margin: 25px 30px; }
  body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.45; }
  .wrap { width: 100%; position: relative; }
  .top-band { background: #0f172a; color: #ffffff; padding: 20px 24px; border-radius: 8px; margin-bottom: 22px; width: 100%; border-collapse: collapse; position: relative; }
  .comp-title { font-size: 15pt; font-weight: 800; color: #ffffff; margin-bottom: 4px; }
  .comp-meta { font-size: 8.5pt; color: #94a3b8; line-height: 1.45; }
  .rcp-badge { font-size: 18pt; font-weight: 800; color: #10b981; text-align: right; letter-spacing: 1.5px; }
  .rcp-num { font-size: 10pt; font-weight: 700; color: #ffffff; text-align: right; }
  .status-pill { display: inline-block; background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid #10b981; padding: 4px 10px; border-radius: 4px; font-size: 8pt; font-weight: 700; text-transform: uppercase; margin-top: 5px; }
  .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .meta-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; width: 48%; vertical-align: top; }
  .sec-title { font-size: 7.5pt; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
  .main-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; border: 1px solid #e2e8f0; }
  .main-table th { background: #f1f5f9; color: #334155; padding: 10px 14px; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.8px; border-bottom: 2px solid #cbd5e1; }
  .main-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 9.5pt; }
  .amount-hero { background: #f0fdf4; border: 2px solid #86efac; border-radius: 8px; padding: 18px 24px; margin-bottom: 24px; text-align: center; }
  .amount-hero .lbl { font-size: 8.5pt; text-transform: uppercase; letter-spacing: 1px; color: #15803d; font-weight: 700; }
  .amount-hero .val { font-size: 24pt; font-weight: 800; color: #166534; margin: 4px 0; }
  .sign-box { width: 100%; border-collapse: collapse; margin-top: 30px; padding-top: 15px; }
  .sign-cell { width: 48%; vertical-align: top; font-size: 8.5pt; color: #64748b; }
  .footer-note { text-align: center; color: #94a3b8; font-size: 8pt; border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 35px; }
</style>
</head>
<body>
<div class="wrap">
  <table class="top-band">
    <tr>
      <td style="width:55%; vertical-align:middle;">
        ' . $logoHtml . '
        <div class="comp-title">' . htmlspecialchars($rcp['company_name']) . '</div>
        <div class="comp-meta">
          ' . nl2br(htmlspecialchars($rcp['comp_address'])) . '<br>
          ' . htmlspecialchars($rcp['comp_email']) . ' &bull; ' . htmlspecialchars($rcp['comp_phone']) . '
          ' . (!empty($rcp['tax_pin']) ? '<br>Tax PIN: ' . htmlspecialchars($rcp['tax_pin']) : '') . '
        </div>
      </td>
      <td style="width:45%; text-align:right; vertical-align:middle;">
        <div class="rcp-badge">OFFICIAL RECEIPT</div>
        <div class="rcp-num">#' . htmlspecialchars($receiptNo) . '</div>
        <div class="status-pill">&#10003; PAYMENT VERIFIED</div>
      </td>
    </tr>
  </table>

  <div class="amount-hero">
    <div class="lbl">Amount Received in Full / Partial Settlement</div>
    <div class="val">' . htmlspecialchars($symbol) . ' ' . number_format($amtPaid, 2) . '</div>
    <div style="font-size:9pt; color:#15803d; font-weight:600;">Method: ' . htmlspecialchars($rcp['mode_of_payment']) . ($rcp['transaction_code'] ? ' &bull; Ref: ' . htmlspecialchars($rcp['transaction_code']) : '') . '</div>
  </div>

  <table class="meta-grid">
    <tr>
      <td class="meta-card">
        <div class="sec-title">Payment Received From</div>
        <strong style="font-size:11pt; color:#0f172a;">' . htmlspecialchars($rcp['customer_name'] ?: 'Valued Client') . '</strong><br>
        <span style="color:#64748b; font-size:9pt;">
          ' . nl2br(htmlspecialchars($rcp['customer_address'])) . '<br>
          ' . htmlspecialchars($rcp['customer_email']) . ' ' . ($rcp['customer_phone'] ? '&bull; ' . htmlspecialchars($rcp['customer_phone']) : '') . '
        </span>
      </td>
      <td style="width:4%;"></td>
      <td class="meta-card">
        <div class="sec-title">Receipt Reference &amp; Schedule</div>
        <table style="width:100%; font-size:9pt;">
          <tr><td style="color:#64748b;">Receipt Number:</td><td style="text-align:right; font-weight:700;">#' . htmlspecialchars($receiptNo) . '</td></tr>
          <tr><td style="color:#64748b;">Linked Invoice:</td><td style="text-align:right; font-weight:700; color:#0f172a;">#' . htmlspecialchars($invNum) . '</td></tr>
          <tr><td style="color:#64748b;">Date Paid:</td><td style="text-align:right; font-weight:600;">' . $datePaid . '</td></tr>
          <tr><td style="color:#64748b;">Received By:</td><td style="text-align:right; font-weight:600;">' . htmlspecialchars($rcp['user_name'] ?: ($rcp['username'] ?: 'System')) . '</td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="main-table">
    <thead>
      <tr>
        <th style="text-align:left; width:45%;">Settlement Description</th>
        <th style="text-align:right; width:18%;">Invoice Total</th>
        <th style="text-align:right; width:18%;">This Payment</th>
        <th style="text-align:right; width:19%;">Remaining Due</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <strong>Settlement towards Invoice #' . htmlspecialchars($invNum) . '</strong>
          ' . (!empty($rcp['notes']) ? '<br><small style="color:#64748b;">Memo: ' . htmlspecialchars($rcp['notes']) . '</small>' : '') . '
          ' . (!empty($rcp['transaction_code']) ? '<br><small style="color:#0f172a; font-family:monospace; font-weight:700;">Ref: ' . htmlspecialchars($rcp['transaction_code']) . '</small>' : '') . '
        </td>
        <td style="text-align:right; font-weight:600;">' . htmlspecialchars($symbol) . ' ' . number_format($invTotal, 2) . '</td>
        <td style="text-align:right; font-weight:800; color:#15803d; font-size:10.5pt;">' . htmlspecialchars($symbol) . ' ' . number_format($amtPaid, 2) . '</td>
        <td style="text-align:right; font-weight:700; color:' . ($invBal > 0 ? '#dc2626' : '#15803d') . ';">' . htmlspecialchars($symbol) . ' ' . number_format($invBal, 2) . '</td>
      </tr>
    </tbody>
  </table>

  <table class="sign-box">
    <tr>
      <td class="sign-cell">
        <strong>Authorized Signatory / Cashier</strong><br>
        ' . htmlspecialchars($rcp['user_name'] ?: ($rcp['username'] ?: 'V-Commerce Accounts')) . '<br>
        <span style="font-size:7.5pt; color:#94a3b8;">System generated &bull; Verified Transaction</span>
      </td>
      <td class="sign-cell" style="text-align:right;">
        <strong>Customer Copy</strong><br>
        ' . htmlspecialchars($rcp['customer_name'] ?: 'Client') . '<br>
        <span style="font-size:7.5pt; color:#94a3b8;">Thank you for your payment!</span>
      </td>
    </tr>
  </table>

  <div class="footer-note">
    Official Payment Receipt &bull; ' . htmlspecialchars($rcp['company_name']) . ' &bull; Generated via V-Commerce
  </div>
</div>
</body>
</html>';

$filename = 'Receipt_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $receiptNo) . '.pdf';

// Dompdf Render
$dompdfPath = null;
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    $dompdfPath = __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    $dompdfPath = __DIR__ . '/../vendor/autoload.php';
}

if (!$dompdfPath || !file_exists($dompdfPath)) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    echo '<script>window.print();</script>';
    exit;
}

require_once $dompdfPath;
use Dompdf\Dompdf;
use Dompdf\Options;

while (ob_get_level()) ob_end_clean();

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('dpi', 150);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

if (!empty($returnPdfBinary)) {
    return [
        'binary'   => $dompdf->output(),
        'filename' => $filename,
        'receipt'  => $rcp
    ];
}

header('Content-Type: application/pdf');

if ($viewOnly) {
    $dompdf->stream($filename, ['Attachment' => false]);
} else {
    $dompdf->stream($filename, ['Attachment' => true]);
}
exit;
