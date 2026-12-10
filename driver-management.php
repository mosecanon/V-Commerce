<?php
/**
 * V-Commerce - Couriers & Drivers Roster
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Fetch drivers with vehicle and trips count
$sql = "
    SELECT d.*, v.plate_number, v.vehicle_type, v.make_model as vehicle_model,
           (SELECT COUNT(*) FROM logistics_trips t WHERE t.driver_id = d.id) as total_trips,
           (SELECT COUNT(*) FROM logistics_shipments s WHERE s.assigned_driver_id = d.id AND s.current_status = 'delivered') as deliveries_count
    FROM logistics_drivers d
    LEFT JOIN logistics_vehicles v ON d.default_vehicle_id = v.id
    WHERE d.tenant_id = ?
    ORDER BY d.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$tenant_id]);
$drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vehicles for assignment dropdown
$vStmt = $pdo->prepare("SELECT id, plate_number, vehicle_type, make_model FROM logistics_vehicles WHERE tenant_id = ? AND status != 'out_of_service' ORDER BY plate_number ASC");
$vStmt->execute([$tenant_id]);
$vehicles = $vStmt->fetchAll(PDO::FETCH_ASSOC);

// Branches
$branches = $pdo->query("SELECT id, name FROM branches WHERE tenant_id = {$tenant_id} AND status = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$dMetrics = [
    'total'     => count($drivers),
    'available' => count(array_filter($drivers, function($d) { return $d['status'] === 'available'; })),
    'on_trip'   => count(array_filter($drivers, function($d) { return $d['status'] === 'on_trip'; })),
    'off_duty'  => count(array_filter($drivers, function($d) { return $d['status'] === 'off_duty'; }))
];
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-id-badge-2 text-primary me-2"></i>Couriers &amp; Drivers Roster</h4>
                    <p class="text-muted mb-0 small">Driver licenses, vehicle assignment, trip histories &amp; delivery performance.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-arrow-left me-1"></i>Logistics Center
                    </a>
                    <button type="button" class="btn btn-primary" onclick="openDriverModal()" data-bs-toggle="modal" data-bs-target="#modalDriver">
                        <i class="ti ti-circle-plus me-1"></i>Add New Driver / Courier
                    </button>
                </div>
            </div>
        </div>

        <!-- Metric Badges -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Total Staff Drivers</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $dMetrics['total'] ?></h3>
                            <span class="font-11 text-muted">Active carrier crew</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-users fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Available on Duty</span>
                            <h3 class="fw-bold mb-0 text-success"><?= $dMetrics['available'] ?></h3>
                            <span class="font-11 text-muted">Ready for pickup &amp; delivery</span>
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
                            <span class="text-muted small fw-medium">Currently on Road</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= $dMetrics['on_trip'] ?></h3>
                            <span class="font-11 text-muted">Active trips &amp; runs</span>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-truck me-1 fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Off Duty / Rest</span>
                            <h3 class="fw-bold mb-0 text-muted"><?= $dMetrics['off_duty'] ?></h3>
                            <span class="font-11 text-muted">Resting / Off-shift</span>
                        </div>
                        <div class="rounded-3 p-3 bg-light text-muted">
                            <i class="ti ti-moon fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Drivers Data Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-0">
                <?php if (!empty($drivers)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Driver Name</th>
                                <th>Contact &amp; ID</th>
                                <th>License Details</th>
                                <th>Assigned Vehicle</th>
                                <th>Status</th>
                                <th>Deliveries / Trips</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drivers as $d): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle p-2 bg-light text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                            <i class="ti ti-user fs-18"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark font-14"><?= htmlspecialchars($d['name']) ?></div>
                                            <div class="font-11 text-muted"><?= htmlspecialchars($d['email'] ?: 'No email') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium font-13"><i class="ti ti-phone font-11 me-1 text-muted"></i><?= htmlspecialchars($d['phone']) ?></div>
                                    <small class="font-11 text-muted">ID: <?= htmlspecialchars($d['national_id'] ?: 'N/A') ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium font-13"><?= htmlspecialchars($d['license_number'] ?: 'Standard DL') ?></div>
                                    <span class="badge bg-light text-muted border font-10">Classes: <?= htmlspecialchars($d['license_classes'] ?: 'B') ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($d['plate_number'])): ?>
                                        <div class="fw-semibold text-primary font-13"><i class="ti ti-truck me-1"></i><?= htmlspecialchars($d['plate_number']) ?></div>
                                        <small class="text-muted font-11"><?= htmlspecialchars($d['vehicle_model'] ?: ucfirst($d['vehicle_type'])) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted font-12">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($d['status'] === 'available'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="ti ti-circle-check me-1"></i>Available</span>
                                    <?php elseif ($d['status'] === 'on_trip'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="ti ti-truck me-1"></i>On Road</span>
                                    <?php elseif ($d['status'] === 'off_duty'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Off Duty</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark font-13"><?= (int)$d['deliveries_count'] ?> PODs</div>
                                    <small class="text-muted font-11"><?= (int)$d['total_trips'] ?> trips manifested</small>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary" onclick='editDriver(<?= json_encode($d) ?>)'>
                                        <i class="ti ti-edit me-1"></i>Edit
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-user-off fs-36 text-muted mb-2 d-block"></i>
                    <h5>No drivers or couriers registered yet.</h5>
                    <p class="small text-muted">Add riders and drivers to dispatch packages and line-haul trip manifests.</p>
                    <button class="btn btn-primary btn-sm mt-2" onclick="openDriverModal()" data-bs-toggle="modal" data-bs-target="#modalDriver">
                        <i class="ti ti-circle-plus me-1"></i>Add Courier / Driver
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Driver Create / Edit -->
<div class="modal fade" id="modalDriver" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold" id="drvModalTitle"><i class="ti ti-id-badge text-primary me-2"></i>Register Driver / Courier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="driverForm">
                    <input type="hidden" id="drv_id" name="driver_id" value="0">
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Driver Full Name *</label>
                        <input type="text" class="form-control" id="drv_name" name="name" required placeholder="e.g. Samuel Maina">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Phone Number *</label>
                            <input type="text" class="form-control" id="drv_phone" name="phone" required placeholder="+254 712...">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">Email Address</label>
                            <input type="email" class="form-control" id="drv_email" name="email" placeholder="driver@example.com">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label font-13">National ID Number</label>
                            <input type="text" class="form-control" id="drv_nat_id" name="national_id" placeholder="National ID">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">Driving License #</label>
                            <input type="text" class="form-control" id="drv_lic_no" name="license_number" placeholder="DL Number">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label font-13">License Classes</label>
                            <input type="text" class="form-control" id="drv_lic_cls" name="license_classes" placeholder="e.g. A, B, C, E">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">Duty Status</label>
                            <select class="form-select form-select-sm" id="drv_status" name="status">
                                <option value="available">Available on Duty</option>
                                <option value="on_trip">On Road / Trip</option>
                                <option value="off_duty">Off Duty / Rest</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label font-13">Default Vehicle</label>
                            <select class="form-select form-select-sm" id="drv_veh" name="default_vehicle_id">
                                <option value="">-- No Vehicle Assigned --</option>
                                <?php foreach ($vehicles as $veh): ?>
                                    <option value="<?= $veh['id'] ?>"><?= htmlspecialchars($veh['plate_number']) ?> (<?= htmlspecialchars($veh['make_model'] ?: $veh['vehicle_type']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">Home Hub / Depot</label>
                            <select class="form-select form-select-sm" id="drv_branch" name="home_branch_id">
                                <option value="">-- Central Hub --</option>
                                <?php foreach ($branches as $br): ?>
                                    <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSaveDriver">
                        <i class="ti ti-check me-1"></i>Save Driver Record
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script>
function openDriverModal() {
    $('#drv_id').val('0');
    $('#drv_name').val('');
    $('#drv_phone').val('');
    $('#drv_email').val('');
    $('#drv_nat_id').val('');
    $('#drv_lic_no').val('');
    $('#drv_lic_cls').val('B');
    $('#drv_status').val('available');
    $('#drv_veh').val('');
    $('#drv_branch').val('');
    $('#drvModalTitle').html('<i class="ti ti-id-badge text-primary me-2"></i>Register Driver / Courier');
    $('#modalDriver').modal('show');
}

function editDriver(d) {
    $('#drv_id').val(d.id);
    $('#drv_name').val(d.name);
    $('#drv_phone').val(d.phone);
    $('#drv_email').val(d.email);
    $('#drv_nat_id').val(d.national_id);
    $('#drv_lic_no').val(d.license_number);
    $('#drv_lic_cls').val(d.license_classes);
    $('#drv_status').val(d.status);
    $('#drv_veh').val(d.default_vehicle_id);
    $('#drv_branch').val(d.home_branch_id);
    $('#drvModalTitle').html('<i class="ti ti-edit text-primary me-2"></i>Edit Driver: ' + d.name);
    $('#modalDriver').modal('show');
}

$(document).ready(function() {
    $('#driverForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveDriver');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var data = $(this).serialize() + '&action=save_driver';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Driver Record');
            if (res.success) {
                $('#modalDriver').modal('hide');
                if (window.AppAlert) {
                    AppAlert.success(res.message).then(function() { location.reload(); });
                } else {
                    if (window.__vcNativeAlert) { window.__vcNativeAlert(res.message); }
                    location.reload();
                }
            } else {
                if (window.AppAlert) {
                    AppAlert.error(res.message || 'Could not save this driver record.');
                } else if (window.__vcNativeAlert) {
                    window.__vcNativeAlert(res.message || 'Could not save this driver record.');
                }
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Driver Record');
            if (window.AppAlert) {
                AppAlert.error('Could not reach the logistics server. Please try again.', 'Network Error');
            } else if (window.__vcNativeAlert) {
                window.__vcNativeAlert('Network connection error.');
            }
        });
    });
});
</script>
