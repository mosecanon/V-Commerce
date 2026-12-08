<?php
// ============================================================
// Manual M-Pesa verification
// ============================================================
require_once '../../inc/dbconn.php';
require_once '../../inc/resolve_location.php';

ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (!isset($_SESSION['tenant_id'])) {
        throw new Exception('Please sign in.');
    }

    $tenantId = (int)$_SESSION['tenant_id'];
    $userId   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
    if ($userId <= 0) throw new Exception('Session expired. Please sign in again.');

    // ---- Resolve branch ----
    $loc = resolveWorkingLocation($pdo, $tenantId, $userId);
    if (!$loc) throw new Exception('No branch configured for this business yet.');
    $locationId = (int)$loc['location_id'];

    // ---- Parse request ----
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) throw new Exception('Invalid request body.');

    $orderNo      = trim($data['order_no'] ?? '');
    $amount       = (float)($data['amount'] ?? 0);
    $mpesaCode    = strtoupper(trim($data['mpesa_code'] ?? ''));
    $customerName = trim($data['customer_name'] ?? '');

    if ($orderNo === '' || $amount <= 0 || $mpesaCode === '' || $customerName === '') {
        throw new Exception('Missing required fields.');
    }
    if (strlen($mpesaCode) !== 10) {
        throw new Exception('M-Pesa transaction code must be 10 characters.');
    }

    // ---- Load + lock the order ----
    $pdo->beginTransaction();

    $orderStmt = $pdo->prepare("
        SELECT id, total, status, created_by
        FROM orders
        WHERE order_no = ? AND tenant_id = ?
        FOR UPDATE
    ");
    $orderStmt->execute([$orderNo, $tenantId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new Exception('Order not found.');
    if ($order['status'] === 'completed') throw new Exception('Order already paid.');

    // ---- Duplicate guard (allow for both pending and success) ----
    $chk = $pdo->prepare("
        SELECT id FROM payments 
        WHERE order_no = ? AND tenant_id = ? AND method = 'mpesa'
        LIMIT 1
    ");
    $chk->execute([$orderNo, $tenantId]);
    if ($chk->fetch()) throw new Exception('Payment already recorded for this order.');

    // ---- Attempt M-Pesa API verification (best-effort) ----
    // NOTE: We still record the payment as `success` regardless of API outcome,
    // because the cashier has physically seen the customer's M-Pesa confirmation.
    // The API check is only for adding metadata + flagging mismatches.
    $apiVerified    = false;
    $apiError       = null;
    $phoneNumber    = '';
    $transactionDate = '';
    $actualAmount   = $amount;

    try {
        require_once '../../inc/MpesaService.php';
        $mpesa  = new MpesaService($tenantId);
        $result = $mpesa->queryTransaction($mpesaCode);

        if (isset($result['ResultCode']) && (string)$result['ResultCode'] === '0') {
            $actualAmount    = (float)($result['Amount'] ?? $amount);
            $phoneNumber     = $result['PhoneNumber'] ?? '';
            $transactionDate = $result['TransactionDate'] ?? '';

            if (abs($actualAmount - $amount) > 1) {
                // Amount mismatch — this is a real problem, don't mark as success
                throw new Exception("Amount mismatch. Expected KES {$amount}, received KES {$actualAmount}");
            }
            $apiVerified = true;
        } else {
            // API says not found — likely a sandbox limitation or pending propagation
            $apiError = $result['ResultDesc'] ?? 'Transaction not yet visible in M-Pesa system';
            // ← we do NOT throw here; cashier saw the SMS, trust it
        }
    } catch (Exception $e) {
        // M-Pesa not configured, network error, or amount mismatch
        $apiError = $e->getMessage();

        // Special case: if the error was an actual amount mismatch, rethrow
        if (strpos($e->getMessage(), 'Amount mismatch') !== false) {
            throw $e;
        }
        // Otherwise swallow it — we trust the cashier
    }

    // ---- Determine final status ----
    // Policy: Cashier saw the SMS → success. API verification is a bonus.
    // If you prefer stricter policy, change this to:
    //   $finalStatus = $apiVerified ? 'success' : 'pending_verification';
    $finalStatus = 'success';

    // ---- Record M-Pesa transaction row ----
    $stmt = $pdo->prepare("
        INSERT INTO mpesa_transactions
          (tenant_id, order_no, transaction_type, amount, mpesa_receipt,
           phone_number, transaction_date, status, raw_response, created_at)
        VALUES (?, ?, 'manual_entry', ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $tenantId,
        $orderNo,
        $amount,
        $mpesaCode,
        $phoneNumber ?: null,
        $transactionDate ?: null,
        $apiVerified ? 'verified' : 'unverified',
        json_encode([
            'customer_name'  => $customerName,
            'api_verified'   => $apiVerified,
            'api_error'      => $apiError,
            'actual_amount'  => $actualAmount,
        ]),
    ]);

    // ---- Record payment ----
    $paymentStmt = $pdo->prepare("
        INSERT INTO payments
          (tenant_id, order_no, amount, cash_received, change_due, method,
           processed_by, reference, transaction_id, payment_status, created_at)
        VALUES (?, ?, ?, NULL, NULL, 'mpesa', ?, ?, ?, ?, NOW())
    ");
    $paymentStmt->execute([
        $tenantId,
        $orderNo,
        $amount,
        $userId,              // processed_by
        $mpesaCode,           // reference
        $mpesaCode,           // transaction_id
        $finalStatus,         // ← success
    ]);

    // ---- Mark order complete ----
    $upd = $pdo->prepare("
        UPDATE orders
        SET status = 'completed', paid_at = NOW()
        WHERE order_no = ? AND tenant_id = ?
    ");
    $upd->execute([$orderNo, $tenantId]);

    // ---- Deduct stock ----
    $itemsStmt = $pdo->prepare("
        SELECT product_id, SUM(quantity) AS total_qty
        FROM order_items
        WHERE order_id = ?
        GROUP BY product_id
    ");
    $itemsStmt->execute([$order['id']]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $productId = (int)$item['product_id'];
        $quantity  = (float)$item['total_qty'];
        if ($productId <= 0 || $quantity <= 0) continue;

        $stockStmt = $pdo->prepare("
            SELECT id, current_stock, stock_out
            FROM product_stocks
            WHERE tenant_id = ? AND location_id = ? AND product_id = ?
              AND deleted_at IS NULL
            FOR UPDATE
        ");
        $stockStmt->execute([$tenantId, $locationId, $productId]);
        $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);

        // Defensive: create row if missing
        if (!$stock) {
            $seed = $pdo->prepare("
                SELECT COALESCE(p.price, 0) AS price, COALESCE(p.cost, 0) AS cost
                FROM products p WHERE p.id = ? AND p.tenant_id = ? LIMIT 1
            ");
            $seed->execute([$productId, $tenantId]);
            $seedRow = $seed->fetch(PDO::FETCH_ASSOC);
            if (!$seedRow) throw new Exception("Product (ID {$productId}) not found.");

            $pdo->prepare("
                INSERT INTO product_stocks
                  (tenant_id, product_id, location_id,
                   opening_stock, stock_in, stock_out,
                   price, last_cost, created_by, updated_by, last_updated, updated_at)
                VALUES (?, ?, ?, 0, 0, 0, ?, ?, ?, ?, NOW(), NOW())
            ")->execute([
                $tenantId, $productId, $locationId,
                $seedRow['price'], $seedRow['cost'],
                $userId, $userId
            ]);

            $stockStmt->execute([$tenantId, $locationId, $productId]);
            $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);
        }

        $available = (float)$stock['current_stock'];
        if ($available < $quantity) {
            throw new Exception("Insufficient stock for product ID {$productId} at {$loc['name']}. Available: {$available}, needed: {$quantity}.");
        }

        $prevStock = $available;

        $pdo->prepare("
            UPDATE product_stocks
            SET stock_out = stock_out + :qty,
                updated_by = :uid,
                version = version + 1,
                last_updated = NOW(),
                updated_at = NOW()
            WHERE id = :sid
        ")->execute(['qty' => $quantity, 'uid' => $userId, 'sid' => $stock['id']]);

        $pdo->prepare("
            INSERT INTO stock_movements
              (tenant_id, product_id, location_id, movement_type, qty,
               previous_stock, new_stock, cost_per_unit,
               reference_type, reference_id, notes, created_by, created_at)
            VALUES
              (:tid, :pid, :lid, 'sale', :qty,
               :prev, :new, NULL,
               'order', :ref, :notes, :uid, NOW())
        ")->execute([
            'tid'   => $tenantId,
            'pid'   => $productId,
            'lid'   => $locationId,
            'qty'   => $quantity,
            'prev'  => $prevStock,
            'new'   => $prevStock - $quantity,
            'ref'   => $order['id'],
            'notes' => "Sale via M-Pesa manual ({$mpesaCode})",
            'uid'   => $userId,
        ]);
    }

    $pdo->commit();

    if (file_exists(__DIR__ . '/../../inc/cache.php')) {
        require_once __DIR__ . '/../../inc/cache.php';
        if (function_exists('cache_bump')) {
            cache_bump('stocks', $tenantId);
            cache_bump('products', $tenantId);
        }
        if (function_exists('cache_forget')) {
            cache_forget("tenant:{$tenantId}:dashboard_data");
        }
    }

    // ---- Response ----
    $message = $apiVerified
        ? 'Payment verified and completed.'
        : 'Payment recorded successfully.';
    if (!$apiVerified && $apiError) {
        $message .= ' (' . $apiError . ')';
    }

    echo json_encode([
        'success'             => true,
        'message'             => $message,
        'receipt_url'         => 'receipt.php?order_no=' . urlencode($orderNo),
        'verification_status' => $apiVerified ? 'verified' : 'unverified',
        'warning'             => $apiVerified ? null : $apiError,
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("verify-manual error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}