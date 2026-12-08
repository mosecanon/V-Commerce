<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['tenant_id'] ?? 0;
    $id = intval($_POST['id']);

    $stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    $brand = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($brand) {
        echo json_encode(['success' => true, 'data' => $brand]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Brand not found']);
    }
} else {
    // GET request - fetch ALL brands
    $tenant_id = $_SESSION['tenant_id'] ?? 0;

    $stmt = $pdo->prepare("SELECT id, name, slug, description, image FROM brands WHERE tenant_id = ? ORDER BY name ASC");
    $stmt->execute([$tenant_id]);
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC); 

    if ($brands && count($brands) > 0) {
        echo json_encode(['success' => true, 'data' => $brands]);
    } else {
        // Return empty array instead of error
        echo json_encode(['success' => true, 'data' => [], 'message' => 'No brands found']);
    }
}
?>