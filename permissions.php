<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
require_once 'inc/cache.php';
requirePermission('write_roles');

$roleId   = (int)($_GET['role_id'] ?? ($_GET['params'][0] ?? 0));
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);

// Fetch role details
$stmt = $pdo->prepare("SELECT id, name, status FROM roles WHERE id = ? AND tenant_id = ? LIMIT 1");
$stmt->execute([$roleId, $tenantId]);
$role = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$role) {
    header("Location: " . url('roles-permissions'));
    exit;
}

$roleName = $role['name'];

// 1. Fetch & Redis cache all permissions grouped by module (1 hour TTL)
$modulesCacheKey = "pos:all_permissions_grouped";
$modules = cache_remember($modulesCacheKey, 3600, function() use ($pdo) {
    $stmt = $pdo->query("SELECT id, name, label, module FROM permissions ORDER BY module ASC, label ASC");
    $grouped = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $mod = $row['module'];
        if (!isset($grouped[$mod])) {
            $grouped[$mod] = [
                'module' => $mod,
                'permissions' => []
            ];
        }
        $grouped[$mod]['permissions'][] = [
            'id'    => (int)$row['id'],
            'name'  => $row['name'],
            'label' => $row['label']
        ];
    }
    return array_values($grouped);
});

// 2. Fetch & Redis cache granted permission IDs for this specific tenant & role (15 mins TTL)
$grantedCacheKey = "tenant:{$tenantId}:role:{$roleId}:granted_perms";
$grantedIds = cache_remember($grantedCacheKey, 900, function() use ($pdo, $roleId, $tenantId) {
    $stmt = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role_id = ? AND tenant_id = ? AND granted = 1");
    $stmt->execute([$roleId, $tenantId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
});

$grantedLookup = array_flip($grantedIds);

// Total counts
$totalPermsCount = 0;
foreach ($modules as $m) {
    $totalPermsCount += count($m['permissions']);
}
$grantedCount = count($grantedIds);

include_once 'inc/navigation.php';
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div class="page-title">
                <h4 class="fw-bold mb-1">
                    <i class="ti ti-shield-lock me-2 text-primary"></i>Role Permissions
                </h4>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted">Configuring authorizations for:</span>
                    <span class="badge bg-primary fs-13 px-2 py-1"><?= htmlspecialchars($roleName) ?></span>
                    <span class="badge bg-<?= $role['status'] === 'active' ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= $role['status'] === 'active' ? 'success' : 'secondary' ?> border px-2 py-1">
                        <?= ucfirst($role['status']) ?>
                    </span>
                    <span class="badge bg-light text-dark border px-2 py-1 ms-1" id="permCountBadge">
                        <i class="ti ti-check me-1 text-success"></i><span id="activePermCount"><?= $grantedCount ?></span> / <?= $totalPermsCount ?> granted
                    </span>
                </div>
            </div>
            <div>
                <a href="<?= url('roles-permissions') ?>" class="btn btn-outline-primary d-inline-flex align-items-center">
                    <i class="ti ti-arrow-left me-1"></i> Back to Roles
                </a>
            </div>
        </div>

        <!-- Permissions Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-3 py-3">
                <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 480px;">
                    <div class="position-relative w-100">
                        <input type="text" id="permSearchInput" class="form-control form-control-sm ps-4 pe-4" 
                               placeholder="Search module or permission name..." 
                               onkeyup="filterPermissions(this.value)">
                        <span class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted">
                            <i class="ti ti-search fs-14"></i>
                        </span>
                        <button type="button" id="clearSearchBtn" class="btn btn-sm btn-link text-muted position-absolute end-0 top-50 translate-middle-y me-1 p-0 d-none" onclick="clearSearch()" title="Clear">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted"><i class="ti ti-bolt text-warning me-1"></i>Live auto-save enabled</span>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-custom-data align-middle mb-0" id="permissionsTable">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 220px;">Module</th>
                                <th style="width: 130px;" class="text-center">Allow All</th>
                                <th>Assigned Permissions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modules as $m): 
                                $moduleName = $m['module'];
                                $formattedModName = ucwords(str_replace('_', ' ', $moduleName));
                                $childPerms = $m['permissions'];
                                $childIds = array_column($childPerms, 'id');
                                
                                // Check if all child permissions are granted
                                $isAllGranted = !empty($childIds) && count(array_intersect($childIds, $grantedIds)) === count($childIds);
                            ?>
                            <tr class="module-row" data-module="<?= htmlspecialchars(strtolower($moduleName)) ?>">
                                <td class="module-name align-top pt-3">
                                    <span class="fw-bold text-dark d-block fs-14">
                                        <?= htmlspecialchars($formattedModName) ?>
                                    </span>
                                    <small class="text-muted"><?= count($childPerms) ?> permissions</small>
                                </td>

                                <td class="text-center align-top pt-3">
                                    <div class="form-check form-switch d-inline-block fs-5 mb-0">
                                        <input type="checkbox" class="form-check-input allow-all"
                                               data-module="<?= htmlspecialchars($moduleName) ?>" 
                                               data-role="<?= $roleId ?>" 
                                               data-tenant="<?= $tenantId ?>"
                                               title="Toggle all <?= htmlspecialchars($formattedModName) ?> permissions"
                                               <?= $isAllGranted ? 'checked' : '' ?>>
                                    </div>
                                </td>

                                <td class="perms-container align-top pt-3 pb-3">
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($childPerms as $p): 
                                            $checked = isset($grantedLookup[$p['id']]) ? 'checked' : '';
                                        ?>
                                        <div class="form-check form-check-inline perm-badge-item bg-light border rounded px-2 py-1 m-0">
                                            <input type="checkbox" class="form-check-input child-perm me-1"
                                                   data-role="<?= $roleId ?>"
                                                   data-tenant="<?= $tenantId ?>"
                                                   data-permission="<?= $p['id'] ?>"
                                                   data-module="<?= htmlspecialchars($moduleName) ?>"
                                                   id="perm-<?= $p['id'] ?>"
                                                   <?= $checked ?>>
                                            <label class="form-check-label small user-select-none text-dark" for="perm-<?= $p['id'] ?>">
                                                <?= htmlspecialchars($p['label']) ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="noPermsFound" style="display: none;">
                                <td colspan="3" class="text-center py-5 text-muted">
                                    <i class="ti ti-search-off fs-1 d-block mb-2 text-secondary"></i>
                                    No permissions match your search query.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php include_once 'inc/small-footer.php'; ?>
</div>

<!-- Floating Save Status Toast -->
<div id="saveToast" class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999; display: none;">
    <div class="toast show align-items-center text-white bg-dark border-0 shadow" role="alert">
        <div class="d-flex">
            <div class="toast-body py-2 px-3 small d-flex align-items-center gap-2">
                <i class="ti ti-check text-success fs-16"></i>
                <span id="saveToastMsg">Permissions saved</span>
            </div>
        </div>
    </div>
</div>

<?php include_once 'inc/footer.php'; ?>

<style>
.perm-badge-item {
    transition: background-color 0.15s ease, border-color 0.15s ease;
}
.perm-badge-item:hover {
    background-color: #f1f5f9;
    border-color: #cbd5e1;
}
.perm-badge-item:has(.child-perm:checked) {
    background-color: rgba(13, 110, 253, 0.08);
    border-color: rgba(13, 110, 253, 0.35);
}
</style>

<script>
let saveToastTimer = null;
function showToast(message) {
    const toast = document.getElementById('saveToast');
    const toastMsg = document.getElementById('saveToastMsg');
    if (!toast || !toastMsg) return;
    toastMsg.textContent = message;
    toast.style.display = 'block';
    clearTimeout(saveToastTimer);
    saveToastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 1800);
}

