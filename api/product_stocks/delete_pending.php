<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    echo json_encode(['status'=>'error', 'message'=>'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id   = $_SESSION['uid'];
$id        = $_POST['id'] ?? 0;
$password  = $_POST['password'] ?? '';

if (!$id || !$password) {
    echo json_encode(['status'=>'error', 'message'=>'Missing ID or password.']);
    exit;
}

try {
    // 🔹 Verify user password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$user_id, $tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['status'=>'error', 'message'=>'Incorrect password.']);
        exit;
    }

    // 🔹 Check status before deleting
    $stmt = $pdo->prepare("SELECT status FROM pending_stock_movements WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        echo json_encode(['status'=>'error', 'message'=>'Record not found.']);
        exit;
    }

    // 🔸 Restrict approved
    if ($record['status'] === 'approved') {
        echo json_encode(['status'=>'error', 'message'=>'Approved records cannot be deleted due to stock tracking.']);
        exit;
    }

    // 🔸 (Optional) Restrict rejected too — uncomment to enforce
    /*
    if ($record['status'] === 'rejected') {
        echo json_encode(['status'=>'error', 'message'=>'Rejected records cannot be deleted for audit reasons.']);
        exit;
    }
    */

    // 🔹 Perform delete
    $stmt = $pdo->prepare("DELETE FROM pending_stock_movements WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['status'=>'success', 'message'=>'Record deleted successfully.']);
    } else {
        echo json_encode(['status'=>'error', 'message'=>'Record could not be deleted.']);
    }

} catch (Exception $e) {
    echo json_encode(['status'=>'error', 'message'=>$e->getMessage()]);
}
