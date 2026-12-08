<?php
require_once __DIR__ . '/inc/dbconn.php';
require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/security.php';

global $pdo, $connection;
if (!isset($pdo) || !$pdo) {
    $pdo = function_exists('getPDO') ? getPDO() : null;
}

$action = $_GET['action'] ?? '';
$mode   = $_GET['mode'] ?? 'login';

// Auto-detect action if using clean URLs like /auth/google/callback
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (strpos($uri, 'auth/google/callback') !== false) {
    $action = 'callback';
} elseif (strpos($uri, 'auth/google/signup') !== false) {
    $mode = 'signup';
}

$googleClientId     = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : (getenv('GOOGLE_CLIENT_ID') ?: '');
$googleClientSecret = defined('GOOGLE_CLIENT_SECRET') ? GOOGLE_CLIENT_SECRET : (getenv('GOOGLE_CLIENT_SECRET') ?: '');
$googleRedirectUri  = defined('GOOGLE_REDIRECT_URI') ? GOOGLE_REDIRECT_URI : (getenv('GOOGLE_REDIRECT_URI') ?: url('auth/google/callback'));

// Helper to log user in safely
function loginGoogleUser($pdo, $user) {
    if (!$pdo && function_exists('getPDO')) {
        $pdo = getPDO();
    }
    $_SESSION['uid']          = (int)$user['id'];
    $_SESSION['user_id']      = (int)$user['id'];
    $_SESSION['tenant_id']    = (int)$user['tenant_id'];
    $_SESSION['user_email']   = $user['email'];
    $_SESSION['user_name']    = $user['name'];
    $_SESSION['role']         = $user['role'];
    $_SESSION['logged_in']    = true;
    $_SESSION['location_id']  = $user['location_id'] ?? null;

    // Load tenant info (currency, name, etc.)
    try {
        $tStmt = $pdo->prepare("SELECT name, currency, currency_symbol FROM tenants WHERE id = ? LIMIT 1");
        $tStmt->execute([$user['tenant_id']]);
        $tData = $tStmt->fetch(PDO::FETCH_ASSOC);
        if ($tData) {
            $_SESSION['tenant_name']     = $tData['name'];
            $_SESSION['currency']        = $tData['currency'] ?: 'KES';
            $_SESSION['currency_symbol'] = $tData['currency_symbol'] ?: 'KSh';
        }
    } catch (Exception $e) {}

    // Resolve branch
    try {
        $prefStmt = $pdo->prepare("SELECT last_branch_id FROM user_preferences WHERE user_id = ?");
        $prefStmt->execute([$user['id']]);
        $branchPref = $prefStmt->fetch(PDO::FETCH_ASSOC);

        if ($branchPref && !empty($branchPref['last_branch_id'])) {
            $_SESSION['branch_id'] = $branchPref['last_branch_id'];
        } else {
            $branchStmt = $pdo->prepare("SELECT id FROM branches WHERE tenant_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
            $branchStmt->execute([$user['tenant_id']]);
            $defaultBranch = $branchStmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['branch_id'] = $defaultBranch['id'] ?? null;
        }
    } catch (Exception $e) {
        try {
            $lStmt = $pdo->prepare("SELECT id FROM locations WHERE tenant_id = ? AND status = 1 ORDER BY id ASC LIMIT 1");
            $lStmt->execute([$user['tenant_id']]);
            $_SESSION['branch_id'] = $lStmt->fetchColumn() ?: null;
        } catch (Exception $e2) {}
    }

    // Update last login and audit trail
    recordSuccessfulLogin($pdo, $user['email'], $user);

    header('Location: ' . url('dashboard'));
    exit;
}

// Authenticate Google user: check users table -> check tenants table -> fallback to signup
function handleGoogleAuthentication($pdo, $email, $name) {
    if (!$pdo && function_exists('getPDO')) {
        $pdo = getPDO();
    }

    // 1. Check if user already exists in users table
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([$email]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $validTenant = null;
        if (!empty($existing['tenant_id'])) {
            $tCheck = $pdo->prepare("SELECT * FROM tenants WHERE id = ? AND (status IS NULL OR status != 'deleted') LIMIT 1");
            $tCheck->execute([$existing['tenant_id']]);
            $validTenant = $tCheck->fetch(PDO::FETCH_ASSOC);
        }

        // If not valid by tenant_id, check if user's email has a company in tenants table
        if (!$validTenant) {
            $tEmailCheck = $pdo->prepare("SELECT * FROM tenants WHERE email = ? AND (status IS NULL OR status != 'deleted') ORDER BY id ASC LIMIT 1");
            $tEmailCheck->execute([$email]);
            $validTenant = $tEmailCheck->fetch(PDO::FETCH_ASSOC);

            if ($validTenant) {
                // Auto-link existing user to this valid company
                $upd = $pdo->prepare("UPDATE users SET tenant_id = ? WHERE id = ?");
                $upd->execute([$validTenant['id'], $existing['id']]);
                $existing['tenant_id'] = $validTenant['id'];
            }
        }

        if ($validTenant) {
            loginGoogleUser($pdo, $existing);
        } else {
            // User exists, but NO valid tenant/company is linked!
            // Direct them smoothly to complete registering their company via Google
            $_SESSION['google_onboard']   = true;
            $_SESSION['pending_email']    = $email;
            $_SESSION['pending_name']     = !empty($name) ? $name : ($existing['name'] ?? '');
            $_SESSION['existing_user_id'] = (int)$existing['id'];

            header('Location: ' . url('signup') . '?via=google&no_company=1&email=' . urlencode($email) . '&name=' . urlencode($existing['name'] ?? $name));
            exit;
        }
    }

    // 2. Check whether email belongs to a registered company in tenants table
    $tStmt = $pdo->prepare("SELECT * FROM tenants WHERE email = ? AND (status IS NULL OR status != 'deleted') ORDER BY id ASC LIMIT 1");
    $tStmt->execute([$email]);
    $existingTenant = $tStmt->fetch(PDO::FETCH_ASSOC);

    if ($existingTenant) {
        $tenantId = (int)$existingTenant['id'];
        $adminName = !empty($name) ? $name : ($existingTenant['name'] ?? 'Account Owner');
        $passwordHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $username = explode('@', $email)[0];

        // Ensure username uniqueness
        $uStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $uStmt->execute([$username]);
        if ((int)$uStmt->fetchColumn() > 0) {
            $username = $username . '_' . rand(100, 999);
        }

        // Check if tenant has an 'owner' or 'admin' role in roles table
        $roleId = 'owner';
        try {
            $rStmt = $pdo->prepare("SELECT id FROM roles WHERE tenant_id = ? AND (name = 'owner' OR name = 'Owner' OR name = 'admin' OR name = 'Admin') ORDER BY id ASC LIMIT 1");
            $rStmt->execute([$tenantId]);
            $foundRole = $rStmt->fetchColumn();
            if ($foundRole) {
                $roleId = $foundRole;
            } else {
                $rIns = $pdo->prepare("INSERT INTO roles (tenant_id, name, status, created_at) VALUES (?, 'owner', 'active', NOW())");
                $rIns->execute([$tenantId]);
                $roleId = $pdo->lastInsertId();

                try {
                    $pStmt = $pdo->query("SELECT id FROM permissions");
                    $permissions = $pStmt->fetchAll(PDO::FETCH_COLUMN);
                    if (!empty($permissions)) {
                        $rpIns = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at) VALUES (?, ?, ?, 1, NOW())");
                        foreach ($permissions as $permId) {
                            $rpIns->execute([$roleId, $permId, $tenantId]);
                        }
                    }
                } catch (Exception $pe) {}
            }
        } catch (Exception $re) {}

        // Resolve location
        $locId = null;
        try {
            $lStmt = $pdo->prepare("SELECT id FROM locations WHERE tenant_id = ? AND status = 1 ORDER BY id ASC LIMIT 1");
            $lStmt->execute([$tenantId]);
            $locId = $lStmt->fetchColumn() ?: null;
        } catch (Exception $le) {}

        // Insert new user record for this company
        $insUser = $pdo->prepare("
            INSERT INTO users (tenant_id, location_id, name, username, email, password, role, status, is_email_verified, two_factor_enabled, created_at, last_login_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, 0, NOW(), NOW())
        ");
        $insUser->execute([
            $tenantId,
            $locId,
            $adminName,
            $username,
            $email,
            $passwordHash,
            $roleId
        ]);
        $newUserId = (int)$pdo->lastInsertId();

        $fetchNew = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $fetchNew->execute([$newUserId]);
        $newUser = $fetchNew->fetch(PDO::FETCH_ASSOC);

        loginGoogleUser($pdo, $newUser);
    }

    // 3. User is neither in users nor tenants: redirect to streamlined onboarding
    $_SESSION['google_onboard'] = true;
    $_SESSION['pending_email']  = $email;
    $_SESSION['pending_name']   = $name;
    header('Location: ' . url('signup') . '?via=google&email=' . urlencode($email) . '&name=' . urlencode($name));
    exit;
}

// 1. Handle Google OAuth 2.0 Callback
if ($action === 'callback' || isset($_GET['code'])) {
    $code  = $_GET['code'] ?? '';
    $state = $_GET['state'] ?? '';

    if (empty($code)) {
        header('Location: ' . url('login') . '?error=google_auth_cancelled');
        exit;
    }

    if (empty($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $state)) {
        header('Location: ' . url('login') . '?error=oauth_state_invalid');
        exit;
    }
    unset($_SESSION['google_oauth_state']);

    // Exchange authorization code for tokens
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'code'          => $code,
        'client_id'     => $googleClientId,
        'client_secret' => $googleClientSecret,
        'redirect_uri'  => $googleRedirectUri,
        'grant_type'    => 'authorization_code'
    ]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $res = curl_exec($ch);
    $curlErr = curl_error($ch);
    curl_close($ch);

    $tokenData = json_decode($res, true);
    if (empty($tokenData['access_token'])) {
        header('Location: ' . url('login') . '?error=' . urlencode($tokenData['error_description'] ?? 'Token exchange failed'));
        exit;
    }

    // Fetch verified profile from Google OpenID userinfo
    $ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenData['access_token']]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $userRes = curl_exec($ch);
    curl_close($ch);

    $googleUser = json_decode($userRes, true);
    $email = strtolower(trim($googleUser['email'] ?? ''));
    $name  = trim($googleUser['name'] ?? 'Google User');

    if (empty($email)) {
        header('Location: ' . url('login') . '?error=no_email_provided');
        exit;
    }

    // Execute authentication / auto-provisioning
    handleGoogleAuthentication($pdo, $email, $name);
}

