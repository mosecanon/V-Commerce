<?php
$pageTitle = 'Custom Sender ID Review Queue';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Filter parameter
$statusFilter = $_GET['status'] ?? 'all';

$sql = "
    SELECT s.*, t.name as tenant_name, t.email as tenant_email, t.phone as tenant_phone
    FROM sms_sender_ids s
    LEFT JOIN tenants t ON s.tenant_id = t.id
";

if ($statusFilter === 'pending') {
    $sql .= " WHERE s.status = 'pending'";
} elseif ($statusFilter === 'approved') {
    $sql .= " WHERE s.status = 'approved'";
} elseif ($statusFilter === 'rejected') {
    $sql .= " WHERE s.status = 'rejected'";
}

$sql .= " ORDER BY s.id DESC";

$requests = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Counts
$countAll = (int)$pdo->query("SELECT COUNT(*) FROM sms_sender_ids")->fetchColumn();
$countPending = (int)$pdo->query("SELECT COUNT(*) FROM sms_sender_ids WHERE status = 'pending'")->fetchColumn();
$countApproved = (int)$pdo->query("SELECT COUNT(*) FROM sms_sender_ids WHERE status = 'approved'")->fetchColumn();
$countRejected = (int)$pdo->query("SELECT COUNT(*) FROM sms_sender_ids WHERE status = 'rejected'")->fetchColumn();

// Pricing
$pricing = getSMSPricing();
?>

