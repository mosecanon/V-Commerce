<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/auth.php';

require_post();
check_csrf();
rate_limit('login_ip', client_ip(), 10, 600);

$email    = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '') json_err('Email and password are required.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Enter a valid email address.');
rate_limit('login_email', $email, 5, 600);

$stmt = $pdo->prepare("
    SELECT u.*, t.status AS tenant_status
    FROM users u
    JOIN tenants t ON t.id = u.tenant_id
    WHERE u.email = ? AND u.deleted_at IS NULL
    LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

function log_attempt(PDO $pdo, array $user, string $email, bool $success, ?string $reason): void {
    $s = $pdo->prepare("INSERT INTO login_attempts (tenant_id, user_id, email, ip_address, user_agent, success, failure_reason)
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $s->execute([
        $user ? (int)$user['tenant_id'] : 0,
        $user ? (int)$user['id'] : null,
        $email, client_ip(), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        $success ? 1 : 0, $reason,
    ]);
}

if (!$user) {
    log_attempt($pdo, null, $email, false, 'email_not_found');
    json_err('No account was found with this email address. Please check the spelling — or create an account if you\'re new here.', 401);
}
if (!password_verify($password, (string)$user['password'])) {
    log_attempt($pdo, $user, $email, false, 'wrong_password');
    json_err('Incorrect password for this account. Please try again — if you\'ve forgotten it, use Forgot Password.', 401);
}
if ((int)$user['status'] !== 1) {
    log_attempt($pdo, $user, $email, false, 'account_disabled');
    json_err('This account has been disabled. Contact support.', 403);
}
if ($user['tenant_status'] !== 'active') {
    log_attempt($pdo, $user, $email, false, 'tenant_inactive');
    json_err('Your workspace is not active yet. Please complete registration.', 403);
}
if (!(int)$user['is_email_verified']) {
    log_attempt($pdo, $user, $email, false, 'email_unverified');
    json_err('Please verify your email address before signing in.', 403);
}

log_attempt($pdo, $user, $email, true, null);
finish_login($pdo, $user);