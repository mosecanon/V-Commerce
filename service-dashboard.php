<?php
/**
 * V-Commerce - Service Operations & Kanban Pipeline Dashboard
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];
$canEditClosed = hasPermission('edit_closed_job_cards');

// Stages definition
$stgStmt = $pdo->prepare("SELECT * FROM service_stages WHERE tenant_id = ? ORDER BY sort_order ASC");
$stgStmt->execute([$tenant_id]);
$stages = $stgStmt->fetchAll(PDO::FETCH_ASSOC);

// If no stages found, fallback default stages
if (empty($stages)) {
    $stages = [
        ['stage_key' => 'received',      'name' => 'Received / Intake',    'color' => '#0284c7', 'bg_color' => '#e0f2fe', 'icon' => 'ti-inbox'],
        ['stage_key' => 'in_progress',   'name' => 'In Progress',          'color' => '#d97706', 'bg_color' => '#fef3c7', 'icon' => 'ti-settings'],
        ['stage_key' => 'quality_check', 'name' => 'Quality Check',        'color' => '#7c3aed', 'bg_color' => '#ede9fe', 'icon' => 'ti-zoom-check'],
        ['stage_key' => 'ready',         'name' => 'Ready for Pickup',     'color' => '#16a34a', 'bg_color' => '#dcfce7', 'icon' => 'ti-package'],
        ['stage_key' => 'delivered',     'name' => 'Delivered / Collected', 'color' => '#0f766e', 'bg_color' => '#ccfbf1', 'icon' => 'ti-truck-delivery']
    ];
}

// Fetch all non-cancelled job cards (or recent 100)
$jStmt = $pdo->prepare("
    SELECT j.*, 
           c.name as customer_name, c.phone as customer_phone,
           u.name as technician_name
    FROM job_cards j
    LEFT JOIN customers c ON j.customer_id = c.id
    LEFT JOIN users u ON j.assigned_to = u.id
    WHERE j.tenant_id = ? AND j.status != 'cancelled'
    ORDER BY j.id DESC
");
$jStmt->execute([$tenant_id]);
$allJobs = $jStmt->fetchAll(PDO::FETCH_ASSOC);

// Group jobs by status
$jobsByStage = [];
foreach ($stages as $stg) {
    $jobsByStage[$stg['stage_key']] = [];
}
foreach ($allJobs as $job) {
    $sk = $job['status'];
    if (isset($jobsByStage[$sk])) {
        $jobsByStage[$sk][] = $job;
    } else {
        $jobsByStage['received'][] = $job;
    }
}

// KPI metrics
$totalActive = count($jobsByStage['received'] ?? []) + count($jobsByStage['in_progress'] ?? []) + count($jobsByStage['quality_check'] ?? []);
$totalReady  = count($jobsByStage['ready'] ?? []);
$totalDelivered = count($jobsByStage['delivered'] ?? []);
$totalBalReady = array_sum(array_column($jobsByStage['ready'] ?? [], 'balance_due'));
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header mb-3">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-layout-kanban text-primary me-2"></i>Service Operations Pipeline</h4>
                    <h6>Visual stage-by-stage work order tracking, technician routing &amp; customer pickup board</h6>
                </div>
            </div>
            <div class="page-btn d-flex align-items-center gap-2">
                <a href="<?= url('service-reports') ?>" class="btn btn-outline-info">
                    <i class="ti ti-chart-bar me-1"></i>Reports
                </a>
                <a href="<?= url('job-cards') ?>" class="btn btn-outline-secondary">
                    <i class="ti ti-list me-1"></i>Table View
                </a>
                <a href="<?= url('create-job-card') ?>" class="btn btn-primary">
                    <i class="ti ti-circle-plus me-1"></i>New Job Intake
                </a>
            </div>
        </div>

        <!-- Metrics Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Active In Pipeline</span>
                            <h3 class="fw-bold mb-0 text-primary"><?= $totalActive ?></h3>
                            <span class="font-11 text-muted">Intake &amp; Processing</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-device-wrench fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Ready For Pickup</span>
                            <h3 class="fw-bold mb-0 text-success"><?= $totalReady ?></h3>
                            <span class="font-11 text-success fw-semibold">Bal: KES <?= number_format($totalBalReady, 0) ?></span>
                        </div>
                        <div class="rounded-3 p-3 bg-success-subtle text-success">
                            <i class="ti ti-package fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Delivered / Collected</span>
                            <h3 class="fw-bold mb-0 text-info"><?= $totalDelivered ?></h3>
                            <span class="font-11 text-muted">Completed jobs</span>
                        </div>
                        <div class="rounded-3 p-3 bg-info-subtle text-info">
                            <i class="ti ti-circle-check fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Service Catalog</span>
                            <h3 class="fw-bold mb-0 text-warning">
                                <a href="<?= url('service-catalog') ?>" class="text-warning text-decoration-none">Manage</a>
                            </h3>
                            <span class="font-11 text-muted">Packages &amp; rates</span>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-tools fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kanban Board Container -->
        <div class="kanban-wrapper" style="overflow-x: auto; padding-bottom: 20px;">
            <div class="d-flex gap-3" style="min-width: 1200px;">
                <?php foreach ($stages as $stg): 
                    $stageKey = $stg['stage_key'];
                    $stageJobs = $jobsByStage[$stageKey] ?? [];
                    $stgCount = count($stageJobs);
                    $color = $stg['color'] ?? '#0284c7';
                    $bgColor = $stg['bg_color'] ?? '#e0f2fe';
                ?>
                <div class="kanban-col flex-fill" style="min-width: 280px; max-width: 340px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; max-height: calc(100vh - 240px);">
                    <!-- Column Header -->
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-white rounded-top" style="border-top: 3px solid <?= $color ?> !important;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="ti <?= htmlspecialchars($stg['icon'] ?: 'ti-circle') ?> fs-16" style="color: <?= $color ?>;"></i>
                            <h6 class="fw-bold mb-0 text-dark fs-14"><?= htmlspecialchars($stg['name']) ?></h6>
                        </div>
                        <span class="badge rounded-pill fw-bold" style="background: <?= $bgColor ?>; color: <?= $color ?>;"><?= $stgCount ?></span>
                    </div>

                    <!-- Column Cards Container -->
                    <div class="kanban-cards p-2 flex-grow-1" style="overflow-y: auto;">
                        <?php if (empty($stageJobs)): ?>
                            <div class="text-center py-4 text-muted small">
                                <i class="ti ti-mood-empty fs-20 mb-1 d-block"></i>
                                No jobs in this stage
                            </div>
                        <?php else:
                            foreach ($stageJobs as $job):
                                $isOverdue = false;
                                if (!in_array($job['status'], ['ready', 'delivered', 'cancelled']) && !empty($job['promised_date'])) {
                                    $isOverdue = (strtotime($job['promised_date']) < time());
                                }

                                $prioBorder = match($job['priority']) {
                                    'urgent' => 'border-start border-danger border-3',
                                    'high'   => 'border-start border-warning border-3',
                                    default  => 'border-start border-primary border-3'
                                };
                        ?>
                        <div class="card shadow-sm border-0 rounded-3 mb-2 kanban-job-card <?= $prioBorder ?>" id="kanban_card_<?= $job['id'] ?>" style="background: #ffffff; transition: transform 0.2s, box-shadow 0.2s;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-bold text-primary font-monospace font-11">
                                        <?= htmlspecialchars($job['job_number']) ?>
                                    </span>
                                    <?php if ($job['priority'] === 'urgent'): ?>
                                        <span class="badge bg-danger text-white font-10">Express</span>
                                    <?php endif; ?>
                                </div>

                                <h6 class="fw-bold text-dark fs-13 mb-1 text-truncate">
                                    <?= htmlspecialchars($job['item_name']) ?>
                                </h6>

                                <?php if (!empty($job['item_identifier'])): ?>
                                    <div class="font-11 text-muted mb-2">
                                        <i class="ti ti-barcode me-1"></i><?= htmlspecialchars($job['item_identifier']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="small text-muted mb-2">
                                    <i class="ti ti-user me-1 text-secondary"></i><?= htmlspecialchars($job['customer_name'] ?? 'Walk-in') ?>
                                    <?php if (!empty($job['customer_phone'])): ?>
                                        <span class="font-11">(<?= htmlspecialchars($job['customer_phone']) ?>)</span>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex align-items-center justify-content-between font-11 mb-2 pt-2 border-top">
                                    <span class="<?= $isOverdue ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <i class="ti ti-clock me-1"></i><?= !empty($job['promised_date']) ? date('d M, H:i', strtotime($job['promised_date'])) : 'No date' ?>
                                    </span>
                                    <span class="fw-bold <?= $job['balance_due'] > 0 ? 'text-danger' : 'text-success' ?>">
                                        <?= $job['balance_due'] > 0 ? 'Bal: KES ' . number_format($job['balance_due'], 0) : 'PAID' ?>
                                    </span>
                                </div>

                                <!-- Card Bottom Controls -->
                                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-icon" onclick="viewJobDetails('<?= $job['uuid'] ?>')" title="View Details">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        <a href="<?= url('job-card-print/' . $job['uuid']) ?>" target="_blank" class="btn btn-outline-secondary btn-icon" title="Print Tag">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                    </div>

                                    <!-- Quick Advance Button -->
                                    <?php
                                    $nextStage = match($job['status']) {
                                        'received'      => 'in_progress',
                                        'in_progress'   => 'quality_check',
                                        'quality_check' => 'ready',
                                        'ready'         => 'delivered',
                                        default         => null
                                    };
                                    if ($nextStage):
                                        $btnLabel = match($nextStage) {
                                            'in_progress'   => 'Start ➔',
                                            'quality_check' => 'To QC ➔',
                                            'ready'         => 'Ready ➔',
                                            'delivered'     => 'Deliver ➔',
                                            default         => 'Next ➔'
                                        };
                                        $btnClass = ($nextStage === 'ready') ? 'btn-success' : 'btn-primary';
                                    ?>
                                    <button type="button" class="btn btn-sm <?= $btnClass ?> py-0 px-2 font-11" onclick="advanceStage(<?= $job['id'] ?>, '<?= $nextStage ?>')">
                                        <?= $btnLabel ?>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Re-use the View Job Details Modal from job-cards.php -->
<div class="modal fade" id="modalViewJob" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="viewJobTitle">
                    <i class="ti ti-clipboard-text text-primary me-2"></i>Job Card Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewJobContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
            <div class="modal-footer bg-light" id="viewJobFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
// Service Modern Notification Helper
const ServiceNotify = {
    toast: function(type, message, title = '') {
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
            Toast.fire({
                icon: type,
                title: title ? `<strong>${title}</strong><br>${message}` : message
            });
        } else if (typeof toastr !== 'undefined' && toastr[type]) {
            toastr[type](message);
        } else {
            console.log(`[${type}]`, message);
        }
    },
    success: function(msg, title = '') { this.toast('success', msg, title); },
    error: function(msg, title = '') { this.toast('error', msg, title); },
    warning: function(msg, title = '') { this.toast('warning', msg, title); },
    info: function(msg, title = '') { this.toast('info', msg, title); },
    confirm: function(options, onConfirm) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: options.title || 'Are you sure?',
                text: options.text || '',
                html: options.html || undefined,
                icon: options.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: options.confirmBtnColor || '#0284c7',
                cancelButtonColor: '#6b7280',
                confirmButtonText: options.confirmText || 'Yes, proceed',
                cancelButtonText: options.cancelText || 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    onConfirm();
                }
            });
        } else {
            if (confirm(options.title + (options.text ? '\n' + options.text : ''))) {
                onConfirm();
            }
        }
    }
};

function advanceStage(jobId, nextStage) {
    var stageLabel = nextStage.replace(/_/g, ' ').toUpperCase();
    var confirmTitle = 'Advance Job to ' + stageLabel + '?';
    var confirmText = 'Are you sure you want to transition this job to ' + stageLabel + '?';
    var icon = 'question';
    var btnColor = '#0284c7';

    if (nextStage === 'ready') {
        confirmTitle = 'Ready for Pickup?';
        confirmText = 'Marking this job as READY FOR PICKUP will automatically dispatch a pickup notification SMS to the customer.';
        icon = 'info';
        btnColor = '#16a34a';
    } else if (nextStage === 'delivered') {
        confirmTitle = 'Deliver Job Card?';
        confirmText = 'Mark this job as Delivered / Collected. If paid in full, this job card will be permanently closed.';
        icon = 'info';
        btnColor = '#0f766e';
    }

    ServiceNotify.confirm({
        title: confirmTitle,
        text: confirmText,
        icon: icon,
        confirmBtnColor: btnColor,
        confirmText: 'Yes, proceed'
    }, function() {
        $.post('ajax/services_handler.php', {
            action: 'update_job_status',
            job_card_id: jobId,
            status: nextStage
        }, function(res) {
            if (res.success) {
                var msg = res.message;
                if (res.sms_sent) msg += ' (SMS dispatched to customer 📱)';
                ServiceNotify.success(msg);
                setTimeout(function() { location.reload(); }, 400);
            } else {
                ServiceNotify.error(res.message);
            }
        }, 'json').fail(function() {
            ServiceNotify.error('Network or server error while updating status.');
        });
    });
}

function viewJobDetails(jobId) {
    $('#modalViewJob').modal('show');
    $('#viewJobContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Loading details...</div></div>');

    $.get('ajax/services_handler.php', {
        action: 'get_job_details',
        job_card_id: jobId
    }, function(res) {
        if (!res.success) {
            $('#viewJobContent').html('<div class="alert alert-danger">' + res.message + '</div>');
            return;
        }

        var j = res.job;
        var items = res.items || [];
        var logs = res.logs || [];

        $('#viewJobTitle').html('<i class="ti ti-clipboard-text text-primary me-2"></i>Job Card: ' + j.job_number);

        var itemsHtml = '';
        if (items.length > 0) {
            items.forEach(function(it, idx) {
                var badge = it.item_type === 'part' ? '<span class="badge bg-info-subtle text-info font-11">Part</span>' : '<span class="badge bg-primary-subtle text-primary font-11">Service</span>';
                itemsHtml += `
                    <tr>
                        <td>${idx + 1}</td>
                        <td>${badge}</td>
                        <td>
                            <div class="fw-semibold text-dark">${it.name}</div>
                            ${it.notes ? '<small class="text-muted">' + it.notes + '</small>' : ''}
                        </td>
                        <td class="text-center">${parseFloat(it.quantity)}</td>
                        <td class="text-end">KES ${parseFloat(it.unit_price).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        <td class="text-end fw-bold">KES ${parseFloat(it.subtotal).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                    </tr>
                `;
            });
        }

        var logsHtml = '';
        if (logs.length > 0) {
            logs.forEach(function(l) {
                logsHtml += `
                    <li class="timeline-item d-flex gap-3 mb-2">
                        <div class="rounded-circle p-1 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                            <i class="ti ti-check fs-12"></i>
                        </div>
                        <div>
                            <div class="fw-semibold text-dark fs-12">${l.action}</div>
                            <div class="font-11 text-muted">${l.notes ? l.notes + ' &bull; ' : ''}by ${l.staff_name || 'System'} at ${l.created_at}</div>
                            ${l.sms_sent == 1 ? '<span class="badge bg-success-subtle text-success font-10"><i class="ti ti-message me-1"></i>SMS Sent</span>' : ''}
                        </div>
                    </li>
                `;
            });
        }

        var html = `
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-user me-1"></i>Customer Details</h6>
                        <div><strong>Name:</strong> ${j.customer_name || 'Walk-in'}</div>
                        <div><strong>Phone:</strong> ${j.customer_phone || 'N/A'}</div>
                        <div><strong>Email:</strong> ${j.customer_email || 'N/A'}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-device-laptop me-1"></i>Item &amp; Intake Info</h6>
                        <div><strong>Item:</strong> ${j.item_name}</div>
                        <div><strong>Tag / Serial:</strong> ${j.item_identifier || 'N/A'}</div>
                        <div><strong>Brand &amp; Color:</strong> ${[j.brand_model, j.color].filter(Boolean).join(' / ') || 'N/A'}</div>
                        <div><strong>Condition:</strong> <span class="text-muted">${j.intake_condition || 'Standard'}</span></div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-2"><i class="ti ti-list-check me-1 text-primary"></i>Line Items</h6>
            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30px;">#</th>
                            <th style="width: 70px;">Type</th>
                            <th>Description</th>
                            <th class="text-center" style="width: 50px;">Qty</th>
                            <th class="text-end" style="width: 100px;">Price</th>
                            <th class="text-end" style="width: 100px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                    <tfoot>
                        <tr><td colspan="5" class="text-end fw-bold">Grand Total:</td><td class="text-end fw-bold">KES ${parseFloat(j.grand_total).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                        <tr><td colspan="5" class="text-end fw-bold text-success">Deposit Paid:</td><td class="text-end fw-bold text-success">KES ${parseFloat(j.deposit_paid).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                        <tr><td colspan="5" class="text-end fw-bold text-danger">Balance Due:</td><td class="text-end fw-bold text-danger">KES ${parseFloat(j.balance_due).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                    </tfoot>
                </table>
            </div>

            <h6 class="fw-bold mb-2"><i class="ti ti-history me-1 text-primary"></i>Activity Log</h6>
            <ul class="list-unstyled mb-0">${logsHtml}</ul>
        `;

        $('#viewJobContent').html(html);

        var editBtnHtml = '';
        if (res.can_edit) {
            editBtnHtml = `<a href="edit-job-card/${j.uuid || j.id}" class="btn btn-primary"><i class="ti ti-edit me-1"></i>Edit Job Card</a>`;
        } else {
            editBtnHtml = `<span class="badge bg-secondary-subtle text-secondary py-2 px-3 border border-secondary-subtle d-inline-flex align-items-center"><i class="ti ti-lock me-1"></i>Closed &amp; Locked</span>`;
        }

        $('#viewJobFooter').html(`
            <a href="job-card-print/${j.uuid || j.id}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer me-1"></i>Print Ticket</a>
            ${editBtnHtml}
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        `);
    }, 'json');
}
</script>