<div class="sa-content-wrapper">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-id-badge text-warning me-2"></i>Custom Sender ID Provisioning &amp; Approvals
            </h3>
            <p class="text-muted small mb-0">Review alphanumeric Sender ID applications, inspect official business certificates, and notify telecom networks.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= saUrl('sms-management') ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                <i class="ti ti-coins me-1"></i> Edit Dynamic SMS Tariffs
            </a>
        </div>
    </div>

    <!-- Filter Pills -->
    <div class="sa-card p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="btn-group" role="group">
                <a href="<?= saUrl('sender-ids') ?>" class="btn btn-sm <?= ($statusFilter === 'all') ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    All Requests <span class="badge bg-light text-dark ms-1"><?= $countAll ?></span>
                </a>
                <a href="<?= saUrl('sender-ids') ?>?status=pending" class="btn btn-sm <?= ($statusFilter === 'pending') ? 'btn-warning' : 'btn-outline-secondary' ?>">
                    Pending Review <span class="badge bg-light text-dark ms-1"><?= $countPending ?></span>
                </a>
                <a href="<?= saUrl('sender-ids') ?>?status=approved" class="btn btn-sm <?= ($statusFilter === 'approved') ? 'btn-success' : 'btn-outline-secondary' ?>">
                    Approved <span class="badge bg-light text-dark ms-1"><?= $countApproved ?></span>
                </a>
                <a href="<?= saUrl('sender-ids') ?>?status=rejected" class="btn btn-sm <?= ($statusFilter === 'rejected') ? 'btn-danger' : 'btn-outline-secondary' ?>">
                    Rejected <span class="badge bg-light text-dark ms-1"><?= $countRejected ?></span>
                </a>
            </div>

            <div class="small text-muted">
                Registration Fee: <strong class="text-dark">KES <?= number_format($pricing['sender_id_registration']['price_per_unit'] ?? 8500, 2) ?></strong>
            </div>
        </div>
    </div>

    <!-- Main Table -->
    <div class="sa-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>ID</th>
                        <th>Sender ID (Max 11)</th>
                        <th>Tenant / Applicant</th>
                        <th>Sample Content</th>
                        <th>Company Certificate</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="ti ti-folder-off fs-36 d-block mb-2 text-secondary"></i>
                                <h6 class="fw-bold mb-1">No Sender ID Requests Found</h6>
                                <p class="small text-muted mb-0">There are currently no requests matching this status filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td class="text-muted fw-bold">#<?= (int)$r['id'] ?></td>
                                <td>
                                    <div class="d-inline-flex align-items-center bg-light border px-2 py-1 rounded">
                                        <i class="ti ti-message-2 text-primary me-2"></i>
                                        <strong class="font-monospace fs-14 text-dark"><?= htmlspecialchars($r['sender_id']) ?></strong>
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;"><?= strlen($r['sender_id']) ?>/11 characters</div>
                                </td>
                                <td>
                                    <strong class="d-block text-dark"><?= htmlspecialchars($r['business_name'] ?: $r['tenant_name']) ?></strong>
                                    <span class="small text-muted"><?= htmlspecialchars($r['tenant_email'] ?: 'No email') ?></span>
                                    <div class="small text-muted"><?= htmlspecialchars($r['tenant_phone'] ?: 'No phone') ?></div>
                                </td>
                                <td style="max-width: 250px;">
                                    <span class="small text-muted text-truncate d-inline-block" style="max-width: 240px;" title="<?= htmlspecialchars($r['sample_content']) ?>">
                                        <?= htmlspecialchars($r['sample_content'] ?: 'No sample provided') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($r['certificate_file'])): ?>
                                        <a href="../<?= htmlspecialchars($r['certificate_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2">
                                            <i class="ti ti-file-text me-1"></i> View CR12 / Certificate
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-muted">Not Attached</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'approved'): ?>
                                        <span class="badge bg-success text-white px-2 py-1"><i class="ti ti-check me-1"></i> Approved</span>
                                    <?php elseif ($r['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger text-white px-2 py-1"><i class="ti ti-x me-1"></i> Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="ti ti-clock me-1"></i> Pending Review</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted">
                                    <?= date('M d, Y H:i', strtotime($r['requested_at'] ?: $r['created_at'] ?? 'now')) ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <button class="btn btn-sm btn-success me-1" onclick="reviewRequest(<?= (int)$r['id'] ?>, 'approved', '<?= addslashes($r['sender_id']) ?>')">
                                            <i class="ti ti-check me-1"></i> Approve
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="reviewRequest(<?= (int)$r['id'] ?>, 'rejected', '<?= addslashes($r['sender_id']) ?>')">
                                            <i class="ti ti-x me-1"></i> Reject
                                        </button>
                                    <?php else: ?>
                                        <span class="small text-muted">Reviewed <?= date('M d', strtotime($r['reviewed_at'] ?? 'now')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function reviewRequest(requestId, decision, senderTag) {
    var isApprove = decision === 'approved';
    Swal.fire({
        title: (isApprove ? 'Approve' : 'Reject') + ' Sender ID "' + senderTag + '"?',
        text: isApprove 
            ? 'The merchant will be notified via email that their custom Sender ID is active and ready for dispatching SMS.'
            : 'The merchant will be notified of the rejection reason.',
        icon: isApprove ? 'success' : 'warning',
        input: 'textarea',
        inputLabel: isApprove ? 'Telecom Provisioning / Network Notes (Optional)' : 'Reason for Rejection (Required)',
        inputPlaceholder: isApprove ? 'e.g. Configured and active on Safaricom, Airtel, and Telkom.' : 'e.g. Company registration document is blurry or name mismatch.',
        inputValidator: (val) => {
            if (!isApprove && !val) return 'Please provide a reason for rejection.';
        },
        showCancelButton: true,
        confirmButtonText: isApprove ? 'Yes, Approve & Notify' : 'Yes, Reject & Notify',
        confirmButtonColor: isApprove ? '#10b981' : '#ef4444'
    }).then((res) => {
        if (res.isConfirmed) {
            $.post('../api/super-admin/actions.php', {
                action: 'review_sender_id',
                request_id: requestId,
                status: decision,
                admin_notes: res.value
            }, function(resp) {
                if (resp.success) {
                    Swal.fire('Complete!', resp.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }, 'json');
        }
    });
}
</script>
