<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/resolve_location.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    failJson(401, 'Please sign in.');
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    failJson(401, 'Session expired. Please sign in again.');
}

$loc = resolveWorkingLocation($pdo, $tenant_id, $user_id);
if (!$loc) {
    failJson(400, 'No branch has been configured for this business yet.');
}
$location_id = (int)$loc['location_id'];

$data = json_decode(file_get_contents("php://input"), true);
if (!$data || empty($data['items'])) {
    failJson(400, 'No items provided.');
}

// Check POS transaction entitlement (Free: 100 / month)
$posCheck = EntitlementService::canUsePOS($tenant_id);
if (!$posCheck['allowed']) {
    EntitlementService::respondLimitReached($posCheck);
}

try {
    $pdo->beginTransaction();

    $order_no = 'ORD-' . strtoupper(uniqid());
    $validatedItems = [];
    $subTotal = 0.0;

    foreach ($data['items'] as $line) {
        $pid = (int)($line['product_id'] ?? 0);
        $qty = (float)($line['quantity'] ?? 0);
        if ($pid <= 0 || $qty <= 0) continue;

        $ps = $pdo->prepare("
            SELECT 
                COALESCE(ps.current_stock, 0) AS current_stock,
                CASE
                    WHEN ps.price IS NOT NULL AND ps.price > 0 THEN ps.price
                    ELSE p.price
                END AS price,
                p.name
            FROM products p
            LEFT JOIN product_stocks ps
                ON ps.product_id = p.id
               AND ps.location_id = :lid
               AND ps.tenant_id = :tid
               AND ps.deleted_at IS NULL
            WHERE p.id = :pid AND p.tenant_id = :tid
            LIMIT 1
        ");
        $ps->execute(['lid' => $location_id, 'tid' => $tenant_id, 'pid' => $pid]);
        $row = $ps->fetch(PDO::FETCH_ASSOC);

        if (!$row) throw new Exception("Product not found");
        if ((float)$row['current_stock'] < $qty) {
            throw new Exception("Insufficient stock for {$row['name']}");
        }

        $unitPrice = (float)$row['price'];
        $lineTotal = $unitPrice * $qty;

        $validatedItems[] = [
            'product_id' => $pid,
            'quantity'   => $qty,
            'price'      => $unitPrice,
            'total'      => $lineTotal
        ];
        $subTotal += $lineTotal;
    }

    if (empty($validatedItems)) throw new Exception('No valid items to save.');

    $tax      = (float)($data['tax'] ?? 0);
    $discount = (float)($data['discount'] ?? 0);
    $total    = $subTotal + $tax - $discount;

    $stmt = $pdo->prepare("
        INSERT INTO orders 
          (tenant_id, created_by, location_id, order_no, subtotal, tax, total, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $tenant_id, $user_id, $location_id, $order_no,
        $subTotal, $tax, $total
    ]);
    $order_id = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price, total)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($validatedItems as $line) {
        $itemStmt->execute([
            $order_id, $line['product_id'], $line['quantity'], $line['price'], $line['total']
        ]);
    }

    $pdo->commit();

    if (function_exists('cache_forget')) {
        cache_forget("tenant:{$tenant_id}:dashboard_data");
    }

    // === AUTO-POST TO GENERAL LEDGER ===
    try {
        // Find or create the "POS Sales" category
        $catStmt = $pdo->prepare("SELECT id FROM transaction_categories WHERE name = 'POS Sales' AND tenant_id = ? LIMIT 1");
        $catStmt->execute([$tenant_id]);
        $cat_id = $catStmt->fetchColumn();
        if (!$cat_id) {
            $insC = $pdo->prepare("INSERT INTO transaction_categories (tenant_id, name, type, description, status) VALUES (0, 'POS Sales', 'credit', 'Automatic entries from POS checkout', 'active')");
            $insC->execute();
            $cat_id = (int)$pdo->lastInsertId();
        }
        $payment_method = $data['payment_method'] ?? 'Cash';
        $ledgerStmt = $pdo->prepare("
            INSERT INTO transactions 
              (tenant_id, category_id, reference_no, description, credit, debit, payment_method, created_by)
            VALUES (?, ?, ?, ?, ?, 0, ?, ?)
        ");
        $ledgerStmt->execute([
            $tenant_id,
            $cat_id,
            $order_no,
            "POS Sale: {$order_no} ({$loc['name']})",
            $total,
            $payment_method,
            $user_id
        ]);
    } catch (Exception $le) {
        // Ledger post failure is non-critical — order already saved
        error_log("Ledger post failed for order {$order_no}: " . $le->getMessage());
    }
    // === END LEDGER AUTO-POST ===

    echo json_encode([
        'status'        => 'success',
        'message'       => 'Order saved',
        'order_no'      => $order_no,
        'order_id'      => $order_id,
        'location_id'   => $location_id,
        'location_name' => $loc['name'],
        'subtotal'      => $subTotal,
        'tax'           => $tax,
        'total'         => $total,
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    failJson(400, $e->getMessage());
}