<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'];
$user_id = $_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = isset($_POST['status']) ? 1 : 0;

    if ($id && $category_id && $name) {
        $stmt = $pdo->prepare("
            UPDATE subcategories
            SET category_id = ?, name = ?, description = ?, status = ?
            WHERE id = ? AND tenant_id = ?
        ");
        $stmt->execute([$category_id, $name, $description, $status, $id, $tenant_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    }
}
