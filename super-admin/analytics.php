<?php
$pageTitle = 'Feature Adoption & Usage Analytics';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Total tenants for adoption percentage calculations
$totalTenants = max(1, $intel['total_tenants']);

// 1. Adoption metrics by feature
$tenantsWithProducts = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM products")->fetchColumn();
$tenantsWithOrders   = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM orders")->fetchColumn();
$tenantsWithInvoices = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM invoices WHERE is_deleted = 0")->fetchColumn();
$tenantsWithSms      = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM sms_logs")->fetchColumn();
$tenantsWithMeetings = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM calendar_events")->fetchColumn();
$tenantsWithProjects = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM projects")->fetchColumn();

// Percentages
$pctProducts = round(($tenantsWithProducts / $totalTenants) * 100);
$pctOrders   = round(($tenantsWithOrders / $totalTenants) * 100);
$pctInvoices = round(($tenantsWithInvoices / $totalTenants) * 100);
$pctSms      = round(($tenantsWithSms / $totalTenants) * 100);
$pctMeetings = round(($tenantsWithMeetings / $totalTenants) * 100);
$pctProjects = round(($tenantsWithProjects / $totalTenants) * 100);

// 2. Power Tenants ranked by activity
$powerTenants = $pdo->query("
    SELECT t.id, t.name, t.email, t.created_at,
           (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) as order_count,
           (SELECT COALESCE(SUM(total_amount), 0) FROM orders o WHERE o.tenant_id = t.id) as total_gmv,
           (SELECT COUNT(*) FROM products p WHERE p.tenant_id = t.id) as product_count,
           (SELECT COUNT(*) FROM invoices i WHERE i.tenant_id = t.id) as invoice_count
    FROM tenants t
    WHERE t.status = 'active'
    ORDER BY (order_count + invoice_count + product_count) DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

// 3. Drop-off / Onboarding Drop analysis (Merchants with 0 orders and 0 products)
$stalledTenants = $pdo->query("
    SELECT t.id, t.name, t.email, t.phone, t.created_at,
           (SELECT COUNT(*) FROM products p WHERE p.tenant_id = t.id) as product_count,
           (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) as order_count
    FROM tenants t
    HAVING product_count = 0 AND order_count = 0
    ORDER BY t.id DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="sa-content-wrapper">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-chart-dots text-primary me-2"></i>Feature Adoption &amp; Usage Intelligence
            </h3>
            <p class="text-muted small mb-0">Discover which system capabilities tenants use most, where drop-offs happen, and who your power merchants are.</p>
        </div>
        <a href="<?= saUrl('tenants') ?>" class="btn btn-outline-primary btn-sm rounded-pill">
            <i class="ti ti-building me-1"></i> View All Merchants
        </a>
    </div>

    <!-- Feature Adoption Funnel Progress Bars -->
    <div class="sa-card p-4 mb-4">
        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-filter text-info me-2"></i>Merchant Feature Adoption Funnel</h5>
        <p class="text-muted small mb-4">Percentage of registered businesses that actively adopted each core module</p>

        <div class="row g-4">
            <!-- Catalog / Products -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-packages text-primary me-1"></i>Catalog &amp; Inventory</span>
                        <span class="fw-bold text-primary"><?= $pctProducts ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pctProducts ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithProducts ?> of <?= $totalTenants ?> businesses added products</span>
                </div>
            </div>

            <!-- CRM Invoicing -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-file-invoice text-success me-1"></i>CRM Invoicing</span>
                        <span class="fw-bold text-success"><?= $pctInvoices ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pctInvoices ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithInvoices ?> of <?= $totalTenants ?> businesses issued invoices</span>
                </div>
            </div>

            <!-- POS Register Orders -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-shopping-cart text-warning me-1"></i>POS Cash Register</span>
                        <span class="fw-bold text-warning"><?= $pctOrders ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pctOrders ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithOrders ?> of <?= $totalTenants ?> businesses processed sales</span>
                </div>
            </div>

            <!-- Bulk SMS -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-message-dots text-info me-1"></i>Bulk SMS Marketing</span>
                        <span class="fw-bold text-info"><?= $pctSms ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-info" role="progressbar" style="width: <?= $pctSms ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithSms ?> of <?= $totalTenants ?> businesses sent SMS</span>
                </div>
            </div>

            <!-- Calendar Meetings -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-calendar-event text-danger me-1"></i>Calendar &amp; Reminders</span>
                        <span class="fw-bold text-danger"><?= $pctMeetings ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $pctMeetings ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithMeetings ?> of <?= $totalTenants ?> businesses scheduled events</span>
                </div>
            </div>

            <!-- Projects & Workforce -->
            <div class="col-md-6 col-lg-4">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark"><i class="ti ti-folder text-purple me-1"></i>Projects &amp; Tasks</span>
                        <span class="fw-bold text-purple"><?= $pctProjects ?>%</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-dark" role="progressbar" style="width: <?= $pctProjects ?>%"></div>
                    </div>
                    <span class="small text-muted"><?= $tenantsWithProjects ?> of <?= $totalTenants ?> businesses created projects</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Power Users vs Stalled Tenants -->
    <div class="row g-4 mb-4">
        <!-- Power Users -->
        <div class="col-lg-7">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-flame text-danger me-2"></i>Top Power Merchants</h5>
                        <p class="text-muted small mb-0">Businesses driving the highest volume on V-Commerce</p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Business</th>
                                <th>Catalog</th>
                                <th>Invoices</th>
                                <th>Sales Orders</th>
                                <th>Total GMV</th>
                                <th class="text-end">Ghost Mode</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($powerTenants as $pt): ?>
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block"><?= htmlspecialchars($pt['name']) ?></strong>
                                        <span class="small text-muted"><?= htmlspecialchars($pt['email']) ?></span>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= number_format($pt['product_count']) ?></span></td>
                                    <td><span class="badge bg-light text-dark border"><?= number_format($pt['invoice_count']) ?></span></td>
                                    <td><span class="badge bg-success-subtle text-success fw-bold"><?= number_format($pt['order_count']) ?></span></td>
                                    <td><strong class="text-dark">KES <?= number_format((float)$pt['total_gmv'], 0) ?></strong></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-dark" onclick="impersonateTenant(<?= (int)$pt['id'] ?>, '<?= addslashes($pt['name']) ?>')">
                                            <i class="ti ti-login"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Stalled / Needing Onboarding Interventions -->
        <div class="col-lg-5">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-hourglass-empty text-warning me-2"></i>Stalled Onboarding (0 Activity)</h5>
                        <p class="text-muted small mb-0">Registered accounts that haven't added products or sales yet</p>
                    </div>
                </div>

                <?php if (empty($stalledTenants)): ?>
                    <div class="text-center py-4 text-muted bg-light rounded">
                        <i class="ti ti-check-circle text-success fs-36 d-block mb-2"></i>
                        <h6 class="fw-bold">No Stalled Merchants</h6>
                        <p class="small text-muted mb-0">Every registered merchant has recorded at least 1 product or order!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Business</th>
                                    <th>Registered</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stalledTenants as $st): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-dark d-block"><?= htmlspecialchars($st['name']) ?></strong>
                                            <span class="small text-muted"><?= htmlspecialchars($st['email'] ?: $st['phone']) ?></span>
                                        </td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($st['created_at'])) ?></td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-warning py-1 px-2" onclick="sendRecoveryEmail(<?= (int)$st['id'] ?>)" title="Send Re-engagement Email">
                                                <i class="ti ti-mail me-1"></i> Re-engage
                                            </button>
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
