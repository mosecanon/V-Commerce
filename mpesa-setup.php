<?php
/**
 * V-Commerce - M-Pesa (Daraja) Connection Centre
 * Tenant self-service: enter PayBill/Till credentials (stored AES-256-GCM
 * encrypted via MpesaVault — never shown back), test the connection,
 * register webhook callbacks with Safaricom, send a test STK Push,
 * verify a transaction code, and watch webhook transactions arrive.
 */
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/MpesaVault.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenantId = (int)($_SESSION['tenant_id'] ?? 0);
$userId   = (int)($_SESSION['uid'] ?? 0);
if ($tenantId <= 0) {
    header('Location: ' . url('login'));
    exit;
}
requirePermission('read_mpesa_setup');

$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$vault = new MpesaVault();
// JSON responses must never be polluted by PHP notices/warnings (e.g.
// deprecations from library code) — browsers would fail to parse them.
ini_set('display_errors', '0');
$isAjax = !empty($_POST['ajax']) || !empty($_GET['ajax']);

/** Current connection state as JSON-friendly array (secrets never included). */
function mpesaState($pdo, $vault, $tenantId) {
    $stmt = $pdo->prepare("SELECT mpesa_shortcode, mpesa_till_number, mpesa_environment, mpesa_payment_type, mpesa_callback_url, mpesa_enabled, mpesa_tested, mpesa_tested_at, mpesa_connected_at, mpesa_last_test_result FROM tenants WHERE id = ? LIMIT 1");
    $stmt->execute([$tenantId]);
    $t = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $last4 = ['consumer_key' => '', 'consumer_secret' => '', 'passkey' => ''];
    $configured = false;
    try {
        $c = $vault->loadCredentials($pdo, $tenantId);
        $last4 = $c['last4'] ?? $last4;
        $configured = !empty($c['consumer_key']);
    } catch (Throwable $e) {}
    return [
        'enabled'    => !empty($t['mpesa_enabled']),
        'tested'     => !empty($t['mpesa_tested']),
        'configured' => $configured,
        'environment' => $t['mpesa_environment'] ?? 'sandbox',
        'payment_type' => $t['mpesa_payment_type'] ?? 'paybill',
        'shortcode'  => $t['mpesa_shortcode'] ?? '',
        'till_number' => $t['mpesa_till_number'] ?? '',
        'callback_url' => str_replace('/api/payments/mpesa-callback.php', '/api/mpesa-callback', (string)($t['mpesa_callback_url'] ?? '')),
        'last_test_result' => $t['mpesa_last_test_result'] ?? '',
        'tested_at'  => $t['mpesa_tested_at'] ?? null,
        'connected_at' => $t['mpesa_connected_at'] ?? null,
        'last4'      => $last4,
    ];
}

/** AJAX JSON response (with fresh state) or classic flash+redirect. Always exits. */
function mpesaRespond($pdo, $vault, $tenantId, $isAjax, $ok, $message) {
    if ($isAjax) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => (bool)$ok, 'message' => $message, 'state' => mpesaState($pdo, $vault, $tenantId)]);
        exit;
    }
    $_SESSION[$ok ? 'flash_success' : 'flash_error'] = $message;
    header('Location: ' . url('mpesa-setup'));
    exit;
}

/**
 * Ensure a clean (extension-less) tokenised callback URL exists.
 * Regenerates the token when none exists or the stored URL is the old
 * .php form. Returns [url, regeneratedBool].
 */
