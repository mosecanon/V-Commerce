<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = $_SESSION['tenant_id'] ?? 1;

if (isset($_GET['q'])) {
    $search = '%' . $_GET['q'] . '%';
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                id, customer_type, first_name, last_name, business_name, 
                email, phone, customer_code
            FROM customers 
            WHERE tenant_id = ? 
                AND status = 'active'
                AND (
                    first_name LIKE ? OR 
                    last_name LIKE ? OR 
                    business_name LIKE ? OR 
                    email LIKE ? OR
                    customer_code LIKE ?
                )
            ORDER BY 
                CASE 
                    WHEN customer_type = 'business' THEN business_name
                    ELSE CONCAT(first_name, ' ', last_name)
                END
            LIMIT 10
        ");
        
        $stmt->execute([$tenant_id, $search, $search, $search, $search, $search]);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'customers' => $customers
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error searching customers: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Search query required'
    ]);
}