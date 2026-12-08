<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/auth.php';

require_post();
check_csrf();
rate_limit('register_ip', client_ip(), 30, 600);

$action = (string)($_POST['action'] ?? '');

function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text) ?? '';
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text) ?: $text;
    $text = strtolower((string)preg_replace('~[^-\w]+~', '', $text));
    $text = trim((string)preg_replace('~-+~', '-', $text), '-');
    return $text !== '' ? $text : 'tenant-' . bin2hex(random_bytes(4));
}

try {
    /* ---------------------------------------------------------- 1. tenant */
    if ($action === 'create_tenant') {
        $name     = trim((string)($_POST['company_name'] ?? ''));
        $industry = trim((string)($_POST['industry'] ?? ''));
        $phone    = trim((string)($_POST['company_phone'] ?? ''));
        $email    = strtolower(trim((string)($_POST['company_email'] ?? '')));
        $address  = trim((string)($_POST['company_address'] ?? ''));
        $country  = trim((string)($_POST['country'] ?? ''));          // country NAME (tenants.country is varchar(100))
        $currency = strtoupper(trim((string)($_POST['currency'] ?? 'KES')));

        if ($name === '') json_err('Business name is required.');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Business email is not valid.');
        if ($email !== '') {
            $s = $pdo->prepare('SELECT COUNT(*) FROM tenants WHERE email = ?');
            $s->execute([$email]);
            if ((int)$s->fetchColumn() > 0) json_err('This company email is already registered. Try signing in instead.');
            $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $s->execute([$email]);
            if ((int)$s->fetchColumn() > 0) json_err('This email belongs to a user account. Please use a different business email.');
        }

        $baseSlug = slugify($name);
        $slug = $baseSlug; $i = 1;
        $s = $pdo->prepare('SELECT COUNT(*) FROM tenants WHERE slug = ?');
        while (true) {
            $s->execute([$slug]);
            if ((int)$s->fetchColumn() === 0) break;
            $slug = $baseSlug . '-' . (++$i);
        }

        $source = !empty($_SESSION['google_onboard']) ? 'google' : 'manual';
        $s = $pdo->prepare("
            INSERT INTO tenants (name, slug, industry, phone, email, address, country, currency, status, onboarding_source, created_at)
            VALUES (:name, :slug, :industry, :phone, :email, :address, :country, :currency, 'pending', :src, NOW())
        ");
        $s->execute([
            ':name' => $name, ':slug' => $slug, ':industry' => $industry, ':phone' => $phone,
            ':email' => $email !== '' ? $email : null, ':address' => $address, ':country' => $country !== '' ? $country : null,
            ':currency' => $currency, ':src' => $source,
        ]);
        $tenantId = (int)$pdo->lastInsertId();
        $_SESSION['reg_tenant_id'] = $tenantId;
        json_ok(['tenant_id' => $tenantId]);
    }

    /* ---------------------------------------------------------- 2. admin user (+ OTP dispatch) */
    if ($action === 'create_user') {
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $name     = trim((string)($_POST['admin_name'] ?? ''));
        $email    = strtolower(trim((string)($_POST['admin_email'] ?? '')));
        $password = (string)($_POST['admin_password'] ?? '');

        if (!$tenantId) json_err('Missing tenant reference.');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('A valid name and email are required.');

        /* Google onboarding: user row already exists (created by google.php) — just update the name. */
        if (!empty($_SESSION['google_onboard']) && hash_equals((string)$_SESSION['pending_email'], $email)) {
            $s = $pdo->prepare('UPDATE users SET name = ? WHERE email = ? AND tenant_id = ?');
            $s->execute([$name, $email, $tenantId]);
            $code = otp_issue('reg', $email, $email);
            email_otp($email, $code, 'reg', $tenantId);
            json_ok(['user_id' => 0, 'otp_sent' => true]);
        }

        if ($password === '') json_err('Password is required.');
        if (strlen($password) < 8) json_err('Password must be at least 8 characters.');
        rate_limit('reg_email', $email, 5, 600);

        $pdo->beginTransaction();
        try {
            /* users.email is UNIQUE in your schema — the DB is the final race-condition guard */
            $s = $pdo->prepare("INSERT INTO users (tenant_id, name, email, password, role, status, is_email_verified, two_factor_enabled, created_at)
                                VALUES (:t, :n, :e, :p, 'owner', 1, 0, 1, NOW())");
            $s->execute([
                ':t' => $tenantId, ':n' => $name, ':e' => $email,
                ':p' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int)$pdo->lastInsertId();

            grant_owner_permissions($pdo, $tenantId);   // shared 'owner' role + all permissions, idempotent
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                json_err('This email is already registered. Try signing in instead.');
            }
            throw $e;
        }

        $_SESSION['pending_email'] = $email;
        $code = otp_issue('reg', $email, $email);
        email_otp($email, $code, 'reg', $tenantId);
        json_ok(['user_id' => $userId, 'otp_sent' => true]);
    }

    /* ---------------------------------------------------------- resend OTP */
    if ($action === 'resend_otp') {
        rate_limit('resend', client_ip(), 3, 600);
        $email = (string)($_SESSION['pending_email'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('No pending registration found.');
        $code = otp_issue('reg', $email, $email);
        email_otp($email, $code, 'reg', (int)($_SESSION['reg_tenant_id'] ?? 0));
        json_ok(['resent' => true]);
    }

    /* ---------------------------------------------------------- verify email */
    if ($action === 'verify_email') {
        $email = (string)($_SESSION['pending_email'] ?? '');
        $code  = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        if ($email === '') json_err('No pending registration found.');
        if (!otp_verify('reg', $email, $code)) json_err('Invalid or expired code.', 422);
        $s = $pdo->prepare('UPDATE users SET is_email_verified = 1 WHERE email = ?');
        $s->execute([$email]);
        json_ok(['verified' => true]);
    }

    /* ---------------------------------------------------------- 3. settings (skippable) */
    if ($action === 'save_settings') {
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        if (!$tenantId) json_err('Missing tenant reference.');
        $tax    = is_numeric($_POST['default_tax'] ?? null) ? (float)$_POST['default_tax'] : null;
        $prefix = trim((string)($_POST['receipt_prefix'] ?? ''));
        $s = $pdo->prepare('UPDATE tenants SET default_tax_rate = :tax, receipt_prefix = :prefix WHERE id = :id');
        $s->execute([':tax' => $tax, ':prefix' => $prefix, ':id' => $tenantId]);
        json_ok();
    }

    /* ---------------------------------------------------------- 4. complete (requires verified email) */
    if ($action === 'complete_registration') {
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $planId   = (int)($_POST['plan'] ?? 0);
        if (!$tenantId) json_err('Missing tenant reference.');
        if (!$planId)   json_err('Please select a plan.');

        $s = $pdo->prepare('SELECT id, is_email_verified FROM users WHERE tenant_id = ? ORDER BY id ASC LIMIT 1');
        $s->execute([$tenantId]);
        $owner = $s->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$owner || !(int)$owner['is_email_verified']) {
            json_err('Please verify the administrator email before completing registration.', 403);
        }

        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare('SELECT tier_id, tier_name, max_users, is_trial, trial_days FROM pricing_tiers WHERE tier_id = ? AND is_active = 1 LIMIT 1');
            $s->execute([$planId]);
            $plan = $s->fetch(PDO::FETCH_ASSOC);
            if (!$plan) throw new RuntimeException('Selected plan not found or inactive.');

            $status    = $plan['is_trial'] ? 'trialing' : 'active';
            $trialDays = !empty($plan['trial_days']) ? (int)$plan['trial_days'] : (function_exists('get_system_trial_days') ? get_system_trial_days($pdo) : 30);
            $trialEnd  = $plan['is_trial'] ? date('Y-m-d', strtotime("+{$trialDays} days")) : null;
            $s = $pdo->prepare("INSERT INTO subscriptions (tenant_id, plan_id, status, start_date, trial_end, created_at)
                                VALUES (?, ?, ?, CURDATE(), ?, NOW())");
            $s->execute([$tenantId, (int)$plan['tier_id'], $status, $trialEnd]);
            $s = $pdo->prepare("UPDATE tenants SET status = 'active', activated_at = NOW() WHERE id = ?");
            $s->execute([$tenantId]);
            $pdo->commit();

            // Create default branch for new tenant
            $branchStmt = $pdo->prepare("INSERT INTO branches (tenant_id, name, is_default, logo, status) VALUES (?, ?, 1, '', 1)");
            $branchStmt->execute([$tenantId, 'Main Branch']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        unset($_SESSION['google_onboard'], $_SESSION['pending_email'], $_SESSION['reg_tenant_id']);
        json_ok([
            'subscription' => true,
            'plan'         => $plan['tier_name'],
            'max_users'    => $plan['max_users'],
            'redirect'     => 'signin.php?registered=1',
        ]);
    }

    json_err('Unknown action', 404);
} catch (Throwable $e) {
    error_log('register.php: ' . $e->getMessage());
    json_err($e->getMessage() ?: 'Something went wrong. Please try again.', 500);
}