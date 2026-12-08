<?php
require_once '../../inc/dbconn.php';

header('Content-Type: application/json');

try {
    $tenantId = $_SESSION['tenant_id'] ?? 1; // Default to 1 if not set
    $locationId = $_SESSION['location_id'] ?? null;
    
    // Build base conditions
    $conditions = ["p.tenant_id = ?"];
    $params = [$tenantId];
    
    // Add location filter if specified
    if ($locationId) {
        $conditions[] = "o.location_id = ?";
        $params[] = $locationId;
    }
    
    $whereClause = implode(' AND ', $conditions);
    
    // Query 1: Total Amount (sum of all completed orders)
    $totalAmountQuery = "
        SELECT COALESCE(SUM(o.total), 0) as total_amount
        FROM orders o
        WHERE o.tenant_id = ? AND o.status = 'completed'
    ";
    $totalAmountStmt = $pdo->prepare($totalAmountQuery);
    $totalAmountStmt->execute([$tenantId]);
    $totalAmount = $totalAmountStmt->fetchColumn();
    
    // Query 2: Total Paid (sum of successful payments)
    $totalPaidQuery = "
        SELECT COALESCE(SUM(p.amount), 0) as total_paid
        FROM payments p
        INNER JOIN orders o ON p.order_no = o.order_no AND p.tenant_id = o.tenant_id
        WHERE $whereClause AND p.payment_status = 'success' AND p.is_refund = 0
    ";
    $totalPaidStmt = $pdo->prepare($totalPaidQuery);
    $totalPaidStmt->execute($params);
    $totalPaid = $totalPaidStmt->fetchColumn();
    
    // Query 3: Total Unpaid (total amount - total paid)
    $totalUnpaid = max(0, $totalAmount - $totalPaid);
    
    // Query 4: Overdue (orders that are completed but not fully paid after 30 days)
    $overdueQuery = "
        SELECT COALESCE(SUM(o.total - COALESCE(paid.total_paid, 0)), 0) as overdue_amount
        FROM orders o
        LEFT JOIN (
            SELECT p.order_no, SUM(p.amount) as total_paid
            FROM payments p
            WHERE p.tenant_id = ? AND p.payment_status = 'success' AND p.is_refund = 0
            GROUP BY p.order_no
        ) paid ON o.order_no = paid.order_no
        WHERE o.tenant_id = ? 
        AND o.status = 'completed'
        AND o.total > COALESCE(paid.total_paid, 0)
        AND o.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ";
    $overdueStmt = $pdo->prepare($overdueQuery);
    $overdueStmt->execute([$tenantId, $tenantId]);
    $overdue = $overdueStmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total_amount' => floatval($totalAmount),
            'total_paid' => floatval($totalPaid),
            'total_unpaid' => floatval($totalUnpaid),
            'overdue' => floatval($overdue)
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Sales summary error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Sales summary error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>