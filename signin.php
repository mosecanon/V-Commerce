<?php
include_once 'inc/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - V-Commerce 2.0</title>
    <link rel="icon" type="image/x-icon" href="<?= url('assets/img/favicon.ico') ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #176FB8 100%);
            color: #1e293b;
            overflow-x: hidden;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            min-height: 100vh;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 840px;
            margin: auto;
        }

        .auth-card {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.1);
            overflow: hidden;
            min-height: 440px;
        }

        /* ---------------- Left Brand Showcase ---------------- */
        .auth-sidebar {
            background: linear-gradient(150deg, #176FB8 0%, #0f4c7d 60%, #0a3355 100%);
            padding: 32px 28px;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .auth-sidebar::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .sidebar-brand {
            position: relative;
            z-index: 2;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .sidebar-logo img {
            height: 38px;
            width: auto;
            max-width: 175px;
            object-fit: contain;
            display: block;
        }

        .sidebar-logo-icon {
            width: 38px;
            height: 38px;
            background: #ffffff;
            color: #176FB8;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .sidebar-logo-text {
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
        }

        .sidebar-version {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 7px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            margin-left: 4px;
            vertical-align: middle;
            color: #ffffff;
        }

        .sidebar-tagline {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.4;
        }

        .sidebar-features {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin: 24px 0;
            position: relative;
            z-index: 2;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 0.82rem;
            backdrop-filter: blur(8px);
        }

        .feature-icon {
            font-size: 1rem;
            line-height: 1;
        }

        .feature-title {
            font-weight: 600;
            color: #ffffff;
        }

        .feature-desc {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.75);
        }

        .sidebar-footer {
            font-size: 0.74rem;
            color: rgba(255, 255, 255, 0.7);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .sidebar-footer a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
        }

        /* ---------------- Right Form Panel ---------------- */
        .auth-form-panel {
            padding: 30px 32px 24px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }

        .form-header {
            margin-bottom: 16px;
        }

        .form-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }

        .form-subtitle {
            font-size: 0.82rem;
            color: #64748b;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }

        label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            display: inline-flex;
            align-items: center;
            gap: 2px;
        }

        .required {
            color: #ef4444;
        }

        .forgot-link {
            font-size: 0.76rem;
            color: #176FB8;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: #0c4a79;
            text-decoration: underline;
        }

        .input-wrapper {
            position: relative;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            height: 38px;
            padding: 8px 36px 8px 12px;
            font-size: 0.88rem;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            color: #0f172a;
            background: #f8fafc;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #176FB8;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(23, 111, 184, 0.12);
        }

        .input-icon {
            position: absolute;
            right: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-icon.toggle-password {
            cursor: pointer;
            color: #64748b;
        }

        .input-icon.toggle-password:hover {
            color: #176FB8;
        }

        .btn-submit {
            width: 100%;
            height: 40px;
            margin-top: 6px;
            border: none;
            border-radius: 8px;
            background: #176FB8;
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(23, 111, 184, 0.25);
        }

        .btn-submit:hover:not(:disabled) {
            background: #125893;
            box-shadow: 0 6px 16px rgba(23, 111, 184, 0.35);
            transform: translateY(-1px);
        }

        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 12px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider span {
            padding: 0 10px;
            color: #94a3b8;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 38px;
            border-radius: 8px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-google:hover {
            border-color: #94a3b8;
            background: #f8fafc;
            color: #0f172a;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .register-footer {
            margin-top: 14px;
            text-align: center;
            font-size: 0.82rem;
            color: #64748b;
        }

        .register-footer a {
            color: #176FB8;
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .message {
            padding: 10px 14px;
            border-radius: 8px;
            margin-top: 12px;
            font-size: 0.84rem;
            font-weight: 500;
            display: none;
        }

        .message.show {
            display: block;
        }

        .message.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .message.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* ---------------- Responsive Stacking ---------------- */
        .mobile-brand {
            display: none;
            text-align: center;
            margin-bottom: 14px;
        }

        .mobile-brand img {
            height: 34px;
            width: auto;
            max-width: 170px;
            object-fit: contain;
        }

        @media (max-width: 768px) {
            .mobile-brand {
                display: block;
            }

            .auth-card {
                grid-template-columns: 1fr;
                max-width: 420px;
            }

            .auth-sidebar {
                padding: 20px 24px;
            }

            .sidebar-features,
            .sidebar-footer {
                display: none;
            }

            .auth-form-panel {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <!-- Left Brand Showcase -->
            <div class="auth-sidebar">
                <div class="sidebar-brand">
                    <div class="sidebar-logo">
                        <img src="<?= url('images/v-commerce-white-logo.webp') ?>" alt="V-Commerce" onerror="this.onerror=null; this.src='<?= url('images/v-commerce-white-logo.png') ?>';">
                        <span class="sidebar-version">2.0</span>
                    </div>
                    <div class="sidebar-tagline">
                        Unified Business, POS &amp; Inventory Suite
                    </div>
                </div>

                <div class="sidebar-features">
                    <div class="feature-item">
                        <span class="feature-icon">⚡</span>
                        <div>
                            <div class="feature-title">Point of Sale (POS)</div>
                            <div class="feature-desc">Lightning-fast cashier checkout &amp; receipts</div>
                        </div>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">📦</span>
                        <div>
                            <div class="feature-title">Real-Time Inventory</div>
                            <div class="feature-desc">Stock alerts, valuations &amp; tracking</div>
                        </div>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">☁️</span>
                        <div>
                            <div class="feature-title">Cloud Synchronization</div>
                            <div class="feature-desc">Automatic live backup whenever online</div>
                        </div>
                    </div>
                </div>

                <div class="sidebar-footer">
                    <span>&copy; <?= date('Y') ?> <a href="https://veen.africa" target="_blank">Veen Africa</a></span>
                </div>
            </div>

            <!-- Right Login Form -->
            <div class="auth-form-panel">
                <div class="mobile-brand">
                    <img src="<?= url('images/v-commerce-new-logo.webp') ?>" alt="V-Commerce" onerror="this.onerror=null; this.src='<?= url('images/v-commerce-new-logo.png') ?>';">
                </div>
                <div class="form-header">
                    <h2 class="form-title">Welcome Back</h2>
                    <p class="form-subtitle">Enter your email and password to access your account.</p>
                </div>

                <form id="loginForm" method="POST" action="<?= url('login') ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    
                    <div class="form-group">
                        <div class="label-row">
                            <label>Email <span class="required">*</span></label>
                        </div>
                        <div class="input-wrapper">
                            <input type="email" name="email" placeholder="name@business.com" required autocomplete="email">
                            <span class="input-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-row">
                            <label>Password <span class="required">*</span></label>
                            <a href="<?= url('forgot-password') ?>" class="forgot-link">Forgot password?</a>
                        </div>
                        <div class="input-wrapper">
                            <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="current-password">
                            <span class="input-icon toggle-password" onclick="togglePassword()" title="Show/Hide Password">
                                <svg id="eyeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn">
                        <span id="btnText">Sign In</span>
                        <div class="spinner" id="spinner" style="display: none;"></div>
                    </button>

                    <div class="message" id="loginMessage"></div>
                </form>

                <div class="divider">
                    <span>or continue with</span>
                </div>

                <a href="<?= url('auth/google') ?>" class="btn-google">
                    <svg width="17" height="17" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span>Google Workspace</span>
                </a>

                <div class="register-footer">
                    New to V-Commerce? <a href="<?= url('signup') ?>">Create an account</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        BASE_URL = "<?php echo BASE_URL; ?>";
        
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        // Account suspended notice (redirected here by the tenant suspension guard)
        if (new URLSearchParams(window.location.search).get('suspended') === '1') {
            $("#loginMessage").html('This business account has been suspended by V-Commerce administration. All users have been logged out until the suspension is lifted. Please contact support@veenafrica.com for assistance.').addClass('show error');
        }

        $("#loginForm").submit(function(e){
            e.preventDefault();

            const submitBtn = $("#submitBtn");
            const btnText = $("#btnText");
            const spinner = $("#spinner");
            const loginMessage = $("#loginMessage");

            submitBtn.prop('disabled', true);
            btnText.hide();
            spinner.show();
            loginMessage.removeClass('show success error');

            $.ajax({
                url: "<?= url('login.php') ?>",
                type: "POST",
                data: $(this).serialize(),
                dataType: "json",
                success: function(response){
                    if(response.status === "no_company"){
                        submitBtn.prop('disabled', false);
                        btnText.show();
                        spinner.hide();
                        loginMessage.html(`
                            <div style="background: #fff8e1; border: 1.5px solid #ffc107; border-radius: 10px; padding: 12px; text-align: left; margin-top: 10px;">
                                <div style="font-weight: 700; color: #856404; font-size: 13px; margin-bottom: 4px;">
                                    🏢 No Company Linked
                                </div>
                                <div style="font-size: 12px; color: #665103; margin-bottom: 10px; line-height: 1.4;">
                                    ${response.message || 'No company account is linked to this account.'} <strong>${response.prompt || 'Want to create a new company?'}</strong>
                                </div>
                                <a href="${response.redirect}" style="display: block; text-align: center; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-weight: 600; font-size: 12px; background: #176FB8; color: white;">
                                    Create New Company &rarr;
                                </a>
                            </div>
                        `).addClass('show');
                    } else if(response.status === "select_tenant"){
                        submitBtn.prop('disabled', false);
                        btnText.show();
                        spinner.hide();

                        let compHtml = `
                            <div style="background: #ffffff; border: 2px solid #176FB8; border-radius: 12px; padding: 14px; text-align: left; margin-top: 10px; box-shadow: 0 6px 20px rgba(23,111,184,0.12);">
                                <div style="font-weight: 700; color: #176FB8; font-size: 14px; margin-bottom: 4px;">
                                    🏢 Select Workspace
                                </div>
                                <div style="font-size: 12px; color: #64748b; margin-bottom: 10px;">
                                    Choose the company workspace you want to sign into:
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 8px; max-height: 160px; overflow-y: auto;">
                        `;

                        response.companies.forEach(function(comp){
                            compHtml += `
                                <button type="button" class="btn-select-workspace" data-tenant-id="${comp.tenant_id}" style="display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 8px 10px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; cursor: pointer; text-align: left;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="width: 28px; height: 28px; border-radius: 6px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px;">
                                            ${comp.company_name.charAt(0).toUpperCase()}
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; font-size: 13px; color: #1e293b;">${comp.company_name}</div>
                                            <div style="font-size: 11px; color: #64748b;">${comp.role_name}</div>
                                        </div>
                                    </div>
                                    <div style="font-size: 12px; font-weight: 600; color: #176FB8;">
                                        Enter &rarr;
                                    </div>
                                </button>
                            `;
                        });

                        compHtml += `
                                </div>
                            </div>
                        `;

                        loginMessage.html(compHtml).addClass('show');
                    } else if(response.status === "2fa"){
                        loginMessage.html('✓ Redirecting to verification...').addClass('show success');
                        setTimeout(() => {
                            window.location.href = "<?= url('verify') ?>";
                        }, 800);
                    } else if(response.status === "success"){
                        loginMessage.html('✓ Login successful! Redirecting...').addClass('show success');
                        setTimeout(() => {
                            window.location.href = "<?= url('dashboard') ?>";
                        }, 800);
                    } else {
                        loginMessage.html(response.message || 'Invalid credentials. Please try again.').addClass('show error');
                        submitBtn.prop('disabled', false);
                        btnText.show();
                        spinner.hide();
                    }
                },
                error: function(xhr, status, error){
                    console.error('Login error:', error);
                    loginMessage.html('Something went wrong. Please try again.').addClass('show error');
                    submitBtn.prop('disabled', false);
                    btnText.show();
                    spinner.hide();
                }
            });
        });

        // Workspace selection click handler
        $(document).on('click', '.btn-select-workspace', function(e){
            e.preventDefault();
            const tenantId = $(this).data('tenant-id');
            if ($('#selectedTenantIdInput').length === 0) {
                $('#loginForm').append(`<input type="hidden" name="tenant_id" id="selectedTenantIdInput" value="${tenantId}">`);
            } else {
                $('#selectedTenantIdInput').val(tenantId);
            }
            $('#loginForm').submit();
        });

        // Add enter key support
        document.addEventListener('DOMContentLoaded', function() {
            const pass = document.getElementById('password');
            if (pass) {
                pass.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        document.getElementById('loginForm').dispatchEvent(new Event('submit'));
                    }
                });
            }
        });
    </script>
</body>
</html>
