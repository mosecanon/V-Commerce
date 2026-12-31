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

// Load project-root .env (DB_HOST, DB_NAME, DB_USER, DB_PASS, ...) BEFORE
// reading any getenv() below, otherwise .env values never reach the DB
// connection (inc/env.php was previously only loaded later, via functions.php).
if (file_exists(__DIR__ . '/env.php')) {
    require_once __DIR__ . '/env.php';
    if (class_exists('Environment')) {
        Environment::load();
    }
}

// Never print PHP warnings/notices into responses on the live site: they
// corrupt JSON APIs (login failed with a generic "Something went wrong"
// because open_basedir warnings were prepended to the JSON body).
$__host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$__isLocalHost = $__host === '' || strpos($__host, 'localhost') !== false || strpos($__host, '127.0.0.1') === 0;
if (getenv('APP_ENV') === 'production' || !$__isLocalHost) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
unset($__host, $__isLocalHost);

// Helper to read env via Environment class (works even when putenv is disabled)
if (class_exists('Environment')) {
    $env_get = function($key, $default = '') {
        $val = Environment::get($key);
        return $val !== null ? $val : $default;
    };
} else {
    $env_get = function($key, $default = '') {
        return getenv($key) !== false ? getenv($key) : $default;
    };
}

$db_host = $env_get('DB_HOST', '127.0.0.1');
$db_port = 3306;
$port_val = $env_get('DB_PORT');
if ($port_val !== '') {
    $db_port = (int)$port_val;
} elseif (@file_exists(__DIR__ . '/../../runtime/db_port.txt')) {
    $db_port = (int)trim(@file_get_contents(__DIR__ . '/../../runtime/db_port.txt'));
} elseif (file_exists(__DIR__ . '/../runtime/db_port.txt')) {
    $db_port = (int)trim(file_get_contents(__DIR__ . '/../runtime/db_port.txt'));
} elseif (@file_exists(__DIR__ . '/../../desktop/bundle/runtime/db_port.txt')) {
    $db_port = (int)trim(@file_get_contents(__DIR__ . '/../../desktop/bundle/runtime/db_port.txt'));
}

$db_name = $env_get('DB_NAME', 'v-commerce');
$db_user = $env_get('DB_USER', 'root');
$db_pass = $env_get('DB_PASS', '');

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

/* ------------------------------------------------------------------ */
/* Tenant suspension guard                                              */
/* When a Super Admin suspends a business (tenants.status='suspended') */
/* every already-logged-in user of that tenant is kicked out on their  */
/* next request, until the suspension is lifted. Super Admins are      */
/* exempt. Web pages redirect to login (?suspended=1); APIs/AJAX get  */
/* a 401 JSON error. Fails open on any guard error (never lock out     */
/* everyone because of a guard bug).                                   */
/* ------------------------------------------------------------------ */
try {
    $guardUid    = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
    $guardTenant = (int)($_SESSION['tenant_id'] ?? 0);
    $guardScript = basename((string)($_SERVER['PHP_SELF'] ?? $_SERVER['SCRIPT_FILENAME'] ?? ''));
    $guardExempt = ['login.php', 'signin.php', 'logout.php', 'verify.php', 'verify-otp.php', 'forgot-password.php', 'signup.php', 'google-auth.php', 'track-shipment.php', 'mpesa-callback.php', 'daraja-callback.php'];
    $guardUri = str_replace('\\', '/', (string)($_SERVER['REQUEST_URI'] ?? ''));
    $guardIsGhost = !empty($_SESSION['orig_superadmin_uid']);
    $guardIsPlatformPath = (bool)preg_match('#/(?:super-admin|api/super-admin)(?:/|$|\?)#', $guardUri);
    $guardIsSuper = ($guardUid === -1)
        || $guardIsGhost
        || (function_exists('isSuperAdmin') && isSuperAdmin());
    // Tenant pages: even a platform-capable user is logged out of the
    // suspended tenant. Exceptions are only intentional Ghost Mode
    // troubleshooting and the Super Admin panel/API (used to lift it).
    $guardSuperExempt = $guardIsGhost || ($guardIsPlatformPath && $guardIsSuper);

    if (php_sapi_name() !== 'cli' && $guardUid > 0 && $guardTenant > 0 && !$guardSuperExempt && !in_array($guardScript, $guardExempt, true)) {
        $gStmt = $pdo->prepare("SELECT status, name FROM tenants WHERE id = ? LIMIT 1");
        $gStmt->execute([$guardTenant]);
        $gRow = $gStmt->fetch(PDO::FETCH_ASSOC);
        if ($gRow && ($gRow['status'] ?? '') === 'suspended') {
            $bizName = (string)($gRow['name'] ?? 'This business');
            if ($guardIsSuper) {
                // End only the tenant context for a platform-capable user,
                // preserving their Super Admin identity so they can still
                // reach the panel and lift the suspension.
                $keepKeys = ['uid', 'user_id', 'user_email', 'email', 'user_name', 'name', 'role', 'is_super_admin'];
                $kept = [];
                foreach ($keepKeys as $k) {
                    if (array_key_exists($k, $_SESSION)) $kept[$k] = $_SESSION[$k];
                }
                $_SESSION = $kept;
                $_SESSION['tenant_id'] = 0;
                $_SESSION['is_super_admin'] = true;
                $_SESSION['logged_in'] = false;
                $_SESSION['platform_suspended_tenant_id'] = $guardTenant;
            } else {
                $_SESSION = [];
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
            }
            $guardIsApi = strpos($guardUri, '/api/') !== false
                || strpos($guardUri, '/ajax/') !== false
                || strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
                || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);
            if (!headers_sent()) {
                if ($guardIsApi) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'status' => 'error', 'error_code' => 'account_suspended', 'message' => "This business account ({$bizName}) has been suspended by V-Commerce administration. All users have been logged out until the suspension is lifted. Please contact support@veenafrica.com for assistance."]);
                } else {
                    $loginUrl = function_exists('url') ? url('login') : 'login';
                    header('Location: ' . $loginUrl . '?suspended=1', true, 302);
                }
            }
            exit;
        }
    }
} catch (Throwable $e) {
    // Fail open: suspension enforcement must never break the whole app.
}

/**
 * Get global PDO connection
 * @return PDO
 */
function getPDO() {
    global $pdo;
    return $pdo;
}