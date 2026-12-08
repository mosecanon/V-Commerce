<?php
require_once __DIR__ . '/inc/dbconn.php';

header('Content-Type: text/plain');

echo "Starting default branch creation for tenants without branches...\n";

try {
    // Find tenants who have NO branches
    $sql = "SELECT id, name FROM tenants WHERE id NOT IN (SELECT DISTINCT tenant_id FROM branches)";
    $stmt = $pdo->query($sql);
    $tenants = $stmt->fetchAll();

    if (empty($tenants)) {
        echo "All tenants already have branches. No action needed.\n";
        exit;
    }

    $count = 0;
    $branchStmt = $pdo->prepare("INSERT INTO branches (tenant_id, name, is_default, logo, status) VALUES (?, ?, 1, '', 1)");

    foreach ($tenants as $tenant) {
        try {
            $branchName = $tenant['name'] . " Main Branch";
            $branchStmt->execute([$tenant['id'], $branchName]);
            echo "Created branch for Tenant ID: {$tenant['id']} ({$tenant['name']})\n";
            $count++;
        } catch (Exception $e) {
            echo "Failed to create branch for Tenant ID {$tenant['id']}: " . $e->getMessage() . "\n";
        }
    }

    echo "\nSuccessfully created $count default branches.\n";
} catch (Exception $e) {
    echo "Critical Error: " . $e->getMessage() . "\n";
}
?>
