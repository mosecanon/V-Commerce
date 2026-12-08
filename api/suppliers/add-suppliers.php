<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_SESSION['tenant_id']) || empty($_SESSION['tenant_id'])) {
        throw new Exception('User not authenticated');
    }

    $tenant_id = $_SESSION['tenant_id'];
    $action = $_POST['action'] ?? '';

    if ($action !== 'add_supplier') {
        throw new Exception('Invalid action');
    }

    // Get and validate form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;

    // Validation
    if (empty($name)) {
        throw new Exception('Supplier name is required');
    }

    if (empty($email)) {
        throw new Exception('Email address is required');
    }

    if (empty($phone)) {
        throw new Exception('Phone number is required');
    }

    if (empty($address)) {
        throw new Exception('Address is required');
    }

    if (empty($city)) {
        throw new Exception('City is required');
    }

    if (empty($country)) {
        throw new Exception('Country is required');
    }

    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please provide a valid email address');
    }

    // Phone validation
    if (!preg_match('/^[\+]?[0-9\s\-\(\)]{8,15}$/', $phone)) {
        throw new Exception('Please provide a valid phone number (8-15 digits)');
    }

    // Name length validation
    if (strlen($name) > 150) {
        throw new Exception('Supplier name must be less than 150 characters');
    }

    // Email length validation
    if (strlen($email) > 150) {
        throw new Exception('Email must be less than 150 characters');
    }

    // Phone length validation
    if (strlen($phone) > 50) {
        throw new Exception('Phone number must be less than 50 characters');
    }

    // Address length validation
    if (strlen($address) > 255) {
        throw new Exception('Address must be less than 255 characters');
    }

    // Validate city against allowed values (basic check)
    $kenyan_cities = [
        'Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret', 'Thika', 'Malindi',
        'Kitale', 'Garissa', 'Kakamega', 'Embu', 'Nyeri', 'Meru', 'Machakos',
        'Nanyuki', 'Lamu', 'Naivasha', 'Karatina', 'Kiambu', 'Kilifi'
    ];

    if (!in_array($city, $kenyan_cities)) {
        throw new Exception('Please select a valid city');
    }

    // Validate country against African countries
    $african_countries = [
        'Kenya', 'Nigeria', 'Egypt', 'South Africa', 'Ethiopia', 'Tanzania', 'Uganda',
        'Ghana', 'Algeria', 'Morocco', 'Angola', 'Sudan', 'Mozambique', 'Madagascar',
        'Cameroon', 'Côte d\'Ivoire', 'Niger', 'Burkina Faso', 'Mali', 'Malawi',
        'Zambia', 'Senegal', 'Chad', 'Somalia', 'Zimbabwe', 'Rwanda', 'Tunisia',
        'Benin', 'Burundi', 'South Sudan', 'Togo', 'Eritrea', 'Sierra Leone', 'Libya',
        'Central African Republic', 'Liberia', 'Mauritania', 'Namibia', 'Botswana',
        'Lesotho', 'Gambia', 'Gabon', 'Guinea', 'Mauritius', 'Eswatini', 'Djibouti',
        'Comoros', 'Cabo Verde', 'Seychelles', 'Equatorial Guinea', 'Guinea-Bissau',
        'Sao Tome and Principe'
    ];

    if (!in_array($country, $african_countries)) {
        throw new Exception('Please select a valid African country');
    }

    // Check if email already exists for this tenant
    $check_email_sql = "SELECT id FROM suppliers WHERE email = ? AND tenant_id = ?";
    $check_email_stmt = $pdo->prepare($check_email_sql);
    $check_email_stmt->execute([$email, $tenant_id]);
    
    if ($check_email_stmt->fetch()) {
        throw new Exception('A supplier with this email already exists');
    }

    // Check if phone already exists for this tenant
    $check_phone_sql = "SELECT id FROM suppliers WHERE phone = ? AND tenant_id = ?";
    $check_phone_stmt = $pdo->prepare($check_phone_sql);
    $check_phone_stmt->execute([$phone, $tenant_id]);
    
    if ($check_phone_stmt->fetch()) {
        throw new Exception('A supplier with this phone number already exists');
    }

    // Insert into database
    $insert_sql = "INSERT INTO suppliers 
                    (tenant_id, name, email, phone, address, city, country, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $insert_stmt = $pdo->prepare($insert_sql);
    $result = $insert_stmt->execute([
        $tenant_id,
        $name,
        $email,
        $phone,
        $address,
        $city,
        $country,
        $status
    ]);

    if ($result) {
        $supplier_id = $pdo->lastInsertId();
        
        $response['success'] = true;
        $response['message'] = 'Supplier added successfully';
        $response['supplier_id'] = $supplier_id;
        $response['supplier_code'] = 'SU' . str_pad($supplier_id, 4, '0', STR_PAD_LEFT);
    } else {
        throw new Exception('Failed to add supplier to database');
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    error_log("Database error in supplier-add.php: " . $e->getMessage());
    $response['message'] = 'A database error occurred while adding the supplier';
}

echo json_encode($response);
?>