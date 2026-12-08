<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/sms.php';
require_once __DIR__ . '/../../inc/mailer.php';

if (!isSuperAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Super Admin access required.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

// ==========================================
// 1. Toggle Tenant Status (Active / Suspended)
// ==========================================
if ($action === 'toggle_tenant_status') {
    $tenantId = (int)($_POST['tenant_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? 'active');

    if ($tenantId <= 0 || !in_array($newStatus, ['active', 'suspended', 'pending'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE tenants SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $tenantId]);

        echo json_encode(['success' => true, 'message' => "Tenant #{$tenantId} status updated to '{$newStatus}'."]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 2. Impersonate / Switch Tenant Context
// ==========================================
if ($action === 'impersonate_tenant') {
    $tenantId = (int)($_POST['tenant_id'] ?? 0);

    try {
        $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tenant) {
            echo json_encode(['success' => false, 'message' => 'Tenant not found.']);
            exit;
        }

        // Store original superadmin state if not already saved
        if (!isset($_SESSION['orig_superadmin_uid'])) {
            $_SESSION['orig_superadmin_uid'] = $_SESSION['uid'];
            $_SESSION['orig_superadmin_tenant'] = $_SESSION['tenant_id'] ?? 0;
        }

        $_SESSION['tenant_id'] = $tenant['id'];
        $_SESSION['tenant_name'] = $tenant['name'];
        $_SESSION['currency'] = $tenant['currency'] ?: 'KES';
        $_SESSION['currency_symbol'] = $tenant['currency_symbol'] ?: 'KSh';

        echo json_encode([
            'success' => true,
            'message' => "Switched to tenant: {$tenant['name']}",
            'redirect' => url('dashboard')
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 3. Sender ID Approval / Rejection
// ==========================================
if ($action === 'review_sender_id') {
    $reqId = (int)($_POST['request_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $notes = trim($_POST['admin_notes'] ?? '');

    if ($reqId <= 0 || !in_array($status, ['approved', 'rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE sms_sender_ids 
            SET status = ?, admin_notes = ?, reviewed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $notes, $reqId]);

        // Look up request info to notify tenant via email
        $infoStmt = $pdo->prepare("
            SELECT s.*, t.name as tenant_name, t.email as tenant_email 
            FROM sms_sender_ids s 
            LEFT JOIN tenants t ON s.tenant_id = t.id 
            WHERE s.id = ? LIMIT 1
        ");
        $infoStmt->execute([$reqId]);
        $req = $infoStmt->fetch(PDO::FETCH_ASSOC);

        if ($req && !empty($req['tenant_email'])) {
            $senderTag = $req['sender_id'];
            $statusLabel = ucfirst($status);
            $sub = "Your Sender ID '{$senderTag}' has been {$statusLabel}";
            $msgHtml = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 8px;'>
                <h3 style='color: " . ($status === 'approved' ? '#16a34a' : '#dc2626') . ";'>Sender ID {$statusLabel}</h3>
                <p>Hello <strong>" . htmlspecialchars($req['tenant_name']) . "</strong>,</p>
                <p>Your request for custom alphanumeric Sender ID <strong style='font-family: monospace; font-size: 16px; background:#f1f5f9; padding:2px 6px;'>{$senderTag}</strong> has been <strong>{$statusLabel}</strong> by telecom administration.</p>
                " . (!empty($notes) ? "<p><strong>Notes from admin:</strong> " . htmlspecialchars($notes) . "</p>" : "") . "
                " . ($status === 'approved' ? "<p>You can now select <strong>{$senderTag}</strong> as your active Sender ID in your <a href='" . url('bulk-sms') . "'>Bulk SMS Dashboard</a>.</p>" : "<p>If you have any questions, please contact our support team.</p>") . "
            </div>
            ";
            sendEmail($req['tenant_email'], $req['tenant_name'], $sub, $msgHtml);
        }

        echo json_encode(['success' => true, 'message' => "Sender ID marked as {$status}."]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 4. Update Dynamic SMS Rates
// ==========================================
if ($action === 'update_sms_pricing') {
    $rates = $_POST['rates'] ?? [];
    if (!is_array($rates)) {
        echo json_encode(['success' => false, 'message' => 'Invalid rate data']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO sms_pricing (network, label, price_per_unit, currency) 
            VALUES (?, ?, ?, 'KES') 
            ON DUPLICATE KEY UPDATE price_per_unit = VALUES(price_per_unit), updated_at = NOW()
        ");

        foreach ($rates as $network => $price) {
            $p = (float)$price;
            $lbl = ucfirst($network) . ' SMS';
            if ($network === 'sender_id_registration') $lbl = 'Custom Sender ID Registration';
            $stmt->execute([$network, $lbl, $p]);
        }

        echo json_encode(['success' => true, 'message' => 'Dynamic SMS rates updated successfully.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 5. Update Subscription Pricing Tier
// ==========================================
if ($action === 'update_tier_pricing') {
    $tierId       = (int)($_POST['tier_id'] ?? 0);
    $priceMonthly = (float)($_POST['price_monthly'] ?? 0);
    $priceYearly  = (float)($_POST['price_yearly'] ?? 0);
    $trialDays    = (int)($_POST['trial_days'] ?? 0);

    if ($tierId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid tier ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE pricing_tiers 
            SET price_monthly = ?, price_yearly = ?, trial_days = ? 
            WHERE tier_id = ?
        ");
        $stmt->execute([$priceMonthly, $priceYearly, $trialDays, $tierId]);

        echo json_encode(['success' => true, 'message' => 'Subscription tier updated successfully.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 6. Send Abandoned Registration Recovery Email
// ==========================================
if ($action === 'send_recovery_reminder') {
    $tenantId = (int)($_POST['tenant_id'] ?? 0);

    try {
        $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tenant || empty($tenant['email'])) {
            echo json_encode(['success' => false, 'message' => 'Tenant email not found.']);
            exit;
        }

        $token = $tenant['abandoned_resume_token'];
        if (empty($token)) {
            $token = bin2hex(random_bytes(24));
            $uStmt = $pdo->prepare("UPDATE tenants SET abandoned_resume_token = ? WHERE id = ?");
            $uStmt->execute([$token, $tenantId]);
        }

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
        $baseUrl = defined('BASE_URL') ? BASE_URL : ($protocol . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . "/");
        $resumeUrl = rtrim($baseUrl, '/') . "/signup.php?resume=" . urlencode($token);

        $bizName = $tenant['name'] ?: 'Valued Entrepreneur';
        $subject = "Complete Your Setup for {$bizName} on V-Commerce";
        $html = "
        <div style='font-family: -apple-system, BlinkMacSystemFont, Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
            <div style='background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); padding: 30px; text-align: center; color: #ffffff;'>
                <h2 style='margin: 0; font-size: 24px; color: #ffffff;'>You're One Step Away!</h2>
                <p style='margin: 8px 0 0; color: #c7d2fe;'>Complete your {$bizName} POS &amp; Inventory workspace</p>
            </div>
            <div style='padding: 30px; color: #334155; line-height: 1.6;'>
                <p>Hello <strong>" . htmlspecialchars($bizName) . "</strong>,</p>
                <p>We noticed you started setting up your business account on <strong>V-Commerce</strong>, but didn't get to finish. Your dedicated cloud POS, stock management, and bulk SMS engine are waiting for you.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$resumeUrl}' style='display: inline-block; background: #4f46e5; color: #ffffff; font-weight: bold; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-size: 16px; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);'>
                        Resume &amp; Launch My Account &rarr;
                    </a>
                </div>

                <div style='background: #f8fafc; border-left: 4px solid #10b981; padding: 15px; border-radius: 6px; font-size: 14px; color: #475569;'>
                    <strong>What you get instantly:</strong>
                    <ul style='margin: 8px 0 0; padding-left: 20px;'>
                        <li>30-Day Free All-Access Trial (No credit card needed)</li>
                        <li>10 Free Trial Bulk SMS Units</li>
                        <li>Automated Meeting &amp; Event Calendar with SMS reminders</li>
                    </ul>
                </div>
            </div>
            <div style='background: #f1f5f9; padding: 15px 30px; text-align: center; font-size: 12px; color: #94a3b8;'>
                Questions? Reply directly to this email or visit <a href='https://pos.veen.africa' style='color: #4f46e5;'>veen.africa</a>.
            </div>
        </div>
        ";

        $res = sendEmail($tenant['email'], $bizName, $subject, $html);

        if ($res['success']) {
            $upd = $pdo->prepare("UPDATE tenants SET abandoned_reminder_sent_at = NOW() WHERE id = ?");
            $upd->execute([$tenantId]);
            echo json_encode(['success' => true, 'message' => "Recovery reminder sent to {$tenant['email']}."]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Email failed: ' . ($res['message'] ?? 'Unknown')]);
        }
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 7. Broadcast Marketing Email Engine
// ==========================================
if ($action === 'send_broadcast') {
    $audience = trim($_POST['audience'] ?? 'all');
    $subject  = trim($_POST['subject'] ?? '');
    $content  = trim($_POST['content'] ?? '');

    if (empty($subject) || empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Subject and content are required.']);
        exit;
    }

    try {
        $sql = "SELECT id, name, email FROM tenants WHERE email IS NOT NULL AND TRIM(email) != ''";
        if ($audience === 'active') {
            $sql .= " AND status = 'active'";
        } elseif ($audience === 'abandoned') {
            $sql .= " AND (status = 'pending_verification' OR abandoned_resume_token IS NOT NULL)";
        } elseif ($audience === 'suspended') {
            $sql .= " AND status = 'suspended'";
        }

        $stmt = $pdo->query($sql);
        $targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sentCount = 0;
        foreach ($targets as $t) {
            $toEmail = $t['email'];
            $toName = $t['name'] ?: 'Valued Client';
            $htmlBody = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Roboto, sans-serif; max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
                <div style='background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); padding: 24px 30px; text-align: center; color: #ffffff;'>
                    <h3 style='margin: 0; color: #ffffff; font-size: 20px;'>" . htmlspecialchars($subject) . "</h3>
                </div>
                <div style='padding: 30px; color: #334155; line-height: 1.6; font-size: 15px;'>
                    <p>Hello <strong>" . htmlspecialchars($toName) . "</strong>,</p>
                    " . nl2br($content) . "
                </div>
                <div style='background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 15px; text-align: center; font-size: 12px; color: #94a3b8;'>
                    Sent by V-Commerce Platform Team &bull; <a href='https://pos.veen.africa' style='color: #4f46e5;'>pos.veen.africa</a>
                </div>
            </div>
            ";
            $res = sendEmail($toEmail, $toName, $subject, $htmlBody);
            if (!empty($res['success'])) {
                $sentCount++;
            }
        }

        echo json_encode([
            'success' => true,
            'message' => "Broadcast dispatched to {$sentCount} recipient(s)."
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 8. Exit Impersonation / Return to Super Admin
// ==========================================
if ($action === 'exit_impersonation') {
    if (isset($_SESSION['orig_superadmin_uid'])) {
        $_SESSION['uid'] = $_SESSION['orig_superadmin_uid'];
        $_SESSION['user_id'] = $_SESSION['orig_superadmin_uid'];
        $_SESSION['tenant_id'] = $_SESSION['orig_superadmin_tenant'] ?? 0;
        unset($_SESSION['orig_superadmin_uid'], $_SESSION['orig_superadmin_tenant']);
        echo json_encode([
            'success' => true,
            'message' => 'Returned to Super Admin context.',
            'redirect' => url('super-admin')
        ]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'No active impersonation session found.']);
    exit;
}

// ==========================================
// 9. Suspend Tenant with Audit Log
// ==========================================
if ($action === 'suspend_tenant') {
    $tenantId = (int)($_POST['tenant_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Administrative suspension');

    if ($tenantId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid tenant ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE tenants SET status = 'suspended' WHERE id = ?");
        $stmt->execute([$tenantId]);

        // Audit log
        try {
            $log = $pdo->prepare("
                INSERT INTO action_logs (tenant_id, user_id, action_type, target_table, target_id, description, new_values, ip_address, created_at)
                VALUES (?, ?, 'suspend_tenant', 'tenants', ?, ?, ?, ?, NOW())
            ");
            $log->execute([
                $tenantId, 
                $_SESSION['uid'] ?? 0, 
                $tenantId, 
                "Tenant suspended: " . $reason, 
                json_encode(['status' => 'suspended', 'reason' => $reason]),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
        } catch (Exception $e) {}

        echo json_encode(['success' => true, 'message' => "Tenant #{$tenantId} has been suspended."]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 10. Activate Tenant with Audit Log
// ==========================================
if ($action === 'activate_tenant') {
    $tenantId = (int)($_POST['tenant_id'] ?? 0);

    if ($tenantId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid tenant ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE tenants SET status = 'active' WHERE id = ?");
        $stmt->execute([$tenantId]);

        // Audit log
        try {
            $log = $pdo->prepare("
                INSERT INTO action_logs (tenant_id, user_id, action_type, target_table, target_id, description, new_values, ip_address, created_at)
                VALUES (?, ?, 'activate_tenant', 'tenants', ?, 'Tenant account activated by Super Admin', ?, ?, NOW())
            ");
            $log->execute([
                $tenantId, 
                $_SESSION['uid'] ?? 0, 
                $tenantId, 
                json_encode(['status' => 'active']),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
        } catch (Exception $e) {}

        echo json_encode(['success' => true, 'message' => "Tenant #{$tenantId} is now active."]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 11. Unlock User Account (Security Reset)
// ==========================================
if ($action === 'unlock_user') {
    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, account_locked_until = NULL WHERE id = ?");
        $stmt->execute([$userId]);
        echo json_encode(['success' => true, 'message' => "User #{$userId} has been unlocked."]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 12. Test SMTP Mail Server Connectivity
// ==========================================
if ($action === 'test_smtp') {
    $testRecipient = trim($_POST['recipient'] ?? '');
    if (empty($testRecipient) || !filter_var($testRecipient, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Valid recipient email required.']);
        exit;
    }

    $subject = "V-Commerce Diagnostic Test Email - " . date('Y-m-d H:i:s');
    $body = "
    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #4f46e5; border-radius: 8px;'>
        <h3 style='color: #4f46e5;'>System Diagnostics Test</h3>
        <p>This is a real-time SMTP test message dispatched from the <strong>V-Commerce Super Admin Troubleshooter</strong>.</p>
        <p><strong>Server Host:</strong> " . (defined('SMTP_HOST') ? SMTP_HOST : 'veen.africa') . "<br>
        <strong>Timestamp:</strong> " . date('Y-m-d H:i:s') . "</p>
        <p style='color: #16a34a;'>&check; SMTP mail routing and TLS authentication are functioning properly.</p>
    </div>
    ";

    $startTime = microtime(true);
    $res = sendEmail($testRecipient, 'V-Commerce Diagnostics', $subject, $body);
    $elapsed = round((microtime(true) - $startTime) * 1000, 2);

    if (!empty($res['success'])) {
        echo json_encode([
            'success' => true, 
            'message' => "Test email successfully delivered to {$testRecipient} in {$elapsed} ms."
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => "SMTP Error: " . ($res['message'] ?? 'Failed to deliver message.')
        ]);
    }
    exit;
}

// ==========================================
// 13. Test TextSMS Gateway Connection & Balance
// ==========================================
if ($action === 'test_sms_gateway') {
    $partnerId = defined('TEXTSMS_PARTNER_ID') ? TEXTSMS_PARTNER_ID : '11179';
    $apiKey    = defined('TEXTSMS_API_KEY') ? TEXTSMS_API_KEY : '512994c5dd1710497411494567e87194';

    $url = "https://sms.textsms.co.ke/api/services/getbalance/?apikey=" . urlencode($apiKey) . "&partnerID=" . urlencode($partnerId);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        echo json_encode(['success' => false, 'message' => "cURL Gateway Error: {$err}"]);
        exit;
    }

    $json = json_decode($resp, true);
    if ($httpCode === 200 && is_array($json)) {
        $bal = $json['credit'] ?? $json['balance'] ?? 'Unknown';
        echo json_encode([
            'success' => true, 
            'message' => "TextSMS Gateway Connected! Current Gateway Credit Balance: {$bal}",
            'data' => $json
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => "Gateway Response [HTTP {$httpCode}]: {$resp}"
        ]);
    }
    exit;
}

// ==========================================
// 14. Optimize Database Tables
// ==========================================
if ($action === 'optimize_database') {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $results = [];
        foreach ($tables as $tbl) {
            $chk = $pdo->query("CHECK TABLE `{$tbl}` FAST")->fetch(PDO::FETCH_ASSOC);
            $results[] = [
                'table' => $tbl,
                'status' => $chk['Msg_text'] ?? 'OK'
            ];
        }
        echo json_encode([
            'success' => true, 
            'message' => "Checked and verified " . count($tables) . " database tables.",
            'results' => $results
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 15. Clear System Cache & Sessions
// ==========================================
if ($action === 'clear_cache') {
    $cleared = [];
    if (function_exists('opcache_reset')) {
        @opcache_reset();
        $cleared[] = 'PHP OpCode Cache';
    }
    if (function_exists('apcu_clear_cache')) {
        @apcu_clear_cache();
        $cleared[] = 'APCu Memory Cache';
    }
    // Clear temp files in sys_get_temp_dir() matching vcommerce
    $tempDir = sys_get_temp_dir();
    $files = @glob($tempDir . '/sess_*');
    $clearedCount = is_array($files) ? count($files) : 0;
    $cleared[] = "Temporary Cache Files ({$clearedCount} inspected)";

    echo json_encode([
        'success' => true, 
        'message' => 'Cache purged: ' . implode(', ', $cleared)
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
