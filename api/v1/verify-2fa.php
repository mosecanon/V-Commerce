<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/auth.php';

require_post();
check_csrf();

$uid = (int)($_SESSION['pre_2fa_uid'] ?? 0);
if (!$uid) json_err('No verification session. Please sign in again.', 403);
rate_limit('2fa', 'u' . $uid, 10, 600);

$code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
if (strlen($code) !== 6) json_err('Enter the 6-digit code.');

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) json_err('Account not found.', 404);

if (!otp_verify('login', 'u' . $uid, $code)) {
    json_err('Invalid or expired code.', 422);
}

establish_session($pdo, $user);
resolve_branch($pdo, $user);
json_ok(['status' => 'success']);