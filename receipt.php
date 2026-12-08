<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$order_no = trim($_GET['order_no'] ?? '');

if (empty($order_no)) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Invalid Order</h3><p>Order number is missing.</p></div>");
}

// 1. Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_no = ? LIMIT 1");
$stmt->execute([$order_no]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Receipt Not Found</h3><p>No order found matching #" . htmlspecialchars($order_no) . ".</p></div>");
}

// 2. Resolve Tenant / Company (Dynamic: Current Logged In Company or Order Tenant)
$tenant_id = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : (!empty($_SESSION['tenant_id']) ? (int)$_SESSION['tenant_id'] : 1);
$tenantStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tenantStmt->execute([$tenant_id]);
$tenant = $tenantStmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Company Name: Current logged in session company name takes precedence if matching/active, fallback to DB tenant
$company_name = !empty($_SESSION['tenant_name']) && (!empty($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] === $tenant_id)
    ? $_SESSION['tenant_name']
    : (!empty($tenant['name']) ? $tenant['name'] : (!empty($_SESSION['tenant_name']) ? $_SESSION['tenant_name'] : 'V-Commerce'));

$currency = !empty($tenant['currency_symbol']) 
    ? $tenant['currency_symbol'] 
    : (!empty($_SESSION['currency_symbol']) ? $_SESSION['currency_symbol'] : 'KSh');

