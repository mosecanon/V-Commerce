<?php
$pageTitle = 'Global System Audit Trail';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$tenantFilter = isset($_GET['tenant_id']) && is_numeric($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;
$actionFilter = trim($_GET['action_type'] ?? '');

$where = [];
$params = [];

if ($tenantFilter > 0) {
    $where[] = "al.tenant_id = ?";
    $params[] = $tenantFilter;
}

if (!empty($actionFilter)) {
    $where[] = "al.action_type = ?";
    $params[] = $actionFilter;
}

$whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$stmt = $pdo->prepare("
    SELECT al.*, t.name as tenant_name, u.name as user_name, u.email as user_email
    FROM action_logs al
    LEFT JOIN tenants t ON al.tenant_id = t.id
    LEFT JOIN users u ON al.user_id = u.id
    {$whereSql}
    ORDER BY al.id DESC
    LIMIT 100
");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all tenants for dropdown filter
$allTenants = $pdo->query("SELECT id, name FROM tenants ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Distinct action types
$actionTypes = $pdo->query("SELECT DISTINCT action_type FROM action_logs ORDER BY action_type ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="sa-content-wrapper">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-history text-info me-2"></i>Global System Audit Trail
            </h3>
            <p class="text-muted small mb-0">Immutable record of merchant operations, administrative suspensions, and security events.</p>
        </div>
        <div>
            <button class="btn btn-outline-secondary btn-sm rounded-pill" onclick="location.reload()">
                <i class="ti ti-refresh me-1"></i> Refresh Logs
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="sa-card p-3 mb-4">
        <form method="GET" action="<?= saUrl('activity-logs') ?>" class="row g-2 align-items-center">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Filter by Merchant Tenant</label>
                <select name="tenant_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- All Merchants --</option>
                    <?php foreach ($allTenants as $at): ?>
                        <option value="<?= $at['id'] ?>" <?= ($tenantFilter === (int)$at['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($at['name']) ?> (#<?= $at['id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Filter by Action Type</label>
                <select name="action_type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- All Action Types --</option>
                    <?php foreach ($actionTypes as $at): ?>
                        <option value="<?= htmlspecialchars($at) ?>" <?= ($actionFilter === $at) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($at) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <?php if ($tenantFilter > 0 || !empty($actionFilter)): ?>
                    <a href="<?= saUrl('activity-logs') ?>" class="btn btn-sm btn-outline-secondary me-2">Clear Filters</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary">Apply Filter</button>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="sa-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Timestamp</th>
                        <th>Merchant Store</th>
                        <th>User / Operator</th>
                        <th>Action Type</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th class="text-end">Payload</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ti ti-history-off fs-36 d-block mb-2 text-secondary"></i>
                                <h6 class="fw-bold mb-1">No Audit Logs Found</h6>
                                <p class="small text-muted mb-0">No entries match your search criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="small text-muted font-monospace">
                                    <?= date('M d, Y H:i:s', strtotime($l['created_at'])) ?>
                                </td>
                                <td>
                                    <strong class="text-dark small d-block"><?= htmlspecialchars($l['tenant_name'] ?? 'System Core') ?></strong>
                                    <span class="text-muted" style="font-size: 10px;">ID: #<?= (int)$l['tenant_id'] ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= htmlspecialchars($l['user_name'] ?? 'System / Anonymous') ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($l['user_email'] ?? '') ?></small>
                                </td>
                                <td>
                                    <?php
                                    $act = $l['action_type'];
                                    $badge = 'bg-primary-subtle text-primary';
                                    if (strpos($act, 'suspend') !== false || strpos($act, 'deactivat') !== false) {
                                        $badge = 'bg-danger-subtle text-danger';
                                    } elseif (strpos($act, 'activat') !== false || strpos($act, 'create') !== false) {
                                        $badge = 'bg-success-subtle text-success';
                                    }
                                    ?>
                                    <span class="badge <?= $badge ?> border px-2 py-1 font-monospace">
                                        <?= htmlspecialchars($act) ?>
                                    </span>
                                </td>
                                <td class="small text-dark" style="max-width: 280px;">
                                    <?= htmlspecialchars($l['description'] ?: 'None') ?>
                                </td>
                                <td class="small font-monospace text-muted">
                                    <?= htmlspecialchars($l['ip_address'] ?? '127.0.0.1') ?>
                                </td>
                                <td class="text-end">
                                    <?php if (!empty($l['new_values']) || !empty($l['old_values'])): ?>
                                        <button class="btn btn-sm btn-outline-dark py-0 px-2" onclick='showPayload(<?= json_encode($l['old_values']) ?>, <?= json_encode($l['new_values']) ?>)'>
                                            <i class="ti ti-code"></i> JSON
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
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

<!-- Payload Inspector Modal -->
<div class="modal fade" id="payloadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="ti ti-code me-2"></i>Audit Log Payload Inspector</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-muted small text-uppercase">Old Values (Before)</h6>
                        <pre id="oldValPre" class="p-3 bg-light rounded border text-muted small" style="max-height: 300px; overflow-y: auto;"></pre>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-muted small text-uppercase">New Values (After)</h6>
                        <pre id="newValPre" class="p-3 bg-light rounded border text-dark small" style="max-height: 300px; overflow-y: auto;"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function showPayload(oldVal, newVal) {
    try {
        $('#oldValPre').text(oldVal ? JSON.stringify(JSON.parse(oldVal), null, 2) : 'None');
    } catch(e) {
        $('#oldValPre').text(oldVal || 'None');
    }

    try {
        $('#newValPre').text(newVal ? JSON.stringify(JSON.parse(newVal), null, 2) : 'None');
    } catch(e) {
        $('#newValPre').text(newVal || 'None');
    }

    new bootstrap.Modal(document.getElementById('payloadModal')).show();
}
</script>
