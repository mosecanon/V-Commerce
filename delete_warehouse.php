<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$user_id   = $_SESSION['uid'] ?? 0;

$warehouse_id = $_POST['id'] ?? 0;
$password     = $_POST['password'] ?? '';

try {
    // Verify user password first
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$user_id, $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid password"
        ]);
        exit;
    }

    // Delete warehouse
    $stmt = $pdo->prepare("DELETE FROM warehouses WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$warehouse_id, $tenant_id]);

    echo json_encode([
        "success" => true
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
