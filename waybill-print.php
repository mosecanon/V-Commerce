<?php
/**
 * V-Commerce - Printable Consignment Note & 4x6 Thermal Shipping Label
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$param = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$tenant_id = (int)($_SESSION['tenant_id'] ?? 1);

if (empty($param)) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Waybill Not Found</h3><p>Missing Consignment Identifier.</p></div>");
}

$whereClause = is_numeric($param) ? "s.id = ?" : "(s.uuid = ? OR s.waybill_number = ?)";
$params = is_numeric($param) ? [(int)$param, $tenant_id] : [$param, $param, $tenant_id];

$sStmt = $pdo->prepare("
    SELECT s.*, 
           oz.name as origin_zone_name, dz.name as dest_zone_name,
           ob.name as origin_branch_name, ob.address as origin_branch_address, ob.phone as origin_branch_phone,
           db.name as dest_branch_name, db.address as dest_branch_address, db.phone as dest_branch_phone,
           u.name as creator_name
    FROM logistics_shipments s
    LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
    LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
    LEFT JOIN branches ob ON s.origin_branch_id = ob.id
    LEFT JOIN branches db ON s.dest_branch_id = db.id
    LEFT JOIN users u ON s.created_by = u.id
    WHERE {$whereClause} AND s.tenant_id = ?
    LIMIT 1
");
$sStmt->execute($params);
$shipment = $sStmt->fetch(PDO::FETCH_ASSOC);

if (!$shipment) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Consignment Not Found</h3></div>");
}

// Tenant profile
$tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$tenant_id]);
$tenant = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$company_name    = $tenant['name'] ?? 'V-Commerce Logistics & Freight';
$company_phone   = $tenant['phone'] ?? '+254 700 000000';
$company_email   = $tenant['email'] ?? 'logistics@v-commerce.veen.africa';
$company_address = $tenant['address'] ?? 'Headquarters Depot';

$mode = trim($_GET['mode'] ?? 'a4'); // 'a4' or 'thermal'
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waybill <?= htmlspecialchars($shipment['waybill_number']) ?> - <?= htmlspecialchars($company_name) ?></title>
    <!-- JsBarcode for scannable Code128 -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #111; background: #f3f4f6; }
        
        .no-print {
            background: #fff;
            padding: 12px 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
        }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-outline { background: #fff; border-color: #d1d5db; color: #374151; }
        .btn-group { display: flex; gap: 8px; }

        /* A4 Layout Styles */
        .page-a4 {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #fff;
            padding: 15mm;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .consignment-copy {
            border: 1.5px solid #1e293b;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
            position: relative;
        }
        .copy-tag {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .barcode-render {
            max-width: 100%;
            height: auto;
        }

        .header-table { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        
        .grid-addresses {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 12px;
            overflow: hidden;
        }
        .addr-box { padding: 10px 12px; font-size: 12px; line-height: 1.4; }
        .addr-box:first-child { border-right: 1px solid #e2e8f0; background: #f8fafc; }
        .addr-title { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 4px; }
        
        .metrics-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 12px;
        }
        .metrics-table th { background: #f1f5f9; text-align: left; padding: 6px 8px; border: 1px solid #cbd5e1; font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .metrics-table td { padding: 6px 8px; border: 1px solid #cbd5e1; }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 15px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
            font-size: 11px;
        }
        .sig-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px;
            height: 60px;
            margin-top: 4px;
        }

        /* 4x6 Thermal Label Styles */
        .page-thermal {
            display: <?= $mode === 'thermal' ? 'block' : 'none' ?>;
            width: 100mm;
            min-height: 150mm;
            margin: 20px auto;
            background: #fff;
            padding: 8mm;
            border: 2px solid #000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            font-size: 12px;
        }
        .thermal-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 8px; }
        .thermal-routing { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding: 6px 0; margin-bottom: 8px; font-size: 14px; font-weight: 800; gap: 6px; }
        .thermal-barcode { text-align: center; margin: 8px 0; width: 100%; overflow: hidden; }
        .thermal-barcode svg { max-width: 100%; height: auto; display: block; margin: 0 auto; }
        .thermal-cod { border: 2px solid #000; background: #000; color: #fff; padding: 6px; text-align: center; font-size: 14px; font-weight: 800; margin: 8px 0; }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .page-a4 {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
            .page-thermal {
                width: 100% !important;
                margin: 0 !important;
                padding: 4mm !important;
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<!-- Control Bar -->
<div class="no-print">
    <div>
        <a href="<?= url('shipments') ?>" class="btn btn-outline">&larr; Back to Consignments</a>
        <span style="margin-left: 12px; font-weight: 600; font-size: 14px;">Waybill: <?= htmlspecialchars($shipment['waybill_number']) ?></span>
    </div>
    <div class="btn-group">
        <button class="btn <?= $mode === 'a4' ? 'btn-primary' : 'btn-outline' ?>" onclick="switchMode('a4')">Standard A4 Note</button>
        <button class="btn <?= $mode === 'thermal' ? 'btn-primary' : 'btn-outline' ?>" onclick="switchMode('thermal')">4&times;6 Thermal Label</button>
        <button class="btn btn-primary" onclick="window.print()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg> Print Now</button>
    </div>
</div>

<!-- ======================================================== -->
<!-- 1. STANDARD A4 CONSIGNMENT NOTE (MULTI-PART)             -->
<!-- ======================================================== -->
<div class="page-a4" id="viewA4" style="display: <?= $mode === 'a4' ? 'block' : 'none' ?>;">

    <?php 
    // Render 2 copies: Copy 1 (Carrier/POD copy), Copy 2 (Shipper copy)
    $copies = ['CARRIER / PROOF OF DELIVERY COPY', 'SHIPPER / CUSTOMER COPY'];
    foreach ($copies as $copyName): 
    ?>
    <div class="consignment-copy">
        <!-- Header Table -->
        <table class="header-table">
            <tr>
                <td style="width: 55%;">
                    <h2 style="font-size: 18px; font-weight: 800; color: #0284c7; text-transform: uppercase;"><?= htmlspecialchars($company_name) ?></h2>
                    <div style="font-size: 11px; color: #475569; margin-top: 2px;">
                        <?= htmlspecialchars($company_address) ?> &bull; Tel: <?= htmlspecialchars($company_phone) ?><br>
                        Email: <?= htmlspecialchars($company_email) ?>
                    </div>
                </td>
                <td style="width: 45%; text-align: right;">
                    <div class="copy-tag"><?= $copyName ?></div>
                    <div style="font-size: 18px; font-weight: 800; letter-spacing: 1px; color: #0f172a; line-height: 1.2;"><?= htmlspecialchars($shipment['waybill_number']) ?></div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Date: <?= date('d M Y H:i', strtotime($shipment['created_at'])) ?></div>
                    <svg class="barcode-render" jsbarcode-value="<?= htmlspecialchars($shipment['waybill_number']) ?>" jsbarcode-height="32" jsbarcode-width="1.4" jsbarcode-margin="0" jsbarcode-fontSize="10" jsbarcode-displayValue="false" style="margin-top: 6px;"></svg>
                </td>
            </tr>
        </table>

        <!-- Shipper & Consignee Grid -->
        <div class="grid-addresses">
            <div class="addr-box">
                <div class="addr-title">Shipper / Sender</div>
                <div style="font-weight: 700; font-size: 13px;"><?= htmlspecialchars($shipment['sender_name']) ?></div>
                <div>Phone: <strong><?= htmlspecialchars($shipment['sender_phone']) ?></strong></div>
                <div>Address: <?= htmlspecialchars($shipment['sender_address'] ?: $shipment['sender_city']) ?></div>
                <div style="margin-top: 3px; font-size: 11px; color: #475569;">Origin Hub: <?= htmlspecialchars($shipment['origin_branch_name'] ?: 'Central Hub') ?></div>
            </div>
            <div class="addr-box">
                <div class="addr-title">Consignee / Destination</div>
                <div style="font-weight: 700; font-size: 13px;"><?= htmlspecialchars($shipment['receiver_name']) ?></div>
                <div>Phone: <strong><?= htmlspecialchars($shipment['receiver_phone']) ?></strong></div>
                <div>Delivery Address: <?= htmlspecialchars($shipment['receiver_address'] ?: $shipment['receiver_city']) ?></div>
                <div style="margin-top: 3px; font-size: 11px; color: #475569;">Destination City: <strong><?= htmlspecialchars($shipment['receiver_city']) ?></strong> (<?= htmlspecialchars($shipment['dest_zone_name'] ?: 'Local') ?>)</div>
            </div>
        </div>

        <!-- Metrics & Financials Table -->
        <table class="metrics-table">
            <thead>
                <tr>
                    <th>Service Speed</th>
                    <th>Pkg Type</th>
                    <th>Pieces</th>
                    <th>Actual Wt</th>
                    <th>Chargeable Wt</th>
                    <th>Payment Mode</th>
                    <th style="text-align: right;">Total Charges</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?= strtoupper($shipment['service_type']) ?></strong></td>
                    <td><?= ucfirst($shipment['package_type']) ?></td>
                    <td><?= (int)$shipment['piece_count'] ?></td>
                    <td><?= number_format((float)$shipment['actual_weight_kg'], 1) ?> KG</td>
                    <td><strong><?= number_format((float)$shipment['chargeable_weight_kg'], 1) ?> KG</strong></td>
                    <td>
                        <?php if ($shipment['payment_mode'] === 'cod'): ?>
                            <span style="color: #dc2626; font-weight: 700;">COD: KES <?= number_format((float)$shipment['cod_amount'], 2) ?></span>
                        <?php else: ?>
                            <?= strtoupper($shipment['payment_mode']) ?> (<?= strtoupper($shipment['payment_status']) ?>)
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right; font-weight: 800; font-size: 13px;">
                        KES <?= number_format((float)$shipment['total_charges'], 2) ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($shipment['special_instructions']) || !empty($shipment['item_description'])): ?>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 6px 10px; border-radius: 4px; font-size: 11px; margin-bottom: 10px;">
            <?php if (!empty($shipment['item_description'])): ?>
                <strong>Contents:</strong> <?= htmlspecialchars($shipment['item_description']) ?> &bull; 
            <?php endif; ?>
            <strong>Instructions:</strong> <?= htmlspecialchars($shipment['special_instructions'] ?: 'Standard carriage handling') ?>
        </div>
        <?php endif; ?>

        <!-- Footer & Signatures -->
        <div class="footer-grid">
            <div>
                <div style="font-weight: 700; text-transform: uppercase; font-size: 10px; color: #64748b;">Terms of Carriage:</div>
                <p style="font-size: 9.5px; color: #64748b; line-height: 1.3; margin-top: 2px;">
                    Received in good order and condition unless otherwise stated. Carrier maximum liability limited to standard tariff terms. Consignee signature acknowledges safe receipt of goods intact.
                </p>
                <div style="margin-top: 8px; font-size: 10px; color: #475569;">
                    Staff Handler: <?= htmlspecialchars($shipment['creator_name'] ?: 'Dispatch Desk') ?> &bull; Tracking: <?= htmlspecialchars($shipment['waybill_number']) ?>
                </div>
            </div>
            <div>
                <div style="font-weight: 700; text-transform: uppercase; font-size: 10px; color: #64748b;">Consignee Acknowledgment &amp; Signature:</div>
                <div class="sig-box">
                    <span style="font-size: 9px; color: #94a3b8;">Sign &amp; Date: ________________________</span>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

</div>

<!-- ======================================================== -->
<!-- 2. 4x6 THERMAL LABEL LAYOUT                              -->
<!-- ======================================================== -->
<div class="page-thermal" id="viewThermal" style="display: <?= $mode === 'thermal' ? 'block' : 'none' ?>;">
    <div class="thermal-header">
        <div style="font-size: 16px; font-weight: 900; letter-spacing: 1px;"><?= htmlspecialchars($company_name) ?></div>
        <div style="font-size: 11px;"><?= strtoupper($shipment['service_type']) ?> FREIGHT CARGO</div>
    </div>

    <div class="thermal-routing">
        <div>ORIGIN: <?= htmlspecialchars($shipment['origin_branch_name'] ?: 'HUB') ?></div>
        <div>&rarr;</div>
        <div>DEST: <?= strtoupper($shipment['receiver_city']) ?></div>
    </div>

    <div class="thermal-barcode">
        <svg class="barcode-render" jsbarcode-value="<?= htmlspecialchars($shipment['waybill_number']) ?>" jsbarcode-height="50" jsbarcode-width="1.5" jsbarcode-margin="4" jsbarcode-fontSize="13"></svg>
    </div>

    <!-- Shipper / Receiver -->
    <div style="border: 1px solid #000; padding: 6px; margin-bottom: 6px; font-size: 11px;">
        <div style="font-weight: 700; color: #555; font-size: 9px;">SHIP TO:</div>
        <div style="font-size: 14px; font-weight: 800;"><?= htmlspecialchars($shipment['receiver_name']) ?></div>
        <div style="font-size: 13px; font-weight: 700;"><?= htmlspecialchars($shipment['receiver_phone']) ?></div>
        <div><?= htmlspecialchars($shipment['receiver_address'] ?: $shipment['receiver_city']) ?></div>
    </div>

    <div style="border: 1px solid #000; padding: 6px; margin-bottom: 6px; font-size: 10px;">
        <div style="font-weight: 700; color: #555; font-size: 9px;">FROM:</div>
        <div style="font-weight: 700;"><?= htmlspecialchars($shipment['sender_name']) ?> (<?= htmlspecialchars($shipment['sender_phone']) ?>)</div>
        <div><?= htmlspecialchars($shipment['sender_address'] ?: $shipment['sender_city']) ?></div>
    </div>

    <!-- COD Banner if applicable -->
    <?php if ($shipment['payment_mode'] === 'cod' && (float)$shipment['cod_amount'] > 0): ?>
    <div class="thermal-cod">
        COLLECT ON DELIVERY (COD):<br>
        KES <?= number_format((float)$shipment['cod_amount'], 2) ?>
    </div>
    <?php endif; ?>

    <!-- Weight & Pieces Summary -->
    <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 6px; border-top: 1px solid #000; padding-top: 4px;">
        <tr>
            <td><strong>Pieces:</strong> <?= (int)$shipment['piece_count'] ?></td>
            <td style="text-align: center;"><strong>Weight:</strong> <?= number_format((float)$shipment['chargeable_weight_kg'], 1) ?> KG</td>
            <td style="text-align: right;"><strong>Mode:</strong> <?= strtoupper($shipment['payment_mode']) ?></td>
        </tr>
    </table>

    <div style="text-align: center; font-size: 9px; margin-top: 8px; color: #333;">
        Scan to track at v-commerce.veen.africa &bull; Date: <?= date('Y-m-d H:i') ?>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    JsBarcode(".barcode-render").init();
});

function switchMode(m) {
    if (m === 'thermal') {
        document.getElementById('viewA4').style.display = 'none';
        document.getElementById('viewThermal').style.display = 'block';
    } else {
        document.getElementById('viewA4').style.display = 'block';
        document.getElementById('viewThermal').style.display = 'none';
    }
}
</script>
</body>
</html>
