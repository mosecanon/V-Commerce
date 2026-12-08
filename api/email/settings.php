<?php
/**
 * API: Email Account Settings (Multi-Account Support: IMAP / POP3 / SMTP / Gmail)
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/mailer.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);
$action    = $_REQUEST['action'] ?? 'get';

try {
    // -------------------------------------------------------------
    // ACTION: list - List all accounts for tenant with unread counts
    // -------------------------------------------------------------
    if ($action === 'list') {
        $stmt = $pdo->prepare("
            SELECT 
                s.id, s.tenant_id, s.user_id, s.account_name, s.account_type,
                s.sender_name, s.email_address, s.smtp_host, s.smtp_port,
                s.smtp_encryption, s.incoming_type, s.incoming_host, s.incoming_port,
                s.incoming_encryption, s.signature, s.auto_append_signature,
                s.is_default, s.is_active, s.last_synced_at, s.created_at,
                (SELECT COUNT(*) FROM email_messages m 
                 WHERE m.tenant_id = s.tenant_id AND m.user_id = s.user_id AND m.account_id = s.id AND m.folder = 'inbox' AND m.is_read = 0) AS unread_count,
                (SELECT COUNT(*) FROM email_messages m 
                 WHERE m.tenant_id = s.tenant_id AND m.user_id = s.user_id AND m.account_id = s.id AND m.folder = 'inbox') AS total_inbox
            FROM email_settings s
            WHERE s.tenant_id = ? AND s.user_id = ?
            ORDER BY s.is_default DESC, s.id ASC
        ");
        $stmt->execute([$tenant_id, $user_id]);
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate unified total inbox and unread across all accounts
        $totalUnread = 0;
        $totalInbox = 0;
        foreach ($accounts as &$acc) {
            $acc['unread_count'] = (int)$acc['unread_count'];
            $acc['total_inbox']  = (int)$acc['total_inbox'];
            $totalUnread += $acc['unread_count'];
            $totalInbox  += $acc['total_inbox'];
        }
        unset($acc);

        echo json_encode([
            'success'      => true,
            'accounts'     => $accounts,
            'total_unread' => $totalUnread,
            'total_inbox'  => $totalInbox
        ]);
        exit;
    }

    // -------------------------------------------------------------
    // ACTION: get - Fetch specific account or default account settings
    // -------------------------------------------------------------
    if ($action === 'get') {
        $accountId = (int)($_GET['account_id'] ?? 0);

        if ($accountId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ? LIMIT 1");
            $stmt->execute([$tenant_id, $user_id, $accountId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT * FROM email_settings 
                WHERE tenant_id = ? AND user_id = ?
                ORDER BY is_default DESC, id DESC 
                LIMIT 1
            ");
            $stmt->execute([$tenant_id, $user_id]);
        }
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$settings) {
            // Provide sensible defaults
            $settings = [
                'id'                    => 0,
                'account_name'          => 'Primary Account',
                'account_type'          => 'gmail',
                'sender_name'           => $_SESSION['user_name'] ?? 'My Business',
                'email_address'         => $_SESSION['user_email'] ?? '',
                'smtp_host'             => 'smtp.gmail.com',
                'smtp_port'             => 587,
                'smtp_username'         => $_SESSION['user_email'] ?? '',
                'smtp_password'         => '',
                'smtp_encryption'       => 'tls',
                'incoming_type'         => 'imap',
                'incoming_host'         => 'imap.gmail.com',
                'incoming_port'         => 993,
                'incoming_username'     => $_SESSION['user_email'] ?? '',
                'incoming_password'     => '',
                'incoming_encryption'   => 'ssl',
                'signature'             => "<p>Best regards,<br><strong>" . htmlspecialchars($_SESSION['user_name'] ?? 'Business Team') . "</strong><br><small style='color: #64748b;'>Sent via V-Commerce Mail</small></p>",
                'auto_append_signature' => 1,
                'is_default'            => 1,
                'is_active'             => 1,
                'is_configured'         => false
            ];
        } else {
            $settings['is_configured'] = !empty($settings['smtp_password']);
            if (!empty($settings['smtp_password'])) {
                $settings['smtp_password_masked'] = str_repeat('•', 8) . substr($settings['smtp_password'], -3);
            }
        }

        echo json_encode(['success' => true, 'settings' => $settings]);
        exit;
    }

    // -------------------------------------------------------------
    // ACTION: save - Add new account or update existing account
    // -------------------------------------------------------------
    if ($action === 'save') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Invalid method');
        }

        $accountId        = (int)($_POST['account_id'] ?? 0);
        $account_name     = trim($_POST['account_name'] ?? '');
        $account_type     = trim($_POST['account_type'] ?? 'gmail');
        $sender_name      = trim($_POST['sender_name'] ?? '');
        $email_address    = trim($_POST['email_address'] ?? '');
        $smtp_password    = trim($_POST['smtp_password'] ?? '');
        $incoming_password= trim($_POST['incoming_password'] ?? '');
        $signature        = $_POST['signature'] ?? '';
        $auto_signature   = isset($_POST['auto_append_signature']) ? (int)$_POST['auto_append_signature'] : 1;
        $is_default       = isset($_POST['is_default']) ? (int)$_POST['is_default'] : 0;

        if (empty($email_address) || !filter_var($email_address, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('A valid email address is required.');
        }

        if (empty($sender_name)) {
            $sender_name = $email_address;
        }

        if (empty($account_name)) {
            $account_name = $sender_name . ' (' . $email_address . ')';
        }

        // Configure hosts according to account type
        if ($account_type === 'gmail') {
            $smtp_host           = 'smtp.gmail.com';
            $smtp_port           = 587;
            $smtp_encryption     = 'tls';
            $incoming_type       = 'imap';
            $incoming_host       = 'imap.gmail.com';
            $incoming_port       = 993;
            $incoming_encryption = 'ssl';
            $smtp_username       = $email_address;
            $incoming_username   = $email_address;
        } elseif ($account_type === 'pop3') {
            $smtp_host           = trim($_POST['smtp_host'] ?? '');
            $smtp_port           = (int)($_POST['smtp_port'] ?? 587);
            $smtp_encryption     = trim($_POST['smtp_encryption'] ?? 'tls');
            $incoming_type       = 'pop3';
            $incoming_host       = trim($_POST['incoming_host'] ?? '');
            $incoming_port       = (int)($_POST['incoming_port'] ?? 995);
            $incoming_encryption = trim($_POST['incoming_encryption'] ?? 'ssl');
            $smtp_username       = trim($_POST['smtp_username'] ?? $email_address);
            $incoming_username   = trim($_POST['incoming_username'] ?? $email_address);
        } else {
            // Standard Custom SMTP & IMAP
            $smtp_host           = trim($_POST['smtp_host'] ?? '');
            $smtp_port           = (int)($_POST['smtp_port'] ?? 587);
            $smtp_encryption     = trim($_POST['smtp_encryption'] ?? 'tls');
            $incoming_type       = 'imap';
            $incoming_host       = trim($_POST['incoming_host'] ?? '');
            $incoming_port       = (int)($_POST['incoming_port'] ?? 993);
            $incoming_encryption = trim($_POST['incoming_encryption'] ?? 'ssl');
            $smtp_username       = trim($_POST['smtp_username'] ?? $email_address);
            $incoming_username   = trim($_POST['incoming_username'] ?? $email_address);
        }

        // Check if updating an existing record
        $existing = null;
        if ($accountId > 0) {
            $checkStmt = $pdo->prepare("SELECT * FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ? LIMIT 1");
            $checkStmt->execute([$tenant_id, $user_id, $accountId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
        }

        // Count existing accounts to determine if this is the first
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM email_settings WHERE tenant_id = ? AND user_id = ?");
        $countStmt->execute([$tenant_id, $user_id]);
        $totalAccounts = (int)$countStmt->fetchColumn();

        if ($totalAccounts === 0) {
            $is_default = 1;
        }

        // If password was left blank, retain old password
        if (empty($smtp_password) && $existing) {
            $smtp_password = $existing['smtp_password'];
        }
        if (empty($incoming_password)) {
            $incoming_password = $smtp_password;
        }

        // If setting this account as default, unset other accounts for this user
        if ($is_default === 1) {
            $unsetDefault = $pdo->prepare("UPDATE email_settings SET is_default = 0 WHERE tenant_id = ? AND user_id = ?");
            $unsetDefault->execute([$tenant_id, $user_id]);
        }

        if ($existing) {
            // Update
            $upd = $pdo->prepare("
                UPDATE email_settings SET 
                    account_name = ?,
                    account_type = ?,
                    sender_name = ?,
                    email_address = ?,
                    smtp_host = ?,
                    smtp_port = ?,
                    smtp_username = ?,
                    smtp_password = ?,
                    smtp_encryption = ?,
                    incoming_type = ?,
                    incoming_host = ?,
                    incoming_port = ?,
                    incoming_username = ?,
                    incoming_password = ?,
                    incoming_encryption = ?,
                    signature = ?,
                    auto_append_signature = ?,
                    is_default = CASE WHEN ? = 1 THEN 1 ELSE is_default END,
                    is_active = 1,
                    updated_at = NOW()
                WHERE id = ? AND tenant_id = ? AND user_id = ?
            ");
            $upd->execute([
                $account_name, $account_type, $sender_name, $email_address,
                $smtp_host, $smtp_port, $smtp_username, $smtp_password, $smtp_encryption,
                $incoming_type, $incoming_host, $incoming_port, $incoming_username, $incoming_password, $incoming_encryption,
                $signature, $auto_signature, $is_default, $existing['id'], $tenant_id, $user_id
            ]);
            $settingId = $existing['id'];
        } else {
            // Insert new account
            $ins = $pdo->prepare("
                INSERT INTO email_settings (
                    tenant_id, user_id, account_name, account_type, sender_name, email_address,
                    smtp_host, smtp_port, smtp_username, smtp_password, smtp_encryption,
                    incoming_type, incoming_host, incoming_port, incoming_username, incoming_password, incoming_encryption,
                    signature, auto_append_signature, is_default, is_active, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, 1, NOW(), NOW()
                )
            ");
            $ins->execute([
                $tenant_id, $user_id, $account_name, $account_type, $sender_name, $email_address,
                $smtp_host, $smtp_port, $smtp_username, $smtp_password, $smtp_encryption,
                $incoming_type, $incoming_host, $incoming_port, $incoming_username, $incoming_password, $incoming_encryption,
                $signature, $auto_signature, $is_default
            ]);
            $settingId = (int)$pdo->lastInsertId();
        }

        echo json_encode([
            'success'    => true,
            'message'    => 'Email account saved successfully!',
            'account_id' => $settingId
        ]);
        exit;
    }

    // -------------------------------------------------------------
    // ACTION: set_default - Set specific account as primary
    // -------------------------------------------------------------
    if ($action === 'set_default') {
        $accountId = (int)($_POST['account_id'] ?? 0);
        if ($accountId <= 0) {
            throw new Exception('Invalid account ID');
        }

        $pdo->prepare("UPDATE email_settings SET is_default = 0 WHERE tenant_id = ? AND user_id = ?")->execute([$tenant_id, $user_id]);
        $pdo->prepare("UPDATE email_settings SET is_default = 1 WHERE tenant_id = ? AND user_id = ? AND id = ?")->execute([$tenant_id, $user_id, $accountId]);

        echo json_encode(['success' => true, 'message' => 'Default email account updated!']);
        exit;
    }

    // -------------------------------------------------------------
    // ACTION: delete - Delete an account
    // -------------------------------------------------------------
    if ($action === 'delete') {
        $accountId = (int)($_POST['account_id'] ?? 0);
        if ($accountId <= 0) {
            throw new Exception('Invalid account ID');
        }

        // Check if it was default
        $stmt = $pdo->prepare("SELECT is_default FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ?");
        $stmt->execute([$tenant_id, $user_id, $accountId]);
        $isDef = (int)$stmt->fetchColumn();

        // Delete account
        $del = $pdo->prepare("DELETE FROM email_settings WHERE tenant_id = ? AND user_id = ? AND id = ?");
        $del->execute([$tenant_id, $user_id, $accountId]);

        // If it was default, make another active account default
        if ($isDef === 1) {
            $pdo->prepare("UPDATE email_settings SET is_default = 1 WHERE tenant_id = ? AND user_id = ? ORDER BY id ASC LIMIT 1")->execute([$tenant_id, $user_id]);
        }

        echo json_encode(['success' => true, 'message' => 'Account removed successfully!']);
        exit;
    }

    // -------------------------------------------------------------
    // ACTION: test - Test connection
    // -------------------------------------------------------------
    if ($action === 'test') {
        $accountId        = (int)($_POST['account_id'] ?? 0);
        $email_address    = trim($_POST['email_address'] ?? '');
        $smtp_password    = trim($_POST['smtp_password'] ?? '');
        $smtp_host        = trim($_POST['smtp_host'] ?? 'smtp.gmail.com');
        $smtp_port        = (int)($_POST['smtp_port'] ?? 587);
        $smtp_encryption  = trim($_POST['smtp_encryption'] ?? 'tls');

        if (empty($email_address)) {
            throw new Exception('Please enter an email address to test.');
        }

        if (empty($smtp_password) && $accountId > 0) {
            $stmt = $pdo->prepare("SELECT smtp_password FROM email_settings WHERE tenant_id = ? AND id = ? LIMIT 1");
            $stmt->execute([$tenant_id, $accountId]);
            $smtp_password = $stmt->fetchColumn() ?: '';
        }

        if (empty($smtp_password)) {
            // Attempt fallback to default account password
            $stmt = $pdo->prepare("SELECT smtp_password FROM email_settings WHERE tenant_id = ? LIMIT 1");
            $stmt->execute([$tenant_id]);
            $smtp_password = $stmt->fetchColumn() ?: '';
        }

        if (empty($smtp_password)) {
            throw new Exception('Password or App Password is required for connection testing.');
        }

        $testConfig = [
            'smtp_host'       => $smtp_host,
            'smtp_port'       => $smtp_port,
            'smtp_username'   => $email_address,
            'smtp_password'   => $smtp_password,
            'smtp_encryption' => $smtp_encryption,
            'from_email'      => $email_address,
            'from_name'       => 'Connection Tester',
        ];

        try {
            $mail = createMailerInstance($testConfig);
            $mail->Timeout = 10;
            $connected = $mail->smtpConnect();
            if ($connected) {
                $mail->smtpClose();
                echo json_encode([
                    'success' => true,
                    'message' => 'Connection successful! Outgoing SMTP server authenticated properly.'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error'   => 'Could not authenticate with SMTP server. For Gmail, make sure you are using a 16-character App Password (not your normal password).'
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error'   => 'Connection failed: ' . $e->getMessage() . '. Tip: Check host, port, or Gmail App Password.'
            ]);
        }
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
