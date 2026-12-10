<?php
/**
 * Migration: Support Centre tickets + M-Pesa credential vault (encrypted at rest)
 * File: database/migrations/2026_12_08_support_and_mpesa_vault.php
 *
 * - support_tickets: in-system help requests from tenant staff, answered from
 *   the Super Admin "Support Tickets" inbox.
 * - tenants.mpesa_enc_*: AES-256-GCM envelope-encrypted Daraja credentials
 *   (per-tenant data key wrapped by a master key that never touches the DB).
 *   Legacy plaintext mpesa_* columns are migrated by MpesaVault on first use.
 * - mpesa_transactions: matching columns + unique receipt for webhook dedupe.
 * - mpesa_credential_audit: who changed credentials, when (never the secrets).
 *
 * Idempotent: safe to run repeatedly.
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Support Centre + M-Pesa Vault Migration ===\n";

function vcAddColumn($pdo, $table, $column, $definition) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        echo "  [OK] Added $table.$column\n";
    } else {
        echo "  [skip] $table.$column exists\n";
    }
}

try {
    // ---- Tenants: encrypted M-Pesa credential vault columns ----
    vcAddColumn($pdo, 'tenants', 'mpesa_enc_consumer_key',    "TEXT NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_enc_consumer_secret', "TEXT NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_enc_passkey',         "TEXT NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_key_last4',           "VARCHAR(4) NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_secret_last4',        "VARCHAR(4) NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_passkey_last4',       "VARCHAR(4) NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_cred_fingerprint',    "VARCHAR(64) NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_enc_version',         "TINYINT NOT NULL DEFAULT 1");
    vcAddColumn($pdo, 'tenants', 'mpesa_tested_at',           "DATETIME NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_connected_at',        "DATETIME NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_last_test_result',    "VARCHAR(255) NULL");
    vcAddColumn($pdo, 'tenants', 'mpesa_callback_token_hash', "VARCHAR(64) NULL");

    // ---- M-Pesa transactions: webhook matching + dedupe ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mpesa_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            order_no VARCHAR(50) NULL,
            transaction_type ENUM('stk_push','manual_entry','callback') NOT NULL DEFAULT 'callback',
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            phone_number VARCHAR(20) NULL,
            checkout_request_id VARCHAR(100) NULL,
            merchant_request_id VARCHAR(100) NULL,
            mpesa_receipt VARCHAR(50) NULL,
            transaction_date DATETIME NULL,
            business_shortcode VARCHAR(20) NULL,
            bill_ref_number VARCHAR(100) NULL,
            matched_type VARCHAR(30) NULL,
            matched_id INT NULL,
            source VARCHAR(30) NULL DEFAULT 'manual_entry',
            status ENUM('pending','completed','failed','verified','unverified') NOT NULL DEFAULT 'unverified',
            verification_attempts INT NOT NULL DEFAULT 0,
            last_verification_attempt DATETIME NULL,
            raw_response LONGTEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mpesa_receipt (mpesa_receipt),
            KEY idx_mpesa_tenant_created (tenant_id, created_at),
            KEY idx_mpesa_checkout (checkout_request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'mpesa_transactions' ready.\n";

    vcAddColumn($pdo, 'mpesa_transactions', 'business_shortcode', "VARCHAR(20) NULL");
    vcAddColumn($pdo, 'mpesa_transactions', 'bill_ref_number',    "VARCHAR(100) NULL");
    vcAddColumn($pdo, 'mpesa_transactions', 'matched_type',       "VARCHAR(30) NULL");
    vcAddColumn($pdo, 'mpesa_transactions', 'matched_id',         "INT NULL");
    vcAddColumn($pdo, 'mpesa_transactions', 'source',             "VARCHAR(30) NULL DEFAULT 'manual_entry'");

    // Unique receipt (webhook idempotency) — only if not already present.
    $idx = $pdo->query("SHOW INDEX FROM mpesa_transactions WHERE Key_name = 'uq_mpesa_receipt'")->fetch();
    if (!$idx) {
        try {
            $pdo->exec("ALTER TABLE mpesa_transactions ADD UNIQUE KEY uq_mpesa_receipt (mpesa_receipt)");
            echo "  [OK] Added unique key on mpesa_receipt\n";
        } catch (Exception $e) {
            echo "  [warn] Could not add unique receipt key (duplicates may exist): " . $e->getMessage() . "\n";
        }
    }

    // ---- Support tickets ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS support_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            user_id INT NULL,
            user_name VARCHAR(150) NULL,
            user_email VARCHAR(190) NULL,
            business_name VARCHAR(190) NULL,
            subject VARCHAR(220) NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT 'general',
            priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
            module VARCHAR(80) NULL,
            message TEXT NOT NULL,
            status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
            admin_reply TEXT NULL,
            replied_by VARCHAR(150) NULL,
            replied_at DATETIME NULL,
            ip_address VARCHAR(45) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_support_tenant (tenant_id, created_at),
            KEY idx_support_status (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'support_tickets' ready.\n";

    // ---- Credential audit trail (never stores secret values) ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mpesa_credential_audit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            user_id INT NULL,
            action VARCHAR(60) NOT NULL,
            details VARCHAR(255) NULL,
            ip_address VARCHAR(45) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_mpesa_audit_tenant (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'mpesa_credential_audit' ready.\n";

    // ---- Permissions (idempotent) ----
    try {
        $pdo->exec("
            INSERT IGNORE INTO permissions (name, label, module, created_at) VALUES
            ('read_mpesa_setup', 'View M-Pesa Setup', 'company', NOW()),
            ('edit_mpesa_setup', 'Edit M-Pesa Setup', 'company', NOW()),
            ('read_support_tickets', 'View Support Centre', 'company', NOW())
        ");
        echo "  [OK] Permissions ready.\n";
    } catch (Exception $e) {
        echo "  [warn] Permissions: " . $e->getMessage() . "\n";
    }

    echo "=== Migration Complete ===\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
