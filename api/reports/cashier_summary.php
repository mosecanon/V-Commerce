<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    $tenant_id   = $_SESSION['tenant_id'] ?? null;
    $user_id     = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);

    if (!$tenant_id || !$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'Missing session data.']);
        exit;
    }

    $todayStart = date('Y-m-d 00:00:00');
    $todayEnd   = date('Y-m-d 23:59:59');

    // Scope strictly by the cashier who PROCESSED the payment.
    // Falls back to order creator for legacy rows where processed_by is NULL.
    $sql = "
        SELECT 
            p.method,
            SUM(p.amount) AS total_amount
        FROM payments p
        INNER JOIN orders o ON o.order_no = p.order_no AND o.tenant_id = p.tenant_id
        WHERE 
            p.tenant_id = :tenant_id
            AND COALESCE(p.processed_by, o.created_by) = :user_id
            AND p.created_at BETWEEN :todayStart AND :todayEnd
            AND p.payment_status = 'success'
            AND p.is_refund = 0
        GROUP BY p.method
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':tenant_id'   => $tenant_id,
        ':user_id'     => $user_id,
        ':todayStart'  => $todayStart,
        ':todayEnd'    => $todayEnd
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summary = [
        'cash'    => 0.00,
        'mpesa'   => 0.00,
        'card'    => 0.00,
        'paystack'=> 0.00,
        'other'   => 0.00,
        'total'   => 0.00
    ];

    foreach ($rows as $r) {
        $method = strtolower(trim($r['method']));
        $amount = (float)$r['total_amount'];
        if (array_key_exists($method, $summary)) {
            $summary[$method] += $amount;
        } else {
            $summary['other'] += $amount;
        }
        $summary['total'] += $amount;
    }

    echo json_encode([
        'status' => 'success',
        'date'   => date('Y-m-d'),
        'data'   => $summary
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}