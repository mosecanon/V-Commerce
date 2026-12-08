<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

require_post();
check_csrf();

$email = strtolower(trim((string)($_POST['email'] ?? '')));
rate_limit('forgot_ip', client_ip(), 5, 600);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Enter a valid email address.');
rate_limit('forgot_email', $email, 3, 600);

/* Always respond identically (no account enumeration). */
$stmt = $pdo->prepare('SELECT id, tenant_id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    /* your schema already has users.password_reset_token / password_reset_expires */
    $token = bin2hex(random_bytes(32));
    $s = $pdo->prepare('UPDATE users SET password_reset_token = ?, password_reset_expires = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
    $s->execute([hash('sha256', $token), (int)$user['id']]);

    $base = APP_URL !== '' ? APP_URL
        : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? ''));
    email_reset_link($email, $base . '/reset-password.php?token=' . $token, (int)$user['tenant_id']);
}

json_ok(['message' => 'If that email exists, a reset link is on its way.']);