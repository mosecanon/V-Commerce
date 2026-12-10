<?php
/**
 * Migration: product tour completion flag (user_preferences.tour_seen_at)
 * Idempotent.
 *
 * Online equivalent (run once):
 *   ALTER TABLE user_preferences ADD COLUMN tour_seen_at DATETIME NULL;
 */

require_once __DIR__ . '/../../inc/dbconn.php';
global $pdo;

echo "=== Product Tour Migration ===\n";
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_preferences' AND COLUMN_NAME = 'tour_seen_at'");
    $stmt->execute();
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE user_preferences ADD COLUMN tour_seen_at DATETIME NULL");
        echo "  [OK] Added user_preferences.tour_seen_at\n";
    } else {
        echo "  [skip] tour_seen_at already exists\n";
    }
    echo "=== Migration Complete ===\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
    exit(1);
}
