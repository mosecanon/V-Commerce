<?php
require "../inc/dbconn.php";

header("Content-Type: application/json");

if(!isset($_SESSION['tenant_id'])){
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$tenant_id   = $_SESSION['tenant_id'];
$tenant_name = preg_replace("/[^a-zA-Z0-9]/", "_", strtolower($_SESSION['tenant_name'] ?? "tenant")); 

$branchCheck = EntitlementService::canCreateBranch($tenant_id);
if (!$branchCheck['allowed']) {
    EntitlementService::respondLimitReached($branchCheck);
} 

$name    = trim($_POST['name']);
$email   = trim($_POST['email']);
$phone   = trim($_POST['phone']);
$address = trim($_POST['address']);
$status  = $_POST['status'] ?? '1';

// Upload directory
$uploadDir = "../uploads/{$tenant_id}_{$tenant_name}/branches/";
if(!is_dir($uploadDir)){
    mkdir($uploadDir, 0777, true);
}

$logoFile = "";
if (!empty($_FILES['logo']['name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allowedExts, true)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['logo']['tmp_name']);
        finfo_close($finfo);
        if (in_array($mimeType, $allowedMimes, true)) {
            $logoFile = uniqid("branch_", true) . "." . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $logoFile);
        }
    }
}

// Insert branch
$stmt = $pdo->prepare("INSERT INTO branches (tenant_id, name, address, phone, email, logo, status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?)");
$success = $stmt->execute([$tenant_id, $name, $address, $phone, $email, $logoFile, $status]);

if($success){
    echo json_encode(["status" => "success", "message" => "Branch added successfully!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to add branch."]);
}
