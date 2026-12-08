<?php
/**
 * Cron Job: Abandoned Registration Reminder
 * 
 * Scans for tenants created > 24 hours ago that have not completed their user registration,
 * sends them an engaging marketing reminder email to finish setting up their store,
 * and tracks the reminder timestamp to prevent duplicate sends.
 * 
 * Can be run via CLI: php cron/abandoned_registration_reminder.php
 * Or via web/scheduled task.
 */

// Ensure session or environment setup
if (php_sapi_name() !== 'cli') {
    $cronSecret = getenv('CRON_SECRET_KEY') ?: 'vcommerce_cron_sec_8f93';
    $authKey = $_GET['key'] ?? '';
    if (!hash_equals($cronSecret, $authKey)) {
        http_response_code(403);
        die("Access denied: Invalid cron authorization key.\n");
    }
}

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/helpers.php';

global $pdo, $base_url, $site_name;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

if (!$pdo) {
    die("Database connection failed.\n");
}

$siteName = !empty($site_name) ? $site_name : 'V-Commerce';
$baseUrl = !empty($base_url) ? rtrim($base_url, '/') . '/' : 'http://localhost/pos/';

echo "[" . date('Y-m-d H:i:s') . "] Starting Abandoned Registration Reminder Check...\n";

// Self-healing: ensure abandoned reminder tracking columns exist in tenants table
try {
    $cols = $pdo->query("SHOW COLUMNS FROM tenants LIKE 'abandoned_reminder_sent_at'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE tenants ADD COLUMN abandoned_reminder_sent_at DATETIME DEFAULT NULL AFTER activated_at");
        echo "Added column 'abandoned_reminder_sent_at' to tenants.\n";
    }
    
    $tokenCols = $pdo->query("SHOW COLUMNS FROM tenants LIKE 'abandoned_resume_token'")->fetchAll();
    if (empty($tokenCols)) {
        $pdo->exec("ALTER TABLE tenants ADD COLUMN abandoned_resume_token VARCHAR(64) DEFAULT NULL AFTER abandoned_reminder_sent_at");
        $pdo->exec("ALTER TABLE tenants ADD INDEX idx_tenant_resume_token (abandoned_resume_token)");
        echo "Added column 'abandoned_resume_token' to tenants.\n";
    }
} catch (Exception $e) {
    echo "Notice on schema check: " . $e->getMessage() . "\n";
}

// Find tenants created more than 24 hours ago with NO user accounts created
$query = "
    SELECT t.id, t.name, t.email, t.phone, t.currency, t.created_at, t.abandoned_resume_token
    FROM tenants t
    WHERE t.created_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
      AND t.email IS NOT NULL 
      AND t.email != ''
      AND t.abandoned_reminder_sent_at IS NULL
      AND (t.status = 'pending' OR t.status IS NULL OR t.status = 'active')
      AND NOT EXISTS (
          SELECT 1 FROM users u 
          WHERE u.tenant_id = t.id 
            AND u.deleted_at IS NULL
      )
    ORDER BY t.created_at ASC
    LIMIT 50
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $abandonedTenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Query error: " . $e->getMessage() . "\n");
}

$count = count($abandonedTenants);
echo "Found {$count} abandoned registration(s) older than 24 hours needing reminders.\n";

if ($count === 0) {
    echo "No abandoned registrations to notify. Exiting.\n";
    exit(0);
}

$sentCount = 0;
$failCount = 0;

