<!-- ======================================================== -->
<!-- REUSABLE LOGISTICS MODALS                                -->
<!-- ======================================================== -->

<!-- MODAL: RAPID HUB BARCODE SCANNER -->
<div class="modal fade" id="modalBarcodeScanner" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fs-15"><i class="ti ti-scan me-2"></i>Rapid Hub Barcode Intake &amp; Dispatch</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="barcodeScanForm">
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Scanning Action</label>
                        <select class="form-select" id="scan_action_type" required>
                            <option value="receive_hub">Receive into Sorting Facility (Intake)</option>
                            <option value="out_for_delivery">Dispatch to Final-Mile Courier (Out for Delivery)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Facility / Hub Location</label>
                        <input type="text" class="form-control" id="scan_hub_location" value="Central Sorting Hub" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Barcode / Waybill #</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="ti ti-barcode"></i></span>
                            <input type="text" class="form-control form-control-lg fw-bold" id="scan_barcode_input" placeholder="Scan or type e.g. WB-202611-0001" autofocus required>
                        </div>
                        <small class="text-muted font-11">Works with USB/Bluetooth physical barcode scanners &amp; keyboards.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSubmitScan">
                        <i class="ti ti-check me-1"></i>Process Scan Check-In
                    </button>
                </form>

                <div id="scanFeedback" class="mt-3" style="display: none;"></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: SHIPMENT DETAILS & TRACKING TIMELINE -->
