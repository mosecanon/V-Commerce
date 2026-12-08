<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $customerId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    
    if ($customerId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            id,
            tenant_id,
            customer_code,
            customer_type,
            name,
            first_name,
            last_name,
            business_name,
            company,
            email,
            phone,
            alt_phone,
            country,
            county,
            city,
            address_line1,
            address_line2,
            address,
            postal_code,
            credit_limit,
            current_balance,
            points_balance,
            total_spent,
            last_purchase_date,
            id_number,
            tax_pin,
            date_of_birth,
            gender,
            profile_image,
            status,
            notes,
            created_at
        FROM customers 
        WHERE id = ? AND (status != 'deleted' OR status IS NULL)
          AND tenant_id = ?
    ");
    
    $stmt->execute([$customerId, $tenantId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($customer) {
        if (empty($customer['first_name']) && !empty($customer['name'])) {
            $parts = explode(' ', trim($customer['name']), 2);
            $customer['first_name'] = $parts[0] ?? '';
            $customer['last_name'] = $parts[1] ?? '';
        }
        echo json_encode([
            'success' => true,
            'data' => $customer
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}