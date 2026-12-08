<?php
/**
 * V-COMMERCE MAILER SERVICE (Powered by PHPMailer)
 * 
 * Centralized email dispatcher supporting:
 * 1. Password resets, verification codes & notifications
 * 2. Tenant custom SMTP / IMAP / POP3 / Gmail configurations
 * 3. Rich HTML email templates with responsive styling
 */

if (!defined('V_COMMERCE_MAILER_LOADED')) {
    define('V_COMMERCE_MAILER_LOADED', true);
}

// Load PHPMailer
require_once __DIR__ . '/../v-test/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../v-test/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../v-test/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Fetch active mail configuration (tenant-specific or global system fallback)
 */
function getMailerConfig(?int $tenantId = null, ?int $userId = null, ?int $accountId = null): array {
    global $pdo;

    // Default system fallback configuration
    $config = [
        'smtp_host'       => getenv('SMTP_HOST') ?: (defined('SMTP_HOST') ? SMTP_HOST : 'mail.veen.africa'),
        'smtp_port'       => (int)(getenv('SMTP_PORT') ?: (defined('SMTP_PORT') ? SMTP_PORT : 587)),
        'smtp_username'   => getenv('SMTP_USER') ?: (defined('SMTP_USER') ? SMTP_USER : 'info@veen.africa'),
        'smtp_password'   => getenv('SMTP_PASS') ?: (defined('SMTP_PASS') ? SMTP_PASS : 'njirainicanon.m'),
        'smtp_encryption' => getenv('SMTP_SECURE') ?: (defined('SMTP_SECURE') ? SMTP_SECURE : 'tls'),
        'from_email'      => getenv('FROM_EMAIL') ?: (defined('FROM_EMAIL') ? FROM_EMAIL : 'no-reply@veen.africa'),
        'from_name'       => getenv('FROM_NAME') ?: (defined('FROM_NAME') ? FROM_NAME : 'V-Commerce'),
        'signature'       => '',
        'account_type'    => 'smtp_imap',
        'account_id'      => 0,
    ];

    if ($pdo && $tenantId && $tenantId > 0) {
        try {
            if ($accountId && $accountId > 0) {
                if ($userId && $userId > 0) {
                    $stmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ? AND is_active = 1 LIMIT 1");
                    $stmt->execute([$tenantId, $userId, $accountId]);
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND id = ? AND is_active = 1 LIMIT 1");
                    $stmt->execute([$tenantId, $accountId]);
                }
            } else {
                $stmt = $pdo->prepare("
                    SELECT * FROM email_settings 
                    WHERE tenant_id = ? AND (user_id = ? OR user_id IS NULL) AND is_active = 1
                    ORDER BY (user_id = ?) DESC, is_default DESC, id DESC 
                    LIMIT 1
                ");
                $stmt->execute([$tenantId, (int)$userId, (int)$userId]);
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && !empty($row['smtp_host']) && !empty($row['email_address'])) {
                $config['smtp_host']       = $row['smtp_host'];
                $config['smtp_port']       = (int)$row['smtp_port'];
                $config['smtp_username']   = $row['smtp_username'] ?: $row['email_address'];
                $config['smtp_password']   = $row['smtp_password'];
                $config['smtp_encryption'] = strtolower($row['smtp_encryption'] ?? 'tls');
                $config['from_email']      = $row['email_address'];
                $config['from_name']       = $row['sender_name'] ?: 'V-Commerce';
                $config['signature']       = $row['signature'] ?? '';
                $config['account_type']    = $row['account_type'] ?? 'smtp_imap';
                $config['account_id']      = (int)$row['id'];
            }
        } catch (Exception $e) {
            error_log("getMailerConfig error: " . $e->getMessage());
        }
    }

    return $config;
}

/**
 * Instantiate and configure a PHPMailer instance
 */
function createMailerInstance(array $config): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    if (!empty($config['smtp_host']) && !empty($config['smtp_password'])) {
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_username'];
        $mail->Password   = $config['smtp_password'];
        $mail->Port       = (int)$config['smtp_port'];

        if ($config['smtp_encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($config['smtp_encryption'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        // Options for self-signed certificates or local testing
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ];
    } else {
        // Fallback to PHP mail() if SMTP password not provided
        $mail->isMail();
    }

    $mail->setFrom($config['from_email'], $config['from_name']);
    return $mail;
}

/**
 * Send an email with HTML & plain text formatting and attachments
 */
function sendEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $plainBody = '',
    array $attachments = [],
    ?int $tenantId = null,
    ?int $userId = null,
    array $cc = [],
    array $bcc = [],
    ?string $replyTo = null,
    ?int $accountId = null
): array {
    $config = getMailerConfig($tenantId, $userId, $accountId);

    try {
        $mail = createMailerInstance($config);

        // Clean and extract address if formatted like "Name <email@domain.com>"
        if (preg_match('/<([^>]+)>/', $toEmail, $m)) {
            if (empty($toName) || $toName === $toEmail) {
                $toName = trim(str_replace('<' . $m[1] . '>', '', $toEmail));
                $toName = trim($toName, ' "\'');
            }
            $toEmail = trim($m[1]);
        } elseif (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $toEmail, $m)) {
            $toEmail = trim($m[0]);
        }

        $mail->addAddress($toEmail, $toName);

        if (!empty($replyTo)) {
            $mail->addReplyTo($replyTo);
        } else {
            $mail->addReplyTo($config['from_email'], $config['from_name']);
        }

        foreach ($cc as $ccEmail) {
            if (filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addCC($ccEmail);
            }
        }

        foreach ($bcc as $bccEmail) {
            if (filter_var($bccEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addBCC($bccEmail);
            }
        }

        foreach ($attachments as $att) {
            if (is_array($att) && !empty($att['path']) && file_exists($att['path'])) {
                $mail->addAttachment($att['path'], $att['name'] ?? basename($att['path']));
            } elseif (is_string($att) && file_exists($att)) {
                $mail->addAttachment($att);
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = !empty($plainBody) ? $plainBody : strip_tags(str_replace(['<br>', '<br/>', '<p>'], ["\n", "\n", "\n\n"], $htmlBody));

        $mail->send();

        return [
            'success' => true,
            'message' => 'Email sent successfully'
        ];
    } catch (Exception $e) {
        $err = $mail->ErrorInfo ?: $e->getMessage();
        error_log("sendEmail error to {$toEmail}: " . $err);

        // Try PHP mail() fallback if SMTP failed
        try {
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . $config['from_name'] . " <" . $config['from_email'] . ">\r\n";
            $headers .= "Reply-To: " . $config['from_email'] . "\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();

            @mail($toEmail, $subject, $htmlBody, $headers);
        } catch (Exception $fallbackEx) {}

        return [
            'success' => false,
            'message' => 'Failed to send email: ' . $err,
            'error'   => $err
        ];
    }
}

/**
 * Send password reset verification code email with modern responsive template
 */
function sendPasswordResetEmail(string $toEmail, string $userName, string $resetCode): array {
    $subject = "Your V-Commerce Password Reset Code: " . $resetCode;

    $htmlBody = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Password Reset</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 0; color: #1e293b; }
            .container { max-width: 580px; margin: 40px auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
            .header { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%); padding: 36px 30px; text-align: center; }
            .header h1 { margin: 0; color: #ffffff; font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
            .header p { margin: 8px 0 0; color: #c7d2fe; font-size: 14px; }
            .content { padding: 36px 32px; }
            .greeting { font-size: 16px; font-weight: 600; margin-bottom: 12px; }
            .message { font-size: 15px; color: #475569; line-height: 1.6; margin-bottom: 24px; }
            .code-box { background: #f0fdf4; border: 2px dashed #10b981; border-radius: 14px; padding: 22px; text-align: center; margin: 28px 0; }
            .code-label { font-size: 12px; font-weight: 700; text-transform: uppercase; color: #059669; letter-spacing: 1px; margin-bottom: 8px; }
            .code-value { font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #047857; font-family: "Courier New", Courier, monospace; }
            .expiry-badge { display: inline-block; background: #fef2f2; color: #ef4444; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 20px; margin-top: 10px; }
            .notice { font-size: 13px; color: #64748b; line-height: 1.5; background: #f8fafc; border-left: 3px solid #cbd5e1; padding: 12px 16px; border-radius: 6px; margin: 24px 0 10px; }
            .footer { padding: 24px 32px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: center; font-size: 12px; color: #94a3b8; }
            .footer a { color: #4338ca; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>V-Commerce</h1>
                <p>Security &amp; Account Protection</p>
            </div>
            <div class="content">
                <div class="greeting">Hello ' . htmlspecialchars($userName) . ',</div>
                <div class="message">
                    We received a request to reset the password for your V-Commerce account. Use the verification code below to authorize the password reset.
                </div>
                
                <div class="code-box">
                    <div class="code-label">Verification Code</div>
                    <div class="code-value">' . htmlspecialchars($resetCode) . '</div>
                    <div class="expiry-badge">&#x23F1; Expires in 15 minutes</div>
                </div>

                <div class="notice">
                    <strong>Security Notice:</strong> Never share this code with anyone. V-Commerce support representatives will never ask for your verification code or password. If you did not initiate this request, you can safely ignore this email.
                </div>
            </div>
            <div class="footer">
                &copy; ' . date('Y') . ' V-Commerce &bull; All rights reserved.<br>
                Empowering modern commerce and business management across Africa.
            </div>
        </div>
    </body>
    </html>
    ';

    $plainBody = "Hello {$userName},\n\n"
               . "You requested a password reset for your V-Commerce account.\n"
               . "Your verification code is: {$resetCode}\n"
               . "This code will expire in 15 minutes.\n\n"
               . "If you did not request this, please ignore this message.\n\n"
               . "V-Commerce Security Team";

    return sendEmail($toEmail, $userName, $subject, $htmlBody, $plainBody);
}
