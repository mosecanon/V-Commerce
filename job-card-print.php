<?php
/**
 * V-Commerce - Printable Job Card Ticket & 80mm Intake Tag
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$jobParam = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$tenant_id = (int)($_SESSION['tenant_id'] ?? 1);

if (empty($jobParam)) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Job Not Found</h3><p>Missing Job Card Identifier.</p></div>");
}

// Fetch Job Card by UUID or numeric ID
$whereClause = is_numeric($jobParam) ? "j.id = ?" : "j.uuid = ?";
$jStmt = $pdo->prepare("
    SELECT j.*, 
           c.name as customer_name, c.phone as customer_phone, c.email as customer_email, c.address as customer_address,
           u.name as technician_name,
           cb.name as creator_name
    FROM job_cards j
    LEFT JOIN customers c ON j.customer_id = c.id
    LEFT JOIN users u ON j.assigned_to = u.id
    LEFT JOIN users cb ON j.created_by = cb.id
    WHERE {$whereClause} AND j.tenant_id = ?
");
$jStmt->execute([$jobParam, $tenant_id]);
$job = $jStmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Job Card Not Found</h3></div>");
}

$jobId = (int)$job['id'];

// Fetch Items
$itStmt = $pdo->prepare("SELECT * FROM job_card_items WHERE job_card_id = ? ORDER BY id ASC");
$itStmt->execute([$jobId]);
$items = $itStmt->fetchAll(PDO::FETCH_ASSOC);

// Resolve Tenant & Branch info
$tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$tenant_id]);
$tenant = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$company_name    = $tenant['name'] ?? ($_SESSION['company_name'] ?? 'V-Commerce Service Center');
$company_phone   = $tenant['phone'] ?? '';
$company_email   = $tenant['email'] ?? '';
$company_address = $tenant['address'] ?? '';
$currency        = $tenant['currency_symbol'] ?? 'KES';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Ticket #<?= htmlspecialchars($job['job_number']) ?> - <?= htmlspecialchars($company_name) ?></title>
    <!-- Tabler Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 20px;
        }
        .no-print {
            max-width: 380px;
            margin: 0 auto 15px auto;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #176FB8;
            color: #ffffff;
            border-color: #176FB8;
        }
        .btn-primary:hover {
            background: #12558f;
        }

        /* 80mm Thermal Receipt Layout */
        .ticket-container {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            padding: 12px 14px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            border-bottom: 1px dashed #94a3b8;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .header h2 {
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .header p {
            font-size: 10.5px;
            color: #475569;
        }

        .barcode-box {
            text-align: center;
            margin: 8px 0;
            padding: 6px 0;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        .barcode-text {
            font-family: monospace;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 2px;
        }
        .barcode-bars {
            height: 36px;
            margin: 4px auto;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 2px;
        }
        .barcode-bars span {
            background: #000;
            height: 100%;
        }

        .section-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin: 6px 0 2px 0;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }

        .kv-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 2px;
        }
        .kv-row .k {
            color: #64748b;
        }
        .kv-row .v {
            font-weight: 600;
            text-align: right;
            max-width: 60%;
        }

        .item-box {
            background: #f1f5f9;
            border-radius: 4px;
            padding: 6px 8px;
            margin: 6px 0;
        }
        .item-name {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
        }
        .item-tag {
            font-size: 10px;
            font-weight: 600;
            color: #176FB8;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
            font-size: 11px;
        }
        table.items-table th {
            text-align: left;
            border-bottom: 1px dashed #94a3b8;
            padding: 3px 0;
            font-size: 10px;
            color: #64748b;
        }
        table.items-table td {
            padding: 3px 0;
        }

        .totals-box {
            border-top: 1px dashed #94a3b8;
            padding-top: 6px;
            margin-top: 6px;
        }
        .grand-total {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
        }
        .deposit-row {
            color: #16a34a;
            font-weight: 700;
        }
        .balance-row {
            color: #dc2626;
            font-weight: 800;
            font-size: 12px;
        }

        .footer {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #94a3b8;
            text-align: center;
            font-size: 9.5px;
            color: #64748b;
            line-height: 1.3;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .ticket-container {
                box-shadow: none;
                padding: 4px 6px;
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">
            <i class="ti ti-printer"></i> Print Ticket
        </button>
        <a href="<?= url('job-cards') ?>" class="btn">
            <i class="ti ti-arrow-left"></i> Back to Jobs
        </a>
    </div>

    <div class="ticket-container">
        <!-- Header -->
        <div class="header">
            <h2><?= htmlspecialchars($company_name) ?></h2>
            <?php if (!empty($company_address)): ?>
                <p><?= htmlspecialchars($company_address) ?></p>
            <?php endif; ?>
            <?php if (!empty($company_phone)): ?>
                <p>Tel: <?= htmlspecialchars($company_phone) ?></p>
            <?php endif; ?>
            <p style="font-weight: 700; color: #176FB8; margin-top: 2px;">SERVICE WORK ORDER &amp; CLAIM TICKET</p>
        </div>

        <!-- Barcode Block -->
        <div class="barcode-box">
            <div class="barcode-text"><?= htmlspecialchars($job['job_number']) ?></div>
            <!-- Visual barcode pattern representation -->
            <div class="barcode-bars">
                <span style="width: 2px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 3px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 1px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 4px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 2px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 3px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 1px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 2px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 4px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 2px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 3px;"></span><span style="width: 1px; background: transparent;"></span>
                <span style="width: 1px;"></span><span style="width: 2px; background: transparent;"></span>
                <span style="width: 3px;"></span>
            </div>
            <div style="font-size: 9px; color: #64748b;">Intake: <?= date('d M Y, h:i A', strtotime($job['created_at'])) ?></div>
        </div>

        <!-- Customer Info -->
        <div class="section-title">Customer</div>
        <div class="kv-row">
            <span class="k">Name:</span>
            <span class="v"><?= htmlspecialchars($job['customer_name'] ?? 'Walk-in') ?></span>
        </div>
        <?php if (!empty($job['customer_phone'])): ?>
        <div class="kv-row">
            <span class="k">Phone:</span>
            <span class="v"><?= htmlspecialchars($job['customer_phone']) ?></span>
        </div>
        <?php endif; ?>

        <!-- Item / Asset Info -->
        <div class="section-title">Item Intake Details</div>
        <div class="item-box">
            <div class="item-name"><?= htmlspecialchars($job['item_name']) ?></div>
            <?php if (!empty($job['item_identifier'])): ?>
                <div class="item-tag">TAG / SN: <?= htmlspecialchars($job['item_identifier']) ?></div>
            <?php endif; ?>
            <?php if (!empty($job['brand_model']) || !empty($job['color'])): ?>
                <div style="font-size: 10px; color: #475569;">
                    <?= htmlspecialchars(trim(($job['brand_model'] ?? '') . ' ' . ($job['color'] ?? ''))) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($job['intake_condition'])): ?>
        <div class="kv-row">
            <span class="k">Condition:</span>
            <span class="v" style="font-size: 10px; color: #475569;"><?= htmlspecialchars($job['intake_condition']) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($job['special_instructions'])): ?>
        <div class="kv-row">
            <span class="k">Instructions:</span>
            <span class="v" style="font-size: 10px; color: #475569;"><?= htmlspecialchars($job['special_instructions']) ?></span>
        </div>
        <?php endif; ?>

        <div class="kv-row" style="margin-top: 3px;">
            <span class="k">Promised Delivery:</span>
            <span class="v" style="color: #176FB8; font-weight: 700;">
                <?= !empty($job['promised_date']) ? date('d M Y, H:i', strtotime($job['promised_date'])) : 'Standard' ?>
            </span>
        </div>

        <!-- Line Items -->
        <div class="section-title">Services &amp; Charges</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th style="text-align: center; width: 30px;">Qty</th>
                    <th style="text-align: right; width: 65px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                <tr>
                    <td colspan="3" style="text-align: center; color: #94a3b8;">General Service</td>
                </tr>
                <?php else: foreach ($items as $it): ?>
                <tr>
                    <td><?= htmlspecialchars($it['name']) ?></td>
                    <td style="text-align: center;"><?= (float)$it['quantity'] ?></td>
                    <td style="text-align: right; font-weight: 600;"><?= number_format($it['subtotal'], 2) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- Totals & Balances -->
        <div class="totals-box">
            <div class="kv-row grand-total">
                <span>Grand Total:</span>
                <span><?= $currency ?> <?= number_format($job['grand_total'], 2) ?></span>
            </div>
            <div class="kv-row deposit-row">
                <span>Deposit Paid:</span>
                <span><?= $currency ?> <?= number_format($job['deposit_paid'], 2) ?></span>
            </div>
            <div class="kv-row balance-row">
                <span>Balance Due:</span>
                <span><?= $currency ?> <?= number_format($job['balance_due'], 2) ?></span>
            </div>
        </div>

        <!-- Footer & Disclaimer -->
        <div class="footer">
            <p><strong>Notice &amp; Terms:</strong></p>
            <p>Please present this claim ticket upon collection. Items left uncollected after 30 days of completion notification will incur storage charges or be disposed of to recover costs.</p>
            <p style="margin-top: 5px; font-weight: 600;">Thank you for trusting <?= htmlspecialchars($company_name) ?>!</p>
        </div>
    </div>

</body>
</html>
