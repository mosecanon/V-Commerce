<?php
// templates/invoice_pdf.php
if (file_exists(__DIR__ . '/../inc/dbconn.php')) {
    require_once __DIR__ . '/../inc/dbconn.php';
} elseif (file_exists(__DIR__ . '/inc/dbconn.php')) {
    require_once __DIR__ . '/inc/dbconn.php';
} else {
    require_once 'inc/dbconn.php';
}

$rawParam = trim($_GET['uuid'] ?? ($_GET['id'] ?? ($_GET['params'][0] ?? '')));
if (empty($rawParam)) { die('<h2>Invoice Reference Required</h2>'); }

$isUuid = preg_match('/^[0-9a-fA-F\-]{36}$/', $rawParam);

if ($isUuid) {
    $stmt = $pdo->prepare("
        SELECT i.*, 
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), i.client_name, i.customer_name) AS customer_name, 
               COALESCE(c.email, i.client_email) AS customer_email, 
               COALESCE(c.phone, i.client_phone) AS customer_phone, 
               COALESCE(c.address, c.address_line1, i.client_address) AS customer_address,
               COALESCE(cp.company_name, t.name, i.company_name, 'V-Commerce Enterprise') AS company_name, 
               COALESCE(cp.email, t.email, i.company_email) AS comp_email, 
               COALESCE(cp.phone, t.phone, i.company_phone) AS comp_phone, 
               COALESCE(cp.address, t.address, i.company_address) AS comp_address, 
               COALESCE(cp.tax_pin, '') AS tax_pin,
               COALESCE(cp.logo, t.logo, i.company_logo) AS comp_logo
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = i.tenant_id
        LEFT JOIN tenants t ON t.id = i.tenant_id
        WHERE i.uuid = ?
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute([$rawParam]);
} else {
    $invoiceId = (int)$rawParam;
    $stmt = $pdo->prepare("
        SELECT i.*, 
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), i.client_name, i.customer_name) AS customer_name, 
               COALESCE(c.email, i.client_email) AS customer_email, 
               COALESCE(c.phone, i.client_phone) AS customer_phone, 
               COALESCE(c.address, c.address_line1, i.client_address) AS customer_address,
               COALESCE(cp.company_name, t.name, i.company_name, 'V-Commerce Enterprise') AS company_name, 
               COALESCE(cp.email, t.email, i.company_email) AS comp_email, 
               COALESCE(cp.phone, t.phone, i.company_phone) AS comp_phone, 
               COALESCE(cp.address, t.address, i.company_address) AS comp_address, 
               COALESCE(cp.tax_pin, '') AS tax_pin,
               COALESCE(cp.logo, t.logo, i.company_logo) AS comp_logo
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = i.tenant_id
        LEFT JOIN tenants t ON t.id = i.tenant_id
        WHERE i.id = ?
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute([$invoiceId]);
}
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$invoice) { die('<h2>Invoice Not Found</h2>'); }
$invoiceId = (int)$invoice['id'];

$itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC");
$itemStmt->execute([$invoiceId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($invoice['tenant_id']) : ['code'=>'KES','symbol'=>'KSh'];
$symbol = $currInfo['symbol'] ?: 'KSh';
$rawTemplate = strtolower(trim($_GET['template'] ?? ($invoice['template'] ?? 'modern')));

// Map aliases to ensure 100% backward compatibility
$templateAliases = [
    'classic' => 'corporate',
    'bold'    => 'premium'
];
$template = $templateAliases[$rawTemplate] ?? $rawTemplate;
if (!in_array($template, ['modern', 'premium', 'minimal', 'corporate', 'creative', 'african'])) {
    $template = 'modern';
}

$calculatedBalance = max(0, (float)$invoice['total_amount'] - (float)$invoice['amount_paid']);

// ─── LOGO RESOLUTION (Base64 for rock-solid Dompdf compatibility) ───
$logoHtml = '';
$rawLogo = !empty($invoice['comp_logo']) ? $invoice['comp_logo'] : (!empty($invoice['company_logo']) ? $invoice['company_logo'] : '');
if (!empty($rawLogo)) {
    if (str_starts_with($rawLogo, 'data:image')) {
        $logoHtml = '<img src="' . $rawLogo . '" style="max-width:120px;max-height:65px;object-fit:contain;">';
    } else {
        $candidatePaths = [
            $rawLogo,
            __DIR__ . '/' . $rawLogo,
            __DIR__ . '/../' . $rawLogo,
            realpath($rawLogo) ?: ''
        ];
        foreach ($candidatePaths as $p) {
            if (!empty($p) && file_exists($p) && !is_dir($p)) {
                $logoData = base64_encode(file_get_contents($p));
                $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
                $mime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/png' };
                $logoHtml = '<img src="data:'.$mime.';base64,'.$logoData.'" style="max-width:120px;max-height:65px;object-fit:contain;">';
                break;
            }
        }
    }
}

// ─── DATA FORMATTING ───
$companyName    = htmlspecialchars($invoice['company_name'] ?: 'V-Commerce Enterprise');
$companyAddress = nl2br(htmlspecialchars($invoice['comp_address'] ?: ($invoice['company_address'] ?? '')));
$companyEmail   = htmlspecialchars($invoice['comp_email'] ?: ($invoice['company_email'] ?? ''));
$companyPhone   = htmlspecialchars($invoice['comp_phone'] ?: ($invoice['company_phone'] ?? ''));
$taxPin         = htmlspecialchars($invoice['tax_pin'] ?? '');

$clientName    = htmlspecialchars($invoice['customer_name'] ?: ($invoice['client_name'] ?? 'Valued Client'));
$clientAddress = nl2br(htmlspecialchars($invoice['customer_address'] ?: ($invoice['client_address'] ?? '')));
$clientEmail   = htmlspecialchars($invoice['customer_email'] ?: ($invoice['client_email'] ?? ''));
$clientPhone   = htmlspecialchars($invoice['customer_phone'] ?: ($invoice['client_phone'] ?? ''));

$invoiceNum = htmlspecialchars($invoice['invoice_number'] ?: ('INV-' . str_pad($invoice['id'], 5, '0', STR_PAD_LEFT)));
$invDate    = !empty($invoice['invoice_date']) ? date('d M Y', strtotime($invoice['invoice_date'])) : date('d M Y');
$dueDate    = !empty($invoice['due_date']) ? date('d M Y', strtotime($invoice['due_date'])) : date('d M Y', strtotime('+30 days'));
$terms      = htmlspecialchars($invoice['payment_terms'] ?? 'Net 30');
$currency   = htmlspecialchars($invoice['currency'] ?? 'USD');
$status     = strtoupper($invoice['status'] ?? 'DRAFT');
$isPaid     = (strtolower($invoice['status'] ?? '') === 'paid');

$subtotalVal = (float)($invoice['subtotal'] ?: ($invoice['sub_total'] ?: $invoice['total_amount']));
$taxVal      = (float)($invoice['tax_amount'] ?: ($invoice['tax'] ?: 0));
$discVal     = (float)($invoice['discount_amount'] ?: ($invoice['discount'] ?: 0));
$totalVal    = (float)$invoice['total_amount'];
$paidVal     = (float)($invoice['amount_paid'] ?: ($invoice['paid_amount'] ?: 0));

// ─── TEMPLATE RENDERERS ───
switch ($template) {

// ═══════════════════════════════════════════════════════
// TEMPLATE: MODERN (Cyan Blue #176FB8)
// ═══════════════════════════════════════════════════════
case 'modern':
$theme = '#176FB8';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#64748B;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $bg = ($i % 2 === 0) ? '#ffffff' : '#f8fafc';
    $itemsHtml .= "<tr style=\"background:{$bg};\">
        <td style=\"padding:10px 12px;vertical-align:top;border-bottom:1px solid #e2e8f0;font-size:9pt;color:#0F172A;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #e2e8f0;font-size:9pt;color:#334155;\">".number_format($qty, 1)."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-size:9pt;color:#334155;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #e2e8f0;font-size:8.5pt;color:#64748B;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #e2e8f0;font-size:9pt;font-weight:700;color:#0F172A;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 25px 30px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.top-bar { height: 4px; background: '.$theme.'; width: 100%; margin-bottom: 18px; }
.header-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.comp-name { font-size: 15pt; font-weight: 800; color: #0F172A; margin-bottom: 4px; }
.comp-meta { font-size: 8.5pt; color: #64748B; line-height: 1.5; }
.inv-title { font-size: 24pt; font-weight: 800; color: '.$theme.'; letter-spacing: 1px; text-align: right; }
.inv-num { font-size: 10pt; font-weight: 700; color: #64748B; text-align: right; margin-top: 2px; }
.status-badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: #EBF4FA; color: '.$theme.'; border: 1px solid #BAE6FD; margin-top: 5px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.meta-box { width: 48%; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px 14px; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; }
.itbl thead th { background: '.$theme.'; color: #ffffff; padding: 10px 12px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
.tot-table td { padding: 5px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid '.$theme.'; border-bottom: 2px solid '.$theme.'; font-weight: 800; font-size: 11.5pt; color: '.$theme.'; padding: 8px 0 !important; }
.card-note { background: #F8FAFC; border-left: 4px solid '.$theme.'; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { background: #F0FDF4; border-left: 4px solid #15803D; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #E2E8F0; text-align: center; font-size: 8pt; color: #94A3B8; }
</style></head>
<body>
<div class="top-bar"></div>
<table class="header-table">
    <tr>
        <td style="width:55%;vertical-align:top;">
            '.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="comp-name">'.$companyName.'</div>
            <div class="comp-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:45%;vertical-align:top;text-align:right;">
            <div class="inv-title">INVOICE</div>
            <div class="inv-num">#'.$invoiceNum.'</div>
            <div class="status-badge">'.$status.'</div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-box">
            <div class="sec-title">Billed To</div>
            <strong style="font-size:10.5pt;color:#0F172A;">'.$clientName.'</strong><br>
            <span style="font-size:8.5pt;color:#64748B;">'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').($clientPhone ? ' &bull; '.$clientPhone : '').'</span>
        </td>
        <td style="width:4%;"></td>
        <td class="meta-box">
            <div class="sec-title">Invoice Schedule &amp; Terms</div>
            <table style="width:100%;font-size:8.5pt;border-collapse:collapse;">
                <tr><td style="color:#64748B;padding:2px 0;">Date Issued:</td><td style="text-align:right;font-weight:700;color:#0F172A;">'.$invDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Due Date:</td><td style="text-align:right;font-weight:700;color:'.($calculatedBalance > 0 ? '#DC2626' : '#15803D').';">'.$dueDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Terms:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$terms.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Currency:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$currency.'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Item / Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Unit Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#64748B;">Subtotal:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#64748B;">Tax / VAT:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount:</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total Amount:</td><td style="text-align:right;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#15803D;">Amount Paid:</td><td style="text-align:right;font-weight:600;color:#15803D;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due:</td><td style="text-align:right;font-weight:800;color:#DC2626;font-size:10pt;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;">Notes</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;">Payment Instructions</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;


// ═══════════════════════════════════════════════════════
// TEMPLATE: PREMIUM (Executive Gold & Slate #B45309)
// ═══════════════════════════════════════════════════════
case 'premium':
$theme = '#B45309';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#64748B;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $bg = ($i % 2 === 0) ? '#ffffff' : '#fdfbf7';
    $itemsHtml .= "<tr style=\"background:{$bg};\">
        <td style=\"padding:10px 12px;vertical-align:top;border-bottom:1px solid #f1f5f9;font-size:9pt;color:#0F172A;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #f1f5f9;font-size:9pt;color:#334155;\">".number_format($qty, 1)."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #f1f5f9;font-size:9pt;color:#334155;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #f1f5f9;font-size:8.5pt;color:#64748B;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #f1f5f9;font-size:9pt;font-weight:700;color:#0F172A;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 25px 30px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.exec-header { background: #0F172A; color: #FFFFFF; padding: 18px 22px; border-radius: 8px; margin-bottom: 22px; width: 100%; border-collapse: collapse; }
.exec-header td { vertical-align: middle; }
.exec-comp { font-size: 16pt; font-weight: 800; color: #F59E0B; margin-bottom: 4px; }
.exec-meta { font-size: 8.5pt; color: #CBD5E1; line-height: 1.5; }
.exec-title { font-size: 22pt; font-weight: 800; color: #FFFFFF; letter-spacing: 2px; text-align: right; }
.exec-num { font-size: 10pt; font-weight: 700; color: #F59E0B; text-align: right; margin-top: 2px; }
.exec-badge { display: inline-block; padding: 3px 12px; border-radius: 4px; font-size: 7.5pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; background: '.$theme.'; color: #FFFFFF; margin-top: 5px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.meta-box { width: 48%; background: #FFFDF7; border: 1px solid #FDE68A; border-radius: 6px; padding: 12px 14px; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 800; color: #92400E; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #E2E8F0; border-radius: 6px; overflow: hidden; }
.itbl thead th { background: #0F172A; color: #F59E0B; padding: 10px 12px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; border-bottom: 2px solid '.$theme.'; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
.tot-table td { padding: 5px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid '.$theme.'; border-bottom: 2px solid '.$theme.'; font-weight: 800; font-size: 11.5pt; color: '.$theme.'; padding: 8px 0 !important; }
.card-note { background: #FFFDF7; border-left: 4px solid '.$theme.'; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { background: #F0FDF4; border-left: 4px solid #15803D; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #E2E8F0; text-align: center; font-size: 8pt; color: #94A3B8; }
</style></head>
<body>
<table class="exec-header">
    <tr>
        <td style="width:55%;">
            '.($logoHtml ? '<div style="margin-bottom:8px;filter:brightness(0) invert(1);">'.$logoHtml.'</div>' : '').'
            <div class="exec-comp">'.$companyName.'</div>
            <div class="exec-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:45%;text-align:right;">
            <div class="exec-title">INVOICE</div>
            <div class="exec-num">#'.$invoiceNum.'</div>
            <div class="exec-badge">'.$status.'</div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-box">
            <div class="sec-title">Executive Client</div>
            <strong style="font-size:10.5pt;color:#0F172A;">'.$clientName.'</strong><br>
            <span style="font-size:8.5pt;color:#64748B;">'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').($clientPhone ? ' &bull; '.$clientPhone : '').'</span>
        </td>
        <td style="width:4%;"></td>
        <td class="meta-box">
            <div class="sec-title">Billing Details &amp; Terms</div>
            <table style="width:100%;font-size:8.5pt;border-collapse:collapse;">
                <tr><td style="color:#64748B;padding:2px 0;">Date Issued:</td><td style="text-align:right;font-weight:700;color:#0F172A;">'.$invDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Due Date:</td><td style="text-align:right;font-weight:700;color:'.($calculatedBalance > 0 ? '#DC2626' : '#15803D').';">'.$dueDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Terms:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$terms.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Currency:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$currency.'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Item / Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Unit Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#64748B;">Subtotal:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#64748B;">Tax / VAT:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount:</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total Amount:</td><td style="text-align:right;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#15803D;">Amount Paid:</td><td style="text-align:right;font-weight:600;color:#15803D;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due:</td><td style="text-align:right;font-weight:800;color:#DC2626;font-size:10pt;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;">Notes</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;">Payment Instructions</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;


// ═══════════════════════════════════════════════════════
// TEMPLATE: MINIMAL (Clean Monochrome & Slate #334155)
// ═══════════════════════════════════════════════════════
case 'minimal':
$theme = '#334155';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#94A3B8;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $itemsHtml .= "<tr>
        <td style=\"padding:12px 6px;vertical-align:top;border-bottom:1px solid #E4E4E7;font-size:9pt;color:#18181B;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:12px 6px;text-align:center;border-bottom:1px solid #E4E4E7;font-size:9pt;color:#52525B;\">".number_format($qty, 1)."</td>
        <td style=\"padding:12px 6px;text-align:right;border-bottom:1px solid #E4E4E7;font-size:9pt;color:#52525B;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:12px 6px;text-align:center;border-bottom:1px solid #E4E4E7;font-size:8.5pt;color:#71717A;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:12px 6px;text-align:right;border-bottom:1px solid #E4E4E7;font-size:9pt;font-weight:700;color:#18181B;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 28px 32px; }
body { font-family: "DejaVu Sans", sans-serif; color: #18181B; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.header-table { width: 100%; border-collapse: collapse; margin-bottom: 28px; padding-bottom: 18px; border-bottom: 2px solid #18181B; }
.comp-name { font-size: 15pt; font-weight: 700; color: #18181B; margin-bottom: 4px; letter-spacing: -0.5px; }
.comp-meta { font-size: 8.5pt; color: #71717A; line-height: 1.5; }
.inv-label { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 3px; color: #71717A; font-weight: 700; }
.inv-num { font-size: 20pt; font-weight: 300; color: #18181B; letter-spacing: -1px; margin-top: 3px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
.meta-col { width: 31%; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 700; color: #71717A; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 8px; border-bottom: 1px solid #E4E4E7; padding-bottom: 4px; }
.meta-text { font-size: 8.5pt; color: #3F3F46; line-height: 1.6; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
.itbl thead th { border-top: 2px solid #18181B; border-bottom: 2px solid #18181B; padding: 10px 6px; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 700; color: #18181B; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 24px; }
.tot-table td { padding: 6px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid #18181B; border-bottom: 1px solid #18181B; font-weight: 700; font-size: 11pt; color: #18181B; padding: 9px 0 !important; }
.card-note { border: 1px solid #E4E4E7; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { border: 1px solid #BBF7D0; background: #F0FDF4; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 32px; padding-top: 14px; border-top: 1px solid #E4E4E7; text-align: center; font-size: 8pt; color: #A1A1AA; }
</style></head>
<body>
<table class="header-table">
    <tr>
        <td style="width:60%;vertical-align:top;padding-bottom:14px;">
            '.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="comp-name">'.$companyName.'</div>
            <div class="comp-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:40%;vertical-align:top;text-align:right;padding-bottom:14px;">
            <div class="inv-label">INVOICE</div>
            <div class="inv-num">'.$invoiceNum.'</div>
            <div style="font-size:8pt;color:#71717A;margin-top:4px;">Status: <strong>'.$status.'</strong></div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-col">
            <div class="sec-title">From</div>
            <div class="meta-text"><strong>'.$companyName.'</strong><br>'.$companyAddress.'</div>
        </td>
        <td style="width:3.5%;"></td>
        <td class="meta-col">
            <div class="sec-title">To</div>
            <div class="meta-text"><strong>'.$clientName.'</strong><br>'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').'</div>
        </td>
        <td style="width:3.5%;"></td>
        <td class="meta-col">
            <div class="sec-title">Schedule</div>
            <div class="meta-text">
                Date: <strong>'.$invDate.'</strong><br>
                Due: <strong>'.$dueDate.'</strong><br>
                Terms: '.$terms.'<br>
                Currency: '.$currency.'
            </div>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#71717A;">Subtotal</td><td style="text-align:right;font-weight:600;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#71717A;">Tax</td><td style="text-align:right;font-weight:600;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total</td><td style="text-align:right;font-weight:700;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#059669;">Paid</td><td style="text-align:right;font-weight:600;color:#059669;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due</td><td style="text-align:right;font-weight:800;color:#DC2626;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;border:none;">Notes</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;border:none;">Payment</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;


// ═══════════════════════════════════════════════════════
// TEMPLATE: CORPORATE (Formal Deep Navy #1E3A8A)
// ═══════════════════════════════════════════════════════
case 'corporate':
$theme = '#1E3A8A';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#64748B;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $bg = ($i % 2 === 0) ? '#ffffff' : '#f8fafc';
    $itemsHtml .= "<tr style=\"background:{$bg};\">
        <td style=\"padding:9px 10px;vertical-align:top;border:1px solid #CBD5E1;font-size:9pt;color:#0F172A;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:9px 10px;text-align:center;border:1px solid #CBD5E1;font-size:9pt;color:#334155;\">".number_format($qty, 1)."</td>
        <td style=\"padding:9px 10px;text-align:right;border:1px solid #CBD5E1;font-size:9pt;color:#334155;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:9px 10px;text-align:center;border:1px solid #CBD5E1;font-size:8.5pt;color:#64748B;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:9px 10px;text-align:right;border:1px solid #CBD5E1;font-size:9pt;font-weight:700;color:#0F172A;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 25px 30px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.corp-band { background: '.$theme.'; color: #FFFFFF; padding: 18px 22px; border-radius: 4px; margin-bottom: 22px; width: 100%; border-collapse: collapse; }
.corp-band td { vertical-align: middle; }
.corp-comp { font-size: 16pt; font-weight: 800; color: #FFFFFF; margin-bottom: 4px; }
.corp-meta { font-size: 8.5pt; color: #DBEAFE; line-height: 1.5; }
.corp-title { font-size: 22pt; font-weight: 800; color: #FFFFFF; letter-spacing: 2px; text-align: right; }
.corp-num { font-size: 10pt; font-weight: 700; color: #93C5FD; text-align: right; margin-top: 2px; }
.corp-badge { display: inline-block; padding: 3px 12px; border-radius: 4px; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: #172554; color: #FFFFFF; border: 1px solid #3B82F6; margin-top: 5px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.meta-box { width: 48%; background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 4px; padding: 12px 14px; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 800; color: '.$theme.'; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #CBD5E1; }
.itbl thead th { background: '.$theme.'; color: #ffffff; padding: 10px 10px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; border: 1px solid '.$theme.'; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
.tot-table td { padding: 5px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid '.$theme.'; border-bottom: 2px solid '.$theme.'; font-weight: 800; font-size: 11.5pt; color: '.$theme.'; padding: 8px 0 !important; }
.card-note { background: #F8FAFC; border: 1px solid #CBD5E1; border-left: 4px solid '.$theme.'; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { background: #F0FDF4; border: 1px solid #BBF7D0; border-left: 4px solid #15803D; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #CBD5E1; text-align: center; font-size: 8pt; color: #94A3B8; }
</style></head>
<body>
<table class="corp-band">
    <tr>
        <td style="width:55%;">
            '.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="corp-comp">'.$companyName.'</div>
            <div class="corp-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:45%;text-align:right;">
            <div class="corp-title">INVOICE</div>
            <div class="corp-num">#'.$invoiceNum.'</div>
            <div class="corp-badge">'.$status.'</div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-box">
            <div class="sec-title">CLIENT INFORMATION</div>
            <strong style="font-size:10.5pt;color:#0F172A;">'.$clientName.'</strong><br>
            <span style="font-size:8.5pt;color:#64748B;">'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').($clientPhone ? ' &bull; '.$clientPhone : '').'</span>
        </td>
        <td style="width:4%;"></td>
        <td class="meta-box">
            <div class="sec-title">INVOICE PARTICULARS</div>
            <table style="width:100%;font-size:8.5pt;border-collapse:collapse;">
                <tr><td style="color:#64748B;padding:2px 0;">Date Issued:</td><td style="text-align:right;font-weight:700;color:#0F172A;">'.$invDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Due Date:</td><td style="text-align:right;font-weight:700;color:'.($calculatedBalance > 0 ? '#DC2626' : '#15803D').';">'.$dueDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Terms:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$terms.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Currency:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$currency.'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Item / Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Unit Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#64748B;">Subtotal:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#64748B;">Tax / VAT:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount:</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total Amount:</td><td style="text-align:right;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#15803D;">Amount Paid:</td><td style="text-align:right;font-weight:600;color:#15803D;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due:</td><td style="text-align:right;font-weight:800;color:#DC2626;font-size:10pt;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;">Notes &amp; Stipulations</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;">Remittance Details</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;


// ═══════════════════════════════════════════════════════
// TEMPLATE: CREATIVE (Vibrant Purple Accent #7C3AED)
// ═══════════════════════════════════════════════════════
case 'creative':
$theme = '#7C3AED';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#8B5CF6;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $bg = ($i % 2 === 0) ? '#ffffff' : '#faf5ff';
    $itemsHtml .= "<tr style=\"background:{$bg};\">
        <td style=\"padding:10px 12px;vertical-align:top;border-bottom:1px solid #f3e8ff;font-size:9pt;color:#0F172A;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #f3e8ff;font-size:9pt;color:#334155;\">".number_format($qty, 1)."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #f3e8ff;font-size:9pt;color:#334155;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #f3e8ff;font-size:8.5pt;color:#64748B;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #f3e8ff;font-size:9pt;font-weight:700;color:#0F172A;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 25px 30px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.crea-header { background: '.$theme.'; color: #FFFFFF; padding: 18px 22px; border-radius: 10px; margin-bottom: 22px; width: 100%; border-collapse: collapse; }
.crea-header td { vertical-align: middle; }
.crea-comp { font-size: 16pt; font-weight: 800; color: #FFFFFF; margin-bottom: 4px; }
.crea-meta { font-size: 8.5pt; color: #EDE9FE; line-height: 1.5; }
.crea-title { font-size: 24pt; font-weight: 800; color: #FFFFFF; letter-spacing: 1px; text-align: right; }
.crea-num { font-size: 10pt; font-weight: 700; color: #DDD6FE; text-align: right; margin-top: 2px; }
.crea-badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: #5B21B6; color: #FFFFFF; border: 1px solid #A78BFA; margin-top: 5px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.meta-box { width: 48%; background: #FAF5FF; border: 1px solid #DDD6FE; border-radius: 8px; padding: 12px 14px; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 800; color: '.$theme.'; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #DDD6FE; border-radius: 8px; overflow: hidden; }
.itbl thead th { background: '.$theme.'; color: #ffffff; padding: 10px 12px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
.tot-table td { padding: 5px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid '.$theme.'; border-bottom: 2px solid '.$theme.'; font-weight: 800; font-size: 11.5pt; color: '.$theme.'; padding: 8px 0 !important; }
.card-note { background: #FAF5FF; border-left: 4px solid '.$theme.'; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { background: #F0FDF4; border-left: 4px solid #15803D; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #E2E8F0; text-align: center; font-size: 8pt; color: #94A3B8; }
</style></head>
<body>
<table class="crea-header">
    <tr>
        <td style="width:55%;">
            '.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="crea-comp">'.$companyName.'</div>
            <div class="crea-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:45%;text-align:right;">
            <div class="crea-title">INVOICE</div>
            <div class="crea-num">#'.$invoiceNum.'</div>
            <div class="crea-badge">'.$status.'</div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-box">
            <div class="sec-title">Client Details</div>
            <strong style="font-size:10.5pt;color:#0F172A;">'.$clientName.'</strong><br>
            <span style="font-size:8.5pt;color:#64748B;">'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').($clientPhone ? ' &bull; '.$clientPhone : '').'</span>
        </td>
        <td style="width:4%;"></td>
        <td class="meta-box">
            <div class="sec-title">Project &amp; Schedule</div>
            <table style="width:100%;font-size:8.5pt;border-collapse:collapse;">
                <tr><td style="color:#64748B;padding:2px 0;">Date Issued:</td><td style="text-align:right;font-weight:700;color:#0F172A;">'.$invDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Due Date:</td><td style="text-align:right;font-weight:700;color:'.($calculatedBalance > 0 ? '#DC2626' : '#15803D').';">'.$dueDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Terms:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$terms.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Currency:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$currency.'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Item / Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Unit Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#64748B;">Subtotal:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#64748B;">Tax / VAT:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount:</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total Amount:</td><td style="text-align:right;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#15803D;">Amount Paid:</td><td style="text-align:right;font-weight:600;color:#15803D;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due:</td><td style="text-align:right;font-weight:800;color:#DC2626;font-size:10pt;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;">Creative Notes</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;">Payment Instructions</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;


// ═══════════════════════════════════════════════════════
// TEMPLATE: AFRICAN (Warm Earth & Amber #C2410C)
// ═══════════════════════════════════════════════════════
case 'african':
$theme = '#C2410C';
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?: ($item['item_name'] ?? 'Item ' . ($i + 1))));
    $dtls = !empty($item['item_details']) ? '<br><small style="color:#9A3412;">'.nl2br(htmlspecialchars($item['item_details'])).'</small>' : '';
    $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
    $price = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
    $taxRate = (float)($item['tax_rate'] ?? 0);
    $lineTot = (float)($item['line_total'] ?? ($item['total'] ?? ($item['amount'] ?? ($qty * $price))));
    $bg = ($i % 2 === 0) ? '#ffffff' : '#fffbf5';
    $itemsHtml .= "<tr style=\"background:{$bg};\">
        <td style=\"padding:10px 12px;vertical-align:top;border-bottom:1px solid #fed7aa;font-size:9pt;color:#0F172A;\"><strong>{$desc}</strong>{$dtls}</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #fed7aa;font-size:9pt;color:#334155;\">".number_format($qty, 1)."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #fed7aa;font-size:9pt;color:#334155;\">{$symbol} ".number_format($price, 2)."</td>
        <td style=\"padding:10px 12px;text-align:center;border-bottom:1px solid #fed7aa;font-size:8.5pt;color:#64748B;\">".($taxRate > 0 ? $taxRate.'%' : '—')."</td>
        <td style=\"padding:10px 12px;text-align:right;border-bottom:1px solid #fed7aa;font-size:9pt;font-weight:700;color:#0F172A;\">{$symbol} ".number_format($lineTot, 2)."</td>
    </tr>";
}

$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Invoice '.$invoiceNum.'</title>
<style>
@page { margin: 25px 30px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; margin: 0; padding: 0; background: #fff; font-size: 9.5pt; line-height: 1.4; }
.afr-header { background: '.$theme.'; color: #FFFFFF; padding: 18px 22px; border-radius: 8px; margin-bottom: 22px; width: 100%; border-collapse: collapse; }
.afr-header td { vertical-align: middle; }
.afr-comp { font-size: 16pt; font-weight: 800; color: #FFFFFF; margin-bottom: 4px; }
.afr-meta { font-size: 8.5pt; color: #FFEDD5; line-height: 1.5; }
.afr-title { font-size: 24pt; font-weight: 800; color: #FFFFFF; letter-spacing: 1.5px; text-align: right; }
.afr-num { font-size: 10pt; font-weight: 700; color: #FED7AA; text-align: right; margin-top: 2px; }
.afr-badge { display: inline-block; padding: 3px 12px; border-radius: 4px; font-size: 7.5pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; background: #D97706; color: #FFFFFF; margin-top: 5px; }
.meta-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
.meta-box { width: 48%; background: #FFF7ED; border: 1px solid #FED7AA; border-radius: 8px; padding: 12px 14px; vertical-align: top; }
.sec-title { font-size: 7pt; font-weight: 800; color: '.$theme.'; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
.itbl { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #FED7AA; border-radius: 8px; overflow: hidden; }
.itbl thead th { background: '.$theme.'; color: #ffffff; padding: 10px 12px; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; }
.tot-table { width: 280px; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
.tot-table td { padding: 5px 0; font-size: 9pt; }
.tot-grand { border-top: 2px solid '.$theme.'; border-bottom: 2px solid '.$theme.'; font-weight: 800; font-size: 11.5pt; color: '.$theme.'; padding: 8px 0 !important; }
.card-note { background: #FFF7ED; border-left: 4px solid '.$theme.'; padding: 10px 14px; border-radius: 4px; margin-top: 14px; font-size: 8.5pt; }
.card-pay { background: #F0FDF4; border-left: 4px solid #15803D; padding: 10px 14px; border-radius: 4px; margin-top: 10px; font-size: 8.5pt; }
.footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #FED7AA; text-align: center; font-size: 8pt; color: #9A3412; }
</style></head>
<body>
<table class="afr-header">
    <tr>
        <td style="width:55%;">
            '.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="afr-comp">'.$companyName.'</div>
            <div class="afr-meta">'.$companyAddress.($companyEmail ? '<br>'.$companyEmail : '').($companyPhone ? ' &bull; '.$companyPhone : '').'</div>
        </td>
        <td style="width:45%;text-align:right;">
            <div class="afr-title">INVOICE</div>
            <div class="afr-num">#'.$invoiceNum.'</div>
            <div class="afr-badge">'.$status.'</div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-box">
            <div class="sec-title">Billed To</div>
            <strong style="font-size:10.5pt;color:#0F172A;">'.$clientName.'</strong><br>
            <span style="font-size:8.5pt;color:#64748B;">'.$clientAddress.($clientEmail ? '<br>'.$clientEmail : '').($clientPhone ? ' &bull; '.$clientPhone : '').'</span>
        </td>
        <td style="width:4%;"></td>
        <td class="meta-box">
            <div class="sec-title">Invoice Schedule &amp; Terms</div>
            <table style="width:100%;font-size:8.5pt;border-collapse:collapse;">
                <tr><td style="color:#64748B;padding:2px 0;">Date Issued:</td><td style="text-align:right;font-weight:700;color:#0F172A;">'.$invDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Due Date:</td><td style="text-align:right;font-weight:700;color:'.($calculatedBalance > 0 ? '#DC2626' : '#15803D').';">'.$dueDate.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Terms:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$terms.'</td></tr>
                <tr><td style="color:#64748B;padding:2px 0;">Currency:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$currency.'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="itbl">
    <thead>
        <tr>
            <th style="text-align:left;width:45%;">Item / Description</th>
            <th style="text-align:center;width:12%;">Qty</th>
            <th style="text-align:right;width:18%;">Unit Price</th>
            <th style="text-align:center;width:10%;">Tax</th>
            <th style="text-align:right;width:15%;">Total</th>
        </tr>
    </thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<table class="tot-table">
    <tr><td style="color:#64748B;">Subtotal:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($subtotalVal, 2).'</td></tr>
    '.($taxVal > 0 ? '<tr><td style="color:#64748B;">Tax / VAT:</td><td style="text-align:right;font-weight:600;color:#0F172A;">'.$symbol.' '.number_format($taxVal, 2).'</td></tr>' : '').'
    '.($discVal > 0 ? '<tr><td style="color:#DC2626;">Discount:</td><td style="text-align:right;font-weight:600;color:#DC2626;">-'.$symbol.' '.number_format($discVal, 2).'</td></tr>' : '').'
    <tr class="tot-grand"><td>Total Amount:</td><td style="text-align:right;">'.$symbol.' '.number_format($totalVal, 2).'</td></tr>
    '.($paidVal > 0 ? '<tr><td style="color:#15803D;">Amount Paid:</td><td style="text-align:right;font-weight:600;color:#15803D;">'.$symbol.' '.number_format($paidVal, 2).'</td></tr>' : '').'
    '.($calculatedBalance > 0 ? '<tr><td style="color:#DC2626;font-weight:700;">Balance Due:</td><td style="text-align:right;font-weight:800;color:#DC2626;font-size:10pt;">'.$symbol.' '.number_format($calculatedBalance, 2).'</td></tr>' : '').'
</table>

'.(!empty($invoice['notes']) ? '<div class="card-note"><div class="sec-title" style="margin-bottom:3px;">Notes</div>'.nl2br(htmlspecialchars($invoice['notes'])).'</div>' : '').'
'.(!empty($invoice['payment_instructions']) ? '<div class="card-pay"><div class="sec-title" style="color:#15803D;margin-bottom:3px;">Payment Instructions</div>'.nl2br(htmlspecialchars($invoice['payment_instructions'])).'</div>' : '').'

<div class="footer">Thank you for your business &bull; '.$companyName.'</div>
</body></html>';
break;

default:
    $html = '<h2>Invoice Template Not Configured</h2>';
}

// ─── DOMPDF RENDER ───
$dompdfPath = '';
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    $dompdfPath = __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    $dompdfPath = __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists('vendor/autoload.php')) {
    $dompdfPath = 'vendor/autoload.php';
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

$filename = 'Invoice_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['invoice_number'] ?: $invoiceNum) . '.pdf';

if (!empty($returnPdfBinary)) {
    return [
        'binary'   => $dompdf->output(),
        'filename' => $filename,
        'invoice'  => $invoice
    ];
}

header('Content-Type: application/pdf');

$isView = (isset($_GET['view']) && ($_GET['view'] === 'true' || $_GET['view'] == '1'))
       || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/view-invoice/') !== false);

if ($isView) {
    $dompdf->stream($filename, ['Attachment' => false]);
} else {
    $dompdf->stream($filename, ['Attachment' => true]);
}
exit;