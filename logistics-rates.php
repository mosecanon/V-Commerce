<?php
/**
 * V-Commerce - Logistics Tariff Rates & Delivery Zones Matrix
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Fetch zones
$zStmt = $pdo->prepare("SELECT * FROM logistics_zones WHERE tenant_id = ? ORDER BY id ASC");
$zStmt->execute([$tenant_id]);
$zones = $zStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch rate matrix
$rStmt = $pdo->prepare("
    SELECT r.*, 
           oz.name as origin_zone_name, oz.code as origin_zone_code,
           dz.name as dest_zone_name, dz.code as dest_zone_code
    FROM logistics_rates r
    JOIN logistics_zones oz ON r.origin_zone_id = oz.id
    JOIN logistics_zones dz ON r.dest_zone_id = dz.id
    WHERE r.tenant_id = ?
    ORDER BY oz.id ASC, dz.id ASC, r.service_type ASC
");
$rStmt->execute([$tenant_id]);
$rates = $rStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-coin text-primary me-2"></i>Tariff Rates &amp; Delivery Zones Matrix</h4>
                    <p class="text-muted mb-0 small">Configure geographical shipping zones, base weight thresholds, incremental rates &amp; COD fees.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-arrow-left me-1"></i>Logistics Center
                    </a>
                    <button type="button" class="btn btn-outline-primary" onclick="openZoneModal()" data-bs-toggle="modal" data-bs-target="#modalZone">
                        <i class="ti ti-map-pin me-1"></i>Add Delivery Zone
                    </button>
                    <button type="button" class="btn btn-primary" onclick="openRateModal()" data-bs-toggle="modal" data-bs-target="#modalRate">
                        <i class="ti ti-circle-plus me-1"></i>Add Tariff Rate Card
                    </button>
                </div>
            </div>
        </div>

        <!-- Zones Overview Cards -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-map text-primary me-2"></i>Configured Geographical Delivery Zones</h6>
                        <span class="badge bg-primary-subtle text-primary font-12"><?= count($zones) ?> Active Zones</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <?php foreach ($zones as $z): ?>
                            <div class="col-xl-3 col-md-6 col-12">
                                <div class="p-3 border rounded-3 bg-light-subtle h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="badge bg-primary text-white font-10"><?= htmlspecialchars($z['code']) ?></span>
                                            <button class="btn btn-sm btn-link text-muted p-0" onclick='editZone(<?= json_encode($z) ?>)'><i class="ti ti-edit"></i></button>
                                        </div>
                                        <h6 class="fw-bold text-dark font-14 mb-1"><?= htmlspecialchars($z['name']) ?></h6>
                                        <p class="text-muted font-11 mb-2"><?= htmlspecialchars($z['description'] ?: 'Standard operational route corridor.') ?></p>
                                    </div>
                                    <small class="text-muted font-10">Status: <span class="text-success fw-bold">Active</span></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rate Matrix Table -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-calculator text-primary me-2"></i>Zone-to-Zone Freight Tariff Schedule</h6>
                <span class="badge bg-light text-dark border font-11"><?= count($rates) ?> Rate Rules</span>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($rates)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light font-12 text-muted">
                            <tr>
                                <th>Route (Origin &rarr; Destination)</th>
                                <th>Service Speed</th>
                                <th>Base Weight Threshold</th>
                                <th>Base Freight Fee</th>
                                <th>Additional Per-KG Rate</th>
                                <th>COD Fee %</th>
                                <th>Est. Delivery Time</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rates as $r): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark font-13">
                                        <?= htmlspecialchars($r['origin_zone_name']) ?>
                                        <i class="ti ti-arrow-right text-muted mx-1"></i>
                                        <?= htmlspecialchars($r['dest_zone_name']) ?>
                                    </div>
                                    <small class="text-muted font-11"><?= htmlspecialchars($r['origin_zone_code']) ?> &rarr; <?= htmlspecialchars($r['dest_zone_code']) ?></small>
                                </td>
                                <td>
                                    <?php if ($r['service_type'] === 'express'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-11">Express Next-Day</span>
                                    <?php elseif ($r['service_type'] === 'same_day'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-11">Same-Day Priority</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border font-11">Standard Ground</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-medium font-13">Up to <?= number_format((float)$r['base_weight_kg'], 1) ?> KG</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary font-14">KES <?= number_format((float)$r['base_rate'], 2) ?></div>
                                </td>
                                <td>
                                    <div class="fw-medium font-13 text-dark">+ KES <?= number_format((float)$r['per_kg_rate'], 2) ?> / KG</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-muted border font-11"><?= number_format((float)$r['cod_fee_percent'], 1) ?>%</span>
                                </td>
                                <td>
                                    <div class="text-muted font-12"><i class="ti ti-clock me-1"></i><?= (int)$r['estimated_delivery_hours'] ?> Hours</div>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary" onclick='editRate(<?= json_encode($r) ?>)'>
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
                    <i class="ti ti-coin-off fs-36 text-muted mb-2 d-block"></i>
                    <h5>No freight rates configured.</h5>
                    <p class="small text-muted">Create pricing formulas between your origin and destination zones.</p>
                    <button class="btn btn-primary btn-sm mt-2" onclick="openRateModal()" data-bs-toggle="modal" data-bs-target="#modalRate">
                        <i class="ti ti-circle-plus me-1"></i>Create First Tariff Rate
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add / Edit Zone -->
<div class="modal fade" id="modalZone" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold" id="zoneModalTitle"><i class="ti ti-map-pin text-primary me-2"></i>Configure Delivery Zone</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="zoneForm">
                    <input type="hidden" id="zone_id" name="zone_id" value="0">
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Zone Name *</label>
                        <input type="text" class="form-control" id="zone_name" name="name" required placeholder="e.g. Western Corridor">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Zone Code *</label>
                        <input type="text" class="form-control text-uppercase" id="zone_code" name="code" required placeholder="e.g. ZONE-W">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-13">Geographical Description / Towns</label>
                        <textarea class="form-control" id="zone_desc" name="description" rows="2" placeholder="e.g. Kisumu, Kakamega, Eldoret &amp; surrounding towns"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSaveZone">
                        <i class="ti ti-check me-1"></i>Save Delivery Zone
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add / Edit Rate -->
<div class="modal fade" id="modalRate" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold" id="rateModalTitle"><i class="ti ti-calculator text-primary me-2"></i>Configure Tariff Rate Card</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="rateForm">
                    <input type="hidden" id="rate_id" name="rate_id" value="0">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Origin Zone *</label>
                            <select class="form-select" id="rate_orig_zone" name="origin_zone_id" required>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Destination Zone *</label>
                            <select class="form-select" id="rate_dest_zone" name="dest_zone_id" required>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Service Speed *</label>
                            <select class="form-select" id="rate_service_type" name="service_type" required>
                                <option value="standard">Standard Ground</option>
                                <option value="express">Express Next-Day</option>
                                <option value="same_day">Same-Day Priority</option>
                                <option value="economy">Economy Bulk Cargo</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Est. Delivery Hours</label>
                            <input type="number" step="1" class="form-control" id="rate_hours" name="estimated_delivery_hours" value="24">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Base Weight (KG) *</label>
                            <input type="number" step="0.5" class="form-control" id="rate_base_wt" name="base_weight_kg" value="2.0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Base Freight Fee (KES) *</label>
                            <input type="number" step="0.01" class="form-control" id="rate_base_fee" name="base_rate" value="300.00" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Per Extra KG Rate (KES) *</label>
                            <input type="number" step="0.01" class="form-control" id="rate_per_kg" name="per_kg_rate" value="35.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label font-13">COD Handling Fee %</label>
                            <input type="number" step="0.1" class="form-control" id="rate_cod_pct" name="cod_fee_percent" value="2.0">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSaveRate">
                        <i class="ti ti-check me-1"></i>Save Tariff Rate
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script>
function openZoneModal() {
    $('#zone_id').val('0');
    $('#zone_name').val('');
    $('#zone_code').val('');
    $('#zone_desc').val('');
    $('#zoneModalTitle').html('<i class="ti ti-map-pin text-primary me-2"></i>Configure Delivery Zone');
    $('#modalZone').modal('show');
}

function editZone(z) {
    $('#zone_id').val(z.id);
    $('#zone_name').val(z.name);
    $('#zone_code').val(z.code);
    $('#zone_desc').val(z.description);
    $('#zoneModalTitle').html('<i class="ti ti-edit text-primary me-2"></i>Edit Zone: ' + z.name);
    $('#modalZone').modal('show');
}

function openRateModal() {
    $('#rate_id').val('0');
    $('#rate_base_wt').val('2.0');
    $('#rate_base_fee').val('300.00');
    $('#rate_per_kg').val('35.00');
    $('#rate_cod_pct').val('2.0');
    $('#rate_hours').val('24');
    $('#rateModalTitle').html('<i class="ti ti-calculator text-primary me-2"></i>Configure Tariff Rate Card');
    $('#modalRate').modal('show');
}

function editRate(r) {
    $('#rate_id').val(r.id);
    $('#rate_orig_zone').val(r.origin_zone_id);
    $('#rate_dest_zone').val(r.dest_zone_id);
    $('#rate_service_type').val(r.service_type);
    $('#rate_base_wt').val(r.base_weight_kg);
    $('#rate_base_fee').val(r.base_rate);
    $('#rate_per_kg').val(r.per_kg_rate);
    $('#rate_cod_pct').val(r.cod_fee_percent);
    $('#rate_hours').val(r.estimated_delivery_hours);
    $('#rateModalTitle').html('<i class="ti ti-edit text-primary me-2"></i>Edit Tariff Rate Card');
    $('#modalRate').modal('show');
}

$(document).ready(function() {
    // Zone Form Submit
    $('#zoneForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveZone');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var data = $(this).serialize() + '&action=save_zone';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Delivery Zone');
            if (res.success) {
                $('#modalZone').modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1500, showConfirmButton: false });
                } else {
                    alert(res.message);
                }
                setTimeout(function() { location.reload(); }, 500);
            } else {
                alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Delivery Zone');
            if (window.AppAlert) { AppAlert.error('Could not reach the logistics server. Please try again.', 'Network Error'); }
        });
    });

    // Rate Form Submit
    $('#rateForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveRate');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var data = $(this).serialize() + '&action=save_rate';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Tariff Rate');
            if (res.success) {
                $('#modalRate').modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1500, showConfirmButton: false });
                } else {
                    alert(res.message);
                }
                setTimeout(function() { location.reload(); }, 500);
            } else {
                alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Tariff Rate');
            if (window.AppAlert) { AppAlert.error('Could not reach the logistics server. Please try again.', 'Network Error'); }
        });
    });
});
</script>
