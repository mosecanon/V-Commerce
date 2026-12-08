<?php
// ======================================================================
// V-COMMERCE BUILT-IN SERVER ROUTER
// Maps all virtual routes (/login, /dashboard, etc.) to index.php
// while allowing physical static files (.css, .js, .png, etc.) and
// direct PHP scripts (.php) to be served normally by PHP CLI server.
// ======================================================================

chdir(__DIR__);
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$filePath = __DIR__ . $uri;

// 1. If it's a physical file and not a directory, let PHP serve it directly
if ($uri !== '/' && file_exists($filePath) && !is_dir($filePath)) {
    return false;
}

// 2. Set $_GET['url'] so existing route handlers and index.php receive it seamlessly
$cleanUri = trim($uri, '/');
if ($cleanUri === '' || $cleanUri === 'index.php') {
    $_GET['url'] = '/';
} else {
    $_GET['url'] = $cleanUri;
}

require __DIR__ . '/index.php';
