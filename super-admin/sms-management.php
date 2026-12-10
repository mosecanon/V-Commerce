<?php
$pageTitle = 'Bulk SMS Platform & Tariffs';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Fetch dynamic pricing
$pricing = getSMSPricing();

// SMS Credit Transactions (From payments table where order_no LIKE 'SMS_CREDITS_%')
$smsPayments = $pdo->query("
    SELECT p.*, t.name as tenant_name, t.email as tenant_email
    FROM payments p
    LEFT JOIN tenants t ON p.tenant_id = t.id
    WHERE (p.order_no LIKE 'SMS_CREDITS_%' OR p.reference LIKE 'SMS_%')
    ORDER BY p.id DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

// Recent SMS Dispatches
$recentDispatches = $pdo->query("
    SELECT sl.*, t.name as tenant_name
    FROM sms_logs sl
    LEFT JOIN tenants t ON sl.tenant_id = t.id
    ORDER BY sl.id DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

// Total credits remaining across all shops
$totalCreditsRemaining = (int)$pdo->query("SELECT COALESCE(SUM(balance), 0) FROM sms_credits")->fetchColumn();
?>

<div class="sa-content-wrapper">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-message-dots text-primary me-2"></i>Bulk SMS Platform Operations &amp; Tariffs
            </h3>
            <p class="text-muted small mb-0">Configure dynamic network tariffs, track SMS revenue, review merchant top-ups, and monitor delivery outbox.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-sm rounded-pill" onclick="checkGatewayBalance()">
                <i class="ti ti-wallet me-1"></i> Check TextSMS Gateway Balance
            </button>
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Total Platform Dispatches</span>
                <h3 class="fw-bold text-dark mb-1"><?= number_format($intel['total_sms_sent']) ?></h3>
                <span class="small text-muted">Messages dispatched across all stores</span>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Active Merchant Credits</span>
                <h3 class="fw-bold text-success mb-1"><?= number_format($totalCreditsRemaining) ?></h3>
                <span class="small text-muted">Available units in tenant wallets</span>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">SMS Platform Revenue</span>
                <h3 class="fw-bold text-primary mb-1">KES <?= number_format($intel['sms_revenue'], 0) ?></h3>
                <span class="small text-muted">Gross earnings from SMS credit sales</span>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Pending Custom Tags</span>
                <h3 class="fw-bold text-warning mb-1"><?= number_format($intel['pending_sender_ids']) ?></h3>
                <a href="<?= saUrl('sender-ids') ?>" class="small text-primary text-decoration-none">Open review queue &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Dynamic SMS Tariffs Editor -->
    <div class="sa-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-coins text-warning me-2"></i>Dynamic SMS Rates &amp; Telecom Fees</h5>
                <p class="text-muted small mb-0">Changes apply immediately to tenant calculators, checkout screens, and per-message deductions.</p>
            </div>
        </div>

        <form id="pricingForm">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small">Safaricom Rate (KES / SMS)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-dark fw-bold">KES</span>
                        <input type="number" step="0.01" class="form-control" name="rates[safaricom]" value="<?= htmlspecialchars($pricing['safaricom']['price_per_unit'] ?? '0.65') ?>" required>
                    </div>
                    <small class="text-muted">Standard rate: KES 0.65</small>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small">Airtel Rate (KES / SMS)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-dark fw-bold">KES</span>
                        <input type="number" step="0.01" class="form-control" name="rates[airtel]" value="<?= htmlspecialchars($pricing['airtel']['price_per_unit'] ?? '0.55') ?>" required>
                    </div>
                    <small class="text-muted">Standard rate: KES 0.55</small>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small">Telkom Rate (KES / SMS)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-dark fw-bold">KES</span>
                        <input type="number" step="0.01" class="form-control" name="rates[telkom]" value="<?= htmlspecialchars($pricing['telkom']['price_per_unit'] ?? '0.55') ?>" required>
                    </div>
                    <small class="text-muted">Standard rate: KES 0.55</small>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small">Custom Sender ID Reg. Fee</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-dark fw-bold">KES</span>
                        <input type="number" step="1" class="form-control" name="rates[sender_id_registration]" value="<?= htmlspecialchars($pricing['sender_id_registration']['price_per_unit'] ?? '8500') ?>" required>
                    </div>
                    <small class="text-muted">Standard: KES 8,500</small>
                </div>
            </div>

            <div class="mt-3 text-end">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="ti ti-device-floppy me-1"></i> Save Dynamic Rates
                </button>
            </div>
        </form>
    </div>

    <!-- Merchant Top-ups Ledger & Recent Outbox -->
    <div class="row g-4">
        <!-- Credit Purchases Ledger -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-receipt text-success me-2"></i>Merchant Credit Top-ups</h5>
                <p class="text-muted small mb-3">Verified payments credited to tenant SMS balances</p>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Merchant</th>
                                <th>Reference / Order</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($smsPayments)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">No credit purchase payments recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($smsPayments as $sp): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-dark d-block"><?= htmlspecialchars($sp['tenant_name'] ?? 'Merchant') ?></strong>
                                            <span class="small text-muted"><?= htmlspecialchars($sp['tenant_email'] ?? '') ?></span>
                                        </td>
                                        <td class="small font-monospace">
                                            <?= htmlspecialchars($sp['order_no'] ?: $sp['reference']) ?>
                                        </td>
                                        <td>
                                            <strong class="text-success">KES <?= number_format((float)$sp['amount'], 2) ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= strtoupper($sp['method'] ?? 'CARD') ?></span>
                                        </td>
                                        <td class="small text-muted">
                                            <?= date('M d, H:i', strtotime($sp['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Global SMS Outbox -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-send text-primary me-2"></i>Recent SMS Dispatches</h5>
                <p class="text-muted small mb-3">Live feed of messages delivered across the platform</p>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Merchant</th>
                                <th>Recipient</th>
                                <th>Message</th>
                                <th>Network</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentDispatches)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">No outbound SMS logs recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentDispatches as $rd): ?>
                                    <tr>
                                        <td><strong class="text-dark small"><?= htmlspecialchars($rd['tenant_name'] ?? 'Merchant') ?></strong></td>
                                        <td class="small font-monospace"><?= htmlspecialchars($rd['recipient'] ?? 'N/A') ?></td>
                                        <td class="small text-muted text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($rd['message']) ?>">
                                            <?= htmlspecialchars($rd['message']) ?>
                                        </td>
                                        <td><span class="badge bg-info-subtle text-info border"><?= strtoupper($rd['network'] ?? 'SAFARICOM') ?></span></td>
                                        <td class="small text-muted"><?= date('M d, H:i', strtotime($rd['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
$('#pricingForm').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize() + '&action=update_sms_pricing';
    $.post('../api/super-admin/actions.php', formData, function(res) {
        if (res.success) {
            Swal.fire('Saved!', res.message, 'success');
        } else {
            Swal.fire('Error', res.message, 'error');
        }
    }, 'json');
});

function checkGatewayBalance() {
    Swal.fire({
        title: 'Connecting to TextSMS Gateway...',
        text: 'Checking API key and balance with TextSMS Kenya.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    $.post('../api/super-admin/actions.php', { action: 'test_sms_gateway' }, function(res) {
        if (res.success) {
            Swal.fire({
                title: 'Gateway Online!',
                html: '<strong>' + res.message + '</strong>',
                icon: 'success'
            });
        } else {
            Swal.fire('Gateway Offline / Error', res.message, 'error');
        }
    }, 'json');
}
</script>
