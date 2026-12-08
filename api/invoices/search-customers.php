<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$search = $_POST['search'] ?? '';

if (strlen($search) < 2) {
    echo json_encode(['customers' => []]);
    exit;
}

try {
    $sql = "SELECT 
                id, 
                customer_type, 
                first_name, 
                last_name, 
                business_name, 
                email, 
                phone,
                city,
                county,
                tax_pin,
                status
            FROM customers 
            WHERE tenant_id = :tenant_id 
            AND status = 'active'
            AND (
                first_name LIKE :search 
                OR last_name LIKE :search 
                OR business_name LIKE :search 
                OR email LIKE :search 
                OR phone LIKE :search
                OR CONCAT(first_name, ' ', last_name) LIKE :search
                OR CONCAT(last_name, ' ', first_name) LIKE :search
            )
            ORDER BY 
                CASE 
                    WHEN customer_type = 'business' THEN business_name
                    ELSE CONCAT(first_name, ' ', last_name)
                END ASC
            LIMIT 15";
    
    $searchTerm = "%$search%";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':tenant_id' => $tenant_id,
        ':search' => $searchTerm
    ]);
    
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format customer data for dropdown
    $formattedCustomers = [];
    foreach ($customers as $customer) {
        if ($customer['customer_type'] === 'business') {
            $displayName = $customer['business_name'];
            $searchName = $customer['business_name'];
        } else {
            $displayName = trim($customer['first_name'] . ' ' . $customer['last_name']);
            $searchName = $displayName;
        }
        
        // Skip if no valid name
        if (empty($displayName) && empty($customer['email'])) {
            continue;
        }
        
        $formattedCustomers[] = [
            'id' => $customer['id'],
            'customer_type' => $customer['customer_type'],
            'name' => $displayName,
            'first_name' => $customer['first_name'],
            'last_name' => $customer['last_name'],
            'business_name' => $customer['business_name'],
            'email' => $customer['email'],
            'phone' => $customer['phone'],
            'city' => $customer['city'],
            'county' => $customer['county'],
            'tax_pin' => $customer['tax_pin'],
            'status' => $customer['status']
        ];
    }
    
    echo json_encode(['customers' => $formattedCustomers]);
    
} catch (PDOException $e) {
    error_log("Customer search error: " . $e->getMessage());
    echo json_encode(['customers' => [], 'error' => 'Database error occurred']);
}
?>