<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=superpos;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Drop the problematic trigger
    $pdo->exec("DROP TRIGGER IF EXISTS `before_branch_insert` ");
    
    echo "SUCCESS: Trigger 'before_branch_insert' has been dropped.\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>