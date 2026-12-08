<?php
/**
 * V-Commerce - Official Highway Cargo Manifest & Driver Handover Sheet
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$param = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$tenant_id = (int)($_SESSION['tenant_id'] ?? 1);

if (empty($param)) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Manifest Not Found</h3><p>Missing Trip Identifier.</p></div>");
}

$where = is_numeric($param) ? "t.id = ?" : "(t.uuid = ? OR t.trip_number = ?)";
$params = is_numeric($param) ? [(int)$param, $tenant_id] : [$param, $param, $tenant_id];

$tStmt = $pdo->prepare("
    SELECT t.*, 
           v.plate_number, v.vehicle_type, v.make_model as vehicle_model, v.max_payload_kg,
           d.name as driver_name, d.phone as driver_phone, d.license_number, d.national_id as driver_id_no,
           u.name as creator_name
    FROM logistics_trips t
    LEFT JOIN logistics_vehicles v ON t.vehicle_id = v.id
    LEFT JOIN logistics_drivers d ON t.driver_id = d.id
    LEFT JOIN users u ON t.created_by = u.id
    WHERE {$where} AND t.tenant_id = ?
    LIMIT 1
");
$tStmt->execute($params);
$trip = $tStmt->fetch(PDO::FETCH_ASSOC);

if (!$trip) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Trip Manifest Not Found</h3></div>");
}

// Fetch manifested shipments
$sStmt = $pdo->prepare("
    SELECT s.*, ts.loaded_at, ts.status as trip_shipment_status
    FROM logistics_trip_shipments ts
    JOIN logistics_shipments s ON ts.shipment_id = s.id
    WHERE ts.trip_id = ?
    ORDER BY s.id ASC
");
$sStmt->execute([(int)$trip['id']]);
$shipments = $sStmt->fetchAll(PDO::FETCH_ASSOC);

// Company Info
$tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$tenant_id]);
$tenant = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$company_name    = $tenant['name'] ?? 'V-Commerce Logistics & Freight';
$company_phone   = $tenant['phone'] ?? '+254 700 000000';
$company_email   = $tenant['email'] ?? 'operations@v-commerce.veen.africa';
$company_address = $tenant['address'] ?? 'Headquarters Logistics Hub';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargo Manifest <?= htmlspecialchars($trip['trip_number']) ?> - <?= htmlspecialchars($company_name) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #0f172a; background: #f8fafc; font-size: 12px; }
        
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

        .manifest-paper {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #fff;
            padding: 15mm;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .header-table { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 15px; }
        .header-table td { vertical-align: top; }

        .trip-meta-box {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            gap: 10px;
            background: #f8fafc;
            margin-bottom: 15px;
            font-size: 11px;
            line-height: 1.5;
        }

        .manifest-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 20px;
        }
        .manifest-table th {
            background: #f1f5f9;
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            text-align: left;
            text-transform: uppercase;
            font-weight: 700;
            font-size: 10px;
        }
        .manifest-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            border-top: 1px solid #94a3b8;
            padding-top: 15px;
            margin-top: 25px;
            font-size: 10.5px;
        }
        .sig-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            height: 70px;
            margin-top: 5px;
            padding: 6px;
            background: #fafafa;
        }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .manifest-paper {
                width: 100% !important;
                margin: 0 !important;
                padding: 5mm !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <div>
        <a href="<?= url('logistics-trips') ?>" class="btn btn-outline">&larr; Back to Trips</a>
        <span style="margin-left: 12px; font-weight: 600; font-size: 14px;">Manifest: <?= htmlspecialchars($trip['trip_number']) ?></span>
    </div>
    <div>
        <button class="btn btn-primary" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Highway Manifest
        </button>
    </div>
</div>

<div class="manifest-paper">
    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <h1 style="font-size: 20px; font-weight: 900; color: #0284c7; text-transform: uppercase;"><?= htmlspecialchars($company_name) ?></h1>
                <div style="font-size: 13px; font-weight: 800; text-transform: uppercase; margin-top: 2px;">OFFICIAL CARGO LINE-HAUL MANIFEST</div>
                <div style="color: #64748b; font-size: 10.5px; margin-top: 2px;">
                    <?= htmlspecialchars($company_address) ?> &bull; Tel: <?= htmlspecialchars($company_phone) ?>
                </div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div style="font-size: 20px; font-weight: 900; letter-spacing: 1px; color: #0f172a;"><?= htmlspecialchars($trip['trip_number']) ?></div>
                <div style="color: #64748b; font-size: 11px;">Status: <strong><?= strtoupper($trip['status']) ?></strong> &bull; <?= date('d M Y H:i', strtotime($trip['created_at'])) ?></div>
                <svg class="barcode-render" jsbarcode-value="<?= $trip['trip_number'] ?>" jsbarcode-height="35" jsbarcode-width="1.5" jsbarcode-fontSize="10" jsbarcode-displayValue="false" style="margin-top: 4px;"></svg>
            </td>
        </tr>
    </table>

    <!-- Trip Routing & Vehicle Meta -->
    <div class="trip-meta-box">
        <div>
            <div style="font-weight: 700; color: #64748b; text-transform: uppercase; font-size: 10px;">Route Details:</div>
            <div><strong>Origin Hub:</strong> <?= htmlspecialchars($trip['origin_hub_name']) ?></div>
            <div><strong>Destination Hub:</strong> <?= htmlspecialchars($trip['dest_hub_name']) ?></div>
            <div><strong>Scheduled Departure:</strong> <?= $trip['scheduled_departure'] ? date('d M Y, H:i', strtotime($trip['scheduled_departure'])) : 'Immediate' ?></div>
        </div>
        <div>
            <div style="font-weight: 700; color: #64748b; text-transform: uppercase; font-size: 10px;">Carrier Vehicle:</div>
            <div><strong>Plate Number:</strong> <?= htmlspecialchars($trip['plate_number'] ?: 'N/A') ?></div>
            <div><strong>Make / Type:</strong> <?= htmlspecialchars($trip['vehicle_model'] ?: ucfirst($trip['vehicle_type'])) ?></div>
            <div><strong>Max Capacity:</strong> <?= number_format((float)$trip['max_payload_kg']) ?> KG</div>
        </div>
        <div>
            <div style="font-weight: 700; color: #64748b; text-transform: uppercase; font-size: 10px;">Driver / Courier Crew:</div>
            <div><strong>Driver Name:</strong> <?= htmlspecialchars($trip['driver_name'] ?: 'Unassigned') ?></div>
            <div><strong>Phone:</strong> <?= htmlspecialchars($trip['driver_phone'] ?: 'N/A') ?></div>
            <div><strong>License / ID:</strong> <?= htmlspecialchars($trip['license_number'] ?: ($trip['driver_id_no'] ?: 'N/A')) ?></div>
        </div>
    </div>

    <!-- Manifest Items Table -->
    <table class="manifest-table">
        <thead>
            <tr>
                <th style="width: 25px;">#</th>
                <th style="width: 110px;">Waybill #</th>
                <th>Shipper</th>
                <th>Consignee &amp; City</th>
                <th style="width: 45px; text-align: center;">Pcs</th>
                <th style="width: 60px; text-align: right;">Weight</th>
                <th style="width: 80px; text-align: right;">COD Amount</th>
                <th style="width: 60px; text-align: center;">Gate Check</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $totPcs = 0;
            $totWt = 0.0;
            $totCod = 0.0;
            foreach ($shipments as $idx => $s): 
                $totPcs += (int)$s['piece_count'];
                $totWt += (float)$s['chargeable_weight_kg'];
                if ($s['payment_mode'] === 'cod') {
                    $totCod += (float)$s['cod_amount'];
                }
            ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td>
                    <strong><?= htmlspecialchars($s['waybill_number']) ?></strong>
                    <div style="font-size: 9px; color: #64748b;"><?= strtoupper($s['service_type']) ?></div>
                </td>
                <td>
                    <?= htmlspecialchars($s['sender_name']) ?>
                    <div style="font-size: 9px; color: #64748b;"><?= htmlspecialchars($s['sender_phone']) ?></div>
                </td>
                <td>
                    <strong><?= htmlspecialchars($s['receiver_name']) ?></strong>
                    <div style="font-size: 9.5px;"><?= htmlspecialchars($s['receiver_city']) ?> (<?= htmlspecialchars($s['receiver_phone']) ?>)</div>
                </td>
                <td style="text-align: center;"><?= (int)$s['piece_count'] ?></td>
                <td style="text-align: right;"><strong><?= number_format((float)$s['chargeable_weight_kg'], 1) ?> KG</strong></td>
                <td style="text-align: right;">
                    <?php if ($s['payment_mode'] === 'cod'): ?>
                        <span style="color: #dc2626; font-weight: 700;">KES <?= number_format((float)$s['cod_amount']) ?></span>
                    <?php else: ?>
                        <span style="color: #64748b;">PREPAID</span>
                    <?php endif; ?>
                </td>
                <td style="text-align: center;">
                    <span style="display: inline-block; width: 14px; height: 14px; border: 1.5px solid #64748b; border-radius: 2px;"></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background: #f8fafc; font-weight: 800; font-size: 11px;">
                <td colspan="4" style="text-align: right;">MANIFEST TOTALS:</td>
                <td style="text-align: center;"><?= $totPcs ?> pcs</td>
                <td style="text-align: right; color: #0284c7;"><?= number_format($totWt, 1) ?> KG</td>
                <td style="text-align: right; color: #dc2626;">KES <?= number_format($totCod, 2) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- Road Carriage Law & Checkpoint Endorsements -->
    <div style="font-size: 9.5px; color: #64748b; line-height: 1.4; border-top: 1px dashed #cbd5e1; padding-top: 8px;">
        <strong>Highway Transportation Notice:</strong> This manifest certifies that the carrier named above is transporting legitimate commercial consignments under valid contract of carriage. All packages have been screened, manifested, and sealed for trunk line delivery. Authorities are requested to facilitate uninterrupted transit.
    </div>

    <!-- Handover & Acknowledgment Signatures -->
    <div class="signatures-grid">
        <div>
            <strong>1. Dispatch Supervisor (Origin Hub):</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Name &amp; Stamp:</span>
                <div style="margin-top: 25px; font-size: 10px;"><?= htmlspecialchars($trip['creator_name'] ?: 'Dispatch Officer') ?></div>
            </div>
        </div>
        <div>
            <strong>2. Carrier Driver (Handover):</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Driver Signature &amp; Date:</span>
                <div style="margin-top: 25px; font-size: 10px;"><?= htmlspecialchars($trip['driver_name'] ?: 'Driver') ?></div>
            </div>
        </div>
        <div>
            <strong>3. Receiving Supervisor (Dest. Hub):</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Hub Receiving Stamp &amp; Signature:</span>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    JsBarcode(".barcode-render").init();
});
</script>
</body>
</html>
