<?php
$pageTitle = 'Tenant Directory & Operations';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Filter parameter
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

// Build query
$whereClauses = [];
$params = [];

if ($filter === 'active') {
    $whereClauses[] = "t.status = 'active'";
} elseif ($filter === 'suspended') {
    $whereClauses[] = "t.status = 'suspended'";
} elseif ($filter === 'pending') {
    $whereClauses[] = "(t.status = 'pending' OR t.status = 'pending_verification' OR t.abandoned_resume_token IS NOT NULL)";
}

if (!empty($search)) {
    $whereClauses[] = "(t.name LIKE ? OR t.email LIKE ? OR t.phone LIKE ? OR t.city LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

$tenantsQuery = "
    SELECT t.*,
           (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) as user_count,
           (SELECT COUNT(*) FROM products p WHERE p.tenant_id = t.id) as product_count,
           (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) as order_count,
           (SELECT COALESCE(SUM(total_amount), 0) FROM orders o WHERE o.tenant_id = t.id) as order_gmv,
           (SELECT COUNT(*) FROM invoices i WHERE i.tenant_id = t.id AND i.is_deleted = 0) as invoice_count,
           (SELECT balance FROM sms_credits sc WHERE sc.tenant_id = t.id LIMIT 1) as sms_balance,
           (SELECT MAX(created_at) FROM orders o WHERE o.tenant_id = t.id) as last_order_at,
           (SELECT MAX(last_activity) FROM users u WHERE u.tenant_id = t.id) as last_user_activity
    FROM tenants t
    {$whereSql}
    ORDER BY t.id DESC
";

$stmt = $pdo->prepare($tenantsQuery);
$stmt->execute($params);
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts for filter pills
$countAll = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
$countActive = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'active'")->fetchColumn();
$countSuspended = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'suspended'")->fetchColumn();
$countPending = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE (status = 'pending' OR status = 'pending_verification' OR abandoned_resume_token IS NOT NULL)")->fetchColumn();
?>

<div class="sa-content-wrapper">
    <!-- Header & Controls -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-building-store text-primary me-2"></i>Tenant Directory &amp; Lifecycle
            </h3>
            <p class="text-muted small mb-0">Manage merchant accounts, monitor health scores, inspect stores, or toggle access.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm rounded-pill" onclick="location.reload()">
                <i class="ti ti-refresh me-1"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="sa-card p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="btn-group" role="group">
                <a href="<?= saUrl('tenants') ?>" class="btn btn-sm <?= ($filter === 'all') ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    All Tenants <span class="badge bg-light text-dark ms-1"><?= $countAll ?></span>
                </a>
                <a href="<?= saUrl('tenants') ?>?filter=active" class="btn btn-sm <?= ($filter === 'active') ? 'btn-success' : 'btn-outline-secondary' ?>">
                    Active <span class="badge bg-light text-dark ms-1"><?= $countActive ?></span>
                </a>
                <a href="<?= saUrl('tenants') ?>?filter=suspended" class="btn btn-sm <?= ($filter === 'suspended') ? 'btn-danger' : 'btn-outline-secondary' ?>">
                    Suspended <span class="badge bg-light text-dark ms-1"><?= $countSuspended ?></span>
                </a>
                <a href="<?= saUrl('tenants') ?>?filter=pending" class="btn btn-sm <?= ($filter === 'pending') ? 'btn-warning' : 'btn-outline-secondary' ?>">
                    Pending Setup <span class="badge bg-light text-dark ms-1"><?= $countPending ?></span>
                </a>
            </div>

            <form method="GET" action="<?= saUrl('tenants') ?>" class="d-flex align-items-center gap-2">
                <?php if ($filter !== 'all'): ?>
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <?php endif; ?>
                <div class="input-group input-group-sm" style="width: 280px;">
                    <span class="input-group-text bg-white border-end-0"><i class="ti ti-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search business, email, phone..." value="<?= htmlspecialchars($search) ?>">
                    <?php if (!empty($search)): ?>
                        <a href="<?= saUrl('tenants') ?><?= ($filter !== 'all') ? '?filter=' . urlencode($filter) : '' ?>" class="btn btn-outline-secondary">✕</a>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit">Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Tenants Table -->
    <div class="sa-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tenantsTable">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>ID</th>
                        <th>Business Profile</th>
                        <th>Owner &amp; Contacts</th>
                        <th>Health / Engagement</th>
                        <th>Volume &amp; Items</th>
                        <th>SMS Balance</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tenants)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="ti ti-building-off fs-36 d-block mb-2 text-secondary"></i>
                                <h6 class="fw-bold mb-1">No Tenants Found</h6>
                                <p class="small text-muted mb-0">No merchant businesses match your current filter criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tenants as $t): ?>
                            <?php
                            // Calculate Health Status
                            $latestActivity = max(
                                strtotime($t['last_order_at'] ?? '2000-01-01'),
                                strtotime($t['last_user_activity'] ?? '2000-01-01')
                            );
                            $daysSinceActivity = round((time() - $latestActivity) / 86400);

                            if ($latestActivity > strtotime('2000-01-01') && $daysSinceActivity <= 3) {
                                $healthClass = 'bg-success-subtle text-success';
                                $healthIcon = 'ti-activity';
                                $healthLabel = 'Highly Active';
                            } elseif ($latestActivity > strtotime('2000-01-01') && $daysSinceActivity <= 14) {
                                $healthClass = 'bg-primary-subtle text-primary';
                                $healthIcon = 'ti-check';
                                $healthLabel = 'Moderate';
                            } else {
                                $healthClass = 'bg-danger-subtle text-danger';
                                $healthIcon = 'ti-alert-circle';
                                $healthLabel = 'Dormant';
                            }
                            ?>
                            <tr>
                                <td class="text-muted fw-bold">#<?= (int)$t['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-3 bg-light border p-2 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                            <i class="ti ti-building fs-22 text-secondary"></i>
                                        </div>
                                        <div>
                                            <strong class="d-block text-dark fs-14"><?= htmlspecialchars($t['name']) ?></strong>
                                            <span class="small text-muted">
                                                <?= htmlspecialchars($t['industry'] ?: 'Retail / POS') ?> &bull; 
                                                <?= htmlspecialchars($t['city'] ?: ($t['country'] ?: 'Kenya')) ?>
                                            </span>
                                            <?php if (!empty($t['tax_pin'])): ?>
                                                <span class="badge bg-light text-muted border ms-1" style="font-size: 10px;">PIN: <?= htmlspecialchars($t['tax_pin']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= htmlspecialchars($t['email'] ?: 'No email') ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($t['phone'] ?: 'No phone') ?></div>
                                    <span class="badge bg-light text-muted border" style="font-size: 10px;"><?= (int)$t['user_count'] ?> Staff Users</span>
                                </td>
                                <td>
                                    <span class="badge <?= $healthClass ?> px-2 py-1 mb-1">
                                        <i class="ti <?= $healthIcon ?> me-1"></i> <?= $healthLabel ?>
                                    </span>
                                    <div class="text-muted" style="font-size: 11px;">
                                        <?php if ($latestActivity > strtotime('2000-01-01')): ?>
                                            Active <?= $daysSinceActivity ?>d ago
                                        <?php else: ?>
                                            Never transacted
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <strong><?= number_format($t['order_count']) ?></strong> orders
                                        <span class="text-muted">(KES <?= number_format((float)$t['order_gmv'], 0) ?>)</span>
                                    </div>
                                    <div class="small text-muted">
                                        <?= number_format($t['product_count']) ?> products &bull; <?= number_format($t['invoice_count']) ?> invoices
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-bold <?= ((int)($t['sms_balance'] ?? 0) > 0) ? 'text-success' : 'text-danger' ?>">
                                        <?= number_format((int)($t['sms_balance'] ?? 0)) ?>
                                    </span>
                                    <span class="small text-muted">units</span>
                                </td>
                                <td>
                                    <div class="fw-semibold" style="color:var(--sa-text);white-space:nowrap"><?= date('M j, Y', strtotime($t['created_at'])) ?></div>
                                    <small><?= date('g:i A', strtotime($t['created_at'])) ?> · <?= (function_exists('saTimeAgo') ? saTimeAgo($t['created_at']) : '') ?></small>
                                </td>
                                <td>
                                    <?php if ($t['status'] === 'active'): ?>
                                        <span class="badge bg-success text-white px-2 py-1">
                                            <i class="ti ti-circle-check me-1"></i> Active
                                        </span>
                                    <?php elseif ($t['status'] === 'suspended'): ?>
                                        <span class="badge bg-danger text-white px-2 py-1">
                                            <i class="ti ti-ban me-1"></i> Suspended
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark px-2 py-1">
                                            <?= htmlspecialchars(ucfirst($t['status'] ?: 'Pending')) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Ghost Mode / Impersonate -->
                                        <button class="btn btn-outline-dark" onclick="impersonateTenant(<?= (int)$t['id'] ?>, '<?= addslashes($t['name']) ?>')" title="Ghost Login (Impersonate)">
                                            <i class="ti ti-login"></i>
                                        </button>

                                        <!-- View Diagnostics / Dossier Modal -->
                                        <button class="btn btn-outline-info" onclick='viewTenantDetails(<?= json_encode($t) ?>)' title="View Store Dossier">
                                            <i class="ti ti-eye"></i>
                                        </button>

                                        <!-- Suspend or Activate -->
                                        <?php if ($t['status'] === 'suspended'): ?>
                                            <button class="btn btn-success" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'activate', '<?= addslashes($t['name']) ?>')" title="Activate Account">
                                                <i class="ti ti-check"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-outline-danger" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'suspend', '<?= addslashes($t['name']) ?>')" title="Suspend Account">
                                                <i class="ti ti-ban"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Setup Reminder for abandoned -->
                                        <?php if (!empty($t['abandoned_resume_token']) || $t['status'] !== 'active'): ?>
                                            <button class="btn btn-outline-warning" onclick="sendRecoveryEmail(<?= (int)$t['id'] ?>)" title="Send Setup Recovery Email">
                                                <i class="ti ti-mail"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tenant Dossier & Diagnostics Modal -->
