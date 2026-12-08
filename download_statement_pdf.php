<?php
/**
 * Official Customer Statement of Account PDF Generator
 */
require_once __DIR__ . '/inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$customer_id = (int)($_GET['customer_id'] ?? ($_GET['id'] ?? 0));
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$viewOnly = isset($_GET['view']) && $_GET['view'] == '1';

if (!$customer_id || !$tenant_id) {
    die("<h3>Invalid Customer ID or Session.</h3>");
}

// 1. Fetch Customer
$cStmt = $pdo->prepare("SELECT * FROM customers WHERE id = ? AND tenant_id = ? LIMIT 1");
$cStmt->execute([$customer_id, $tenant_id]);
$customer = $cStmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("<h3>Customer not found.</h3>");
}

$customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
if (empty($customerName)) {
    $customerName = $customer['name'] ?: 'Valued Client';
}

// 2. Fetch Company Info
$cpStmt = $pdo->prepare("
    SELECT cp.*, t.name as tenant_name, t.email as tenant_email, t.phone as tenant_phone, t.address as tenant_address 
    FROM tenants t 
    LEFT JOIN company_profile cp ON cp.tenant_id = t.id 
    WHERE t.id = ? 
    ORDER BY cp.id DESC LIMIT 1
");
$cpStmt->execute([$tenant_id]);
$comp = $cpStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$companyName = $comp['company_name'] ?: ($comp['tenant_name'] ?: 'V-Commerce Enterprise');
$companyEmail = $comp['email'] ?: ($comp['tenant_email'] ?: '');
$companyPhone = $comp['phone'] ?: ($comp['tenant_phone'] ?: '');
$companyAddress = $comp['address'] ?: ($comp['tenant_address'] ?: '');

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($tenant_id) : ['code'=>'KES','symbol'=>'KSh'];
$symbol = $currInfo['symbol'];

// 3. Fetch Invoices
$invSql = "SELECT id, invoice_number, COALESCE(issue_date, invoice_date, created_at) as doc_date, due_date, total_amount, paid_amount, status
           FROM invoices 
           WHERE customer_id = ? AND tenant_id = ? AND is_deleted = 0 AND status != 'cancelled'";
$invParams = [$customer_id, $tenant_id];

if (!empty($start_date)) {
    $invSql .= " AND COALESCE(issue_date, invoice_date, created_at) >= ?";
    $invParams[] = $start_date . ' 00:00:00';
}
if (!empty($end_date)) {
    $invSql .= " AND COALESCE(issue_date, invoice_date, created_at) <= ?";
    $invParams[] = $end_date . ' 23:59:59';
}
$invSql .= " ORDER BY doc_date ASC";

$iStmt = $pdo->prepare($invSql);
$iStmt->execute($invParams);
$invoices = $iStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Payments
$paySql = "SELECT ip.id, ip.receipt_no, ip.amount_paid, ip.mode_of_payment, ip.transaction_code, ip.paid_at as doc_date,
                  i.invoice_number
           FROM invoice_payments ip
           INNER JOIN invoices i ON ip.invoice_id = i.id
           WHERE i.customer_id = ? AND ip.tenant_id = ?";
$payParams = [$customer_id, $tenant_id];

if (!empty($start_date)) {
    $paySql .= " AND ip.paid_at >= ?";
    $payParams[] = $start_date . ' 00:00:00';
}
if (!empty($end_date)) {
    $paySql .= " AND ip.paid_at <= ?";
    $payParams[] = $end_date . ' 23:59:59';
}
$paySql .= " ORDER BY ip.paid_at ASC";

$pStmt = $pdo->prepare($paySql);
$pStmt->execute($payParams);
$payments = $pStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Merge Ledger
$ledger = [];
foreach ($invoices as $inv) {
    $ledger[] = [
        'date' => $inv['doc_date'],
        'type' => 'Invoice',
        'ref'  => $inv['invoice_number'] ?: ('INV-' . $inv['id']),
        'desc' => 'Invoice #' . ($inv['invoice_number'] ?: $inv['id']),
        'debit' => (float)$inv['total_amount'],
        'credit' => 0.00
    ];
}
foreach ($payments as $pay) {
    $ledger[] = [
        'date' => $pay['doc_date'],
        'type' => 'Payment',
        'ref'  => $pay['receipt_no'] ?: ('RCP-' . $pay['id']),
        'desc' => 'Payment (' . $pay['mode_of_payment'] . ($pay['transaction_code'] ? ' Ref: ' . $pay['transaction_code'] : '') . ') - Inv #' . $pay['invoice_number'],
        'debit' => 0.00,
        'credit' => (float)$pay['amount_paid']
    ];
}

usort($ledger, function($a, $b) {
    return strcmp($a['date'], $b['date']);
});

$totDebits = 0;
$totCredits = 0;
$running = 0;
$rowsHtml = '';

foreach ($ledger as $idx => $entry) {
    $totDebits += $entry['debit'];
    $totCredits += $entry['credit'];
    $running += ($entry['debit'] - $entry['credit']);

    $bg = ($idx % 2 === 0) ? '#ffffff' : '#f8fafc';
    $rowsHtml .= '
    <tr style="background:' . $bg . ';">
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt;">' . date('d M Y', strtotime($entry['date'])) . '</td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt;"><strong>' . htmlspecialchars($entry['type']) . '</strong></td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt; font-family:monospace;">' . htmlspecialchars($entry['ref']) . '</td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt;">' . htmlspecialchars($entry['desc']) . '</td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt; text-align:right;">' . ($entry['debit'] > 0 ? number_format($entry['debit'], 2) : '—') . '</td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt; text-align:right; color:#166534;">' . ($entry['credit'] > 0 ? number_format($entry['credit'], 2) : '—') . '</td>
        <td style="padding:8px 10px; border-bottom:1px solid #e2e8f0; font-size:8.5pt; text-align:right; font-weight:700;' . ($running > 0 ? 'color:#b91c1c;' : 'color:#15803d;') . '">' . number_format($running, 2) . '</td>
    </tr>';
}

if (empty($rowsHtml)) {
    $rowsHtml = '<tr><td colspan="7" style="padding:20px; text-align:center; color:#64748b;">No transactions recorded in this statement period.</td></tr>';
}

// Logo base64
$logoHtml = '';
$rawLogo = $comp['logo'] ?? '';
if (!empty($rawLogo)) {
    $candidatePaths = [$rawLogo, __DIR__ . '/' . $rawLogo, realpath($rawLogo) ?: ''];
    foreach ($candidatePaths as $p) {
        if (!empty($p) && file_exists($p) && !is_dir($p)) {
            $logoData = base64_encode(file_get_contents($p));
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $mime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };
            $logoHtml = '<img src="data:'.$mime.';base64,'.$logoData.'" style="max-height:50px; max-width:160px; margin-bottom:6px;" alt="Logo"><br>';
            break;
        }
    }
}