// 3. Resolve Branch
$branch = null;
$branch_id = !empty($order['branch_id']) ? (int)$order['branch_id'] : (!empty($order['location_id']) ? (int)$order['location_id'] : null);
if ($branch_id) {
    $bStmt = $pdo->prepare("SELECT * FROM branches WHERE id = ? LIMIT 1");
    $bStmt->execute([$branch_id]);
    $branch = $bStmt->fetch(PDO::FETCH_ASSOC);
}
if (!$branch && !empty($tenant_id)) {
    $bStmt = $pdo->prepare("SELECT * FROM branches WHERE tenant_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
    $bStmt->execute([$tenant_id]);
    $branch = $bStmt->fetch(PDO::FETCH_ASSOC);
}

$branch_name = $branch['name'] ?? 'Main Branch';
$company_phone = !empty($branch['phone']) ? $branch['phone'] : (!empty($tenant['phone']) ? $tenant['phone'] : '');
$company_email = !empty($branch['email']) ? $branch['email'] : (!empty($tenant['email']) ? $tenant['email'] : '');
$company_address = !empty($branch['address']) ? $branch['address'] : (!empty($tenant['address']) ? $tenant['address'] : '');
$company_pin = !empty($tenant['tax_pin']) ? $tenant['tax_pin'] : '';

// 4. Resolve Cashier / Served By
$cashier = 'Cashier';
$cashier_id = !empty($order['user_id']) ? (int)$order['user_id'] : (!empty($order['created_by']) ? (int)$order['created_by'] : null);
if ($cashier_id) {
    $uStmt = $pdo->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([$cashier_id]);
    $uName = $uStmt->fetchColumn();
    if ($uName) $cashier = $uName;
} elseif (!empty($_SESSION['user_name'])) {
    $cashier = $_SESSION['user_name'];
}

// 5. Fetch Items
$itemsStmt = $pdo->prepare("
    SELECT oi.*, COALESCE(p.name, 'Custom Item') AS item_name, p.sku
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
    ORDER BY oi.id ASC
");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// 6. Fetch Payment Record
$payStmt = $pdo->prepare("SELECT * FROM payments WHERE order_no = ? ORDER BY id DESC LIMIT 1");
$payStmt->execute([$order_no]);
$payment = $payStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$payment_method = !empty($payment['method']) 
    ? $payment['method'] 
    : (!empty($order['payment_method']) ? $order['payment_method'] : 'Cash');

$cash_received = isset($payment['cash_received']) && (float)$payment['cash_received'] > 0 
    ? (float)$payment['cash_received'] 
    : null;

$change_due = isset($payment['change_due']) 
    ? (float)$payment['change_due'] 
    : null;

$payment_ref = !empty($payment['reference']) 
    ? $payment['reference'] 
    : (!empty($order['reference']) ? $order['reference'] : ($order['mpesa_receipt_number'] ?? ''));

$order_date = !empty($payment['created_at']) 
    ? $payment['created_at'] 
    : (!empty($order['paid_at']) ? $order['paid_at'] : $order['created_at']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?= htmlspecialchars($order_no) ?></title>
    <style>
        /* Base Screen Setup */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 16px;
            min-height: 100vh;
        }

        /* Screen Action Bar */
        .action-bar {
            width: 100%;
            max-width: 360px;
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }

        .btn {
            flex: 1;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-print {
            background: #176FB8;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(23, 111, 184, 0.25);
        }

        .btn-print:hover {
            background: #135a96;
            transform: translateY(-1px);
        }

        .btn-close {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-close:hover {
            background: #cbd5e1;
        }

        /* Thermal Receipt Paper Card */
        .receipt-card {
            width: 100%;
            max-width: 360px;
            background: #ffffff;
            padding: 24px 20px 28px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08), 0 1px 3px rgba(0, 0, 0, 0.05);
            font-family: 'Courier New', Courier, monospace, monospace;
            font-size: 12.5px;
            line-height: 1.45;
            color: #000000;
            position: relative;
        }

        /* Header */
        .receipt-header {
            text-align: center;
            margin-bottom: 14px;
        }

        .company-name {
            font-size: 18px;
            font-weight: 900;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 3px;
            color: #000000;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .branch-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 2px 8px;
            border-radius: 4px;
            background: #f1f5f9;
            color: #334155;
            margin-bottom: 6px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .company-meta {
            font-size: 11.5px;
            color: #333333;
            line-height: 1.35;
        }

        /* Dividers */
        .divider {
            border: none;
            border-top: 1px dashed #000000;
            margin: 10px 0;
            width: 100%;
        }

        .divider-double {
            border: none;
            border-top: 1px dashed #000000;
            border-bottom: 1px dashed #000000;
            height: 3px;
            margin: 10px 0;
        }

        /* Meta Rows */
        .meta-table {
            width: 100%;
            margin-bottom: 6px;
            font-size: 12px;
        }

        .meta-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .meta-table td.label {
            color: #444444;
            width: 35%;
        }

        .meta-table td.value {
            font-weight: bold;
            text-align: right;
            word-break: break-all;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }

        .items-table th {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 4px 0;
            border-bottom: 1px dashed #000000;
            text-align: left;
        }

        .items-table th.center { text-align: center; }
        .items-table th.right  { text-align: right; }

        .items-table td {
            padding: 6px 0;
            vertical-align: top;
            font-size: 12px;
        }

        .item-row {
            border-bottom: 1px dotted #cccccc;
        }

        .item-name {
            font-weight: bold;
            color: #000000;
            line-height: 1.25;
        }

        .item-sub {
            font-size: 11px;
            color: #555555;
            margin-top: 1px;
        }

        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        .fw-bold     { font-weight: bold; }

        /* Summary Calculations */
        .summary-table {
            width: 100%;
            margin: 6px 0;
            font-size: 12px;
        }

        .summary-table td {
            padding: 3px 0;
        }

        .summary-table .total-row td {
            font-size: 15px;
            font-weight: 900;
            padding-top: 8px;
            padding-bottom: 4px;
        }

        .total-amount {
            font-size: 16px;
            font-weight: 900;
        }

        /* Payment Details */
        .payment-box {
            background: #fafafa;
            border: 1px dashed #999999;
            border-radius: 6px;
            padding: 8px 10px;
            margin: 10px 0;
            font-size: 11.5px;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .payment-row:last-child {
            margin-bottom: 0;
        }

        .method-badge {
            font-weight: 800;
            text-transform: uppercase;
        }

        /* Footer */
        .receipt-footer {
            text-align: center;
            margin-top: 14px;
            padding-top: 6px;
        }

        .thank-you {
            font-weight: bold;
            font-size: 12.5px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .footer-note {
            font-size: 10.5px;
            color: #555555;
            line-height: 1.35;
            margin-bottom: 14px;
        }

        /* Barcode Simulation (Crisp SVG) */
        .barcode-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 12px 0 8px;
        }

        .barcode-bars {
            height: 38px;
            width: 210px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 2px;
            overflow: hidden;
        }

        .barcode-bars span {
            background: #000;
            display: inline-block;
            height: 100%;
        }

        .barcode-text {
            font-size: 11px;
            letter-spacing: 2px;
            font-weight: bold;
            margin-top: 3px;
        }

        /* Powered By Veen Africa */
        .powered-by-wrap {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px dotted #888888;
            text-align: center;
        }

        .powered-by-text {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 11px;
            color: #475569;
            letter-spacing: 0.3px;
        }

        .powered-by-text strong {
            color: #0f172a;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .powered-by-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Print Optimization */
        @media print {
            @page {
                margin: 2mm 3mm;
                size: auto;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block;
            }

            .action-bar {
                display: none !important;
            }

            .receipt-card {
                max-width: 100% !important;
                width: 100% !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 4px 6px !important;
                margin: 0 !important;
            }

            .payment-box {
                background: transparent !important;
                border: 1px dashed #000000 !important;
            }

            .branch-badge {
                background: transparent !important;
                border: 1px solid #000000 !important;
            }
        }
    </style>
</head>
<body onload="autoPrintReceipt()">

    <!-- Screen Controls (hidden on print) -->
    <div class="action-bar no-print">
        <button class="btn btn-print" onclick="window.print()">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Print Receipt
        </button>
        <button class="btn btn-close" onclick="closeReceipt()">
            ✕ Close
        </button>
    </div>

    <!-- Main Receipt Document -->
    <div class="receipt-card" id="receiptPrintArea">

        <!-- 1. Dynamic Header -->
        <div class="receipt-header">
            <h1 class="company-name"><?= htmlspecialchars($company_name) ?></h1>
            <div class="branch-badge"><?= htmlspecialchars($branch_name) ?></div>

            <div class="company-meta">
                <?php if (!empty($company_address)): ?>
                    <div><?= htmlspecialchars($company_address) ?></div>
                <?php endif; ?>
                <?php if (!empty($company_phone)): ?>
                    <div>Tel: <?= htmlspecialchars($company_phone) ?></div>
                <?php endif; ?>
                <?php if (!empty($company_email)): ?>
                    <div>Email: <?= htmlspecialchars($company_email) ?></div>
                <?php endif; ?>
                <?php if (!empty($company_pin)): ?>
                    <div>PIN: <?= htmlspecialchars($company_pin) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <hr class="divider-double">

        <!-- 2. Transaction Details -->
        <table class="meta-table">
            <tr>
                <td class="label">Receipt No:</td>
                <td class="value">#<?= htmlspecialchars($order_no) ?></td>
            </tr>
            <tr>
                <td class="label">Date & Time:</td>
                <td class="value"><?= date("d/m/Y H:i", strtotime($order_date)) ?></td>
            </tr>
            <tr>
                <td class="label">Served By:</td>
                <td class="value"><?= htmlspecialchars($cashier) ?></td>
            </tr>
            <?php if (!empty($order['name']) && $order['name'] !== 'Walk-in Customer'): ?>
            <tr>
                <td class="label">Customer:</td>
                <td class="value"><?= htmlspecialchars($order['name']) ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($order['phone'])): ?>
            <tr>
                <td class="label">Cust. Tel:</td>
                <td class="value"><?= htmlspecialchars($order['phone']) ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <hr class="divider">

        <!-- 3. Line Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 48%;">Item</th>
                    <th class="center" style="width: 14%;">Qty</th>
                    <th class="right" style="width: 18%;">Price</th>
                    <th class="right" style="width: 20%;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr class="item-row">
                    <td>
                        <div class="item-name"><?= htmlspecialchars($item['item_name']) ?></div>
                        <?php if (!empty($item['sku'])): ?>
                            <div class="item-sub"><?= htmlspecialchars($item['sku']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center fw-bold"><?= (int)$item['quantity'] ?></td>
                    <td class="text-right"><?= number_format((float)$item['price'], 2) ?></td>
                    <td class="text-right fw-bold"><?= number_format((float)$item['total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- 4. Financial Calculations -->
        <table class="summary-table">
            <tr>
                <td>Subtotal:</td>
                <td class="text-right"><?= $currency ?> <?= number_format((float)$order['subtotal'], 2) ?></td>
            </tr>

            <?php if (!empty($order['discount']) && (float)$order['discount'] > 0): ?>
            <tr>
                <td>Discount:</td>
                <td class="text-right">- <?= $currency ?> <?= number_format((float)$order['discount'], 2) ?></td>
            </tr>
            <?php endif; ?>

            <?php if (!empty($order['tax']) && (float)$order['tax'] > 0): ?>
            <tr>
                <td>Tax / VAT:</td>
                <td class="text-right">+ <?= $currency ?> <?= number_format((float)$order['tax'], 2) ?></td>
            </tr>
            <?php endif; ?>

            <tr>
                <td colspan="2"><hr class="divider" style="margin: 4px 0;"></td>
            </tr>

            <tr class="total-row">
                <td>GRAND TOTAL:</td>
                <td class="text-right total-amount"><?= $currency ?> <?= number_format((float)$order['total'], 2) ?></td>
            </tr>
        </table>

        <!-- 5. Payment Details Box -->
        <div class="payment-box">
            <div class="payment-row">
                <span>Payment Mode:</span>
                <span class="method-badge"><?= strtoupper(htmlspecialchars($payment_method)) ?></span>
            </div>

            <?php if (strtolower($payment_method) === 'cash' && $cash_received !== null): ?>
            <div class="payment-row">
                <span>Cash Tendered:</span>
                <span><?= $currency ?> <?= number_format($cash_received, 2) ?></span>
            </div>
            <div class="payment-row fw-bold">
                <span>Change Due:</span>
                <span><?= $currency ?> <?= number_format($change_due !== null ? $change_due : ($cash_received - (float)$order['total']), 2) ?></span>
            </div>
            <?php endif; ?>

            <?php if (!empty($payment_ref)): ?>
            <div class="payment-row">
                <span>Ref / Txn ID:</span>
                <span class="fw-bold"><?= htmlspecialchars($payment_ref) ?></span>
            </div>
            <?php endif; ?>

            <div class="payment-row">
                <span>Status:</span>
                <span class="fw-bold" style="color: #047857;">PAID</span>
            </div>
        </div>

        <!-- 6. Receipt Barcode -->
        <div class="barcode-wrap">
            <div class="barcode-bars" aria-hidden="true">
                <?php
                // Generate clean pseudo-barcode lines based on order string hash
                $codeStr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $order_no));
                $len = strlen($codeStr);
                for ($b = 0; $b < 38; $b++):
                    $char = ord($codeStr[$b % $len]);
                    $w = (($char + $b) % 3 === 0) ? 3 : ((($char + $b) % 2 === 0) ? 2 : 1);
                ?>
                    <span style="width: <?= $w ?>px;"></span>
                <?php endfor; ?>
            </div>
            <div class="barcode-text">*<?= htmlspecialchars($order_no) ?>*</div>
        </div>

        <!-- 7. Footer -->
        <div class="receipt-footer">
            <div class="thank-you">Thank you for your business!</div>
            <div class="footer-note">Goods once sold cannot be returned without original receipt.</div>

            <!-- Requested Branding -->
            <div class="powered-by-wrap">
                <div class="powered-by-text">
                    Powered by <strong>Veen Africa</strong>
                </div>
                <div class="powered-by-sub">
                    Enterprise Commerce &amp; POS Systems
                </div>
            </div>
        </div>

    </div>

    <script>
        function autoPrintReceipt() {
            // Auto trigger print only once if not embedded in a modal that manages printing
            try {
                if (window.self === window.top) {
                    window.print();
                }
            } catch (e) {}
        }

        function closeReceipt() {
            if (window.parent && window.parent !== window) {
                // If in iframe modal, trigger modal hide on parent
                try {
                    const parentModal = window.parent.document.getElementById('receiptModal');
                    if (parentModal) {
                        const modalInstance = window.parent.bootstrap.Modal.getInstance(parentModal);
                        if (modalInstance) {
                            modalInstance.hide();
                            return;
                        }
                    }
                } catch(e) {}
            }
            window.close();
        }
    </script>
</body>
</html>
