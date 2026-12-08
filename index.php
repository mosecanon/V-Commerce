<?php
chdir(__DIR__);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

include_once 'inc/dbconn.php';
include_once 'inc/functions.php';
require_once 'inc/router.php';

// Robust URL resolution: check $_GET['url'], otherwise extract from REQUEST_URI
if (!isset($_GET['url']) || $_GET['url'] === '') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    if ($scriptDir !== '/' && $scriptDir !== '\\' && !empty($scriptDir) && $scriptDir !== '.') {
        if (strpos($reqPath, $scriptDir) === 0) {
            $reqPath = substr($reqPath, strlen($scriptDir));
        }
    }
    $url = trim($reqPath, '/');
    if ($url === '' || $url === 'index.php') {
        $url = '/';
    }
} else {
    $url = $_GET['url'];
}

// Define public routes
$public_routes = ['login', 'signin', 'register', 'signup', 'forgot-password', 'verify', 'verify-otp', 'auth', 'auth/google', 'google-auth', 'track-shipment'];

// Check if current route is public
$is_public = false;
foreach ($public_routes as $route) {
    if ($url === $route || strpos($url, $route . '/') === 0) {
        $is_public = true;
        break;
    }
}

// Redirect to login if not authenticated and not on public route
if (!$is_public) {
    if (!isset($_SESSION['uid']) || empty($_SESSION['uid']) || empty($_SESSION['tenant_id'])) {
        header('Location: login');
        exit();
    }
}

// Dispatch the route
$router->dispatch($url);