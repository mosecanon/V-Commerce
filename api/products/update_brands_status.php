<?php
require '../../inc/dbconn.php';
header('Content-Type: application/json');

$tenant_id = $_SESSION['tenant_id'] ?? 0;

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['ids']) || !isset($input['status'])) {
        throw new Exception('Missing required parameters');
    }
    
    $ids = $input['ids'];
    $status = (int)$input['status'];
    
    if (empty($ids)) {
        throw new Exception('No brands selected');
    }
    
    // Create placeholders for IN clause
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    // Prepare query
    $query = "UPDATE brands SET status = ? WHERE id IN ($placeholders) AND tenant_id = ?";
    $params = array_merge([$status], $ids, [$tenant_id]);
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    
    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'updated' => $stmt->rowCount()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}