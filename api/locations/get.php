<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Unauthorized']);
        exit;
    }

    if (empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing location ID']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $id = (int) $_GET['id'];

    $stmt = $pdo->prepare("
        SELECT id, name, code, type, address, contact_person, phone, email, logo, status
        FROM locations 
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $stmt->execute(['id' => $id, 'tenant_id' => $tenant_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        http_response_code(404);
        echo json_encode(['message' => 'Location not found']);
        exit;
    }

    echo json_encode(['status' => 'success', 'data' => $data]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
}
