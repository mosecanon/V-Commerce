<?php
/**
 * Migration: industry free-text (custom "Other" category on signup)
 *
 * tenants.industry was VARCHAR(100). The signup "Other" option now stores
 * the business's own description (e.g. "Agro-processing — milling & packaging
 * maize flour for wholesale"), which can exceed 100 characters, so widen
 * the column to VARCHAR(255). Idempotent.
 *
 * Online equivalent (run once in phpMyAdmin / MySQL):
 *   ALTER TABLE tenants MODIFY industry VARCHAR(255) NULL;
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Industry Free-Text Migration ===\n";

try {
    $stmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tenants' AND COLUMN_NAME = 'industry'");
    $stmt->execute();
    $type = (string)$stmt->fetchColumn();
    echo "Current tenants.industry type: $type\n";

    if (preg_match('/varchar\((\d+)\)/i', $type, $m) && (int)$m[1] < 255) {
        $pdo->exec("ALTER TABLE tenants MODIFY industry VARCHAR(255) NULL");
        echo "  [OK] tenants.industry widened to VARCHAR(255)\n";
    } else {
        echo "  [skip] Already VARCHAR(255) or wider\n";
    }

    echo "=== Migration Complete ===\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
