<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $user_id   = $_SESSION['uid'];

    // Validate input
    if (empty($_POST['id'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing location ID']);
        exit;
    }

    $location_id = (int)$_POST['id'];

    // Fetch the deleted log for this record
    $logStmt = $pdo->prepare("
        SELECT id, deleted_data
        FROM deletion_logs
        WHERE tenant_id = :tenant_id 
          AND entity_type = 'location' 
          AND entity_id = :entity_id 
          AND restored = 0
        ORDER BY deleted_at DESC
        LIMIT 1
    ");
    $logStmt->execute([
        'tenant_id' => $tenant_id,
        'entity_id' => $location_id
    ]);
    $log = $logStmt->fetch(PDO::FETCH_ASSOC);

    if (!$log) {
        http_response_code(404);
        echo json_encode(['message' => 'No deletion record found for this location']);
        exit;
    }

    // Restore the location
    $restoreStmt = $pdo->prepare("
        UPDATE locations
        SET status = 1, updated_by = :updated_by, updated_at = NOW()
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    $restoreStmt->execute([
        'updated_by' => $user_id,
        'id' => $location_id,
        'tenant_id' => $tenant_id
    ]);

    if ($restoreStmt->rowCount() > 0) {
        // Mark log as restored
        $updateLog = $pdo->prepare("
            UPDATE deletion_logs
            SET restored = 1, restored_at = NOW()
            WHERE id = :id
        ");
        $updateLog->execute(['id' => $log['id']]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Location restored successfully'
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['message' => 'Failed to restore location (maybe already active)']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
}
