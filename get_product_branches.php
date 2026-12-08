<?php
require 'inc/dbconn.php';

header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT id, name 
                           FROM branches 
                           WHERE tenant_id = ? AND status = 1 
                           ORDER BY name ASC");
    $stmt->execute([$tenant_id]);
    $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($branches);
} catch (Exception $e) {
    echo json_encode([]);
}
