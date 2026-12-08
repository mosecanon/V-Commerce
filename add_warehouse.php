<?php
require 'inc/dbconn.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['tenant_id'] ?? 0;

    $branch_id = $_POST['branch_id'] ?? 0; // <-- Capture branch
    $name = $_POST['name'] ?? '';
    $contact_person = $_POST['contact_person'] ?? null;
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $phone_work = $_POST['phone_work'] ?? '';
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $state = $_POST['state'] ?? '';
    $country = $_POST['country'] ?? '';
    $postal_code = $_POST['postal_code'] ?? '';
    $status = isset($_POST['status']) ? 1 : 0;

    if ($branch_id && $name && $email && $phone && $address) {
        try {
            $stmt = $pdo->prepare("INSERT INTO warehouses 
                (tenant_id, branch_id, name, contact_person, email, phone, phone_work, address, city, state, country, postal_code, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $tenant_id, $branch_id, $name, $contact_person, $email, $phone, 
                $phone_work, $address, $city, $state, $country, $postal_code, $status
            ]);

            echo json_encode(['success' => true, 'message' => 'Warehouse added successfully.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields (including branch).']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']);
exit;
