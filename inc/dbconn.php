<?php
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        @session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    session_start();
}
//session_unset();
//session_destroy();

//require "../vendor/autoload.php"; // PHPMailer
$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = 3306;
if (getenv('DB_PORT')) {
    $db_port = (int)getenv('DB_PORT');
} elseif (file_exists(__DIR__ . '/../../runtime/db_port.txt')) {
    $db_port = (int)trim(file_get_contents(__DIR__ . '/../../runtime/db_port.txt'));
} elseif (file_exists(__DIR__ . '/../runtime/db_port.txt')) {
    $db_port = (int)trim(file_get_contents(__DIR__ . '/../runtime/db_port.txt'));
} elseif (file_exists(__DIR__ . '/../../desktop/bundle/runtime/db_port.txt')) {
    $db_port = (int)trim(file_get_contents(__DIR__ . '/../../desktop/bundle/runtime/db_port.txt'));
}

$db_name = getenv('DB_NAME') ?: 'v-commerce';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

// Suppress uncaught mysqli exception in PHP 8.1+ for smooth auto-retry
if (function_exists('mysqli_report')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

// Resilient connection with auto-retry
$connection = null;
$maxRetries = 10;
for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
    try {
        $connection = @new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
        if ($connection && !$connection->connect_error) {
            break;
        }
    } catch (Throwable $t) { }

    if ($attempt < $maxRetries) {
        usleep(500000); // 500ms retry backoff
    }
}

include_once __DIR__ . '/config.php';
include_once __DIR__ . '/helpers.php';
include_once __DIR__ . '/functions.php';
include_once __DIR__ . '/cache.php';
include_once __DIR__ . '/EntitlementService.php';

// Global PDO variable
global $pdo;

// connect PDO with auto-retry
$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
$lastError = null;

for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
    try {
        $pdo = new PDO($dsn, $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if (class_exists('EntitlementService')) {
            EntitlementService::setPDO($pdo);
        }
        @include_once __DIR__ . '/schema_sync.php';
        $lastError = null;
        break;
    } catch (Exception $e) {
        $lastError = $e->getMessage();
        if ($attempt < $maxRetries) {
            usleep(500000);
        }
    }
}

if ($pdo === null) {
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "DB connection error: " . $lastError . PHP_EOL);
    } else {
        // Auto-refreshing startup screen
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>V-Commerce 2.0</title><meta http-equiv="refresh" content="3"><style>body{font-family:Segoe UI,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc;} .box{background:#fff;padding:40px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.05);text-align:center;max-width:460px;} h2{color:#1e293b;margin-bottom:10px;} p{color:#64748b;font-size:14px;line-height:1.5;} .btn{display:inline-block;margin-top:15px;padding:10px 24px;background:#1877f2;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;border:none;cursor:pointer;}</style></head><body><div class="box"><div style="font-size:48px;margin-bottom:10px;">⚡</div><h2>V-Commerce 2.0 Starting Up</h2><p>The local offline database is initializing services. This page will automatically refresh in 3 seconds...</p><button class="btn" onclick="location.reload()">Refresh Now</button></div></body></html>';
    }
    exit;
}

/**
 * Get global PDO connection
 * @return PDO
 */
function getPDO() {
    global $pdo;
    return $pdo;
}