// 2. Direct Redirect to Google OAuth Consent Screen
if (!empty($googleClientId) ) {
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $params = http_build_query([
        'client_id'     => $googleClientId,
        'redirect_uri'  => $googleRedirectUri,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account' // Forces Google to check browser session & show accounts or email/pass prompt
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    exit;
}

// 3. Handle Local Development Test Simulation (Does NOT expose database users)
// dev_simulate removed for security
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Sign-In Configuration - V-Commerce</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/plugins/tabler-icons/tabler-icons.css">
    <style>
        body {
            background: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 24px;
        }
        .config-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            max-width: 540px;
            width: 100%;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            text-align: left;
        }
        .code-box {
            background: #0f172a;
            color: #38bdf8;
            padding: 14px 18px;
            border-radius: 10px;
            font-family: Consolas, monospace;
            font-size: 0.85rem;
            word-break: break-all;
            margin: 12px 0;
        }
        .btn-google-action {
            background: #1a73e8;
            color: white;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 10px;
            border: none;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s;
        }
        .btn-google-action:hover {
            background: #1557b0;
            color: white;
        }
    </style>
</head>
<body>

<div class="config-card">
    <div class="text-center mb-4">
        <svg width="48" height="48" viewBox="0 0 24 24">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
        </svg>
        <h4 class="fw-bold mt-3 mb-1">Google OAuth Setup</h4>
        <p class="text-muted small">To enable one-click Google Sign-In with browser session detection</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2 small mb-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="alert alert-info py-2 px-3 small mb-3" style="border-radius: 8px;">
        <strong>How it works:</strong> Once configured, Google checks if the user is already logged in to Google in their browser (or prompts for their Google credentials), with zero user data exposure.
    </div>

    <div class="mb-3">
        <label class="form-label small fw-bold text-dark">Add to <code>inc/config.php</code>:</label>
        <div class="code-box">
define('GOOGLE_CLIENT_ID', 'your-id.apps.googleusercontent.com');<br>
define('GOOGLE_CLIENT_SECRET', 'your-secret');<br>
define('GOOGLE_REDIRECT_URI', '<?= htmlspecialchars($googleRedirectUri) ?>');
        </div>
    </div>

    <hr class="my-4">

    <div class="text-muted small mb-2 fw-bold text-uppercase">Local Developer Test Mode</div>
    <form method="POST" action="<?= url('auth/google') ?>?action=dev_simulate">
        <div class="mb-3">
            <label class="form-label small text-muted">Enter any Google email to simulate:</label>
            <input type="email" name="email" class="form-control form-control-sm" placeholder="user@gmail.com" required>
        </div>
        <button type="submit" class="btn btn-outline-primary btn-sm w-100">
            Simulate Google Sign-In
        </button>
    </form>

    <div class="mt-4 pt-2 text-center border-top">
        <a href="<?= url('login') ?>" class="text-decoration-none small text-muted">← Back to Login</a>
    </div>
</div>

</body>
</html>
