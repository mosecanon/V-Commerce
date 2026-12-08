<?php
/**
 * V-Commerce - Trips & Line-Haul Manifests Register
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT t.*, 
           v.plate_number, v.vehicle_type, v.make_model as vehicle_model, v.max_payload_kg,
           d.name as driver_name, d.phone as driver_phone
    FROM logistics_trips t
    LEFT JOIN logistics_vehicles v ON t.vehicle_id = v.id
    LEFT JOIN logistics_drivers d ON t.driver_id = d.id
    WHERE t.tenant_id = ?
";
$params = [$tenant_id];

if (!empty($statusFilter)) {
    $sql .= " AND t.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY t.id DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$tMetricsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_trips,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_trips,
        SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit_trips,
        SUM(CASE WHEN status = 'arrived' THEN 1 ELSE 0 END) as arrived_trips,
        SUM(total_shipments) as total_manifested_packages,
        SUM(total_weight_kg) as total_manifested_weight
    FROM logistics_trips 
    WHERE tenant_id = ?
");
$tMetricsStmt->execute([$tenant_id]);
$tMetrics = $tMetricsStmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-route text-primary me-2"></i>Line-Haul Trips &amp; Cargo Manifests</h4>
                    <p class="text-muted mb-0 small">Consolidate multiple waybills into single dispatch manifests for highway trunk-lines &amp; inter-city transit.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-arrow-left me-1"></i>Logistics Center
                    </a>
                    <a href="<?= url('create-trip') ?>" class="btn btn-primary">
                        <i class="ti ti-circle-plus me-1"></i>Build New Trip Manifest
                    </a>
                </div>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Total Trips Created</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= number_format((int)($tMetrics['total_trips'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">All dispatched manifests</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-route fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Currently on Road</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= number_format((int)($tMetrics['in_transit_trips'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">Active in transit</span>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-truck fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Arrived at Destination</span>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format((int)($tMetrics['arrived_trips'] ?? 0)) ?></h3>
                            <span class="font-11 text-muted">Checked into destination hub</span>
                        </div>
                        <div class="rounded-3 p-3 bg-success-subtle text-success">
                            <i class="ti ti-circle-check fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Manifested Tonnage</span>
                            <h3 class="fw-bold mb-0 text-info"><?= number_format((float)($tMetrics['total_manifested_weight'] ?? 0) / 1000, 1) ?> <span class="font-14 text-muted fw-normal">Tons</span></h3>
                            <span class="font-11 text-muted"><?= number_format((int)($tMetrics['total_manifested_packages'] ?? 0)) ?> consignments shipped</span>
                        </div>
                        <div class="rounded-3 p-3 bg-info-subtle text-info">
                            <i class="ti ti-scale fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?= url('logistics-trips') ?>" class="row g-2 align-items-center">
                    <div class="col-md-4 col-12">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- All Trip Statuses --</option>
                            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft / Staging</option>
                            <option value="in_transit" <?= $statusFilter === 'in_transit' ? 'selected' : '' ?>>In Transit (On Road)</option>
                            <option value="arrived" <?= $statusFilter === 'arrived' ? 'selected' : '' ?>>Arrived at Destination Hub</option>
                            <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed &amp; Reconciled</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Filter Trips</button>
                        <a href="<?= url('logistics-trips') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Trips Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-0">
                <?php if (!empty($trips)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Trip Number</th>
                                <th>Hub Route</th>
                                <th>Vehicle &amp; Driver</th>
                                <th>Packages / Weight</th>
                                <th>Departure &amp; Arrival</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($trips as $t): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('manifest-print/' . $t['uuid']) ?>" target="_blank" class="fw-bold text-primary font-14">
                                        <?= htmlspecialchars($t['trip_number']) ?>
                                    </a>
                                    <div class="font-11 text-muted">Created: <?= date('M d, Y H:i', strtotime($t['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark font-13">
                                        <?= htmlspecialchars($t['origin_hub_name']) ?> 
                                        <i class="ti ti-arrow-right text-muted mx-1"></i> 
                                        <?= htmlspecialchars($t['dest_hub_name']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($t['plate_number'])): ?>
                                        <div class="fw-semibold text-dark font-13"><i class="ti ti-truck me-1 text-muted"></i><?= htmlspecialchars($t['plate_number']) ?></div>
                                    <?php endif; ?>
                                    <small class="text-muted"><i class="ti ti-user me-1"></i><?= htmlspecialchars($t['driver_name'] ?: 'Unassigned Driver') ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-11"><?= (int)$t['total_shipments'] ?> Consignments</span>
                                    <div class="fw-medium font-12 text-primary mt-1"><?= number_format((float)$t['total_weight_kg'], 1) ?> KG</div>
                                </td>
                                <td>
                                    <div class="font-12">
                                        <strong>Dep:</strong> <?= $t['actual_departure'] ? date('M d, H:i', strtotime($t['actual_departure'])) : '<span class="text-muted">Not departed</span>' ?>
                                    </div>
                                    <div class="font-12">
                                        <strong>Arr:</strong> <?= $t['actual_arrival'] ? date('M d, H:i', strtotime($t['actual_arrival'])) : '<span class="text-muted">En route</span>' ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($t['status'] === 'in_transit'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="ti ti-truck me-1"></i>In Transit</span>
                                    <?php elseif ($t['status'] === 'draft'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Draft Manifest</span>
                                    <?php elseif ($t['status'] === 'arrived'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="ti ti-check me-1"></i>Arrived at Hub</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border px-2 py-1"><?= ucfirst($t['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li><a class="dropdown-item" href="<?= url('manifest-print/' . $t['uuid']) ?>" target="_blank"><i class="ti ti-printer me-2 text-primary"></i>Print Highway Manifest</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <?php if ($t['status'] === 'draft'): ?>
                                            <li><a class="dropdown-item text-success" href="javascript:void(0);" onclick="updateTripStatus(<?= $t['id'] ?>, 'dispatched')"><i class="ti ti-truck me-2"></i>Dispatch on Road</a></li>
                                            <?php elseif ($t['status'] === 'in_transit'): ?>
                                            <li><a class="dropdown-item text-primary" href="javascript:void(0);" onclick="updateTripStatus(<?= $t['id'] ?>, 'arrived')"><i class="ti ti-check me-2"></i>Arrive at <?= htmlspecialchars($t['dest_hub_name']) ?></a></li>
                                            <?php elseif ($t['status'] === 'arrived'): ?>
                                            <li><a class="dropdown-item text-muted" href="javascript:void(0);" onclick="updateTripStatus(<?= $t['id'] ?>, 'closed')"><i class="ti ti-lock me-2"></i>Close &amp; Archive Trip</a></li>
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
                    <i class="ti ti-route-off fs-36 text-muted mb-2 d-block"></i>
                    <h5>No line-haul trips found.</h5>
                    <p class="small text-muted">Consolidate consignments into bulk manifests for inter-depot transit.</p>
                    <a href="<?= url('create-trip') ?>" class="btn btn-primary btn-sm mt-2">
                        <i class="ti ti-circle-plus me-1"></i>Build First Manifest
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function updateTripStatus(tripId, status) {
    if (!confirm('Are you sure you want to change trip status to: ' + status.toUpperCase() + '?')) return;

    $.post('ajax/logistics_handler.php', {
        action: 'update_trip_status',
        trip_id: tripId,
        status: status
    }, function(res) {
        if (res.success) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: 'Trip Updated', text: res.message, timer: 1500, showConfirmButton: false });
            } else {
                alert(res.message);
            }
            setTimeout(function() { location.reload(); }, 500);
        } else {
            alert(res.message);
        }
    }, 'json');
}
</script>

<?php include_once("inc/footer.php"); ?>
