<?php
/**
 * V-Commerce - Create Line-Haul Trip & Dispatch Manifest
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Fetch available vehicles
$vStmt = $pdo->prepare("SELECT id, plate_number, vehicle_type, make_model, max_payload_kg FROM logistics_vehicles WHERE tenant_id = ? AND status != 'out_of_service' ORDER BY plate_number ASC");
$vStmt->execute([$tenant_id]);
$vehicles = $vStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch drivers
$dStmt = $pdo->prepare("SELECT id, name, phone, default_vehicle_id FROM logistics_drivers WHERE tenant_id = ? AND status != 'suspended' ORDER BY name ASC");
$dStmt->execute([$tenant_id]);
$drivers = $dStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active branches
$bStmt = $pdo->prepare("SELECT id, name, address, phone FROM branches WHERE tenant_id = ? AND status = 1 ORDER BY name ASC");
$bStmt->execute([$tenant_id]);
$branches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active logistics zones
$zStmt = $pdo->prepare("SELECT id, name, code FROM logistics_zones WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC");
$zStmt->execute([$tenant_id]);
$zones = $zStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch shipments available for manifesting (status IN 'booked', 'received_at_hub', 'picked_up') and not already on active trip
$sStmt = $pdo->prepare("
    SELECT s.*, 
           oz.name as origin_zone_name, dz.name as dest_zone_name,
           ob.name as origin_branch_name, db.name as dest_branch_name
    FROM logistics_shipments s
    LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
    LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
    LEFT JOIN branches ob ON s.origin_branch_id = ob.id
    LEFT JOIN branches db ON s.dest_branch_id = db.id
    WHERE s.tenant_id = ? AND s.current_status IN ('booked', 'received_at_hub', 'picked_up') AND (s.trip_id IS NULL OR s.trip_id = 0)
    ORDER BY s.id DESC
");
$sStmt->execute([$tenant_id]);
$availableShipments = $sStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-route text-primary me-2"></i>Build Line-Haul Trip Manifest</h4>
                    <p class="text-muted mb-0 small">Select carrier vehicle, driver, and consolidate packages into an official highway manifest.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-trips') ?>" class="btn btn-outline-secondary">
                        <i class="ti ti-arrow-left me-1"></i>Back to Trips
                    </a>
                </div>
            </div>
        </div>

        <form id="createTripForm">
            <div class="row g-4">
                <!-- Left: Route, Vehicle, Driver -->
                <div class="col-xl-4 col-12">
                    <div class="card shadow-sm border-0 rounded-3 mb-4 sticky-top" style="top: 20px;">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="fw-bold mb-0 text-primary"><i class="ti ti-truck me-2"></i>Trip Dispatch Parameters</h6>
                        </div>
                        <div class="card-body p-4">
                            <!-- Route -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Origin Hub / Depot *</label>
                                <select class="form-select hub-selector" id="sel_origin_hub" data-target="origin" required>
                                    <option value="">-- Select Origin Hub / Depot --</option>
                                    <?php if (!empty($branches)): ?>
                                        <optgroup label="Branches / Depots">
                                            <?php foreach ($branches as $idx => $b): ?>
                                                <option value="branch:<?= $b['id'] ?>" data-branch-id="<?= $b['id'] ?>" data-hub-name="<?= htmlspecialchars($b['name']) ?>" <?= $idx === 0 ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($b['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php if (!empty($zones)): ?>
                                        <optgroup label="Delivery Zones / Cities">
                                            <?php foreach ($zones as $z): ?>
                                                <option value="zone:<?= $z['id'] ?>" data-branch-id="" data-hub-name="<?= htmlspecialchars($z['name']) ?>">
                                                    <?= htmlspecialchars($z['name']) ?><?= !empty($z['code']) ? ' (' . htmlspecialchars($z['code']) . ')' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <option value="__custom__">+ Other / Enter Custom Hub...</option>
                                </select>
                                <input type="text" class="form-control mt-2" id="inp_origin_custom" placeholder="Enter custom origin hub / depot name" style="display: none;">
                                <input type="hidden" name="origin_branch_id" id="inp_origin_branch_id" value="<?= !empty($branches) ? (int)$branches[0]['id'] : '' ?>">
                                <input type="hidden" name="origin_hub_name" id="inp_origin_hub_name" value="<?= !empty($branches) ? htmlspecialchars($branches[0]['name']) : '' ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Destination Hub / Depot *</label>
                                <select class="form-select hub-selector" id="sel_dest_hub" data-target="dest" required>
                                    <option value="">-- Select Destination Hub / Depot --</option>
                                    <?php if (!empty($branches)): ?>
                                        <optgroup label="Branches / Depots">
                                            <?php foreach ($branches as $b): ?>
                                                <option value="branch:<?= $b['id'] ?>" data-branch-id="<?= $b['id'] ?>" data-hub-name="<?= htmlspecialchars($b['name']) ?>">
                                                    <?= htmlspecialchars($b['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php if (!empty($zones)): ?>
                                        <optgroup label="Delivery Zones / Cities">
                                            <?php foreach ($zones as $z): ?>
                                                <option value="zone:<?= $z['id'] ?>" data-branch-id="" data-hub-name="<?= htmlspecialchars($z['name']) ?>">
                                                    <?= htmlspecialchars($z['name']) ?><?= !empty($z['code']) ? ' (' . htmlspecialchars($z['code']) . ')' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <option value="__custom__">+ Other / Enter Custom Hub...</option>
                                </select>
                                <input type="text" class="form-control mt-2" id="inp_dest_custom" placeholder="Enter custom destination hub / depot name" style="display: none;">
                                <input type="hidden" name="dest_branch_id" id="inp_dest_branch_id" value="">
                                <input type="hidden" name="dest_hub_name" id="inp_dest_hub_name" value="">
                            </div>

                            <!-- Vehicle -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Carrier Vehicle *</label>
                                <select class="form-select" name="vehicle_id" id="sel_trip_vehicle" required>
                                    <option value="" data-payload="0">-- Select Carrier Vehicle --</option>
                                    <?php foreach ($vehicles as $veh): ?>
                                        <option value="<?= $veh['id'] ?>" data-payload="<?= (float)$veh['max_payload_kg'] ?>">
                                            <?= htmlspecialchars($veh['plate_number']) ?> - <?= htmlspecialchars($veh['make_model'] ?: $veh['vehicle_type']) ?> (Max: <?= number_format((float)$veh['max_payload_kg']) ?> KG)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Driver -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Assigned Driver / Crew *</label>
                                <select class="form-select" name="driver_id" id="sel_trip_driver" required>
                                    <option value="">-- Select Driver --</option>
                                    <?php foreach ($drivers as $drv): ?>
                                        <option value="<?= $drv['id'] ?>" data-veh="<?= (int)$drv['default_vehicle_id'] ?>">
                                            <?= htmlspecialchars($drv['name']) ?> (<?= htmlspecialchars($drv['phone']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Scheduled Departure -->
                            <div class="mb-3">
                                <label class="form-label font-13">Scheduled Departure Time</label>
                                <input type="datetime-local" class="form-control" name="scheduled_departure" value="<?= date('Y-m-d\TH:i') ?>">
                            </div>

                            <!-- Manifest Live Payload Gauge -->
                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <div class="d-flex justify-content-between mb-1 font-12 text-muted">
                                    <span>Selected Packages:</span>
                                    <span class="fw-bold text-dark font-13" id="gauge_count">0 Shipments</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1 font-12 text-muted">
                                    <span>Total Manifest Weight:</span>
                                    <span class="fw-bold text-primary font-14" id="gauge_weight">0.0 KG</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 font-12 text-muted">
                                    <span>Vehicle Max Capacity:</span>
                                    <span class="fw-bold text-dark font-13" id="gauge_max">0.0 KG</span>
                                </div>

                                <!-- Progress bar -->
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar" id="payload_bar" style="width: 0%;"></div>
                                </div>
                                <div id="overloadAlert" class="alert alert-danger font-11 py-1 px-2 mt-2 mb-0" style="display: none;">
                                    <i class="ti ti-alert-triangle me-1"></i>Warning: Manifest payload exceeds vehicle capacity!
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label font-13">Trip Notes / Instructions</label>
                                <textarea class="form-control" name="notes" rows="2" placeholder="e.g. Highway trunk line via Voi checkpoint"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold fs-15 shadow-sm" id="btnSubmitTrip">
                                <i class="ti ti-clipboard-check me-1"></i>Generate Trip Manifest
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: Selectable Shipments Table -->
                <div class="col-xl-8 col-12">
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-packages text-primary me-2"></i>Consignments Waiting for Line-Haul Dispatch</h6>
                                <small class="text-muted">Check packages to include on this highway manifest</small>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAll">
                                    <i class="ti ti-check-all me-1"></i>Select All
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnDeselectAll">
                                    Clear
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($availableShipments)): ?>
                            <div class="table-responsive" style="max-height: 650px;">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light font-12 text-muted sticky-top">
                                        <tr>
                                            <th style="width: 40px;" class="text-center">Select</th>
                                            <th>Waybill #</th>
                                            <th>Destination</th>
                                            <th>Recipient</th>
                                            <th>Pieces</th>
                                            <th>Weight</th>
                                            <th>Payment Mode</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($availableShipments as $s): ?>
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input shipment-check" name="shipment_ids[]" value="<?= $s['id'] ?>" data-weight="<?= (float)$s['chargeable_weight_kg'] ?>" data-pieces="<?= (int)$s['piece_count'] ?>" style="cursor: pointer; width: 18px; height: 18px;">
                                            </td>
                                            <td>
                                                <span class="fw-bold text-primary font-13"><?= htmlspecialchars($s['waybill_number']) ?></span>
                                                <div class="font-10 text-muted"><?= strtoupper($s['service_type']) ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($s['receiver_city'] ?: ($s['dest_branch_name'] ?: 'Destination')) ?></div>
                                                <small class="text-muted font-10"><?= htmlspecialchars($s['dest_zone_name'] ?: '') ?></small>
                                            </td>
                                            <td>
                                                <div class="text-dark font-13"><?= htmlspecialchars($s['receiver_name']) ?></div>
                                                <small class="text-muted font-10"><?= htmlspecialchars($s['receiver_phone']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border font-11"><?= (int)$s['piece_count'] ?> pc(s)</span>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark font-13"><?= number_format((float)$s['chargeable_weight_kg'], 1) ?> KG</div>
                                            </td>
                                            <td>
                                                <?php if ($s['payment_mode'] === 'cod'): ?>
                                                    <span class="badge bg-danger-subtle text-danger font-10">COD: KES <?= number_format((float)$s['cod_amount']) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-dark border font-10"><?= strtoupper($s['payment_mode']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-package-off fs-36 text-muted mb-2 d-block"></i>
                                <h5>No unassigned consignments waiting in depot.</h5>
                                <p class="small text-muted">Book new consignments first before creating a trip manifest.</p>
                                <a href="<?= url('create-shipment') ?>" class="btn btn-primary btn-sm mt-2">
                                    <i class="ti ti-circle-plus me-1"></i>Book New Consignment
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
$(document).ready(function() {
    // Dynamic Hub / Depot Dropdown + Custom Input Handler
    function syncHubField(target) {
        var $sel = $('#sel_' + target + '_hub');
        var $custom = $('#inp_' + target + '_custom');
        var $branchId = $('#inp_' + target + '_branch_id');
        var $hubName = $('#inp_' + target + '_hub_name');
        var val = $sel.val();

        if (val === '__custom__') {
            $custom.show().prop('required', true).focus();
            $branchId.val('');
            $hubName.val($.trim($custom.val()));
        } else if (val) {
            var $opt = $sel.find(':selected');
            $custom.hide().prop('required', false).val('');
            $branchId.val($opt.data('branch-id') || '');
            $hubName.val($opt.data('hub-name') || '');
        } else {
            $custom.hide().prop('required', false).val('');
            $branchId.val('');
            $hubName.val('');
        }
    }

    $('.hub-selector').on('change', function() {
        syncHubField($(this).data('target'));
    });

    $('#inp_origin_custom, #inp_dest_custom').on('input', function() {
        var target = this.id === 'inp_origin_custom' ? 'origin' : 'dest';
        $('#inp_' + target + '_hub_name').val($.trim($(this).val()));
    });

    // Initialize hub fields on load
    syncHubField('origin');
    syncHubField('dest');

    // Select vehicle -> update max payload & check driver
    $('#sel_trip_vehicle').on('change', function() {
        updatePayloadGauge();
    });

    // Auto-select vehicle when driver is chosen
    $('#sel_trip_driver').on('change', function() {
        var defaultVeh = $(this).find(':selected').data('veh');
        if (defaultVeh && !$('#sel_trip_vehicle').val()) {
            $('#sel_trip_vehicle').val(defaultVeh).trigger('change');
        }
    });

    // Checkbox changes (delegated for reliability)
    $(document).on('change', '.shipment-check', function() {
        updatePayloadGauge();
    });

    $('#btnSelectAll').on('click', function() {
        $('.shipment-check').prop('checked', true);
        updatePayloadGauge();
    });

    $('#btnDeselectAll').on('click', function() {
        $('.shipment-check').prop('checked', false);
        updatePayloadGauge();
    });

    function updatePayloadGauge() {
        var totalWeight = 0;
        var count = 0;

        $('.shipment-check:checked').each(function() {
            totalWeight += parseFloat($(this).attr('data-weight')) || 0;
            count++;
        });

        var maxPayload = parseFloat($('#sel_trip_vehicle').find(':selected').attr('data-payload')) || 0;

        $('#gauge_count').text(count + (count === 1 ? ' Shipment' : ' Shipments'));
        $('#gauge_weight').text(totalWeight.toFixed(1) + ' KG');
        $('#gauge_max').text(maxPayload > 0 ? maxPayload.toLocaleString() + ' KG' : '0.0 KG');

        if (maxPayload > 0) {
            var pct = Math.min(100, Math.round((totalWeight / maxPayload) * 100));
            $('#payload_bar').css('width', pct + '%').text(pct + '%');

            if (totalWeight > maxPayload) {
                $('#payload_bar').removeClass('bg-success bg-warning').addClass('bg-danger');
                $('#overloadAlert').show();
            } else if (pct > 80) {
                $('#payload_bar').removeClass('bg-success bg-danger').addClass('bg-warning');
                $('#overloadAlert').hide();
            } else {
                $('#payload_bar').removeClass('bg-warning bg-danger').addClass('bg-success');
                $('#overloadAlert').hide();
            }
        } else {
            $('#payload_bar').css('width', '0%').text('');
            $('#overloadAlert').hide();
        }
    }

    updatePayloadGauge();

    // Submit form
    $('#createTripForm').on('submit', function(e) {
        e.preventDefault();

        // Ensure hub names are synced
        if ($('#sel_origin_hub').val() === '__custom__') {
            $('#inp_origin_hub_name').val($.trim($('#inp_origin_custom').val()));
        }
        if ($('#sel_dest_hub').val() === '__custom__') {
            $('#inp_dest_hub_name').val($.trim($('#inp_dest_custom').val()));
        }

        if (!$('#inp_origin_hub_name').val() || !$('#inp_dest_hub_name').val()) {
            alert('Please select or enter both Origin Hub and Destination Hub.');
            return;
        }

        if ($('.shipment-check:checked').length === 0) {
            alert('Please select at least one consignment to manifest on this trip.');
            return;
        }

        var btn = $('#btnSubmitTrip');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Creating Manifest...');

        var data = $(this).serialize() + '&action=create_trip';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-clipboard-check me-1"></i>Generate Trip Manifest');
            if (res.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Manifest Created!',
                        text: res.message,
                        showCancelButton: true,
                        confirmButtonText: '<i class="ti ti-printer me-1"></i>Print Manifest',
                        cancelButtonText: '<i class="ti ti-list me-1"></i>View Trips',
                        confirmButtonColor: '#0284c7'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.open('manifest-print/' + res.uuid, '_blank');
                            window.location.href = 'logistics-trips';
                        } else {
                            window.location.href = 'logistics-trips';
                        }
                    });
                } else {
                    alert(res.message);
                    window.location.href = 'logistics-trips';
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error', text: res.message });
                } else {
                    alert(res.message);
                }
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-clipboard-check me-1"></i>Generate Trip Manifest');
            alert('Network failure generating manifest.');
        });
    });
});
</script>
