<?php
header('Content-Type: application/json');
require_once '../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];

    $sql = "SELECT id, name FROM locations 
            WHERE tenant_id = :tenant_id 
              AND type = 'warehouse' 
              AND status = 1
            ORDER BY name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['tenant_id' => $tenant_id]);
    $warehouses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($warehouses);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
}
