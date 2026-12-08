<aside class="sa-sidebar" id="saSidebar">
    <div class="px-3 mb-3">
        <small class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 1px;">Platform Intelligence</small>
    </div>

    <nav class="d-flex flex-column gap-1">
        <a href="index.php" class="sa-nav-item <?= ($currentPage === 'index.php') ? 'active' : '' ?>">
            <i class="ti ti-layout-dashboard"></i>
            <span>Founder Overview</span>
        </a>

        <a href="tenants.php" class="sa-nav-item <?= ($currentPage === 'tenants.php') ? 'active' : '' ?>">
            <i class="ti ti-building-store"></i>
            <span class="flex-grow-1">Tenant Directory</span>
            <span class="badge bg-primary sa-badge"><?= $intel['total_tenants'] ?></span>
        </a>

        <a href="analytics.php" class="sa-nav-item <?= ($currentPage === 'analytics.php') ? 'active' : '' ?>">
            <i class="ti ti-chart-dots"></i>
            <span>Usage &amp; Actions</span>
        </a>

        <div class="px-3 mt-4 mb-2">
            <small class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 1px;">Communications</small>
        </div>

        <a href="sender-ids.php" class="sa-nav-item <?= ($currentPage === 'sender-ids.php') ? 'active' : '' ?>">
            <i class="ti ti-id-badge"></i>
            <span class="flex-grow-1">Sender ID Requests</span>
            <?php if ($intel['pending_sender_ids'] > 0): ?>
                <span class="badge bg-warning text-dark sa-badge"><?= $intel['pending_sender_ids'] ?> new</span>
            <?php endif; ?>
        </a>

        <a href="sms-management.php" class="sa-nav-item <?= ($currentPage === 'sms-management.php') ? 'active' : '' ?>">
            <i class="ti ti-message-dots"></i>
            <span>Bulk SMS &amp; Tariffs</span>
        </a>

        <div class="px-3 mt-4 mb-2">
            <small class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 1px;">Operations &amp; Security</small>
        </div>

        <a href="troubleshoot.php" class="sa-nav-item <?= ($currentPage === 'troubleshoot.php') ? 'active' : '' ?>">
            <i class="ti ti-tool"></i>
            <span class="flex-grow-1">Diagnostics &amp; Fixes</span>
            <?php if ($intel['locked_users_count'] > 0): ?>
                <span class="badge bg-danger sa-badge"><?= $intel['locked_users_count'] ?> alert</span>
            <?php endif; ?>
        </a>

        <a href="activity-logs.php" class="sa-nav-item <?= ($currentPage === 'activity-logs.php') ? 'active' : '' ?>">
            <i class="ti ti-history"></i>
            <span>System Audit Trail</span>
        </a>

        <div class="px-3 mt-4 mb-2">
            <small class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 1px;">Quick Link</small>
        </div>

        <a href="<?= url('dashboard') ?>" class="sa-nav-item text-warning">
            <i class="ti ti-building-arch"></i>
            <span>My Merchant POS</span>
        </a>
    </nav>
</aside>
