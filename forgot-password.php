<?php
include_once "inc/dbconn.php";
include_once "inc/functions.php";
require_once "inc/security.php";
require_once "inc/mailer.php";

// Self-healing: add reset columns to users table if missing
try {
    $check_cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'reset_code'")->fetchAll();
    if (empty($check_cols)) {
        $pdo->exec("ALTER TABLE `users` ADD `reset_code` VARCHAR(10) DEFAULT NULL, ADD `reset_expiry` DATETIME DEFAULT NULL");
    }
} catch (Exception $e) {}

// AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'request_code') {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email address is required.']);
            exit;
        }

        // Rate limiting: Max 5 reset requests per 15 minutes per IP
        if (!checkActionRateLimit($pdo, 'reset_request', 5, 900)) {
            echo json_encode(['success' => false, 'message' => 'Too many password reset requests from this network. Please wait 15 minutes.']);
            exit;
        }
        recordActionRateLimit($pdo, 'reset_request', $email);

        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            // Safe response to prevent email harvesting
            echo json_encode(['success' => true, 'message' => 'If this email is registered, a verification code has been sent.']);
            exit;
        }

        // Generate cryptographically secure 6-digit code
        $code = str_pad(strval(random_int(100000, 999999)), 6, '0', STR_PAD_LEFT);
        $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $upd = $pdo->prepare("UPDATE users SET reset_code = ?, reset_expiry = ? WHERE id = ?");
        $upd->execute([$code, $expiry, $user['id']]);

        // Send verification code using PHPMailer
        $mailResult = sendPasswordResetEmail($email, $user['name'] ?? 'User', $code);

        echo json_encode([
            'success' => true, 
            'message' => 'Verification code sent to your email.'
        ]);
        exit;
    }

    if ($action === 'verify_code') {
        $email = trim($_POST['email'] ?? '');
        $code  = trim($_POST['code'] ?? '');

        if (empty($email) || empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Email and code are required.']);
            exit;
        }

        // Rate limiting: Max 5 code verification attempts per 15 minutes
        if (!checkActionRateLimit($pdo, 'reset_verify', 5, 900)) {
            echo json_encode(['success' => false, 'message' => 'Too many failed verification attempts. Please wait 15 minutes.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, reset_code FROM users WHERE email = ? AND reset_expiry > NOW() AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || empty($user['reset_code']) || !hash_equals((string)$user['reset_code'], $code)) {
            recordActionRateLimit($pdo, 'reset_verify', $email);
            echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code.']);
            exit;
        }

        $_SESSION['reset_email']    = $email;
        $_SESSION['reset_verified'] = true;

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'reset_password') {
        $email    = $_SESSION['reset_email'] ?? '';
        $verified = $_SESSION['reset_verified'] ?? false;
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!$verified || empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please request a new code.']);
            exit;
        }

        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long for security.']);
            exit;
        }

        if ($password !== $confirm) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_code = NULL, reset_expiry = NULL, login_attempts = 0, account_locked_until = NULL WHERE email = ?");
        $stmt->execute([$hashed, $email]);

        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_verified']);

        echo json_encode(['success' => true, 'message' => 'Password has been reset successfully! You can now sign in.']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Forgot Password - V-Commerce</title>
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/plugins/tabler-icons/tabler-icons.css" />
    <style>
        body {
            background: linear-gradient(135deg, #176FB8 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .auth-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            max-width: 440px;
            width: 100%;
            padding: 36px 32px;
        }
        .brand-title {
            color: #176FB8;
            font-weight: 800;
            font-size: 1.75rem;
            margin-bottom: 6px;
        }
        .btn-brand {
            background: linear-gradient(135deg, #176FB8 0%, #764ba2 100%);
            color: #fff;
            font-weight: 600;
            padding: 12px;
            border-radius: 10px;
            border: none;
            width: 100%;
        }
        .btn-brand:hover {
            color: #fff;
            opacity: 0.95;
        }
    </style>
</head>
<body>

<div class="auth-card">
    <div class="text-center mb-4">
        <h2 class="brand-title">V-Commerce</h2>
        <h5 class="fw-bold text-dark mb-1">Reset Password</h5>
        <p class="text-muted small">Enter your email address to receive a verification code.</p>
    </div>

    <div id="alertBox" class="alert d-none py-2 small" role="alert"></div>

    <!-- Step 1: Request Code -->
    <div id="step-request" class="reset-step">
        <form id="form-request">
            <input type="hidden" name="action" value="request_code">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Account Email</label>
                <input type="email" name="email" id="req_email" class="form-control" placeholder="name@example.com" required autofocus>
            </div>
            <button type="submit" id="btnRequest" class="btn btn-brand mb-3">Send Verification Code</button>
        </form>
    </div>

    <!-- Step 2: Verify Code -->
    <div id="step-verify" class="reset-step d-none">
        <form id="form-verify">
            <input type="hidden" name="action" value="verify_code">
            <input type="hidden" name="email" id="verify_email">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">6-Digit Verification Code</label>
                <input type="text" name="code" class="form-control text-center fs-20 fw-bold letter-spacing-2" maxlength="6" placeholder="000000" required>
            </div>
            <button type="submit" id="btnVerify" class="btn btn-brand mb-3">Verify Code</button>
            <div class="text-center">
                <a href="javascript:void(0)" id="backToRequest" class="text-decoration-none small text-muted">← Didn't receive? Try again</a>
            </div>
        </form>
    </div>

    <!-- Step 3: Set New Password -->
    <div id="step-reset" class="reset-step d-none">
        <form id="form-reset">
            <input type="hidden" name="action" value="reset_password">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">New Password</label>
                <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
            </div>
            <button type="submit" id="btnReset" class="btn btn-brand mb-3">Save New Password</button>
        </form>
    </div>

    <div class="text-center mt-3 pt-3 border-top">
        <a href="<?= url('login') ?>" class="text-decoration-none small text-muted">← Back to Sign In</a>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(function() {
    function showAlert(type, msg) {
        $('#alertBox').removeClass('d-none alert-success alert-danger')
            .addClass('alert-' + type).text(msg);
    }

    $('#form-request').submit(function(e) {
        e.preventDefault();
        $('#btnRequest').prop('disabled', true).text('Sending...');
        var email = $('#req_email').val();

        $.ajax({
            url: '<?= url("forgot-password") ?>',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(resp) {
                $('#btnRequest').prop('disabled', false).text('Send Verification Code');
                if (resp.success) {
                    $('#verify_email').val(email);
                    $('.reset-step').addClass('d-none');
                    $('#step-verify').removeClass('d-none');
                    showAlert('success', resp.message + (resp.dev_code ? " (Test Code: " + resp.dev_code + ")" : ""));
                } else {
                    showAlert('danger', resp.message);
                }
            },
            error: function() {
                $('#btnRequest').prop('disabled', false).text('Send Verification Code');
                showAlert('danger', 'Request failed. Please try again.');
            }
        });
    });

    $('#form-verify').submit(function(e) {
        e.preventDefault();
        $('#btnVerify').prop('disabled', true).text('Verifying...');

        $.ajax({
            url: '<?= url("forgot-password") ?>',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(resp) {
                $('#btnVerify').prop('disabled', false).text('Verify Code');
                if (resp.success) {
                    $('.reset-step').addClass('d-none');
                    $('#step-reset').removeClass('d-none');
                    $('#alertBox').addClass('d-none');
                } else {
                    showAlert('danger', resp.message);
                }
            },
            error: function() {
                $('#btnVerify').prop('disabled', false).text('Verify Code');
                showAlert('danger', 'Verification failed.');
            }
        });
    });

    $('#form-reset').submit(function(e) {
        e.preventDefault();
        $('#btnReset').prop('disabled', true).text('Saving Password...');

        $.ajax({
            url: '<?= url("forgot-password") ?>',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(resp) {
                $('#btnReset').prop('disabled', false).text('Save New Password');
                if (resp.success) {
                    showAlert('success', resp.message + " Redirecting to login...");
                    setTimeout(function() {
                        window.location.href = '<?= url("login") ?>';
                    }, 2000);
                } else {
                    showAlert('danger', resp.message);
                }
            },
            error: function() {
                $('#btnReset').prop('disabled', false).text('Save New Password');
                showAlert('danger', 'Reset failed. Please try again.');
            }
        });
    });

    $('#backToRequest').click(function() {
        $('.reset-step').addClass('d-none');
        $('#step-request').removeClass('d-none');
        $('#alertBox').addClass('d-none');
    });
});
</script>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
</body>
</html>
