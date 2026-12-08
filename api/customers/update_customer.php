<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $customerId = intval($_POST['customer_id'] ?? 0);
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address_line1'] ?? $_POST['address'] ?? '');
    $status = trim($_POST['status'] ?? 'active');
    $tenantId = (int)($_SESSION['tenant_id'] ?? 0);
    $userId = (int)($_SESSION['uid'] ?? 0);
    
    if ($customerId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
        exit;
    }
    
    if (empty($firstName) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'First name and phone number are required']);
        exit;
    }
    
    // Check if customer exists
    $checkStmt = $pdo->prepare("
        SELECT id FROM customers 
        WHERE id = ? AND (status != 'deleted' OR status IS NULL)
          AND tenant_id = ?
    ");
    $checkStmt->execute([$customerId, $tenantId]);
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Customer not found or access denied']);
        exit;
    }
    
    $fullName = trim($firstName . ' ' . $lastName);
    
    $updateStmt = $pdo->prepare("
        UPDATE customers 
        SET 
            name = ?,
            first_name = ?,
            last_name = ?,
            email = ?,
            phone = ?,
            country = ?,
            city = ?,
            address_line1 = ?,
            address = ?,
            status = ?,
            updated_at = NOW(),
            updated_by = ?
        WHERE id = ?
    ");
    
    $updateStmt->execute([
        $fullName,
        $firstName,
        $lastName,
        $email ?: null,
        $phone,
        $country ?: 'Kenya',
        $city,
        $address,
        $address,
        $status ?: 'active',
        $userId,
        $customerId
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Customer updated successfully',
        'customer_name' => $fullName
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}