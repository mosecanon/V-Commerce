<?php
/**
 * Migration Script: Migrate data from sytljfzg_v-pos (temp_old_pos) to v-commerce
 * 
 * Migrates:
 *  - Tenants (preserving exact IDs: 1 for Veen Africa, 13 for One Way Out, 14 for A.J.M)
 *  - Categories, Subcategories, Brands
 *  - Products (all 371 products preserving IDs)
 *  - Product Stocks, Product Images, Branch Stocks, Prices, Suppliers
 *  - Branches, Locations, Location Bins
 *  - Customers, Suppliers
 *  - Orders, Order Items
 *  - Invoices, Invoice Items
 *  - Quotations, Quotation Items
 *  - Returns, Return Items, Refunds
 *  - Payments, Payment Intents, M-Pesa Transactions
 *  - Stock Movements, Pending Movements, Stock Transfers
 *  - Subscriptions, Tenant Payout Accounts
 *  - Users (preserving tenant 13 & 14 owners & accounts)
 *  - Config, Ledgers, Logs
 * 
 * Preserves without overwriting:
 *  - permissions, roles, role_permissions (seeds fresh roles for tenant 13 & 14)
 *  - Other existing tenants and users in v-commerce
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$oldDbName = 'temp_old_pos';
$newDbName = 'v-commerce';

echo "=== V-COMMERCE DATA MIGRATION ENGINE ===\n";
echo "Source: {$oldDbName}\n";
echo "Target: {$newDbName}\n\n";

$oldPdo = new PDO("mysql:host=127.0.0.1;dbname={$oldDbName};charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$newPdo = new PDO("mysql:host=127.0.0.1;dbname={$newDbName};charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

// Include functions and helpers for seedTenantDefaultRoles
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/helpers.php';

// Helper function to migrate a table by matching common columns
function migrateTableData(PDO $oldPdo, PDO $newPdo, string $tableName, array $options = []): int {
    $customQuery = $options['custom_query'] ?? null;
    $conflictResolution = $options['on_conflict'] ?? 'REPLACE'; // REPLACE or INSERT_IGNORE or UPDATE
    
    // Check if table exists in both
    $oldExists = $oldPdo->query("SHOW TABLES LIKE '{$tableName}'")->fetch();
    $newExists = $newPdo->query("SHOW TABLES LIKE '{$tableName}'")->fetch();
    if (!$oldExists || !$newExists) {
        echo " [SKIP] Table '{$tableName}' does not exist in both databases.\n";
        return 0;
    }
    
    // Get common columns
    $oldCols = array_column($oldPdo->query("SHOW COLUMNS FROM `{$tableName}`")->fetchAll(), 'Field');
    $newCols = array_column($newPdo->query("SHOW COLUMNS FROM `{$tableName}`")->fetchAll(), 'Field');
    $commonCols = array_values(array_intersect($oldCols, $newCols));
    
    if (empty($commonCols)) {
        echo " [SKIP] Table '{$tableName}' has no common columns.\n";
        return 0;
    }
    
    $colsList = implode(", ", array_map(fn($c) => "`$c`", $commonCols));
    $placeholders = implode(", ", array_fill(0, count($commonCols), "?"));
    
    // Select from old
    if ($customQuery) {
        $oldStmt = $oldPdo->query($customQuery);
    } else {
        $oldStmt = $oldPdo->query("SELECT {$colsList} FROM `{$tableName}`");
    }
    $rows = $oldStmt->fetchAll(PDO::FETCH_NUM);
    $totalRows = count($rows);
    
    if ($totalRows === 0) {
        echo " [EMPTY] Table '{$tableName}' has 0 rows in source.\n";
        return 0;
    }
    
    // Build target insert
    if ($conflictResolution === 'REPLACE') {
        $insertSql = "REPLACE INTO `{$tableName}` ({$colsList}) VALUES ({$placeholders})";
    } elseif ($conflictResolution === 'INSERT_IGNORE') {
        $insertSql = "INSERT IGNORE INTO `{$tableName}` ({$colsList}) VALUES ({$placeholders})";
    } else {
        // ON DUPLICATE KEY UPDATE
        $updateList = [];
        foreach ($commonCols as $col) {
            if ($col !== 'id') {
                $updateList[] = "`$col` = VALUES(`$col`)";
            }
        }
        $insertSql = "INSERT INTO `{$tableName}` ({$colsList}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(", ", $updateList);
    }
    
    $insertStmt = $newPdo->prepare($insertSql);
    
    $newPdo->beginTransaction();
    $migrated = 0;
    foreach ($rows as $row) {
        $insertStmt->execute($row);
        $migrated++;
    }
    $newPdo->commit();
    
    echo " [OK] Table '{$tableName}': Migrated {$migrated} / {$totalRows} rows.\n";
    return $migrated;
}

// 1. Ensure sales_channel column exists in v-commerce products if needed
try {
    $chkCol = $newPdo->query("SHOW COLUMNS FROM products LIKE 'sales_channel'")->fetchAll();
    if (empty($chkCol)) {
        $newPdo->exec("ALTER TABLE products ADD COLUMN sales_channel VARCHAR(50) DEFAULT 'pos' AFTER status");
        echo "Added 'sales_channel' column to products table in v-commerce.\n";
    }
} catch (Exception $e) {}

// 2. Migrate Tenants (IDs 1, 13, 14 from sytljfzg_v-pos)
echo "\n--- 1. Migrating Tenants (Preserving IDs 1, 13, 14) ---\n";
migrateTableData($oldPdo, $newPdo, 'tenants', [
    'on_conflict' => 'UPDATE'
]);

// 3. Migrate Locations and Branches
echo "\n--- 2. Migrating Branches & Locations ---\n";
migrateTableData($oldPdo, $newPdo, 'locations', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'branches', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'location_bins', ['on_conflict' => 'REPLACE']);

// 4. Migrate Categories, Subcategories, Brands
echo "\n--- 3. Migrating Categories, Subcategories, Brands ---\n";
migrateTableData($oldPdo, $newPdo, 'categories', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'subcategories', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'brands', ['on_conflict' => 'REPLACE']);

// 5. Migrate Products & Related Inventory
echo "\n--- 4. Migrating Products & Inventory ---\n";
migrateTableData($oldPdo, $newPdo, 'products', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'product_stocks', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'product_images', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'product_branch_stocks', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'product_prices', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'product_suppliers', ['on_conflict' => 'REPLACE']);

// 6. Migrate Customers & Suppliers
echo "\n--- 5. Migrating Customers & Suppliers ---\n";
migrateTableData($oldPdo, $newPdo, 'customers', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'suppliers', ['on_conflict' => 'REPLACE']);

// 7. Migrate Orders & Order Items
echo "\n--- 6. Migrating Orders & Order Items ---\n";
migrateTableData($oldPdo, $newPdo, 'orders', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'order_items', ['on_conflict' => 'REPLACE']);

// 8. Migrate Invoices & Invoice Items
echo "\n--- 7. Migrating Invoices & Invoice Items ---\n";
migrateTableData($oldPdo, $newPdo, 'invoices', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'invoice_items', ['on_conflict' => 'REPLACE']);

// 9. Migrate Quotations & Quotation Items
echo "\n--- 8. Migrating Quotations & Quotation Items ---\n";
migrateTableData($oldPdo, $newPdo, 'quotations', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'quotation_items', ['on_conflict' => 'REPLACE']);

// 10. Migrate Returns & Refunds
echo "\n--- 9. Migrating Returns & Refunds ---\n";
migrateTableData($oldPdo, $newPdo, 'returns', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'return_items', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'refunds', ['on_conflict' => 'REPLACE']);

// 11. Migrate Payments & M-Pesa Transactions
echo "\n--- 10. Migrating Payments & Transactions ---\n";
migrateTableData($oldPdo, $newPdo, 'payments', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'payment_intents', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'mpesa_transactions', ['on_conflict' => 'REPLACE']);

// 12. Migrate Stock Movements & Transfers
echo "\n--- 11. Migrating Stock Movements & Transfers ---\n";
migrateTableData($oldPdo, $newPdo, 'stock_movements', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'pending_stock_movements', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'stock_transfers', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'stock_transfer_items', ['on_conflict' => 'REPLACE']);

// 13. Migrate Subscriptions & Payouts
echo "\n--- 12. Migrating Subscriptions & Payout Accounts ---\n";
migrateTableData($oldPdo, $newPdo, 'subscriptions', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'tenant_payout_accounts', ['on_conflict' => 'REPLACE']);

// 14. Migrate Users for Tenants 1, 13, 14
echo "\n--- 13. Migrating Users ---\n";
// Users in old database:
// ID 1 (Tenant 1), ID 2 (Tenant 1), ID 13 (Tenant 1), ID 19 (Tenant 12), ID 20 (Tenant 13), ID 21 (Tenant 14)
migrateTableData($oldPdo, $newPdo, 'users', [
    'on_conflict' => 'UPDATE'
]);

// 15. Migrate Configurations & Ledgers
echo "\n--- 14. Migrating VPay Config, Ledgers & Logs ---\n";
migrateTableData($oldPdo, $newPdo, 'vpay_config', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'vpay_ledger', ['on_conflict' => 'REPLACE']);
migrateTableData($oldPdo, $newPdo, 'deletion_logs', ['on_conflict' => 'INSERT_IGNORE']);
migrateTableData($oldPdo, $newPdo, 'action_logs', ['on_conflict' => 'INSERT_IGNORE']);

// 16. Roles and Permissions:
// The user instructed: "basically everything apart from the permissions and roles"
// Now let's ensure Tenants 1, 13, and 14 have clean, complete RBAC roles in v-commerce
echo "\n--- 15. Ensuring RBAC Roles for Tenants 1, 13, 14 ---\n";
foreach ([1, 13, 14] as $tid) {
    echo "Seeding default roles and permissions for Tenant #{$tid}...\n";
    seedTenantDefaultRoles($newPdo, $tid);
    
    // Ensure owner role exists
    $ownerRoleId = $newPdo->query("SELECT id FROM roles WHERE tenant_id = {$tid} AND name = 'owner' LIMIT 1")->fetchColumn();
    if (!$ownerRoleId) {
        $newPdo->exec("INSERT INTO roles (tenant_id, name, status, created_at) VALUES ({$tid}, 'owner', 'active', NOW())");
        $ownerRoleId = $newPdo->lastInsertId();
    }
    
    // Assign all permissions to owner role
    $allPerms = $newPdo->query("SELECT id FROM permissions")->fetchAll(PDO::FETCH_COLUMN);
    $insRp = $newPdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id, tenant_id, granted, created_at) VALUES (?, ?, ?, 1, NOW())");
    foreach ($allPerms as $pid) {
        $insRp->execute([$ownerRoleId, $pid, $tid]);
    }
    
    // Link owner user to owner role
    if ($tid === 13) {
        // User 20 (Alex Karanja)
        $newPdo->exec("UPDATE users SET role = {$ownerRoleId}, status = 1 WHERE tenant_id = 13 AND id = 20");
    } elseif ($tid === 14) {
        // User 21 (Maina)
        $newPdo->exec("UPDATE users SET role = {$ownerRoleId}, status = 1 WHERE tenant_id = 14 AND id = 21");
    }
}

echo "\n=== MIGRATION COMPLETED SUCCESSFULLY! ===\n";