<div class="modal fade" id="tenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="tenantModalTitle">
                    <i class="ti ti-building me-2"></i>Tenant Dossier
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="tenantModalBody">
                <!-- Dynamically populated -->
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="modalGhostBtn">Ghost Login to Store</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function viewTenantDetails(t) {
    $('#tenantModalTitle').html('<i class="ti ti-building me-2"></i>' + t.name + ' (Tenant #' + t.id + ')');
    
    var html = `
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded border">
                    <h6 class="fw-bold text-dark mb-2"><i class="ti ti-info-circle me-1 text-primary"></i>Company Profile</h6>
                    <div><strong>Business Name:</strong> ${t.name || 'N/A'}</div>
                    <div><strong>Industry:</strong> ${t.industry || 'General Retail'}</div>
                    <div><strong>Email:</strong> ${t.email || 'N/A'}</div>
                    <div><strong>Phone:</strong> ${t.phone || 'N/A'}</div>
                    <div><strong>City/Country:</strong> ${(t.city || '') + ' ' + (t.country || 'KE')}</div>
                    <div><strong>Currency:</strong> ${t.currency || 'KES'} (${t.currency_symbol || 'KSh'})</div>
                    <div><strong>Tax PIN:</strong> ${t.tax_pin || 'Not Provided'}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded border">
                    <h6 class="fw-bold text-dark mb-2"><i class="ti ti-activity me-1 text-success"></i>Store Volume & Stats</h6>
                    <div><strong>Staff Users:</strong> ${t.user_count || 0}</div>
                    <div><strong>Catalog Items:</strong> ${t.product_count || 0} products</div>
                    <div><strong>Total Sales:</strong> ${t.order_count || 0} orders (KES ${Number(t.order_gmv || 0).toLocaleString()})</div>
                    <div><strong>Invoices:</strong> ${t.invoice_count || 0} created</div>
                    <div><strong>SMS Balance:</strong> ${t.sms_balance || 0} units</div>
                    <div><strong>Registered On:</strong> ${t.created_at || 'N/A'}</div>
                </div>
            </div>
        </div>

        <div class="p-3 bg-light rounded border mb-3">
            <h6 class="fw-bold text-dark mb-2"><i class="ti ti-device-mobile me-1 text-warning"></i>Daraja / M-Pesa Integration Status</h6>
            <div class="row">
                <div class="col-sm-6">
                    <div><strong>Shortcode:</strong> ${t.mpesa_shortcode || t.daraja_shortcode || 'Not Configured'}</div>
                    <div><strong>Till / Paybill:</strong> ${t.mpesa_till_number || 'Default'}</div>
                </div>
                <div class="col-sm-6">
                    <div><strong>Environment:</strong> <span class="badge ${t.is_daraja_live ? 'bg-success' : 'bg-secondary'}">${t.is_daraja_live ? 'Live Production' : 'Sandbox / Test'}</span></div>
                    <div><strong>Integration Tested:</strong> <span class="badge ${t.daraja_tested ? 'bg-success' : 'bg-warning'}">${t.daraja_tested ? 'Tested & Working' : 'Not Tested'}</span></div>
                </div>
            </div>
        </div>
    `;

    $('#tenantModalBody').html(html);
    $('#modalGhostBtn').off('click').on('click', function() {
        impersonateTenant(t.id, t.name);
    });

    new bootstrap.Modal(document.getElementById('tenantModal')).show();
}

function sendRecoveryEmail(tenantId) {
    Swal.fire({
        title: 'Send Setup Recovery Email?',
        text: 'An automated email with a 1-click resume setup link will be dispatched to this tenant.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Send Email'
    }).then((res) => {
        if (res.isConfirmed) {
            $.post('../api/super-admin/actions.php', {
                action: 'send_recovery_reminder',
                tenant_id: tenantId
            }, function(resp) {
                if (resp.success) {
                    Swal.fire('Sent!', resp.message, 'success');
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }, 'json');
        }
    });
}
</script>
