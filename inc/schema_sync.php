<?php
/**
 * V-Commerce Desktop & Server Database Self-Healing Schema Synchronizer
 * Automatically ensures all required tables, columns, and permissions are present.
 */

if (!isset($pdo) || !$pdo) {
    return;
}

// Quick check if already verified in this session to ensure 0ms overhead
if (!empty($_SESSION['schema_verified_v3'])) {
    return;
}

try {
    // 1. Ensure Services & Job Cards tables exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `service_categories` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `name` VARCHAR(150) NOT NULL,
          `icon` VARCHAR(60) DEFAULT 'ti-tool',
          `description` TEXT NULL,
          `status` ENUM('active', 'inactive') DEFAULT 'active',
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          INDEX (`tenant_id`),
          INDEX (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `services` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `category_id` INT NULL,
          `name` VARCHAR(255) NOT NULL,
          `code` VARCHAR(50) NULL,
          `pricing_type` ENUM('fixed', 'unit', 'hourly', 'custom') DEFAULT 'fixed',
          `unit_name` VARCHAR(50) DEFAULT 'service',
          `price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `estimated_duration` VARCHAR(100) NULL,
          `description` TEXT NULL,
          `is_active` TINYINT(1) DEFAULT 1,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX (`tenant_id`),
          INDEX (`category_id`),
          INDEX (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `service_stages` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `stage_key` VARCHAR(50) NOT NULL,
          `name` VARCHAR(100) NOT NULL,
          `color` VARCHAR(30) DEFAULT '#0284c7',
          `bg_color` VARCHAR(30) DEFAULT '#e0f2fe',
          `icon` VARCHAR(50) DEFAULT 'ti-circle',
          `sort_order` INT DEFAULT 0,
          `send_sms_on_enter` TINYINT(1) DEFAULT 0,
          `sms_template` TEXT NULL,
          `is_final` TINYINT(1) DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          INDEX (`tenant_id`),
          INDEX (`stage_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Ensure unique composite index so a tenant cannot have duplicate stage keys
    $idx = $pdo->query("SHOW INDEX FROM `service_stages` WHERE Key_name = 'uk_tenant_stage'")->fetch();
    if (!$idx) {
        try {
            $pdo->exec("ALTER TABLE `service_stages` ADD UNIQUE KEY `uk_tenant_stage` (`tenant_id`, `stage_key`)");
            error_log("[SchemaSync] Added uk_tenant_stage unique index on service_stages");
        } catch (Throwable $e) {
            error_log("[SchemaSync] Could not add uk_tenant_stage (duplicates may exist): " . $e->getMessage());
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_cards` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `uuid` CHAR(36) NOT NULL,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `location_id` INT NOT NULL DEFAULT 1,
          `job_number` VARCHAR(50) NOT NULL,
          `customer_id` INT NOT NULL,
          `item_name` VARCHAR(255) NOT NULL,
          `item_identifier` VARCHAR(100) NULL,
          `brand_model` VARCHAR(150) NULL,
          `color` VARCHAR(100) NULL,
          `intake_condition` TEXT NULL,
          `special_instructions` TEXT NULL,
          `priority` ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
          `status` ENUM('received', 'in_progress', 'quality_check', 'ready', 'delivered', 'cancelled') DEFAULT 'received',
          `stage_id` INT NULL,
          `assigned_to` INT NULL,
          `intake_date` DATETIME NOT NULL,
          `promised_date` DATETIME NULL,
          `completed_date` DATETIME NULL,
          `delivered_date` DATETIME NULL,
          `total_services_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `total_parts_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `tax_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `grand_total` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `deposit_paid` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `balance_due` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `payment_status` ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
          `payment_method` VARCHAR(50) DEFAULT 'cash',
          `pos_order_id` INT NULL,
          `pos_invoice_id` INT NULL,
          `created_by` INT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX (`uuid`),
          INDEX (`tenant_id`),
          INDEX (`location_id`),
          INDEX (`job_number`),
          INDEX (`customer_id`),
          INDEX (`status`),
          INDEX (`priority`),
          INDEX (`assigned_to`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_card_items` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `job_card_id` INT NOT NULL,
          `type` ENUM('service', 'part', 'custom') DEFAULT 'service',
          `service_id` INT NULL,
          `product_id` INT NULL,
          `item_name` VARCHAR(255) NOT NULL,
          `quantity` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
          `unit_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `total_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
          `technician_notes` TEXT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          INDEX (`job_card_id`),
          INDEX (`service_id`),
          INDEX (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_card_logs` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `job_card_id` INT NOT NULL,
          `from_status` VARCHAR(50) NULL,
          `to_status` VARCHAR(50) NOT NULL DEFAULT 'received',
          `user_id` INT NULL,
          `action` VARCHAR(255) NOT NULL,
          `notes` TEXT NULL,
          `sms_sent` TINYINT(1) NOT NULL DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          INDEX (`job_card_id`),
          INDEX (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Upgrade tables created by older schema sync versions. Keep the default
    // so log writes from any older application instance remain compatible.
    $logColumns = $pdo->query("SHOW COLUMNS FROM `job_card_logs`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('from_status', $logColumns, true)) {
        $pdo->exec("ALTER TABLE `job_card_logs` ADD COLUMN `from_status` VARCHAR(50) NULL AFTER `job_card_id`");
    }
    if (!in_array('to_status', $logColumns, true)) {
        $pdo->exec("ALTER TABLE `job_card_logs` ADD COLUMN `to_status` VARCHAR(50) NOT NULL DEFAULT 'received' AFTER `from_status`");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_card_payments` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL DEFAULT 1,
          `job_card_id` INT NOT NULL,
          `customer_id` INT NULL,
          `amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
          `payment_method` VARCHAR(50) NOT NULL DEFAULT 'cash',
          `payment_type` ENUM('deposit', 'installment', 'full_settlement') NOT NULL DEFAULT 'deposit',
          `reference` VARCHAR(150) NULL,
          `notes` TEXT NULL,
          `received_by` INT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          INDEX (`tenant_id`),
          INDEX (`job_card_id`),
          INDEX (`customer_id`),
          INDEX (`created_at`),
          INDEX (`payment_method`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Ensure uuid column exists on job_cards if table already existed from earlier schema
    $colCheck = $pdo->query("SHOW COLUMNS FROM `job_cards` LIKE 'uuid'")->fetch();
    if (!$colCheck) {
        $pdo->exec("ALTER TABLE `job_cards` ADD COLUMN `uuid` CHAR(36) NOT NULL AFTER `id`, ADD INDEX (`uuid`)");
        // Backfill any existing records
        $stmt = $pdo->query("SELECT `id` FROM `job_cards` WHERE `uuid` IS NULL OR `uuid` = ''");
        $updateStmt = $pdo->prepare("UPDATE `job_cards` SET `uuid` = ? WHERE `id` = ?");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
            $updateStmt->execute([$uuid, $row['id']]);
        }
    }

    // 3. Ensure permissions exist
    $pdo->exec("
        INSERT IGNORE INTO `permissions` (`name`, `label`, `module`) VALUES
        ('read_services', 'View Service Catalog & Rates', 'services'),
        ('create_services', 'Create New Services', 'services'),
        ('edit_services', 'Edit Services & Rates', 'services'),
        ('delete_services', 'Delete Services', 'services'),
        ('read_job_cards', 'View Job Cards & Work Orders', 'job_cards'),
        ('create_job_cards', 'Create New Service Job Cards', 'job_cards'),
        ('edit_job_cards', 'Edit Job Card Details & Items', 'job_cards'),
        ('update_job_status', 'Advance Job Status & Send SMS Alerts', 'job_cards'),
        ('delete_job_cards', 'Cancel / Delete Job Cards', 'job_cards'),
        ('edit_closed_job_cards', 'Edit Closed Job Cards (Delivered & Paid)', 'job_cards'),
        ('read_service_reports', 'View Service & Job Card Reports', 'job_cards');
    ");

    // 4. Ensure Administrator (role_id 1) has all service and job_card permissions
    $pdo->exec("
        INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
        SELECT 1, id FROM `permissions` WHERE `module` IN ('services', 'job_cards');
    ");

    // 5. Ensure default service stages exist for each tenant
    $tenantIds = $pdo->query("SELECT id FROM tenants WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    $defaultStages = [
        ['stage_key' => 'received', 'name' => 'Received / Intake', 'color' => '#0284c7', 'bg_color' => '#e0f2fe', 'icon' => 'ti-inbox', 'sort_order' => 1, 'send_sms_on_enter' => 0, 'is_final' => 0],
        ['stage_key' => 'in_progress', 'name' => 'In Progress', 'color' => '#d97706', 'bg_color' => '#fef3c7', 'icon' => 'ti-settings', 'sort_order' => 2, 'send_sms_on_enter' => 0, 'is_final' => 0],
        ['stage_key' => 'quality_check', 'name' => 'Quality Check', 'color' => '#7c3aed', 'bg_color' => '#ede9fe', 'icon' => 'ti-zoom-check', 'sort_order' => 3, 'send_sms_on_enter' => 0, 'is_final' => 0],
        ['stage_key' => 'ready', 'name' => 'Ready for Pickup', 'color' => '#16a34a', 'bg_color' => '#dcfce7', 'icon' => 'ti-package', 'sort_order' => 4, 'send_sms_on_enter' => 1, 'is_final' => 0],
        ['stage_key' => 'delivered', 'name' => 'Delivered / Collected', 'color' => '#0f766e', 'bg_color' => '#ccfbf1', 'icon' => 'ti-truck-delivery', 'sort_order' => 5, 'send_sms_on_enter' => 1, 'is_final' => 1],
        ['stage_key' => 'cancelled', 'name' => 'Cancelled', 'color' => '#dc2626', 'bg_color' => '#fef2f2', 'icon' => 'ti-x-circle', 'sort_order' => 6, 'send_sms_on_enter' => 0, 'is_final' => 0],
    ];

    foreach ($tenantIds as $tenantId) {
        foreach ($defaultStages as $index => $stage) {
            $pdo->prepare("
                INSERT IGNORE INTO `service_stages` 
                (`tenant_id`, `stage_key`, `name`, `color`, `bg_color`, `icon`, `sort_order`, `send_sms_on_enter`, `is_final`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $tenantId,
                $stage['stage_key'],
                $stage['name'],
                $stage['color'],
                $stage['bg_color'],
                $stage['icon'],
                $stage['sort_order'],
                $stage['send_sms_on_enter'],
                $stage['is_final'],
            ]);
        }
    }

    // Mark as verified in session
    $_SESSION['schema_verified_v3'] = true;
} catch (Throwable $e) {
    // Non-blocking log
    error_log("[SchemaSync] " . $e->getMessage());
}
