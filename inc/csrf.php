<?php
/**
 * Minimal CSRF helper for form POSTs (support centre + M-Pesa credential forms).
 * Token lives server-side in the session; verified with hash_equals().
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function vc_csrf_token(): string
{
    if (empty($_SESSION['vc_csrf_token'])) {
        $_SESSION['vc_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['vc_csrf_token'];
}

function vc_csrf_field(): string
{
    return '<input type="hidden" name="vc_csrf" value="' . htmlspecialchars(vc_csrf_token(), ENT_QUOTES) . '">';
}

function vc_csrf_check(): bool
{
    $given = trim((string)($_POST['vc_csrf'] ?? ''));
    $known = (string)($_SESSION['vc_csrf_token'] ?? '');
    return $known !== '' && $given !== '' && hash_equals($known, $given);
}

function vc_csrf_rotate(): void
{
    $_SESSION['vc_csrf_token'] = bin2hex(random_bytes(32));
}