function ensureCleanCallbackUrl($pdo, $tenantId) {
    $stmt = $pdo->prepare("SELECT mpesa_callback_token_hash, mpesa_callback_url FROM tenants WHERE id = ?");
    $stmt->execute([$tenantId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $cleanBase = rtrim(url('api/mpesa-callback'), '/');
    $stored = trim((string)($row['mpesa_callback_url'] ?? ''));
    $storedHash = trim((string)($row['mpesa_callback_token_hash'] ?? ''));

    // Already clean + tokenised under the current base URL.
    if ($storedHash !== '' && strpos($stored, $cleanBase) === 0 && strpos($stored, '?t=') !== false) {
        return [$stored, false];
    }

    // Legacy ".php" URL (or different base): preserve the existing token by
    // rebuilding the clean URL around it, so Safaricom registration stays
    // valid after a path-only change. Token is verified against its hash.
    if ($stored !== '' && $storedHash !== '') {
        $parts = parse_url($stored);
        $qs = [];
        if (!empty($parts['query'])) parse_str($parts['query'], $qs);
        $token = trim((string)($qs['t'] ?? ''));
        $path  = (string)($parts['path'] ?? '');
        if ($token !== '' && strpos($path, 'mpesa-callback') !== false
            && hash_equals($storedHash, MpesaVault::hashCallbackToken($token))) {
            $callbackUrl = $cleanBase . '?t=' . $token;
            if ($callbackUrl !== $stored) {
                $pdo->prepare("UPDATE tenants SET mpesa_callback_url = ? WHERE id = ?")
                    ->execute([$callbackUrl, $tenantId]);
            }
            return [$callbackUrl, false];
        }
    }

    // No usable token: issue a fresh one on the clean URL.
    $plainToken  = MpesaVault::generateCallbackToken();
    $callbackUrl = $cleanBase . '?t=' . $plainToken;
    $pdo->prepare("UPDATE tenants SET mpesa_callback_token_hash = ?, mpesa_callback_url = ? WHERE id = ?")
        ->execute([MpesaVault::hashCallbackToken($plainToken), $callbackUrl, $tenantId]);
    return [$callbackUrl, true];
}

/* AJAX: recent transactions refresh (no page reload). */
if (($_GET['action'] ?? '') === 'get_recent_txns' && $isAjax) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    try {
        $txStmt = $pdo->prepare("SELECT * FROM mpesa_transactions WHERE tenant_id = ? ORDER BY id DESC LIMIT 15");
        $txStmt->execute([$tenantId]);
        echo json_encode(['success' => true, 'transactions' => $txStmt->fetchAll(PDO::FETCH_ASSOC) ?: []]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Could not load transactions.']);
    }
    exit;
}

/* ------------------------------------------------------------------ */
/* POST actions (classic form posts, redirect-after-post with flash)   */
/* ------------------------------------------------------------------ */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requirePermission('edit_mpesa_setup');
    if (!vc_csrf_check()) {
        mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Security check failed. Please reload the page and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_mpesa_config') {
        $paymentType = in_array($_POST['payment_type'] ?? '', ['paybill', 'buygoods'], true) ? $_POST['payment_type'] : 'paybill';
        $shortcode   = trim((string)($_POST['shortcode'] ?? ''));
        $tillNumber  = trim((string)($_POST['till_number'] ?? ''));
        $environment = in_array($_POST['environment'] ?? '', ['sandbox', 'production'], true) ? $_POST['environment'] : 'sandbox';

        $creds = [
            'consumer_key'    => (trim((string)($_POST['consumer_key'] ?? '')) !== '') ? trim($_POST['consumer_key']) : null,
            'consumer_secret' => (trim((string)($_POST['consumer_secret'] ?? '')) !== '') ? trim($_POST['consumer_secret']) : null,
            'passkey'         => (trim((string)($_POST['passkey'] ?? '')) !== '') ? trim($_POST['passkey']) : null,
        ];
        $credsChanged = array_filter($creds, static fn($v) => $v !== null) !== [];

        if ($paymentType === 'paybill' && $shortcode === '') {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'PayBill number is required for PayBill payments.');
        }
        if ($paymentType === 'buygoods' && ($tillNumber === '' || $shortcode === '')) {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Till number and Shortcode (PartyA) are both required for Buy Goods.');
        }

        // Clean extension-less callback URL (regenerates token if needed).
        [$callbackUrl, $tokenRegenerated] = ensureCleanCallbackUrl($pdo, $tenantId);

        $vault->saveCredentials($pdo, $tenantId, $creds, $userId, $ip);

        // Enabled state is owned by the Go Live switch at the top of the page;
        // new credentials require a fresh test before going live again.
        $curStmt = $pdo->prepare("SELECT mpesa_enabled, mpesa_tested FROM tenants WHERE id = ?");
        $curStmt->execute([$tenantId]);
        $curRow = $curStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $isTested = (int)($curRow['mpesa_tested'] ?? 0) === 1;
        if ($credsChanged) {
            $isTested = false;
        }
        $enabled = $credsChanged ? 0 : (int)($curRow['mpesa_enabled'] ?? 0);

        $upd = $pdo->prepare("
            UPDATE tenants SET
                mpesa_shortcode = ?, mpesa_till_number = ?, mpesa_environment = ?,
                mpesa_payment_type = ?, mpesa_callback_url = ?, mpesa_enabled = ?,
                mpesa_tested = ?, mpesa_tested_at = IF(? = 1, mpesa_tested_at, NULL),
                mpesa_connected_at = IF(? = 1, COALESCE(mpesa_connected_at, NOW()), NULL)
            WHERE id = ?
        ");
        $upd->execute([
            $shortcode, $tillNumber, $environment, $paymentType, $callbackUrl,
            $enabled, $isTested ? 1 : 0, $isTested ? 1 : 0, $isTested ? 1 : 0, $tenantId,
        ]);

        $vault->audit($pdo, $tenantId, $userId, 'config_saved', 'Type=' . $paymentType . ' Env=' . $environment . ' Enabled=' . $enabled, $ip);
        $saveMsg = 'Configuration saved securely (encrypted).';
        if ($tokenRegenerated) {
            $saveMsg .= ' Your callback URL was updated to the clean format — run Test Connection to register it with Safaricom.';
        }
        if (!$isTested) {
            $saveMsg .= ' Run “Test Connection” next, then flip the Go Live switch at the top.';
        }
        mpesaRespond($pdo, $vault, $tenantId, $isAjax, true, $saveMsg);
    }

    if ($action === 'test_mpesa') {
        require_once 'inc/MpesaService.php';
        $steps = [];
        try {
            $mpesa = new MpesaService($tenantId, true);
            $tokenResult = $mpesa->testCredentials();
            if (!$tokenResult['success']) {
                throw new Exception($tokenResult['error'] ?? 'Credential check failed');
            }
            $steps[] = 'Credentials accepted by Safaricom (' . strtoupper($tokenResult['environment'] ?? '') . ')';

            // Ensure a clean tokenised callback URL, then register it with Safaricom.
            [$callbackUrl, $tokenRegenerated] = ensureCleanCallbackUrl($pdo, $tenantId);

            $reg = $mpesa->registerCallbackUrls($callbackUrl, $callbackUrl);
            if (!empty($reg['success'])) {
                $steps[] = 'Callback URLs registered — payments to your PayBill/Till will arrive instantly';
            } else {
                $steps[] = 'Callback registration skipped/failed: ' . ($reg['error'] ?? 'unknown error');
            }

            $testSummary = MpesaVault::truncateForColumn(implode(' · ', $steps), 255);
            $pdo->prepare("UPDATE tenants SET mpesa_tested = 1, mpesa_tested_at = NOW(), mpesa_connected_at = COALESCE(mpesa_connected_at, NOW()), mpesa_last_test_result = ? WHERE id = ?")
                ->execute([$testSummary, $tenantId]);
            $vault->audit($pdo, $tenantId, $userId, 'connection_tested_ok', $testSummary, $ip);
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, true, 'Connection successful! ' . implode(' · ', $steps) . '. You can now flip the Go Live switch at the top.');
        } catch (Throwable $e) {
            $msg = 'Connection test failed: ' . $e->getMessage();
            $storedMsg = MpesaVault::truncateForColumn($msg, 255);
            try {
                $pdo->prepare("UPDATE tenants SET mpesa_last_test_result = ? WHERE id = ?")->execute([$storedMsg, $tenantId]);
                $vault->audit($pdo, $tenantId, $userId, 'connection_test_failed', $storedMsg, $ip);
            } catch (Throwable $ignored) {}
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, $msg);
        }
    }

    if ($action === 'test_stk') {
        require_once 'inc/MpesaService.php';
        $phone  = trim((string)($_POST['test_phone'] ?? ''));
        $amount = max(1, (float)($_POST['test_amount'] ?? 1));
        try {
            // Sandbox test pushes are allowed before Go Live (they can never
            // move real money). Production test pushes are real prompts, so
            // they require the tested + enabled live connection.
            $envStmt = $pdo->prepare("SELECT mpesa_environment, mpesa_tested, mpesa_enabled FROM tenants WHERE id = ?");
            $envStmt->execute([$tenantId]);
            $envRow = $envStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $isSandbox = (($envRow['mpesa_environment'] ?? 'sandbox') !== 'production');

            if (!$isSandbox && (empty($envRow['mpesa_tested']) || empty($envRow['mpesa_enabled']))) {
                mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Production test STK Push needs a tested + enabled live connection. Use Sandbox for safe testing.');
            }

            $mpesa = new MpesaService($tenantId, $isSandbox);
            $ref = 'TEST' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $res = $mpesa->initiateSTKPush($phone, $amount, $ref, 'M-Pesa connection test');
            if (!empty($res['success'])) {
                try {
                    $pdo->prepare("
                        INSERT INTO mpesa_transactions (tenant_id, order_no, transaction_type, amount, phone_number, checkout_request_id, merchant_request_id, source, status, created_at)
                        VALUES (?, ?, 'stk_push', ?, ?, ?, ?, 'test_stk', 'pending', NOW())
                    ")->execute([$tenantId, $ref, $amount, $phone, $res['checkout_request_id'] ?? '', $res['merchant_request_id'] ?? '']);
                } catch (Throwable $ignored) {}
                $vault->audit($pdo, $tenantId, $userId, 'test_stk_sent', 'Ref=' . $ref . ' KES ' . $amount . ($isSandbox ? ' (SANDBOX TEST)' : ' (PRODUCTION)'), $ip);
                mpesaRespond($pdo, $vault, $tenantId, $isAjax, true,
                    ($isSandbox
                        ? 'TEST MODE (Sandbox): test STK Push sent to ' . $phone . ' — no real money moves and this can never be used for live transactions. Enter the sandbox PIN if prompted; the result arrives here via webhook.'
                        : 'STK Push sent to ' . $phone . ' (PRODUCTION — real prompt). Enter the PIN on the phone — the result arrives here via webhook.'));
            } else {
                mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'STK Push failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        } catch (Throwable $e) {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Could not send test STK Push: ' . $e->getMessage());
        }
    }

    if ($action === 'verify_code') {
        $code = strtoupper(trim((string)($_POST['mpesa_code'] ?? '')));
        if (strlen($code) !== 10) {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Enter the 10-character M-Pesa transaction code from the customer SMS.');
        }
        $vStmt = $pdo->prepare("SELECT * FROM mpesa_transactions WHERE tenant_id = ? AND mpesa_receipt = ? ORDER BY id DESC LIMIT 1");
        $vStmt->execute([$tenantId, $code]);
        $tx = $vStmt->fetch(PDO::FETCH_ASSOC);
        $vault->audit($pdo, $tenantId, $userId, 'code_lookup', 'Code=' . $code, $ip);
        if ($tx) {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, true, 'Found receipt ' . $code . ': KES ' . number_format((float)$tx['amount'], 2) .
                ' · Status: ' . strtoupper((string)$tx['status']) .
                (!empty($tx['bill_ref_number']) ? ' · Reference: ' . $tx['bill_ref_number'] : '') .
                (!empty($tx['matched_type']) ? ' · Matched: ' . $tx['matched_type'] . ' #' . (int)$tx['matched_id'] : ' · Not matched yet — open the matching invoice/order and record the payment with this code.'));
        } else {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'No webhook transaction found yet for code ' . $code . '. If the customer shows a payment SMS, record it from the invoice/order “Record Payment” screen using this code (manual fallback).');
        }
    }

    if ($action === 'regenerate_token') {
        $plainToken  = MpesaVault::generateCallbackToken();
        $callbackUrl = rtrim(url('api/mpesa-callback'), '/') . '?t=' . $plainToken;
        $pdo->prepare("UPDATE tenants SET mpesa_callback_token_hash = ?, mpesa_callback_url = ? WHERE id = ?")
            ->execute([MpesaVault::hashCallbackToken($plainToken), $callbackUrl, $tenantId]);
        $vault->audit($pdo, $tenantId, $userId, 'callback_token_regenerated', 'New webhook token issued (re-register callbacks via Test Connection)', $ip);
        mpesaRespond($pdo, $vault, $tenantId, $isAjax, true, 'New callback token issued. Run “Test Connection” again so Safaricom uses the new callback URL.');
    }

    if ($action === 'set_enabled') {
        $want = !empty($_POST['enabled']) ? 1 : 0;
        $tStmt = $pdo->prepare("SELECT mpesa_tested FROM tenants WHERE id = ?");
        $tStmt->execute([$tenantId]);
        $isTested = (int)$tStmt->fetchColumn() === 1;
        if ($want && !$isTested) {
            mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Run a successful Test Connection first — then you can go live.');
        }
        $pdo->prepare("UPDATE tenants SET mpesa_enabled = ?, mpesa_connected_at = IF(? = 1, COALESCE(mpesa_connected_at, NOW()), mpesa_connected_at) WHERE id = ?")
            ->execute([$want, $want, $tenantId]);
        $vault->audit($pdo, $tenantId, $userId, $want ? 'went_live' : 'went_offline', $want ? 'M-Pesa enabled (Go Live)' : 'M-Pesa disabled', $ip);
        mpesaRespond($pdo, $vault, $tenantId, $isAjax, true, $want ? 'M-Pesa is now LIVE — STK Push and instant webhook verification are active.' : 'M-Pesa disabled. Manual M-Pesa entry and Cash still work.');
    }

    mpesaRespond($pdo, $vault, $tenantId, $isAjax, false, 'Unknown action.');
}

