<?php
require 'inc/dbconn.php'; 
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? $_POST['brand_name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;

    if (!$name) {
        echo json_encode(["success" => false, "message" => "Brand name is required."]);
        exit;
    }

    if (!$slug) {
        $slug = strtolower($slug);
        $slug = preg_replace('/\s+/', '-', $slug);             // spaces -> dash
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);      // only a-z0-9-
        $slug = preg_replace('/-+/', '-', $slug);              // collapse dashes
        $slug = trim($slug, '-');  
    } else {
        $slug = strtolower($slug);
        $slug = preg_replace('/\s+/', '-', $slug);             // spaces -> dash
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);      // only a-z0-9-
        $slug = preg_replace('/-+/', '-', $slug);              // collapse dashes
        $slug = trim($slug, '-');  
    }

    try {
        // Check if brand already exists for this tenant
        $stmt = $pdo->prepare("SELECT id FROM brands WHERE tenant_id = ? AND name = ?");
        $stmt->execute([$tenant_id, $name]);
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "message" => "Brand already exists."]);
            exit;
        }

        // Insert new brand
        $stmt = $pdo->prepare("INSERT INTO brands (tenant_id, name, slug, description, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$tenant_id, $name, $slug, $description, $status]);

        $id = $pdo->lastInsertId();
        echo json_encode(["success" => true, "id" => $id, "name" => $name, "slug" => $slug]);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
}
