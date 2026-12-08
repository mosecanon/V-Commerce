<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = intval($_POST['category_id'] ?? 0);

    if (!$category_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid category_id']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT sc.id, sc.name
        FROM subcategories sc
        WHERE sc.category_id = ?
          AND sc.tenant_id = ?
        ORDER BY sc.name
    ");
    $stmt->execute([$category_id, $tenant_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $rows
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);