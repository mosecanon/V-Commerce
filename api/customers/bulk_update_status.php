<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

if (!$tenant_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$ids = $input['ids'] ?? [];
$status = $input['status'] ?? '';

if (empty($ids) || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE customers SET status = ?, updated_at = NOW() WHERE id IN ($placeholders) AND tenant_id = ?";
    
    $params = array_merge([$status], $ids, [$tenant_id]);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode([
        'success' => true,
        'message' => 'Customers updated successfully',
        'updated' => $stmt->rowCount()
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>