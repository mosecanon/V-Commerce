<?php
require_once '../../inc/dbconn.php';
header('Content-Type: application/json');

try {
    $tenant_id = $_SESSION['tenant_id'] ?? null;
    $user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);

    if (!$tenant_id || !$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'Missing session data.']);
        exit;
    }

    $todayStart = date('Y-m-d 00:00:00');
    $todayEnd   = date('Y-m-d 23:59:59');

    // ---- 1. Sales by payment method (payments processed by this cashier) ----
    $methodSql = "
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
    $stmt = $pdo->prepare($methodSql);
    $stmt->execute([
        ':tenant_id'   => $tenant_id,
        ':user_id'     => $user_id,
        ':todayStart'  => $todayStart,
        ':todayEnd'    => $todayEnd,
    ]);
    $methods = ['cash' => 0, 'mpesa' => 0, 'card' => 0, 'paystack' => 0, 'other' => 0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $m = strtolower(trim($r['method']));
        if (isset($methods[$m])) $methods[$m] += (float)$r['total_amount'];
        else $methods['other'] += (float)$r['total_amount'];
    }

    // ---- 2. Refunds processed today ----
    $refunds = $pdo->prepare("
        SELECT COALESCE(SUM(refund_amount), 0)
        FROM refunds
        WHERE tenant_id = :tenant_id
          AND COALESCE(processed_by, :user_id) = :user_id
          AND created_at BETWEEN :todayStart AND :todayEnd
          AND status = 'completed'
    ");
    $refunds->execute([
        ':tenant_id'  => $tenant_id,
        ':user_id'    => $user_id,
        ':todayStart' => $todayStart,
        ':todayEnd'   => $todayEnd,
    ]);
    $totalRefunds = (float)$refunds->fetchColumn();

    // ---- 3. Expenses recorded today (if you have an expenses table) ----
    $totalExpenses = 0.0;
    try {
        $exp = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0)
            FROM expenses
            WHERE tenant_id = :tenant_id
              AND created_by = :user_id
              AND created_at BETWEEN :todayStart AND :todayEnd
        ");
        $exp->execute([
            ':tenant_id'  => $tenant_id,
            ':user_id'    => $user_id,
            ':todayStart' => $todayStart,
            ':todayEnd'   => $todayEnd,
        ]);
        $totalExpenses = (float)$exp->fetchColumn();
    } catch (PDOException $e) {
        // expenses table may not exist
    }

    $totalSales = array_sum($methods);

    echo json_encode([
        'status' => 'success',
        'data' => [
            'total_sales' => $totalSales,
            'cash'        => $methods['cash'],
            'mpesa'       => $methods['mpesa'],
            'card'        => $methods['card'],
            'paystack'    => $methods['paystack'],
            'other'       => $methods['other'],
            'refunds'     => $totalRefunds,
            'expenses'    => $totalExpenses,
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}