<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$query = isset($_GET['query']) ? trim($_GET['query']) : '';

try {
    
    if (empty($query)) {
        echo json_encode(['success' => true, 'customers' => []]);
        exit;
    }
    
    $searchTerm = '%' . $query . '%';
    
    $stmt = $pdo->prepare("
        SELECT 
            id,
            customer_type,
            first_name,
            last_name,
            business_name,
            customer_code,
            email,
            phone,
            credit_limit,
            current_balance,
            status
        FROM customers 
        WHERE tenant_id = ? 
        AND status = 'active'
        AND (
            first_name LIKE ? OR 
            last_name LIKE ? OR 
            business_name LIKE ? OR 
            customer_code LIKE ? OR
            email LIKE ? OR
            phone LIKE ?
        )
        ORDER BY 
            CASE 
                WHEN customer_type = 'business' THEN business_name
                ELSE CONCAT(first_name, ' ', last_name)
            END
        LIMIT 10
    ");
    
    $stmt->execute([
        $_SESSION['tenant_id'],
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    ]);
    
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response data
    foreach ($customers as &$customer) {
        // Create display name based on customer type
        if ($customer['customer_type'] === 'business') {
            $customer['display_name'] = $customer['business_name'];
        } else {
            $customer['display_name'] = trim($customer['first_name'] . ' ' . $customer['last_name']);
        }
        
        // Format contact info for display
        $contactInfo = [];
        if (!empty($customer['email'])) {
            $contactInfo[] = $customer['email'];
        }
        if (!empty($customer['phone'])) {
            $contactInfo[] = $customer['phone'];
        }
        $customer['contact_info'] = implode(' | ', $contactInfo);
    }
    
    echo json_encode([
        'success' => true,
        'customers' => $customers
    ]);
    
} catch (PDOException $e) {
    error_log("Customer search error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error occurred'
    ]);
}
?>