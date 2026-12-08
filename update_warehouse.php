<?php
require 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['tenant_id'] ?? 0;

    $id             = $_POST['id'] ?? 0;
    $branch_id      = $_POST['branch_id'] ?? null;
    $name           = $_POST['name'] ?? '';
    $contact_person = $_POST['contact_person'] ?? null;
    $email          = $_POST['email'] ?? '';
    $phone          = $_POST['phone'] ?? '';
    $phone_work     = $_POST['phone_work'] ?? '';
    $address        = $_POST['address'] ?? '';
    $city           = $_POST['city'] ?? '';
    $state          = $_POST['state'] ?? '';
    $country        = $_POST['country'] ?? '';
    $postal_code    = $_POST['postal_code'] ?? '';
    $status         = isset($_POST['status']) ? 1 : 0;

    try {
        if (!$id || !$name || !$email || !$phone || !$address || !$branch_id) {
            echo json_encode([
                "success" => false,
                "message" => "Missing required fields."
            ]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE warehouses 
            SET branch_id = ?, name = ?, contact_person = ?, email = ?, phone = ?, phone_work = ?, 
                address = ?, city = ?, state = ?, country = ?, postal_code = ?, status = ? 
            WHERE id = ? AND tenant_id = ?");
        $stmt->execute([
            $branch_id, $name, $contact_person, $email, $phone, $phone_work,
            $address, $city, $state, $country, $postal_code, $status,
            $id, $tenant_id
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Warehouse updated successfully."
        ]);
    } catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "message" => $e->getMessage()
        ]);
    }
}
