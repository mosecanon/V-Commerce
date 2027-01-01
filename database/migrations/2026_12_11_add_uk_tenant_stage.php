<?php
/**
 * Migration: Add unique uk_tenant_stage index on service_stages
 * File: database/migrations/2026_12_11_add_uk_tenant_stage.php
 *
 * Prevents a tenant from having duplicate service stage keys. Idempotent:
 * safe to run repeatedly.
 *
 * Context: service_stages duplicates were cleaned on the VPS and this unique
 * index was added manually; this migration codifies it so the schema stays
 * consistent across environments and fresh installs.
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Add uk_tenant_stage unique index on service_stages ===\n";

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `service_stages` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "  [OK] Table 'service_stages' ready.\n";
} catch (Throwable $e) {
    echo "  [warn] Could not ensure service_stages table: " . $e->getMessage() . "\n";
}

$idx = $pdo->query("SHOW INDEX FROM `service_stages` WHERE Key_name = 'uk_tenant_stage'")->fetch();
if (!$idx) {
    try {
        $pdo->exec("ALTER TABLE `service_stages` ADD UNIQUE KEY `uk_tenant_stage` (`tenant_id`, `stage_key`)");
        echo "  [OK] Added unique key uk_tenant_stage (tenant_id, stage_key)\n";
    } catch (Throwable $e) {
        echo "  [warn] Could not add uk_tenant_stage (duplicate (tenant_id, stage_key) rows may exist): " . $e->getMessage() . "\n";
    }
} else {
    echo "  [skip] uk_tenant_stage already exists\n";
}

echo "=== Migration Complete ===\n";
