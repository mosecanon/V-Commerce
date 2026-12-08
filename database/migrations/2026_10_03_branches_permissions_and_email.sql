-- ====================================================================
-- V-COMMERCE: BRANCHES PERMISSIONS & EMAIL BOX INFRASTRUCTURE MIGRATION
-- Migration File: database/migrations/2026_10_03_branches_permissions_and_email.sql
-- ====================================================================

-- 1. Insert Branch Permissions
INSERT IGNORE INTO `permissions` (`name`, `label`, `module`, `created_at`) VALUES
('all_branches',    'Allow All Branches', 'branches', NOW()),
('read_branches',   'Read Branches',      'branches', NOW()),
('create_branches', 'Create Branches',    'branches', NOW()),
('edit_branches',   'Edit Branches',      'branches', NOW()),
('delete_branches', 'Delete Branches',    'branches', NOW()),
('export_branches', 'Export Branches',    'branches', NOW()),
('switch_branches', 'Switch Branches',    'branches', NOW());

-- 2. Grant Branch Permissions to all existing Admin & Owner roles
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`, `tenant_id`, `granted`, `created_at`)
SELECT r.id, p.id, r.tenant_id, 1, NOW()
FROM `roles` r
CROSS JOIN `permissions` p
WHERE LOWER(r.name) IN ('admin', 'owner', 'super admin')
  AND p.module = 'branches';

-- 3. Email Settings Table (Supports SMTP/IMAP, POP3, and Gmail)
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

-- 4. Email Messages Table (Stores incoming & outgoing messages, drafts, sent items)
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
