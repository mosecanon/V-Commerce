<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    // --- Session validation ---
    if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
        http_response_code(401);
        echo json_encode(['status'=>'error','message'=>'Unauthorized']);
        exit;
    }

    $tenant_id = $_SESSION['tenant_id'];
    $user_id   = $_SESSION['uid'];

    // --- Input ---
    $id = (int)($_POST['id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'Invalid or missing ID']);
        exit;
    }

    // --- Check record ---
    $check = $pdo->prepare("SELECT * FROM pending_stock_movements WHERE id = :id AND tenant_id = :tid");
    $check->execute(['id'=>$id, 'tid'=>$tenant_id]);
    $row = $check->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['status'=>'error','message'=>'Pending request not found']);
        exit;
    }

    if ($row['status'] !== 'pending') {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'This request is already processed']);
        exit;
    }

    // --- Reject the record ---
    $upd = $pdo->prepare("
        UPDATE pending_stock_movements 
        SET status = 'rejected',
            rejection_reason = :reason,
            approved_by = :uid,
            approved_at = NOW()
        WHERE id = :id AND tenant_id = :tid
    ");
    $upd->execute([
        'reason'=>$reason ?: 'No reason provided',
        'uid'=>$user_id,
        'id'=>$id,
        'tid'=>$tenant_id
    ]);

    echo json_encode([
        'status'=>'success',
        'message'=>'Stock movement rejected successfully',
        'id'=>$id
    ]);

} catch (Exception $e) {
    http_response_code(500);
    error_log('Reject error: '.$e->getMessage());
    echo json_encode(['status'=>'error','message'=>'Server error occurred']);
}
