<?php
declare(strict_types=1);

/**
 * Shared bootstrap for all api/v1 endpoints.
 * Provides: hardened session, PDO ($pdo), Predis client (rate limiting,
 * OTPs, OAuth state), CSRF guard, and durable email jobs in job_queue.
 */

define('API_ROOT', dirname(__DIR__));              // .../api
define('APP_ROOT', dirname(API_ROOT));             // project root (signup.php etc.)
define('VENDOR_AUTOLOAD', APP_ROOT . '/vendor/autoload.php');

if (is_file(VENDOR_AUTOLOAD)) {
    require_once VENDOR_AUTOLOAD;                  // Predis / PHPMailer
}
require_once APP_ROOT . '/inc/dbconn.php';         // provides $pdo

/* ------------------------------- session ------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

/* ------------------------------- config ------------------------------- */
define('GOOGLE_CLIENT_ID',     getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI',  getenv('GOOGLE_REDIRECT_URI') ?: '');
define('APP_URL', rtrim((string)(getenv('APP_URL') ?: ''), '/'));

/* ------------------------------- responses ------------------------------- */
function json_ok(array $data = []): never {
    echo json_encode(['success' => true] + $data, JSON_UNESCAPED_SLASHES);
    exit;
}
function json_err(string $message, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

/* ------------------------------- request guards ------------------------------- */
function require_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_err('Method not allowed', 405);
}
function check_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        json_err('Invalid or missing CSRF token', 403);
    }
}
function client_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/* ------------------------------- redis (ephemeral data only) ------------------------------- */
function redis(): Predis\Client {
    static $r = null;
    if ($r instanceof Predis\Client) return $r;
    if (!class_exists('Predis\Client')) {
        json_err('Predis library missing. Run: composer require predis/predis', 500);
    }
    try {
        $r = new Predis\Client([
            'scheme' => 'tcp',
            'host'   => getenv('REDIS_HOST') ?: '127.0.0.1',
            'port'   => (int)(getenv('REDIS_PORT') ?: 6379),
        ]);
        $r->ping();
    } catch (Throwable $e) {
        error_log('Redis unavailable: ' . $e->getMessage());
        json_err('Service temporarily unavailable', 503);
    }
    return $r;
}

/* ------------------------------- rate limiting ------------------------------- */
function rate_limit(string $bucket, string $subject, int $maxAttempts, int $windowSeconds): void {
    $key = 'rl:' . $bucket . ':' . hash('sha256', $subject);
    $r = redis();
    $count = (int)$r->incr($key);
    if ($count === 1) $r->expire($key, $windowSeconds);
    if ($count > $maxAttempts) {
        json_err('Too many attempts. Please wait a few minutes and try again.', 429);
    }
}

/* ------------------------------- OTP (hashed, expiring, attempt-limited) ------------------------------- */
function otp_issue(string $purpose, string $subject, string $email): string {
    $code = (string)random_int(100000, 999999);
    $key  = 'otp:' . $purpose . ':' . hash('sha256', $subject);
    $r = redis();
    $r->hmset($key, [
        'hash'     => password_hash($code, PASSWORD_DEFAULT),
        'attempts' => 0,
        'exp'      => time() + 600,
    ]);
    $r->expire($key, 600); // 10 minutes
    return $code;
}
function otp_verify(string $purpose, string $subject, string $code): bool {
    $key = 'otp:' . $purpose . ':' . hash('sha256', $subject);
    $r = redis();
    if (!$r->exists($key)) return false;
    if ((int)$r->hget($key, 'exp') < time())  { $r->del($key); return false; }
    if ((int)$r->hget($key, 'attempts') >= 5) { $r->del($key); return false; }
    if (!password_verify($code, (string)$r->hget($key, 'hash'))) {
        $r->hincrby($key, 'attempts', 1);
        return false;
    }
    $r->del($key);
    return true;
}

