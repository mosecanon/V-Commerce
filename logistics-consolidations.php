<?php
/**
 * V-Commerce - Master Consolidations & Multi-Modal Manifests (MAWB / MBL)
 * Global Carrier Tier: DHL / FedEx / Port Operations
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter parameters
$modeFilter   = trim($_GET['mode'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT c.*,
           (SELECT COUNT(*) FROM logistics_shipments s WHERE s.master_consolidation_id = c.id) as bundled_hawb_count
    FROM logistics_consolidations c
    WHERE c.tenant_id = ?
";
$params = [$tenant_id];

if (!empty($modeFilter)) {
    $sql .= " AND c.type = ?";
    $params[] = $modeFilter;
}
if (!empty($statusFilter)) {
    $sql .= " AND c.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$consolidations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$metricStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_master,
        SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit_count,
        SUM(CASE WHEN type = 'air_freight' THEN 1 ELSE 0 END) as air_freight_count,
        SUM(CASE WHEN type = 'ocean_freight' THEN 1 ELSE 0 END) as ocean_freight_count,
        SUM(CASE WHEN customs_status != 'released' AND customs_status != 'green_channel' THEN 1 ELSE 0 END) as customs_pending_count,
        COALESCE(SUM(total_weight_kg), 0) as total_gross_weight,
        COALESCE(SUM(total_volume_cbm), 0) as total_volume_cbm
    FROM logistics_consolidations
    WHERE tenant_id = ?
");
$metricStmt->execute([$tenant_id]);
$metrics = $metricStmt->fetch(PDO::FETCH_ASSOC);

// Pending unassigned shipments for consolidation
$unassignedStmt = $pdo->prepare("
    SELECT id, waybill_number, sender_name, receiver_name, receiver_city, chargeable_weight_kg, package_type, current_status
    FROM logistics_shipments
    WHERE tenant_id = ? AND (master_consolidation_id IS NULL OR master_consolidation_id = 0) AND current_status != 'delivered'
    ORDER BY id DESC LIMIT 50
");
$unassignedStmt->execute([$tenant_id]);
$unassignedShipments = $unassignedStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="page-title d-flex align-items-center">
                        <i class="ti ti-plane-departure text-primary me-2 fs-24"></i>
                        Master Consolidations &amp; Multi-Modal Manifests
                    </h3>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= url('dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= url('logistics-dashboard') ?>">Logistics</a></li>
                        <li class="breadcrumb-item active">Master Manifests (MAWB / MBL)</li>
                    </ul>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bundleHawbModal">
                        <i class="ti ti-layers-intersect me-1"></i> Bundle House Waybills (HAWB)
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newConsolidationModal">
                        <i class="ti ti-circle-plus me-1"></i> Register Master Manifest
                    </button>
                </div>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-primary-subtle text-primary me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-files fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Active Master Manifests</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($metrics['total_master']) ?></h4>
                            <span class="badge bg-primary-subtle text-primary font-11 mt-1"><?= $metrics['in_transit_count'] ?> In Transit</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-info-subtle text-info me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-plane-inflight fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Air Cargo (MAWB)</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($metrics['air_freight_count']) ?></h4>
                            <span class="text-muted font-11">Express IATA flights</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-success-subtle text-success me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-anchor fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Ocean Freight (MBL)</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($metrics['ocean_freight_count']) ?></h4>
                            <span class="text-muted font-11"><?= number_format($metrics['total_volume_cbm'], 1) ?> CBM Stowed</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-warning-subtle text-warning me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-shield-check fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Customs &amp; Tariffs</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($metrics['customs_pending_count']) ?></h4>
                            <span class="text-warning font-11 fw-medium">Verification in progress</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters & Search -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body py-3">
                <form method="GET" action="<?= url('logistics-consolidations') ?>" class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0"><i class="ti ti-filter"></i></span>
                            <select name="mode" class="form-select border-start-0" onchange="this.form.submit()">
                                <option value="">All Transport Modes</option>
                                <option value="air_freight" <?= $modeFilter === 'air_freight' ? 'selected' : '' ?>>✈️ Air Freight (MAWB)</option>
                                <option value="ocean_freight" <?= $modeFilter === 'ocean_freight' ? 'selected' : '' ?>>🚢 Ocean Freight (MBL)</option>
                                <option value="road_convoy" <?= $modeFilter === 'road_convoy' ? 'selected' : '' ?>>🚛 Cross-Border Road Convoy</option>
                                <option value="rail_freight" <?= $modeFilter === 'rail_freight' ? 'selected' : '' ?>>🚂 Rail Freight (SGR)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0"><i class="ti ti-badge"></i></span>
                            <select name="status" class="form-select border-start-0" onchange="this.form.submit()">
                                <option value="">All Manifest Statuses</option>
                                <option value="booked" <?= $statusFilter === 'booked' ? 'selected' : '' ?>>Booked</option>
                                <option value="in_transit" <?= $statusFilter === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
                                <option value="arrived" <?= $statusFilter === 'arrived' ? 'selected' : '' ?>>Arrived at Destination Port</option>
                                <option value="deconsolidated" <?= $statusFilter === 'deconsolidated' ? 'selected' : '' ?>>Deconsolidated / Broken-Bulk</option>
                                <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <a href="<?= url('logistics-consolidations') ?>" class="btn btn-sm btn-outline-secondary w-100">Reset Filters</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Master Manifests Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-transparent border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-bold">Master Consolidations Directory</h5>
                <span class="text-muted small">Showing <?= count($consolidations) ?> manifest entries</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase font-11 text-muted">
                            <tr>
                                <th class="ps-3">Manifest / AWB #</th>
                                <th>Mode &amp; Carrier</th>
                                <th>Vessel / Flight</th>
                                <th>Origin &rarr; Destination</th>
                                <th>Cargo Breakdown</th>
                                <th>Customs Channel</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($consolidations)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="ti ti-package-off fs-36 d-block mb-2"></i>
                                    No master consolidations found. Register a Master Air Waybill (MAWB) or Ocean Bill of Lading above.
                                </td>
                            </tr>
                            <?php else: foreach ($consolidations as $c): ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bold font-monospace text-primary"><?= htmlspecialchars($c['master_manifest_no']) ?></span>
                                    <div class="text-muted font-11">Manifest #<?= $c['id'] ?></div>
                                </td>
                                <td>
                                    <?php if ($c['type'] === 'air_freight'): ?>
                                        <span class="badge bg-info-subtle text-info font-11 mb-1"><i class="ti ti-plane me-1"></i>Air Cargo</span>
                                    <?php elseif ($c['type'] === 'ocean_freight'): ?>
                                        <span class="badge bg-primary-subtle text-primary font-11 mb-1"><i class="ti ti-anchor me-1"></i>Ocean Freight</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary font-11 mb-1"><i class="ti ti-truck me-1"></i>Intermodal</span>
                                    <?php endif; ?>
                                    <div class="fw-semibold small"><?= htmlspecialchars($c['carrier_name']) ?></div>
                                </td>
                                <td>
                                    <div class="small fw-medium"><?= htmlspecialchars($c['vessel_or_flight'] ?: 'Standard Carrier Line') ?></div>
                                    <div class="text-muted font-11">Voy/Flt: <?= htmlspecialchars($c['voyage_or_flight_no'] ?: 'N/A') ?></div>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= htmlspecialchars($c['origin_port_code']) ?> &rarr; <?= htmlspecialchars($c['destination_port_code']) ?></div>
                                    <div class="text-muted font-11">
                                        ETA: <?= $c['eta_date'] ? date('d M Y H:i', strtotime($c['eta_date'])) : 'Pending' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-11">
                                        <i class="ti ti-box me-1"></i><?= (int)$c['bundled_hawb_count'] ?> HAWB(s)
                                    </span>
                                    <div class="text-muted font-11 mt-1">
                                        <?= number_format((float)$c['total_weight_kg'], 1) ?> kg | <?= number_format((float)$c['total_volume_cbm'], 2) ?> CBM
                                    </div>
                                </td>
                                <td>
                                    <?php if ($c['customs_status'] === 'green_channel' || $c['customs_status'] === 'released'): ?>
                                        <span class="badge bg-success-subtle text-success font-11"><i class="ti ti-circle-check me-1"></i>Green Channel (Cleared)</span>
                                    <?php elseif ($c['customs_status'] === 'yellow_channel'): ?>
                                        <span class="badge bg-warning-subtle text-warning font-11"><i class="ti ti-file-search me-1"></i>Yellow (Doc Audit)</span>
                                    <?php elseif ($c['customs_status'] === 'red_channel'): ?>
                                        <span class="badge bg-danger-subtle text-danger font-11"><i class="ti ti-alert-triangle me-1"></i>Red (Physical Inspection)</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary font-11"><i class="ti ti-clock me-1"></i>Pending Entry</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $stBadge = [
                                        'draft'          => 'bg-secondary-subtle text-secondary',
                                        'booked'         => 'bg-primary-subtle text-primary',
                                        'in_transit'     => 'bg-info text-white',
                                        'arrived'        => 'bg-warning-subtle text-warning',
                                        'deconsolidated' => 'bg-success-subtle text-success',
                                        'closed'         => 'bg-dark-subtle text-dark'
                                    ][$c['status']] ?? 'bg-light text-dark';
                                    ?>
                                    <span class="badge <?= $stBadge ?> font-11 text-capitalize"><?= str_replace('_', ' ', $c['status']) ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <?php if ($c['status'] !== 'deconsolidated'): ?>
                                            <li>
                                                <a class="dropdown-item text-success btn-deconsolidate" href="javascript:void(0);" data-id="<?= $c['id'] ?>" data-no="<?= htmlspecialchars($c['master_manifest_no']) ?>">
                                                    <i class="ti ti-split me-2"></i>Break-Bulk / Deconsolidate
                                                </a>
                                            </li>
                                            <?php endif; ?>
                                            <li>
                                                <a class="dropdown-item btn-print-master" href="<?= url('master-manifest-print/' . $c['id']) ?>?print=1" target="_blank"
                                                   data-id="<?= $c['id'] ?>" data-no="<?= htmlspecialchars($c['master_manifest_no'], ENT_QUOTES) ?>" data-count="<?= (int)$c['bundled_hawb_count'] ?>">
                                                    <i class="ti ti-printer me-2"></i>Print Master Manifest
                                                    <?php if ((int)$c['bundled_hawb_count'] === 0): ?>
                                                        <span class="badge bg-warning-subtle text-warning font-11 ms-1">0 HAWBs</span>
                                                    <?php endif; ?>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item btn-bundle-hawb" href="javascript:void(0);" data-id="<?= $c['id'] ?>">
                                                    <i class="ti ti-layers-intersect me-2"></i>Bundle House Waybills (HAWB)
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Register Master Manifest -->
<div class="modal fade" id="newConsolidationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="ti ti-file-certificate me-2"></i>Register Master Consolidation (MAWB / MBL)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="newConsolidationForm">
                <input type="hidden" name="action" value="save_consolidation">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Transport Mode <span class="text-danger">*</span></label>
                            <select name="type" id="consTypeSelect" class="form-select" required>
                                <option value="ocean_freight">🚢 Ocean Freight (Master Bill of Lading - MBL)</option>
                                <option value="air_freight">✈️ Air Cargo (Master Air Waybill - MAWB)</option>
                                <option value="road_convoy">🚛 Cross-Border Road Linehaul</option>
                                <option value="rail_freight">🚂 Rail Container Intermodal</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Master Manifest / Waybill #</label>
                            <div class="input-group">
                                <input type="text" name="master_manifest_no" id="masterManifestNoInput" class="form-control font-monospace" placeholder="e.g. MBL-MSK-2026-000042" autocomplete="off">
                                <button type="button" class="btn btn-outline-primary" id="btnGenerateManifestNo" title="Auto-generate a unique MAWB / MBL number">
                                    <i class="ti ti-wand me-1"></i>Auto-generate
                                </button>
                            </div>
                            <small class="text-muted font-11 d-block mt-1">Tap <strong>Auto-generate</strong> for a unique number, type your carrier-issued number, or leave blank and we'll generate one when you register.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Carrier / Shipping Line Name <span class="text-danger">*</span></label>
                            <input type="text" name="carrier_name" class="form-control" placeholder="e.g. Kenya Airways Cargo, Maersk, MSC, DHL Global" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Carrier IATA/SCAC</label>
                            <input type="text" name="carrier_code" id="carrierCodeInput" class="form-control text-uppercase" placeholder="e.g. KQ, MSK, EK" maxlength="6">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Voyage / Flight #</label>
                            <input type="text" name="voyage_or_flight_no" class="form-control" placeholder="e.g. KQ872, VOY-2601">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Vessel Name / Aircraft Registration</label>
                            <input type="text" name="vessel_or_flight" class="form-control" placeholder="e.g. M/V Maersk Mc-Kinney Moller (IMO 9619907) or B737-800F">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Origin Port Code &amp; Terminal <span class="text-danger">*</span></label>
                            <input type="text" name="origin_port_code" class="form-control" placeholder="e.g. JEA - Jebel Ali Port, Dubai" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Destination Port Code &amp; Berth <span class="text-danger">*</span></label>
                            <input type="text" name="destination_port_code" class="form-control" placeholder="e.g. MBA - Port of Mombasa, Berth 21" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estimated Departure Date</label>
                            <input type="datetime-local" name="departure_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estimated Arrival Date (ETA)</label>
                            <input type="datetime-local" name="eta_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Customs Manifest / Inward Entry #</label>
                            <input type="text" name="customs_manifest_no" class="form-control" placeholder="e.g. KRA-CUST-2026-9910">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Customs Clearance Channel</label>
                            <select name="customs_status" class="form-select">
                                <option value="pending">Pending Document Assessment</option>
                                <option value="green_channel">Green Channel (Direct Release)</option>
                                <option value="yellow_channel">Yellow Channel (Document Audit)</option>
                                <option value="red_channel">Red Channel (Physical Examination)</option>
                                <option value="released">Customs Released &amp; Cleared</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Operational Notes &amp; Consignment Manifest Instructions</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Bonded transit to ICD Nairobi under customs seal..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveConsolidation">
                        <i class="ti ti-check me-1"></i> Register Manifest
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Bundle House Waybills (HAWB) into Master Consolidation -->
<div class="modal fade" id="bundleHawbModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-white"><i class="ti ti-layers-intersect me-2"></i>Bundle House Waybills (HAWB) into Master Consolidation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bundleHawbForm">
                <input type="hidden" name="action" value="assign_to_consolidation">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Target Master Manifest (MAWB / MBL) <span class="text-danger">*</span></label>
                        <select name="consolidation_id" class="form-select" required>
                            <option value="">-- Choose Master Consolidation --</option>
                            <?php foreach ($consolidations as $con): ?>
                            <option value="<?= $con['id'] ?>">
                                [<?= strtoupper($con['type']) ?>] <?= htmlspecialchars($con['master_manifest_no']) ?> - <?= htmlspecialchars($con['carrier_name']) ?> (<?= htmlspecialchars($con['destination_port_code']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h6 class="fw-bold mb-2">Select Unassigned Consignments (HAWBs)</h6>
                    <div class="table-responsive border rounded-3" style="max-height: 280px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light text-muted font-11 sticky-top">
                                <tr>
                                    <th style="width: 40px;" class="text-center">
                                        <input type="checkbox" id="selectAllHawbs" class="form-check-input">
                                    </th>
                                    <th>Waybill #</th>
                                    <th>Sender &rarr; Receiver</th>
                                    <th>Destination</th>
                                    <th>Weight (kg)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($unassignedShipments)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        No unassigned shipments available to consolidate. All active waybills are already assigned.
                                    </td>
                                </tr>
                                <?php else: foreach ($unassignedShipments as $ush): ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" name="shipment_ids[]" value="<?= $ush['id'] ?>" class="form-check-input hawb-checkbox">
                                    </td>
                                    <td class="fw-bold font-monospace small"><?= htmlspecialchars($ush['waybill_number']) ?></td>
                                    <td class="small"><?= htmlspecialchars($ush['sender_name']) ?> &rarr; <?= htmlspecialchars($ush['receiver_name']) ?></td>
                                    <td class="small"><?= htmlspecialchars($ush['receiver_city']) ?></td>
                                    <td class="small fw-semibold"><?= number_format((float)$ush['chargeable_weight_kg'], 1) ?></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnAssignHawbs">
                        <i class="ti ti-check me-1"></i> Consolidate Selected HAWBs
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
$(document).ready(function() {
    // Modern alert helpers (assets/js/modern-alerts.js, loaded via navigation.php)
    function appSuccess(msg, title) { return window.AppAlert ? AppAlert.success(msg, title) : window.__vcNativeAlert(msg); }
    function appError(msg, title)   { return window.AppAlert ? AppAlert.error(msg, title) : window.__vcNativeAlert(msg); }
    function appWarning(msg, title) { return window.AppAlert ? AppAlert.warning(msg, title) : window.__vcNativeAlert(msg); }

    function openBundleModal(cid) {
        if (cid) {
            $('#bundleHawbModal select[name="consolidation_id"]').val(String(cid));
        }
        var modalEl = document.getElementById('bundleHawbModal');
        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    }

    // Select all HAWBs toggle
    $('#selectAllHawbs').on('change', function() {
        $('.hawb-checkbox').prop('checked', $(this).is(':checked'));
    });

    // --- Auto-generate a unique Master Manifest / Waybill number (MAWB / MBL / ...) ---
    function refreshManifestPlaceholder() {
        var t = $('#consTypeSelect').val();
        var ph = t === 'air_freight' ? 'e.g. MAWB-KQ-2026-000042'
               : t === 'road_convoy' ? 'e.g. ROAD-2026-000042'
               : t === 'rail_freight' ? 'e.g. RAIL-2026-000042'
               : 'e.g. MBL-MSK-2026-000042';
        $('#masterManifestNoInput').attr('placeholder', ph);
    }
    $('#consTypeSelect').on('change', refreshManifestPlaceholder);
    refreshManifestPlaceholder();

    $('#btnGenerateManifestNo').on('click', function() {
        var $btn = $(this);
        var originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Generating...');
        $.ajax({
            url: 'ajax/logistics_handler.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'generate_consolidation_number',
                type: $('#consTypeSelect').val(),
                carrier_code: $('#carrierCodeInput').val()
            },
            success: function(res) {
                $btn.prop('disabled', false).html(originalHtml);
                if (res.success && res.master_manifest_no) {
                    $('#masterManifestNoInput').val(res.master_manifest_no);
                } else {
                    appError(res.message || 'Could not generate a manifest number. Please try again.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html(originalHtml);
                appError('Could not connect to the logistics server to generate a number.');
            }
        });
    });

    // --- Print Master Manifest ---
    // With bundled HAWBs: opens the printable manifest (?print=1 auto-opens the print dialog).
    // With 0 HAWBs: offers the empty cover sheet, or jumping straight to bundling packages.
    $('.btn-print-master').on('click', function(e) {
        var count = parseInt($(this).data('count'), 10) || 0;
        if (count > 0) return; // default: open print page in a new tab

        e.preventDefault();
        var href = $(this).attr('href');
        var cid = $(this).data('id');
        var cno = $(this).data('no');

        if (!window.AppAlert) { window.open(href, '_blank'); return; }
        AppAlert.show({
            icon: 'warning',
            title: 'No packages bundled yet',
            text: 'Master Manifest ' + cno + ' currently has 0 house waybills stowed. You can print its empty cover sheet now, or bundle packages first so they appear on the manifest.',
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: '<i class="ti ti-printer me-1"></i> Print Cover Sheet',
            denyButtonText: '<i class="ti ti-layers-intersect me-1"></i> Bundle HAWBs',
            cancelButtonText: 'Not now'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.open(href, '_blank');
            } else if (result.isDenied) {
                openBundleModal(cid);
            }
        });
    });

    // --- Bundle HAWBs shortcut (preselects this manifest in the bundle modal) ---
    $('.btn-bundle-hawb').on('click', function() {
        openBundleModal($(this).data('id'));
    });

    // Save Master Consolidation
    $('#newConsolidationForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSaveConsolidation');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Registering...');

        $.ajax({
            url: 'ajax/logistics_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Register Manifest');
                if (res.success) {
                    appSuccess(res.message, 'Master Manifest Registered!').then(function() {
                        location.reload();
                    });
                } else {
                    appError(res.message || 'Could not register the master manifest.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Register Manifest');
                appError('Could not connect to the logistics server.', 'Network Error');
            }
        });
    });

    // Bundle HAWBs
    $('#bundleHawbForm').on('submit', function(e) {
        e.preventDefault();
        var checkedCount = $('.hawb-checkbox:checked').length;
        if (checkedCount === 0) {
            appWarning('Please check at least one house waybill to consolidate.', 'Selection Required');
            return;
        }

        var $btn = $('#btnAssignHawbs');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Consolidating...');

        $.ajax({
            url: 'ajax/logistics_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Consolidate Selected HAWBs');
                if (res.success) {
                    appSuccess(res.message, 'Consolidated Successfully!').then(function() {
                        location.reload();
                    });
                } else {
                    appError(res.message || 'Could not consolidate the selected waybills.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Consolidate Selected HAWBs');
                appError('Could not connect to the logistics server.', 'Network Error');
            }
        });
    });

    // Break-Bulk / Deconsolidate
    $('.btn-deconsolidate').on('click', function() {
        var cid = $(this).data('id');
        var cno = $(this).data('no');

        var confirmText = 'This will deconsolidate Master Manifest ' + cno + ' and release all bundled house waybills to sorting cross-dock.';
        var confirmFn = window.AppAlert ? AppAlert.confirm({
            title: 'Break-Bulk Consolidation?',
            text: confirmText,
            confirmText: 'Yes, Deconsolidate',
            cancelText: 'Keep Consolidated'
        }) : (window.AppConfirm ? window.AppConfirm({ title: 'Break-Bulk Consolidation?', text: confirmText, confirmText: 'Yes, Deconsolidate', cancelText: 'Keep Consolidated' }).then(function (ok) { return { isConfirmed: ok }; }) : Promise.resolve({ isConfirmed: false }));

        confirmFn.then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/logistics_handler.php',
                    type: 'POST',
                    data: { action: 'deconsolidate_master', consolidation_id: cid },
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) {
                            appSuccess(res.message, 'Deconsolidated!').then(function() {
                                location.reload();
                            });
                        } else {
                            appError(res.message || 'Could not deconsolidate this manifest.');
                        }
                    },
                    error: function() {
                        appError('Could not connect to the logistics server.', 'Network Error');
                    }
                });
            }
        });
    });
});
</script>