<div class="modal fade" id="modalViewShipment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold" id="viewShipmentTitle"><i class="ti ti-package text-primary me-2"></i>Consignment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewShipmentBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Loading shipment tracking information...</div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <a href="#" id="viewPrintBtn" target="_blank" class="btn btn-outline-dark"><i class="ti ti-printer me-1"></i>Print Waybill</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: UPDATE STATUS / MILESTONE -->
<div class="modal fade" id="modalUpdateStatus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-15 fw-bold"><i class="ti ti-progress text-primary me-2"></i>Update Consignment Milestone</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="updateStatusForm">
                    <input type="hidden" id="up_shipment_id" name="shipment_id">
                    <div class="mb-3">
                        <label class="form-label text-muted font-12">Waybill Number</label>
                        <div class="fw-bold font-16 text-primary" id="up_waybill_text">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">New Status</label>
                        <select class="form-select" id="up_status" name="status" required>
                            <option value="picked_up">Picked Up from Shipper</option>
                            <option value="received_at_hub">Received at Sorting Hub</option>
                            <option value="in_transit">In Transit / On Road</option>
                            <option value="at_destination_hub">Arrived at Destination Depot</option>
                            <option value="out_for_delivery">Out for Delivery (Assigned to Courier)</option>
                            <option value="failed_attempt">Delivery Attempt Failed / On Hold</option>
                            <option value="returned">Returned to Sender (RTO)</option>
                            <option value="cancelled">Cancelled / Voided</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Current Hub / Location</label>
                        <input type="text" class="form-control" id="up_location" name="location" placeholder="e.g. Mombasa Road Hub, Bay #4">
                    </div>
                    <div class="mb-3" id="driverAssignRow">
                        <label class="form-label fw-semibold font-13">Assign Courier / Driver (Optional)</label>
                        <select class="form-select" id="up_driver" name="assigned_driver_id">
                            <option value="">-- Leave Unassigned --</option>
                            <?php 
                            if (!empty($driversList)) {
                                foreach ($driversList as $d) {
                                    echo '<option value="' . $d['id'] . '">' . htmlspecialchars($d['name']) . ' (' . htmlspecialchars($d['phone']) . ')</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Staff Notes / Milestone Comment</label>
                        <textarea class="form-control" id="up_notes" name="notes" rows="2" placeholder="e.g. Scanned into sorting bin B-12"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="btnSaveStatus">
                        <i class="ti ti-check me-1"></i>Save Status Update
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: PROOF OF DELIVERY (POD) CAPTURE -->
<div class="modal fade" id="modalRecordPod" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fs-15"><i class="ti ti-signature me-2"></i>Record Proof of Delivery (POD)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="recordPodForm">
                    <input type="hidden" id="pod_shipment_id" name="shipment_id">
                    <div class="mb-3 pb-2 border-bottom">
                        <div class="text-muted font-11">Consignment Waybill:</div>
                        <div class="fw-bold font-16 text-dark" id="pod_waybill_text">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Recipient Full Name *</label>
                        <input type="text" class="form-control" id="pod_recipient_name" name="pod_recipient_name" required placeholder="e.g. Jane Doe">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">Recipient Phone</label>
                            <input type="text" class="form-control" id="pod_recipient_phone" name="pod_recipient_phone" placeholder="+254...">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold font-13">National ID / Passport</label>
                            <input type="text" class="form-control" id="pod_recipient_id_no" name="pod_recipient_id_no" placeholder="ID Number">
                        </div>
                    </div>
                    <div class="mb-3" id="podCodRow" style="display: none;">
                        <label class="form-label fw-semibold font-13 text-danger">Cash On Delivery (COD) Collected (KES) *</label>
                        <input type="number" step="0.01" class="form-control fw-bold border-danger text-danger font-16" id="pod_cod_collected" name="cod_collected">
                        <small class="text-muted font-11">Record cash/M-Pesa collected from customer at doorstep.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Delivery Notes / Remarks</label>
                        <textarea class="form-control" id="pod_notes" name="pod_notes" rows="2" placeholder="e.g. Handed over at 3rd floor reception"></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" id="btnSavePod">
                        <i class="ti ti-check me-1"></i>Confirm Successful Delivery
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Shared Logistics Notifications & Actions (modern alerts provided by
// assets/js/modern-alerts.js — AppAlert, with a native-alert last resort)
if (typeof LogisticsNotify === 'undefined') {
    var LogisticsNotify = {
        success: function(msg) {
            if (typeof AppAlert !== 'undefined') {
                AppAlert.success(msg);
            } else if (window.__vcNativeAlert) {
                window.__vcNativeAlert(msg);
            }
        },
        error: function(msg) {
            if (typeof AppAlert !== 'undefined') {
                AppAlert.error(msg);
            } else if (window.__vcNativeAlert) {
                window.__vcNativeAlert(msg);
            }
        }
    };
}

// Shared trip-status action used by the dashboard and trips pages.
// Defined here (once) so pages never re-declare it — a stray copy outside
// a script tag is what previously printed raw JS at the bottom of the
// dashboard. Uses the modern AppAlert confirmation dialog.
function updateTripStatus(tripId, status) {
    var label = String(status || '').toUpperCase().replace(/_/g, ' ');
    var message = 'Are you sure you want to change the status of this trip to: ' + label + '?';

    function proceed() {
        $.post('ajax/logistics_handler.php', {
            action: 'update_trip_status',
            trip_id: tripId,
            status: status
        }, function(res) {
            if (res.success) {
                if (window.AppAlert) {
                    AppAlert.success(res.message, 'Trip Updated').then(function() { location.reload(); });
                } else {
                    LogisticsNotify.success(res.message);
                    setTimeout(function() { location.reload(); }, 600);
                }
            } else {
                if (window.AppAlert) {
                    AppAlert.error(res.message || 'Could not update the trip status.');
                } else {
                    LogisticsNotify.error(res.message);
                }
            }
        }, 'json').fail(function() {
            if (window.AppAlert) {
                AppAlert.error('Could not reach the logistics server. Please try again.', 'Network Error');
            } else {
                LogisticsNotify.error('Network connection error.');
            }
        });
    }

    if (window.AppAlert) {
        AppAlert.confirm({
            icon: 'question',
            title: 'Change Trip Status?',
            text: message,
            confirmText: 'Yes, Continue',
            cancelText: 'Cancel'
        }).then(function(result) { if (result.isConfirmed) { proceed(); } });
    } else if (window.AppConfirm) {
        window.AppConfirm({ title: 'Change Trip Status?', text: message, confirmText: 'Yes, Continue', cancelText: 'Cancel' }).then(function (ok) { if (ok) proceed(); });
    }
}

// NOTE: this file is included before the page footer on some pages, i.e.
// before jQuery exists. Registering with $(document).ready here would throw at parse
// time and silently lose every handler below. DOMContentLoaded fires after
// the footer scripts have run, so jQuery is guaranteed to be available.
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;

    // Rapid Barcode Scanner
    $('#barcodeScanForm').off('submit').on('submit', function(e) {
        e.preventDefault();
        var code = $('#scan_barcode_input').val().trim();
        var act = $('#scan_action_type').val();
        var loc = $('#scan_hub_location').val().trim();
        if (!code) return;

        $('#btnSubmitScan').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Processing...');

        $.post('ajax/logistics_handler.php', {
            action: 'scan_barcode',
            barcode: code,
            action_type: act,
            hub_location: loc
        }, function(res) {
            $('#btnSubmitScan').prop('disabled', false).html('<i class="ti ti-check me-1"></i>Process Scan Check-In');
            if (res.success) {
                $('#scanFeedback').html(`
                    <div class="alert alert-success border-0 shadow-sm py-2 px-3 mb-0">
                        <div class="fw-bold"><i class="ti ti-circle-check me-1"></i>${res.message}</div>
                        <div class="small font-11 text-dark mt-1">Recipient: ${res.shipment.receiver_name} | Dest: ${res.shipment.destination} | ${res.shipment.weight} KG</div>
                    </div>
                `).show();
                $('#scan_barcode_input').val('').focus();
            } else {
                $('#scanFeedback').html(`
                    <div class="alert alert-danger border-0 shadow-sm py-2 px-3 mb-0">
                        <i class="ti ti-alert-triangle me-1"></i>${res.message}
                    </div>
                `).show();
            }
        }, 'json').fail(function() {
            $('#btnSubmitScan').prop('disabled', false).html('<i class="ti ti-check me-1"></i>Process Scan Check-In');
            LogisticsNotify.error('Network connection error.');
        });
    });

    // Update Status Modal Submit
    $('#updateStatusForm').off('submit').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveStatus');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var data = $(this).serialize() + '&action=update_shipment_status';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Status Update');
            if (res.success) {
                $('#modalUpdateStatus').modal('hide');
                LogisticsNotify.success(res.message);
                setTimeout(function() { location.reload(); }, 600);
            } else {
                LogisticsNotify.error(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Status Update');
            LogisticsNotify.error('Network failure updating milestone.');
        });
    });

    // Record POD Submit
    $('#recordPodForm').off('submit').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSavePod');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Recording Delivery...');

        var data = $(this).serialize() + '&action=record_pod';
        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Confirm Successful Delivery');
            if (res.success) {
                $('#modalRecordPod').modal('hide');
                LogisticsNotify.success(res.message);
                setTimeout(function() { location.reload(); }, 600);
            } else {
                LogisticsNotify.error(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Confirm Successful Delivery');
            LogisticsNotify.error('Network error recording POD.');
        });
    });

    // Auto-open modal if ?view=uuid is passed
    var urlParams = new URLSearchParams(window.location.search);
    var viewParam = urlParams.get('view');
    if (viewParam) {
        viewShipment(viewParam);
    }
});