/* ------------------------------------------------------------------ */
/* Load current state (decrypted in memory only — never rendered)      */
/* ------------------------------------------------------------------ */
include_once("inc/navigation.php");
$tenantId = (int)$_SESSION['tenant_id'];

$tenantStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tenantStmt->execute([$tenantId]);
$tenant = $tenantStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$creds = ['consumer_key' => '', 'consumer_secret' => '', 'passkey' => '', 'last4' => ['consumer_key' => '', 'consumer_secret' => '', 'passkey' => ''], 'source' => 'none'];
$vaultError = null;
try {
    $creds = $vault->loadCredentials($pdo, $tenantId);
} catch (Throwable $e) {
    $vaultError = 'Stored credentials could not be decrypted (' . $e->getMessage() . '). Please re-enter them below.';
}

$recentTxns = [];
try {
    $txStmt = $pdo->prepare("SELECT * FROM mpesa_transactions WHERE tenant_id = ? ORDER BY id DESC LIMIT 15");
    $txStmt->execute([$tenantId]);
    $recentTxns = $txStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) { $recentTxns = []; }

$isConfigured = !empty($creds['consumer_key']) || !empty($tenant['mpesa_enc_consumer_key'] ?? '');
$isTested     = !empty($tenant['mpesa_tested']);
$isEnabled    = !empty($tenant['mpesa_enabled']);
// Display (and migrate) the clean, extension-less callback URL.
try {
    [$callbackUrl, $cbTokenRegenerated] = ensureCleanCallbackUrl($pdo, $tenantId);
} catch (Throwable $e) {
    $callbackUrl = str_replace('/api/payments/mpesa-callback.php', '/api/mpesa-callback', (string)($tenant['mpesa_callback_url'] ?? ''));
    if ($callbackUrl === '') $callbackUrl = rtrim(url('api/mpesa-callback'), '/');
}
$payType      = $tenant['mpesa_payment_type'] ?? 'paybill';
$callbackParts = parse_url((string)$callbackUrl);
$callbackHost  = strtolower((string)($callbackParts['host'] ?? ''));
$callbackIsLocal = (($callbackParts['scheme'] ?? '') !== 'https')
    || in_array($callbackHost, ['', 'localhost', '127.0.0.1', '::1'], true)
    || (bool)preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.)/', $callbackHost)
    || (bool)preg_match('/\.(local|internal|lan|home)$/', $callbackHost)
    || (!empty($callbackParts['port']) && !in_array((int)$callbackParts['port'], [443, 80], true));
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div>
                    <h4 class="fw-bold mb-1"><i class="ti ti-device-mobile text-success me-2"></i>M-Pesa Connect</h4>
                    <p class="text-muted mb-0 small">Connect your own PayBill / Till once — STK Push checkouts and instant payment verification everywhere, with manual code entry as fallback.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= url('support') ?>" class="btn btn-outline-primary"><i class="ti ti-help-circle me-1"></i>Help &amp; FAQs</a>
                    <a href="<?= url('dashboard') ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>

        <?php if ($vaultError): ?>
        <div class="alert alert-danger border-0 shadow-sm"><i class="ti ti-alert-triangle me-2"></i><?= htmlspecialchars($vaultError) ?></div>
        <?php endif; ?>

        <!-- GO LIVE switch -->
        <div class="card border-0 shadow-sm rounded-3 mb-3" style="background:linear-gradient(135deg,#15803d,#16a34a);color:#fff">
            <div class="card-body d-flex align-items-center gap-3 flex-wrap" style="padding:22px 24px">
                <div class="flex-grow-1">
                    <div class="fw-bold" style="font-size:1.75rem;line-height:1.3"><i class="ti ti-rocket me-2" style="font-size:1.55rem;vertical-align:-2px"></i><span id="goLiveTitle"><?= $isEnabled ? 'M-Pesa is LIVE' : 'Go Live — M-Pesa Payments' ?></span></div>
                    <div id="goLiveHint" style="font-size:1.08rem;line-height:1.55;opacity:.96;margin-top:5px"><?= $isEnabled ? 'STK Push checkouts and instant webhook verification are active system-wide.' : ($isTested ? 'Connection tested successfully. Flip the switch to start receiving payments.' : 'Save credentials and run a successful Test Connection first — then flip this switch.') ?></div>
                </div>
                <div class="form-check form-switch mb-0">
                    <input type="checkbox" id="goLiveToggle" class="form-check-input" style="width:3.4em;height:1.85em;cursor:pointer" <?= $isEnabled ? 'checked' : '' ?> <?= hasPermission('edit_mpesa_setup') ? '' : 'disabled' ?>>
                    <label class="form-check-label fw-bold ms-1" for="goLiveToggle" id="goLiveLabel" style="font-size:1.08rem"><?= $isEnabled ? 'Live' : 'Off' ?></label>
                </div>
            </div>
        </div>

        <!-- In-place progress (AJAX actions never reload the page) -->
        <div id="mpesaProgress" class="alert alert-info d-none align-items-center gap-2" role="status">
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            <span id="mpesaProgressText">Working… please wait.</span>
        </div>

        <!-- Status cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                    <span class="text-muted small fw-medium d-block">Connection</span>
                    <h5 class="fw-bold mt-1 mb-0" id="stConnStatus"><?= $isEnabled ? '<span class="text-success">● Live &amp; Enabled</span>' : ($isTested ? '<span class="text-primary">● Tested — ready to enable</span>' : ($isConfigured ? '<span class="text-warning">● Saved — not tested</span>' : '<span class="text-secondary">● Not configured</span>')) ?></h5>
                    <small class="text-muted" id="stConnectedAt"><?= !empty($tenant['mpesa_connected_at']) ? 'Connected ' . date('d M Y H:i', strtotime($tenant['mpesa_connected_at'])) : 'No live connection yet' ?></small>
                </div></div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                    <span class="text-muted small fw-medium d-block">Environment</span>
                    <h5 class="fw-bold mt-1 mb-0" id="stEnvVal"><?= strtoupper((string)($tenant['mpesa_environment'] ?? 'sandbox')) ?></h5>
                    <small class="text-muted" id="stEnvHint"><?= (($tenant['mpesa_environment'] ?? '') === 'production') ? 'Real money — production Daraja' : 'Sandbox testing — no real money moves' ?></small>
                </div></div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                    <span class="text-muted small fw-medium d-block">Receiving payments to</span>
                    <h5 class="fw-bold mt-1 mb-0 font-monospace" id="stReceiving"><?= htmlspecialchars($payType === 'buygoods' ? ($tenant['mpesa_till_number'] ?: 'Till not set') : ($tenant['mpesa_shortcode'] ?: 'PayBill not set')) ?></h5>
                    <small class="text-muted" id="stReceivingKind"><?= $payType === 'buygoods' ? 'Buy Goods Till' : 'PayBill number' ?></small>
                </div></div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                    <span class="text-muted small fw-medium d-block">Credentials protected</span>
                    <h5 class="fw-bold mt-1 mb-0 text-success"><i class="ti ti-lock me-1"></i>Protected</h5>
                    <small class="text-muted">Your credentials are securely protected and never displayed again</small>
                </div></div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Credentials form -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3">
                        <h6 class="fw-bold mb-0"><i class="ti ti-key me-2 text-success"></i>Daraja API Credentials</h6>
                        <small class="text-muted">Get these from <a href="https://developer.safaricom.co.ke/" target="_blank" rel="noopener">developer.safaricom.co.ke</a> → your app → API Credentials. Secrets are encrypted immediately and never displayed again — fields left blank keep the saved value.</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="mpesaForm">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="save_mpesa_config">

                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Payment Type</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <label class="border rounded-3 p-3 flex-grow-1 text-center" style="cursor:pointer;min-width:200px" id="optPaybill">
                                        <input type="radio" name="payment_type" value="paybill" class="form-check-input me-1" <?= $payType !== 'buygoods' ? 'checked' : '' ?>> <strong>PayBill</strong>
                                        <div class="small text-muted">Business number + account reference (best for invoices)</div>
                                    </label>
                                    <label class="border rounded-3 p-3 flex-grow-1 text-center" style="cursor:pointer;min-width:200px" id="optBuygoods">
                                        <input type="radio" name="payment_type" value="buygoods" class="form-check-input me-1" <?= $payType === 'buygoods' ? 'checked' : '' ?>> <strong>Buy Goods (Till)</strong>
                                        <div class="small text-muted">Till number for retail / POS payments</div>
                                    </label>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Shortcode / PayBill Number *</label>
                                    <input type="text" name="shortcode" class="form-control font-monospace" required value="<?= htmlspecialchars($tenant['mpesa_shortcode'] ?? '') ?>" placeholder="e.g. 123456">
                                </div>
                                <div class="col-md-6" id="tillWrap" style="<?= $payType === 'buygoods' ? '' : 'display:none' ?>">
                                    <label class="form-label fw-semibold font-13">Till Number</label>
                                    <input type="text" name="till_number" class="form-control font-monospace" value="<?= htmlspecialchars($tenant['mpesa_till_number'] ?? '') ?>" placeholder="e.g. 1234567">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Consumer Key <span class="badge bg-success-subtle text-success <?= !empty($creds['last4']['consumer_key']) ? '' : 'd-none' ?>" id="lbKey">Saved ••••<?= htmlspecialchars($creds['last4']['consumer_key'] ?? '') ?></span></label>
                                <input type="password" name="consumer_key" class="form-control font-monospace" autocomplete="new-password" placeholder="<?= !empty($creds['last4']['consumer_key']) ? 'Leave blank to keep saved key' : 'Paste your Daraja consumer key' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Consumer Secret <span class="badge bg-success-subtle text-success <?= !empty($creds['last4']['consumer_secret']) ? '' : 'd-none' ?>" id="lbSecret">Saved ••••<?= htmlspecialchars($creds['last4']['consumer_secret'] ?? '') ?></span></label>
                                <input type="password" name="consumer_secret" class="form-control font-monospace" autocomplete="new-password" placeholder="<?= !empty($creds['last4']['consumer_secret']) ? 'Leave blank to keep saved secret' : 'Paste your Daraja consumer secret' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Lipa na M-Pesa Passkey <span class="badge bg-success-subtle text-success <?= !empty($creds['last4']['passkey']) ? '' : 'd-none' ?>" id="lbPasskey">Saved ••••<?= htmlspecialchars($creds['last4']['passkey'] ?? '') ?></span></label>
                                <input type="password" name="passkey" class="form-control font-monospace" autocomplete="new-password" placeholder="<?= !empty($creds['last4']['passkey']) ? 'Leave blank to keep saved passkey' : 'Paste your STK Push passkey' ?>">
                                <small class="text-muted font-11">From Daraja portal → API Credentials → Business Shortcode.</small>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Environment</label>
                                    <select name="environment" class="form-select" id="envSelect">
                                        <option value="sandbox" <?= (($tenant['mpesa_environment'] ?? '') === 'sandbox') ? 'selected' : '' ?>>Sandbox (testing)</option>
                                        <option value="production" <?= (($tenant['mpesa_environment'] ?? '') === 'production') ? 'selected' : '' ?>>Production (live)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <small class="text-muted"><i class="ti ti-toggle-left me-1"></i>Use the green <strong>Go Live</strong> switch at the top of this page to enable payments.</small>
                                </div>
                            </div>

                            <div class="alert alert-light border small mb-3 <?= !empty($tenant['mpesa_last_test_result']) ? '' : 'd-none' ?>" id="lastTestBox"><i class="ti ti-flask me-1"></i><strong>Last test:</strong> <span id="lastTestText"><?= htmlspecialchars($tenant['mpesa_last_test_result'] ?? '') ?><?= !empty($tenant['mpesa_tested_at']) ? ' · ' . date('d M Y H:i', strtotime($tenant['mpesa_tested_at'])) : '' ?></span></div>

                            <div class="d-flex gap-2 flex-wrap">
                                <?php if (hasPermission('edit_mpesa_setup')): ?>
                                <button type="submit" class="btn btn-success" id="btnSaveMpesa"><i class="ti ti-device-floppy me-1"></i>Save Securely</button>
                                <?php else: ?>
                                <span class="text-muted small"><i class="ti ti-lock me-1"></i>Read-only — you don't have permission to edit M-Pesa setup.</span>
                                <?php endif; ?>
                            </div>
                        </form>

                        <hr>
                        <form method="POST" class="d-flex gap-2 flex-wrap align-items-center" id="testConnForm">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="test_mpesa">
                            <button type="submit" class="btn btn-outline-success" id="btnTestConn" <?= hasPermission('edit_mpesa_setup') ? '' : 'disabled' ?>><i class="ti ti-plug-connected me-1"></i>Test Connection &amp; Register Callbacks</button>
                            <small class="text-muted">Verifies credentials with Safaricom and registers your webhook URL (save first).</small>
                        </form>
                    </div>
                </div>

                <!-- Callback URL -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3"><h6 class="fw-bold mb-0"><i class="ti ti-webhook me-2 text-primary"></i>Webhook Callback URL</h6></div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">Safaricom posts every payment here instantly. The <code>?t=</code> token authenticates your tenant — keep it private like a password.</p>
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace" readonly value="<?= htmlspecialchars($callbackUrl ?: rtrim(url('api/mpesa-callback'), '/')) ?>" id="callbackUrlInput">
                            <button type="button" class="btn btn-outline-primary" id="btnCopyCallback"><i class="ti ti-copy me-1"></i>Copy</button>
                        </div>
                        <form method="POST" class="mt-2" id="regenForm">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="regenerate_token">
                            <button type="submit" class="btn btn-sm btn-outline-danger" id="btnRegen" <?= hasPermission('edit_mpesa_setup') ? '' : 'disabled' ?>><i class="ti ti-refresh me-1"></i>Regenerate token</button>
                            <small class="text-muted">After regenerating, run Test Connection again to re-register with Safaricom.</small>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right column: test STK, verify code, recent transactions -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3"><h6 class="fw-bold mb-0"><i class="ti ti-device-mobile me-2 text-success"></i>Send Test STK Push</h6></div>
                    <div class="card-body">
                        <?php $envNow = ($tenant['mpesa_environment'] ?? 'sandbox'); $isSandboxEnv = ($envNow !== 'production'); $canTestStk = ($isSandboxEnv ? $isConfigured : ($isEnabled && $isTested)) && !$callbackIsLocal; ?>
                        <div id="testStkEnvBanner" class="alert <?= $isSandboxEnv ? 'alert-warning' : 'alert-danger' ?> small mb-3">
                            <?php if ($isSandboxEnv): ?>
                            <strong><i class="ti ti-flask me-1"></i>TEST MODE (Sandbox).</strong> Test pushes go to Safaricom's sandbox simulator — <strong>no real money moves and sandbox testing can never be used for live/production transactions</strong>. Use a Safaricom sandbox test number (e.g. <span class="font-monospace">254708374149</span>) or your own number registered in sandbox.
                            <?php else: ?>
                            <strong><i class="ti ti-alert-triangle me-1"></i>PRODUCTION.</strong> This sends a <strong>real</strong> STK prompt to a <strong>real</strong> phone and moves <strong>real money</strong>. Only test with a phone you control, for KES 1.
                            <?php endif; ?>
                        </div>
                        <form method="POST" id="testStkForm">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="test_stk">
                            <div class="row g-2 mb-2">
                                <div class="col-7"><input type="tel" name="test_phone" class="form-control" required placeholder="Phone e.g. 0712345678"></div>
                                <div class="col-5"><input type="number" name="test_amount" class="form-control" min="1" step="1" value="1" required></div>
                            </div>
                            <button type="submit" class="btn btn-success w-100" id="btnTestStk" <?= $canTestStk && hasPermission('edit_mpesa_setup') ? '' : 'disabled' ?>><i class="ti ti-send me-1"></i><span id="btnTestStkLabel">Send Test STK Push</span></button>
                            <small class="text-muted d-block mt-1" id="testStkHint"><?= $canTestStk ? ($isSandboxEnv ? 'Sandbox test — safe to try with a test number or your own sandbox-registered number.' : 'Production test — real prompt, real money. Use KES 1.') : ($isSandboxEnv ? 'Save credentials first, then you can send sandbox test pushes here (no need to go live).' : 'Enable M-Pesa (Go Live) above first.') ?></small>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3"><h6 class="fw-bold mb-0"><i class="ti ti-search me-2 text-primary"></i>Verify a Transaction Code</h6></div>
                    <div class="card-body">
                        <form method="POST" id="verifyForm">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="verify_code">
                            <div class="input-group">
                                <input type="text" name="mpesa_code" class="form-control font-monospace text-uppercase" required maxlength="10" placeholder="e.g. QK12ABCD34">
                                <button type="submit" class="btn btn-primary">Verify</button>
                            </div>
                            <small class="text-muted d-block mt-1">Fallback when a webhook is delayed: checks code against transactions received here. If not found, record it from the invoice/order “Record Payment” screen with the code.</small>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="ti ti-history me-2 text-primary"></i>Recent M-Pesa Transactions</h6>
                        <span class="badge bg-light text-dark border" id="recentTxnCount"><?= count($recentTxns) ?> shown</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentTxns)): ?>
                        <p class="text-muted small p-3 mb-0">No transactions received yet. Once callbacks are registered, every payment to your PayBill/Till and every STK Push result lands here automatically.</p>
                        <?php else: ?>
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>Date</th><th>Receipt</th><th>Amount</th><th>Reference</th><th>Status</th></tr></thead>
                            <tbody id="recentTxnBody">
                            <?php foreach ($recentTxns as $tx): ?>
                                <tr>
                                    <td class="small"><?= !empty($tx['transaction_date']) ? date('d M H:i', strtotime($tx['transaction_date'])) : date('d M H:i', strtotime($tx['created_at'])) ?></td>
                                    <td class="font-monospace small"><?= htmlspecialchars($tx['mpesa_receipt'] ?: '—') ?></td>
                                    <td class="fw-semibold">KES <?= number_format((float)$tx['amount'], 2) ?></td>
                                    <td class="small"><?= htmlspecialchars($tx['bill_ref_number'] ?: ($tx['order_no'] ?: '—')) ?><?= !empty($tx['matched_type']) ? '<div class="text-success small">matched: ' . htmlspecialchars($tx['matched_type']) . '</div>' : '' ?></td>
                                    <td><span class="badge <?= $tx['status'] === 'completed' || $tx['status'] === 'verified' ? 'bg-success' : ($tx['status'] === 'failed' ? 'bg-danger' : 'bg-warning text-dark') ?>"><?= htmlspecialchars(strtoupper((string)$tx['status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mb-4 bg-light">
                    <div class="card-body small">
                        <strong><i class="ti ti-shield-lock me-1 text-success"></i>Your credentials are protected</strong>
                        <div class="mt-1">We protect your M-Pesa credentials and never display saved secrets again.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script>
$(document).ready(function() {
    <?php if (!empty($flashSuccess)): ?>
    if (window.AppAlert) { AppAlert.success(<?= json_encode($flashSuccess) ?>); }
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
    if (window.AppAlert) { AppAlert.error(<?= json_encode($flashError) ?>); }
    <?php endif; ?>

    var VC_CSRF = '<?= vc_csrf_token() ?>';
    var currentState = null;

    function showProgress(text) {
        $('#mpesaProgressText').text(text);
        $('#mpesaProgress').removeClass('d-none').addClass('d-flex');
    }
    function hideProgress() {
        $('#mpesaProgress').addClass('d-none').removeClass('d-flex');
    }
    function escHtml(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

    function renderRecent(txns) {
        var body = $('#recentTxnBody');
        $('#recentTxnCount').text((txns ? txns.length : 0) + ' shown');
        if (!txns || !txns.length) {
            body.html('<tr><td colspan="5" class="text-muted small p-3">No transactions received yet.</td></tr>');
            return;
        }
        body.html(txns.map(function(tx) {
            var when = tx.transaction_date || tx.created_at;
            var d = when ? new Date(String(when).replace(' ', 'T')) : null;
            var whenStr = d && !isNaN(d) ? d.toLocaleString(undefined, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : (when || '');
            var statusCls = (tx.status === 'completed' || tx.status === 'verified') ? 'bg-success' : (tx.status === 'failed' ? 'bg-danger' : 'bg-warning text-dark');
            return '<tr><td class="small">' + escHtml(whenStr) + '</td>'
                + '<td class="font-monospace small">' + escHtml(tx.mpesa_receipt || '—') + '</td>'
                + '<td class="fw-semibold">KES ' + Number(tx.amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) + '</td>'
                + '<td class="small">' + escHtml(tx.bill_ref_number || tx.order_no || '—') + (tx.matched_type ? '<div class="text-success small">matched: ' + escHtml(tx.matched_type) + '</div>' : '') + '</td>'
                + '<td><span class="badge ' + statusCls + '">' + escHtml(String(tx.status || '').toUpperCase()) + '</span></td></tr>';
        }).join(''));
    }
    function refreshRecent() {
        $.get('mpesa-setup.php', { action: 'get_recent_txns', ajax: 1 }, function(res) {
            if (res && res.success) renderRecent(res.transactions || []);
        }, 'json').fail(function() {});
    }

    function applyState(state) {
        if (!state) return;
        currentState = state;

        // Go Live banner + switch
        $('#goLiveToggle').prop('checked', !!state.enabled);
        $('#goLiveLabel').text(state.enabled ? 'Live' : 'Off');
        $('#goLiveTitle').text(state.enabled ? 'M-Pesa is LIVE' : 'Go Live — M-Pesa Payments');
        $('#goLiveHint').text(state.enabled
            ? 'STK Push checkouts and instant webhook verification are active system-wide.'
            : (state.tested ? 'Connection tested successfully. Flip the switch to start receiving payments.' : 'Save credentials and run a successful Test Connection first — then flip this switch.'));

        // Status cards
        var connHtml = state.enabled
            ? '<span class="text-success">● Live &amp; Enabled</span>'
            : (state.tested ? '<span class="text-primary">● Tested — ready to enable</span>'
                : (state.configured ? '<span class="text-warning">● Saved — not tested</span>' : '<span class="text-secondary">● Not configured</span>'));
        $('#stConnStatus').html(connHtml);
        if (state.connected_at) {
            var cd = new Date(String(state.connected_at).replace(' ', 'T'));
            if (!isNaN(cd)) $('#stConnectedAt').text('Connected ' + cd.toLocaleString(undefined, { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }));
        }
        var env = String(state.environment || 'sandbox');
        $('#stEnvVal').text(env.toUpperCase());
        $('#stEnvHint').text(env === 'production' ? 'Real money — production Daraja' : 'Sandbox testing — no real money moves');
        var receiving = state.payment_type === 'buygoods' ? (state.till_number || 'Till not set') : (state.shortcode || 'PayBill not set');
        $('#stReceiving').text(receiving);
        $('#stReceivingKind').text(state.payment_type === 'buygoods' ? 'Buy Goods Till' : 'PayBill number');

        // Callback URL + last test + saved badges
        if (state.callback_url) $('#callbackUrlInput').val(state.callback_url);
        if (state.last_test_result) {
            $('#lastTestBox').removeClass('d-none');
            $('#lastTestText').text(state.last_test_result + (state.tested_at ? ' · ' + state.tested_at : ''));
        }
        [['#lbKey', state.last4 && state.last4.consumer_key], ['#lbSecret', state.last4 && state.last4.consumer_secret], ['#lbPasskey', state.last4 && state.last4.passkey]].forEach(function(pair) {
            var $b = $(pair[0]);
            if (pair[1]) { $b.removeClass('d-none').text('Saved ••••' + pair[1]); }
            else { $b.addClass('d-none'); }
        });

        // Test STK card: env-aware banner + availability
        var isSandbox = env !== 'production';
        var canTest = isSandbox ? state.configured : (state.enabled && state.tested);
        var $banner = $('#testStkEnvBanner');
        $banner.removeClass('alert-warning alert-danger').addClass(isSandbox ? 'alert-warning' : 'alert-danger');
        $banner.html(isSandbox
            ? '<strong><i class="ti ti-flask me-1"></i>TEST MODE (Sandbox).</strong> Test pushes go to Safaricom\'s sandbox simulator — <strong>no real money moves and sandbox testing can never be used for live/production transactions</strong>. Use a Safaricom sandbox test number (e.g. <span class="font-monospace">254708374149</span>) or your own number registered in sandbox.'
            : '<strong><i class="ti ti-alert-triangle me-1"></i>PRODUCTION.</strong> This sends a <strong>real</strong> STK prompt to a <strong>real</strong> phone and moves <strong>real money</strong>. Only test with a phone you control, for KES 1.');
        $('#btnTestStk').prop('disabled', !canTest);
        $('#testStkHint').text(canTest
            ? (isSandbox ? 'Sandbox test — safe to try with a test number or your own sandbox-registered number.' : 'Production test — real prompt, real money. Use KES 1.')
            : (isSandbox ? 'Save credentials first, then you can send sandbox test pushes here (no need to go live).' : 'Enable M-Pesa (Go Live) above first.'));
    }

    function ajaxForm(formSelector, pendingText) {
        $(formSelector).on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]').first();
            var original = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Working…');
            showProgress(pendingText);
            var data = $form.serialize() + '&ajax=1';
            $.post('mpesa-setup.php', data, function(res) {
                $btn.prop('disabled', false).html(original);
                hideProgress();
                if (res && res.state) applyState(res.state);
                refreshRecent();
                if (window.AppAlert) {
                    if (res && res.success) { AppAlert.success(res.message); }
                    else { AppAlert.error((res && res.message) || 'Something went wrong.'); }
                }
            }, 'json').fail(function() {
                $btn.prop('disabled', false).html(original);
                hideProgress();
                if (window.AppAlert) { AppAlert.error('Could not reach the server. Please try again.', 'Network Error'); }
            });
        });
    }

    ajaxForm('#mpesaForm', 'Saving securely… encrypting your credentials and checking the callback URL. Please wait…');
    ajaxForm('#testConnForm', 'Testing connection… contacting Safaricom (this can take a few seconds) and registering your callback URL. Please wait…');
    ajaxForm('#testStkForm', 'Sending test STK Push… waiting for Safaricom to deliver the prompt. Please wait…');
    ajaxForm('#verifyForm', 'Verifying transaction code…');
    ajaxForm('#regenForm', 'Generating a new callback token…');

    // Go Live switch (AJAX, no reload)
    $('#goLiveToggle').on('change', function() {
        var $toggle = $(this);
        var wantOn = $toggle.prop('checked');
        function revert() { $toggle.prop('checked', !wantOn); }
        function postToggle() {
            showProgress(wantOn ? 'Going live… enabling M-Pesa payments.' : 'Disabling M-Pesa payments…');
            $.post('mpesa-setup.php', { action: 'set_enabled', ajax: 1, vc_csrf: VC_CSRF, enabled: wantOn ? 1 : '' }, function(res) {
                hideProgress();
                if (res && res.state) applyState(res.state);
                if (window.AppAlert) {
                    if (res && res.success) { AppAlert.success(res.message); }
                    else { AppAlert.error((res && res.message) || 'Could not update Go Live state.'); revert(); }
                } else if (!res || !res.success) { revert(); }
                refreshRecent();
            }, 'json').fail(function() {
                hideProgress();
                revert();
                if (window.AppAlert) { AppAlert.error('Could not reach the server. Please try again.', 'Network Error'); }
            });
        }
        if (wantOn) {
            if (currentState && !currentState.tested) {
                revert();
                if (window.AppAlert) { AppAlert.warning('Run a successful Test Connection first — then you can go live.', 'Not tested yet'); }
                return;
            }
            if (window.AppAlert) {
                AppAlert.confirm({
                    title: 'Go Live with M-Pesa?',
                    text: 'STK Push checkouts and instant webhook verification will become active for this business immediately.',
                    confirmText: 'Yes, Go Live', cancelText: 'Not yet'
                }).then(function(result) { if (result.isConfirmed) { postToggle(); } else { revert(); } });
            } else {
                postToggle();
            }
        } else {
            postToggle();
        }
    });

    function syncType() {
        var t = $('input[name="payment_type"]:checked').val() || 'paybill';
        $('#tillWrap').toggle(t === 'buygoods');
    }
    $('input[name="payment_type"]').on('change', syncType);
    syncType();

    $('#btnCopyCallback').on('click', function() {
        var input = document.getElementById('callbackUrlInput');
        input.select();
        if (navigator.clipboard) { navigator.clipboard.writeText(input.value); }
        if (window.AppAlert) { AppAlert.success('Callback URL copied.'); }
    });

    // Keep recent transactions fresh without reloading (e.g. after a test push completes).
    setInterval(refreshRecent, 15000);
});
</script>
