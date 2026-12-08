<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$id = $_POST['id'] ?? 0;
$tenant_id = $_SESSION['tenant_id'] ?? 0;

if (!$id) {
    echo json_encode(["success" => false, "message" => "Invalid ID"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM warehouses
        WHERE id = ? AND tenant_id = ?
        LIMIT 1
    ");
    $stmt->execute([$id, $tenant_id]);
    $warehouse = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($warehouse) {
        echo json_encode(["success" => true, "data" => $warehouse]);
    } else {
        echo json_encode(["success" => false, "message" => "Warehouse not found"]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
