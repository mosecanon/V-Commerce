<?php
/**
 * V-Commerce - Logistics & Freight Operations Dashboard
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// 1. Fetch Metrics
$mStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_shipments,
        SUM(CASE WHEN current_status IN ('booked', 'picked_up', 'received_at_hub') THEN 1 ELSE 0 END) as hub_staged,
        SUM(CASE WHEN current_status IN ('manifested', 'in_transit') THEN 1 ELSE 0 END) as in_transit,
        SUM(CASE WHEN current_status = 'out_for_delivery' THEN 1 ELSE 0 END) as out_for_delivery,
        SUM(CASE WHEN current_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN current_status = 'failed_attempt' THEN 1 ELSE 0 END) as failed_attempts,
        SUM(CASE WHEN payment_mode = 'cod' AND payment_status != 'paid' THEN cod_amount ELSE 0 END) as pending_cod_amount,
        SUM(total_charges) as total_freight_revenue
    FROM logistics_shipments
    WHERE tenant_id = ?
");
$mStmt->execute([$tenant_id]);
$metrics = $mStmt->fetch(PDO::FETCH_ASSOC);

// 2. Fetch Fleet Counts
$fStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_vehicles,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_vehicles,
        SUM(CASE WHEN status = 'on_trip' THEN 1 ELSE 0 END) as on_trip_vehicles
    FROM logistics_vehicles 
    WHERE tenant_id = ? AND status != 'out_of_service'
");
$fStmt->execute([$tenant_id]);
$fleetMetrics = $fStmt->fetch(PDO::FETCH_ASSOC);

// 3. Fetch Recent Consignments
$sStmt = $pdo->prepare("
    SELECT s.*, 
           oz.name as origin_zone_name, dz.name as dest_zone_name,
           ob.name as origin_branch_name, db.name as dest_branch_name,
           d.name as driver_name, v.plate_number
    FROM logistics_shipments s
    LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
    LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
    LEFT JOIN branches ob ON s.origin_branch_id = ob.id
    LEFT JOIN branches db ON s.dest_branch_id = db.id
    LEFT JOIN logistics_drivers d ON s.assigned_driver_id = d.id
    LEFT JOIN logistics_vehicles v ON s.assigned_vehicle_id = v.id
    WHERE s.tenant_id = ?
    ORDER BY s.id DESC
    LIMIT 15
");
$sStmt->execute([$tenant_id]);
$recentShipments = $sStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Active Trips / Line-Hauls
$tStmt = $pdo->prepare("
    SELECT t.*, v.plate_number, v.vehicle_type, d.name as driver_name, d.phone as driver_phone
    FROM logistics_trips t
    LEFT JOIN logistics_vehicles v ON t.vehicle_id = v.id
    LEFT JOIN logistics_drivers d ON t.driver_id = d.id
    WHERE t.tenant_id = ? AND t.status IN ('draft', 'in_transit', 'dispatched')
    ORDER BY t.id DESC
    LIMIT 6
");
$tStmt->execute([$tenant_id]);
$activeTrips = $tStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch Zones for Quick Rate Calculator
$zStmt = $pdo->prepare("SELECT id, name, code FROM logistics_zones WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC");
$zStmt->execute([$tenant_id]);
$zones = $zStmt->fetchAll(PDO::FETCH_ASSOC);

// 6. Fetch Drivers for assignment dropdowns
$drStmt = $pdo->prepare("SELECT id, name, phone FROM logistics_drivers WHERE tenant_id = ? AND status != 'suspended' ORDER BY name ASC");
$drStmt->execute([$tenant_id]);
$driversList = $drStmt->fetchAll(PDO::FETCH_ASSOC);

// Status styling helper
function getStatusBadge($status) {
    switch ($status) {
        case 'booked':
            return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><i class="ti ti-bookmark me-1"></i>Booked</span>';
        case 'picked_up':
            return '<span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1"><i class="ti ti-truck-loading me-1"></i>Picked Up</span>';
        case 'received_at_hub':
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="ti ti-building-warehouse me-1"></i>At Sorting Hub</span>';
        case 'manifested':
            return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="ti ti-clipboard-check me-1"></i>Manifested</span>';
        case 'in_transit':
            return '<span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle px-2 py-1"><i class="ti ti-truck me-1"></i>In Transit</span>';
        case 'at_destination_hub':
            return '<span class="badge bg-cyan-subtle text-cyan border border-cyan-subtle px-2 py-1"><i class="ti ti-package-import me-1"></i>Dest. Hub</span>';
        case 'out_for_delivery':
            return '<span class="badge bg-orange-subtle text-orange border border-orange-subtle px-2 py-1"><i class="ti ti-motorbike me-1"></i>Out for Delivery</span>';
        case 'delivered':
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="ti ti-circle-check me-1"></i>Delivered</span>';
        case 'failed_attempt':
            return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="ti ti-alert-triangle me-1"></i>Failed Attempt</span>';
        case 'cancelled':
            return '<span class="badge bg-dark-subtle text-dark border border-dark-subtle px-2 py-1"><i class="ti ti-x me-1"></i>Cancelled</span>';
        default:
            return '<span class="badge bg-light text-dark border px-2 py-1">' . htmlspecialchars(ucwords(str_replace('_', ' ', $status))) . '</span>';
    }
}
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-truck-delivery text-primary me-2"></i>Logistics &amp; Freight Control Center</h4>
                    <p class="text-muted mb-0 small">Real-time consignments, multi-hub dispatch, line-haul manifests &amp; fleet management</p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalBarcodeScanner">
                        <i class="ti ti-scan me-1 text-primary"></i>Rapid Hub Scanner
                    </button>
                    <a href="<?= url('create-trip') ?>" class="btn btn-outline-primary">
                        <i class="ti ti-route me-1"></i>Create Trip Manifest
                    </a>
                    <a href="<?= url('create-shipment') ?>" class="btn btn-primary">
                        <i class="ti ti-circle-plus me-1"></i>Book New Consignment
                    </a>
                </div>
            </div>
        </div>

        <!-- KPI Metric Cards -->
        <div class="row g-3 mb-4">
            <!-- Active at Hub -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">Hub Staging</span>
                            <div class="rounded-3 p-2 bg-primary-subtle text-primary">
                                <i class="ti ti-building-warehouse fs-18"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-dark"><?= number_format((int)($metrics['hub_staged'] ?? 0)) ?></h3>
                        <span class="font-11 text-muted">Awaiting line-haul</span>
                    </div>
                </div>
            </div>

            <!-- In Transit -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">In Transit</span>
                            <div class="rounded-3 p-2 bg-warning-subtle text-warning">
                                <i class="ti ti-truck fs-18"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-warning"><?= number_format((int)($metrics['in_transit'] ?? 0)) ?></h3>
                        <span class="font-11 text-muted">Between depots</span>
                    </div>
                </div>
            </div>

            <!-- Out for Delivery -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">Out for Delivery</span>
                            <div class="rounded-3 p-2 bg-info-subtle text-info">
                                <i class="ti ti-motorbike fs-18"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-info"><?= number_format((int)($metrics['out_for_delivery'] ?? 0)) ?></h3>
                        <span class="font-11 text-muted">Final-mile riders</span>
                    </div>
                </div>
            </div>

            <!-- Delivered -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">Delivered (POD)</span>
                            <div class="rounded-3 p-2 bg-success-subtle text-success">
                                <i class="ti ti-circle-check fs-18"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-success"><?= number_format((int)($metrics['delivered'] ?? 0)) ?></h3>
                        <span class="font-11 text-muted">Completed safely</span>
                    </div>
                </div>
            </div>

            <!-- Pending COD -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">Pending COD</span>
                            <div class="rounded-3 p-2 bg-danger-subtle text-danger">
                                <i class="ti ti-cash fs-18"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold mb-0 text-danger font-18">KES <?= number_format((float)($metrics['pending_cod_amount'] ?? 0), 2) ?></h4>
                        <span class="font-11 text-muted">Unremitted COD</span>
                    </div>
                </div>
            </div>

            <!-- Fleet Active -->
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-medium">Fleet Available</span>
                            <div class="rounded-3 p-2 bg-secondary-subtle text-secondary">
                                <i class="ti ti-steering-wheel fs-18"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-dark"><?= (int)($fleetMetrics['available_vehicles'] ?? 0) ?> <span class="font-12 text-muted fw-normal">/ <?= (int)($fleetMetrics['total_vehicles'] ?? 0) ?></span></h3>
                        <span class="font-11 text-muted"><?= (int)($fleetMetrics['on_trip_vehicles'] ?? 0) ?> on active road trips</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Rate Calculator & Active Trips Row -->
        <div class="row g-3 mb-4">
            <!-- Active Road Trips / Manifests -->
            <div class="col-xl-7 col-12">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                        <h6 class="fw-bold mb-0"><i class="ti ti-route text-primary me-2"></i>Active Line-Hauls &amp; Trip Manifests</h6>
                        <a href="<?= url('logistics-trips') ?>" class="btn btn-sm btn-outline-secondary">View All Trips</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($activeTrips)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light font-12 text-muted">
                                    <tr>
                                        <th>Trip #</th>
                                        <th>Route</th>
                                        <th>Vehicle &amp; Driver</th>
                                        <th>Payload</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activeTrips as $t): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= url('manifest-print/' . $t['uuid']) ?>" target="_blank" class="fw-bold text-primary">
                                                <?= htmlspecialchars($t['trip_number']) ?>
                                            </a>
                                            <div class="font-11 text-muted"><?= date('M d, H:i', strtotime($t['created_at'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($t['origin_hub_name']) ?> <i class="ti ti-arrow-right text-muted mx-1"></i> <?= htmlspecialchars($t['dest_hub_name']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-medium font-13"><?= htmlspecialchars($t['plate_number'] ?: 'Unassigned') ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($t['driver_name'] ?: 'No Driver') ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= (int)$t['total_shipments'] ?> pkgs</span>
                                            <div class="font-11 text-muted"><?= number_format((float)$t['total_weight_kg'], 1) ?> KG</div>
                                        </td>
                                        <td>
                                            <?php if ($t['status'] === 'in_transit'): ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="ti ti-truck me-1"></i>On Road</span>
                                            <?php elseif ($t['status'] === 'draft'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Draft Manifest</span>
                                            <?php else: ?>
                                                <span class="badge bg-info-subtle text-info border border-info-subtle"><?= ucfirst($t['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <?php if ($t['status'] === 'draft'): ?>
                                                    <li><a class="dropdown-item text-success" href="javascript:void(0);" onclick="updateTripStatus(<?= $t['id'] ?>, 'dispatched')"><i class="ti ti-truck me-2"></i>Dispatch on Road</a></li>
                                                    <?php elseif ($t['status'] === 'in_transit'): ?>
                                                    <li><a class="dropdown-item text-primary" href="javascript:void(0);" onclick="updateTripStatus(<?= $t['id'] ?>, 'arrived')"><i class="ti ti-check me-2"></i>Arrive at <?= htmlspecialchars($t['dest_hub_name']) ?></a></li>
                                                    <?php endif; ?>
                                                    <li><a class="dropdown-item" href="<?= url('manifest-print/' . $t['uuid']) ?>" target="_blank"><i class="ti ti-printer me-2"></i>Print Highway Manifest</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-route-off fs-32 text-muted mb-2 d-block"></i>
                            <div>No line-haul trips active at this moment.</div>
                            <a href="<?= url('create-trip') ?>" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="ti ti-circle-plus me-1"></i>Build New Manifest
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Instant Freight Rate Calculator Widget -->
            <div class="col-xl-5 col-12">
                <div class="card shadow-sm border-0 rounded-3 h-100 bg-light-subtle">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-calculator text-primary me-2"></i>Instant Freight Rate Calculator</h6>
                    </div>
                    <div class="card-body p-3">
                        <form id="quickCalcForm">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label font-11 text-muted mb-1">Origin Zone</label>
                                    <select class="form-select form-select-sm" name="origin_zone_id" id="calc_origin_zone" required>
                                        <?php foreach ($zones as $z): ?>
                                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label font-11 text-muted mb-1">Destination Zone</label>
                                    <select class="form-select form-select-sm" name="dest_zone_id" id="calc_dest_zone" required>
                                        <?php foreach ($zones as $idx => $z): ?>
                                            <option value="<?= $z['id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>><?= htmlspecialchars($z['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">Service Speed</label>
                                    <select class="form-select form-select-sm" name="service_type" id="calc_service_type">
                                        <option value="standard">Standard Ground</option>
                                        <option value="express">Express Next-Day</option>
                                        <option value="same_day">Same-Day Priority</option>
                                        <option value="economy">Economy</option>
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">Actual Weight (KG)</label>
                                    <input type="number" step="0.1" class="form-control form-control-sm" name="actual_weight_kg" id="calc_weight" value="3.5" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">COD Goods Value</label>
                                    <input type="number" step="1" class="form-control form-control-sm" name="cod_amount" id="calc_cod" value="0">
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">Length (cm)</label>
                                    <input type="number" step="1" class="form-control form-control-sm" name="length_cm" id="calc_l" value="30">
                                </div>
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">Width (cm)</label>
                                    <input type="number" step="1" class="form-control form-control-sm" name="width_cm" id="calc_w" value="20">
                                </div>
                                <div class="col-4">
                                    <label class="form-label font-11 text-muted mb-1">Height (cm)</label>
                                    <input type="number" step="1" class="form-control form-control-sm" name="height_cm" id="calc_h" value="15">
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary w-100" id="btnCalculateQuick">
                                <i class="ti ti-bolt me-1"></i>Calculate Freight Quote
                            </button>
                        </form>

                        <!-- Calculated Result Display -->
                        <div id="calcResultBox" class="mt-3 p-3 bg-white rounded-3 border border-dashed" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="font-12 text-muted">Chargeable Weight:</span>
                                <span class="fw-bold text-dark font-13" id="res_chargeable_wt">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1 font-12 text-muted">
                                <span>Freight Base + Weight:</span>
                                <span class="fw-semibold text-dark" id="res_freight">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 font-12 text-muted" id="res_cod_row">
                                <span>COD Handling Fee:</span>
                                <span class="fw-semibold text-dark" id="res_cod_fee">KES 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="fw-bold text-dark font-14">Total Shipping Quote:</span>
                                <span class="fw-bold text-primary font-16" id="res_total">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Consignments Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0"><i class="ti ti-packages text-primary me-2"></i>Recent Consignments &amp; Waybills</h6>
                    <span class="badge bg-primary-subtle text-primary font-12"><?= count($recentShipments) ?> Records</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('shipments') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="ti ti-list me-1"></i>Open Full Master Table
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentShipments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Waybill #</th>
                                <th>Sender</th>
                                <th>Receiver / Destination</th>
                                <th>Type &amp; Pkgs</th>
                                <th>Weight</th>
                                <th>Payment Mode</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentShipments as $s): ?>
                            <tr>
                                <td>
                                    <a href="javascript:void(0);" onclick="viewShipment('<?= htmlspecialchars($s['uuid']) ?>')" class="fw-bold text-primary">
                                        <?= htmlspecialchars($s['waybill_number']) ?>
                                    </a>
                                    <div class="font-11 text-muted"><?= date('M d, Y H:i', strtotime($s['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($s['sender_name']) ?></div>
                                    <div class="font-11 text-muted"><i class="ti ti-phone font-10 me-1"></i><?= htmlspecialchars($s['sender_phone']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($s['receiver_name']) ?></div>
                                    <div class="font-11 text-muted"><i class="ti ti-map-pin font-10 me-1"></i><?= htmlspecialchars($s['receiver_city'] ?: ($s['dest_branch_name'] ?: 'Destination')) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-11"><?= ucfirst($s['package_type']) ?></span>
                                    <div class="font-11 text-muted"><?= (int)$s['piece_count'] ?> pc(s)</div>
                                </td>
                                <td>
                                    <div class="fw-medium font-13"><?= number_format((float)$s['chargeable_weight_kg'], 1) ?> KG</div>
                                    <?php if ((float)$s['volumetric_weight_kg'] > (float)$s['actual_weight_kg']): ?>
                                    <small class="badge bg-secondary-subtle text-secondary font-10" title="Volumetric weight applied">Volumetric</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($s['payment_mode'] === 'cod'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-11">COD: KES <?= number_format((float)$s['cod_amount'], 2) ?></span>
                                    <?php elseif ($s['payment_mode'] === 'freight_collect'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-11">Freight Collect</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-11">Prepaid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark font-13">KES <?= number_format((float)$s['total_charges'], 2) ?></div>
                                    <span class="font-10 <?= $s['payment_status'] === 'paid' ? 'text-success' : 'text-danger' ?>">
                                        <?= strtoupper($s['payment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= getStatusBadge($s['current_status']) ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">Action</button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="viewShipment('<?= htmlspecialchars($s['uuid']) ?>')"><i class="ti ti-eye me-2 text-primary"></i>View Tracking &amp; Details</a></li>
                                            <li><a class="dropdown-item" href="<?= url('waybill-print/' . $s['uuid']) ?>" target="_blank"><i class="ti ti-printer me-2 text-dark"></i>Print Waybill / Thermal Label</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="openUpdateStatusModal(<?= $s['id'] ?>, '<?= htmlspecialchars($s['waybill_number']) ?>', '<?= $s['current_status'] ?>')"><i class="ti ti-progress me-2 text-warning"></i>Update Milestone</a></li>
                                            <?php if ($s['current_status'] !== 'delivered'): ?>
                                            <li><a class="dropdown-item text-success" href="javascript:void(0);" onclick="openPodModal(<?= $s['id'] ?>, '<?= htmlspecialchars($s['waybill_number']) ?>', <?= (float)$s['cod_amount'] ?>)"><i class="ti ti-signature me-2"></i>Record POD (Delivery)</a></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-package-off fs-36 text-muted mb-2 d-block"></i>
                    <h5>No consignments booked yet.</h5>
                    <p class="text-muted small">Start booking shipments and managing multi-depot waybills with automated rate calculation.</p>
                    <a href="<?= url('create-shipment') ?>" class="btn btn-primary mt-2">
                        <i class="ti ti-circle-plus me-1"></i>Book First Consignment
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Reusable Logistics Modals & Scripts -->
<?php include_once("inc/logistics-modals.php"); ?>


function updateTripStatus(tripId, status) {
    if (!confirm('Are you sure you want to change the status of this trip to: ' + status.toUpperCase() + '?')) return;

    $.post('ajax/logistics_handler.php', {
        action: 'update_trip_status',
        trip_id: tripId,
        status: status
    }, function(res) {
        if (res.success) {
            LogisticsNotify.success(res.message);
            setTimeout(function() { location.reload(); }, 600);
        } else {
            LogisticsNotify.error(res.message);
        }
    }, 'json');
}
</script>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
