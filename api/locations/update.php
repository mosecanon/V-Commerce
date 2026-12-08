<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php';

try {
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $updated_by = $_SESSION['uid'];

    if (empty($_POST['id'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing location ID']);
        exit;
    }

    $id = (int)$_POST['id'];

    // Required fields
    $required = ['name', 'type', 'phone', 'status'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['message' => "Missing required field: $field"]);
            exit;
        }
    }

    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $email = $_POST['email'] ?? null;
    $phone = $_POST['phone'];
    $address = $_POST['address'] ?? null;
    $contact_person = $_POST['contact_person'] ?? null;
    $status = (int)$_POST['status'];

    $allowed_types = ['warehouse', 'deport', 'branch'];
    if (!in_array($type, $allowed_types)) {
        http_response_code(400);
        echo json_encode(['message' => 'Invalid location type']);
        exit;
    }

    // Check if location exists
    $stmt = $pdo->prepare("SELECT logo FROM locations WHERE id = :id AND tenant_id = :tenant_id");
    $stmt->execute(['id' => $id, 'tenant_id' => $tenant_id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current) {
        http_response_code(404);
        echo json_encode(['message' => 'Location not found']);
        exit;
    }

    $logo_path = $current['logo'];

    // Handle new logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/logos/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $filename = uniqid('logo_') . '.' . pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $file_path = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $file_path)) {
            // Delete old logo
            if (!empty($logo_path) && file_exists("../../" . $logo_path)) {
                unlink("../../" . $logo_path);
            }

            $logo_path = 'uploads/logos/' . $filename;
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to upload new logo']);
            exit;
        }
    }

    // Update record
    $update = $pdo->prepare("
        UPDATE locations 
        SET name = :name,
            type = :type,
            address = :address,
            contact_person = :contact_person,
            phone = :phone,
            email = :email,
            status = :status,
            logo = :logo,
            updated_at = NOW(),
            updated_by = :updated_by
        WHERE id = :id AND tenant_id = :tenant_id
    ");
    
    $update->execute([
        'name' => $name,
        'type' => $type,
        'address' => $address,
        'contact_person' => $contact_person,
        'phone' => $phone,
        'email' => $email,
        'status' => $status,
        'logo' => $logo_path,
        'updated_by' => $updated_by,
        'id' => $id,
        'tenant_id' => $tenant_id
    ]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Location updated successfully',
        'logo' => $logo_path
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
}
