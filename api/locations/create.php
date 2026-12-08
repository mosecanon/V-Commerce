<?php
header('Content-Type: application/json');
require_once '../../inc/dbconn.php'; 

try {
    if (!isset($_SESSION['tenant_id'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];

    // Validate required fields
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
    $warehouse_id = $_POST['warehouse_id'] ?? null;

    // Validate type
    if (!in_array($type, ['warehouse', 'branch'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Invalid location type']);
        exit;
    }

    // Check branch entitlement limit (Free: 1 branch)
    if ($type === 'branch') {
        $branchCheck = EntitlementService::canCreateBranch($tenant_id);
        if (!$branchCheck['allowed']) {
            EntitlementService::respondLimitReached($branchCheck);
        }
    }

    // Handle logo upload if present
    $logo_path = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/logos/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $filename = uniqid('logo_') . '.' . pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $file_path = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $file_path)) {
            $logo_path = 'uploads/logos/' . $filename;
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to upload logo']);
            exit;
        }
    }

    // Generate unique code
    $code = strtoupper(substr(md5(uniqid($name, true)), 0, 8));

    // ✅ Insert into locations (including logo)
    $stmt = $pdo->prepare("
        INSERT INTO locations 
            (tenant_id, name, code, type, address, contact_person, phone, email, logo, status, created_at)
        VALUES 
            (:tenant_id, :name, :code, :type, :address, :contact_person, :phone, :email, :logo, :status, NOW())
    ");
    $stmt->execute([
        'tenant_id' => $tenant_id,
        'name' => $name,
        'code' => $code,
        'type' => $type,
        'address' => $address,
        'contact_person' => $contact_person,
        'phone' => $phone,
        'email' => $email,
        'logo' => $logo_path,
        'status' => $status
    ]);

    $location_id = $pdo->lastInsertId();

    // If it's a branch assigned to a warehouse
    if ($type === 'branch' && !empty($warehouse_id)) {
        $linkStmt = $pdo->prepare("
            INSERT INTO warehouse_branch_links (warehouse_id, branch_id)
            VALUES (:warehouse_id, :branch_id)
        ");
        $linkStmt->execute([
            'warehouse_id' => $warehouse_id,
            'branch_id' => $location_id
        ]);
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Location created successfully',
        'location_id' => $location_id,
        'logo_path' => $logo_path
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database error: ' . $e->getMessage()]);
}
