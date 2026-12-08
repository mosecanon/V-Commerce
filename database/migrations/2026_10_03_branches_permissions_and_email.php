<?php
/**
 * Migration: Branches Permissions & Email Box Infrastructure
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/cache.php';

global $pdo;

echo "=== Running Branches Permissions & Email Box Migration ===\n";

try {
    // 1. Add Branch permissions to permissions table
    $branchPerms = [
        ['all_branches',    'Allow All Branches', 'branches'],
        ['read_branches',   'Read Branches',      'branches'],
        ['create_branches', 'Create Branches',    'branches'],
        ['edit_branches',   'Edit Branches',      'branches'],
        ['delete_branches', 'Delete Branches',    'branches'],
        ['export_branches', 'Export Branches',    'branches'],
        ['switch_branches', 'Switch Branches',    'branches'],
    ];

    $checkStmt = $pdo->prepare("SELECT id FROM permissions WHERE name = ?");
    $insStmt   = $pdo->prepare("INSERT INTO permissions (name, label, module, created_at) VALUES (?, ?, ?, NOW())");

    $addedPermIds = [];
    foreach ($branchPerms as $bp) {
        $checkStmt->execute([$bp[0]]);
        $existingId = $checkStmt->fetchColumn();
        if (!$existingId) {
            $insStmt->execute([$bp[0], $bp[1], $bp[2]]);
            $newId = (int)$pdo->lastInsertId();
            $addedPermIds[] = $newId;
            echo " [+] Added permission: {$bp[0]} (ID: {$newId})\n";
        } else {
            $addedPermIds[] = (int)$existingId;
            echo " [.] Permission exists: {$bp[0]} (ID: {$existingId})\n";
        }
    }

    // 2. Grant all branch permissions to every Admin and Owner role
    $rolesStmt = $pdo->query("SELECT id, tenant_id, name FROM roles WHERE LOWER(name) IN ('admin', 'owner', 'super admin')");
    $adminRoles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);

    $grantStmt = $pdo->prepare("
        INSERT IGNORE INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at)
        VALUES (?, ?, ?, 1, NOW())
    ");

    $grantedCount = 0;
    foreach ($adminRoles as $r) {
        foreach ($addedPermIds as $pid) {
            $grantStmt->execute([$r['id'], $pid, $r['tenant_id']]);
            $grantedCount++;
        }
    }
    echo " [+] Granted branch permissions to " . count($adminRoles) . " admin/owner roles ({$grantedCount} entries)\n";

    // 3. Create email_settings table for IMAP/POP3/SMTP/Gmail integration
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `email_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) NOT NULL,
            `user_id` int(11) DEFAULT NULL,
            `account_name` varchar(100) DEFAULT 'Primary Account',
            `account_type` enum('smtp_imap','gmail','pop3') NOT NULL DEFAULT 'gmail',
            `sender_name` varchar(150) NOT NULL,
            `email_address` varchar(191) NOT NULL,
            `smtp_host` varchar(191) DEFAULT 'smtp.gmail.com',
            `smtp_port` int(11) DEFAULT 587,
            `smtp_username` varchar(191) DEFAULT NULL,
            `smtp_password` varchar(255) DEFAULT NULL,
            `smtp_encryption` enum('tls','ssl','none') NOT NULL DEFAULT 'tls',
            `incoming_type` enum('imap','pop3') NOT NULL DEFAULT 'imap',
            `incoming_host` varchar(191) DEFAULT 'imap.gmail.com',
            `incoming_port` int(11) DEFAULT 993,
            `incoming_username` varchar(191) DEFAULT NULL,
            `incoming_password` varchar(255) DEFAULT NULL,
            `incoming_encryption` enum('ssl','tls','none') NOT NULL DEFAULT 'ssl',
            `signature` text DEFAULT NULL,
            `auto_append_signature` tinyint(1) NOT NULL DEFAULT 1,
            `is_default` tinyint(1) NOT NULL DEFAULT 1,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `last_synced_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tenant_user` (`tenant_id`, `user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo " [+] Table `email_settings` created/verified.\n";

    // 4. Create email_messages table for real webmail storage
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `email_messages` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) NOT NULL,
            `user_id` int(11) DEFAULT NULL,
            `account_id` int(11) DEFAULT NULL,
            `folder` enum('inbox','sent','drafts','trash','starred') NOT NULL DEFAULT 'inbox',
            `message_id` varchar(255) DEFAULT NULL,
            `reply_to_id` varchar(255) DEFAULT NULL,
            `from_name` varchar(150) DEFAULT NULL,
            `from_email` varchar(191) NOT NULL,
            `to_emails` text NOT NULL,
            `cc_emails` text DEFAULT NULL,
            `bcc_emails` text DEFAULT NULL,
            `subject` varchar(255) DEFAULT '(No Subject)',
            `snippet` varchar(255) DEFAULT NULL,
            `body_html` longtext DEFAULT NULL,
            `body_text` longtext DEFAULT NULL,
            `has_attachments` tinyint(1) NOT NULL DEFAULT 0,
            `attachments_data` text DEFAULT NULL,
            `is_read` tinyint(1) NOT NULL DEFAULT 0,
            `is_starred` tinyint(1) NOT NULL DEFAULT 0,
            `date_sent` datetime DEFAULT NULL,
            `date_received` datetime DEFAULT CURRENT_TIMESTAMP,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tenant_folder` (`tenant_id`, `folder`),
            KEY `idx_user_folder` (`user_id`, `folder`),
            KEY `idx_date_received` (`date_received`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo " [+] Table `email_messages` created/verified.\n";

    // 5. Invalidate permissions cache
    if (function_exists('cache_forget')) {
        cache_forget("pos:all_permissions_grouped");
    }

    echo "\n=== Migration completed successfully! ===\n";
} catch (Exception $e) {
    echo " [!] Migration error: " . $e->getMessage() . "\n";
    exit(1);
}
