<?php
/**
 * V-Commerce - Consignments & Waybills Master Register
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter parameters
$statusFilter = trim($_GET['status'] ?? '');
$zoneFilter   = !empty($_GET['zone_id']) ? (int)$_GET['zone_id'] : 0;
$paymentFilter= trim($_GET['payment_mode'] ?? '');
$search       = trim($_GET['search'] ?? '');

$sql = "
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
";
$params = [$tenant_id];

if (!empty($statusFilter)) {
    $sql .= " AND s.current_status = ?";
    $params[] = $statusFilter;
}
if ($zoneFilter > 0) {
    $sql .= " AND (s.origin_zone_id = ? OR s.dest_zone_id = ?)";
    $params[] = $zoneFilter;
    $params[] = $zoneFilter;
}
if (!empty($paymentFilter)) {
    $sql .= " AND s.payment_mode = ?";
    $params[] = $paymentFilter;
}
if (!empty($search)) {
    $sql .= " AND (s.waybill_number LIKE ? OR s.sender_name LIKE ? OR s.sender_phone LIKE ? OR s.receiver_name LIKE ? OR s.receiver_phone LIKE ?)";
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

$sql .= " ORDER BY s.id DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$shipments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$mStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN current_status = 'booked' THEN 1 ELSE 0 END) as booked_count,
        SUM(CASE WHEN current_status IN ('in_transit', 'manifested') THEN 1 ELSE 0 END) as transit_count,
        SUM(CASE WHEN current_status = 'out_for_delivery' THEN 1 ELSE 0 END) as delivery_count,
        SUM(CASE WHEN current_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
        SUM(CASE WHEN payment_mode = 'cod' AND payment_status != 'paid' THEN cod_amount ELSE 0 END) as pending_cod
    FROM logistics_shipments
    WHERE tenant_id = ?
");
$mStmt->execute([$tenant_id]);
$metrics = $mStmt->fetch(PDO::FETCH_ASSOC);

// Zones for filter
$zones = $pdo->query("SELECT id, name FROM logistics_zones WHERE tenant_id = {$tenant_id} ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Drivers for assignment
$drivers = $pdo->query("SELECT id, name, phone FROM logistics_drivers WHERE tenant_id = {$tenant_id} AND status != 'suspended' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

function getShipmentStatusBadge($st) {
    switch ($st) {
        case 'booked':
            return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle font-11 px-2 py-1"><i class="ti ti-bookmark me-1"></i>Booked</span>';
        case 'picked_up':
            return '<span class="badge bg-info-subtle text-info border border-info-subtle font-11 px-2 py-1"><i class="ti ti-truck-loading me-1"></i>Picked Up</span>';
        case 'received_at_hub':
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle font-11 px-2 py-1"><i class="ti ti-building-warehouse me-1"></i>At Sorting Hub</span>';
        case 'manifested':
            return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle font-11 px-2 py-1"><i class="ti ti-clipboard-check me-1"></i>Manifested</span>';
        case 'in_transit':
            return '<span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle font-11 px-2 py-1"><i class="ti ti-truck me-1"></i>In Transit</span>';
        case 'at_destination_hub':
            return '<span class="badge bg-cyan-subtle text-cyan border border-cyan-subtle font-11 px-2 py-1"><i class="ti ti-package-import me-1"></i>Dest. Hub</span>';
        case 'out_for_delivery':
            return '<span class="badge bg-orange-subtle text-orange border border-orange-subtle font-11 px-2 py-1"><i class="ti ti-motorbike me-1"></i>Out for Delivery</span>';
        case 'delivered':
            return '<span class="badge bg-success-subtle text-success border border-success-subtle font-11 px-2 py-1"><i class="ti ti-circle-check me-1"></i>Delivered</span>';
        case 'failed_attempt':
            return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle font-11 px-2 py-1"><i class="ti ti-alert-triangle me-1"></i>Failed Attempt</span>';
        case 'cancelled':
            return '<span class="badge bg-dark-subtle text-dark border border-dark-subtle font-11 px-2 py-1"><i class="ti ti-x me-1"></i>Cancelled</span>';
        default:
            return '<span class="badge bg-light text-dark border font-11 px-2 py-1">' . htmlspecialchars(ucwords(str_replace('_', ' ', $st))) . '</span>';
    }
}
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-packages text-primary me-2"></i>Consignments &amp; Waybills Register</h4>
                    <p class="text-muted mb-0 small">Comprehensive master directory of shipments, route manifests &amp; delivery statuses.</p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-dashboard me-1"></i>Dashboard
                    </a>
                    <a href="<?= url('create-trip') ?>" class="btn btn-outline-primary">
                        <i class="ti ti-route me-1"></i>Trip Manifest
                    </a>
                    <a href="<?= url('create-shipment') ?>" class="btn btn-primary">
                        <i class="ti ti-circle-plus me-1"></i>Book New Consignment
                    </a>
                </div>
            </div>
        </div>

        <!-- Metric Badges Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <a href="<?= url('shipments') ?>" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-3 mb-0 <?= empty($statusFilter) ? 'border-primary border-2' : '' ?>">
                        <div class="card-body p-3">
                            <span class="text-muted small fw-medium">All Shipments</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= number_format((int)($metrics['total_count'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">Total register</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <a href="<?= url('shipments') ?>?status=booked" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-3 mb-0 <?= $statusFilter === 'booked' ? 'border-primary border-2' : '' ?>">
                        <div class="card-body p-3">
                            <span class="text-muted small fw-medium">Booked</span>
                            <h3 class="fw-bold mb-0 text-secondary"><?= number_format((int)($metrics['booked_count'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">Awaiting dispatch</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <a href="<?= url('shipments') ?>?status=in_transit" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-3 mb-0 <?= $statusFilter === 'in_transit' ? 'border-primary border-2' : '' ?>">
                        <div class="card-body p-3">
                            <span class="text-muted small fw-medium">In Transit</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= number_format((int)($metrics['transit_count'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">On road / line-haul</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <a href="<?= url('shipments') ?>?status=out_for_delivery" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-3 mb-0 <?= $statusFilter === 'out_for_delivery' ? 'border-primary border-2' : '' ?>">
                        <div class="card-body p-3">
                            <span class="text-muted small fw-medium">Out for Delivery</span>
                            <h3 class="fw-bold mb-0 text-info"><?= number_format((int)($metrics['delivery_count'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">Last mile dispatch</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <a href="<?= url('shipments') ?>?status=delivered" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-3 mb-0 <?= $statusFilter === 'delivered' ? 'border-primary border-2' : '' ?>">
                        <div class="card-body p-3">
                            <span class="text-muted small fw-medium">Delivered</span>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format((int)($metrics['delivered_count'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">POD signed</span>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted small fw-medium">Pending COD</span>
                        <h4 class="fw-bold mb-0 text-danger font-18">KES <?= number_format((float)($metrics['pending_cod'] ?? 0), 2) ?></h4>
                        <span class="font-11 text-muted">Uncollected at door</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?= url('shipments') ?>" class="row g-2 align-items-center">
                    <div class="col-xl-4 col-md-6 col-12">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="ti ti-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by Waybill #, Sender, Receiver or Phone..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-3 col-6">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- All Statuses --</option>
                            <option value="booked" <?= $statusFilter === 'booked' ? 'selected' : '' ?>>Booked</option>
                            <option value="picked_up" <?= $statusFilter === 'picked_up' ? 'selected' : '' ?>>Picked Up</option>
                            <option value="received_at_hub" <?= $statusFilter === 'received_at_hub' ? 'selected' : '' ?>>Received at Hub</option>
                            <option value="manifested" <?= $statusFilter === 'manifested' ? 'selected' : '' ?>>Manifested</option>
                            <option value="in_transit" <?= $statusFilter === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
                            <option value="at_destination_hub" <?= $statusFilter === 'at_destination_hub' ? 'selected' : '' ?>>Destination Hub</option>
                            <option value="out_for_delivery" <?= $statusFilter === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                            <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="failed_attempt" <?= $statusFilter === 'failed_attempt' ? 'selected' : '' ?>>Failed Attempt</option>
                            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-3 col-6">
                        <select name="payment_mode" class="form-select form-select-sm">
                            <option value="">-- All Payment Modes --</option>
                            <option value="prepaid" <?= $paymentFilter === 'prepaid' ? 'selected' : '' ?>>Prepaid</option>
                            <option value="cod" <?= $paymentFilter === 'cod' ? 'selected' : '' ?>>Cash On Delivery (COD)</option>
                            <option value="freight_collect" <?= $paymentFilter === 'freight_collect' ? 'selected' : '' ?>>Freight Collect</option>
                            <option value="corporate_account" <?= $paymentFilter === 'corporate_account' ? 'selected' : '' ?>>Corporate Invoicing</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <select name="zone_id" class="form-select form-select-sm">
                            <option value="">-- All Delivery Zones --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= $z['id'] ?>" <?= $zoneFilter == $z['id'] ? 'selected' : '' ?>><?= htmlspecialchars($z['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="ti ti-filter me-1"></i>Filter
                        </button>
                        <a href="<?= url('shipments') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Master Data Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-0">
                <?php if (!empty($shipments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Waybill #</th>
                                <th>Shipper</th>
                                <th>Consignee</th>
                                <th>Speed</th>
                                <th>Pkg / Weight</th>
                                <th>Payment</th>
                                <th>Total Charges</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shipments as $s): ?>
                            <tr>
                                <td>
                                    <a href="javascript:void(0);" onclick="viewShipment('<?= htmlspecialchars($s['uuid']) ?>')" class="fw-bold text-primary font-14">
                                        <?= htmlspecialchars($s['waybill_number']) ?>
                                    </a>
                                    <div class="font-11 text-muted"><?= date('M d, Y H:i', strtotime($s['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($s['sender_name']) ?></div>
                                    <div class="font-11 text-muted"><i class="ti ti-phone font-10 me-1"></i><?= htmlspecialchars($s['sender_phone']) ?></div>
                                    <small class="font-10 text-muted"><i class="ti ti-map-pin me-1"></i><?= htmlspecialchars($s['sender_city'] ?: ($s['origin_branch_name'] ?: 'Origin')) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($s['receiver_name']) ?></div>
                                    <div class="font-11 text-muted"><i class="ti ti-phone font-10 me-1"></i><?= htmlspecialchars($s['receiver_phone']) ?></div>
                                    <small class="font-10 text-muted"><i class="ti ti-map-pin me-1"></i><?= htmlspecialchars($s['receiver_city'] ?: ($s['dest_branch_name'] ?: 'Destination')) ?></small>
                                </td>
                                <td>
                                    <?php if ($s['service_type'] === 'express'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-10">Express</span>
                                    <?php elseif ($s['service_type'] === 'same_day'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-10">Same-Day</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border font-10">Standard</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-medium font-13"><?= number_format((float)$s['chargeable_weight_kg'], 1) ?> KG</div>
                                    <span class="badge bg-light text-dark border font-10"><?= (int)$s['piece_count'] ?> pc(s) &bull; <?= ucfirst($s['package_type']) ?></span>
                                </td>
                                <td>
                                    <?php if ($s['payment_mode'] === 'cod'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-11">COD: KES <?= number_format((float)$s['cod_amount'], 2) ?></span>
                                    <?php elseif ($s['payment_mode'] === 'freight_collect'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-11">Collect</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-11">Prepaid</span>
                                    <?php endif; ?>
                                    <div class="font-10 <?= $s['payment_status'] === 'paid' ? 'text-success' : 'text-danger' ?>">
                                        <?= strtoupper($s['payment_status']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark font-13">KES <?= number_format((float)$s['total_charges'], 2) ?></div>
                                </td>
                                <td>
                                    <?= getShipmentStatusBadge($s['current_status']) ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">Actions</button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="viewShipment('<?= htmlspecialchars($s['uuid']) ?>')"><i class="ti ti-eye me-2 text-primary"></i>View Tracking &amp; Logs</a></li>
                                            <li><a class="dropdown-item" href="<?= url('waybill-print/' . $s['uuid']) ?>" target="_blank"><i class="ti ti-printer me-2 text-dark"></i>Print Waybill / Thermal Label</a></li>
                                            <li><a class="dropdown-item" href="<?= url('create-shipment/' . $s['uuid']) ?>"><i class="ti ti-edit me-2 text-secondary"></i>Edit Consignment</a></li>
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
                    <h5>No consignments found.</h5>
                    <p class="text-muted small">No shipments match the selected filters or search keywords.</p>
                    <a href="<?= url('create-shipment') ?>" class="btn btn-primary mt-2">
                        <i class="ti ti-circle-plus me-1"></i>Book New Consignment
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Reusable Modals (Detail, Update Status, POD) -->
<?php 
$driversList = $drivers;
include_once("inc/logistics-modals.php"); 
?>
<?php include_once("inc/footer.php"); ?>
