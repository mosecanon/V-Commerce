<?php
/**
 * Migration: Error Logging & System Monitoring System
 * Creates tables for error logging, system monitoring, and automated recovery
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Creating Error Logging & Monitoring System ===\n\n";

try {
    // 1. Error Logs Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `error_logs` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT NOT NULL DEFAULT 1,
            `error_type` VARCHAR(100) NOT NULL,
            `error_message` TEXT NOT NULL,
            `error_code` VARCHAR(50) NULL,
            `file` VARCHAR(255) NULL,
            `line` INT NULL,
            `trace` TEXT NULL,
            `request_url` VARCHAR(500) NULL,
            `request_method` VARCHAR(10) NULL,
            `request_data` JSON NULL,
            `user_id` INT NULL,
            `user_agent` VARCHAR(500) NULL,
            `ip_address` VARCHAR(45) NULL,
            `severity` ENUM('debug', 'info', 'warning', 'error', 'critical') DEFAULT 'error',
            `resolved` TINYINT(1) DEFAULT 0,
            `resolved_by` INT NULL,
            `resolved_at` DATETIME NULL,
            `resolution_notes` TEXT NULL,
            `occurrence_count` INT DEFAULT 1,
            `first_occurred_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `last_occurred_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_tenant_severity` (`tenant_id`, `severity`),
            INDEX `idx_tenant_resolved` (`tenant_id`, `resolved`),
            INDEX `idx_error_type` (`error_type`),
            INDEX `idx_occurred` (`first_occurred_at`),
            INDEX `idx_last_occurred` (`last_occurred_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Created error_logs table\n";

    // 2. System Health Checks Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `system_health_checks` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `check_name` VARCHAR(100) NOT NULL,
            `check_type` ENUM('database', 'api', 'disk', 'memory', 'cpu', 'network', 'custom') NOT NULL,
            `status` ENUM('healthy', 'degraded', 'critical', 'unknown') NOT NULL,
            `message` TEXT NULL,
            `metrics` JSON NULL,
            `threshold_warning` DECIMAL(10,2) NULL,
            `threshold_critical` DECIMAL(10,2) NULL,
            `duration_ms` INT NULL,
            `checked_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_check_type` (`check_type`),
            INDEX `idx_status` (`status`),
            INDEX `idx_checked_at` (`checked_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Created system_health_checks table\n";

    // 3. System Metrics Table (for performance tracking)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `system_metrics` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `metric_name` VARCHAR(100) NOT NULL,
            `metric_value` DECIMAL(20,4) NOT NULL,
            `metric_unit` VARCHAR(20) NULL,
            `tags` JSON NULL,
            `recorded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_metric_name` (`metric_name`),
            INDEX `idx_recorded_at` (`recorded_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Created system_metrics table\n";

    // 4. Automated Recovery Actions Log
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `automated_recovery_log` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `error_log_id` BIGINT NULL,
            `action_type` VARCHAR(100) NOT NULL,
            `action_description` TEXT NOT NULL,
            `parameters` JSON NULL,
            `result` ENUM('success', 'failed', 'partial') NOT NULL,
            `output` TEXT NULL,
            `executed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `executed_by` VARCHAR(50) DEFAULT 'automated',
            INDEX `idx_error_log` (`error_log_id`),
            INDEX `idx_action_type` (`action_type`),
            INDEX `idx_result` (`result`),
            INDEX `idx_executed_at` (`executed_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Created automated_recovery_log table\n";

    // 5. System Alerts/Notifications Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `system_alerts` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT NOT NULL DEFAULT 1,
            `alert_type` VARCHAR(50) NOT NULL,
            `title` VARCHAR(255) NOT NULL,
            `message` TEXT NOT NULL,
            `severity` ENUM('info', 'warning', 'critical') NOT NULL,
            `source` VARCHAR(100) NULL,
            `acknowledged` TINYINT(1) DEFAULT 0,
            `acknowledged_by` INT NULL,
            `acknowledged_at` DATETIME NULL,
            `resolved` TINYINT(1) DEFAULT 0,
            `resolved_at` DATETIME NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_tenant_severity` (`tenant_id`, `severity`),
            INDEX `idx_acknowledged` (`acknowledged`),
            INDEX `idx_resolved` (`resolved`),
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Created system_alerts table\n";

    // 6. Default Health Checks Configuration
    $defaultChecks = [
        ['database', 'Database Connectivity', 'database', 1000, 5000],
        ['api', 'API Response Time', 'api', 2000, 10000],
        ['disk', 'Disk Space Usage', 'disk', 80, 90],
        ['memory', 'Memory Usage', 'memory', 80, 90],
        ['cpu', 'CPU Load', 'cpu', 80, 90],
        ['queue', 'Job Queue Backlog', 'custom', 100, 500],
        ['sms', 'SMS Delivery Rate', 'custom', 95, 90],
    ];

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO `system_health_checks` 
        (`check_name`, `check_type`, `threshold_warning`, `threshold_critical`) 
        VALUES (?, ?, ?, ?)
    ");
    foreach ($defaultChecks as $check) {
        $stmt->execute([$check[1], $check[2], $check[3], $check[4]]);
    }
    echo "[OK] Seeded default health checks\n";

    echo "\n=== Error Logging & Monitoring System Created Successfully ===\n";

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}