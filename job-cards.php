<?php
/**
 * V-Commerce - Job Cards & Work Orders Management
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];
$canEditClosed = hasPermission('edit_closed_job_cards');

// Fetch all stages
$stgStmt = $pdo->prepare("SELECT * FROM service_stages WHERE tenant_id = ? ORDER BY sort_order ASC");
$stgStmt->execute([$tenant_id]);
$stages = $stgStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch job cards
$statusFilter = trim($_GET['status'] ?? '');
$sql = "
    SELECT j.*, 
           c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
           u.name as technician_name,
           s.name as stage_name, s.color as stage_color, s.bg_color as stage_bg_color
    FROM job_cards j
    LEFT JOIN customers c ON j.customer_id = c.id
    LEFT JOIN users u ON j.assigned_to = u.id
    LEFT JOIN service_stages s ON j.stage_id = s.id
    WHERE j.tenant_id = ?
";
$params = [$tenant_id];

if (!empty($statusFilter)) {
    $sql .= " AND j.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY j.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobCards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$mStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_jobs,
        SUM(CASE WHEN status IN ('received', 'in_progress', 'quality_check') THEN 1 ELSE 0 END) as active_jobs,
        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_jobs,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_jobs,
        SUM(balance_due) as total_uncollected_balance,
        SUM(grand_total) as total_revenue
    FROM job_cards 
    WHERE tenant_id = ?
");
$mStmt->execute([$tenant_id]);
$metrics = $mStmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header mb-3">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-clipboard-list text-primary me-2"></i>Job Cards &amp; Service Orders</h4>
                    <h6>Track active repair jobs, laundry orders, promised dates &amp; deliveries</h6>
                </div>
            </div>
            <div class="page-btn d-flex align-items-center gap-2">
                <a href="<?= url('service-reports') ?>" class="btn btn-outline-info">
                    <i class="ti ti-chart-bar me-1"></i>Reports
                </a>
                <a href="<?= url('service-dashboard') ?>" class="btn btn-outline-primary">
                    <i class="ti ti-layout-kanban me-1"></i>Pipeline Kanban Board
                </a>
                <a href="<?= url('create-job-card') ?>" class="btn btn-primary">
                    <i class="ti ti-circle-plus me-1"></i>New Job Card Intake
                </a>
            </div>
        </div>

        <!-- Metrics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Active In Shop</span>
                            <h3 class="fw-bold mb-0 text-primary"><?= (int)($metrics['active_jobs'] ?? 0) ?></h3>
                            <span class="font-11 text-muted">In Progress / Processing</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-progress fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Ready For Pickup</span>
                            <h3 class="fw-bold mb-0 text-success"><?= (int)($metrics['ready_jobs'] ?? 0) ?></h3>
                            <span class="font-11 text-success">Awaiting Customer Collection</span>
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
                            <h3 class="fw-bold mb-0 text-info"><?= (int)($metrics['delivered_jobs'] ?? 0) ?></h3>
                            <span class="font-11 text-muted">Completed Work Orders</span>
                        </div>
                        <div class="rounded-3 p-3 bg-info-subtle text-info">
                            <i class="ti ti-truck-delivery fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Uncollected Balance</span>
                            <h3 class="fw-bold mb-0 text-danger">KES <?= number_format((float)($metrics['total_uncollected_balance'] ?? 0), 0) ?></h3>
                            <span class="font-11 text-muted">Outstanding on Jobs</span>
                        </div>
                        <div class="rounded-3 p-3 bg-danger-subtle text-danger">
                            <i class="ti ti-currency-dollar fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card shadow-sm border-0 rounded-3 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="ti ti-search text-muted"></i></span>
                            <input type="text" id="jobSearchInput" class="form-control border-start-0" placeholder="Search by Job #, customer name, phone, item, tag/serial...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select id="statusFilterSelect" class="form-select" onchange="applyFilters()">
                            <option value="">All Statuses (<?= (int)($metrics['total_jobs'] ?? 0) ?>)</option>
                            <option value="received" <?= $statusFilter === 'received' ? 'selected' : '' ?>>📥 Received / Intake</option>
                            <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>⚙️ In Progress</option>
                            <option value="quality_check" <?= $statusFilter === 'quality_check' ? 'selected' : '' ?>>🔍 Quality Check</option>
                            <option value="ready" <?= $statusFilter === 'ready' ? 'selected' : '' ?>>📦 Ready for Pickup</option>
                            <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>🏁 Delivered / Collected</option>
                            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select id="priorityFilterSelect" class="form-select">
                            <option value="">All Priorities</option>
                            <option value="urgent">🔴 Urgent / Express</option>
                            <option value="high">🟠 High</option>
                            <option value="normal">🔵 Normal</option>
                            <option value="low">🟢 Low</option>
                        </select>
                    </div>
                    <div class="col-md-2 text-end">
                        <button type="button" class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                            <i class="ti ti-rotate me-1"></i>Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Job Cards Table Card -->
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="jobCardsTable">
                        <thead class="table-light">
                            <tr>
                                <th>Job #</th>
                                <th>Customer</th>
                                <th>Item / Asset</th>
                                <th>Priority</th>
                                <th>Promised Date</th>
                                <th>Status / Stage</th>
                                <th>Financials</th>
                                <th class="text-end" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="jobCardsTableBody">
                            <?php if (empty($jobCards)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="ti ti-clipboard-off fs-40 text-secondary mb-2 d-block"></i>
                                    <h5>No Job Cards Found</h5>
                                    <p class="small mb-3">No work orders match the current filter. Create a new intake to begin tracking.</p>
                                    <a href="<?= url('create-job-card') ?>" class="btn btn-primary btn-sm"><i class="ti ti-plus me-1"></i>Create First Job Card</a>
                                </td>
                            </tr>
                            <?php else:
                                foreach ($jobCards as $j):
                                    $isOverdue = false;
                                    if (!in_array($j['status'], ['ready', 'delivered', 'cancelled']) && !empty($j['promised_date'])) {
                                        $isOverdue = (strtotime($j['promised_date']) < time());
                                    }

                                    $isClosed = ($j['status'] === 'delivered' && ($j['payment_status'] === 'paid' || (float)$j['balance_due'] <= 0.001));
                                    $canEditThisJob = !$isClosed || $canEditClosed;

                                    $prioBadge = match($j['priority']) {
                                        'urgent' => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="ti ti-flame me-1"></i>Express</span>',
                                        'high'   => '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">High</span>',
                                        'low'    => '<span class="badge bg-success-subtle text-success border border-success-subtle">Low</span>',
                                        default  => '<span class="badge bg-light text-muted border">Normal</span>'
                                    };

                                    $payBadge = match($j['payment_status']) {
                                        'paid'    => '<span class="badge bg-success-subtle text-success border border-success-subtle font-11">Paid in Full</span>',
                                        'partial' => '<span class="badge bg-warning-subtle text-warning border border-warning-subtle font-11">Partial (KES ' . number_format($j['deposit_paid'], 0) . ')</span>',
                                        default   => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle font-11">Unpaid</span>'
                                    };

                                    $statusColor = match($j['status']) {
                                        'received'      => 'secondary',
                                        'in_progress'   => 'primary',
                                        'quality_check' => 'warning',
                                        'ready'         => 'success',
                                        'delivered'     => 'dark',
                                        'cancelled'     => 'danger',
                                        default         => 'secondary'
                                    };
                            ?>
                            <tr class="job-row" 
                                data-status="<?= htmlspecialchars($j['status']) ?>" 
                                data-priority="<?= htmlspecialchars($j['priority']) ?>"
                                data-search="<?= strtolower(htmlspecialchars($j['job_number'] . ' ' . $j['customer_name'] . ' ' . $j['customer_phone'] . ' ' . $j['item_name'] . ' ' . $j['item_identifier'])) ?>">
                                
                                <!-- Job # -->
                                <td>
                                    <div class="fw-bold text-primary font-monospace fs-14">
                                        <a href="javascript:void(0);" onclick="viewJobDetails('<?= $j['uuid'] ?>')" class="text-decoration-none">
                                            <?= htmlspecialchars($j['job_number']) ?>
                                        </a>
                                    </div>
                                    <small class="text-muted font-11"><i class="ti ti-calendar me-1"></i><?= date('d M Y, h:i A', strtotime($j['created_at'])) ?></small>
                                </td>

                                <!-- Customer -->
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($j['customer_name'] ?? 'Walk-in') ?></div>
                                    <div class="d-flex align-items-center gap-1 font-11 text-muted">
                                        <i class="ti ti-phone fs-12"></i>
                                        <span><?= htmlspecialchars($j['customer_phone'] ?: 'N/A') ?></span>
                                        <?php if (!empty($j['customer_phone'])): 
                                            $cleanPhone = preg_replace('/[^0-9]/', '', $j['customer_phone']);
                                        ?>
                                            <a href="https://wa.me/<?= $cleanPhone ?>" target="_blank" class="text-success ms-1" title="Chat on WhatsApp"><i class="ti ti-brand-whatsapp"></i></a>
                                            <a href="tel:<?= $cleanPhone ?>" class="text-primary ms-1" title="Call"><i class="ti ti-phone-call"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Item / Asset -->
                                <td>
                                    <div class="fw-bold text-dark fs-13"><?= htmlspecialchars($j['item_name']) ?></div>
                                    <?php if (!empty($j['item_identifier'])): ?>
                                        <span class="badge bg-light text-muted border font-11"><i class="ti ti-barcode me-1"></i><?= htmlspecialchars($j['item_identifier']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($j['brand_model']) || !empty($j['color'])): ?>
                                        <small class="text-muted d-block font-11"><?= htmlspecialchars(trim(($j['brand_model'] ?? '') . ' ' . ($j['color'] ?? ''))) ?></small>
                                    <?php endif; ?>
                                </td>

                                <!-- Priority -->
                                <td><?= $prioBadge ?></td>

                                <!-- Promised Date -->
                                <td>
                                    <?php if (!empty($j['promised_date'])): ?>
                                        <div class="fs-12 <?= $isOverdue ? 'text-danger fw-bold' : 'text-dark' ?>">
                                            <i class="ti ti-clock me-1"></i><?= date('d M Y, H:i', strtotime($j['promised_date'])) ?>
                                        </div>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger text-white font-10">OVERDUE</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Not specified</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status / Stage Dropdown -->
                                <td>
                                    <?php if ($isClosed && !$canEditClosed): ?>
                                        <span class="badge bg-dark text-white py-1 px-2 rounded-pill font-11 fw-semibold d-inline-flex align-items-center" title="Job card closed and paid in full. Cannot be changed.">
                                            <i class="ti ti-lock me-1"></i>Delivered (Closed)
                                        </span>
                                    <?php else: ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-<?= $statusColor ?> dropdown-toggle py-1 px-2 rounded-pill font-11 fw-semibold d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <?= ucfirst(str_replace('_', ' ', $j['status'])) ?>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm">
                                            <li><h6 class="dropdown-header font-11 text-uppercase text-muted">Change Stage</h6></li>
                                            <li><a class="dropdown-item small" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'received')">📥 Received / Intake</a></li>
                                            <li><a class="dropdown-item small" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'in_progress')">⚙️ In Progress</a></li>
                                            <li><a class="dropdown-item small" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'quality_check')">🔍 Quality Check</a></li>
                                            <li><a class="dropdown-item small text-success fw-bold" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'ready')">📦 Ready for Pickup (Sends SMS)</a></li>
                                            <li><a class="dropdown-item small text-dark" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'delivered')">🏁 Delivered / Collected</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item small text-danger" href="javascript:void(0);" onclick="changeJobStatus(<?= $j['id'] ?>, 'cancelled')">❌ Cancelled</a></li>
                                        </ul>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($j['technician_name'])): ?>
                                        <small class="text-muted font-11 d-block mt-1"><i class="ti ti-user me-1"></i><?= htmlspecialchars($j['technician_name']) ?></small>
                                    <?php endif; ?>
                                </td>

                                <!-- Financials -->
                                <td>
                                    <div class="fw-bold fs-13 text-dark">KES <?= number_format($j['grand_total'], 2) ?></div>
                                    <?php if ($j['balance_due'] > 0.001): ?>
                                        <div class="small text-danger fw-semibold">Bal: KES <?= number_format($j['balance_due'], 2) ?></div>
                                    <?php endif; ?>
                                    <div class="mt-1"><?= $payBadge ?></div>
                                </td>

                                <!-- Actions -->
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-icon" onclick="viewJobDetails('<?= $j['uuid'] ?>')" title="View Full Details">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        <a href="<?= url('job-card-print/' . $j['uuid']) ?>" target="_blank" class="btn btn-outline-primary btn-icon" title="Print Tag / Ticket">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                        <?php if ($j['balance_due'] > 0.001): ?>
                                        <button type="button" class="btn btn-outline-success btn-icon" onclick="openSettlePaymentModal(<?= $j['id'] ?>, '<?= $j['job_number'] ?>', <?= $j['balance_due'] ?>)" title="Record Payment">
                                            <i class="ti ti-cash"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($canEditThisJob): ?>
                                        <a href="<?= url('edit-job-card/' . $j['uuid']) ?>" class="btn btn-outline-secondary btn-icon" title="Edit">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary btn-icon text-muted opacity-50" disabled title="Closed &amp; Locked (Delivered &amp; Paid). Permission required to edit.">
                                            <i class="ti ti-lock"></i>
                                        </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-danger btn-icon" onclick="deleteJobCard('<?= $j['uuid'] ?>', '<?= $j['job_number'] ?>')" title="Delete">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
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

<!-- ================= MODAL: VIEW JOB DETAILS & TIMELINE ================= -->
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
                    <div class="small text-muted mt-2">Loading job card information...</div>
                </div>
            </div>
            <div class="modal-footer bg-light" id="viewJobFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: SETTLE / RECORD PAYMENT ================= -->
<div class="modal fade" id="modalSettlePayment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-cash text-success me-2"></i>Record Job Card Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="settlePaymentForm">
                <input type="hidden" name="action" value="settle_job_payment">
                <input type="hidden" name="job_card_id" id="settle_job_id" value="">
                
                <div class="modal-body p-4">
                    <div class="alert alert-light border py-2 px-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="small text-muted">Job Number:</span>
                            <span class="fw-bold text-dark font-monospace" id="settle_job_number">JOB-0000</span>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span class="small text-muted">Outstanding Balance:</span>
                            <span class="fw-bold text-danger fs-15" id="settle_balance_text">KES 0.00</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Amount (KES) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-success-subtle text-success fw-bold">KES</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="settle_amount" class="form-control fw-bold fs-15 text-end text-success" required>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="cash">💵 Cash</option>
                                <option value="mpesa">📱 M-Pesa</option>
                                <option value="card">💳 Card</option>
                                <option value="bank">🏦 Bank Transfer</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Reference / Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="e.g. M-Pesa transaction code, check #">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="settlePayBtn"><i class="ti ti-check me-1"></i>Record Payment</button>
                </div>
            </form>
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
    },
    prompt: function(options, onResult) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: options.title || 'Enter value',
                text: options.text || '',
                input: options.input || 'text',
                inputPlaceholder: options.placeholder || '',
                inputValue: options.value || '',
                showCancelButton: true,
                confirmButtonColor: options.confirmBtnColor || '#0284c7',
                cancelButtonColor: '#6b7280',
                confirmButtonText: options.confirmText || 'Submit',
                cancelButtonText: options.cancelText || 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    onResult(result.value);
                }
            });
        } else {
            var val = prompt(options.title + (options.text ? '\n' + options.text : ''), options.value || '');
            if (val !== null) {
                onResult(val);
            }
        }
    }
};

$(document).ready(function() {
    // Search Filtering
    $('#jobSearchInput').on('keyup', filterJobs);
    $('#priorityFilterSelect').on('change', filterJobs);

    // Settle Payment Submit
    $('#settlePaymentForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#settlePayBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Record Payment');
                if (res.success) {
                    $('#modalSettlePayment').modal('hide');
                    ServiceNotify.success(res.message);
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Record Payment');
                ServiceNotify.error('Failed to record payment. Please try again.');
            }
        });
    });

    // Auto-open modal if ?view=uuid is passed
    const urlParams = new URLSearchParams(window.location.search);
    const viewParam = urlParams.get('view');
    if (viewParam) {
        viewJobDetails(viewParam);
    }
});

function filterJobs() {
    var search = $('#jobSearchInput').val().toLowerCase().trim();
    var priority = $('#priorityFilterSelect').val();

    $('.job-row').each(function() {
        var row = $(this);
        var rSearch = row.data('search');
        var rPriority = row.data('priority');

        var matchSearch = !search || rSearch.indexOf(search) !== -1;
        var matchPriority = !priority || rPriority === priority;

        if (matchSearch && matchPriority) {
            row.show();
        } else {
            row.hide();
        }
    });
}

function applyFilters() {
    var st = $('#statusFilterSelect').val();
    if (st) {
        window.location.href = 'job-cards?status=' + encodeURIComponent(st);
    } else {
        window.location.href = 'job-cards';
    }
}

function resetFilters() {
    window.location.href = 'job-cards';
}

function changeJobStatus(jobId, newStatus) {
    var statusLabel = newStatus.replace(/_/g, ' ').toUpperCase();
    ServiceNotify.prompt({
        title: 'Update Status to ' + statusLabel,
        text: 'Optional staff note or update for this status change:',
        placeholder: 'e.g. Garment dry cleaned, ready on rack #3',
        confirmText: 'Update Status'
    }, function(note) {
        $.post('ajax/services_handler.php', {
            action: 'update_job_status',
            job_card_id: jobId,
            status: newStatus,
            notes: note || ''
        }, function(res) {
            if (res.success) {
                var msg = res.message;
                if (res.sms_sent) {
                    msg += ' (Customer notified via SMS 📱)';
                }
                ServiceNotify.success(msg);
                setTimeout(function() { location.reload(); }, 500);
            } else {
                ServiceNotify.error(res.message);
            }
        }, 'json').fail(function() {
            ServiceNotify.error('Network error while updating job status.');
        });
    });
}

function openSettlePaymentModal(jobId, jobNum, balance) {
    $('#settle_job_id').val(jobId);
    $('#settle_job_number').text(jobNum);
    $('#settle_balance_text').text('KES ' + parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2}));
    $('#settle_amount').val(parseFloat(balance).toFixed(2));
    $('#modalSettlePayment').modal('show');
}

function viewJobDetails(jobId) {
    $('#modalViewJob').modal('show');
    $('#viewJobContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Loading job card information...</div></div>');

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
        } else {
            itemsHtml = '<tr><td colspan="6" class="text-center py-2 text-muted">No items recorded</td></tr>';
        }

        var logsHtml = '';
        if (logs.length > 0) {
            logs.forEach(function(l) {
                logsHtml += `
                    <li class="timeline-item d-flex gap-3 mb-3">
                        <div class="timeline-point rounded-circle p-1 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                            <i class="ti ti-check fs-12"></i>
                        </div>
                        <div>
                            <div class="fw-semibold text-dark fs-13">${l.action}</div>
                            <div class="small text-muted">${l.notes ? l.notes + ' &bull; ' : ''}by ${l.staff_name || 'System'} at ${l.created_at}</div>
                            ${l.sms_sent == 1 ? '<span class="badge bg-success-subtle text-success font-10"><i class="ti ti-message me-1"></i>SMS Dispatched</span>' : ''}
                        </div>
                    </li>
                `;
            });
        }

        var html = `
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-user me-1"></i>Customer Details</h6>
                        <div><strong>Name:</strong> ${j.customer_name || 'Walk-in'}</div>
                        <div><strong>Phone:</strong> ${j.customer_phone || 'N/A'}</div>
                        <div><strong>Email:</strong> ${j.customer_email || 'N/A'}</div>
                        <div><strong>Address:</strong> ${j.customer_address || 'N/A'}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-device-laptop me-1"></i>Item &amp; Intake Info</h6>
                        <div><strong>Item:</strong> ${j.item_name}</div>
                        <div><strong>Tag / Serial:</strong> ${j.item_identifier || 'N/A'}</div>
                        <div><strong>Brand &amp; Color:</strong> ${[j.brand_model, j.color].filter(Boolean).join(' / ') || 'N/A'}</div>
                        <div><strong>Condition:</strong> <span class="text-muted">${j.intake_condition || 'No pre-existing defects noted'}</span></div>
                        <div><strong>Instructions:</strong> <span class="text-muted">${j.special_instructions || 'Standard service'}</span></div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-2"><i class="ti ti-list-check me-1 text-primary"></i>Line Items &amp; Charges</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30px;">#</th>
                            <th style="width: 70px;">Type</th>
                            <th>Description</th>
                            <th class="text-center" style="width: 60px;">Qty</th>
                            <th class="text-end" style="width: 110px;">Price</th>
                            <th class="text-end" style="width: 110px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Grand Total:</td>
                            <td class="text-end fw-bold text-dark">KES ${parseFloat(j.grand_total).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end fw-bold text-success">Deposit Paid:</td>
                            <td class="text-end fw-bold text-success">KES ${parseFloat(j.deposit_paid).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end fw-bold text-danger">Balance Due:</td>
                            <td class="text-end fw-bold text-danger">KES ${parseFloat(j.balance_due).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <h6 class="fw-bold mb-3"><i class="ti ti-history me-1 text-primary"></i>Status &amp; Activity Audit Log</h6>
            <ul class="list-unstyled mb-0 ps-1">${logsHtml}</ul>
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

function deleteJobCard(jobId, jobNum) {
    ServiceNotify.confirm({
        title: 'Delete Job Card ' + jobNum + '?',
        text: 'Are you sure you want to permanently delete this job card? All line items and activity logs will be removed.',
        icon: 'warning',
        confirmBtnColor: '#dc2626',
        confirmText: 'Yes, delete it'
    }, function() {
        $.post('ajax/services_handler.php', {
            action: 'delete_job_card',
            job_card_id: jobId
        }, function(res) {
            if (res.success) {
                ServiceNotify.success(res.message);
                setTimeout(function() { location.reload(); }, 500);
            } else {
                ServiceNotify.error(res.message);
            }
        }, 'json').fail(function() {
            ServiceNotify.error('Failed to delete job card.');
        });
    });
}
</script>