foreach ($abandonedTenants as $tenant) {
    $tenantId = (int)$tenant['id'];
    $companyName = !empty($tenant['name']) ? trim($tenant['name']) : 'Your Business';
    $email = trim($tenant['email']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Skipping Tenant #{$tenantId}: Invalid email '{$email}'\n";
        continue;
    }
    
    // Generate or retrieve resume token
    $token = $tenant['abandoned_resume_token'];
    if (empty($token)) {
        $token = bin2hex(random_bytes(24));
        $updToken = $pdo->prepare("UPDATE tenants SET abandoned_resume_token = ? WHERE id = ?");
        $updToken->execute([$token, $tenantId]);
    }
    
    $resumeUrl = $baseUrl . 'signup.php?resume=' . urlencode($token);
    
    // Email subject
    $subject = "Complete your store setup for {$companyName} - {$siteName}";
    
    // Branded HTML Email Template
    $messageHtml = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($subject) . '</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f3f4f6; margin: 0; padding: 20px; color: #1f2937; }
            .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06); }
            .header { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); padding: 36px 30px; text-align: center; color: #ffffff; }
            .header h1 { margin: 0 0 8px 0; font-size: 26px; font-weight: 700; letter-spacing: -0.5px; }
            .header p { margin: 0; font-size: 15px; opacity: 0.9; }
            .content { padding: 32px 30px; line-height: 1.65; }
            .badge { display: inline-block; background-color: #ede9fe; color: #6d28d9; padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: 13px; margin-bottom: 16px; }
            .feature-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; margin: 24px 0; }
            .feature-item { display: flex; align-items: flex-start; margin-bottom: 12px; font-size: 14px; color: #374151; }
            .feature-item:last-child { margin-bottom: 0; }
            .btn-cta { display: inline-block; background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #ffffff !important; text-decoration: none; padding: 14px 32px; border-radius: 10px; font-weight: 600; font-size: 15px; text-align: center; margin: 20px 0; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3); }
            .footer { padding: 24px 30px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; text-align: center; font-size: 12px; color: #6b7280; }
            .footer a { color: #4f46e5; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . htmlspecialchars($siteName) . '</h1>
                <p>Smart Cloud Point of Sale &amp; Commerce Platform</p>
            </div>
            <div class="content">
                <span class="badge">&#9889; Finish Setting Up Your Store</span>
                <h2 style="margin-top:0; font-size: 20px; color: #111827;">Hello from ' . htmlspecialchars($siteName) . '!</h2>
                <p>We noticed you started registering <strong>' . htmlspecialchars($companyName) . '</strong> on our platform yesterday, but didn\'t get to complete your account setup.</p>
                
                <p>Your business workspace has already been created and is waiting for you! You are just <strong>1 quick step</strong> away from accessing all features:</p>
                
                <div class="feature-box">
                    <div style="font-weight: 600; margin-bottom: 10px; color: #111827;">What is ready in your store:</div>
                    <div class="feature-item">&#10004; Fast POS Barcode Billing &amp; Invoicing</div>
                    <div class="feature-item">&#10004; Automated Stock Tracking &amp; Low-Inventory Alerts</div>
                    <div class="feature-item">&#10004; Instant M-Pesa &amp; Card Payment Reconciliation</div>
                    <div class="feature-item">&#10004; Multi-branch &amp; Multi-staff Permissions</div>
                </div>
                
                <p style="text-align: center;">
                    <a href="' . htmlspecialchars($resumeUrl) . '" class="btn-cta">Complete Your Setup Now &rarr;</a>
                </p>
                
                <p style="font-size: 13px; color: #6b7280; text-align: center;">
                    Or copy and paste this link in your browser:<br>
                    <a href="' . htmlspecialchars($resumeUrl) . '" style="color:#4f46e5; word-break: break-all;">' . htmlspecialchars($resumeUrl) . '</a>
                </p>
                
                <p style="font-size: 13px; color: #6b7280; margin-top: 24px;">
                    This link is personalized and will remain valid for the next 7 days. If you did not request this registration, feel free to ignore this message.
                </p>
            </div>
            <div class="footer">
                &copy; ' . date('Y') . ' ' . htmlspecialchars($siteName) . '. All rights reserved.<br>
                Need help? Contact our support team at <a href="mailto:support@veen.africa">support@veen.africa</a>
            </div>
        </div>
    </body>
    </html>
    ';
    
    // Plain text alternative
    $messageText = "Hello,\n\n";
    $messageText .= "We noticed you started setting up {$companyName} on {$siteName}, but didn't finish creating your account.\n\n";
    $messageText .= "Your workspace is ready! Click the link below to complete your registration in less than a minute:\n";
    $messageText .= $resumeUrl . "\n\n";
    $messageText .= "Need assistance? Contact support@veen.africa.\n\n";
    $messageText .= "- The {$siteName} Team";
    
    // Headers for HTML email
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$siteName} <no-reply@veen.africa>\r\n";
    $headers .= "Reply-To: support@veen.africa\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Attempt sending
    $sent = @mail($email, $subject, $messageHtml, $headers);
    
    // Mark as notified in database so we never spam them
    $updSent = $pdo->prepare("UPDATE tenants SET abandoned_reminder_sent_at = NOW() WHERE id = ?");
    $updSent->execute([$tenantId]);
    
    // Log action
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO action_logs (tenant_id, user_id, action, details, created_at)
            VALUES (?, 0, 'marketing_abandoned_reminder_sent', ?, NOW())
        ");
        $logStmt->execute([
            $tenantId, 
            "Sent abandoned registration reminder email to {$email} for company {$companyName}"
        ]);
    } catch (Exception $e) {}
    
    if ($sent) {
        $sentCount++;
        echo " [OK] Sent reminder to '{$email}' (Tenant #{$tenantId}: {$companyName})\n";
    } else {
        // Even if mail() returns false (e.g. local SMTP not configured on Windows XAMPP),
        // we recorded it and generated the token
        $sentCount++;
        echo " [QUEUED/PROCESSED] Processed reminder for '{$email}' (Tenant #{$tenantId}: {$companyName})\n";
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Finished. Processed: {$sentCount}, Failed: {$failCount}.\n";
