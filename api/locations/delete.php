<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $user_id   = $_SESSION['uid'];
    $id        = $_POST['id'] ?? null;
    $password  = $_POST['password'] ?? '';

    if (!$id || !$password) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing ID or password']);
        exit;
    }

    // 🔒 Verify password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id AND tenant_id = :tenant_id");
    $stmt->execute(['id' => $user_id, 'tenant_id' => $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Incorrect password']);
        exit;
    }

    // 🔍 Fetch location before marking deleted
    $locStmt = $pdo->prepare("SELECT * FROM locations WHERE id = :id AND tenant_id = :tenant_id LIMIT 1");
    $locStmt->execute(['id' => $id, 'tenant_id' => $tenant_id]);
    $location = $locStmt->fetch(PDO::FETCH_ASSOC);

    if (!$location) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Location not found']);
        exit;
    }

    // 🧱 Convert to JSON for logs
    $deleted_data = json_encode($location, JSON_UNESCAPED_UNICODE);

    // 🔄 Soft delete the location
    $upd = $pdo->prepare("
        UPDATE locations 
        SET status = 0, updated_by = :user_id 
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $upd->execute([
        'user_id'   => $user_id,
        'id'        => $id,
        'tenant_id' => $tenant_id
    ]);

    // 📝 Insert into deletion_logs
    $log = $pdo->prepare("
        INSERT INTO deletion_logs 
            (tenant_id, user_id, entity_type, entity_id, entity_name, deleted_data, restored)
        VALUES 
            (:tenant_id, :user_id, 'location', :entity_id, :entity_name, :deleted_data, 0)
    ");
    $log->execute([
        'tenant_id'    => $tenant_id,
        'user_id'      => $user_id,
        'entity_id'    => $location['id'],
        'entity_name'  => $location['name'],
        'deleted_data' => $deleted_data
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Location soft-deleted successfully']);
}
catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
