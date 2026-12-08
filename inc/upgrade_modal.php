<?php
/**
 * V-COMMERCE REUSABLE UPGRADE MODAL & CLIENT MONETIZATION LAYER
 */
if (!defined('UPGRADE_MODAL_LOADED')) {
    define('UPGRADE_MODAL_LOADED', true);
}

$tenant_id_modal = (int)($_SESSION['tenant_id'] ?? 0);
$plan_info_modal = class_exists('EntitlementService') 
    ? EntitlementService::getTenantPlanInfo($tenant_id_modal) 
    : ['is_paid' => false, 'plan_name' => 'Free Plan'];
$is_free_user = empty($plan_info_modal['is_paid']);
?>

<!-- Reusable Upgrade Modal -->
<div class="modal fade" id="upgradeModal" tabindex="-1" aria-labelledby="upgradeModalTitle" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <!-- Modal Header with gradient -->
            <div class="modal-header border-0 text-white p-4" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);">
                <div class="d-flex align-items-center gap-3">
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 26px; border: 1px solid rgba(255,255,255,0.25);">
                        <i class="ti ti-crown" id="upgradeModalIcon" style="color: #fbbf24;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-1" id="upgradeModalTitle">Upgrade to Continue</h5>
                        <p class="text-white-50 mb-0 fs-13" id="upgradeModalSubtitle">Expand your workspace capabilities</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4">
                <div id="upgradeModalAlert" class="alert d-flex align-items-start gap-3 p-3 mb-3 border-0" style="border-radius: 12px; background: #fef2f2; border-left: 4px solid #ef4444 !important;">
                    <i class="ti ti-alert-circle fs-20 text-danger mt-1 flex-shrink-0" id="upgradeModalAlertIcon"></i>
                    <div>
                        <div class="fw-semibold text-danger fs-14" id="upgradeModalHeadline">Limit Reached</div>
                        <div class="text-muted fs-13" id="upgradeModalMessage">You have reached the capacity limit for this feature on the Free Plan.</div>
                    </div>
                </div>

                <!-- Usage Details Box -->
                <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;" id="upgradeModalStatsBox">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-13 fw-semibold text-dark" id="upgradeModalStatLabel">Current Usage</span>
                        <span class="fs-13 fw-bold text-primary" id="upgradeModalStatValue">0 / 0</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 6px; background: #e2e8f0;">
                        <div class="progress-bar bg-danger" id="upgradeModalProgressBar" role="progressbar" style="width: 100%; border-radius: 6px;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 fs-12 text-muted" id="upgradeModalResetRow">
                        <span><i class="ti ti-calendar me-1"></i>Next monthly reset:</span>
                        <strong class="text-dark" id="upgradeModalResetDate">-</strong>
                    </div>
                </div>

                <!-- Explanation text -->
                <p class="fs-13 text-secondary mb-0" id="upgradeModalNotice">
                    Upgrade to an active V-Commerce subscription plan to remove limits, unlock advanced features, and scale your operations without restrictions.
                </p>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer border-0 p-4 pt-0 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-light px-4 py-2 fs-13 fw-semibold" data-bs-dismiss="modal" style="border-radius: 10px; border: 1px solid #cbd5e1;">
                    Maybe Later
                </button>
                <a href="<?= url('subscription') ?>" class="btn btn-primary px-4 py-2 fs-13 fw-bold d-flex align-items-center gap-2" style="border-radius: 10px; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); border: none; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4);">
                    <i class="ti ti-crown"></i>
                    <span>View Plans</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    window.showUpgradeModal = function(data) {
        data = data || {};
        const modalEl = document.getElementById('upgradeModal');
        if (!modalEl) return;

        const titleEl     = document.getElementById('upgradeModalTitle');
        const subtitleEl  = document.getElementById('upgradeModalSubtitle');
        const headlineEl  = document.getElementById('upgradeModalHeadline');
        const messageEl   = document.getElementById('upgradeModalMessage');
        const statLabelEl = document.getElementById('upgradeModalStatLabel');
        const statValueEl = document.getElementById('upgradeModalStatValue');
        const resetRowEl  = document.getElementById('upgradeModalResetRow');
        const resetDateEl = document.getElementById('upgradeModalResetDate');
        const statsBoxEl  = document.getElementById('upgradeModalStatsBox');
        const iconEl      = document.getElementById('upgradeModalIcon');

        const feature   = (data.feature || '').toLowerCase();
        const limitType = (data.limit_type || '').toLowerCase();
        const limit     = data.limit;
        const used      = data.used;
        const resetAt   = data.reset_at;

        // Customize according to feature and limit type
        if (limitType === 'monthly') {
            titleEl.textContent    = "You've reached your Free limit";
            subtitleEl.textContent = "Monthly allowance reached";
            headlineEl.textContent = "Monthly Usage Reached";
            messageEl.textContent  = data.message || `You've used all ${limit} ${feature} available on your Free plan this month. Your allowance resets next month.`;
            statLabelEl.textContent= `${feature.charAt(0).toUpperCase() + feature.slice(1)} Used this Month`;
            statValueEl.textContent= `${used} / ${limit}`;
            statsBoxEl.style.display = 'block';
            resetRowEl.style.display = 'flex';
            resetDateEl.textContent = resetAt || 'Next month';
        } else if (limitType === 'resource') {
            titleEl.textContent    = "Free Plan Limit Reached";
            subtitleEl.textContent = "Capacity limit reached";
            headlineEl.textContent = "Resource Limit Reached";
            messageEl.textContent  = data.message || `You've reached the maximum of ${limit} ${feature} available on the Free plan.`;
            statLabelEl.textContent= `Active ${feature.charAt(0).toUpperCase() + feature.slice(1)}`;
            statValueEl.textContent= `${used} / ${limit}`;
            statsBoxEl.style.display = 'block';
            resetRowEl.style.display = 'none';
        } else if (limitType === 'storage') {
            titleEl.textContent    = "Storage Limit Reached";
            subtitleEl.textContent = "15 MB Free storage capacity reached";
            headlineEl.textContent = "Storage Limit Reached";
            messageEl.textContent  = data.message || "You've reached your 15 MB Free storage limit. Upgrade for More Storage.";
            const usedMB = (used / (1024 * 1024)).toFixed(1);
            statLabelEl.textContent= "File Storage Used";
            statValueEl.textContent= `${usedMB} MB / 15 MB`;
            statsBoxEl.style.display = 'block';
            resetRowEl.style.display = 'none';
        } else if (limitType === 'trial') {
            titleEl.textContent    = (feature === 'hr') ? "HR Access Ended" : "Communication Access Ended";
            subtitleEl.textContent = "Introductory period completed";
            headlineEl.textContent = "Paid Feature";
            messageEl.textContent  = data.message || `${feature === 'hr' ? 'HR management' : 'Communication tools'} are available on paid plans. Upgrade your plan to continue.`;
            statsBoxEl.style.display = 'none';
        } else if (limitType === 'restricted') {
            titleEl.textContent    = "Paid Feature Required";
            subtitleEl.textContent = "Feature not included on Free";
            headlineEl.textContent = "Upgrade Required";
            messageEl.textContent  = data.message || "Additional roles are available on paid plans. Upgrade to create custom team roles.";
            statsBoxEl.style.display = 'none';
        } else {
            titleEl.textContent    = "Upgrade Plan";
            subtitleEl.textContent = "Unlock higher capacity";
            headlineEl.textContent = "Limit Reached";
            messageEl.textContent  = data.message || "You've reached your Free plan allowance.";
            statsBoxEl.style.display = (limit && used) ? 'block' : 'none';
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    };

    // Global AJAX interceptor for LIMIT_REACHED / UPGRADE_REQUIRED
    const originalFetch = window.fetch;
    window.fetch = async function(...args) {
        const response = await originalFetch.apply(this, args);
        try {
            const clone = response.clone();
            const json = await clone.json();
            if (json && (json.error === 'LIMIT_REACHED' || json.error === 'UPGRADE_REQUIRED' || json.upgrade_required)) {
                window.showUpgradeModal(json);
            }
        } catch (e) {}
        return response;
    };

    // jQuery AJAX interceptor (if jQuery exists)
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ajaxComplete(function(event, xhr) {
            try {
                const res = JSON.parse(xhr.responseText);
                if (res && (res.error === 'LIMIT_REACHED' || res.error === 'UPGRADE_REQUIRED' || res.upgrade_required)) {
                    window.showUpgradeModal(res);
                }
            } catch (e) {}
        });
    }

    // Auto-open if query parameter ?upgrade=1 is present
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('upgrade') === '1') {
            const feature = urlParams.get('feature') || '';
            const msg = urlParams.get('error') || '';
            window.showUpgradeModal({
                feature: feature,
                message: msg ? decodeURIComponent(msg) : null,
                limit_type: (feature === 'hr' || feature === 'communication') ? 'trial' : 'resource'
            });
        }
    });
})();
</script>
