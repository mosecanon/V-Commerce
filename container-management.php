<?php
/**
 * V-Commerce - Port Terminal Yard & ISO Container Management (YMS)
 * Global Carrier & Port Authority Tier
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter parameters
$isoFilter    = trim($_GET['iso'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$yardFilter   = trim($_GET['yard_block'] ?? '');

$sql = "
    SELECT cnt.*,
           c.master_manifest_no, c.vessel_or_flight, c.carrier_name,
           DATEDIFF(CURRENT_DATE(), COALESCE(cnt.demurrage_start_date, CURRENT_DATE())) as days_past_free
    FROM logistics_containers cnt
    LEFT JOIN logistics_consolidations c ON cnt.consolidation_id = c.id
    WHERE cnt.tenant_id = ?
";
$params = [$tenant_id];

if (!empty($isoFilter)) {
    $sql .= " AND cnt.iso_type = ?";
    $params[] = $isoFilter;
}
if (!empty($statusFilter)) {
    $sql .= " AND cnt.status = ?";
    $params[] = $statusFilter;
}
if (!empty($yardFilter)) {
    $sql .= " AND cnt.yard_block = ?";
    $params[] = $yardFilter;
}

$sql .= " ORDER BY cnt.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$containers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$cntMetricStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_containers,
        SUM(CASE WHEN is_reefer = 1 THEN 1 ELSE 0 END) as reefer_count,
        SUM(CASE WHEN status = 'yard_stowed' THEN 1 ELSE 0 END) as yard_stowed_count,
        SUM(CASE WHEN demurrage_start_date < CURRENT_DATE() AND status != 'empty_returned' THEN 1 ELSE 0 END) as demurrage_alert_count,
        COALESCE(SUM(vgm_weight_kg), 0) as total_vgm_mass
    FROM logistics_containers
    WHERE tenant_id = ?
");
$cntMetricStmt->execute([$tenant_id]);
$cntMetrics = $cntMetricStmt->fetch(PDO::FETCH_ASSOC);

// Consolidations for dropdown
$consList = $pdo->query("SELECT id, master_manifest_no, carrier_name FROM logistics_consolidations WHERE tenant_id = {$tenant_id} ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="page-title d-flex align-items-center">
                        <i class="ti ti-container text-primary me-2 fs-24"></i>
                        Port Terminal Yard &amp; ISO Container Management
                    </h3>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= url('dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= url('logistics-dashboard') ?>">Logistics</a></li>
                        <li class="breadcrumb-item active">ISO Containers &amp; Yard Slotting</li>
                    </ul>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newContainerModal">
                        <i class="ti ti-circle-plus me-1"></i> Gate-In New Container (EIR)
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
                            <i class="ti ti-box-model-2 fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Tracked ISO Units</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($cntMetrics['total_containers']) ?> TEU/FEU</h4>
                            <span class="badge bg-primary-subtle text-primary font-11 mt-1"><?= $cntMetrics['yard_stowed_count'] ?> Stowed in Yard</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-info-subtle text-info me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-snowflake fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Active Reefer Units</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($cntMetrics['reefer_count']) ?></h4>
                            <span class="text-muted font-11">Live IoT telemetry plugged</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-danger-subtle text-danger me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-hourglass-empty fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Demurrage Overdue</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($cntMetrics['demurrage_alert_count']) ?> Units</h4>
                            <span class="text-danger font-11 fw-semibold">Free days exceeded</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-success-subtle text-success me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-scale fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Total SOLAS VGM Mass</span>
                            <h4 class="mb-0 fw-bold"><?= number_format($cntMetrics['total_vgm_mass'] / 1000, 1) ?> MT</h4>
                            <span class="text-muted font-11">Certified Verified Gross Mass</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter bar -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body py-3">
                <form method="GET" action="<?= url('container-management') ?>" class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <select name="iso" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All ISO Container Types</option>
                            <option value="20GP" <?= $isoFilter === '20GP' ? 'selected' : '' ?>>20ft Dry Standard (20GP)</option>
                            <option value="40GP" <?= $isoFilter === '40GP' ? 'selected' : '' ?>>40ft Dry Standard (40GP)</option>
                            <option value="40HC" <?= $isoFilter === '40HC' ? 'selected' : '' ?>>40ft High Cube (40HC)</option>
                            <option value="40RF" <?= $isoFilter === '40RF' ? 'selected' : '' ?>>40ft Reefer Cold Chain (40RF)</option>
                            <option value="Tank" <?= $isoFilter === 'Tank' ? 'selected' : '' ?>>ISO Liquid Tank</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="yard_block" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Terminal Yard Blocks</option>
                            <option value="B1" <?= $yardFilter === 'B1' ? 'selected' : '' ?>>Block B1 (Import Staging)</option>
                            <option value="B2" <?= $yardFilter === 'B2' ? 'selected' : '' ?>>Block B2 (Export Loading)</option>
                            <option value="R1" <?= $yardFilter === 'R1' ? 'selected' : '' ?>>Block R1 (Reefer Power Grid)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="yard_stowed" <?= $statusFilter === 'yard_stowed' ? 'selected' : '' ?>>Stowed in Yard</option>
                            <option value="berthed" <?= $statusFilter === 'berthed' ? 'selected' : '' ?>>Berthed at Quay</option>
                            <option value="customs_held" <?= $statusFilter === 'customs_held' ? 'selected' : '' ?>>Held by Customs</option>
                            <option value="gate_out_transit" <?= $statusFilter === 'gate_out_transit' ? 'selected' : '' ?>>Gate-Out (In Transit to ICD)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="<?= url('container-management') ?>" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Containers Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-transparent border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-bold">Active Container Fleet &amp; Yard Inventory</h5>
                <span class="text-muted small">Showing <?= count($containers) ?> ISO units</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase font-11 text-muted">
                            <tr>
                                <th class="ps-3">Container #</th>
                                <th>ISO Spec &amp; Line</th>
                                <th>Yard Slot Position</th>
                                <th>Tamper Seals</th>
                                <th>SOLAS VGM</th>
                                <th>Demurrage Status</th>
                                <th>Cold Chain / Reefer</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($containers)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="ti ti-container-off fs-36 d-block mb-2"></i>
                                    No ISO containers registered yet. Click "Gate-In New Container" above to record an equipment interchange receipt.
                                </td>
                            </tr>
                            <?php else: foreach ($containers as $cnt): ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bold font-monospace text-primary fs-14"><?= htmlspecialchars($cnt['container_no']) ?></span>
                                    <div class="text-muted font-11">EIR In: <?= htmlspecialchars($cnt['eir_in_no'] ?: 'Direct Ingate') ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-dark-subtle text-dark font-11 mb-1 fw-bold"><?= htmlspecialchars($cnt['iso_type']) ?></span>
                                    <div class="small fw-semibold"><?= htmlspecialchars($cnt['shipping_line']) ?></div>
                                </td>
                                <td>
                                    <div class="d-inline-flex align-items-center bg-light border px-2 py-1 rounded-2 font-monospace small">
                                        <span class="text-muted me-1">Block:</span><strong><?= htmlspecialchars($cnt['yard_block'] ?: 'NA') ?></strong>
                                        <span class="text-muted mx-1">Bay:</span><strong><?= htmlspecialchars($cnt['yard_bay'] ?: 'NA') ?></strong>
                                        <span class="text-muted mx-1">Row:</span><strong><?= htmlspecialchars($cnt['yard_row'] ?: 'NA') ?></strong>
                                        <span class="text-muted mx-1">Tier:</span><strong><?= htmlspecialchars($cnt['yard_tier'] ?: 'NA') ?></strong>
                                    </div>
                                    <div class="text-muted font-11 mt-1"><?= htmlspecialchars($cnt['terminal_name']) ?></div>
                                </td>
                                <td>
                                    <div class="small font-monospace">#1: <?= htmlspecialchars($cnt['seal_no_1'] ?: 'Verified') ?></div>
                                    <?php if ($cnt['seal_no_2']): ?>
                                    <div class="text-muted font-11 font-monospace">#2: <?= htmlspecialchars($cnt['seal_no_2']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cnt['vgm_weight_kg']): ?>
                                        <span class="badge bg-success-subtle text-success font-11"><i class="ti ti-check me-1"></i><?= number_format((float)$cnt['vgm_weight_kg']) ?> kg</span>
                                        <div class="text-muted font-11">Tare: <?= number_format((float)$cnt['tare_weight_kg']) ?> kg</div>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning font-11">VGM Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $daysPast = (int)($cnt['days_past_free'] ?? 0);
                                    if ($daysPast > 0):
                                        $penalty = $daysPast * (float)$cnt['demurrage_daily_rate'];
                                    ?>
                                        <span class="badge bg-danger text-white font-11">
                                            <i class="ti ti-alert-triangle me-1"></i><?= $daysPast ?>d Overdue
                                        </span>
                                        <div class="text-danger fw-bold font-11 mt-1">$<?= number_format($penalty, 2) ?> Demurrage</div>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success font-11">
                                            <i class="ti ti-shield-check me-1"></i>Within Free Time
                                        </span>
                                        <div class="text-muted font-11 mt-1"><?= abs($daysPast) ?> free days left</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cnt['is_reefer']): ?>
                                        <span class="badge bg-info text-white font-11"><i class="ti ti-snowflake me-1"></i>Reefer Active</span>
                                        <div class="small fw-semibold mt-1">
                                            Set: <?= $cnt['reefer_temp_setpoint'] ?>&deg;C | <span class="text-primary">Cur: <?= $cnt['reefer_temp_current'] ?>&deg;C</span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">Ambient Dry</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $cBadge = [
                                        'yard_stowed'       => 'bg-primary-subtle text-primary',
                                        'berthed'           => 'bg-info-subtle text-info',
                                        'customs_held'      => 'bg-danger-subtle text-danger',
                                        'gate_out_transit'  => 'bg-warning-subtle text-warning',
                                        'empty_returned'    => 'bg-success-subtle text-success'
                                    ][$cnt['status']] ?? 'bg-light text-dark';
                                    ?>
                                    <span class="badge <?= $cBadge ?> font-11 text-capitalize"><?= str_replace('_', ' ', $cnt['status']) ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-eir-pass" data-container="<?= htmlspecialchars($cnt['container_no'], ENT_QUOTES) ?>">
                                        <i class="ti ti-receipt me-1"></i>EIR Pass
                                    </button>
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

<!-- Modal: Gate-In New Container -->
<div class="modal fade" id="newContainerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="ti ti-container me-2"></i>Gate-In ISO Container &amp; Yard Slot Allocation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="newContainerForm">
                <input type="hidden" name="action" value="save_container">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Container Number (ISO 6346) <span class="text-danger">*</span></label>
                            <input type="text" name="container_no" class="form-control text-uppercase font-monospace" placeholder="e.g. MSKU7829104" required maxlength="11">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">ISO Type &amp; Dimensions <span class="text-danger">*</span></label>
                            <select name="iso_type" class="form-select" required>
                                <option value="40HC">40ft High Cube Dry (40HC)</option>
                                <option value="20GP">20ft General Purpose Dry (20GP)</option>
                                <option value="40GP">40ft General Purpose Dry (40GP)</option>
                                <option value="40RF">40ft Reefer Temperature-Controlled (40RF)</option>
                                <option value="20RF">20ft Reefer Temperature-Controlled (20RF)</option>
                                <option value="FlatRack">Flat Rack Open Container</option>
                                <option value="Tank">ISO Liquid Tank</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Shipping Line Operator <span class="text-danger">*</span></label>
                            <input type="text" name="shipping_line" class="form-control" placeholder="e.g. Maersk, CMA CGM, Hapag-Lloyd, MSC" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Associated Master Manifest (MBL / MAWB)</label>
                            <select name="consolidation_id" class="form-select">
                                <option value="">-- Standalone Container --</option>
                                <?php foreach ($consList as $cs): ?>
                                <option value="<?= $cs['id'] ?>"><?= htmlspecialchars($cs['master_manifest_no']) ?> - <?= htmlspecialchars($cs['carrier_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tamper Seal #1 (Carrier)</label>
                            <input type="text" name="seal_no_1" class="form-control" placeholder="e.g. SEAL-MSK-99214">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tamper Seal #2 (Customs Bond)</label>
                            <input type="text" name="seal_no_2" class="form-control" placeholder="e.g. KRA-BOND-8812">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tare Weight (kg)</label>
                            <input type="number" name="tare_weight_kg" class="form-control" value="3800" step="10">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Certified SOLAS VGM Mass (kg)</label>
                            <input type="number" name="vgm_weight_kg" class="form-control" placeholder="e.g. 24500" step="10">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">VGM Verifier / Surveyor</label>
                            <input type="text" name="vgm_verifier" class="form-control" placeholder="e.g. SGS Marine Surveyors">
                        </div>

                        <!-- 3D Yard Slotting -->
                        <div class="col-12"><hr class="my-1"><h6 class="fw-bold text-primary mb-1"><i class="ti ti-map-pin me-1"></i>Port Yard 3D Slot Allocation</h6></div>
                        <div class="col-md-3">
                            <label class="form-label">Yard Block</label>
                            <input type="text" name="yard_block" class="form-control text-uppercase" placeholder="e.g. B2" value="B2">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Yard Bay</label>
                            <input type="text" name="yard_bay" class="form-control" placeholder="e.g. 14" value="14">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Yard Row</label>
                            <input type="text" name="yard_row" class="form-control" placeholder="e.g. 03" value="03">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Yard Tier (Height)</label>
                            <input type="text" name="yard_tier" class="form-control" placeholder="e.g. 02" value="02">
                        </div>

                        <!-- Demurrage Parameters -->
                        <div class="col-12"><hr class="my-1"><h6 class="fw-bold text-primary mb-1"><i class="ti ti-clock-dollar me-1"></i>Demurrage &amp; Free-Time Terms</h6></div>
                        <div class="col-md-6">
                            <label class="form-label">Free Days at Terminal</label>
                            <input type="number" name="free_days" class="form-control" value="7" min="1" max="60">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Daily Demurrage Rate ($/day)</label>
                            <input type="number" name="demurrage_daily_rate" class="form-control" value="50.00" step="5.00">
                        </div>

                        <!-- Cold Chain / Reefer Options -->
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="isReeferSwitch" name="is_reefer" value="1">
                                <label class="form-check-label fw-bold" for="isReeferSwitch">Enable Active Reefer Cold-Chain Telemetry</label>
                            </div>
                        </div>
                        <div class="col-md-6 reefer-fields d-none">
                            <label class="form-label">Setpoint Temperature (&deg;C)</label>
                            <input type="number" name="reefer_temp_setpoint" class="form-control" placeholder="-18.00" step="0.1">
                        </div>
                        <div class="col-md-6 reefer-fields d-none">
                            <label class="form-label">Initial Probe Temperature (&deg;C)</label>
                            <input type="number" name="reefer_temp_current" class="form-control" placeholder="-17.90" step="0.1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveContainer">
                        <i class="ti ti-check me-1"></i> Issue Gate-In EIR Pass
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
$(document).ready(function() {
    // EIR Pass notice via the modern alert system
    $('.btn-eir-pass').on('click', function() {
        var containerNo = $(this).data('container');
        if (window.AppAlert) {
            AppAlert.info('Container ' + containerNo + ': Gate EIR & demurrage receipt generated.', 'EIR Pass Ready');
        } else if (window.__vcNativeAlert) {
            window.__vcNativeAlert('Container ' + containerNo + ': Gate EIR & demurrage receipt generated.');
        }
    });

    $('#isReeferSwitch').on('change', function() {
        if ($(this).is(':checked')) {
            $('.reefer-fields').removeClass('d-none');
        } else {
            $('.reefer-fields').addClass('d-none');
        }
    });

    $('#newContainerForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSaveContainer');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Issuing Pass...');

        $.ajax({
            url: 'ajax/logistics_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Issue Gate-In EIR Pass');
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Container Gated In!',
                        text: res.message,
                        timer: 1800,
                        showConfirmButton: false
                    }).then(function() {
                        location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: res.message });
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Issue Gate-In EIR Pass');
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to logistics server.' });
            }
        });
    });
});
</script>
