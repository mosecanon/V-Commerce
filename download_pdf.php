<?php
/**
 * V-Commerce Universal PDF Generator & Downloader
 * Supports UUID clean routes and numeric ID queries
 */

require_once __DIR__ . '/inc/dbconn.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rawParam = trim($_GET['uuid'] ?? ($_GET['id'] ?? ($_GET['params'][0] ?? '')));
$type     = $_GET['type'] ?? ((strpos($_SERVER['REQUEST_URI'] ?? '', 'quote') !== false) ? 'quote' : 'invoice');
$template = $_GET['template'] ?? null;
$viewOnly = isset($_GET['view']) && ($_GET['view'] == '1' || $_GET['view'] === 'true');

if (empty($rawParam)) {
    die("<h3>Invalid Document Reference.</h3>");
}

$_GET['id'] = $rawParam;
$_GET['uuid'] = $rawParam;
if (!empty($template)) {
    $_GET['template'] = $template;
}
if ($viewOnly) {
    $_GET['view'] = '1';
}

if ($type === 'quote' || $type === 'quotation') {
    require __DIR__ . '/templates/quotation_pdf.php';
    exit;
}

if ($type === 'invoice') {
    require __DIR__ . '/templates/invoice_pdf.php';
    exit;
}