/* ------------------------------- email queue (durable: job_queue table) ------------------------------- */
function queue_email(string $to, string $subject, string $html, int $tenantId = 0): void {
    global $pdo;
    $s = $pdo->prepare("
        INSERT INTO job_queue (job_type, payload, status, tenant_id, attempts, max_attempts, delay_until, created_at)
        VALUES ('send_email', :payload, 'pending', :tenant, 0, 5, NOW(), NOW())
    ");
    $s->execute([
        ':payload' => json_encode(['to' => $to, 'subject' => $subject, 'html' => $html]),
        ':tenant'  => $tenantId,
    ]);
}
function email_template(string $title, string $lead, string $bodyHtml): string {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $l = htmlspecialchars($lead, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<!doctype html><html><body style="margin:0;padding:0;background:#f3f4f6;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:40px 16px;">
<table width="480" cellpadding="0" cellspacing="0" style="max-width:480px;width:100%;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,.08);">
<tr><td style="background:linear-gradient(135deg,#176FB8,#764ba2);padding:32px;text-align:center;">
<span style="color:#fff;font-size:22px;font-weight:800;letter-spacing:-.5px;">V-Commerce</span></td></tr>
<tr><td style="padding:36px 32px;text-align:center;">
<h1 style="margin:0 0 12px;font-size:20px;color:#111827;">{$t}</h1>
<p style="margin:0 0 24px;color:#6b7280;font-size:14px;line-height:1.6;">{$l}</p>
{$bodyHtml}
<p style="margin:24px 0 0;color:#9ca3af;font-size:12px;">This request expires in <strong>10 minutes</strong>. If you did not request it, you can safely ignore this email.</p>
</td></tr>
<tr><td style="padding:20px;text-align:center;background:#f9fafb;color:#9ca3af;font-size:11px;">&copy; Veen Africa &middot; V-Commerce</td></tr>
</table></td></tr></table></body></html>
HTML;
}
function email_otp(string $to, string $code, string $purpose, int $tenantId = 0): void {
    $map = [
        'login' => ['Your login verification code', 'Enter this code to finish signing in to your V-Commerce account.'],
        'reg'   => ['Confirm your email address',   'Welcome to V-Commerce. Enter this code to verify your email and activate your workspace.'],
    ];
    [$title, $lead] = $map[$purpose] ?? $map['reg'];
    $codeHtml = '<div style="display:inline-block;background:#f0f4ff;border:2px dashed #176FB8;border-radius:12px;padding:14px 34px;font-size:32px;font-weight:800;letter-spacing:10px;color:#176FB8;">' . $code . '</div>';
    queue_email($to, 'V-Commerce - ' . $title, email_template($title, $lead, $codeHtml), $tenantId);
}
function email_reset_link(string $to, string $link, int $tenantId = 0): void {
    $btn = '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:linear-gradient(135deg,#176FB8,#764ba2);color:#fff;text-decoration:none;padding:14px 34px;border-radius:12px;font-weight:700;">Reset my password</a>'
         . '<p style="margin:16px 0 0;color:#9ca3af;font-size:12px;">Or paste this link in your browser:<br>' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</p>';
    queue_email($to, 'V-Commerce - Reset your password', email_template('Reset your password', 'We received a request to reset your V-Commerce password. This link is valid for 30 minutes.', $btn), $tenantId);
}

/* ------------------------------- server-to-server http ------------------------------- */
function http_post_form(string $url, array $fields): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $body = curl_exec($ch);
    if ($body === false) { curl_close($ch); json_err('Failed to contact identity provider', 502); }
    curl_close($ch);
    return (array)json_decode($body, true);
}
function http_get_bearer(string $url, string $token): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
    ]);
    $body = curl_exec($ch);
    if ($body === false) { curl_close($ch); json_err('Failed to contact identity provider', 502); }
    curl_close($ch);
    return (array)json_decode($body, true);
}