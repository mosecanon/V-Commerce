<?php
/**
 * Migration: Support Centre chat threads (support_messages)
 * Turns each support ticket into a two-way conversation thread.
 * Idempotent; also backfills opening messages + existing admin replies.
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Support Chat Migration ===\n";

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS support_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_id INT NOT NULL,
            tenant_id INT NOT NULL DEFAULT 1,
            sender_type ENUM('user','support','system') NOT NULL DEFAULT 'user',
            sender_id INT NULL,
            sender_name VARCHAR(150) NULL,
            message TEXT NOT NULL,
            is_read_by_user TINYINT(1) NOT NULL DEFAULT 0,
            is_read_by_support TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_support_msg_ticket (ticket_id, id),
            KEY idx_support_msg_tenant (tenant_id, is_read_by_user, is_read_by_support)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'support_messages' ready.\n";

    // Backfill opening messages from existing tickets (once).
    $pdo->exec("
        INSERT INTO support_messages (ticket_id, tenant_id, sender_type, sender_id, sender_name, message, is_read_by_user, is_read_by_support, created_at)
        SELECT t.id, t.tenant_id, 'user', t.user_id, t.user_name, t.message, 1, 0, t.created_at
        FROM support_tickets t
        WHERE NOT EXISTS (SELECT 1 FROM support_messages m WHERE m.ticket_id = t.id)
    ");
    echo "  [OK] Opening messages backfilled.\n";

    // Backfill existing admin replies as support messages (once).
    $pdo->exec("
        INSERT INTO support_messages (ticket_id, tenant_id, sender_type, sender_id, sender_name, message, is_read_by_user, is_read_by_support, created_at)
        SELECT t.id, t.tenant_id, 'support', NULL, COALESCE(t.replied_by, 'V-Commerce Support'), t.admin_reply, 0, 1, COALESCE(t.replied_at, t.updated_at)
        FROM support_tickets t
        WHERE t.admin_reply IS NOT NULL AND t.admin_reply <> ''
          AND NOT EXISTS (SELECT 1 FROM support_messages m WHERE m.ticket_id = t.id AND m.sender_type = 'support')
    ");
    echo "  [OK] Existing replies backfilled.\n";

    echo "=== Migration Complete ===\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
