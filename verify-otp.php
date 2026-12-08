<?php
require_once "inc/dbconn.php";
require_once "inc/config.php";
require_once "inc/functions.php";
require_once "inc/security.php";

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

$code = trim($_POST['code'] ?? '');
if (empty($code)) {
    echo json_encode(["status" => "error", "message" => "Please enter the verification code"]);
    exit;
}

// Check if a 2FA pending session exists
$pendingUid = $_SESSION['2fa_pending_uid'] ?? null;
$expectedCode = $_SESSION['2fa_code'] ?? null;
$expiresAt   = $_SESSION['2fa_expires'] ?? 0;
$attempts    = (int)($_SESSION['2fa_attempts'] ?? 0);

if (empty($pendingUid) || empty($expectedCode)) {
    echo json_encode([
        "status"   => "error", 
        "message"  => "Verification session expired or invalid. Please sign in again.",
        "redirect" => url('login')
    ]);
    exit;
}

// Check code expiration (10 minutes)
if (time() > $expiresAt) {
    unset($_SESSION['2fa_code'], $_SESSION['2fa_pending_uid'], $_SESSION['2fa_expires'], $_SESSION['2fa_attempts']);
    echo json_encode([
        "status"   => "error", 
        "message"  => "Verification code has expired. Please sign in again.",
        "redirect" => url('login')
    ]);
    exit;
}

// Rate limiting: Maximum 5 verification attempts per code
if ($attempts >= 5) {
    unset($_SESSION['2fa_code'], $_SESSION['2fa_pending_uid'], $_SESSION['2fa_expires'], $_SESSION['2fa_attempts']);
    echo json_encode([
        "status"   => "error", 
        "message"  => "Too many incorrect attempts. Please sign in again.",
        "redirect" => url('login')
    ]);
    exit;
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

// Constant-time comparison to prevent timing attacks
if (!hash_equals((string)$expectedCode, (string)$code)) {
    $_SESSION['2fa_attempts'] = $attempts + 1;
    $remaining = 5 - $_SESSION['2fa_attempts'];
    echo json_encode([
        "status"  => "error", 
        "message" => "Invalid verification code. (" . $remaining . " attempts remaining)"
    ]);
    exit;
}

// Code is valid! Fetch full user record
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->execute([$pendingUid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["status" => "error", "message" => "User account not found"]);
    exit;
}

// Fetch tenant record
$tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$user['tenant_id']]);
$tenant = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Prevent Session Fixation
if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
}

// Establish full, clean session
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

// Clear 2FA temporary variables
unset(
    $_SESSION['2fa_code'], 
    $_SESSION['2fa_pending_uid'], 
    $_SESSION['2fa_pending_tenant_id'], 
    $_SESSION['2fa_expires'], 
    $_SESSION['2fa_attempts'], 
    $_SESSION['2fa_user_email']
);

recordSuccessfulLogin($pdo, $user['email'], $user);

echo json_encode([
    "status"   => "success",
    "message"  => "Verification successful!",
    "redirect" => url('dashboard')
]);
