<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT id, name, slug, image FROM categories WHERE tenant_id = ? AND status = 1 ORDER BY name ASC");
    $stmt->execute([$tenant_id]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "data" => $categories]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
