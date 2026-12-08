<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $location_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $new_status = isset($_POST['status']) ? intval($_POST['status']) : 0;

    if ($location_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid location ID']);
        exit;
    }

    // Check if location belongs to tenant
    $check_sql = "SELECT id FROM locations WHERE id = ? AND tenant_id = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$location_id, $tenant_id]);
    
    if (!$check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Location not found']);
        exit;
    }

    // Update status
    $update_sql = "UPDATE locations SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $success = $update_stmt->execute([$new_status, $location_id, $tenant_id]);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => $new_status == 1 ? 'Location activated successfully' : 'Location deactivated successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }

} catch (PDOException $e) {
    error_log('Database error in toggle-status.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}