function viewShipment(uuid) {
    $('#modalViewShipment').modal('show');
    $('#viewShipmentBody').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Loading shipment details...</div></div>');
    $('#viewPrintBtn').attr('href', 'waybill-print/' + uuid);

    $.get('ajax/logistics_handler.php', {
        action: 'get_shipment_details',
        id: uuid
    }, function(res) {
        if (!res.success) {
            $('#viewShipmentBody').html('<div class="alert alert-danger">' + res.message + '</div>');
            return;
        }

        var s = res.shipment;
        var logs = res.logs || [];

        $('#viewShipmentTitle').html('<i class="ti ti-package text-primary me-2"></i>Consignment: ' + s.waybill_number);

        var timelineHtml = '';
        if (logs.length > 0) {
            logs.forEach(function(l) {
                timelineHtml += `
                    <li class="d-flex gap-3 mb-3">
                        <div class="rounded-circle p-1 bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px;">
                            <i class="ti ti-check fs-14"></i>
                        </div>
                        <div>
                            <div class="fw-bold font-13 text-dark">${l.status.replace(/_/g, ' ').toUpperCase()}</div>
                            <div class="text-muted font-12">${l.notes || ''}</div>
                            <div class="font-10 text-muted mt-1"><i class="ti ti-map-pin me-1"></i>${l.location || 'Hub'} &bull; ${l.created_at}</div>
                        </div>
                    </li>
                `;
            });
        }

        var html = `
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-send me-1"></i>Shipper (Sender)</h6>
                        <div><strong>Name:</strong> ${s.sender_name}</div>
                        <div><strong>Phone:</strong> ${s.sender_phone}</div>
                        <div><strong>Address:</strong> ${s.sender_address || s.sender_city || 'N/A'}</div>
                        <div><strong>Origin Hub:</strong> ${s.origin_branch_name || s.origin_zone_name || 'Central Hub'}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-map-pin me-1"></i>Consignee (Receiver)</h6>
                        <div><strong>Name:</strong> ${s.receiver_name}</div>
                        <div><strong>Phone:</strong> ${s.receiver_phone}</div>
                        <div><strong>Address:</strong> ${s.receiver_address || s.receiver_city || 'N/A'}</div>
                        <div><strong>Destination Hub:</strong> ${s.dest_branch_name || s.dest_zone_name || 'N/A'}</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="p-3 border rounded-3 text-center">
                        <div class="text-muted font-11">Chargeable Weight</div>
                        <div class="fw-bold font-18 text-dark">${s.chargeable_weight_kg} KG</div>
                        <small class="text-muted font-10">Actual: ${s.actual_weight_kg}kg | Vol: ${s.volumetric_weight_kg}kg</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border rounded-3 text-center">
                        <div class="text-muted font-11">Payment Mode</div>
                        <div class="fw-bold font-16 text-primary">${s.payment_mode.toUpperCase()}</div>
                        <small class="badge bg-light text-dark border font-10">${s.payment_status.toUpperCase()}</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border rounded-3 text-center">
                        <div class="text-muted font-11">Total Shipping Fee</div>
                        <div class="fw-bold font-18 text-success">KES ${parseFloat(s.total_charges).toLocaleString(undefined, {minimumFractionDigits: 2})}</div>
                        ${s.cod_amount > 0 ? '<small class="text-danger fw-bold font-10">COD: KES ' + parseFloat(s.cod_amount).toLocaleString(undefined, {minimumFractionDigits: 2}) + '</small>' : ''}
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-3"><i class="ti ti-timeline text-primary me-2"></i>Milestone Tracking Events</h6>
            <ul class="list-unstyled mb-0 ps-2">${timelineHtml}</ul>
        `;

        $('#viewShipmentBody').html(html);
    }, 'json');
}

function openUpdateStatusModal(id, waybill, curStatus) {
    $('#up_shipment_id').val(id);
    $('#up_waybill_text').text(waybill);
    $('#up_status').val(curStatus);
    $('#modalUpdateStatus').modal('show');
}

function openPodModal(id, waybill, codAmount) {
    $('#pod_shipment_id').val(id);
    $('#pod_waybill_text').text(waybill);
    if (codAmount > 0) {
        $('#podCodRow').show();
        $('#pod_cod_collected').val(parseFloat(codAmount).toFixed(2));
    } else {
        $('#podCodRow').hide();
        $('#pod_cod_collected').val('0');
    }
    $('#modalRecordPod').modal('show');
}
</script>
