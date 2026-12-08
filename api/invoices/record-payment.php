<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/cache.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if (!$tenant_id || !$user_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

if (!hasPermission('edit_invoices')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied: Cannot record invoice payments.']);
    exit;
}

$invoice_id       = (int)($_POST['invoice_id'] ?? ($_GET['invoice_id'] ?? 0));
$amount           = (float)($_POST['amount'] ?? 0);
$payment_mode_raw = trim($_POST['payment_mode'] ?? 'cash');
$transaction_code = trim($_POST['transaction_code'] ?? '');
$payment_date     = trim($_POST['payment_date'] ?? '');
$notes            = trim($_POST['notes'] ?? '');
$cash_tendered    = isset($_POST['cash_tendered']) && $_POST['cash_tendered'] !== '' ? (float)$_POST['cash_tendered'] : null;

if ($invoice_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid invoice ID.']);
    exit;
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Payment amount must be greater than zero.']);
    exit;
}

// Mode normalization
$modeMap = [
    'mpesa'         => 'M-Pesa',
    'bank'          => 'Bank Transfer',
    'cash'          => 'Cash',
    'card'          => 'Credit/Debit Card',
    'cheque'        => 'Cheque',
    'other'         => 'Other'
];
$modeKey = strtolower($payment_mode_raw);
$payment_mode = $modeMap[$modeKey] ?? ucfirst($payment_mode_raw);

$paidAt = !empty($payment_date) ? date('Y-m-d H:i:s', strtotime($payment_date)) : date('Y-m-d H:i:s');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ? AND tenant_id = ? FOR UPDATE");
    $stmt->execute([$invoice_id, $tenant_id]);
    $inv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$inv) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
        exit;
    }

    $totalAmt     = (float)($inv['total_amount'] ?? 0);
    $currentPaid  = (float)($inv['amount_paid'] ?: ($inv['paid_amount'] ?? 0));
    $currentBal   = max(0, $totalAmt - $currentPaid);

    if ($currentBal <= 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'This invoice has already been fully paid.']);
        exit;
    }

    // Amount to apply to this invoice
    $payAmount = min($amount, $currentBal);
    $newPaid   = $currentPaid + $payAmount;
    $newBal    = max(0, $totalAmt - $newPaid);
    $newStatus = ($newBal <= 0.001) ? 'paid' : 'partial';

    $invNum = $inv['invoice_number'] ?: ('INV-' . str_pad($inv['id'], 5, '0', STR_PAD_LEFT));

    // Generate unique official Receipt Number
    $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $extraInfoArr = [
        'mode'             => $payment_mode,
        'transaction_code' => $transaction_code,
        'cash_tendered'    => $cash_tendered,
        'change_due'       => ($cash_tendered !== null && $cash_tendered > $payAmount) ? ($cash_tendered - $payAmount) : 0,
        'previous_balance' => $currentBal,
        'new_balance'      => $newBal
    ];
    $extraInfoJson = json_encode($extraInfoArr);

    // 1. Insert into invoice_payments with UUIDv4
    $paymentUuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));

    $insP = $pdo->prepare("
        INSERT INTO invoice_payments 
        (tenant_id, uuid, invoice_id, receipt_no, amount_paid, mode_of_payment, transaction_code, transaction_details, notes, extra_info, created_by, paid_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insP->execute([
        $tenant_id,
        $paymentUuid,
        $invoice_id,
        $receiptNo,
        $payAmount,
        $payment_mode,
        $transaction_code,
        $transaction_code ? "Tx Code: {$transaction_code}" : "Mode: {$payment_mode}",
        $notes,
        $extraInfoJson,
        $user_id,
        $paidAt
    ]);
    $paymentId = (int)$pdo->lastInsertId();

    // 2. Insert into payments table for universal payment registry
    try {
        $insGlobalP = $pdo->prepare("
            INSERT INTO payments 
            (tenant_id, invoice_id, amount, method, reference, transaction_id, payment_status, status, processed_by, paid_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'success', 'completed', ?, ?, NOW())
        ");
        $insGlobalP->execute([
            $tenant_id,
            $invoice_id,
            $payAmount,
            strtolower($modeKey),
            $receiptNo,
            $transaction_code ?: $receiptNo,
            $user_id,
            $paidAt
        ]);
    } catch (Exception $e) {
        // Non-blocking if table structure differs
        error_log("Global payments insert notice: " . $e->getMessage());
    }

    // 3. Update invoice record
    $updInv = $pdo->prepare("
        UPDATE invoices 
        SET status = ?, 
            paid_amount = ?, 
            amount_paid = ?, 
            amount_due = ?, 
            remaining_balance = ?, 
            mode_of_payment = ?, 
            transaction_details = ?,
            updated_at = NOW()
        WHERE id = ? AND tenant_id = ?
    ");
    $updInv->execute([
        $newStatus,
        $newPaid,
        $newPaid,
        $newBal,
        $newBal,
        $payment_mode,
        $transaction_code ?: $payment_mode,
        $invoice_id,
        $tenant_id
    ]);

    // 4. Post to General Ledger (transactions table)
    try {
        $catStmt = $pdo->prepare("SELECT id FROM transaction_categories WHERE name = 'Invoice Payments' AND tenant_id = ? LIMIT 1");
        $catStmt->execute([$tenant_id]);
        $cat_id = $catStmt->fetchColumn();
        if (!$cat_id) {
            $insC = $pdo->prepare("INSERT INTO transaction_categories (tenant_id, name, type, description, status) VALUES (?, 'Invoice Payments', 'credit', 'Payments received from client invoices', 'active')");
            $insC->execute([$tenant_id]);
            $cat_id = (int)$pdo->lastInsertId();
        }

        $tx = $pdo->prepare("
            INSERT INTO transactions (tenant_id, category_id, reference_no, description, credit, debit, payment_method, mode_of_payment, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, NOW())
        ");
        $txDesc = "Invoice Payment: {$invNum}" . ($transaction_code ? " [{$transaction_code}]" : "");
        $tx->execute([
            $tenant_id,
            $cat_id,
            $receiptNo,
            $txDesc,
            $payAmount,
            $payment_mode,
            $payment_mode,
            $user_id
        ]);
    } catch (Exception $e) {
        error_log("GL transaction record notice: " . $e->getMessage());
    }

    // 5. Update Customer's current_balance and total_spent
    if (!empty($inv['customer_id'])) {
        try {
            $custStmt = $pdo->prepare("
                UPDATE customers c
                SET current_balance = (
                    SELECT COALESCE(SUM(total_amount - paid_amount), 0)
                    FROM invoices
                    WHERE customer_id = c.id AND is_deleted = 0 AND status != 'cancelled'
                ),
                total_spent = (
                    SELECT COALESCE(SUM(paid_amount), 0)
                    FROM invoices
                    WHERE customer_id = c.id AND is_deleted = 0
                )
                WHERE c.id = ? AND c.tenant_id = ?
            ");
            $custStmt->execute([$inv['customer_id'], $tenant_id]);
        } catch (Exception $e) {
            error_log("Customer balance sync notice: " . $e->getMessage());
        }
    }

    $pdo->commit();

    if (function_exists('cache_forget')) {
        cache_forget("tenant:{$tenant_id}:dashboard_data");
    }

    $currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($tenant_id) : ['code' => 'KES', 'symbol' => 'KSh'];
    $activeCurrency = !empty($inv['currency_code']) ? $inv['currency_code'] : $currInfo['code'];
    $formattedPaid = number_format($payAmount, 2);

    echo json_encode([
        'success'           => true,
        'message'           => "Payment of {$activeCurrency} {$formattedPaid} recorded successfully via {$payment_mode}!",
        'payment_id'        => $paymentId,
        'uuid'              => $paymentUuid,
        'receipt_no'        => $receiptNo,
        'invoice_id'        => $invoice_id,
        'status'            => $newStatus,
        'is_full'           => ($newBal <= 0.001),
        'amount_paid'       => $payAmount,
        'total_paid'        => $newPaid,
        'remaining_balance' => $newBal,
        'receipt_url'       => "receipt/{$paymentUuid}"
    ]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Record payment exception: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to record payment: ' . $e->getMessage()]);
    exit;
}
