<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

require_post();
check_csrf();

$token    = (string)($_POST['token'] ?? '');
$password = (string)($_POST['password'] ?? '');
$confirm  = (string)($_POST['password_confirm'] ?? '');
rate_limit('reset_ip', client_ip(), 10, 600);

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) json_err('Invalid reset link.');
if (strlen($password) < 8) json_err('Password must be at least 8 characters.');
if ($password !== $confirm) json_err('Passwords do not match.');

$stmt = $pdo->prepare('SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW() AND deleted_at IS NULL LIMIT 1');
$stmt->execute([hash('sha256', $token)]);
$userId = $stmt->fetchColumn();
if (!$userId) json_err('This reset link is invalid or has expired. Please request a new one.', 410);

$pdo->beginTransaction();
try {
    $s = $pdo->prepare('UPDATE users
                        SET password = ?, password_changed_at = NOW(),
                            password_reset_token = NULL, password_reset_expires = NULL
                        WHERE id = ?');
    $s->execute([password_hash($password, PASSWORD_DEFAULT), (int)$userId]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

json_ok(['redirect' => 'signin.php?reset=1']);