<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=superpos;charset=utf8mb4', 'root', '');
    $pdo->exec('DROP TRIGGER IF EXISTS `before_branch_insert`;');
    echo 'Success: Trigger dropped';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>