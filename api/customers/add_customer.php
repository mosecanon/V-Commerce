<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    $userId = (int)($_SESSION['uid'] ?? 0);
    $locationId = (int)($_SESSION['branch_id'] ?? 1);

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $country = trim($_POST['country'] ?? 'Kenya');
    $email = trim($_POST['email'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address_line1'] ?? $_POST['address'] ?? '');
    
    // Validate required fields
    if (empty($firstName) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'First name and phone number are required']);
        exit;
    }

    // Check customer entitlement limit (Free limit: 15)
    $custCheck = EntitlementService::canCreateCustomer($tenantId);
    if (!$custCheck['allowed']) {
        EntitlementService::respondLimitReached($custCheck);
    }
    
    // Check for duplicate phone number
    $checkPhoneStmt = $pdo->prepare("
        SELECT id, name, first_name, last_name 
        FROM customers 
        WHERE phone = ? AND (status != 'deleted' OR status IS NULL) AND tenant_id = ?
    ");
    $checkPhoneStmt->execute([$phone, $tenantId]);
    $existingPhone = $checkPhoneStmt->fetch();
    
    if ($existingPhone) {
        $exName = $existingPhone['name'] ?: ($existingPhone['first_name'] . ' ' . $existingPhone['last_name']);
        echo json_encode([
            'success' => false, 
            'message' => "Phone number already exists for customer: {$exName}"
        ]);
        exit;
    }
    
    // Generate customer code
    $customerCode = 'CUST' . date('Ymd') . strtoupper(substr(uniqid(), -4));
    $fullName = trim($firstName . ' ' . $lastName);
    
    $stmt = $pdo->prepare("
        INSERT INTO customers (
            tenant_id, location_id, customer_code, customer_type, 
            name, first_name, last_name, email, phone, country, city, 
            address_line1, address, status, created_by, created_at
        ) VALUES (
            :tenant_id, :location_id, :customer_code, :customer_type,
            :name, :first_name, :last_name, :email, :phone, :country, :city,
            :address_line1, :address, :status, :created_by, NOW()
        )
    ");
    
    $result = $stmt->execute([
        ':tenant_id' => $tenantId,
        ':location_id' => $locationId ?: 1,
        ':customer_code' => $customerCode,
        ':customer_type' => 'individual',
        ':name' => $fullName,
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email ?: null,
        ':phone' => $phone,
        ':country' => $country,
        ':city' => $city,
        ':address_line1' => $address,
        ':address' => $address,
        ':status' => ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive',
        ':created_by' => $userId
    ]);
    
    if ($result) {
        $customerId = $pdo->lastInsertId();
        echo json_encode([
            'success' => true, 
            'message' => 'Customer added successfully!',
            'customer_id' => $customerId,
            'customer_name' => $fullName,
            'customer_code' => $customerCode,
            'email' => $email,
            'phone' => $phone,
            'address' => $address
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add customer']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}