<?php
/**
 * V-Commerce Automated Safe Database Migrator
 * Compatible with ALL MySQL and MariaDB versions (MySQL 5.6, 5.7, 8.0+, MariaDB)
 */

require_once __DIR__ . '/inc/dbconn.php';
require_once __DIR__ . '/inc/helpers.php';

// Only allow Super Admins or CLI execution
if (php_sapi_name() !== 'cli' && !isSuperAdmin()) {
    die("Access denied. Please sign in as Super Admin to run this migration.");
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

$report = [];

function addColumnIfNotExists(PDO $pdo, string $table, string $column, string $definition): string {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
        $stmt->execute([$column]);
        if ($stmt->fetch()) {
            return "[SKIP] Column `{$table}`.`{$column}` already exists.";
        }
        $pdo->exec("ALTER TABLE `{$table}` ADD `{$column}` {$definition}");
        return "[SUCCESS] Added column `{$table}`.`{$column}`.";
    } catch (Exception $e) {
        return "[ERROR] `{$table}`.`{$column}`: " . $e->getMessage();
    }
}

// 1. Column additions
$report[] = addColumnIfNotExists($pdo, 'tenants', 'abandoned_resume_token', 'VARCHAR(64) NULL AFTER `status`');
$report[] = addColumnIfNotExists($pdo, 'tenants', 'abandoned_reminder_sent_at', 'DATETIME NULL AFTER `abandoned_resume_token`');

// 2. Table creations
$tables = [
    'calendar_events' => "
        CREATE TABLE IF NOT EXISTS `calendar_events` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `tenant_id` INT(11) NOT NULL DEFAULT 1,
          `user_id` INT(11) NOT NULL,
          `title` VARCHAR(255) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `location` VARCHAR(255) DEFAULT NULL,
          `start_time` DATETIME NOT NULL,
          `end_time` DATETIME NOT NULL,
          `color` VARCHAR(30) DEFAULT '#0d6efd',
          `reminder_channel` ENUM('none','email','sms','both') DEFAULT 'none',
          `reminder_lead_minutes` INT(11) DEFAULT 15,
          `reminder_sent` TINYINT(1) DEFAULT 0,
          `attendees` TEXT DEFAULT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `tenant_id` (`tenant_id`,`start_time`),
          KEY `reminder_sent` (`reminder_sent`,`start_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ",

    'sms_credits' => "
        CREATE TABLE IF NOT EXISTS `sms_credits` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `tenant_id` INT(11) NOT NULL,
          `balance` INT(11) NOT NULL DEFAULT 10,
          `total_purchased` INT(11) NOT NULL DEFAULT 0,
          `total_sent` INT(11) NOT NULL DEFAULT 0,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ",

    'sms_pricing' => "
        CREATE TABLE IF NOT EXISTS `sms_pricing` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `network` VARCHAR(50) NOT NULL,
          `label` VARCHAR(100) NOT NULL,
          `price_per_unit` DECIMAL(10,2) NOT NULL DEFAULT 0.65,
          `currency` VARCHAR(10) NOT NULL DEFAULT 'KES',
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `network` (`network`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ",

    'sms_sender_ids' => "
        CREATE TABLE IF NOT EXISTS `sms_sender_ids` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `tenant_id` INT(11) NOT NULL,
          `user_id` INT(11) NOT NULL,
          `sender_id` VARCHAR(11) NOT NULL,
          `business_name` VARCHAR(255) DEFAULT NULL,
          `sample_content` TEXT DEFAULT NULL,
          `certificate_file` VARCHAR(255) DEFAULT NULL,
          `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
          `admin_notes` TEXT DEFAULT NULL,
          `requested_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `reviewed_at` DATETIME DEFAULT NULL,
          PRIMARY KEY (`id`),
          KEY `tenant_id` (`tenant_id`),
          KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ",

    'sms_logs' => "
        CREATE TABLE IF NOT EXISTS `sms_logs` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `tenant_id` INT(11) NOT NULL,
          `user_id` INT(11) NOT NULL,
          `sender_id` VARCHAR(20) NOT NULL,
          `recipient` VARCHAR(50) NOT NULL,
          `message` TEXT NOT NULL,
          `network` VARCHAR(50) DEFAULT 'other',
          `units_deducted` INT(11) NOT NULL DEFAULT 1,
          `cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `gateway_message_id` VARCHAR(100) DEFAULT NULL,
          `status` VARCHAR(50) DEFAULT 'Sent',
          `error_message` TEXT DEFAULT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `tenant_id` (`tenant_id`),
          KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    "
];

foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        $report[] = "[SUCCESS] Table `{$name}` verified / created.";
    } catch (Exception $e) {
        $report[] = "[ERROR] Table `{$name}`: " . $e->getMessage();
    }
}

// 3. Ensure `certificate_file` exists in `sms_sender_ids` if already existed
$report[] = addColumnIfNotExists($pdo, 'sms_sender_ids', 'certificate_file', 'VARCHAR(255) NULL AFTER `sample_content`');

// 4. Seed Dynamic Rates
try {
    $pdo->exec("
        INSERT INTO `sms_pricing` (`network`, `label`, `price_per_unit`, `currency`) VALUES
        ('safaricom', 'Safaricom SMS', 0.65, 'KES'),
        ('airtel', 'Airtel SMS', 0.55, 'KES'),
        ('telkom', 'Telkom SMS', 0.55, 'KES'),
        ('sender_id_registration', 'Custom Sender ID Registration', 8500.00, 'KES')
        ON DUPLICATE KEY UPDATE 
          `label` = VALUES(`label`),
          `price_per_unit` = VALUES(`price_per_unit`);
    ");
    $report[] = "[SUCCESS] Dynamic SMS rates seeded.";
} catch (Exception $e) {
    $report[] = "[ERROR] SMS rates seeding: " . $e->getMessage();
}

// 5. Initial trial units for all tenants without an SMS balance
try {
    $count = $pdo->exec("
        INSERT IGNORE INTO `sms_credits` (`tenant_id`, `balance`, `total_purchased`, `total_sent`, `created_at`, `updated_at`)
        SELECT `id`, 10, 0, 0, NOW(), NOW() 
        FROM `tenants` 
        WHERE `id` NOT IN (SELECT `tenant_id` FROM `sms_credits`);
    ");
    $report[] = "[SUCCESS] SMS trial credits assigned to {$count} tenant(s).";
} catch (Exception $e) {
    $report[] = "[ERROR] SMS trial allocation: " . $e->getMessage();
}

// Output
if (php_sapi_name() === 'cli') {
    echo implode("\n", $report) . "\nMigration Complete!\n";
} else {
    echo "<!DOCTYPE html><html><head><title>Database Migration Complete</title>
    <link rel='stylesheet' href='assets/css/bootstrap.min.css'></head>
    <body class='bg-light p-5'><div class='container'><div class='card shadow-sm p-4'>
    <h3 class='fw-bold text-success mb-3'>Database Migration Complete</h3>
    <ul class='list-group mb-3'>";
    foreach ($report as $r) {
        $badge = strpos($r, '[SUCCESS]') !== false ? 'text-success' : (strpos($r, '[SKIP]') !== false ? 'text-muted' : 'text-danger');
        echo "<li class='list-group-item {$badge} font-monospace small'>" . htmlspecialchars($r) . "</li>";
    }
    echo "</ul><a href='super-admin/index.php' class='btn btn-primary'>Go to Super Admin Command Center</a></div></div></body></html>";
}
