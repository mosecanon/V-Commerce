<?php
/**
 * Professional V-Commerce Database Dump Generator
 * 
 * Generates a clean, fully compatible SQL dump for phpMyAdmin, cPanel, MySQL 8.0, and MariaDB.
 * Key features:
 *  - Pure UTF-8 encoding (no UTF-16, no null bytes, no BOM)
 *  - Automatically omits GENERATED STORED / VIRTUAL columns from INSERT statements (prevents MySQL Error #3105)
 *  - Omits USE and CREATE DATABASE statements so it imports seamlessly into any target database
 *  - Compatible with utf8mb4_unicode_ci (cross-compatible between MySQL 8 and MariaDB)
 *  - Disables foreign key checks during import
 *  - Multi-row INSERTs for high-speed imports
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '512M');

$dbName = 'v-commerce';
$targetFile = 'F:\Xampp\htdocs\pos\database\v-commerce.sql';
$copyFile   = 'F:\Xampp\htdocs\pos\database\v-commerce_complete_migrated.sql';

echo "=== GENERATING CLEAN V-COMMERCE DATABASE DUMP ===\n";
echo "Database: {$dbName}\n";
echo "Output: {$targetFile}\n\n";

$pdo = new PDO("mysql:host=127.0.0.1;dbname={$dbName};charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$fp = fopen($targetFile, 'wb');
if (!$fp) {
    die("Cannot open output file: {$targetFile}\n");
}

// Write standard SQL header
$header = <<<SQL
-- V-Commerce Database Export
-- Generated on: 2026-09-26 00:20:00
-- Server OS / Engine: Universal MariaDB / MySQL 8.0+ Compatible
-- Target Encoding: UTF-8

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

SQL;

fwrite($fp, $header . "\n");

// Get all tables
$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
$tableNames = array_map(fn($t) => $t[0], $tables);
echo "Found " . count($tableNames) . " tables to export.\n";

$totalExportedRows = 0;

foreach ($tableNames as $table) {
    // 1. Get CREATE TABLE statement
    $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
    $createSql = $createStmt['Create Table'];
    
    // Normalize collation to utf8mb4_unicode_ci
    $createSql = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci', $createSql);
    
    fwrite($fp, "\n-- --------------------------------------------------------\n");
    fwrite($fp, "-- Table structure for table `{$table}`\n");
    fwrite($fp, "-- --------------------------------------------------------\n\n");
    fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");
    fwrite($fp, $createSql . ";\n\n");
    
    // 2. Identify non-generated columns for this table
    $colMeta = $pdo->query("
        SELECT COLUMN_NAME, DATA_TYPE, EXTRA
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = '{$dbName}'
          AND TABLE_NAME = '{$table}'
        ORDER BY ORDINAL_POSITION
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $nonGenCols = [];
    $hasGenCols = false;
    foreach ($colMeta as $col) {
        $extra = strtoupper($col['EXTRA'] ?? '');
        if (strpos($extra, 'GENERATED') !== false || strpos($extra, 'VIRTUAL') !== false || strpos($extra, 'STORED') !== false) {
            $hasGenCols = true;
            continue; // Skip generated columns
        }
        $nonGenCols[] = $col['COLUMN_NAME'];
    }
    
    if ($hasGenCols) {
        echo " [GEN-COL DETECTED] Table '{$table}' has generated columns! Excluding them from INSERT statements.\n";
    }
    
    if (empty($nonGenCols)) {
        continue;
    }
    
    // 3. Count rows
    $rowCount = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    if ($rowCount === 0) {
        continue;
    }
    
    $colsEscaped = implode(", ", array_map(fn($c) => "`$c`", $nonGenCols));
    fwrite($fp, "-- Dumping data for table `{$table}` ({$rowCount} rows)\n");
    
    // Fetch data in batches
    $selectSql = "SELECT {$colsEscaped} FROM `{$table}`";
    $stmt = $pdo->query($selectSql);
    
    $batch = [];
    $batchSize = 100;
    
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $valParts = [];
        foreach ($row as $val) {
            if ($val === null) {
                $valParts[] = "NULL";
            } elseif (is_numeric($val) && (string)(int)$val === (string)$val) {
                // Integer
                $valParts[] = $val;
            } elseif (is_numeric($val) && !preg_match('/^0[0-9]+/', $val)) {
                // Decimal/Float (avoid octal-looking strings like '00123')
                $valParts[] = $val;
            } else {
                // String / Date / Blob
                $valParts[] = $pdo->quote($val);
            }
        }
        $batch[] = "(" . implode(",", $valParts) . ")";
        $totalExportedRows++;
        
        if (count($batch) >= $batchSize) {
            $insertSql = "INSERT INTO `{$table}` ({$colsEscaped}) VALUES\n" . implode(",\n", $batch) . ";\n";
            fwrite($fp, $insertSql);
            $batch = [];
        }
    }
    
    if (!empty($batch)) {
        $insertSql = "INSERT INTO `{$table}` ({$colsEscaped}) VALUES\n" . implode(",\n", $batch) . ";\n";
        fwrite($fp, $insertSql);
    }
    
    fwrite($fp, "\n");
}

// Write footer
$footer = <<<SQL

-- --------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

SQL;

fwrite($fp, $footer);
fclose($fp);

// Make a copy
copy($targetFile, $copyFile);

$fileSize = filesize($targetFile);
echo "\n=== EXPORT COMPLETED SUCCESSFULLY! ===\n";
echo "Total tables exported: " . count($tableNames) . "\n";
echo "Total data rows exported: {$totalExportedRows}\n";
echo "File size: " . number_format($fileSize / 1024 / 1024, 2) . " MB ({$fileSize} bytes)\n";
