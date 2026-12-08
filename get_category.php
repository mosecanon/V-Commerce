<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['tenant_id'] ?? 0;
    $id = intval($_POST['id'] ?? 0);

    if (!$id || !$tenant_id) {
        echo json_encode(["success" => false, "message" => "Invalid request"]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, name, slug, status FROM categories WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($category) {
        echo json_encode(["success" => true, "data" => $category]);
    } else {
        echo json_encode(["success" => false, "message" => "Category not found"]);
    }
}
