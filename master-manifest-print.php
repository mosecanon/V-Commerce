<?php
/**
 * V-Commerce - Official Master Consolidation Manifest (MAWB / MBL)
 * Printable cover manifest for a master consolidation and its bundled
 * house waybills (HAWBs). Companion to logistics-consolidations.php.
 *
 * Access: master-manifest-print/{id|master_manifest_no}?print=1
 *   ?print=1 opens the browser print dialog automatically once loaded.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$param = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$tenant_id = (int)($_SESSION['tenant_id'] ?? 1);
$autoPrint = (($_GET['print'] ?? '') === '1' || (($_GET['autoprint'] ?? '') === '1'));

if (empty($param)) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Master Manifest Not Found</h3><p>Missing Manifest Identifier.</p></div>");
}

$where = is_numeric($param) ? "c.id = ?" : "c.master_manifest_no = ?";
$params = is_numeric($param) ? [(int)$param, $tenant_id] : [$param, $tenant_id];

$cStmt = $pdo->prepare("
    SELECT c.*,
           u.name as creator_name
    FROM logistics_consolidations c
    LEFT JOIN users u ON c.created_by = u.id
    WHERE {$where} AND c.tenant_id = ?
    LIMIT 1
");
$cStmt->execute($params);
$consolidation = $cStmt->fetch(PDO::FETCH_ASSOC);

if (!$consolidation) {
    die("<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Master Manifest Not Found</h3><p>No master consolidation matches that identifier.</p></div>");
}

// Fetch bundled house waybills (HAWBs)
$sStmt = $pdo->prepare("SELECT * FROM logistics_shipments WHERE master_consolidation_id = ? AND tenant_id = ? ORDER BY id ASC");
$sStmt->execute([(int)$consolidation['id'], $tenant_id]);
$shipments = $sStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Linked ISO containers (if the enterprise port tables are installed)
$containers = [];
try {
    $cntStmt = $pdo->prepare("SELECT * FROM logistics_containers WHERE consolidation_id = ? AND tenant_id = ? ORDER BY id ASC");
    $cntStmt->execute([(int)$consolidation['id'], $tenant_id]);
    $containers = $cntStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $containers = [];
}

// Company Info
$tStmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$tStmt->execute([$tenant_id]);
$tenant = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$company_name    = $tenant['name'] ?? 'V-Commerce Logistics & Freight';
$company_phone   = $tenant['phone'] ?? '+254 700 000000';
$company_email   = $tenant['email'] ?? 'operations@v-commerce.veen.africa';
$company_address = $tenant['address'] ?? 'Headquarters Logistics Hub';

$modeLabels = [
    'air_freight'   => 'Air Freight — Master Air Waybill (MAWB)',
    'ocean_freight' => 'Ocean Freight — Master Bill of Lading (MBL)',
    'road_convoy'   => 'Cross-Border Road Convoy',
    'rail_freight'  => 'Rail Freight — Intermodal',
];
$modeLabel = $modeLabels[$consolidation['type'] ?? ''] ?? strtoupper(str_replace('_', ' ', (string)($consolidation['type'] ?? '')));

$customsLabels = [
    'pending'        => 'Pending Document Assessment',
    'green_channel'  => 'Green Channel (Direct Release)',
    'yellow_channel' => 'Yellow Channel (Document Audit)',
    'red_channel'    => 'Red Channel (Physical Examination)',
    'released'       => 'Customs Released & Cleared',
];
$customsLabel = $customsLabels[$consolidation['customs_status'] ?? ''] ?? strtoupper(str_replace('_', ' ', (string)($consolidation['customs_status'] ?? 'Pending')));

$h = function ($v) { return htmlspecialchars((string)($v ?? '')); };
$fmtDate = function ($v) { return !empty($v) ? date('d M Y, H:i', strtotime($v)) : '—'; };

// Computed totals from the bundled HAWBs (source of truth on paper)
$totPcs = 0; $totWt = 0.0; $totCod = 0.0; $totCbm = 0.0;
foreach ($shipments as $s) {
    $totPcs += (int)($s['piece_count'] ?? 0);
    $totWt  += (float)($s['chargeable_weight_kg'] ?? 0);
    if (($s['payment_mode'] ?? '') === 'cod') {
        $totCod += (float)($s['cod_amount'] ?? 0);
    }
    $dims = (float)($s['length_cm'] ?? 0) * (float)($s['width_cm'] ?? 0) * (float)($s['height_cm'] ?? 0);
    $totCbm += $dims > 0 ? $dims / 1000000 : 0;
}
$hawbCount = count($shipments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Manifest <?= $h($consolidation['master_manifest_no']) ?> - <?= $h($company_name) ?></title>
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
            flex-wrap: wrap;
            gap: 10px;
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
        .empty-warning {
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
            border-radius: 6px; padding: 8px 12px; font-size: 12px; font-weight: 600; width: 100%;
        }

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

        .meta-box {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            gap: 10px;
            background: #f8fafc;
            margin-bottom: 15px;
            font-size: 11px;
            line-height: 1.55;
        }
        .meta-box .meta-title { font-weight: 700; color: #64748b; text-transform: uppercase; font-size: 10px; }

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
        .empty-row td { text-align: center; color: #64748b; padding: 22px 10px; font-size: 11.5px; }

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
        <a href="<?= url('logistics-consolidations') ?>" class="btn btn-outline">&larr; Back to Master Manifests</a>
        <span style="margin-left: 12px; font-weight: 600; font-size: 14px;">Master Manifest: <?= $h($consolidation['master_manifest_no']) ?></span>
        <span style="margin-left: 8px; font-size: 12px; color: #64748b;">(<?= $hawbCount ?> HAWB<?= $hawbCount === 1 ? '' : 's' ?> bundled)</span>
    </div>
    <div>
        <button class="btn btn-primary" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Master Manifest
        </button>
    </div>
    <?php if ($hawbCount === 0): ?>
    <div class="empty-warning">
        No house waybills (HAWBs) are bundled under this master manifest yet — this is an empty cover sheet.
        Use “Bundle House Waybills (HAWB)” on the Master Manifests page to assign packages, then print again.
    </div>
    <?php endif; ?>
</div>

<div class="manifest-paper">
    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <h1 style="font-size: 20px; font-weight: 900; color: #0284c7; text-transform: uppercase;"><?= $h($company_name) ?></h1>
                <div style="font-size: 13px; font-weight: 800; text-transform: uppercase; margin-top: 2px;">Official Master Consolidation Manifest</div>
                <div style="font-size: 11px; font-weight: 600; color: #475569; margin-top: 2px;"><?= $h($modeLabel) ?></div>
                <div style="color: #64748b; font-size: 10.5px; margin-top: 2px;">
                    <?= $h($company_address) ?> &bull; Tel: <?= $h($company_phone) ?>
                </div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div style="font-size: 20px; font-weight: 900; letter-spacing: 1px; color: #0f172a; word-break: break-all;"><?= $h($consolidation['master_manifest_no']) ?></div>
                <div style="color: #64748b; font-size: 11px;">Status: <strong><?= $h(strtoupper(str_replace('_', ' ', (string)($consolidation['status'] ?? '')))) ?></strong> &bull; <?= $fmtDate($consolidation['created_at'] ?? null) ?></div>
                <svg class="barcode-render" jsbarcode-value="<?= $h($consolidation['master_manifest_no']) ?>" jsbarcode-height="35" jsbarcode-width="1.5" jsbarcode-fontSize="10" jsbarcode-displayValue="false" style="margin-top: 4px;"></svg>
            </td>
        </tr>
    </table>

    <!-- Routing, carrier & customs meta -->
    <div class="meta-box">
        <div>
            <div class="meta-title">Routing:</div>
            <div><strong>Origin:</strong> <?= $h($consolidation['origin_port_code'] ?? '') ?></div>
            <div><strong>Destination:</strong> <?= $h($consolidation['destination_port_code'] ?? '') ?></div>
            <div><strong>Departure:</strong> <?= $fmtDate($consolidation['departure_date'] ?? null) ?></div>
            <div><strong>ETA:</strong> <?= $fmtDate($consolidation['eta_date'] ?? null) ?></div>
            <?php if (!empty($consolidation['ata_date'])): ?><div><strong>ATA:</strong> <?= $fmtDate($consolidation['ata_date']) ?></div><?php endif; ?>
        </div>
        <div>
            <div class="meta-title">Carrier / Conveyance:</div>
            <div><strong>Carrier:</strong> <?= $h($consolidation['carrier_name'] ?? '') ?><?= !empty($consolidation['carrier_code']) ? ' (' . $h($consolidation['carrier_code']) . ')' : '' ?></div>
            <div><strong>Vessel / Flight:</strong> <?= $h($consolidation['vessel_or_flight'] ?: 'Standard Carrier Line') ?></div>
            <div><strong>Voyage / Flight #:</strong> <?= $h($consolidation['voyage_or_flight_no'] ?: 'N/A') ?></div>
        </div>
        <div>
            <div class="meta-title">Customs:</div>
            <div><strong>Manifest / Entry #:</strong> <?= $h($consolidation['customs_manifest_no'] ?: '—') ?></div>
            <div><strong>Channel:</strong> <?= $h($customsLabel) ?></div>
            <div><strong>Registered by:</strong> <?= $h($consolidation['creator_name'] ?: 'Dispatch Officer') ?></div>
        </div>
    </div>

    <!-- Bundled HAWBs table -->
    <table class="manifest-table">
        <thead>
            <tr>
                <th style="width: 25px;">#</th>
                <th style="width: 120px;">House Waybill #</th>
                <th>Shipper</th>
                <th>Consignee &amp; City</th>
                <th style="width: 45px; text-align: center;">Pcs</th>
                <th style="width: 60px; text-align: right;">Weight</th>
                <th style="width: 80px; text-align: right;">COD Amount</th>
                <th style="width: 60px; text-align: center;">Gate Check</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($hawbCount === 0): ?>
            <tr class="empty-row">
                <td colspan="8">
                    <strong>No house waybills bundled yet.</strong><br>
                    This master manifest has 0 packages stowed. Bundle HAWBs from the Master Manifests page, then reprint — they will be listed here automatically.
                </td>
            </tr>
            <?php else: foreach ($shipments as $idx => $s): ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td>
                    <strong><?= $h($s['waybill_number'] ?? '') ?></strong>
                    <div style="font-size: 9px; color: #64748b;"><?= $h(strtoupper((string)($s['service_type'] ?? ''))) ?></div>
                </td>
                <td>
                    <?= $h($s['sender_name'] ?? '') ?>
                    <div style="font-size: 9px; color: #64748b;"><?= $h($s['sender_phone'] ?? '') ?></div>
                </td>
                <td>
                    <strong><?= $h($s['receiver_name'] ?? '') ?></strong>
                    <div style="font-size: 9.5px;"><?= $h($s['receiver_city'] ?? '') ?> (<?= $h($s['receiver_phone'] ?? '') ?>)</div>
                </td>
                <td style="text-align: center;"><?= (int)($s['piece_count'] ?? 0) ?></td>
                <td style="text-align: right;"><strong><?= number_format((float)($s['chargeable_weight_kg'] ?? 0), 1) ?> KG</strong></td>
                <td style="text-align: right;">
                    <?php if (($s['payment_mode'] ?? '') === 'cod'): ?>
                        <span style="color: #dc2626; font-weight: 700;">KES <?= number_format((float)($s['cod_amount'] ?? 0)) ?></span>
                    <?php else: ?>
                        <span style="color: #64748b;">PREPAID</span>
                    <?php endif; ?>
                </td>
                <td style="text-align: center;">
                    <span style="display: inline-block; width: 14px; height: 14px; border: 1.5px solid #64748b; border-radius: 2px;"></span>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
        <tfoot>
            <tr style="background: #f8fafc; font-weight: 800; font-size: 11px;">
                <td colspan="4" style="text-align: right;">MANIFEST TOTALS (<?= $hawbCount ?> HAWB<?= $hawbCount === 1 ? '' : 's' ?>):</td>
                <td style="text-align: center;"><?= $totPcs ?> pcs</td>
                <td style="text-align: right; color: #0284c7;"><?= number_format($totWt, 1) ?> KG</td>
                <td style="text-align: right; color: #dc2626;">KES <?= number_format($totCod, 2) ?></td>
                <td></td>
            </tr>
            <tr style="background: #f8fafc; font-weight: 700; font-size: 11px;">
                <td colspan="5" style="text-align: right;">Total Volume:</td>
                <td colspan="3"><?= number_format($totCbm, 3) ?> CBM</td>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($containers)): ?>
    <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 6px;">Linked ISO Containers</div>
    <table class="manifest-table">
        <thead>
            <tr>
                <th>Container #</th>
                <th>Type</th>
                <th>Seal #</th>
                <th>Terminal / Yard Slot</th>
                <th style="text-align: right;">VGM (kg)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($containers as $cnt): ?>
            <tr>
                <td><strong><?= $h($cnt['container_no'] ?? '') ?></strong></td>
                <td><?= $h($cnt['iso_type'] ?? '') ?></td>
                <td><?= $h($cnt['seal_no_1'] ?? '') ?></td>
                <td><?= $h(($cnt['terminal_name'] ?? '') . ' — ' . trim(($cnt['yard_block'] ?? '') . '-' . ($cnt['yard_bay'] ?? '') . '-' . ($cnt['yard_row'] ?? '') . '-' . ($cnt['yard_tier'] ?? ''), ' -')) ?></td>
                <td style="text-align: right;"><?= !empty($cnt['vgm_weight_kg']) ? number_format((float)$cnt['vgm_weight_kg'], 1) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($consolidation['notes'])): ?>
    <div style="font-size: 10.5px; color: #334155; line-height: 1.5; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; margin-bottom: 15px; background: #f8fafc;">
        <strong>Operational Notes:</strong> <?= $h($consolidation['notes']) ?>
    </div>
    <?php endif; ?>

    <!-- Carriage notice -->
    <div style="font-size: 9.5px; color: #64748b; line-height: 1.4; border-top: 1px dashed #cbd5e1; padding-top: 8px;">
        <strong>Master Carriage Notice:</strong> This manifest certifies that the carrier named above is transporting the bundled house consignments under a single master contract of carriage (MAWB / MBL / convoy). All packages listed have been manifested against this master number and are covered by its SOLAS VGM / carrier declaration where applicable. Authorities are requested to facilitate uninterrupted transit to the destination port/officer named above.
    </div>

    <!-- Handover & Acknowledgment Signatures -->
    <div class="signatures-grid">
        <div>
            <strong>1. Origin Dispatch / Carrier Agent:</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Name, Signature &amp; Stamp:</span>
                <div style="margin-top: 25px; font-size: 10px;"><?= $h($consolidation['creator_name'] ?: 'Dispatch Officer') ?></div>
            </div>
        </div>
        <div>
            <strong>2. Carrier Acceptance (Vessel / Flight):</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Carrier Sig &amp; Date:</span>
                <div style="margin-top: 25px; font-size: 10px;"><?= $h($consolidation['carrier_name'] ?? '') ?></div>
            </div>
        </div>
        <div>
            <strong>3. Destination / Customs Receiving:</strong>
            <div class="sig-box">
                <span style="color: #94a3b8; font-size: 9px;">Officer Stamp &amp; Signature:</span>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if (window.JsBarcode) {
        JsBarcode(".barcode-render").init();
    }
    <?php if ($autoPrint): ?>
    // Opened from "Print Master Manifest" — go straight to the print dialog.
    setTimeout(function() { window.print(); }, 450);
    <?php endif; ?>
});
</script>
</body>
</html>