$netDue = max(0, $totDebits - $totCredits);

$html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Statement of Account - ' . htmlspecialchars($customerName) . '</title>
<style>
  @page { margin: 25px 30px; size: A4 portrait; }
  body { font-family: "DejaVu Sans", sans-serif; color: #1e293b; background: #fff; margin: 0; padding: 0; font-size: 9.5pt; line-height: 1.45; }
  .wrap { width: 100%; }
  .top-band { background: #0f172a; color: #ffffff; padding: 18px 24px; border-radius: 6px; margin-bottom: 20px; }
  .comp-title { font-size: 15pt; font-weight: 800; color: #ffffff; margin-bottom: 3px; }
  .comp-meta { font-size: 8pt; color: #94a3b8; line-height: 1.4; }
  .stm-badge { font-size: 16pt; font-weight: 800; color: #38bdf8; text-align: right; letter-spacing: 1px; }
  .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .meta-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px; width: 48%; vertical-align: top; }
  .sec-title { font-size: 7.5pt; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 6px; }
  .summary-band { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .sum-card { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; text-align: center; }
  .sum-card-due { background: #fef2f2; border: 1.5px solid #f87171; border-radius: 6px; padding: 12px; text-align: center; }
  .sum-lbl { font-size: 7.5pt; text-transform: uppercase; font-weight: 700; color: #64748b; letter-spacing: 0.5px; }
  .sum-val { font-size: 14pt; font-weight: 800; color: #0f172a; margin-top: 2px; }
  .sum-val-due { font-size: 14pt; font-weight: 800; color: #dc2626; margin-top: 2px; }
  .tbl { width: 100%; border-collapse: collapse; margin-bottom: 25px; border: 1px solid #e2e8f0; }
  .tbl th { background: #0f172a; color: #ffffff; padding: 8px 10px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.6px; }
  .footer-note { text-align: center; color: #94a3b8; font-size: 7.5pt; border-top: 1px solid #e2e8f0; padding-top: 12px; margin-top: 30px; }
</style>
</head>
<body>
<div class="wrap">
  <table class="top-band" style="width:100%;">
    <tr>
      <td style="width:55%;">
        ' . $logoHtml . '
        <div class="comp-title">' . htmlspecialchars($companyName) . '</div>
        <div class="comp-meta">
          ' . nl2br(htmlspecialchars($companyAddress)) . '<br>
          ' . htmlspecialchars($companyEmail) . ' &bull; ' . htmlspecialchars($companyPhone) . '
          ' . (!empty($comp['tax_pin']) ? '<br>Tax PIN: ' . htmlspecialchars($comp['tax_pin']) : '') . '
        </div>
      </td>
      <td style="width:45%; text-align:right;">
        <div class="stm-badge">STATEMENT OF ACCOUNT</div>
        <div style="font-size:8.5pt; color:#cbd5e1; margin-top:4px;">As of: <strong>' . date('d M Y') . '</strong></div>
        <div style="font-size:8pt; color:#94a3b8; margin-top:2px;">Currency: <strong>' . htmlspecialchars($symbol) . '</strong></div>
      </td>
    </tr>
  </table>

  <table class="meta-grid">
    <tr>
      <td class="meta-card">
        <div class="sec-title">Statement Issued To:</div>
        <strong style="font-size:10.5pt; color:#0f172a;">' . htmlspecialchars($customerName) . '</strong><br>
        <span style="color:#64748b; font-size:8.5pt;">
          ' . (!empty($customer['customer_code']) ? 'Code: ' . htmlspecialchars($customer['customer_code']) . '<br>' : '') . '
          ' . nl2br(htmlspecialchars($customer['address_line1'] ?: ($customer['address'] ?? ''))) . '<br>
          ' . htmlspecialchars($customer['email'] ?? '') . ' &bull; ' . htmlspecialchars($customer['phone'] ?? '') . '
        </span>
      </td>
      <td style="width:4%;"></td>
      <td class="meta-card">
        <div class="sec-title">Account Summary &amp; Terms:</div>
        <table style="width:100%; font-size:8.5pt;">
          <tr><td style="color:#64748b;">Statement Date:</td><td style="text-align:right; font-weight:600;">' . date('d M Y') . '</td></tr>
          <tr><td style="color:#64748b;">Period Filter:</td><td style="text-align:right; font-weight:600;">' . ($start_date ? date('d M Y', strtotime($start_date)) : 'Beginning') . ' to ' . ($end_date ? date('d M Y', strtotime($end_date)) : 'Present') . '</td></tr>
          <tr><td style="color:#64748b;">Total Invoices:</td><td style="text-align:right; font-weight:600;">' . count($invoices) . '</td></tr>
          <tr><td style="color:#64748b;">Total Settlements:</td><td style="text-align:right; font-weight:600;">' . count($payments) . '</td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="summary-band">
    <tr>
      <td style="width:31%;">
        <div class="sum-card">
          <div class="sum-lbl">Total Invoiced (Debits)</div>
          <div class="sum-val">' . htmlspecialchars($symbol) . ' ' . number_format($totDebits, 2) . '</div>
        </div>
      </td>
      <td style="width:3.5%;"></td>
      <td style="width:31%;">
        <div class="sum-card" style="background:#f0fdf4; border-color:#86efac;">
          <div class="sum-lbl" style="color:#166534;">Total Paid (Credits)</div>
          <div class="sum-val" style="color:#166534;">' . htmlspecialchars($symbol) . ' ' . number_format($totCredits, 2) . '</div>
        </div>
      </td>
      <td style="width:3.5%;"></td>
      <td style="width:31%;">
        <div class="sum-card-due">
          <div class="sum-lbl" style="color:#dc2626;">Net Balance Owed</div>
          <div class="sum-val-due">' . htmlspecialchars($symbol) . ' ' . number_format($netDue, 2) . '</div>
        </div>
      </td>
    </tr>
  </table>

  <div class="sec-title" style="margin-bottom:6px;">Detailed Transaction Ledger</div>
  <table class="tbl">
    <thead>
      <tr>
        <th style="width:12%;">Date</th>
        <th style="width:11%;">Type</th>
        <th style="width:17%;">Doc Ref</th>
        <th style="width:26%;">Description</th>
        <th style="width:11%; text-align:right;">Debit</th>
        <th style="width:11%; text-align:right;">Credit</th>
        <th style="width:12%; text-align:right;">Balance</th>
      </tr>
    </thead>
    <tbody>
      ' . $rowsHtml . '
    </tbody>
  </table>

  <div class="footer-note">
    Official Account Statement &bull; ' . htmlspecialchars($companyName) . ' &bull; Thank you for your continued partnership.
  </div>
</div>
</body>
</html>';

$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

if (class_exists('Dompdf\Dompdf')) {
    while (ob_get_level()) ob_end_clean();
    $options = new Dompdf\Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('dpi', 150);

    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $filename = 'Statement_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $customerName) . '_' . date('Ymd') . '.pdf';
    header('Content-Type: application/pdf');
    if ($viewOnly) {
        $dompdf->stream($filename, ['Attachment' => false]);
    } else {
        $dompdf->stream($filename, ['Attachment' => true]);
    }
    exit;
} else {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    echo '<script>window.print();</script>';
    exit;
}
