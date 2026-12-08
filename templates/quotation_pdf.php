<?php
/**
 * V-Commerce Quotation PDF Generator
 * Generates professional PDF quotations with multiple template options
 * Supports: modern, premium, minimal, corporate, creative, african
 */

if (file_exists(__DIR__ . '/../inc/dbconn.php')) {
    require_once __DIR__ . '/../inc/dbconn.php';
} elseif (file_exists(__DIR__ . '/inc/dbconn.php')) {
    require_once __DIR__ . '/inc/dbconn.php';
} else {
    require_once 'inc/dbconn.php';
}

$rawParam = trim($_GET['uuid'] ?? ($_GET['id'] ?? ($_GET['params'][0] ?? '')));
if (empty($rawParam)) {
    die('<h2>Quotation Reference Required</h2>');
}

$isUuid = preg_match('/^[0-9a-fA-F\-]{36}$/', $rawParam);

if ($isUuid) {
    $stmt = $pdo->prepare("
        SELECT q.*, 
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), q.client_name, q.customer_name) AS customer_name, 
               COALESCE(c.email, q.client_email, q.customer_email) AS customer_email, 
               COALESCE(c.phone, q.client_phone, q.customer_phone) AS customer_phone, 
               COALESCE(c.address, c.address_line1, q.client_address, q.customer_address) AS customer_address,
               COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name, 
               COALESCE(cp.email, t.email) AS company_email, 
               COALESCE(cp.phone, t.phone) AS company_phone, 
               COALESCE(cp.address, t.address) AS company_address, 
               COALESCE(cp.tax_pin, '') AS tax_pin,
               COALESCE(cp.logo, t.logo) AS company_logo
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = q.tenant_id
        LEFT JOIN tenants t ON t.id = q.tenant_id
        WHERE q.uuid = ?
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute([$rawParam]);
} else {
    $quotationId = (int)$rawParam;
    $stmt = $pdo->prepare("
        SELECT q.*, 
               COALESCE(c.name, CONCAT(COALESCE(c.first_name,''), ' ', COALESCE(c.last_name,'')), q.client_name, q.customer_name) AS customer_name, 
               COALESCE(c.email, q.client_email, q.customer_email) AS customer_email, 
               COALESCE(c.phone, q.client_phone, q.customer_phone) AS customer_phone, 
               COALESCE(c.address, c.address_line1, q.client_address, q.customer_address) AS customer_address,
               COALESCE(cp.company_name, t.name, 'V-Commerce Enterprise') AS company_name, 
               COALESCE(cp.email, t.email) AS company_email, 
               COALESCE(cp.phone, t.phone) AS company_phone, 
               COALESCE(cp.address, t.address) AS company_address, 
               COALESCE(cp.tax_pin, '') AS tax_pin,
               COALESCE(cp.logo, t.logo) AS company_logo
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id
        LEFT JOIN company_profile cp ON cp.tenant_id = q.tenant_id
        LEFT JOIN tenants t ON t.id = q.tenant_id
        WHERE q.id = ?
        ORDER BY cp.id DESC
        LIMIT 1
    ");
    $stmt->execute([$quotationId]);
}
$quotation = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$quotation) {
    die('<h2>Quotation Not Found</h2>');
}
$quotationId = (int)$quotation['id'];

