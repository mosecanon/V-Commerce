<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

include_once 'inc/dbconn.php';
include_once 'inc/config.php';
include_once 'inc/helpers.php';

global $pdo, $connection;
if (!isset($pdo) || !$pdo) {
    $pdo = function_exists('getPDO') ? getPDO() : null;
}
$systemTrialDays = function_exists('get_system_trial_days') ? get_system_trial_days($pdo) : 30;

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$viaGoogle   = (isset($_GET['via']) && $_GET['via'] === 'google') || !empty($_SESSION['google_onboard']);
$noCompany   = !empty($_GET['no_company']) || !empty($_SESSION['unlinked_user_id']) || !empty($_SESSION['existing_user_id']);
$googleEmail = trim($_GET['email'] ?? $_SESSION['pending_email'] ?? $_SESSION['unlinked_email'] ?? '');
$googleName  = trim($_GET['name'] ?? $_SESSION['unlinked_name'] ?? '');

$resumeToken = trim($_GET['resume'] ?? $_GET['resume_token'] ?? '');
$resumedTenant = null;
if (!empty($resumeToken)) {
    try {
        $rStmt = $pdo->prepare("
            SELECT t.* 
            FROM tenants t 
            WHERE t.abandoned_resume_token = ? 
              AND (t.status = 'pending' OR t.status IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM users u WHERE u.tenant_id = t.id AND u.deleted_at IS NULL
              )
            LIMIT 1
        ");
        $rStmt->execute([$resumeToken]);
        $resumedTenant = $rStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

$plans = [];
try {
    $stmt = $pdo->query("SELECT * FROM pricing_tiers WHERE is_active = 1 ORDER BY tier_id ASC");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - V-Commerce 2.0</title>
    <link rel="icon" type="image/x-icon" href="<?= url('assets/img/favicon.ico') ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #176FB8 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 16px 14px;
            color: #1e293b;
        }

        .container {
            max-width: 780px;
            width: 100%;
            margin: auto;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.1);
            overflow: hidden;
        }

        /* ---------------- Header ---------------- */
        .header {
            background: linear-gradient(135deg, #176FB8 0%, #0f4c7d 60%, #0a3355 100%);
            padding: 18px 24px 14px 24px;
            text-align: center;
            position: relative;
            overflow: hidden;
            color: #ffffff;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 180px;
            height: 180px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .header-logo-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 4px;
            position: relative;
            z-index: 2;
        }

        .header-logo-img {
            height: 34px;
            width: auto;
            max-width: 170px;
            object-fit: contain;
            display: inline-block;
        }

        .badge-v {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 7px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            color: #ffffff;
            vertical-align: middle;
        }

        .subtitle {
            color: rgba(255, 255, 255, 0.88);
            font-size: 0.82rem;
            font-weight: 400;
            position: relative;
            z-index: 2;
        }

        /* ---------------- Progress Bar ---------------- */
        .progress-bar {
            display: flex;
            justify-content: space-between;
            padding: 10px 24px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .progress-step {
            flex: 1;
            text-align: center;
            position: relative;
        }

        .progress-step::before {
            content: '';
            position: absolute;
            top: 13px;
            left: 50%;
            width: 100%;
            height: 2px;
            background: #e2e8f0;
            z-index: 0;
        }

        .progress-step:first-child::before {
            left: 50%;
            width: 50%;
        }

        .progress-step:last-child::before {
            width: 50%;
        }

        .progress-step.active::before,
        .progress-step.completed::before {
            background: #176FB8;
        }

        .step-number {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #ffffff;
            border: 2px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.74rem;
            color: #64748b;
            margin-bottom: 2px;
            position: relative;
            z-index: 1;
            transition: all 0.2s ease;
        }

        .progress-step.active .step-number {
            background: #176FB8;
            border-color: #176FB8;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(23, 111, 184, 0.35);
            transform: scale(1.08);
        }

        .progress-step.completed .step-number {
            background: #10b981;
            border-color: #10b981;
            color: #ffffff;
        }

        .step-label {
            font-size: 0.72rem;
            color: #64748b;
            font-weight: 500;
        }

        .progress-step.active .step-label {
            color: #176FB8;
            font-weight: 700;
        }

        /* ---------------- Form Content ---------------- */
        .form-content {
            padding: 18px 24px 14px 24px;
        }

        .step-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
            letter-spacing: -0.2px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 14px;
            margin-bottom: 12px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            font-size: 0.76rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
        }

        label .required {
            color: #ef4444;
            margin-left: 2px;
        }

        input, select, textarea {
            padding: 7px 11px;
            border: 1.5px solid #cbd5e1;
            border-radius: 7px;
            font-size: 0.84rem;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            height: 36px;
        }

        textarea {
            height: 52px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #176FB8;
            box-shadow: 0 0 0 3px rgba(23, 111, 184, 0.15);
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%236B7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 32px;
        }

        /* ---------------- Google Button & Divider ---------------- */
        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 38px;
            padding: 8px 14px;
            border-radius: 7px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-google:hover {
            border-color: #176FB8;
            background: #f8fafc;
            color: #0f172a;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 10px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider span {
            padding: 0 12px;
            color: #94a3b8;
            font-size: 0.74rem;
            font-weight: 500;
        }

        /* ---------------- Banners ---------------- */
        .resume-company-banner,
        .google-connected-banner,
        .no-company-banner {
            padding: 9px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.8rem;
        }

        /* ---------------- Packages ---------------- */
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 14px;
        }

        .package-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 12px;
            cursor: pointer;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .package-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #176FB8;
            transform: scaleX(0);
            transition: transform 0.25s ease;
        }

        .package-card:hover {
            transform: translateY(-2px);
            border-color: #176FB8;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        }

        .package-card.selected {
            border-color: #176FB8;
            background: #f0f7fc;
            box-shadow: 0 4px 14px rgba(23, 111, 184, 0.16);
        }

        .package-card.selected::before {
            transform: scaleX(1);
        }

        .package-badge {
            display: inline-block;
            padding: 2px 8px;
            background: #10b981;
            color: #ffffff;
            font-size: 0.65rem;
            font-weight: 700;
            border-radius: 12px;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .package-name {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .package-price {
            font-size: 1.35rem;
            font-weight: 800;
            color: #176FB8;
            margin-bottom: 2px;
        }

        .package-period {
            color: #64748b;
            font-size: 0.74rem;
            margin-bottom: 10px;
        }

        .package-features {
            list-style: none;
            margin-bottom: 6px;
        }

        .package-features li {
            padding: 4px 0;
            color: #475569;
            font-size: 0.74rem;
            display: flex;
            align-items: flex-start;
        }

        .package-features li::before {
            content: '✓';
            color: #10b981;
            font-weight: 700;
            margin-right: 6px;
            font-size: 0.8rem;
        }

        /* ---------------- Billing Switch ---------------- */
        .billing-toggle-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 14px;
        }

        .billing-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: color 0.2s;
        }

        .billing-label.active {
            color: #0f172a;
        }

        .billing-switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .billing-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #cbd5e1;
            transition: .25s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .25s;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        input:checked + .slider {
            background: #176FB8;
        }

        input:checked + .slider:before {
            transform: translateX(20px);
        }

        /* ---------------- Checkbox & Password ---------------- */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #176FB8;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            font-weight: 400;
            color: #475569;
            font-size: 0.78rem;
        }

        .checkbox-group a {
            color: #176FB8;
            text-decoration: none;
            font-weight: 600;
        }

        .password-strength {
            height: 3px;
            background: #e2e8f0;
            border-radius: 2px;
            margin-top: 4px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { width: 33%; background: #ef4444; }
        .strength-medium { width: 66%; background: #f59e0b; }
        .strength-strong { width: 100%; background: #10b981; }

        /* ---------------- Buttons ---------------- */
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 14px;
        }

        .btn {
            flex: 1;
            height: 38px;
            padding: 8px 18px;
            border: none;
            border-radius: 7px;
            font-size: 0.86rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-family: inherit;
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .btn-secondary:hover:not(:disabled) {
            background: #e2e8f0;
            color: #1e293b;
        }

        .btn-primary {
            background: #176FB8;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(23, 111, 184, 0.25);
        }

        .btn-primary:hover:not(:disabled) {
            background: #0f4c7d;
            box-shadow: 0 4px 12px rgba(23, 111, 184, 0.35);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* ---------------- Footer ---------------- */
        .footer-link {
            text-align: center;
            padding: 10px 20px;
            color: #64748b;
            font-size: 0.8rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .footer-link a {
            color: #176FB8;
            text-decoration: none;
            font-weight: 600;
            margin-left: 3px;
        }

        .footer-link a:hover {
            text-decoration: underline;
        }

        .step {
            display: none;
        }

        .step.active {
            display: block;
            animation: fadeIn 0.25s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .d-none {
            display: none !important;
        }

        @media (max-width: 640px) {
            .form-grid,
            .packages-grid {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 14px 18px;
            }

            .form-content {
                padding: 14px 18px;
            }

            .progress-bar {
                padding: 8px 12px;
            }

            .step-label {
                font-size: 0.68rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <!-- Header with Official V-Commerce Logo -->
            <div class="header">
                <div class="header-logo-row">
                    <img src="<?= url('images/v-commerce-white-logo.webp') ?>" alt="V-Commerce" class="header-logo-img" onerror="this.onerror=null; this.src='<?= url('images/v-commerce-white-logo.png') ?>';">
                    <span class="badge-v">2.0</span>
                </div>
                <div class="subtitle">Unified Business, POS &amp; Inventory Suite — Step-by-Step Setup</div>
            </div>

            <!-- Compact Progress Bar -->
            <div class="progress-bar">
                <div class="progress-step active" data-step="1">
                    <div class="step-number">1</div>
                    <div class="step-label">Business</div>
                </div>
                <div class="progress-step" data-step="2">
                    <div class="step-number">2</div>
                    <div class="step-label">Admin</div>
                </div>
                <div class="progress-step" data-step="3">
                    <div class="step-number">3</div>
                    <div class="step-label">Settings</div>
                </div>
                <div class="progress-step" data-step="4">
                    <div class="step-number">4</div>
                    <div class="step-label">Package</div>
                </div>
            </div>

            <div class="form-content">
                <!-- Hidden fields -->
                <input type="hidden" id="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                <input type="hidden" id="tenant_id" value="<?= !empty($resumedTenant['id']) ? (int)$resumedTenant['id'] : '' ?>">
                <input type="hidden" id="resumed_mode" value="<?= !empty($resumedTenant) ? '1' : '0' ?>">
                <input type="hidden" id="via_google" value="<?= $viaGoogle ? '1' : '0' ?>">
                <input type="hidden" id="google_name" value="<?= htmlspecialchars($googleName) ?>">
                <input type="hidden" id="google_email" value="<?= htmlspecialchars($googleEmail) ?>">

                <?php if (!empty($resumedTenant)): ?>
                <div class="resume-company-banner" style="background: #f0f7fc; border: 1.5px solid #176FB8; color: #0c4a79;">
                    <span style="font-size: 20px; line-height: 1;">🎉</span>
                    <div>
                        <div style="font-weight: 700; color: #176FB8;">Welcome back to complete your registration!</div>
                        <div>Your store profile for <strong><?= htmlspecialchars($resumedTenant['name']) ?></strong> is loaded. Enter your administrator details to finish setup.</div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($viaGoogle): ?>
                <div class="google-connected-banner" style="background: #f0f7fc; border: 1px solid #bae6fd;">
                    <svg width="20" height="20" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                    <div>
                        <div style="font-weight: 700; color: #0f172a;">Signed in with Google: <?= htmlspecialchars($googleEmail) ?></div>
                        <div style="color: #176FB8;">Fast-Track Registration: Enter your Company name &amp; Industry to proceed!</div>
                    </div>
                </div>
                <?php else: ?>
                <div class="google-signup-box" style="margin-bottom: 12px;">
                    <a href="<?= url('auth/google') ?>?mode=signup" class="btn-google">
                        <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                        <span>Sign up with Google (Fast-Track Onboarding)</span>
                    </a>
                    <div class="divider">
                        <span>Or register with business details</span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($noCompany): ?>
                <div class="no-company-banner" style="background: #fffbeb; border: 1.5px solid #f59e0b; color: #92400e;">
                    <span style="font-size: 20px; line-height: 1;">🏢</span>
                    <div>
                        <div style="font-weight: 700; color: #b45309;">No Company Account Linked</div>
                        <div>Your user account is ready! Please enter your company details below to register and link your new business workspace.</div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Step 1: Business Details -->
                <div class="step active" data-step="1">
                    <h2 class="step-title">Business Details</h2>
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Business / Company Name <span class="required">*</span></label>
                            <input type="text" id="company_name" placeholder="Enter your business name" value="<?= htmlspecialchars($resumedTenant['name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Industry <span class="required">*</span></label>
                            <?php
                            $currInd = $resumedTenant['industry'] ?? '';
                            $presetIndustries = ['professional_services', 'trading_distribution', 'manufacturing', 'wholesale_retail', 'hospitality', 'healthcare', 'education', 'logistics', 'construction', 'technology', 'nonprofit'];
                            $isCustomIndustry = ($currInd !== '' && $currInd !== 'other' && !in_array($currInd, $presetIndustries, true));
                            ?>
                            <select id="industry" required>
                                <option value="">Select industry</option>
                                <option value="professional_services" <?= $currInd === 'professional_services' ? 'selected' : '' ?>>Professional Services</option>
                                <option value="trading_distribution" <?= $currInd === 'trading_distribution' ? 'selected' : '' ?>>Trading & Distribution</option>
                                <option value="manufacturing" <?= $currInd === 'manufacturing' ? 'selected' : '' ?>>Manufacturing</option>
                                <option value="wholesale_retail" <?= $currInd === 'wholesale_retail' ? 'selected' : '' ?>>Wholesale & Retail</option>
                                <option value="hospitality" <?= $currInd === 'hospitality' ? 'selected' : '' ?>>Hospitality & Leisure</option>
                                <option value="healthcare" <?= $currInd === 'healthcare' ? 'selected' : '' ?>>Healthcare</option>
                                <option value="education" <?= $currInd === 'education' ? 'selected' : '' ?>>Education</option>
                                <option value="logistics" <?= $currInd === 'logistics' ? 'selected' : '' ?>>Logistics & Transportation</option>
                                <option value="construction" <?= $currInd === 'construction' ? 'selected' : '' ?>>Construction & Real Estate</option>
                                <option value="technology" <?= $currInd === 'technology' ? 'selected' : '' ?>>Technology & Digital Services</option>
                                <option value="nonprofit" <?= $currInd === 'nonprofit' ? 'selected' : '' ?>>Non-Profit / Organization</option>
                                <option value="other" <?= ($currInd === 'other' || $isCustomIndustry) ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group full-width" id="industryOtherWrap" style="display:<?= ($currInd === 'other' || $isCustomIndustry) ? 'block' : 'none' ?>">
                            <label>Tell us what your business does <span class="required">*</span></label>
                            <input type="text" id="industry_other" maxlength="255" placeholder="e.g. Agro-processing — milling &amp; packaging maize flour for wholesale distribution" value="<?= $isCustomIndustry ? htmlspecialchars($currInd) : '' ?>">
                            <small style="color:#64748b">Your business will be saved under this category.</small>
                        </div>

                        <div class="form-group">
                            <label>Business Phone</label>
                            <input type="tel" id="company_phone" placeholder="+254 700 000 000" value="<?= htmlspecialchars($resumedTenant['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Business Email <span class="required">*</span></label>
                            <input type="email" id="company_email" placeholder="business@example.com" value="<?= htmlspecialchars(!empty($resumedTenant['email']) ? $resumedTenant['email'] : $googleEmail) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <?php $currCountry = strtolower($resumedTenant['country'] ?? 'ke'); ?>
                            <select id="country">
                                <option value="">Select country</option>
                                <option value="ke" <?= ($currCountry === 'ke' || $currCountry === 'kenya') ? 'selected' : '' ?>>Kenya</option>
                                <option value="us" <?= ($currCountry === 'us' || $currCountry === 'united states') ? 'selected' : '' ?>>United States</option>
                                <option value="uk" <?= ($currCountry === 'uk' || $currCountry === 'united kingdom') ? 'selected' : '' ?>>United Kingdom</option>
                                <option value="ug" <?= ($currCountry === 'ug' || $currCountry === 'uganda') ? 'selected' : '' ?>>Uganda</option>
                                <option value="tz" <?= ($currCountry === 'tz' || $currCountry === 'tanzania') ? 'selected' : '' ?>>Tanzania</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label>Address</label>
                            <textarea id="company_address" rows="2" placeholder="Enter business address"><?= htmlspecialchars($resumedTenant['address'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full-width">
                            <label>Currency</label>
                            <?php $currCurr = strtolower($resumedTenant['currency'] ?? 'kes'); ?>
                            <select id="currency">
                                <option value="kes" <?= $currCurr === 'kes' ? 'selected' : '' ?>>KES - Kenyan Shilling</option>
                                <option value="usd" <?= $currCurr === 'usd' ? 'selected' : '' ?>>USD - US Dollar</option>
                                <option value="eur" <?= $currCurr === 'eur' ? 'selected' : '' ?>>EUR - Euro</option>
                                <option value="gbp" <?= $currCurr === 'gbp' ? 'selected' : '' ?>>GBP - British Pound</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary">
                            Next
                            <span>→</span>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Administrator -->
                <div class="step" data-step="2">
                    <h2 class="step-title">Administrator Account</h2>
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" id="admin_name" placeholder="Enter your full name" required>
                        </div>
                        <div class="form-group full-width">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" id="admin_email" placeholder="your.email@example.com" required>
                            <div class="checkbox-group" style="margin-top: 6px;">
                                <input type="checkbox" id="use_business_email">
                                <label for="use_business_email">Use business email from Step 1</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Password <span class="required">*</span></label>
                            <input type="password" id="password" placeholder="Create a strong password" required>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="strengthBar"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password <span class="required">*</span></label>
                            <input type="password" id="admin_password_confirm" placeholder="Re-enter password" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-secondary">
                            <span>←</span>
                            Back
                        </button>
                        <button class="btn btn-primary">
                            Next
                            <span>→</span>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Business Settings -->
                <div class="step" data-step="3">
                    <h2 class="step-title">Business Settings (Optional)</h2>
                    <p class="text-muted" style="font-size: 0.78rem; color: #64748b; margin-bottom: 12px;">You can configure these now or easily update them anytime in Company Settings.</p>
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label style="margin-bottom: 6px;">What will you use V-Commerce for? (Select primary goals)</label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 8px;">
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="invoicing" checked style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>📄 Invoicing &amp; Billing</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="pos" checked style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>💻 POS &amp; Register</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="quotations" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>📋 Quotations</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="inventory" checked style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>📦 Inventory</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="customers" checked style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>👥 Customers</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="expenses" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>💸 Expenses</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="hr" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>🪪 HR &amp; Staff</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="communication" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>💬 Chat &amp; Email</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="projects" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>📁 Projects &amp; Tasks</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="services" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>🛠️ Services &amp; Job Cards</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px; cursor: pointer; background: #ffffff; font-size: 0.78rem; font-weight: 500;">
                                    <input type="checkbox" name="onboard_goals" value="logistics" style="width: 15px; height: 15px; accent-color: #176FB8;">
                                    <span>🚚 Logistics &amp; Freight</span>
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Default Tax Rate (%)</label>
                            <input type="number" id="default_tax" placeholder="16" min="0" max="100" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Receipt Prefix (Optional)</label>
                            <input type="text" id="receipt_prefix" placeholder="e.g., INV, RCP" maxlength="10">
                        </div>
                    </div>
                    <div class="form-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-secondary" id="step3_back_btn" style="flex: 1;">
                            <span>←</span>
                            Back
                        </button>
                        <button type="button" class="btn btn-secondary" id="step3_skip_btn" style="flex: 1.4; background: #f0f7fc; color: #176FB8; border: 1px solid #bae6fd;">
                            Skip &amp; Update Later ↷
                        </button>
                        <button type="button" class="btn btn-primary" id="step3_next_btn" style="flex: 1.4;">
                            Save &amp; Next
                            <span>→</span>
                        </button>
                    </div>
                </div>

                <!-- Step 4: Choose Plan -->
                <div class="step" data-step="4">
                    <h2 class="step-title" style="text-align: center;">Choose Your Plan</h2>
                    <p style="text-align: center; color: #64748b; font-size: 0.8rem; margin-bottom: 12px;">Select the ideal plan for your business. Switch or upgrade anytime.</p>
                    
                    <!-- Billing Cycle Toggle -->
                    <div class="billing-toggle-container">
                        <span class="billing-label monthly-label" id="labelMonthly">Monthly</span>
                        <label class="billing-switch">
                            <input type="checkbox" id="billingCycleToggle" checked>
                            <span class="slider"></span>
                        </label>
                        <span class="billing-label annual-label active" id="labelAnnual">
                            Annual 
                            <span style="background: #10b981; color: #ffffff; font-size: 0.65rem; padding: 2px 6px; border-radius: 10px; font-weight: 700; margin-left: 2px;">Save ~17%</span>
                        </span>
                    </div>

                    <div class="packages-grid">
                        <?php foreach ($plans as $p): 
                            $isTrial  = (bool)$p['is_trial'];
                            $pMonthly = (float)$p['price_monthly'];
                            $pYearly  = (float)($p['price_yearly'] ?? ($pMonthly * 10));
                            $isEnterprise = (stripos($p['tier_name'], 'enterprise') !== false || (!$isTrial && $pMonthly <= 0));
                            $features = array_filter(array_map('trim', explode('|', $p['features'] ?? '')));
                            $isDefault = ($isTrial || $p['tier_id'] == 1);
                            $isBusiness = (stripos($p['tier_name'], 'business') !== false);
                        ?>
                        <div class="package-card <?= $isBusiness ? 'selected' : ($isDefault ? 'recommended selected' : '') ?>" 
                             data-plan="<?= $p['tier_id'] ?>" 
                             data-price-monthly="<?= $pMonthly ?>" 
                             data-price-yearly="<?= $pYearly ?>" 
                             data-is-trial="<?= $isTrial ? '1' : '0' ?>"
                             data-is-enterprise="<?= $isEnterprise ? '1' : '0' ?>">
                            <?php if ($isBusiness): ?>
                                <span class="package-badge" style="background: #176FB8;"><i class="ti ti-flame me-1"></i>Most Popular</span>
                            <?php elseif ($isDefault): ?>
                                <span class="package-badge">Recommended</span>
                            <?php endif; ?>
                            <div class="package-name"><?= htmlspecialchars($p['tier_name']) ?></div>
                            <div class="package-price">
                                <?php 
                                if ($isTrial) {
                                    echo 'KES 0';
                                } elseif ($isEnterprise) {
                                    echo 'Custom';
                                } else {
                                    echo 'KES ' . number_format($pYearly, 0);
                                }
                                ?>
                            </div>
                            <div class="package-period">
                                <?php 
                                if ($isTrial) {
                                    echo (!empty($p['trial_days']) ? (int)$p['trial_days'] : $systemTrialDays) . ' days trial';
                                } elseif ($isEnterprise) {
                                    echo 'Contact us for further discussion';
                                } else {
                                    echo 'per year (Save 17%)';
                                }
                                ?>
                            </div>
                            <ul class="package-features">
                                <li><strong><?= $p['max_users'] ?></strong> <?= $p['max_users'] > 1 ? 'Users / Staff' : 'User Account' ?></li>
                                <?php if (!empty($p['max_branches'])): ?>
                                    <li><strong><?= $p['max_branches'] ?></strong> <?= $p['max_branches'] > 1 ? 'Branches' : 'Branch Location' ?></li>
                                <?php endif; ?>
                                <?php foreach (array_slice($features, 0, 3) as $feat): ?>
                                    <li><?= htmlspecialchars($feat) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="terms" required checked>
                        <label for="terms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-secondary">
                            <span>←</span>
                            Back
                        </button>
                        <button class="btn btn-primary" id="complete_reg_btn">
                            Complete Registration
                            <span>✓</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="footer-link">
                Already have an account? <a href="<?= url('login') ?>">Sign in</a>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom Registration JS -->
    <script src="js/registration.js"></script>
</body>
</html>
