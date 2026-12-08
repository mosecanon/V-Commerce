<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$id = intval($_POST['id']);
$name = trim($_POST['name']);
$slug = trim($_POST['slug']);
$description = trim($_POST['description'] ?? '');
$status = isset($_POST['status']) ? 1 : 0;

// Validate required fields
if (!$id || !$name || !$slug) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Normalize slug: lowercase, replace spaces with -, remove unwanted chars
$slug = strtolower($slug);
$slug = preg_replace('/\s+/', '-', $slug);             // spaces -> dash
$slug = preg_replace('/[^a-z0-9\-]/', '', $slug);      // only a-z0-9-
$slug = preg_replace('/-+/', '-', $slug);              // collapse dashes
$slug = trim($slug, '-');  

// Check if brand name already exists for this tenant (excluding current brand)
$stmt = $pdo->prepare("SELECT id FROM brands WHERE tenant_id = ? AND name = ? AND id != ?");
$stmt->execute([$tenant_id, $name, $id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Brand name already exists']);
    exit;
}

// Update brand
$stmt = $pdo->prepare("UPDATE brands SET name = ?, slug = ?, description = ?, status = ? WHERE id = ? AND tenant_id = ?");
$stmt->execute([$name, $slug, $description, $status, $id, $tenant_id]);

echo json_encode(['success' => true, 'message' => 'Brand updated successfully']);
