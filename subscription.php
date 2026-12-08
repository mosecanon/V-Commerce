<?php
include_once 'inc/dbconn.php';
include_once 'inc/helpers.php';

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if (!$tenant_id || !$user_id) {
    header("Location: " . url('login'));
    exit;
}

// Fetch current subscription
$sub = null;
try {
    $sub_query = $pdo->prepare("
        SELECT s.*, pt.tier_name, pt.price_monthly, pt.price_yearly, pt.max_users, pt.features
        FROM subscriptions s
        LEFT JOIN pricing_tiers pt ON s.plan_id = pt.tier_id
        WHERE s.tenant_id = ? AND s.status != 'void'
        ORDER BY (s.status = 'active' OR s.status = 'trialing') DESC, s.created_at DESC, s.id DESC LIMIT 1
    ");
    $sub_query->execute([$tenant_id]);
    $sub = $sub_query->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch tenant
$tenant = [];
try {
    $tenant_query = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
    $tenant_query->execute([$tenant_id]);
    $tenant = $tenant_query->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

// Fetch user
$user_data = [];
try {
    $user_query = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $user_query->execute([$user_id]);
    $user_data = $user_query->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

// Fetch pricing tiers
$plans = [];
try {
    $plans_query = $pdo->query("SELECT * FROM pricing_tiers WHERE is_active = 1 ORDER BY tier_id ASC");
    $plans = $plans_query->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Calculate expiration status & remaining days
$days_left  = 0;
$is_expired = true;
$exp_date_formatted = 'Not specified';

if ($sub) {
    $status   = strtolower($sub['status'] ?? '');
    $end_date = $sub['end_date'] ?: $sub['trial_end'];
    
    $is_expired = ($status !== 'active' && $status !== 'trialing');
    if ($end_date !== null) {
        $expiry_timestamp = strtotime($end_date . (strlen($end_date) === 10 ? ' 23:59:59' : ''));
        $days_left = ceil(($expiry_timestamp - time()) / 86400);
        $exp_date_formatted = date('M d, Y', $expiry_timestamp);
        if ($expiry_timestamp >= time() && ($status === 'active' || $status === 'trialing')) {
            $is_expired = false;
        } else {
            $is_expired = true;
        }
    } else {
        // Unlimited / active
        $is_expired = ($status !== 'active');
        $days_left = 999;
        $exp_date_formatted = 'Continuous / Auto-renew';
    }
}

// Update session variable
$_SESSION['subscription_expired'] = $is_expired;

// Include standard header & sidebar
include_once 'inc/navigation.php';
?>
<!-- Paystack Inline JS -->
<script src="https://js.paystack.co/v1/inline.js"></script>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h4>Subscription &amp; Billing</h4>
                <h6>Manage SaaS Plan, Invoices, Renewals &amp; Operational Quotas</h6>
            </div>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Subscription</li>
            </ul>
        </div>

        <?php if ($is_expired): ?>
        <div class="alert alert-danger d-flex align-items-center mb-4 p-3 shadow-sm border-0" role="alert" style="border-radius: 12px; border-left: 5px solid #dc2626 !important; background: #fef2f2;">
            <i class="ti ti-alert-triangle fs-28 me-3 text-danger flex-shrink-0"></i>
            <div>
                <h5 class="alert-heading mb-1 fw-bold text-danger">Subscription Expired / Inactive</h5>
                <p class="mb-0 text-muted fs-14">Your subscription plan has expired. Major write actions across the system are paused and the platform is running in read-only mode. Please select a plan below to renew or upgrade your account to restore full access immediately.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Status Overview Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #1e1b4b 0%, #311042 100%); color: #fff; border-radius: 16px; overflow: hidden;">
                    <div class="card-body p-4 p-md-5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
                        <div>
                            <span class="badge mb-2 fs-11 text-uppercase fw-bold" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 20px; padding: 6px 14px;">Current Subscription</span>
                            <h2 class="fw-bold text-white mb-2" style="font-size: 2rem;"><?= htmlspecialchars($sub['tier_name'] ?? 'Free Trial / None') ?></h2>
                            <p class="text-white-50 mb-0 fs-14">
                                <?php if (!empty($sub)): ?>
                                    Billing Cycle: <strong class="text-white text-capitalize"><?= htmlspecialchars($sub['billing_cycle'] ?? 'Monthly') ?></strong> &bull; 
                                    Expires on: <strong class="text-white"><?= $exp_date_formatted ?></strong>
                                <?php else: ?>
                                    No active plan found. Please select and subscribe to a tier below to activate platform capabilities.
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="text-md-end">
                            <?php if ($is_expired): ?>
                                <span class="badge bg-danger px-4 py-2 fs-13 text-uppercase fw-bold shadow-sm" style="border-radius: 20px;">Expired / Inactive</span>
                                <div class="text-white-50 fs-13 mt-2"><i class="ti ti-lock me-1"></i> System running in read-only mode</div>
                            <?php else: ?>
                                <span class="badge bg-success px-4 py-2 fs-13 text-uppercase fw-bold shadow-sm" style="border-radius: 20px;">Active Plan</span>
                                <div class="text-white-50 fs-13 mt-2"><i class="ti ti-check me-1"></i> <?= ($days_left > 365) ? 'Continuous access' : $days_left . ' days remaining' ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pricing Section Title & Billing Toggle -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Available Subscription Plans</h4>
                <p class="text-muted small mb-0">Select or upgrade to any plan that matches your business scale. Changes apply instantly.</p>
            </div>

            <!-- Billing Toggle Switch -->
            <div class="d-flex align-items-center gap-3 mt-3 mt-md-0" style="background: #fff; padding: 8px 18px; border-radius: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                <span class="fs-13 fw-bold text-dark" id="btnMonthly">Monthly Billing</span>
                <div class="form-check form-switch m-0" style="min-height: auto;">
                    <input class="form-check-input" type="checkbox" id="pricingCycleSwitch" style="cursor: pointer; width: 44px; height: 22px;">
                </div>
                <span class="fs-13 fw-bold text-muted" id="btnYearly">
                    Annual Billing 
                    <span class="badge bg-success text-white ms-1" style="font-size: 10px; border-radius: 20px;">Save 17% (2 Mo Free)</span>
                </span>
            </div>
        </div>

        <!-- Plans Grid -->
        <div class="row g-4 justify-content-center">
            <?php foreach ($plans as $p): 
                $is_current = ($sub && $sub['plan_id'] == $p['tier_id'] && !$is_expired);
                $isTrial    = (bool)$p['is_trial'];
                $isBusiness = (stripos($p['tier_name'], 'business') !== false);
                $pMonthly   = (float)$p['price_monthly'];
                $pYearly    = (float)($p['price_yearly'] ?? ($pMonthly * 10));
                $features   = array_filter(array_map('trim', explode('|', $p['features'] ?? '')));
            ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 shadow-sm border-0 transition-all plan-card position-relative <?= $isBusiness ? 'shadow' : '' ?> <?= $is_current ? 'ring-2 ring-primary' : '' ?>" style="border-radius: 16px; border: <?= $is_current ? '2px solid #6366f1' : ($isBusiness ? '2px solid #10b981' : '1px solid #e2e8f0') ?>; display: flex; flex-direction: column;">
                        <?php if ($isBusiness): ?>
                        <div class="position-absolute top-0 start-50 translate-middle badge bg-success text-white px-3 py-1 text-uppercase fw-bold shadow-sm" style="border-radius: 20px; font-size: 11px; letter-spacing: 0.5px; z-index: 5;">
                            <i class="ti ti-flame me-1"></i> Most Popular
                        </div>
                        <?php endif; ?>
                        <div class="card-body p-4 p-xl-5 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.25rem;"><?= htmlspecialchars($p['tier_name']) ?></h5>
                                    <?php if ($is_current): ?>
                                        <span class="badge bg-primary text-white fs-11 text-uppercase fw-bold px-3 py-1" style="border-radius: 20px;">Current Plan</span>
                                    <?php elseif ($isBusiness): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success fs-11 text-uppercase fw-bold px-3 py-1" style="border-radius: 20px; border: 1px solid rgba(16,185,129,0.3);"><i class="ti ti-star me-1"></i>Most Popular</span>
                                    <?php elseif ($isTrial): ?>
                                        <span class="badge bg-warning text-dark fs-11 text-uppercase fw-bold px-3 py-1" style="border-radius: 20px;">Free Trial</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-4">
                                    <span class="fs-28 fw-extrabold text-dark plan-price-display" data-monthly="<?= $pMonthly ?>" data-yearly="<?= $pYearly ?>">
                                        <?= $isTrial ? 'KES 0' : 'KES ' . number_format($pMonthly, 0) ?>
                                    </span>
                                    <small class="text-muted plan-period-display"><?= $isTrial ? ('/ ' . (!empty($p['trial_days']) ? (int)$p['trial_days'] : (function_exists('get_system_trial_days') ? get_system_trial_days($pdo) : 30)) . ' days') : '/ month' ?></small>
                                </div>
                                <hr class="my-3 opacity-25">
                                <ul class="list-unstyled mb-4 d-flex flex-column gap-2 fs-14">
                                    <li class="d-flex align-items-center"><i class="ti ti-check text-success me-2 fs-16"></i><strong><?= $p['max_users'] ?></strong>&nbsp;<?= $p['max_users'] > 1 ? 'Users / Staff' : 'User Account' ?></li>
                                    <?php if (!empty($p['max_branches'])): ?>
                                        <li class="d-flex align-items-center"><i class="ti ti-check text-success me-2 fs-16"></i><strong><?= $p['max_branches'] ?></strong>&nbsp;<?= $p['max_branches'] > 1 ? 'Branch Locations' : 'Branch Location' ?></li>
                                    <?php endif; ?>
                                    <?php foreach ($features as $f): ?>
                                        <li class="d-flex align-items-start"><i class="ti ti-check text-success me-2 fs-16 mt-1"></i><span><?= htmlspecialchars($f) ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <div class="mt-4 pt-3 border-top">
                                <button 
                                    type="button" 
                                    class="btn w-100 py-3 d-flex justify-content-center align-items-center gap-2 <?= $is_current ? 'btn-outline-secondary disabled' : 'btn-primary' ?> plan-btn"
                                    data-plan-id="<?= $p['tier_id'] ?>"
                                    data-amount-monthly="<?= $pMonthly ?>"
                                    data-amount-yearly="<?= $pYearly ?>"
                                    data-plan-name="<?= htmlspecialchars($p['tier_name']) ?>"
                                    data-is-trial="<?= $isTrial ? '1' : '0' ?>"
                                    <?= $is_current ? 'disabled' : '' ?>
                                    style="border-radius: 12px; font-weight: 600;"
                                >
                                    <span class="spinner-border spinner-border-sm d-none btn-spinner" role="status"></span>
                                    <span><?= $is_current ? 'Active Subscription' : ($is_expired ? 'Renew Subscription' : 'Upgrade / Subscribe') ?></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Hidden context inputs -->
<input type="hidden" id="csrfToken" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
<input type="hidden" id="tenantId" value="<?= $tenant_id ?>">
<input type="hidden" id="userEmail" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>">
<input type="hidden" id="userName" value="<?= htmlspecialchars($user_data['name'] ?? '') ?>">
<input type="hidden" id="companyName" value="<?= htmlspecialchars($tenant['name'] ?? '') ?>">

<!-- Payment Method Modal -->
<div class="modal fade" id="paymentMethodModal" tabindex="-1" aria-labelledby="paymentMethodModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark" id="paymentMethodModalLabel">Complete Subscription</h5>
                    <p class="text-muted small mb-0">Select your preferred payment method to activate your plan</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Plan Summary Box -->
                <div class="p-3 mb-4 rounded-3" style="background: linear-gradient(135deg, #1e1b4b 0%, #311042 100%); color: #fff;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span id="modalPlanName" class="badge text-uppercase fw-bold" style="background: rgba(245, 158, 11, 0.25); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 20px; padding: 5px 12px;">Plan</span>
                        <span id="modalCycle" class="text-white-50 fs-12 text-uppercase fw-semibold">Monthly Billing</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-1 mt-2">
                        <span class="fs-14 text-white-50">Total Payable:</span>
                        <h2 class="fw-bold text-white mb-0 ms-1" id="modalAmount">KES 0</h2>
                    </div>
                </div>

                <!-- Payment Methods Section -->
                <label class="form-label fw-bold text-dark fs-14 mb-2">Select Payment Method</label>
                
                <div class="d-flex flex-column gap-2 mb-3">
                    <!-- Method 1: Card / Paystack -->
                    <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative selected-method" style="cursor: pointer; transition: all 0.2s ease;">
                        <input type="radio" name="selected_payment_method" value="card" class="form-check-input mt-1 pay-radio" checked>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark"><i class="ti ti-credit-card me-1 text-primary fs-18"></i> Credit / Debit Card</span>
                                <span class="badge bg-success bg-opacity-10 text-success fs-11 fw-semibold">Instant</span>
                            </div>
                            <p class="text-muted fs-12 mb-0">Pay securely with Visa, Mastercard, or Verve via Paystack</p>
                        </div>
                    </label>

                    <!-- Method 2: M-Pesa Express (STK Push) -->
                    <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative" style="cursor: pointer; transition: all 0.2s ease;">
                        <input type="radio" name="selected_payment_method" value="mpesa" class="form-check-input mt-1 pay-radio">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark"><i class="ti ti-device-mobile me-1 text-success fs-18"></i> M-Pesa Express</span>
                                <span class="badge bg-success text-white fs-11 fw-semibold">STK Push</span>
                            </div>
                            <p class="text-muted fs-12 mb-2">Receive an instant prompt on your Safaricom M-Pesa line</p>
                            
                            <!-- M-Pesa Phone Input Field -->
                            <div id="mpesaPhoneContainer" class="mt-2" style="display: none;">
                                <label class="form-label fs-12 fw-semibold text-dark mb-1">M-Pesa Phone Number</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted fw-bold">+254</span>
                                    <input type="tel" id="mpesaPhoneNumber" class="form-control" placeholder="712345678" maxlength="12" value="<?= htmlspecialchars(preg_replace('/^(\+?254|0)/', '', $tenant['phone'] ?? '')) ?>">
                                </div>
                                <small class="text-muted fs-11">Enter 9 digits without leading 0 (e.g. 712345678 or 112345678)</small>
                            </div>
                        </div>
                    </label>

                    <!-- Method 3: Bank Transfer / EFT -->
                    <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative" style="cursor: pointer; transition: all 0.2s ease;">
                        <input type="radio" name="selected_payment_method" value="bank" class="form-check-input mt-1 pay-radio">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark"><i class="ti ti-building-bank me-1 text-warning fs-18"></i> Bank Transfer / Wire</span>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary fs-11 fw-semibold">EFT / Deposit</span>
                            </div>
                            <p class="text-muted fs-12 mb-0">Direct electronic funds transfer or direct deposit</p>

                            <!-- Bank Details Box -->
                            <div id="bankDetailsContainer" class="mt-2 p-2 bg-light rounded fs-12" style="display: none;">
                                <div class="mb-1"><strong>Bank:</strong> Equity Bank Kenya</div>
                                <div class="mb-1"><strong>Account Name:</strong> Super POS Technologies Ltd</div>
                                <div class="mb-2"><strong>Account Number:</strong> 0123456789012</div>
                                <label class="form-label fs-11 fw-semibold mb-1">Bank Payment Reference / Slip ID</label>
                                <input type="text" id="bankPaymentRef" class="form-control form-control-sm" placeholder="e.g. TXN987654321">
                            </div>
                        </div>
                    </label>
                </div>

                <div id="modalAlertBox" class="alert alert-danger d-none py-2 px-3 fs-13 mb-3"></div>

                <!-- Submit Button -->
                <button type="button" id="confirmPaymentBtn" class="btn btn-primary btn-lg w-100 py-3 d-flex justify-content-center align-items-center gap-2" style="border-radius: 12px; font-weight: 700;">
                    <span class="spinner-border spinner-border-sm d-none" id="modalPaymentSpinner" role="status"></span>
                    <span id="confirmBtnText">Proceed with Payment</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.pay-method-option.selected-method {
    border-color: #6366f1 !important;
    background-color: rgba(99, 102, 241, 0.05);
}
</style>

<div id="toastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1080;"></div>

<?php include_once 'inc/footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const cycleSwitch = document.getElementById('pricingCycleSwitch');
    const labelMonthly = document.getElementById('btnMonthly');
    const labelYearly = document.getElementById('btnYearly');
    const planButtons = document.querySelectorAll('.plan-btn');
    const csrfToken = document.getElementById('csrfToken').value;
    const tenantId = document.getElementById('tenantId').value;
    const userEmail = document.getElementById('userEmail').value;
    const userName = document.getElementById('userName').value;
    const companyName = document.getElementById('companyName').value;

    let currentSelectedPlan = null;
    const payModalEl = document.getElementById('paymentMethodModal');
    const payModal = new bootstrap.Modal(payModalEl);

    function showToast(message, variant = 'success') {
        const container = document.getElementById('toastContainer');
        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center text-white bg-${variant} border-0 shadow-lg`;
        toastEl.role = 'alert';
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body fs-14">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(toastEl);
        const bsToast = new bootstrap.Toast(toastEl, { delay: 5000 });
        bsToast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }

    function ensurePaystackLoaded(callback) {
        if (typeof PaystackPop !== 'undefined') {
            callback();
            return;
        }
        const existingScript = document.querySelector('script[src*="inline.js"]');
        if (existingScript) {
            existingScript.onload = () => callback();
            return;
        }
        const script = document.createElement('script');
        script.src = 'https://js.paystack.co/v1/inline.js';
        script.onload = () => callback();
        script.onerror = () => {
            showToast('Unable to load Paystack payment library. Please check your internet connection.', 'danger');
        };
        document.head.appendChild(script);
    }

    // Toggle billing cycle
    if (cycleSwitch) {
        cycleSwitch.addEventListener('change', function() {
            const isYearly = this.checked;
            if (isYearly) {
                labelMonthly.classList.remove('text-dark');
                labelMonthly.classList.add('text-muted');
                labelYearly.classList.remove('text-muted');
                labelYearly.classList.add('text-dark');

                document.querySelectorAll('.plan-price-display').forEach(el => {
                    const y = parseFloat(el.getAttribute('data-yearly')) || 0;
                    if (y === 0) {
                        el.textContent = 'KES 0';
                    } else {
                        el.textContent = 'KES ' + y.toLocaleString('en-US');
                    }
                });
                document.querySelectorAll('.plan-period-display').forEach(el => {
                    if (!el.textContent.includes('days')) {
                        el.textContent = '/ year';
                    }
                });
            } else {
                labelYearly.classList.remove('text-dark');
                labelYearly.classList.add('text-muted');
                labelMonthly.classList.remove('text-muted');
                labelMonthly.classList.add('text-dark');

                document.querySelectorAll('.plan-price-display').forEach(el => {
                    const m = parseFloat(el.getAttribute('data-monthly')) || 0;
                    if (m === 0) {
                        el.textContent = 'KES 0';
                    } else {
                        el.textContent = 'KES ' + m.toLocaleString('en-US');
                    }
                });
                document.querySelectorAll('.plan-period-display').forEach(el => {
                    if (!el.textContent.includes('days')) {
                        el.textContent = '/ month';
                    }
                });
            }
        });
    }

    // Payment method radio change handling
    document.querySelectorAll('.pay-radio').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.pay-method-option').forEach(opt => opt.classList.remove('selected-method'));
            this.closest('.pay-method-option').classList.add('selected-method');

            const val = this.value;
            document.getElementById('mpesaPhoneContainer').style.display = (val === 'mpesa') ? 'block' : 'none';
            document.getElementById('bankDetailsContainer').style.display = (val === 'bank') ? 'block' : 'none';

            const alertBox = document.getElementById('modalAlertBox');
            alertBox.classList.add('d-none');
            alertBox.textContent = '';
        });
    });

    // Plan card button click
    planButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const planId   = this.getAttribute('data-plan-id');
            const isYearly = cycleSwitch ? cycleSwitch.checked : false;
            const amount   = isYearly ? parseFloat(this.getAttribute('data-amount-yearly')) : parseFloat(this.getAttribute('data-amount-monthly'));
            const planName = this.getAttribute('data-plan-name');
            const isTrial  = this.getAttribute('data-is-trial') === '1';

            // Free trial plan: activate directly
            if (isTrial || amount === 0) {
                const spinner  = this.querySelector('.btn-spinner');
                const btnText  = this.querySelector('span:not(.btn-spinner)');
                btn.disabled = true;
                if (spinner) spinner.classList.remove('d-none');
                const originalText = btnText ? btnText.textContent : 'Select Plan';
                if (btnText) btnText.textContent = 'Activating Trial...';

                const formData = new FormData();
                formData.append('action', 'select_plan');
                formData.append('tenant_id', tenantId);
                formData.append('plan_id', planId);
                formData.append('billing_cycle', isYearly ? 'yearly' : 'monthly');
                formData.append('csrf', csrfToken);

                fetch('register.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast(`Trial for ${planName} successfully activated! Reloading...`, 'success');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        btn.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (btnText) btnText.textContent = originalText;
                        showToast(data.error || 'Failed to activate trial', 'danger');
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    if (spinner) spinner.classList.add('d-none');
                    if (btnText) btnText.textContent = originalText;
                    showToast('Network error activating trial', 'danger');
                });
                return;
            }

            // Paid plan: open Payment Methods Modal
            currentSelectedPlan = {
                planId: planId,
                planName: planName,
                amount: amount,
                isYearly: isYearly,
                button: this
            };

            document.getElementById('modalPlanName').textContent = planName;
            document.getElementById('modalAmount').textContent = 'KES ' + amount.toLocaleString('en-US');
            document.getElementById('modalCycle').textContent = (isYearly ? 'Yearly' : 'Monthly') + ' Billing';
            document.getElementById('confirmBtnText').textContent = 'Pay KES ' + amount.toLocaleString('en-US');
            document.getElementById('modalAlertBox').classList.add('d-none');

            payModal.show();
        });
    });

    // Confirm Payment inside Modal
    document.getElementById('confirmPaymentBtn').addEventListener('click', function() {
        if (!currentSelectedPlan) return;

        const selectedMethod = document.querySelector('input[name="selected_payment_method"]:checked').value;
        const alertBox = document.getElementById('modalAlertBox');
        alertBox.classList.add('d-none');
        alertBox.textContent = '';

        const spinner = document.getElementById('modalPaymentSpinner');
        const btnText = document.getElementById('confirmBtnText');
        const confirmBtn = this;

        // Validation for M-Pesa
        let mpesaPhone = '';
        if (selectedMethod === 'mpesa') {
            const rawPhone = document.getElementById('mpesaPhoneNumber').value.trim();
            const cleanPhone = rawPhone.replace(/\D/g, '');
            if (!cleanPhone || cleanPhone.length < 9) {
                alertBox.textContent = 'Please enter a valid Safaricom phone number (e.g. 712345678)';
                alertBox.classList.remove('d-none');
                return;
            }
            mpesaPhone = cleanPhone.startsWith('254') ? cleanPhone : ('254' + cleanPhone.replace(/^0/, ''));
        }

        // Validation for Bank
        let bankRef = '';
        if (selectedMethod === 'bank') {
            bankRef = document.getElementById('bankPaymentRef').value.trim();
            if (!bankRef) {
                alertBox.textContent = 'Please enter your bank transfer reference or deposit slip number';
                alertBox.classList.remove('d-none');
                return;
            }
        }

        confirmBtn.disabled = true;
        spinner.classList.remove('d-none');
        btnText.textContent = (selectedMethod === 'mpesa') ? 'Sending STK Push...' : 'Processing...';

        const formData = new FormData();
        formData.append('action', 'initiate_payment');
        formData.append('tenant_id', tenantId);
        formData.append('plan_id', currentSelectedPlan.planId);
        formData.append('amount', currentSelectedPlan.amount);
        formData.append('email', userEmail);
        formData.append('name', userName);
        formData.append('company', companyName);
        formData.append('billing_cycle', currentSelectedPlan.isYearly ? 'yearly' : 'monthly');
        formData.append('payment_method', selectedMethod);
        formData.append('csrf', csrfToken);

        fetch('register.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                confirmBtn.disabled = false;
                spinner.classList.add('d-none');
                btnText.textContent = 'Proceed with Payment';
                alertBox.textContent = data.error || 'Failed to initiate payment';
                alertBox.classList.remove('d-none');
                return;
            }

            const paymentRef = data.payment_reference;

            // Handle M-Pesa payment
            if (selectedMethod === 'mpesa') {
                btnText.textContent = 'Awaiting PIN Verification...';
                showToast(`STK Push prompt sent to +${mpesaPhone}. Enter PIN on your phone to complete!`, 'info');

                setTimeout(() => {
                    completeSubscriptionVerification(paymentRef, 'mpesa', mpesaPhone, confirmBtn, spinner, btnText);
                }, 2000);
                return;
            }

            // Handle Bank Transfer payment
            if (selectedMethod === 'bank') {
                btnText.textContent = 'Recording Transfer...';
                completeSubscriptionVerification(paymentRef, 'bank_transfer', bankRef, confirmBtn, spinner, btnText);
                return;
            }

            // Handle Card (Paystack)
            ensurePaystackLoaded(() => {
                payModal.hide();
                setTimeout(() => {
                    try {
                        const handler = PaystackPop.setup({
                            key: data.paystack_public_key,
                            email: data.email,
                            amount: Math.round(Number(data.amount) * 100),
                            currency: 'KES',
                            ref: paymentRef,
                            callback: function(response) {
                                showToast('Payment received by Paystack! Verifying transaction...', 'info');
                                completeSubscriptionVerification(response.reference, 'card', '', confirmBtn, spinner, btnText);
                            },
                            onClose: function() {
                                confirmBtn.disabled = false;
                                spinner.classList.add('d-none');
                                btnText.textContent = 'Pay KES ' + Number(currentSelectedPlan.amount).toLocaleString('en-US');
                                showToast('Card payment window closed', 'warning');
                            }
                        });
                        handler.openIframe();
                    } catch (e) {
                        console.error('Paystack error:', e);
                        payModal.show();
                        confirmBtn.disabled = false;
                        spinner.classList.add('d-none');
                        btnText.textContent = 'Pay KES ' + Number(currentSelectedPlan.amount).toLocaleString('en-US');
                        alertBox.textContent = 'Unable to launch Paystack popup: ' + e.message;
                        alertBox.classList.remove('d-none');
                    }
                }, 300);
            });
        })
        .catch(err => {
            confirmBtn.disabled = false;
            spinner.classList.add('d-none');
            btnText.textContent = 'Proceed with Payment';
            alertBox.textContent = 'Connection error initiating payment';
            alertBox.classList.remove('d-none');
        });
    });

    function completeSubscriptionVerification(reference, method, details, btn, spinner, btnText) {
        const verifyData = new FormData();
        verifyData.append('action', 'verify_payment');
        verifyData.append('reference', reference);
        verifyData.append('tenant_id', tenantId);
        verifyData.append('plan_id', currentSelectedPlan.planId);
        verifyData.append('billing_cycle', currentSelectedPlan.isYearly ? 'yearly' : 'monthly');
        verifyData.append('payment_method', method);
        verifyData.append('phone_number', details);
        verifyData.append('csrf', csrfToken);

        fetch('register.php', { method: 'POST', body: verifyData })
        .then(vr => vr.json())
        .then(vdata => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnText.textContent = 'Proceed with Payment';

            if (vdata.success) {
                payModal.hide();
                showToast(`Successfully subscribed to ${currentSelectedPlan.planName}! Activating full system access...`, 'success');
                setTimeout(() => {
                    // Redirect to clean subscription URL
                    window.location.href = '<?= url("subscription") ?>';
                }, 1500);
            } else {
                payModal.show();
                const alertBox = document.getElementById('modalAlertBox');
                alertBox.textContent = vdata.error || 'Payment verification failed';
                alertBox.classList.remove('d-none');
            }
        })
        .catch(() => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnText.textContent = 'Proceed with Payment';
            payModal.show();
            const alertBox = document.getElementById('modalAlertBox');
            alertBox.textContent = 'Network error verifying payment';
            alertBox.classList.remove('d-none');
        });
    }
});
</script>
</body>
</html>
