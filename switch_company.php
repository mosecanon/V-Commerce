<?php
/**
 * Switch Company / Workspace
 * Securely switches the active session to another authorized tenant for the same user email.
 */
require_once __DIR__ . '/inc/dbconn.php';
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure user is authenticated
if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
    header('Location: ' . url('signin'));
    exit;
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

$targetTenantId = (int)($_GET['id'] ?? $_POST['id'] ?? $_POST['tenant_id'] ?? 0);
$currentUserId  = (int)($_SESSION['uid'] ?? 0);
$userEmail      = $_SESSION['user_email'] ?? '';

// If user_email is not in session, query it from the current user record
if (empty($userEmail)) {
    $uStmt = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([$currentUserId]);
    $userEmail = $uStmt->fetchColumn() ?: '';
}

if ($targetTenantId > 0 && !empty($userEmail)) {
    // Verify target company membership for this email
    $stmt = $pdo->prepare("
        SELECT u.*, t.name AS company_name, t.currency, t.currency_symbol, r.name AS role_name
        FROM users u
        JOIN tenants t ON u.tenant_id = t.id
        LEFT JOIN roles r ON u.role = r.id
        WHERE u.email = ? AND u.tenant_id = ? 
          AND u.deleted_at IS NULL 
          AND (t.status IS NULL OR t.status != 'deleted')
        LIMIT 1
    ");
    $stmt->execute([$userEmail, $targetTenantId]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($targetUser && (string)($targetUser['status'] ?? '1') !== '0') {
        // Prevent Session Fixation
        session_regenerate_id(true);

        // Switch workspace session identity
        $_SESSION['uid']             = (int)$targetUser['id'];
        $_SESSION['user_id']         = (int)$targetUser['id'];
        $_SESSION['tenant_id']       = (int)$targetUser['tenant_id'];
        $_SESSION['role']            = $targetUser['role'];
        $_SESSION['user_name']       = $targetUser['name'];
        $_SESSION['user_email']      = $targetUser['email'];
        $_SESSION['tenant_name']     = $targetUser['company_name'] ?: 'V-Commerce';
        $_SESSION['currency']        = $targetUser['currency'] ?: 'KES';
        $_SESSION['currency_symbol'] = $targetUser['currency_symbol'] ?: 'KSh';
        $_SESSION['logged_in']       = true;

        // Resolve branch for target tenant
        try {
            $branchStmt = $pdo->prepare("SELECT id, name FROM branches WHERE tenant_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
            $branchStmt->execute([$targetTenantId]);
            $defBranch = $branchStmt->fetch(PDO::FETCH_ASSOC);
            if ($defBranch) {
                $_SESSION['branch_id']   = (int)$defBranch['id'];
                $_SESSION['branch_name'] = $defBranch['name'];
            } else {
                $_SESSION['branch_id']   = 0;
                $_SESSION['branch_name'] = 'All Branches';
            }
        } catch (Exception $e) {
            $_SESSION['branch_id']   = 0;
            $_SESSION['branch_name'] = 'All Branches';
        }

        // Re-evaluate subscription status
        $_SESSION['subscription_expired'] = is_subscription_expired();

        // Clear request cache
        if (function_exists('cache_bump_version')) {
            cache_bump_version('permissions', $targetTenantId);
        }

        header('Location: ' . url('dashboard'));
        exit;
    }
}

// Fallback if target tenant is invalid or unauthorized
header('Location: ' . url('dashboard'));
exit;
