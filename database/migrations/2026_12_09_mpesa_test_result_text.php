<?php
/**
 * Migration: widen tenants.mpesa_last_test_result from VARCHAR(255) to TEXT.
 *
 * Test-connection summaries (especially callback-registration failures with
 * long URLs/messages) routinely exceed 255 characters and previously raised
 * SQLSTATE[22001] "Data too long". Idempotent.
 *
 * Online equivalent (run once):
 *   ALTER TABLE tenants MODIFY mpesa_last_test_result TEXT NULL;
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== M-Pesa Test Result TEXT Migration ===\n";

try {
    $stmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tenants' AND COLUMN_NAME = 'mpesa_last_test_result'");
    $stmt->execute();
    $type = (string)$stmt->fetchColumn();
    echo "Current tenants.mpesa_last_test_result type: $type\n";

    if (strtolower($type) !== 'text') {
        $pdo->exec("ALTER TABLE tenants MODIFY mpesa_last_test_result TEXT NULL");
        echo "  [OK] tenants.mpesa_last_test_result widened to TEXT\n";
    } else {
        echo "  [skip] Already TEXT\n";
    }

    echo "=== Migration Complete ===\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
