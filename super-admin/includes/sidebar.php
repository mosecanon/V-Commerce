<?php $saMsgBadge = (int)($intel['contact_messages_today'] ?? 0); ?>
<aside class="sa-sidebar" id="saSidebar" aria-label="Super admin navigation">
    <a class="sa-brand" href="<?= saUrl('index') ?>">
        <span class="sa-brand-mark"><i class="ti ti-shield-lock"></i></span>
        <span class="sa-brand-text">
            <span class="sa-brand-name d-block">V-COMMERCE</span>
            <span class="sa-brand-sub">Founder Center</span>
        </span>
    </a>

    <div class="sa-sidebar-scroll">
        <div class="sa-nav-label">Command</div>
        <nav>
            <a href="<?= saUrl('index') ?>" class="sa-nav-item <?= ($currentPage === 'index.php') ? 'active' : '' ?>">
                <i class="ti ti-layout-dashboard"></i><span class="lbl">Founder Overview</span>
            </a>
            <a href="<?= saUrl('tenants') ?>" class="sa-nav-item <?= ($currentPage === 'tenants.php') ? 'active' : '' ?>">
                <i class="ti ti-building-store"></i><span class="lbl flex-grow-1">Businesses</span>
                <span class="sa-nav-badge"><?= number_format((int)$intel['total_tenants']) ?></span>
            </a>
            <a href="<?= saUrl('analytics') ?>" class="sa-nav-item <?= ($currentPage === 'analytics.php') ? 'active' : '' ?>">
                <i class="ti ti-chart-dots"></i><span class="lbl">Usage Intelligence</span>
            </a>
        </nav>

        <div class="sa-nav-label">Communications</div>
        <nav>
            <a href="<?= saUrl('messages') ?>" class="sa-nav-item <?= ($currentPage === 'messages.php') ? 'active' : '' ?>">
                <i class="ti ti-mailbox"></i><span class="lbl flex-grow-1">Customer Messages</span>
                <?php if ($saMsgBadge > 0): ?><span class="sa-nav-badge warn"><?= $saMsgBadge ?> new</span><?php endif; ?>
            </a>
            <a href="<?= saUrl('support') ?>" class="sa-nav-item <?= ($currentPage === 'support.php') ? 'active' : '' ?>">
                <i class="ti ti-life-buoy"></i><span class="lbl flex-grow-1">Support Tickets</span>
                <?php if (($intel['support_open_total'] ?? 0) > 0): ?><span class="sa-nav-badge warn"><?= (int)$intel['support_open_total'] ?> open</span><?php endif; ?>
            </a>
            <a href="<?= saUrl('sender-ids') ?>" class="sa-nav-item <?= ($currentPage === 'sender-ids.php') ? 'active' : '' ?>">
                <i class="ti ti-id-badge"></i><span class="lbl flex-grow-1">Sender ID Requests</span>
                <?php if ($intel['pending_sender_ids'] > 0): ?><span class="sa-nav-badge warn"><?= (int)$intel['pending_sender_ids'] ?> new</span><?php endif; ?>
            </a>
            <a href="<?= saUrl('sms-management') ?>" class="sa-nav-item <?= ($currentPage === 'sms-management.php') ? 'active' : '' ?>">
                <i class="ti ti-message-dots"></i><span class="lbl">Bulk SMS &amp; Tariffs</span>
            </a>
        </nav>

        <div class="sa-nav-label">Operations &amp; Security</div>
        <nav>
            <a href="<?= saUrl('troubleshoot') ?>" class="sa-nav-item <?= ($currentPage === 'troubleshoot.php') ? 'active' : '' ?>">
                <i class="ti ti-tool"></i><span class="lbl flex-grow-1">Diagnostics &amp; Fixes</span>
                <?php if ($intel['locked_users_count'] > 0): ?><span class="sa-nav-badge danger"><?= (int)$intel['locked_users_count'] ?> alert</span><?php endif; ?>
            </a>
            <a href="<?= saUrl('activity-logs') ?>" class="sa-nav-item <?= ($currentPage === 'activity-logs.php') ? 'active' : '' ?>">
                <i class="ti ti-history"></i><span class="lbl">Global Audit Trail</span>
            </a>
        </nav>

        <div class="sa-nav-label">Quick Jump</div>
        <nav>
            <a href="<?= url('dashboard') ?>" class="sa-nav-item" style="color:#fbbf24">
                <i class="ti ti-building-arch" style="color:#fbbf24"></i><span class="lbl">My Merchant POS</span>
            </a>
        </nav>
    </div>

    <div class="sa-sidebar-foot">
        <div class="sa-health-panel">
            <div class="sa-health-title"><i class="ti ti-activity-heartbeat"></i> Platform Health</div>
            <div class="sa-health-row"><span class="sa-pulse-dot"></span> Database <span class="ok">Connected</span></div>
            <div class="sa-health-row"><span class="sa-pulse-dot"></span> TextSMS <span class="ok">Active</span></div>
            <div class="sa-health-row"><span class="sa-pulse-dot"></span> SMTP Mail <span class="ok">Online</span></div>
            <div class="sa-health-row"><span class="sa-pulse-dot" style="background:#38bdf8"></span> PHP <?= htmlspecialchars(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> <span class="ok" style="color:#7dd3fc">Runtime</span></div>
        </div>
        <div class="sa-admin-chip" title="<?= htmlspecialchars($superAdminEmail) ?>">
            <span class="sa-admin-avatar"><?= htmlspecialchars($saInitials) ?></span>
            <span class="sa-admin-meta" style="min-width:0">
                <span class="sa-admin-name d-block"><?= htmlspecialchars($superAdminName) ?></span>
                <span class="sa-admin-mail d-block"><?= htmlspecialchars($superAdminEmail) ?></span>
            </span>
            <a href="<?= url('logout') ?>" class="ms-auto sa-nav-item" style="padding:8px" title="Sign out" aria-label="Sign out"><i class="ti ti-logout" style="margin:0"></i></a>
        </div>
    </div>
</aside>
