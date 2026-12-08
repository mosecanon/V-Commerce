<?php
require_once '../../inc/dbconn.php';

$user_id   = $_SESSION['uid'] ?? null;
$tenant_id = $_SESSION['tenant_id'] ?? null;

if (!$user_id || !$tenant_id) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

try {
    $name  = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    // Handle image upload
    $profile_image = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../../uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $user_id . '_' . time() . '.' . strtolower($ext);
        $uploadFile = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadFile)) {
            $profile_image = 'uploads/profiles/' . $filename;
        }
    }

    $query = "UPDATE users SET name=:name, email=:email, phone=:phone";
    $params = [
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':user_id' => $user_id,
        ':tenant_id' => $tenant_id
    ];

    if (!empty($password)) {
        $query .= ", password=:password";
        $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
    }

    if ($profile_image) {
        $query .= ", profile_image=:profile_image";
        $params[':profile_image'] = $profile_image;
    }

    $query .= " WHERE id=:user_id AND tenant_id=:tenant_id";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
