<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/auth.php';

/**
 * Google OAuth 2.0 (Authorization Code flow).
 *
 *  ?action=redirect  -> send user to Google consent screen
 *  ?code=&state=     -> callback: exchange code, find-or-create account,
 *                       then either complete login (2FA if privileged)
 *                       or resume onboarding in signup.php
 */

function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text) ?? '';
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text) ?: $text;
    $text = strtolower((string)preg_replace('~[^-\w]+~', '', $text));
    return trim((string)preg_replace('~-+~', '-', $text), '-') ?: 'tenant-' . bin2hex(random_bytes(4));
}

$action = (string)($_GET['action'] ?? '');

if ($action === 'redirect') {
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_REDIRECT_URI === '') {
        json_err('Google sign-in is not configured on this server.', 500);
    }
    $state = bin2hex(random_bytes(16));
    redis()->setex('oa:state:' . $state, 600, session_id());
    $q = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $q);
    exit;
}

/* ------------------------------- callback ------------------------------- */
$state = (string)($_GET['state'] ?? '');
$code  = (string)($_GET['code'] ?? '');
$fail  = function (string $why): never { header('Location: ../signin.php?error=' . urlencode($why)); exit; };

if ($state === '' || $code === '' || !redis()->exists('oa:state:' . $state)) $fail('oauth_state');
redis()->del('oa:state:' . $state);

$tokens = http_post_form('https://oauth2.googleapis.com/token', [
    'code'          => $code,
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code',
]);
if (empty($tokens['access_token'])) $fail('oauth_token');

$info = http_get_bearer('https://openidconnect.googleapis.com/v1/userinfo', (string)$tokens['access_token']);
$email = strtolower((string)($info['email'] ?? ''));
if ($email === '' || empty($info['email_verified'])) $fail('oauth_email');
$name = trim((string)($info['name'] ?? ''));

/* Existing account? -> straight into the normal login funnel. */
$stmt = $pdo->prepare("SELECT u.*, t.status AS tenant_status
                       FROM users u JOIN tenants t ON t.id = u.tenant_id
                       WHERE u.email = ? AND u.deleted_at IS NULL LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    if ($user['tenant_status'] === 'active' && (int)$user['is_email_verified'] && (int)$user['status'] === 1) {
        $s = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $s->execute([(int)$user['id']]);
        if (is_privileged($user)) {
            $_SESSION['pre_2fa_uid']       = (int)$user['id'];
            $_SESSION['pending_2fa_email'] = $email;
            $c = otp_issue('login', 'u' . $user['id'], $email);
            email_otp($email, $c, 'login', (int)$user['tenant_id']);
            header('Location: ../verify.php'); exit;
        }
        establish_session($pdo, $user);
        resolve_branch($pdo, $user);
        header('Location: ../dashboard.php'); exit;
    }
    /* Pending workspace: resume onboarding in signup.php */
    $_SESSION['google_onboard'] = true;
    $_SESSION['pending_email']  = $email;
    $_SESSION['reg_tenant_id']  = (int)$user['tenant_id'];
    $c = otp_issue('reg', $email, $email);
    email_otp($email, $c, 'reg', (int)$user['tenant_id']);
    header('Location: ../signup.php?onboard=1&via=google&email=' . urlencode($email) . '&name=' . urlencode((string)$user['name']));
    exit;
}

/* Brand new user -> create pending workspace + owner, then onboard. */
try {
    $pdo->beginTransaction();

    $business = $name !== '' ? $name . "'s Business" : 'My Business';
    $base = slugify($business); $slug = $base; $i = 1;
    $s = $pdo->prepare('SELECT COUNT(*) FROM tenants WHERE slug = ?');
    while (true) {
        $s->execute([$slug]);
        if ((int)$s->fetchColumn() === 0) break;
        $slug = $base . '-' . (++$i);
    }
    $s = $pdo->prepare("INSERT INTO tenants (name, slug, email, currency, status, onboarding_source, created_at)
                        VALUES (?, ?, ?, 'KES', 'pending', 'google', NOW())");
    $s->execute([$business, $slug, $email]);
    $tenantId = (int)$pdo->lastInsertId();

    $s = $pdo->prepare("INSERT INTO users (tenant_id, name, email, password, role, status, is_email_verified, two_factor_enabled, created_at)
                        VALUES (?, ?, ?, ?, 'owner', 1, 0, 1, NOW())");
    $s->execute([
        $tenantId, $name !== '' ? $name : 'Account Owner', $email,
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),   // unusable random password
    ]);

    grant_owner_permissions($pdo, $tenantId);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('google.php: ' . $e->getMessage());
    $fail('oauth_create');
}

$_SESSION['google_onboard'] = true;
$_SESSION['pending_email']  = $email;
$_SESSION['reg_tenant_id']  = $tenantId;
$c = otp_issue('reg', $email, $email);
email_otp($email, $c, 'reg', $tenantId);
header('Location: ../signup.php?onboard=1&via=google&email=' . urlencode($email) . '&name=' . urlencode($name));
exit;