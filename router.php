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

// 1b. Clean Super-Admin URLs (no .php): /super-admin/tenants -> super-admin/tenants.php
// Serve the page directly (like Apache serves real files), with SCRIPT_NAME
// set so the panel's active-nav detection works.
if (preg_match('#^/super-admin(?:/([a-z0-9-]+))?/?$#i', $uri, $m)) {
    $page = !empty($m[1]) ? $m[1] : 'index';
    $target = __DIR__ . '/super-admin/' . $page . '.php';
    if (is_file($target)) {
        $_SERVER['SCRIPT_NAME'] = '/super-admin/' . $page . '.php';
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        require $target;
        return true;
    }
}

// 2. Set $_GET['url'] so existing route handlers and index.php receive it seamlessly
$cleanUri = trim($uri, '/');
if ($cleanUri === '' || $cleanUri === 'index.php') {
    $_GET['url'] = '/';
} else {
    $_GET['url'] = $cleanUri;
}

require __DIR__ . '/index.php';
