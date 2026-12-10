<?php
require_once "inc/dbconn.php";
require_once "inc/config.php";
require_once "inc/functions.php";
require_once "inc/security.php";

$autoloadPath = __DIR__ . "/../vendor/autoload.php";
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

$clientIp = getClientIp();

// 1. IP Rate Limiting Guard (Brute Force Protection)
if (isIpRateLimited($pdo, $clientIp, 15, 900)) {
    echo json_encode([
        "status"  => "error", 
        "message" => "Too many failed login attempts from your IP. Please wait 15 minutes before trying again."
    ]);
    exit;
}

$email    = strtolower(trim($_POST['email'] ?? ''));
$password = trim($_POST['password'] ?? '');

if (empty($email) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "Email and password are required"]);
    exit;
}

// 2. Fetch User Record(s) with Multi-Tenant Support
$selectedTenantId = isset($_POST['tenant_id']) && is_numeric($_POST['tenant_id']) ? (int)$_POST['tenant_id'] : 0;
$user = null;

if ($selectedTenantId > 0) {
    // Specific company requested by user from workspace selector
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([$email, $selectedTenantId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        recordFailedLogin($pdo, $email, null, 'email_not_found');
        echo json_encode(["status" => "error", "message" => "No account was found with this email in the selected company. Please check the email address or choose a different company workspace."]);
        exit;
    }
    if (!password_verify($password, $user['password'])) {
        recordFailedLogin($pdo, $email, $user, 'wrong_password');
        echo json_encode(["status" => "error", "message" => "Incorrect password for this account. Please try again — check Caps Lock, or use Forgot Password if you've forgotten it."]);
        exit;
    }
} else {
    // No specific tenant selected yet: look up all active accounts matching this email
    $stmt = $pdo->prepare("
        SELECT u.*, t.name AS company_name, t.logo AS company_logo, r.name AS role_name 
        FROM users u 
        LEFT JOIN tenants t ON u.tenant_id = t.id 
        LEFT JOIN roles r ON u.role = r.id 
        WHERE u.email = ? AND u.deleted_at IS NULL
        ORDER BY u.id ASC
    ");
    $stmt->execute([$email]);
    $allAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$allAccounts) {
        recordFailedLogin($pdo, $email, null, 'email_not_found');
        echo json_encode(["status" => "error", "message" => "No account was found with this email address. Please check the spelling — or create an account if you're new here."]);
        exit;
    }

    $validAccounts = [];
    $passwordMatchedAny = false;
    foreach ($allAccounts as $acc) {
        if (password_verify($password, $acc['password'])) {
            $passwordMatchedAny = true;
            if (isset($acc['status']) && (string)$acc['status'] === '0') {
                continue; // Skip inactive user account
            }
            $validAccounts[] = $acc;
        }
    }

    if (empty($validAccounts)) {
        if (!$passwordMatchedAny) {
            recordFailedLogin($pdo, $email, $allAccounts[0] ?? null, 'wrong_password');
            echo json_encode(["status" => "error", "message" => "Incorrect password for this account. Please try again — if you've forgotten it, use Forgot Password."]);
        } else {
            recordFailedLogin($pdo, $email, $allAccounts[0] ?? null, 'account_disabled');
            echo json_encode(["status" => "error", "message" => "This account is inactive. Please contact your administrator."]);
        }
        exit;
    }

    if (count($validAccounts) === 1) {
        // Exactly one company matching this email + password
        $user = $validAccounts[0];
    } else {
        // Multiple company workspaces found! Return workspace selection list
        $companies = [];
        foreach ($validAccounts as $acc) {
            $companies[] = [
                'tenant_id'    => (int)$acc['tenant_id'],
                'user_id'      => (int)$acc['id'],
                'company_name' => !empty($acc['company_name']) ? $acc['company_name'] : ('Company #' . $acc['tenant_id']),
                'role_name'    => !empty($acc['role_name']) ? $acc['role_name'] : 'Staff',
                'logo'         => $acc['company_logo'] ?: ''
            ];
        }
        echo json_encode([
            'status'    => 'select_tenant',
            'message'   => 'Multiple company workspaces found for this email.',
            'companies' => $companies
        ]);
        exit;
    }
}

// 3. Check Account Lockout
if ($user) {
    $lock = isAccountLocked($user);
    if ($lock['locked']) {
        echo json_encode(["status" => "error", "message" => $lock['message']]);
        exit;
    }
}

// 4. Check if Account is Active
if (isset($user['status']) && (string)$user['status'] === '0') {
    recordFailedLogin($pdo, $email, $user, 'account_disabled');
    echo json_encode(["status" => "error", "message" => "This account is inactive. Please contact your administrator."]);
    exit;
}

// 6. Verify Tenant Association in Tenants Table
$validTenant = null;
if (!empty($user['tenant_id'])) {
    $tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? AND (status IS NULL OR status != 'deleted') LIMIT 1");
    $tStmt->execute([$user['tenant_id']]);
    $validTenant = $tStmt->fetch(PDO::FETCH_ASSOC);
}

// If tenant_id was invalid or 0, check if this email is registered in tenants table
if (!$validTenant) {
    $tEmailStmt = $pdo->prepare("SELECT * FROM tenants WHERE email = ? AND (status IS NULL OR status != 'deleted') ORDER BY id ASC LIMIT 1");
    $tEmailStmt->execute([$email]);
    $validTenant = $tEmailStmt->fetch(PDO::FETCH_ASSOC);

    if ($validTenant) {
        // Automatically link this user to their company tenant
        $updUser = $pdo->prepare("UPDATE users SET tenant_id = ? WHERE id = ?");
        $updUser->execute([$validTenant['id'], $user['id']]);
        $user['tenant_id'] = $validTenant['id'];
    }
}

// 7. If still no valid tenant: Prompt user to create a new company
if (!$validTenant) {
    $_SESSION['unlinked_user_id'] = $user['id'];
    $_SESSION['unlinked_email']   = $user['email'];
    $_SESSION['unlinked_name']    = $user['name'];

    echo json_encode([
        "status"   => "no_company",
        "message"  => "No company account linked to this account.",
        "prompt"   => "Would you like to create a new company?",
        "redirect" => url('signup') . '?no_company=1&email=' . urlencode($email) . '&name=' . urlencode($user['name'] ?? '')
    ]);
    exit;
}

// 7b. Check if Tenant is Suspended
if ($validTenant && ($validTenant['status'] ?? '') === 'suspended') {
    $superEmails = ['info@veen.africa', 'mosecanon46@gmail.com', 'brucent50@gmail.com', 'support@veen.africa', 'canoncode46@gmail.com', 'sales@veen.africa', 'veenafrica@gmail.com'];
    if (!in_array(strtolower(trim($email)), $superEmails)) {
        echo json_encode([
            "status"  => "error", 
            "message" => "This business account has been suspended by V-Commerce administration. All users have been logged out until the suspension is lifted. Please contact support@veenafrica.com for assistance."
        ]);
        exit;
    }
}

// Helper to establish complete session upon full authentication
function finalizeLoginSession(PDO $pdo, array $user, array $tenant) {
    // Prevent Session Fixation
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    recordSuccessfulLogin($pdo, $user['email'], $user);

    $_SESSION['uid']          = (int)$user['id'];
    $_SESSION['user_id']      = (int)$user['id'];
    $_SESSION['tenant_id']    = (int)$user['tenant_id'];
    $_SESSION['user_email']   = $user['email'];
    $_SESSION['email']        = $user['email'];
    $_SESSION['user_name']    = $user['name'];
    $_SESSION['role']         = $user['role'];
    $_SESSION['location_id']  = $user['location_id'] ?? null;
    $_SESSION['tenant_name']  = $tenant['name'] ?? 'V-Commerce';
    $_SESSION['currency']     = $tenant['currency'] ?: 'KES';
    $_SESSION['currency_symbol'] = $tenant['currency_symbol'] ?: 'KSh';
    $_SESSION['logged_in']    = true;

    // Resolve branch
    try {
        $prefStmt = $pdo->prepare("SELECT last_branch_id FROM user_preferences WHERE user_id = ?");
        $prefStmt->execute([$user['id']]);
        $branchPref = $prefStmt->fetch(PDO::FETCH_ASSOC);

        if ($branchPref && !empty($branchPref['last_branch_id'])) {
            $_SESSION['branch_id'] = (int)$branchPref['last_branch_id'];
        } else {
            $branchStmt = $pdo->prepare("SELECT id FROM branches WHERE tenant_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
            $branchStmt->execute([$user['tenant_id']]);
            $defaultBranch = $branchStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($defaultBranch['id'])) {
                $_SESSION['branch_id'] = (int)$defaultBranch['id'];
            } else {
                $locStmt = $pdo->prepare("SELECT id FROM locations WHERE tenant_id = ? AND status = 1 ORDER BY id ASC LIMIT 1");
                $locStmt->execute([$user['tenant_id']]);
                $_SESSION['branch_id'] = $locStmt->fetchColumn() ?: null;
            }
        }
    } catch (Exception $e) {}
}

// 8. Two-Factor Authentication Check for Privileged Roles
$requires2FA = in_array($user['role'], ['admin', 'owner']) || !empty($user['two_factor_enabled']);

if ($requires2FA && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    $code = str_pad(strval(random_int(100000, 999999)), 6, '0', STR_PAD_LEFT);

    // Securely set pending 2FA state WITHOUT logging the user in yet
    $_SESSION['2fa_pending_uid']       = (int)$user['id'];
    $_SESSION['2fa_pending_tenant_id'] = (int)$user['tenant_id'];
    $_SESSION['2fa_code']              = $code;
    $_SESSION['2fa_expires']           = time() + 600; // 10 minutes
    $_SESSION['2fa_attempts']          = 0;
    $_SESSION['2fa_user_email']        = $user['email'];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : (getenv('SMTP_HOST') ?: 'veen.africa');
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('SMTP_USER') ? SMTP_USER : (getenv('SMTP_USER') ?: '');
        $mail->Password   = defined('SMTP_PASS') ? SMTP_PASS : (getenv('SMTP_PASS') ?: '');
        $mail->SMTPSecure = defined('SMTP_SECURE') ? SMTP_SECURE : (getenv('SMTP_SECURE') ?: 'tls');
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : ((int)(getenv('SMTP_PORT') ?: 587));

        $mail->setFrom(defined('SMTP_FROM') ? SMTP_FROM : 'info@veen.africa', 'Veen Africa POS');
        $mail->addAddress($user['email']);
        $mail->isHTML(true);
        $mail->Subject = "Veen Africa POS - Your Verification Code";
        $mail->Body    = "<p>Your login verification code is: <strong style='font-size: 20px; letter-spacing: 2px;'>$code</strong></p><p>This code expires in 10 minutes.</p>";

        $mail->send();
        echo json_encode(["status" => "2fa"]);
        exit;
    } catch (Exception $e) {
        error_log("2FA email send failure: " . $e->getMessage());
        echo json_encode([
            "status"  => "error", 
            "message" => "Two-factor verification service is temporarily unavailable. Please try again shortly or contact support."
        ]);
        exit;
    }
}

// 9. Standard Login (Non-2FA or direct)
finalizeLoginSession($pdo, $user, $validTenant);
echo json_encode(["status" => "success"]);
