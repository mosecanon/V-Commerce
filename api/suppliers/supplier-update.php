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

    if ($action !== 'update_supplier') {
        throw new Exception('Invalid action');
    }

    $supplier_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;

    // Validation
    if (empty($name) || empty($email) || empty($phone)) {
        throw new Exception('Please fill in all required fields');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please provide a valid email address');
    }

    // Check if email already exists for another supplier
    $check_stmt = $pdo->prepare("SELECT id FROM suppliers WHERE email = ? AND tenant_id = ? AND id != ?");
    $check_stmt->execute([$email, $tenant_id, $supplier_id]);
    if ($check_stmt->fetch()) {
        throw new Exception('A supplier with this email already exists');
    }

    // Update supplier - note: we're only updating fields that exist in your table
    $update_sql = "UPDATE suppliers SET 
                    name = ?, 
                    email = ?, 
                    phone = ?, 
                    address = ?
                WHERE id = ? AND tenant_id = ?";

    $update_stmt = $pdo->prepare($update_sql);
    $result = $update_stmt->execute([
        $name, 
        $email, 
        $phone, 
        $address,
        $supplier_id,
        $tenant_id
    ]);

    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Supplier updated successfully';
    } else {
        throw new Exception('Failed to update supplier');
    }

    echo json_encode($response);
    exit;
    

}  catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $response['message'] = 'A database error occurred: ' . $e->getMessage();
}