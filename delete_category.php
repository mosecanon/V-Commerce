<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['tenant_id'];
    $user_id = $_SESSION['uid'];
    $id = intval($_POST['id']);
    $password = $_POST['password'];

    // Verify user password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$user_id, $tenant_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
        exit;
    }

    // Fetch category before delete for logging
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$category) {
        echo json_encode(["success" => false, "message" => "Category not found"]);
        exit;
    }

    // Delete category
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);

    // Log deletion
    $stmt = $pdo->prepare("
        INSERT INTO deletion_logs 
        (tenant_id, user_id, entity_type, entity_id, entity_name, deleted_data) 
        VALUES (?, ?, 'category', ?, ?, ?)
    ");
    $stmt->execute([
        $tenant_id, 
        $user_id, 
        $id, 
        $category['name'],        // 👈 store name separately
        json_encode($category)    // full snapshot
    ]);


    echo json_encode(["success" => true]);
}
