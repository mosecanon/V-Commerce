<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenant_id = $_SESSION['tenant_id'] ?? 1;
    
    $stmt = $pdo->prepare("
        SELECT payment_mode, vpay_managed 
        FROM tenants 
        WHERE id = ?
    ");
    $stmt->execute([$tenant_id]);
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tenant) {
        echo json_encode([
            'success' => true,
            'mode' => $tenant['payment_mode'] ?? 'managed',
            'vpay_managed' => (bool)($tenant['vpay_managed'] ?? true)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'mode' => 'managed',
            'error' => 'Tenant not found'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'mode' => 'managed',
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}