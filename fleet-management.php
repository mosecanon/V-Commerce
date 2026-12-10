<?php
/**
 * V-Commerce - Fleet & Vehicle Registry
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter
$typeFilter = trim($_GET['type'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT v.*, b.name as branch_name,
           (SELECT COUNT(*) FROM logistics_trips t WHERE t.vehicle_id = v.id) as total_trips
    FROM logistics_vehicles v
    LEFT JOIN branches b ON v.current_branch_id = b.id
    WHERE v.tenant_id = ? AND v.status != 'out_of_service'
";
$params = [$tenant_id];

if (!empty($typeFilter)) {
    $sql .= " AND v.vehicle_type = ?";
    $params[] = $typeFilter;
}
if (!empty($statusFilter)) {
    $sql .= " AND v.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY v.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Branches
$branches = $pdo->query("SELECT id, name FROM branches WHERE tenant_id = {$tenant_id} AND status = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$vCountStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_vehicles,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_count,
        SUM(CASE WHEN status = 'on_trip' THEN 1 ELSE 0 END) as on_trip_count,
        SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance_count,
        SUM(max_payload_kg) as total_payload_capacity
    FROM logistics_vehicles 
    WHERE tenant_id = ? AND status != 'out_of_service'
");
$vCountStmt->execute([$tenant_id]);
$vMetrics = $vCountStmt->fetch(PDO::FETCH_ASSOC);

// Vehicle categories: presets + any custom categories already used by this
// tenant's fleet (so a category typed via "Others" once appears in the
// dropdown from then on). "Others" itself is always offered last.
$presetVehicleCategories = [
    'van'         => 'Cargo Van',
    'motorbike'   => 'Motorbike (Express Courier)',
    'pickup'      => 'Pickup Truck',
    'truck_small' => 'Light Truck (3-5 Tons)',
    'truck_heavy' => 'Heavy Line-Haul Truck (10+ Tons)',
    'trailer'     => 'Semi-Trailer / Container',
];
$vehicleCategories = $presetVehicleCategories;
try {
    $catStmt = $pdo->prepare("SELECT DISTINCT vehicle_type FROM logistics_vehicles WHERE tenant_id = ? AND vehicle_type IS NOT NULL AND vehicle_type <> ''");
    $catStmt->execute([$tenant_id]);
    $customCategories = [];
    foreach ($catStmt->fetchAll(PDO::FETCH_COLUMN) as $usedType) {
        $usedType = trim((string)$usedType);
        if ($usedType === '' || strtolower($usedType) === 'other' || isset($vehicleCategories[$usedType])) {
            continue;
        }
        $customCategories[$usedType] = ucwords(str_replace('_', ' ', $usedType));
    }
    ksort($customCategories);
    $vehicleCategories += $customCategories;
} catch (Exception $e) {
    // Fall back to presets only if the distinct query is unavailable.
}

function getVehicleIcon($type) {
    switch ($type) {
        case 'motorbike': return 'ti-motorbike';
        case 'van': return 'ti-van';
        case 'pickup': return 'ti-truck-loading';
        case 'truck_small': return 'ti-truck';
        case 'truck_heavy': return 'ti-truck-delivery';
        case 'trailer': return 'ti-container';
        default: return 'ti-car';
    }
}
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-steering-wheel text-primary me-2"></i>Fleet &amp; Vehicle Registry</h4>
                    <p class="text-muted mb-0 small">Manage transportation assets, cargo payload capacities, insurance &amp; trip statuses.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-arrow-left me-1"></i>Logistics Center
                    </a>
                    <button type="button" class="btn btn-primary" onclick="openVehicleModal()" data-bs-toggle="modal" data-bs-target="#modalVehicle">
                        <i class="ti ti-circle-plus me-1"></i>Register New Vehicle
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
                            <span class="text-muted small fw-medium">Total Registered Fleet</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= (int)($vMetrics['total_vehicles'] ?? 0) ?></h3>
                            <span class="font-11 text-muted">Active carrier assets</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-truck fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Available in Depot</span>
                            <h3 class="fw-bold mb-0 text-success"><?= (int)($vMetrics['available_count'] ?? 0) ?></h3>
                            <span class="font-11 text-muted">Ready for dispatch</span>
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
                            <span class="text-muted small fw-medium">On Active Trips</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= (int)($vMetrics['on_trip_count'] ?? 0) ?></h3>
                            <span class="font-11 text-muted">Line-haul &amp; delivery</span>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-route fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Combined Payload Capacity</span>
                            <h3 class="fw-bold mb-0 text-primary"><?= number_format((float)($vMetrics['total_payload_capacity'] ?? 0) / 1000, 1) ?> <span class="font-14 fw-normal text-muted">Tons</span></h3>
                            <span class="font-11 text-muted"><?= number_format((float)($vMetrics['total_payload_capacity'] ?? 0)) ?> KG Max Load</span>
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
                <form method="GET" action="<?= url('fleet-management') ?>" class="row g-2 align-items-center">
                    <div class="col-md-4 col-12">
                        <select name="type" class="form-select form-select-sm">
                            <option value="">-- All Vehicle Types --</option>
                            <?php foreach ($vehicleCategories as $catValue => $catLabel): ?>
                            <option value="<?= htmlspecialchars($catValue) ?>" <?= $typeFilter === $catValue ? 'selected' : '' ?>><?= htmlspecialchars($catLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 col-12">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- All Statuses --</option>
                            <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Available (In Hub)</option>
                            <option value="on_trip" <?= $statusFilter === 'on_trip' ? 'selected' : '' ?>>On Road / Trip</option>
                            <option value="maintenance" <?= $statusFilter === 'maintenance' ? 'selected' : '' ?>>In Maintenance / Service</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Filter Fleet</button>
                        <a href="<?= url('fleet-management') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Vehicles Grid / Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-0">
                <?php if (!empty($vehicles)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Plate Number</th>
                                <th>Type &amp; Make / Model</th>
                                <th>Max Payload</th>
                                <th>Cargo Vol</th>
                                <th>Assigned Depot</th>
                                <th>Status</th>
                                <th>Trips Done</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-3 p-2 bg-light text-primary">
                                            <i class="ti <?= getVehicleIcon($v['vehicle_type']) ?> fs-18"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark font-14"><?= htmlspecialchars($v['plate_number']) ?></div>
                                            <small class="text-muted font-11"><?= number_format((float)$v['odometer_km']) ?> KM</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($v['make_model'] ?: 'Standard Carrier') ?></div>
                                    <span class="badge bg-light text-muted border font-10"><?= strtoupper(str_replace('_', ' ', $v['vehicle_type'])) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary font-13"><?= number_format((float)$v['max_payload_kg']) ?> KG</div>
                                </td>
                                <td>
                                    <div class="text-muted font-13"><?= number_format((float)$v['cargo_volume_m3'], 1) ?> m&sup3;</div>
                                </td>
                                <td>
                                    <span class="text-dark font-13"><i class="ti ti-building-warehouse text-muted me-1"></i><?= htmlspecialchars($v['branch_name'] ?: 'Central Hub') ?></span>
                                </td>
                                <td>
                                    <?php if ($v['status'] === 'available'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="ti ti-circle-check me-1"></i>Available</span>
                                    <?php elseif ($v['status'] === 'on_trip'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="ti ti-truck me-1"></i>On Road</span>
                                    <?php elseif ($v['status'] === 'maintenance'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="ti ti-tools me-1"></i>Maintenance</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border px-2 py-1"><?= ucfirst($v['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-12"><?= (int)$v['total_trips'] ?> trips</span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary" onclick='editVehicle(<?= json_encode($v) ?>)'>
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
                    <i class="ti ti-truck-off fs-36 text-muted mb-2 d-block"></i>
                    <h5>No fleet vehicles found.</h5>
                    <p class="small text-muted">Register your courier motorbikes, delivery vans, and line-haul freight trucks.</p>
                    <button class="btn btn-primary btn-sm mt-2" onclick="openVehicleModal()" data-bs-toggle="modal" data-bs-target="#modalVehicle">
                        <i class="ti ti-circle-plus me-1"></i>Register Vehicle
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Vehicle Create / Edit -->
<div class="modal fade" id="modalVehicle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold" id="vehModalTitle"><i class="ti ti-truck text-primary me-2"></i>Register Carrier Vehicle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="vehicleForm">
                    <input type="hidden" id="veh_id" name="vehicle_id" value="0">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Plate / Registration # *</label>
                            <input type="text" class="form-control text-uppercase" id="veh_plate" name="plate_number" required placeholder="e.g. KDD 892M">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Vehicle Category *</label>
                            <select class="form-select" id="veh_type" name="vehicle_type" required>
                                <?php foreach ($vehicleCategories as $catValue => $catLabel): ?>
                                <option value="<?= htmlspecialchars($catValue) ?>"><?= htmlspecialchars($catLabel) ?></option>
                                <?php endforeach; ?>
                                <option value="other">Others</option>
                            </select>
                            <div id="vehTypeCustomWrap" class="mt-2" style="display:none;">
                                <input type="text" class="form-control form-control-sm" id="veh_type_custom" name="vehicle_type_custom" placeholder="Type the vehicle category, e.g. Reefer Van" maxlength="50" autocomplete="off">
                                <small class="text-muted font-11">Your new category will be saved and added to this list for next time.</small>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Make &amp; Model</label>
                        <input type="text" class="form-control" id="veh_make" name="make_model" placeholder="e.g. Isuzu NPR / Toyota Hiace">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Max Payload (KG) *</label>
                            <input type="number" step="10" class="form-control" id="veh_payload" name="max_payload_kg" value="1200" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Cargo Volume (m&sup3;)</label>
                            <input type="number" step="0.1" class="form-control" id="veh_vol" name="cargo_volume_m3" value="10.0">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label font-13">Home Hub / Depot</label>
                            <select class="form-select form-select-sm" id="veh_branch" name="current_branch_id">
                                <option value="">-- Central Hub --</option>
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">Current Status</label>
                            <select class="form-select form-select-sm" id="veh_status" name="status">
                                <option value="available">Available in Hub</option>
                                <option value="on_trip">On Active Trip</option>
                                <option value="maintenance">Under Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label font-12 text-muted">Insurance Expiry Date</label>
                            <input type="date" class="form-control form-control-sm" id="veh_ins" name="insurance_expiry">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-12 text-muted">Odometer (KM)</label>
                            <input type="number" step="1" class="form-control form-control-sm" id="veh_odo" name="odometer_km" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-13">Notes / Operational Remarks</label>
                        <textarea class="form-control" id="veh_notes" name="notes" rows="2" placeholder="e.g. Equipped with GPS tracker, tail-lift fitted"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSaveVehicle">
                        <i class="ti ti-check me-1"></i>Save Vehicle
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script>
function toggleVehicleCustomCategory() {
    if ($('#veh_type').val() === 'other') {
        $('#vehTypeCustomWrap').show();
        $('#veh_type_custom').focus();
    } else {
        $('#vehTypeCustomWrap').hide();
        $('#veh_type_custom').val('');
    }
}

function openVehicleModal() {
    $('#veh_id').val('0');
    $('#veh_plate').val('');
    $('#veh_make').val('');
    $('#veh_payload').val('1200');
    $('#veh_vol').val('10.0');
    $('#veh_status').val('available');
    $('#veh_notes').val('');
    $('#veh_type').val('van');
    $('#veh_type_custom').val('');
    $('#vehTypeCustomWrap').hide();
    $('#veh_branch').val('');
    $('#veh_ins').val('');
    $('#veh_odo').val('0');
    $('#vehModalTitle').html('<i class="ti ti-truck text-primary me-2"></i>Register Carrier Vehicle');
    $('#modalVehicle').modal('show');
}

function editVehicle(v) {
    $('#veh_id').val(v.id);
    $('#veh_plate').val(v.plate_number);

    // Vehicle category: select the stored value, adding it as an option first
    // if it is a custom category that is not in the list yet.
    var typeVal = String(v.vehicle_type || 'van');
    var $typeSel = $('#veh_type');
    var found = false;
    $typeSel.find('option').each(function() { if ($(this).val() === typeVal) { found = true; } });
    if (!found && typeVal !== 'other') {
        var label = typeVal.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
        $typeSel.find('option[value="other"]').before($('<option>', { value: typeVal, text: label }));
    }
    $typeSel.val(typeVal);
    $('#veh_type_custom').val(typeVal === 'other' ? '' : typeVal);
    toggleVehicleCustomCategory();
    if (typeVal !== 'other') { $('#veh_type_custom').val(''); }

    $('#veh_make').val(v.make_model);
    $('#veh_payload').val(v.max_payload_kg);
    $('#veh_vol').val(v.cargo_volume_m3);
    $('#veh_branch').val(v.current_branch_id);
    $('#veh_status').val(v.status);
    $('#veh_ins').val(v.insurance_expiry);
    $('#veh_odo').val(v.odometer_km);
    $('#veh_notes').val(v.notes);
    $('#vehModalTitle').html('<i class="ti ti-edit text-primary me-2"></i>Edit Vehicle: ' + v.plate_number);
    $('#modalVehicle').modal('show');
}

$(document).ready(function() {
    // --- Vehicle Category: "Others" reveals the custom category input ---
    $('#veh_type').on('change', toggleVehicleCustomCategory);

    // --- Vehicle Form Submit ---
    $('#vehicleForm').on('submit', function(e) {
        e.preventDefault();

        if ($('#veh_type').val() === 'other' && !$.trim($('#veh_type_custom').val())) {
            if (window.AppAlert) {
                AppAlert.warning('Please type the vehicle category, or choose one from the list.', 'Vehicle Category Required');
            } else if (window.__vcNativeAlert) {
                window.__vcNativeAlert('Please type the vehicle category, or choose one from the list.');
            }
            $('#veh_type_custom').focus();
            return;
        }

        var btn = $('#btnSaveVehicle');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var data = $(this).serialize() + '&action=save_vehicle';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Vehicle');
            if (res.success) {
                $('#modalVehicle').modal('hide');
                if (window.AppAlert) {
                    AppAlert.success(res.message).then(function() { location.reload(); });
                } else {
                    if (window.__vcNativeAlert) { window.__vcNativeAlert(res.message); }
                    location.reload();
                }
            } else {
                if (window.AppAlert) {
                    AppAlert.error(res.message || 'Could not save this vehicle.');
                } else if (window.__vcNativeAlert) {
                    window.__vcNativeAlert(res.message || 'Could not save this vehicle.');
                }
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Vehicle');
            if (window.AppAlert) {
                AppAlert.error('Could not reach the logistics server. Please try again.', 'Network Error');
            } else if (window.__vcNativeAlert) {
                window.__vcNativeAlert('Network connection error.');
            }
        });
    });
});
</script>