function updateActiveCount() {
    const checked = document.querySelectorAll(".child-perm:checked").length;
    const badge = document.getElementById("activePermCount");
    if (badge) badge.textContent = checked;
}

// Live real-time filter across module names and permission labels
function filterPermissions(query) {
    query = (query || '').toLowerCase().trim();
    const clearBtn = document.getElementById('clearSearchBtn');
    if (clearBtn) {
        clearBtn.classList.toggle('d-none', query === '');
    }

    const rows = document.querySelectorAll("#permissionsTable tbody tr.module-row");
    let visibleCount = 0;

    rows.forEach(row => {
        const modName = row.querySelector(".module-name")?.textContent.toLowerCase() || "";
        const permsText = row.querySelector(".perms-container")?.textContent.toLowerCase() || "";
        if (!query || modName.includes(query) || permsText.includes(query)) {
            row.style.display = "";
            visibleCount++;
        } else {
            row.style.display = "none";
        }
    });

    const noResults = document.getElementById("noPermsFound");
    if (noResults) {
        noResults.style.display = (visibleCount === 0) ? "" : "none";
    }
}

function clearSearch() {
    const input = document.getElementById('permSearchInput');
    if (input) {
        input.value = '';
        filterPermissions('');
        input.focus();
    }
}

document.addEventListener("change", function(e) {
    // 1. Allow All switch toggle
    if (e.target.classList.contains("allow-all")) {
        const row = e.target.closest("tr");
        const checked = e.target.checked;
        row.querySelectorAll(".child-perm").forEach(cb => cb.checked = checked);
        const role = e.target.dataset.role;
        const tenant = e.target.dataset.tenant;

        const permIds = Array.from(row.querySelectorAll(".child-perm"))
                             .map(cb => cb.dataset.permission);
        
        updateActiveCount();
        updatePermissionsBatch(permIds, role, tenant, checked ? 1 : 0);
    }

    // 2. Individual permission toggle
    if (e.target.classList.contains("child-perm")) {
        const checkbox = e.target;
        const granted = checkbox.checked ? 1 : 0;
        const role = checkbox.dataset.role;
        const tenant = checkbox.dataset.tenant;
        const permId = checkbox.dataset.permission;
        
        // Update Allow-all checkbox for this row
        const row = checkbox.closest("tr");
        const allowAllBox = row.querySelector(".allow-all");
        if (allowAllBox) {
            const allCheckboxes = row.querySelectorAll(".child-perm");
            const allChecked = Array.from(allCheckboxes).every(cb => cb.checked);
            allowAllBox.checked = allChecked;
        }

        updateActiveCount();
        updatePermission(role, tenant, permId, granted);
    }
});

function updatePermission(roleId, tenantId, permId, granted) {
    fetch("<?= url('update_permission.php') ?>", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: `role_id=${roleId}&tenant_id=${tenantId}&permission_id=${permId}&granted=${granted}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('Permission updated');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Error saving permission');
    });
}

function updatePermissionsBatch(ids, roleId, tenantId, granted) {
    fetch("<?= url('api/auth/update_permissions_batch.php') ?>", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({role_id: roleId, tenant_id: tenantId, permission_ids: ids, granted})
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(granted ? 'All module permissions granted' : 'All module permissions revoked');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Error saving module permissions');
    });
}
</script>