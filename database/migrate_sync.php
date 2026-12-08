<?php
require_once __DIR__ . '/../inc/dbconn.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `sync_queue` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL,
          `action_type` VARCHAR(50) NOT NULL,
          `record_ref` VARCHAR(100) NOT NULL,
          `payload` LONGTEXT NOT NULL,
          `status` ENUM('pending', 'synced', 'failed') DEFAULT 'pending',
          `retry_count` INT DEFAULT 0,
          `last_error` TEXT NULL,
          `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
          `synced_at` DATETIME NULL,
          INDEX `idx_tenant_status` (`tenant_id`, `status`),
          INDEX `idx_record_ref` (`record_ref`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `sync_settings` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `tenant_id` INT NOT NULL,
          `setting_key` VARCHAR(100) NOT NULL,
          `setting_value` TEXT NULL,
          `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY `uniq_tenant_key` (`tenant_id`, `setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    echo "Sync tables verified and created successfully.\n";
} catch (Exception $e) {
    echo "Error creating sync tables: " . $e->getMessage() . "\n";
}
