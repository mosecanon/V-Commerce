<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];

try {
    $sql = "SELECT 
                id, 
                customer_type, 
                first_name, 
                last_name, 
                business_name,
                email
            FROM customers 
            WHERE tenant_id = :tenant_id 
            AND status = 'active'
            ORDER BY 
                CASE 
                    WHEN customer_type = 'business' THEN business_name
                    ELSE CONCAT(first_name, ' ', last_name)
                END ASC
            LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':tenant_id' => $tenant_id]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'customers' => $customers
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>