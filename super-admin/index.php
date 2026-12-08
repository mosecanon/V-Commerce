<?php
$pageTitle = 'Founder Overview & Telemetry';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Fetch recent platform activities (combination of action_logs and recent orders)
$recentActivities = $pdo->query("
    SELECT al.id, al.created_at, al.action_type, al.description, al.ip_address,
           t.name as tenant_name, u.name as user_name, u.email as user_email
    FROM action_logs al
    LEFT JOIN tenants t ON al.tenant_id = t.id
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.id DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// If action_logs is sparse, augment with recent orders
$recentOrders = $pdo->query("
    SELECT o.id, o.order_no, o.total_amount, o.created_at, o.payment_method,
           t.name as tenant_name
    FROM orders o
    LEFT JOIN tenants t ON o.tenant_id = t.id
    ORDER BY o.id DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Pending Sender ID requests
$pendingSenderReqs = $pdo->query("
    SELECT s.*, t.name as tenant_name, t.email as tenant_email
    FROM sms_sender_ids s
    LEFT JOIN tenants t ON s.tenant_id = t.id
    WHERE s.status = 'pending'
    ORDER BY s.id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Recent registered tenants
$latestTenants = $pdo->query("
    SELECT t.*, 
           (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) as user_count,
           (SELECT COUNT(*) FROM products p WHERE p.tenant_id = t.id) as product_count,
           (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) as order_count
    FROM tenants t
    ORDER BY t.id DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="sa-content-wrapper">
    <!-- Top Welcome Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-activity-heartbeat text-danger me-2"></i>Platform Pulse &amp; Telemetry
            </h3>
            <p class="text-muted small mb-0">High-level operations, tenant adoption, and real-time activities across V-Commerce.</p>
        </div>
        <div class="d-flex gap-2 mt-2 mt-sm-0">
            <a href="tenants.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="ti ti-building me-1"></i> Manage All Tenants
            </a>
            <a href="troubleshoot.php" class="btn btn-danger btn-sm rounded-pill px-3">
                <i class="ti ti-tool me-1"></i> System Troubleshooter
            </a>
        </div>
    </div>

    <!-- Executive KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Tenants -->
        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Tenants</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2">Registered</span>
                </div>
                <h2 class="fw-bold text-dark mb-1"><?= number_format($intel['total_tenants']) ?></h2>
                <div class="d-flex align-items-center small text-muted">
                    <span class="text-success fw-bold me-2"><i class="ti ti-check"></i> <?= $intel['active_tenants_status'] ?> Active</span>
                    <span class="text-warning fw-bold"><i class="ti ti-clock"></i> <?= $intel['pending_onboarding'] ?> Pending</span>
                </div>
            </div>
        </div>

        <!-- Tenant Engagement -->
        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Tenant Health</span>
                    <span class="badge bg-success-subtle text-success rounded-pill px-2">14-Day Pulse</span>
                </div>
                <h2 class="fw-bold text-success mb-1"><?= number_format($intel['active_tenants']) ?> <span class="fs-6 text-muted fw-normal">Active</span></h2>
                <div class="d-flex align-items-center small text-muted">
                    <span class="text-danger fw-semibold me-2"><i class="ti ti-alert-circle"></i> <?= $intel['dormant_tenants'] ?> Dormant</span>
                    <?php if ($intel['suspended_tenants'] > 0): ?>
                        <span class="text-danger fw-bold">(<?= $intel['suspended_tenants'] ?> Suspended)</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Platform Gross Merchandise Value -->
        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Platform GMV Processed</span>
                    <span class="badge bg-info-subtle text-info rounded-pill px-2">Stores Volume</span>
                </div>
                <h2 class="fw-bold text-dark mb-1">KES <?= number_format($intel['total_gmv'], 0) ?></h2>
                <span class="small text-muted">Orders &amp; CRM invoices processed across stores</span>
            </div>
        </div>

        <!-- Direct Platform Revenue -->
        <div class="col-xl-3 col-sm-6">
            <div class="sa-kpi-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">V-Commerce Revenue</span>
                    <span class="badge bg-success-subtle text-success rounded-pill px-2">SaaS Direct</span>
                </div>
                <h2 class="fw-bold text-indigo mb-1" style="color: #4f46e5;">KES <?= number_format($intel['vcommerce_revenue'], 0) ?></h2>
                <div class="small text-muted d-flex justify-content-between">
                    <span>SMS: <strong>KES <?= number_format($intel['sms_revenue'], 0) ?></strong></span>
                    <span>Subs: <strong>KES <?= number_format($intel['sub_revenue'], 0) ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Visual Charts: Feature Adoption & Top Performed Actions -->
    <div class="row g-3 mb-4">
        <!-- Most Performed Actions Bar Chart -->
        <div class="col-lg-8">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-chart-bar text-primary me-2"></i>What Are Tenants Doing Most?</h5>
                        <p class="text-muted small mb-0">Total volume of operations executed by tenant merchants across modules</p>
                    </div>
                    <a href="analytics.php" class="btn btn-sm btn-light border">Detailed Breakdown &rarr;</a>
                </div>
                <div id="actionsVolumeChart" style="min-height: 280px;"></div>
            </div>
        </div>

        <!-- Feature Adoption Donut Chart -->
        <div class="col-lg-4">
            <div class="sa-card p-4 h-100">
                <div class="mb-3">
                    <h5 class="fw-bold text-dark mb-1"><i class="ti ti-chart-pie text-success me-2"></i>Feature Adoption</h5>
                    <p class="text-muted small mb-0">Usage spread across system tools</p>
                </div>
                <div id="featureAdoptionDonut" style="min-height: 250px;"></div>
                <div class="mt-3 pt-3 border-top small d-flex justify-content-between text-muted">
                    <span>Top module: <strong class="text-dark">Catalog &amp; Products</strong></span>
                    <span>Fastest growing: <strong class="text-primary">Bulk SMS</strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-Time Activity Feeds & Urgent Queue -->
    <div class="row g-3 mb-4">
        <!-- Live Global System Activity Stream -->
        <div class="col-lg-7">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-broadcast text-danger me-2"></i>Live System Stream</h5>
                        <p class="text-muted small mb-0">Real-time operations taking place across all merchant stores</p>
                    </div>
                    <a href="activity-logs.php" class="btn btn-sm btn-light border">Full Audit Log</a>
                </div>

                <div class="activity-feed">
                    <?php if (empty($recentActivities) && empty($recentOrders)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="ti ti-inbox fs-36 d-block mb-2"></i>
                            <p class="mb-0">No recent activity recorded yet.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentOrders as $ro): ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-success-subtle text-success p-2 me-3">
                                            <i class="ti ti-shopping-cart fs-16"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($ro['tenant_name'] ?? 'Merchant') ?></span>
                                            <span class="text-muted small"> completed sale #<?= htmlspecialchars($ro['order_no']) ?></span>
                                            <div class="text-muted" style="font-size: 11px;"><?= date('M d, H:i', strtotime($ro['created_at'])) ?> &bull; <?= strtoupper($ro['payment_method'] ?? 'CASH') ?></div>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-success">+KES <?= number_format((float)$ro['total_amount'], 2) ?></span>
                                </li>
                            <?php endforeach; ?>

                            <?php foreach ($recentActivities as $act): ?>
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-primary-subtle text-primary p-2 me-3">
                                            <i class="ti ti-bolt fs-16"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($act['tenant_name'] ?? 'System') ?></span>:
                                            <span class="text-muted small"><?= htmlspecialchars($act['description'] ?: $act['action_type']) ?></span>
                                            <div class="text-muted" style="font-size: 11px;"><?= date('M d, H:i', strtotime($act['created_at'])) ?> by <?= htmlspecialchars($act['user_name'] ?? 'Admin') ?> (<?= htmlspecialchars($act['ip_address'] ?? '127.0.0.1') ?>)</div>
                                        </div>
                                    </div>
                                    <span class="badge bg-light text-secondary border"><?= htmlspecialchars($act['action_type']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pending Telecom Sender ID Approvals -->
        <div class="col-lg-5">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">
                            <i class="ti ti-id-badge text-warning me-2"></i>Sender ID Queue
                            <?php if ($intel['pending_sender_ids'] > 0): ?>
                                <span class="badge bg-warning text-dark ms-1"><?= $intel['pending_sender_ids'] ?> Pending</span>
                            <?php endif; ?>
                        </h5>
                        <p class="text-muted small mb-0">Custom alphanumeric tags awaiting approval</p>
                    </div>
                    <a href="sender-ids.php" class="btn btn-sm btn-light border">View All</a>
                </div>

                <?php if (empty($pendingSenderReqs)): ?>
                    <div class="text-center py-4 text-muted bg-light rounded-3">
                        <i class="ti ti-circle-check text-success fs-36 d-block mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1">Queue Clear!</h6>
                        <p class="small text-muted mb-0">All Sender ID requests have been reviewed.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Tenant / Sender ID</th>
                                    <th>Certificate</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingSenderReqs as $sr): ?>
                                    <tr>
                                        <td>
                                            <strong class="d-block text-dark"><?= htmlspecialchars($sr['sender_id']) ?></strong>
                                            <span class="small text-muted"><?= htmlspecialchars($sr['tenant_name']) ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($sr['certificate_file'])): ?>
                                                <a href="../<?= htmlspecialchars($sr['certificate_file']) ?>" target="_blank" class="badge bg-info-subtle text-info border">
                                                    <i class="ti ti-file-text me-1"></i> View Doc
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="sender-ids.php" class="btn btn-sm btn-primary py-1 px-2">Review</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Registered Tenants Directory Snapshot -->
    <div class="sa-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-building-store text-primary me-2"></i>Recently Onboarded Businesses</h5>
                <p class="text-muted small mb-0">Latest merchants and their store activity footprint</p>
            </div>
            <a href="tenants.php" class="btn btn-sm btn-primary">Go to Full Tenant Directory &rarr;</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Business Name</th>
                        <th>Owner Email / Phone</th>
                        <th>Status</th>
                        <th>Catalog</th>
                        <th>Orders</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestTenants as $t): ?>
                        <tr>
                            <td>
                                <strong class="d-block text-dark"><?= htmlspecialchars($t['name']) ?></strong>
                                <span class="small text-muted"><?= htmlspecialchars($t['country'] ?: 'KE') ?> &bull; <?= htmlspecialchars($t['currency'] ?: 'KES') ?></span>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($t['email'] ?: 'No email') ?></div>
                                <small class="text-muted"><?= htmlspecialchars($t['phone'] ?: 'No phone') ?></small>
                            </td>
                            <td>
                                <?php if ($t['status'] === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success"><i class="ti ti-check me-1"></i> Active</span>
                                <?php elseif ($t['status'] === 'suspended'): ?>
                                    <span class="badge bg-danger-subtle text-danger"><i class="ti ti-ban me-1"></i> Suspended</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning"><?= htmlspecialchars(ucfirst($t['status'] ?: 'Pending')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= number_format($t['product_count']) ?> items</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= number_format($t['order_count']) ?> sales</span>
                            </td>
                            <td class="small text-muted">
                                <?= date('M d, Y', strtotime($t['created_at'])) ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-dark me-1" onclick="impersonateTenant(<?= (int)$t['id'] ?>, '<?= addslashes($t['name']) ?>')" title="Ghost Login">
                                    <i class="ti ti-login"></i>
                                </button>
                                <?php if ($t['status'] === 'suspended'): ?>
                                    <button class="btn btn-sm btn-success" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'activate', '<?= addslashes($t['name']) ?>')" title="Activate">
                                        <i class="ti ti-check"></i>
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'suspend', '<?= addslashes($t['name']) ?>')" title="Suspend">
                                        <i class="ti ti-ban"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<!-- ApexCharts Initalization -->
<script>
$(document).ready(function() {
    // 1. Actions Volume Bar Chart
    var actionsOptions = {
        series: [{
            name: 'Operations Count',
            data: [
                <?= (int)$intel['module_counts']['products'] ?>,
                <?= (int)$intel['module_counts']['invoices'] ?>,
                <?= (int)$intel['module_counts']['orders'] ?>,
                <?= (int)$intel['module_counts']['quotes'] ?>,
                <?= (int)$intel['module_counts']['customers'] ?>,
                <?= (int)$intel['module_counts']['sms'] ?>,
                <?= (int)$intel['module_counts']['meetings'] ?>,
                <?= (int)$intel['module_counts']['projects'] ?>,
                <?= (int)$intel['module_counts']['employees'] ?>
            ]
        }],
        chart: {
            type: 'bar',
            height: 280,
            toolbar: { show: false }
        },
        colors: ['#4f46e5'],
        plotOptions: {
            bar: {
                borderRadius: 6,
                horizontal: false,
                columnWidth: '45%',
            }
        },
        dataLabels: { enabled: false },
        xaxis: {
            categories: ['Products', 'Invoices', 'POS Orders', 'Quotes', 'Customers', 'Bulk SMS', 'Meetings', 'Projects', 'Staff']
        },
        yaxis: {
            title: { text: 'Total Platform Volume' }
        },
        grid: {
            borderColor: '#f1f5f9'
        }
    };
    new ApexCharts(document.querySelector("#actionsVolumeChart"), actionsOptions).render();

    // 2. Feature Adoption Donut
    var donutOptions = {
        series: [
            <?= (int)$intel['module_counts']['products'] ?>,
            <?= (int)$intel['module_counts']['invoices'] ?>,
            <?= (int)$intel['module_counts']['orders'] ?>,
            <?= (int)$intel['module_counts']['sms'] + 1 ?>,
            <?= (int)$intel['module_counts']['projects'] + (int)$intel['module_counts']['employees'] ?>
        ],
        chart: {
            type: 'donut',
            height: 260
        },
        labels: ['Catalog', 'CRM Invoicing', 'POS Sales', 'Bulk SMS', 'HR & Projects'],
        colors: ['#4f46e5', '#10b981', '#f59e0b', '#06b6d4', '#8b5cf6'],
        legend: {
            position: 'bottom'
        },
        dataLabels: {
            enabled: false
        }
    };
    new ApexCharts(document.querySelector("#featureAdoptionDonut"), donutOptions).render();
});
</script>
