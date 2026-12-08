<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

// --- Authorization check ---
if (!isset($_SESSION['tenant_id']) || !isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$user_id   = $_SESSION['uid'];

// --- Inputs ---
$id = (int)($_POST['id'] ?? 0);
$password = $_POST['password'] ?? '';

if ($id <= 0 || empty($password)) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing ID or password']);
    exit;
}

try {
    // --- Verify password ---
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :uid AND tenant_id = :tid");
    $stmt->execute(['uid'=>$user_id, 'tid'=>$tenant_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(403);
        echo json_encode(['status'=>'error','message'=>'Invalid password, Please try again']);
        exit;
    }

    $pdo->beginTransaction();

    // --- Fetch stock record for undo ---
    $q = $pdo->prepare("SELECT * FROM pending_stock_movements WHERE id = :id AND tenant_id = :tid FOR UPDATE");
    $q->execute(['id'=>$id, 'tid'=>$tenant_id]);
    $record = $q->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        throw new Exception('Stock movement not found.');
    }

    // --- If record was approved, revert its effect on product_stocks ---
    if ($record['status'] === 'approved') {
        // Deduct the quantity added previously
        $stmt = $pdo->prepare("
            UPDATE product_stocks
            SET stock_in = stock_in - :qty,
                last_updated = NOW()
            WHERE tenant_id = :tid AND product_id = :pid AND location_id = :lid
        ");
        $stmt->execute([
            'qty' => $record['qty'],
            'tid' => $tenant_id,
            'pid' => $record['product_id'],
            'lid' => $record['location_id']
        ]);
    }

    // --- Reset the pending request ---
    $stmt = $pdo->prepare("
        UPDATE pending_stock_movements
        SET status = 'pending',
            approved_by = NULL,
            approved_at = NULL,
            rejection_reason = NULL
        WHERE id = :id AND tenant_id = :tid
    ");
    $stmt->execute(['id'=>$id, 'tid'=>$tenant_id]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Undo successful. Request reverted to pending.'
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
