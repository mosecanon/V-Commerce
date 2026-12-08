<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$ids = $input['ids'] ?? [];

if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'No customers selected']);
    exit;
}

try {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE customers SET status = 'deleted', updated_at = NOW() WHERE id IN ($placeholders) AND tenant_id = ?";
    
    $params = array_merge($ids, [$tenant_id]);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode([
        'success' => true,
        'message' => 'Customers deleted successfully',
        'deleted' => $stmt->rowCount()
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>