// Fetch items
$itemStmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC, id ASC");
$itemStmt->execute([$quotationId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Update view count safely
try {
    $updateStmt = $pdo->prepare("UPDATE quotations SET view_count = view_count + 1, last_viewed = NOW() WHERE id = ?");
    $updateStmt->execute([$quotationId]);
} catch (Exception $e) {}

$currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($quotation['tenant_id'] ?? 0) : ['code'=>'KES', 'symbol'=>'KSh'];
$symbol = $currInfo['symbol'] ?: 'KSh';

$rawTemplate = strtolower(trim($_GET['template'] ?? ($quotation['template'] ?? 'modern')));
$templateAliases = ['classic' => 'corporate', 'bold' => 'premium'];
$template = $templateAliases[$rawTemplate] ?? $rawTemplate;
if (!in_array($template, ['modern', 'premium', 'minimal', 'corporate', 'creative', 'african'])) {
    $template = 'modern';
}

$calculatedTotal = max(0, (float)($quotation['total_amount'] ?? 0));

// No status watermark or badge in the official Quotation PDF (kept for internal views only)
$statusBadge = '';

// Logo helper (base64)
$logoHtml = '';
$logoPathCandidate = !empty($quotation['company_logo']) ? $quotation['company_logo'] : '';
if (!empty($logoPathCandidate)) {
    if (!file_exists($logoPathCandidate) && file_exists(__DIR__ . '/../' . $logoPathCandidate)) {
        $logoPathCandidate = __DIR__ . '/../' . $logoPathCandidate;
    }
    if (file_exists($logoPathCandidate)) {
        $logoData = base64_encode(file_get_contents($logoPathCandidate));
        $ext = strtolower(pathinfo($logoPathCandidate, PATHINFO_EXTENSION));
        $mime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', default => 'image/png' };
        $logoHtml = '<img src="data:'.$mime.';base64,'.$logoData.'" style="max-width:110px;max-height:72px;object-fit:contain;display:block;margin-bottom:8px;">';
    }
}

function fmt($amount) {
    global $symbol;
    return $symbol . ' ' . number_format((float)$amount, 2, '.', ',');
}

// Items HTML
$itemsHtml = '';
foreach ($items as $i => $item) {
    $desc = htmlspecialchars($item['item_description'] ?: ($item['description'] ?? 'Item ' . ($i + 1)));
    $details = !empty($item['item_details']) ? '<span class="item-details"><br><small style="color:#64748B;">' . nl2br(htmlspecialchars($item['item_details'])) . '</small></span>' : '';
    $qty = number_format((float)($item['quantity'] ?? 1), 1);
    $price = fmt($item['unit_price'] ?? 0);
    $tax = ((float)($item['tax_rate'] ?? 0)) > 0 ? number_format($item['tax_rate'], 1) . '%' : '—';
    $total = fmt($item['line_total'] ?? 0);

    $itemsHtml .= "<tr class=\"item-row\">
        <td class=\"item-desc\"><span class=\"item-desc-text\">{$desc}</span>{$details}</td>
        <td class=\"item-qty\" style=\"text-align:center;\">{$qty}</td>
        <td class=\"item-price\" style=\"text-align:right;\">{$price}</td>
        <td class=\"item-tax\" style=\"text-align:center;\">{$tax}</td>
        <td class=\"item-total\" style=\"text-align:right;\">{$total}</td>
    </tr>";
}

$discountHtml = ((float)($quotation['discount_amount'] ?? 0) > 0) 
    ? '<tr class="summary-row discount"><td class="summary-label">Discount</td><td class="summary-value discount-val">-'.fmt($quotation['discount_amount']).'</td></tr>' 
    : '';

$taxHtml = ((float)($quotation['tax_amount'] ?? 0) > 0) 
    ? '<tr class="summary-row tax"><td class="summary-label">Tax / VAT</td><td class="summary-value">'.fmt($quotation['tax_amount']).'</td></tr>' 
    : '';

$shippingHtml = ((float)($quotation['shipping_cost'] ?? 0) > 0) 
    ? '<tr class="summary-row shipping"><td class="summary-label">Shipping</td><td class="summary-value">'.fmt($quotation['shipping_cost']).'</td></tr>' 
    : '';

$notesHtml = !empty($quotation['notes']) 
    ? '<div class="notes-section"><div class="notes-label">Notes</div><div class="notes-text">'.nl2br(htmlspecialchars($quotation['notes'])).'</div></div>' 
    : '';

$termsHtml = !empty($quotation['terms_conditions']) 
    ? '<div class="terms-section"><div class="terms-label">Terms & Conditions</div><div class="terms-text">'.nl2br(htmlspecialchars($quotation['terms_conditions'])).'</div></div>' 
    : '';

switch ($template) {

// ═══════════════════════════════════════════════════════
// TEMPLATE: MODERN (Bold band layout — Creative structure + Blue theme)
// ═══════════════════════════════════════════════════════
case 'modern':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#0F172A; }

/* ─── HEADER BAND ─── */
.modern-header { background:#176FB8; padding:44px 56px 36px; border-bottom:4px solid #0F172A; }
.modern-hc-table { width:100%; border-collapse:collapse; }
.modern-hc-left  { width:58%; vertical-align:top; }
.modern-hc-right { width:42%; vertical-align:top; text-align:right; }
.modern-hc-logo { margin-bottom:10px; }
.modern-hc-company { font-size:18pt; font-weight:700; color:#FFFFFF; letter-spacing:-0.3px; margin-bottom:6px; }
.modern-hc-contact { font-size:8.5pt; color:#FFFFFF; line-height:1.65; opacity:0.9; }
.modern-hc-label { font-size:8pt; text-transform:uppercase; letter-spacing:4px; color:#FFFFFF; font-weight:700; margin-bottom:8px; opacity:0.8; }
.modern-hc-number { font-size:20pt; font-weight:800; color:#FFFFFF; letter-spacing:-1px; margin-bottom:6px; }
.modern-hc-balance { display:inline-block; padding:14px 20px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:12px; text-align:right; }
.modern-hc-blabel { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#FFFFFF; font-weight:700; margin-bottom:4px; opacity:0.8; }
.modern-hc-bamt { font-size:18pt; font-weight:800; color:#FFFFFF; letter-spacing:-0.5px; }

/* ─── BODY ─── */
.modern-body { padding:36px 56px 48px; }
.modern-meta-table { width:100%; border-collapse:collapse; margin-bottom:32px; }
.modern-meta-left  { width:50%; vertical-align:top; padding-right:28px; }
.modern-meta-right { width:50%; vertical-align:top; }
.modern-sec-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:10px; }
.modern-client-card { background:#EFF6FF; border:1px solid #BFDBFE; border-radius:12px; padding:20px 22px; }
.modern-client-name { font-size:12pt; font-weight:700; color:#0F172A; margin-bottom:5px; }
.modern-client-detail { font-size:9pt; color:#64748B; line-height:1.7; }
.modern-info-table { width:100%; border-collapse:collapse; }
.modern-info-table tr { border-bottom:1px solid #F1F5F9; }
.modern-info-table tr:last-child { border-bottom:none; }
.modern-info-table td { padding:9px 0; }
.modern-info-table td:last-child { text-align:right; }
.modern-info-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:1.5px; color:#94A3B8; font-weight:700; }
.modern-info-value { font-size:9.5pt; font-weight:600; color:#0F172A; }

/* ─── ITEMS TABLE ─── */
.modern-items-table { width:100%; border-collapse:collapse; margin-bottom:28px; border-radius:12px; overflow:hidden; table-layout:fixed; }
.modern-items-table thead th { background:#176FB8; color:#FFFFFF; padding:10px 10px; font-size:7pt; text-transform:uppercase; letter-spacing:1.5px; font-weight:700; text-align:left; vertical-align:middle; border-bottom:3px solid #0F172A; }
.modern-items-table thead th:nth-child(1) { width:38%; }
.modern-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.modern-items-table thead th:nth-child(3) { width:18%; text-align:right; }
.modern-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.modern-items-table thead th:nth-child(5) { width:20%; text-align:right; }
.modern-items-table .item-row { page-break-inside:avoid; }
.modern-items-table .item-row td { padding:10px 10px; border-bottom:1px solid #F1F5F9; font-size:9pt; color:#334155; vertical-align:top; }
.modern-items-table .item-row:nth-child(even) { background:#FAFBFC; }
.modern-items-table .item-desc .item-desc-text { font-weight:600; color:#0F172A; display:block; font-size:9pt; }
.modern-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#94A3B8; margin-top:2px; line-height:1.4; }
.modern-items-table .item-qty   { text-align:center; vertical-align:top; }
.modern-items-table .item-price { text-align:right; vertical-align:top; }
.modern-items-table .item-tax   { text-align:center; color:#94A3B8; font-size:8pt; vertical-align:top; }
.modern-items-table .item-total { text-align:right; font-weight:700; color:#0F172A; vertical-align:top; }

/* ─── TOTALS ─── */
.modern-totals-wrap { width:300px; margin-left:auto; }
.modern-totals-table { width:100%; border-collapse:collapse; }
.modern-summary-row td { padding:6px 0; font-size:10.5pt; }
.modern-summary-label { color:#64748B; }
.modern-summary-value { text-align:right; font-weight:600; color:#0F172A; }
.modern-discount-val { color:#DC2626; }
.modern-totals-divider td { border-top:2px solid #176FB8; padding-top:12px; }
.modern-total-label { font-size:12pt; font-weight:700; color:#0F172A; }
.modern-total-value { font-size:12pt; font-weight:800; color:#176FB8; text-align:right; }

/* ─── NOTES & TERMS ─── */
.modern-notes-section, .modern-terms-section { margin-top:20px; padding:16px 20px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; }
.modern-notes-label, .modern-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:6px; }
.modern-notes-text, .modern-terms-text { font-size:9.5pt; color:#475569; line-height:1.7; }
.modern-terms-section { background:#F0F9FF; border-color:#BAE6FD; border-left:4px solid #176FB8; }
.modern-terms-label { color:#176FB8; }

/* ─── FOOTER BAND ─── */
.modern-footer { background:#176FB8; padding:22px 56px; text-align:center; border-top:4px solid #0F172A; }
.modern-footer-text { font-size:8pt; color:#FFFFFF; letter-spacing:0.3px; opacity:0.9; }
</style></head>
<body>

<div class="modern-header">
<table class="modern-hc-table">
    <tr>
        <td class="modern-hc-left">'.($logoHtml ? '<div class="modern-hc-logo" style="margin-bottom:8px;filter:brightness(0) invert(1);">'.$logoHtml.'</div>' : '').'
            <div class="modern-hc-company">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="modern-hc-contact">'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_phone']).'</div>
        </td>
        <td class="modern-hc-right">
            <div class="modern-hc-label">Quotation</div>
            <div class="modern-hc-number">#'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-bottom:10px;">'.$statusBadge.'</div>' : '').'
            <div class="modern-hc-balance">
                <div class="modern-hc-blabel">Total Amount</div>
                <div class="modern-hc-bamt">'.fmt($calculatedTotal).'</div>
            </div>
        </td>
    </tr>
</table>
</div>

<div class="modern-body">
<table class="modern-meta-table">
    <tr>
        <td class="modern-meta-left">
            <div class="modern-sec-label">Client</div>
            <div class="modern-client-card">
                <div class="modern-client-name">'.htmlspecialchars($quotation['client_name']).'</div>
                <div class="modern-client-detail">'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'<br>'.htmlspecialchars($quotation['client_phone']).'</div>
            </div>
        </td>
        <td class="modern-meta-right">
            <div class="modern-sec-label">Quotation Details</div>
            <table class="modern-info-table">
                <tr><td class="modern-info-label">Date</td><td class="modern-info-value">'.date('F d, Y',strtotime($quotation['quotation_date'])).'</td></tr>
                <tr><td class="modern-info-label">Valid Until</td><td class="modern-info-value">'.date('F d, Y',strtotime($quotation['expiry_date'])).'</td></tr>
                <tr><td class="modern-info-label">Terms</td><td class="modern-info-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</td></tr>
                <tr><td class="modern-info-label">Currency</td><td class="modern-info-value">'.htmlspecialchars($quotation['currency']).'</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="modern-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>

<div class="modern-totals-wrap">
<table class="modern-totals-table">
    <tr class="modern-summary-row"><td class="modern-summary-label">Subtotal</td><td class="modern-summary-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['modern-summary-row', 'modern-summary-label', 'modern-summary-value', 'modern-discount-val'], $taxHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['modern-summary-row', 'modern-summary-label', 'modern-summary-value', 'modern-discount-val'], $discountHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value'], ['modern-summary-row', 'modern-summary-label', 'modern-summary-value'], $shippingHtml).'
    <tr class="modern-totals-divider"><td class="modern-total-label">Total</td><td class="modern-total-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>

'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['modern-notes-section', 'modern-notes-label', 'modern-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['modern-terms-section', 'modern-terms-label', 'modern-terms-text'], $termsHtml).'
</div>

<div class="modern-footer">
    <div class="modern-footer-text">Thank you for considering our quotation. &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_name']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_email']).'</div>
</div>

</body></html>';
break;

// ═══════════════════════════════════════════════════════
// TEMPLATE: PREMIUM (Gold/Dark theme)
// ═══════════════════════════════════════════════════════
case 'premium':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#0F172A; }
.premium-header-dark { background:#0F172A; padding:44px 56px 36px; }
.premium-hb-table { width:100%; border-collapse:collapse; }
.premium-hb-left  { width:58%; vertical-align:top; }
.premium-hb-right { width:42%; vertical-align:top; text-align:right; }
.premium-hb-logo { margin-bottom:10px; }
.premium-hb-company { font-size:18pt; font-weight:700; color:#F8FAFC; letter-spacing:-0.3px; margin-bottom:6px; }
.premium-hb-contact { font-size:8.5pt; color:#94A3B8; line-height:1.65; }
.premium-hb-label { font-size:8pt; text-transform:uppercase; letter-spacing:4px; color:#FBBF24; font-weight:700; margin-bottom:8px; }
.premium-hb-number { font-size:18pt; font-weight:800; color:#FBBF24; letter-spacing:-0.8px; margin-bottom:6px; }
.premium-hb-balance { display:inline-block; padding:14px 20px; background:rgba(251,191,36,0.10); border:1px solid rgba(251,191,36,0.20); border-radius:10px; text-align:right; }
.premium-hb-blabel { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:4px; }
.premium-hb-bamt { font-size:18pt; font-weight:800; color:#FBBF24; letter-spacing:-0.5px; }
.premium-gold-divider { height:2px; background:#FBBF24; margin:0 56px 32px; }
.premium-body-light { background:#fff; padding:36px 56px 48px; }
.premium-meta-table { width:100%; border-collapse:collapse; margin-bottom:32px; }
.premium-meta-left  { width:50%; vertical-align:top; padding-right:28px; }
.premium-meta-right { width:50%; vertical-align:top; }
.premium-sec-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:10px; }
.premium-client-card { background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; padding:20px 22px; }
.premium-client-name { font-size:12pt; font-weight:700; color:#0F172A; margin-bottom:5px; }
.premium-client-detail { font-size:9pt; color:#64748B; line-height:1.7; }
.premium-info-table { width:100%; border-collapse:collapse; }
.premium-info-table tr { border-bottom:1px solid #F1F5F9; }
.premium-info-table tr:last-child { border-bottom:none; }
.premium-info-table td { padding:9px 0; }
.premium-info-table td:last-child { text-align:right; }
.premium-info-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:1.5px; color:#94A3B8; font-weight:700; }
.premium-info-value { font-size:9.5pt; font-weight:600; color:#0F172A; }
.premium-items-table { width:100%; border-collapse:collapse; margin-bottom:28px; border-radius:8px; overflow:hidden; table-layout:fixed; }
.premium-items-table thead th { background:#0F172A; color:#FBBF24; padding:10px 10px; font-size:7pt; text-transform:uppercase; letter-spacing:1.5px; font-weight:700; text-align:left; vertical-align:middle; }
.premium-items-table thead th:nth-child(1) { width:38%; }
.premium-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.premium-items-table thead th:nth-child(3) { width:18%; text-align:right; }
.premium-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.premium-items-table thead th:nth-child(5) { width:20%; text-align:right; }
.premium-items-table .item-row { page-break-inside:avoid; }
.premium-items-table .item-row td { padding:10px 10px; border-bottom:1px solid #F1F5F9; font-size:9pt; color:#334155; vertical-align:top; }
.premium-items-table .item-row:nth-child(even) { background:#FAFBFC; }
.premium-items-table .item-desc .item-desc-text { font-weight:600; color:#0F172A; display:block; font-size:9pt; }
.premium-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#94A3B8; margin-top:2px; line-height:1.4; }
.premium-items-table .item-qty   { text-align:center; vertical-align:top; }
.premium-items-table .item-price { text-align:right; vertical-align:top; }
.premium-items-table .item-tax   { text-align:center; color:#94A3B8; font-size:8pt; vertical-align:top; }
.premium-items-table .item-total { text-align:right; font-weight:700; color:#0F172A; vertical-align:top; }
.premium-totals-wrap { width:300px; margin-left:auto; }
.premium-totals-table { width:100%; border-collapse:collapse; }
.premium-summary-row td { padding:6px 0; font-size:10.5pt; }
.premium-summary-label { color:#64748B; }
.premium-summary-value { text-align:right; font-weight:600; color:#0F172A; }
.premium-discount-val { color:#DC2626; }
.premium-totals-divider td { border-top:2px solid #FBBF24; padding-top:12px; }
.premium-total-label { font-size:12pt; font-weight:700; color:#0F172A; }
.premium-total-value { font-size:12pt; font-weight:800; color:#FBBF24; text-align:right; }
.premium-notes-section, .premium-terms-section { margin-top:20px; padding:16px 20px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; }
.premium-notes-label, .premium-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:6px; }
.premium-notes-text, .premium-terms-text { font-size:9.5pt; color:#475569; line-height:1.7; }
.premium-terms-section { background:#FEFCF5; border-color:#FDE68A; border-left:3px solid #FBBF24; }
.premium-terms-label { color:#D97706; }
.premium-footer-dark { background:#0F172A; padding:22px 56px; text-align:center; }
.premium-footer-text { font-size:8pt; color:#94A3B8; letter-spacing:0.3px; }
</style></head>
<body>
<div class="premium-header-dark">
<table class="premium-hb-table">
    <tr>
        <td class="premium-hb-left">'.($logoHtml ? '<div class="premium-hb-logo">'.$logoHtml.'</div>' : '').'
            <div class="premium-hb-company">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="premium-hb-contact">'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_phone']).'</div>
        </td>
        <td class="premium-hb-right">
            <div class="premium-hb-label">Quotation</div>
            <div class="premium-hb-number">#'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-bottom:10px;">'.$statusBadge.'</div>' : '').'
            <div class="premium-hb-balance">
                <div class="premium-hb-blabel">Total Amount</div>
                <div class="premium-hb-bamt">'.fmt($calculatedTotal).'</div>
            </div>
        </td>
    </tr>
</table>
</div>
<div class="premium-gold-divider"></div>
<div class="premium-body-light">
<table class="premium-meta-table">
    <tr>
        <td class="premium-meta-left">
            <div class="premium-sec-label">Client</div>
            <div class="premium-client-card">
                <div class="premium-client-name">'.htmlspecialchars($quotation['client_name']).'</div>
                <div class="premium-client-detail">'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'<br>'.htmlspecialchars($quotation['client_phone']).'</div>
            </div>
        </td>
        <td class="premium-meta-right">
            <div class="premium-sec-label">Quotation Details</div>
            <table class="premium-info-table">
                <tr><td class="premium-info-label">Date</td><td class="premium-info-value">'.date('F d, Y',strtotime($quotation['quotation_date'])).'</td></tr>
                <tr><td class="premium-info-label">Valid Until</td><td class="premium-info-value">'.date('F d, Y',strtotime($quotation['expiry_date'])).'</td></tr>
                <tr><td class="premium-info-label">Terms</td><td class="premium-info-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</td></tr>
                <tr><td class="premium-info-label">Currency</td><td class="premium-info-value">'.htmlspecialchars($quotation['currency']).'</td></tr>
            </table>
        </td>
    </tr>
</table>
<table class="premium-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>
<div class="premium-totals-wrap">
<table class="premium-totals-table">
    <tr class="premium-summary-row"><td class="premium-summary-label">Subtotal</td><td class="premium-summary-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['premium-summary-row', 'premium-summary-label', 'premium-summary-value', 'premium-discount-val'], $taxHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['premium-summary-row', 'premium-summary-label', 'premium-summary-value', 'premium-discount-val'], $discountHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value'], ['premium-summary-row', 'premium-summary-label', 'premium-summary-value'], $shippingHtml).'
    <tr class="premium-totals-divider"><td class="premium-total-label">Total</td><td class="premium-total-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>
'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['premium-notes-section', 'premium-notes-label', 'premium-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['premium-terms-section', 'premium-terms-label', 'premium-terms-text'], $termsHtml).'
</div>
<div class="premium-footer-dark">
    <div class="premium-footer-text">Thank you for considering our quotation. &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_name']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_email']).'</div>
</div>
</body></html>';
break;

// ═══════════════════════════════════════════════════════
// TEMPLATE: MINIMAL (Clean typography)
// ═══════════════════════════════════════════════════════
case 'minimal':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#18181B; }
.minimal-wrap { padding:64px 64px 56px; }
.minimal-top-table { width:100%; border-collapse:collapse; margin-bottom:40px; padding-bottom:28px; border-bottom:1px solid #E4E4E7; }
.minimal-top-left  { width:50%; vertical-align:bottom; }
.minimal-top-right { width:50%; vertical-align:bottom; text-align:right; }
.minimal-top-company { font-size:10.5pt; font-weight:600; color:#18181B; letter-spacing:1.5px; text-transform:uppercase; margin-bottom:6px; }
.minimal-top-detail { font-size:9pt; color:#A1A1AA; line-height:1.6; }
.minimal-inv-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:4px; color:#A1A1AA; font-weight:700; margin-bottom:8px; }
.minimal-inv-number { font-size:20pt; font-weight:300; color:#18181B; letter-spacing:-1px; }
.minimal-meta-table { width:100%; border-collapse:collapse; margin-bottom:40px; }
.minimal-meta-col { width:33.33%; vertical-align:top; padding-right:32px; }
.minimal-meta-col:last-child { padding-right:0; }
.minimal-meta-title { font-size:7.5pt; text-transform:uppercase; letter-spacing:2.5px; color:#A1A1AA; font-weight:700; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #E4E4E7; }
.minimal-meta-text { font-size:10pt; color:#52525B; line-height:1.8; }
.minimal-meta-text strong { color:#18181B; font-weight:600; }
.minimal-date-row { padding:5px 0; font-size:9.5pt; color:#52525B; }
.minimal-date-row span { color:#A1A1AA; font-size:8pt; text-transform:uppercase; letter-spacing:1.2px; margin-right:16px; display:inline-block; min-width:70px; text-align:left; }
.minimal-date-value { font-weight:600; color:#18181B; }
.minimal-items-table { width:100%; border-collapse:collapse; margin:36px 0 28px; table-layout:fixed; }
.minimal-items-table thead th { padding:10px 0; border-bottom:2px solid #18181B; font-size:7pt; text-transform:uppercase; letter-spacing:2.5px; color:#A1A1AA; font-weight:700; text-align:left; vertical-align:middle; }
.minimal-items-table thead th:nth-child(1) { width:44%; }
.minimal-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.minimal-items-table thead th:nth-child(3) { width:20%; text-align:right; }
.minimal-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.minimal-items-table thead th:nth-child(5) { width:12%; text-align:right; }
.minimal-items-table .item-row { page-break-inside:avoid; }
.minimal-items-table .item-row td { padding:10px 0; border-bottom:1px solid #F4F4F5; font-size:9pt; color:#3F3F46; vertical-align:top; }
.minimal-items-table .item-desc .item-desc-text { font-weight:500; color:#18181B; display:block; font-size:9pt; }
.minimal-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#A1A1AA; margin-top:2px; line-height:1.4; }
.minimal-items-table .item-qty   { text-align:center; vertical-align:top; }
.minimal-items-table .item-price { text-align:right; vertical-align:top; }
.minimal-items-table .item-tax   { text-align:center; color:#A1A1AA; font-size:8pt; vertical-align:top; }
.minimal-items-table .item-total { text-align:right; font-weight:600; color:#18181B; vertical-align:top; }
.minimal-totals-wrap { width:280px; margin-left:auto; text-align:right; }
.minimal-totals-table { width:100%; border-collapse:collapse; }
.minimal-sm-line td { padding:7px 0; font-size:10.5pt; color:#71717A; }
.minimal-sm-line .minimal-sm-label { text-align:left; }
.minimal-sm-line .minimal-sm-value { text-align:right; font-weight:500; }
.minimal-sm-total td { border-top:1px solid #18181B; padding-top:14px; font-size:13pt; font-weight:600; color:#18181B; }
.minimal-discount-val { color:#DC2626; }
.minimal-notes-section, .minimal-terms-section { margin-top:20px; }
.minimal-notes-label, .minimal-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2.5px; color:#A1A1AA; font-weight:700; margin-bottom:8px; }
.minimal-notes-text, .minimal-terms-text { font-size:9.5pt; color:#52525B; line-height:1.7; }
.minimal-terms-section { margin-top:14px; }
.minimal-footer { margin-top:48px; padding-top:20px; border-top:1px solid #E4E4E7; text-align:center; }
.minimal-footer-text { font-size:8.5pt; color:#A1A1AA; letter-spacing:0.3px; }
</style></head>
<body>
<div class="minimal-wrap">
<table class="minimal-top-table">
    <tr>
        <td class="minimal-top-left">'.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="minimal-top-company">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="minimal-top-detail">'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).'</div>
        </td>
        <td class="minimal-top-right">
            <div class="minimal-inv-label">Quotation</div>
            <div class="minimal-inv-number">'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-top:8px;">'.$statusBadge.'</div>' : '').'
        </td>
    </tr>
</table>
<table class="minimal-meta-table">
    <tr>
        <td class="minimal-meta-col">
            <div class="minimal-meta-title">From</div>
            <div class="minimal-meta-text"><strong>'.htmlspecialchars($quotation['company_name']).'</strong><br>'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).'</div>
        </td>
        <td class="minimal-meta-col">
            <div class="minimal-meta-title">To</div>
            <div class="minimal-meta-text"><strong>'.htmlspecialchars($quotation['client_name']).'</strong><br>'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'</div>
        </td>
        <td class="minimal-meta-col">
            <div class="minimal-meta-title">Details</div>
            <div class="minimal-date-row"><span>Date</span><span class="minimal-date-value">'.date('M d, Y',strtotime($quotation['quotation_date'])).'</span></div>
            <div class="minimal-date-row"><span>Valid</span><span class="minimal-date-value">'.date('M d, Y',strtotime($quotation['expiry_date'])).'</span></div>
            <div class="minimal-date-row"><span>Terms</span><span class="minimal-date-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</span></div>
        </td>
    </tr>
</table>
<table class="minimal-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>
<div class="minimal-totals-wrap">
<table class="minimal-totals-table">
    <tr class="minimal-sm-line"><td class="minimal-sm-label">Subtotal</td><td class="minimal-sm-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.($quotation['tax_amount'] > 0 ? '<tr class="minimal-sm-line"><td class="minimal-sm-label">Tax</td><td class="minimal-sm-value">'.fmt($quotation['tax_amount']).'</td></tr>' : '').'
    '.($quotation['discount_amount'] > 0 ? '<tr class="minimal-sm-line"><td class="minimal-sm-label minimal-discount-val" style="color:#DC2626;">Discount</td><td class="minimal-sm-value" style="color:#DC2626;">-'.fmt($quotation['discount_amount']).'</td></tr>' : '').'
    '.($quotation['shipping_cost'] > 0 ? '<tr class="minimal-sm-line"><td class="minimal-sm-label">Shipping</td><td class="minimal-sm-value">'.fmt($quotation['shipping_cost']).'</td></tr>' : '').'
    <tr class="minimal-sm-total"><td class="minimal-sm-label">Total</td><td class="minimal-sm-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>
'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['minimal-notes-section', 'minimal-notes-label', 'minimal-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['minimal-terms-section', 'minimal-terms-label', 'minimal-terms-text'], $termsHtml).'
<div class="minimal-footer">
    <div class="minimal-footer-text">'.htmlspecialchars($quotation['company_phone']).' &nbsp;&middot;&nbsp; Thank you for your business.</div>
</div>
</div>
</body></html>';
break;

// ═══════════════════════════════════════════════════════
// TEMPLATE: CORPORATE (Traditional business)
// ═══════════════════════════════════════════════════════
case 'corporate':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#1E293B; }
.corporate-wrap { padding:48px 56px; }
.corporate-letterhead { border-bottom:3px solid #1E3A5F; padding-bottom:24px; margin-bottom:32px; }
.corporate-lh-table { width:100%; border-collapse:collapse; }
.corporate-lh-left  { width:50%; vertical-align:bottom; }
.corporate-lh-right { width:50%; vertical-align:bottom; text-align:right; }
.corporate-lh-name { font-size:20pt; font-weight:800; color:#1E3A5F; letter-spacing:-0.5px; margin-bottom:4px; }
.corporate-lh-meta { font-size:8pt; color:#64748B; text-transform:uppercase; letter-spacing:1.5px; }
.corporate-lh-quotation { font-size:10pt; font-weight:700; color:#1E3A5F; text-transform:uppercase; letter-spacing:3px; margin-bottom:6px; }
.corporate-lh-number { font-size:16pt; font-weight:800; color:#1E3A5F; letter-spacing:-0.5px; margin-bottom:6px; }
.corporate-meta-table { width:100%; border-collapse:collapse; margin-bottom:32px; }
.corporate-meta-left  { width:50%; vertical-align:top; padding-right:24px; }
.corporate-meta-right { width:50%; vertical-align:top; }
.corporate-box { border:1px solid #CBD5E1; padding:20px; }
.corporate-box-title { font-size:7pt; text-transform:uppercase; letter-spacing:2px; color:#64748B; font-weight:700; margin-bottom:10px; border-bottom:1px solid #E2E8F0; padding-bottom:6px; }
.corporate-box-content { font-size:9.5pt; color:#334155; line-height:1.7; }
.corporate-info-row { width:100%; display:table; padding:7px 0; border-bottom:1px solid #F1F5F9; }
.corporate-info-row:last-child { border-bottom:none; }
.corporate-info-label { display:table-cell; font-size:7.5pt; text-transform:uppercase; letter-spacing:1.5px; color:#94A3B8; font-weight:700; width:90px; }
.corporate-info-value { display:table-cell; text-align:right; font-size:9.5pt; font-weight:600; color:#1E293B; }
.corporate-items-table { width:100%; border-collapse:collapse; margin-bottom:24px; table-layout:fixed; }
.corporate-items-table thead th { border-top:2px solid #1E3A5F; border-bottom:2px solid #1E3A5F; padding:10px 10px; font-size:7pt; text-transform:uppercase; letter-spacing:1.5px; color:#1E3A5F; font-weight:700; text-align:left; vertical-align:middle; }
.corporate-items-table thead th:nth-child(1) { width:38%; }
.corporate-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.corporate-items-table thead th:nth-child(3) { width:18%; text-align:right; }
.corporate-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.corporate-items-table thead th:nth-child(5) { width:20%; text-align:right; }
.corporate-items-table .item-row { page-break-inside:avoid; }
.corporate-items-table .item-row td { padding:10px 10px; border-bottom:1px solid #E2E8F0; font-size:9pt; color:#334155; vertical-align:top; }
.corporate-items-table .item-desc .item-desc-text { font-weight:600; color:#1E293B; display:block; font-size:9pt; }
.corporate-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#94A3B8; margin-top:2px; line-height:1.4; }
.corporate-items-table .item-qty   { text-align:center; vertical-align:top; }
.corporate-items-table .item-price { text-align:right; vertical-align:top; }
.corporate-items-table .item-tax   { text-align:center; color:#94A3B8; font-size:8pt; vertical-align:top; }
.corporate-items-table .item-total { text-align:right; font-weight:700; color:#1E293B; vertical-align:top; }
.corporate-totals-wrap { width:320px; margin-left:auto; margin-top:20px; }
.corporate-totals-table { width:100%; border-collapse:collapse; }
.corporate-summary-row td { padding:6px 0; font-size:10.5pt; color:#64748B; }
.corporate-summary-value { text-align:right; font-weight:600; color:#1E293B; }
.corporate-discount-val { color:#DC2626; }
.corporate-totals-divider td { border-top:2px solid #1E3A5F; padding-top:12px; }
.corporate-total-label { font-size:12pt; font-weight:700; color:#1E3A5F; }
.corporate-total-value { font-size:13pt; font-weight:800; color:#1E3A5F; text-align:right; }
.corporate-notes-section, .corporate-terms-section { margin-top:20px; padding:16px 20px; background:#F8FAFC; border:1px solid #E2E8F0; }
.corporate-notes-label, .corporate-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:6px; }
.corporate-notes-text, .corporate-terms-text { font-size:9.5pt; color:#475569; line-height:1.7; }
.corporate-footer { margin-top:36px; padding-top:18px; border-top:1px solid #CBD5E1; text-align:center; }
.corporate-footer-text { font-size:8.5pt; color:#94A3B8; letter-spacing:0.3px; }
</style></head>
<body>
<div class="corporate-wrap">
<div class="corporate-letterhead">
<table class="corporate-lh-table">
    <tr>
        <td class="corporate-lh-left">'.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="corporate-lh-name">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="corporate-lh-meta">'.htmlspecialchars($quotation['company_email']).' &nbsp;&bull;&nbsp; '.htmlspecialchars($quotation['company_phone']).'</div>
        </td>
        <td class="corporate-lh-right">
            <div class="corporate-lh-quotation">Quotation</div>
            <div class="corporate-lh-number">#'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-top:6px;">'.$statusBadge.'</div>' : '').'
        </td>
    </tr>
</table>
</div>
<table class="corporate-meta-table">
    <tr>
        <td class="corporate-meta-left">
            <div class="corporate-box">
                <div class="corporate-box-title">Client</div>
                <div class="corporate-box-content"><strong style="font-size:11pt;color:#1E293B;">'.htmlspecialchars($quotation['client_name']).'</strong><br>'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'<br>'.htmlspecialchars($quotation['client_phone']).'</div>
            </div>
        </td>
        <td class="corporate-meta-right">
            <div class="corporate-box">
                <div class="corporate-box-title">Quotation Details</div>
                <div class="corporate-info-row"><span class="corporate-info-label">Date</span><span class="corporate-info-value">'.date('F d, Y',strtotime($quotation['quotation_date'])).'</span></div>
                <div class="corporate-info-row"><span class="corporate-info-label">Valid Until</span><span class="corporate-info-value">'.date('F d, Y',strtotime($quotation['expiry_date'])).'</span></div>
                <div class="corporate-info-row"><span class="corporate-info-label">Terms</span><span class="corporate-info-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</span></div>
                <div class="corporate-info-row"><span class="corporate-info-label">Currency</span><span class="corporate-info-value">'.htmlspecialchars($quotation['currency']).'</span></div>
                <div class="corporate-info-row"><span class="corporate-info-label">Total</span><span class="corporate-info-value" style="font-weight:800;color:#1E3A5F;">'.fmt($quotation['total_amount']).'</span></div>
            </div>
        </td>
    </tr>
</table>
<table class="corporate-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>
<div class="corporate-totals-wrap">
<table class="corporate-totals-table">
    <tr class="corporate-summary-row"><td class="corporate-summary-label">Subtotal</td><td class="corporate-summary-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['corporate-summary-row', 'corporate-summary-label', 'corporate-summary-value', 'corporate-discount-val'], $taxHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['corporate-summary-row', 'corporate-summary-label', 'corporate-summary-value', 'corporate-discount-val'], $discountHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value'], ['corporate-summary-row', 'corporate-summary-label', 'corporate-summary-value'], $shippingHtml).'
    <tr class="corporate-totals-divider"><td class="corporate-total-label">Total</td><td class="corporate-total-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>
'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['corporate-notes-section', 'corporate-notes-label', 'corporate-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['corporate-terms-section', 'corporate-terms-label', 'corporate-terms-text'], $termsHtml).'
<div class="corporate-footer">
    <div class="corporate-footer-text">Thank you for your business. Questions? Contact us at '.htmlspecialchars($quotation['company_email']).'</div>
</div>
</div>
</body></html>';
break;

// ═══════════════════════════════════════════════════════
// TEMPLATE: CREATIVE (Bold colors - Fixed for DOMPDF)
// ═══════════════════════════════════════════════════════
case 'creative':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#1A1A2E; }
.creative-header { background:#FF6B6B; padding:44px 56px 36px; border-bottom:4px solid #E85A5A; }
.creative-hc-table { width:100%; border-collapse:collapse; }
.creative-hc-left  { width:58%; vertical-align:top; }
.creative-hc-right { width:42%; vertical-align:top; text-align:right; }
.creative-hc-company { font-size:18pt; font-weight:800; color:#FFFFFF; letter-spacing:-0.3px; margin-bottom:6px; }
.creative-hc-contact { font-size:8.5pt; color:#FFFFFF; line-height:1.65; opacity:0.9; }
.creative-hc-label { font-size:8pt; text-transform:uppercase; letter-spacing:4px; color:#FFFFFF; font-weight:700; margin-bottom:8px; opacity:0.8; }
.creative-hc-number { font-size:18pt; font-weight:800; color:#FFFFFF; letter-spacing:-0.8px; margin-bottom:6px; }
.creative-hc-balance { display:inline-block; padding:14px 20px; background:#E85A5A; border-radius:12px; text-align:right; border:2px solid #FF8E53; }
.creative-hc-blabel { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#FFFFFF; font-weight:700; margin-bottom:4px; opacity:0.8; }
.creative-hc-bamt { font-size:18pt; font-weight:800; color:#FFFFFF; letter-spacing:-0.5px; }
.creative-body { padding:36px 56px 48px; }
.creative-meta-table { width:100%; border-collapse:collapse; margin-bottom:32px; }
.creative-meta-left  { width:50%; vertical-align:top; padding-right:28px; }
.creative-meta-right { width:50%; vertical-align:top; }
.creative-sec-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:10px; }
.creative-client-card { background:#FFF5F5; border:1px solid #FECACA; border-radius:12px; padding:20px 22px; }
.creative-client-name { font-size:12pt; font-weight:700; color:#1A1A2E; margin-bottom:5px; }
.creative-client-detail { font-size:9pt; color:#64748B; line-height:1.7; }
.creative-info-table { width:100%; border-collapse:collapse; }
.creative-info-table tr { border-bottom:1px solid #F1F5F9; }
.creative-info-table tr:last-child { border-bottom:none; }
.creative-info-table td { padding:9px 0; }
.creative-info-table td:last-child { text-align:right; }
.creative-info-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:1.5px; color:#94A3B8; font-weight:700; }
.creative-info-value { font-size:9.5pt; font-weight:600; color:#1A1A2E; }
.creative-items-table { width:100%; border-collapse:collapse; margin-bottom:28px; border-radius:12px; overflow:hidden; table-layout:fixed; }
.creative-items-table thead th { background:#FF6B6B; color:#FFFFFF; padding:10px 10px; font-size:7pt; text-transform:uppercase; letter-spacing:1.5px; font-weight:700; text-align:left; border-bottom:3px solid #E85A5A; vertical-align:middle; }
.creative-items-table thead th:nth-child(1) { width:38%; }
.creative-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.creative-items-table thead th:nth-child(3) { width:18%; text-align:right; }
.creative-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.creative-items-table thead th:nth-child(5) { width:20%; text-align:right; }
.creative-items-table .item-row { page-break-inside:avoid; }
.creative-items-table .item-row td { padding:10px 10px; border-bottom:1px solid #F1F5F9; font-size:9pt; color:#334155; vertical-align:top; }
.creative-items-table .item-row:nth-child(even) { background:#FFF8F6; }
.creative-items-table .item-desc .item-desc-text { font-weight:600; color:#1A1A2E; display:block; font-size:9pt; }
.creative-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#94A3B8; margin-top:2px; line-height:1.4; }
.creative-items-table .item-qty   { text-align:center; vertical-align:top; }
.creative-items-table .item-price { text-align:right; vertical-align:top; }
.creative-items-table .item-tax   { text-align:center; color:#94A3B8; font-size:8pt; vertical-align:top; }
.creative-items-table .item-total { text-align:right; font-weight:700; color:#1A1A2E; vertical-align:top; }
.creative-totals-wrap { width:300px; margin-left:auto; }
.creative-totals-table { width:100%; border-collapse:collapse; }
.creative-summary-row td { padding:6px 0; font-size:10.5pt; }
.creative-summary-label { color:#64748B; }
.creative-summary-value { text-align:right; font-weight:600; color:#1A1A2E; }
.creative-discount-val { color:#DC2626; }
.creative-totals-divider td { border-top:3px solid #FF6B6B; padding-top:12px; }
.creative-total-label { font-size:12pt; font-weight:700; color:#1A1A2E; }
.creative-total-value { font-size:12pt; font-weight:800; color:#FF6B6B; text-align:right; }
.creative-notes-section, .creative-terms-section { margin-top:20px; padding:16px 20px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; }
.creative-notes-label, .creative-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:6px; }
.creative-notes-text, .creative-terms-text { font-size:9.5pt; color:#475569; line-height:1.7; }
.creative-terms-section { background:#FFF5F5; border-color:#FECACA; border-left:4px solid #FF6B6B; }
.creative-terms-label { color:#FF6B6B; }
.creative-footer { background:#FF6B6B; padding:22px 56px; text-align:center; border-top:4px solid #E85A5A; }
.creative-footer-text { font-size:8pt; color:#FFFFFF; letter-spacing:0.3px; opacity:0.9; }
</style></head>
<body>
<div class="creative-header">
<table class="creative-hc-table">
    <tr>
        <td class="creative-hc-left">'.($logoHtml ? '<div style="margin-bottom:8px;filter:brightness(0) invert(1);">'.$logoHtml.'</div>' : '').'
            <div class="creative-hc-company">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="creative-hc-contact">'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_phone']).'</div>
        </td>
        <td class="creative-hc-right">
            <div class="creative-hc-label">Quotation</div>
            <div class="creative-hc-number">#'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-bottom:10px;">'.$statusBadge.'</div>' : '').'
            <div class="creative-hc-balance">
                <div class="creative-hc-blabel">Total Amount</div>
                <div class="creative-hc-bamt">'.fmt($calculatedTotal).'</div>
            </div>
        </td>
    </tr>
</table>
</div>
<div class="creative-body">
<table class="creative-meta-table">
    <tr>
        <td class="creative-meta-left">
            <div class="creative-sec-label">Client</div>
            <div class="creative-client-card">
                <div class="creative-client-name">'.htmlspecialchars($quotation['client_name']).'</div>
                <div class="creative-client-detail">'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'<br>'.htmlspecialchars($quotation['client_phone']).'</div>
            </div>
        </td>
        <td class="creative-meta-right">
            <div class="creative-sec-label">Quotation Details</div>
            <table class="creative-info-table">
                <tr><td class="creative-info-label">Date</td><td class="creative-info-value">'.date('F d, Y',strtotime($quotation['quotation_date'])).'</td></tr>
                <tr><td class="creative-info-label">Valid Until</td><td class="creative-info-value">'.date('F d, Y',strtotime($quotation['expiry_date'])).'</td></tr>
                <tr><td class="creative-info-label">Terms</td><td class="creative-info-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</td></tr>
                <tr><td class="creative-info-label">Currency</td><td class="creative-info-value">'.htmlspecialchars($quotation['currency']).'</td></tr>
            </table>
        </td>
    </tr>
</table>
<table class="creative-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>
<div class="creative-totals-wrap">
<table class="creative-totals-table">
    <tr class="creative-summary-row"><td class="creative-summary-label">Subtotal</td><td class="creative-summary-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['creative-summary-row', 'creative-summary-label', 'creative-summary-value', 'creative-discount-val'], $taxHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['creative-summary-row', 'creative-summary-label', 'creative-summary-value', 'creative-discount-val'], $discountHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value'], ['creative-summary-row', 'creative-summary-label', 'creative-summary-value'], $shippingHtml).'
    <tr class="creative-totals-divider"><td class="creative-total-label">Total</td><td class="creative-total-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>
'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['creative-notes-section', 'creative-notes-label', 'creative-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['creative-terms-section', 'creative-terms-label', 'creative-terms-text'], $termsHtml).'
</div>
<div class="creative-footer">
    <div class="creative-footer-text">Thank you for considering our quotation. &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_email']).'</div>
</div>
</body></html>';
break;

// ═══════════════════════════════════════════════════════
// TEMPLATE: AFRICAN (Warm earth tones)
// ═══════════════════════════════════════════════════════
case 'african':
$html = '<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Quotation '.htmlspecialchars($quotation['quotation_number']).'</title>
<style>
@page { margin: 0; }
body { margin:0; padding:0; background:#fff; font-family:"DejaVu Sans",sans-serif; color:#2C1810; }
.african-header { background:#D4A574; padding:44px 56px 36px; border-bottom:4px solid #C38D5A; }
.african-ha-table { width:100%; border-collapse:collapse; }
.african-ha-left  { width:58%; vertical-align:top; }
.african-ha-right { width:42%; vertical-align:top; text-align:right; }
.african-ha-company { font-size:18pt; font-weight:800; color:#2C1810; letter-spacing:-0.3px; margin-bottom:6px; }
.african-ha-contact { font-size:8.5pt; color:#2C1810; line-height:1.65; opacity:0.8; }
.african-ha-label { font-size:8pt; text-transform:uppercase; letter-spacing:4px; color:#2C1810; font-weight:700; margin-bottom:8px; opacity:0.6; }
.african-ha-number { font-size:18pt; font-weight:800; color:#2C1810; letter-spacing:-0.8px; margin-bottom:6px; }
.african-ha-balance { display:inline-block; padding:14px 20px; background:rgba(255,255,255,0.3); border-radius:12px; text-align:right; border:2px solid rgba(255,255,255,0.4); }
.african-ha-blabel { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#2C1810; font-weight:700; margin-bottom:4px; opacity:0.7; }
.african-ha-bamt { font-size:18pt; font-weight:800; color:#2C1810; letter-spacing:-0.5px; }
.african-body { padding:36px 56px 48px; }
.african-meta-table { width:100%; border-collapse:collapse; margin-bottom:32px; }
.african-meta-left  { width:50%; vertical-align:top; padding-right:28px; }
.african-meta-right { width:50%; vertical-align:top; }
.african-sec-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:10px; }
.african-client-card { background:#FDF6F0; border:1px solid #E8D5C0; border-radius:12px; padding:20px 22px; }
.african-client-name { font-size:12pt; font-weight:700; color:#2C1810; margin-bottom:5px; }
.african-client-detail { font-size:9pt; color:#64748B; line-height:1.7; }
.african-info-table { width:100%; border-collapse:collapse; }
.african-info-table tr { border-bottom:1px solid #F1F5F9; }
.african-info-table tr:last-child { border-bottom:none; }
.african-info-table td { padding:9px 0; }
.african-info-table td:last-child { text-align:right; }
.african-info-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:1.5px; color:#94A3B8; font-weight:700; }
.african-info-value { font-size:9.5pt; font-weight:600; color:#2C1810; }
.african-items-table { width:100%; border-collapse:collapse; margin-bottom:28px; border-radius:12px; overflow:hidden; table-layout:fixed; }
.african-items-table thead th { background:#D4A574; color:#2C1810; padding:10px 10px; font-size:7pt; text-transform:uppercase; letter-spacing:1.5px; font-weight:700; text-align:left; border-bottom:3px solid #C38D5A; vertical-align:middle; }
.african-items-table thead th:nth-child(1) { width:38%; }
.african-items-table thead th:nth-child(2) { width:12%; text-align:center; }
.african-items-table thead th:nth-child(3) { width:18%; text-align:right; }
.african-items-table thead th:nth-child(4) { width:12%; text-align:center; }
.african-items-table thead th:nth-child(5) { width:20%; text-align:right; }
.african-items-table .item-row { page-break-inside:avoid; }
.african-items-table .item-row td { padding:10px 10px; border-bottom:1px solid #F1F5F9; font-size:9pt; color:#334155; vertical-align:top; }
.african-items-table .item-row:nth-child(even) { background:#FDF8F4; }
.african-items-table .item-desc .item-desc-text { font-weight:600; color:#2C1810; display:block; font-size:9pt; }
.african-items-table .item-desc .item-details { display:block; font-size:7.5pt; color:#94A3B8; margin-top:2px; line-height:1.4; }
.african-items-table .item-qty   { text-align:center; vertical-align:top; }
.african-items-table .item-price { text-align:right; vertical-align:top; }
.african-items-table .item-tax   { text-align:center; color:#94A3B8; font-size:8pt; vertical-align:top; }
.african-items-table .item-total { text-align:right; font-weight:700; color:#2C1810; vertical-align:top; }
.african-totals-wrap { width:300px; margin-left:auto; }
.african-totals-table { width:100%; border-collapse:collapse; }
.african-summary-row td { padding:6px 0; font-size:10.5pt; }
.african-summary-label { color:#64748B; }
.african-summary-value { text-align:right; font-weight:600; color:#2C1810; }
.african-discount-val { color:#DC2626; }
.african-totals-divider td { border-top:2px solid #D4A574; padding-top:12px; }
.african-total-label { font-size:12pt; font-weight:700; color:#2C1810; }
.african-total-value { font-size:12pt; font-weight:800; color:#C38D5A; text-align:right; }
.african-notes-section, .african-terms-section { margin-top:20px; padding:16px 20px; background:#FDF6F0; border:1px solid #E8D5C0; border-radius:10px; }
.african-notes-label, .african-terms-label { font-size:7.5pt; text-transform:uppercase; letter-spacing:2px; color:#94A3B8; font-weight:700; margin-bottom:6px; }
.african-notes-text, .african-terms-text { font-size:9.5pt; color:#475569; line-height:1.7; }
.african-terms-section { border-left:3px solid #D4A574; }
.african-footer { background:#D4A574; padding:22px 56px; text-align:center; border-top:4px solid #C38D5A; }
.african-footer-text { font-size:8pt; color:#2C1810; letter-spacing:0.3px; opacity:0.8; }
</style></head>
<body>
<div class="african-header">
<table class="african-ha-table">
    <tr>
        <td class="african-ha-left">'.($logoHtml ? '<div style="margin-bottom:8px;">'.$logoHtml.'</div>' : '').'
            <div class="african-ha-company">'.htmlspecialchars($quotation['company_name']).'</div>
            <div class="african-ha-contact">'.nl2br(htmlspecialchars($quotation['company_address'])).'<br>'.htmlspecialchars($quotation['company_email']).' &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_phone']).'</div>
        </td>
        <td class="african-ha-right">
            <div class="african-ha-label">Quotation</div>
            <div class="african-ha-number">#'.htmlspecialchars($quotation['quotation_number']).'</div>
            '.($showStatus ? '<div style="margin-bottom:10px;">'.$statusBadge.'</div>' : '').'
            <div class="african-ha-balance">
                <div class="african-ha-blabel">Total Amount</div>
                <div class="african-ha-bamt">'.fmt($calculatedTotal).'</div>
            </div>
        </td>
    </tr>
</table>
</div>
<div class="african-body">
<table class="african-meta-table">
    <tr>
        <td class="african-meta-left">
            <div class="african-sec-label">Client</div>
            <div class="african-client-card">
                <div class="african-client-name">'.htmlspecialchars($quotation['client_name']).'</div>
                <div class="african-client-detail">'.nl2br(htmlspecialchars($quotation['client_address'])).'<br>'.htmlspecialchars($quotation['client_email']).'<br>'.htmlspecialchars($quotation['client_phone']).'</div>
            </div>
        </td>
        <td class="african-meta-right">
            <div class="african-sec-label">Quotation Details</div>
            <table class="african-info-table">
                <tr><td class="african-info-label">Date</td><td class="african-info-value">'.date('F d, Y',strtotime($quotation['quotation_date'])).'</td></tr>
                <tr><td class="african-info-label">Valid Until</td><td class="african-info-value">'.date('F d, Y',strtotime($quotation['expiry_date'])).'</td></tr>
                <tr><td class="african-info-label">Terms</td><td class="african-info-value">'.htmlspecialchars($quotation['payment_terms'] ?? 'Net 15').'</td></tr>
                <tr><td class="african-info-label">Currency</td><td class="african-info-value">'.htmlspecialchars($quotation['currency']).'</td></tr>
            </table>
        </td>
    </tr>
</table>
<table class="african-items-table">
    <thead><tr><th>Description</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:center;">Tax</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>'.$itemsHtml.'</tbody>
</table>
<div class="african-totals-wrap">
<table class="african-totals-table">
    <tr class="african-summary-row"><td class="african-summary-label">Subtotal</td><td class="african-summary-value">'.fmt($quotation['subtotal']).'</td></tr>
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['african-summary-row', 'african-summary-label', 'african-summary-value', 'african-discount-val'], $taxHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value', 'discount-val'], ['african-summary-row', 'african-summary-label', 'african-summary-value', 'african-discount-val'], $discountHtml).'
    '.str_replace(['summary-row', 'summary-label', 'summary-value'], ['african-summary-row', 'african-summary-label', 'african-summary-value'], $shippingHtml).'
    <tr class="african-totals-divider"><td class="african-total-label">Total</td><td class="african-total-value">'.fmt($quotation['total_amount']).'</td></tr>
</table>
</div>
'.str_replace(['notes-section', 'notes-label', 'notes-text'], ['african-notes-section', 'african-notes-label', 'african-notes-text'], $notesHtml).'
'.str_replace(['terms-section', 'terms-label', 'terms-text'], ['african-terms-section', 'african-terms-label', 'african-terms-text'], $termsHtml).'
</div>
<div class="african-footer">
    <div class="african-footer-text">Asante sana — Thank you for considering our quotation. &nbsp;&middot;&nbsp; '.htmlspecialchars($quotation['company_email']).'</div>
</div>
</body></html>';
break;

default:
    $html = '<h2>Unknown Template</h2>';
}

// ─── DOMPDF RENDER ───
$dompdfPath = null;
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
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

$filename = 'Quotation_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $quotation['quotation_number']) . '.pdf';

if (!empty($returnPdfBinary)) {
    return [
        'binary'    => $dompdf->output(),
        'filename'  => $filename,
        'quotation' => $quotation
    ];
}

header('Content-Type: application/pdf');

$isView = (isset($_GET['view']) && ($_GET['view'] === 'true' || $_GET['view'] == '1'))
       || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/view-quotation/') !== false);

if ($isView) {
    $dompdf->stream($filename, ['Attachment' => false]);
} else {
    $dompdf->stream($filename, ['Attachment' => true]);
}
exit;
