<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_roles');
include_once 'inc/navigation.php';

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));

// Where conditions
$where = ["r.tenant_id = ?"];
$params = [$tenant_id];

if (!empty($search)) {
    $where[] = "r.name LIKE ?";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
}

$whereSql = implode(' AND ', $where);

// Count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM roles r WHERE $whereSql");
$countStmt->execute($params);
$total_roles = (int)$countStmt->fetchColumn();

// If tenant has only 1 role (e.g. only 'owner') or 0, seed standard default roles
if ($total_roles <= 1 && empty($search) && empty($status_filter)) {
    if (function_exists('seedTenantDefaultRoles')) {
        seedTenantDefaultRoles($pdo, $tenant_id);
        $countStmt->execute($params);
        $total_roles = (int)$countStmt->fetchColumn();
    }
}

$total_pages = max(1, ceil($total_roles / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Fetch roles
$query = "
    SELECT r.*,
           (SELECT COUNT(*) FROM users u WHERE u.role = r.id AND u.tenant_id = ?) AS users_count
    FROM roles r 
    WHERE $whereSql 
    ORDER BY r.name ASC 
    LIMIT $per_page OFFSET $offset
";
$execParams = array_merge([$tenant_id], $params);
$stmt = $pdo->prepare($query);
$stmt->execute($execParams);
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="page-title">
                <h4 class="fw-bold">Roles &amp; Permissions</h4>
                <h6>Configure user access levels and granular module authorizations</h6>
            </div>
            <?php if (hasPermission('create_roles')): ?>
            <div class="page-btn d-flex align-items-center gap-2">
                <a href="javascript:void(0);" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-role">
                    <i class="ti ti-circle-plus me-1"></i> Add New Role
                </a>
            </div>
            <?php endif; ?>
        </div> 

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-3 py-3">
                <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 450px;">
                    <form method="GET" class="d-flex align-items-center w-100 position-relative">
                        <input type="text" name="search" id="roleSearchInput" class="form-control form-control-sm pe-4" placeholder="Search roles by title..." value="<?= htmlspecialchars($search) ?>" onkeyup="liveFilterRoles(this.value)">
                        <?php if (!empty($search)): ?>
                            <a href="<?= url('roles-permissions') ?>" class="btn btn-sm btn-link text-muted position-absolute end-0 me-1" title="Clear Search"><i class="ti ti-x"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                            Status: <?= !empty($status_filter) ? ucfirst($status_filter) : 'All' ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a href="<?= url('roles-permissions') ?><?= !empty($search) ? '?search=' . urlencode($search) : '' ?>" class="dropdown-item <?= empty($status_filter) ? 'active' : '' ?>">All Statuses</a></li>
                            <li><a href="<?= url('roles-permissions') ?>?status=active<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="dropdown-item <?= $status_filter === 'active' ? 'active' : '' ?>">Active Only</a></li>
                            <li><a href="<?= url('roles-permissions') ?>?status=inactive<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="dropdown-item <?= $status_filter === 'inactive' ? 'active' : '' ?>">Inactive Only</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-custom-data mb-0" id="rolesTable">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Role Title</th>
                                <th>Assigned Users</th>
                                <th>Created Date</th>
                                <th>Status</th>
                                <th class="text-end" style="width: 250px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($roles)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="ti ti-shield-off fs-1 d-block mb-2 text-secondary"></i>
                                        No roles found. Click "+ Add New Role" to create one.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($roles as $idx => $r): ?>
                                <tr>
                                    <td><?= $offset + $idx + 1 ?></td>
                                    <td>
                                        <span class="fw-bold text-dark fs-14"><?= htmlspecialchars($r['name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1">
                                            <i class="ti ti-users me-1 text-primary"></i> <?= (int)$r['users_count'] ?> users
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        <?= !empty($r['created_at']) ? date("d M Y", strtotime($r['created_at'])) : '—' ?>
                                    </td>
                                    <td>
                                        <?php if ($r['status'] === 'active'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border px-2 py-1">
                                                <i class="ti ti-point-filled me-1"></i> Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">
                                                <i class="ti ti-point-filled me-1"></i> Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <?php if (hasPermission('write_roles')): ?>
                                            <a href="<?= url('permissions/' . $r['id']) ?>" class="btn btn-sm btn-outline-info" title="Manage Permissions">
                                                <i class="ti ti-shield-lock me-1"></i> Permissions
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary edit-role-btn" 
                                                    data-id="<?= $r['id'] ?>" 
                                                    data-name="<?= htmlspecialchars($r['name']) ?>" 
                                                    data-status="<?= $r['status'] ?>" 
                                                    title="Edit Role">
                                                <i class="ti ti-edit"></i>
                                            </button>
                                            <?php endif; ?>
                                            <?php if (hasPermission('delete_roles')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger delete-role-btn" 
                                                    data-id="<?= $r['id'] ?>" 
                                                    data-name="<?= htmlspecialchars($r['name']) ?>" 
                                                    title="Delete Role">
                                                <i class="ti ti-trash"></i>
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

            <!-- Custom Pagination -->
            <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between flex-wrap gap-2 py-3">
                <div class="text-muted small">
                    Showing <?= $total_roles > 0 ? $offset + 1 : 0 ?> to <?= min($total_roles, $offset + count($roles)) ?> of <?= number_format($total_roles) ?> roles
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($status_filter) ? '&status=' . urlencode($status_filter) : '' ?>"><i class="ti ti-chevron-left me-1"></i> Previous</a>
                        </li>
                        <li class="page-item disabled">
                            <span class="page-link text-dark fw-bold">Page <?= $page ?> of <?= $total_pages ?></span>
                        </li>
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($status_filter) ? '&status=' . urlencode($status_filter) : '' ?>">Next <i class="ti ti-chevron-right ms-1"></i></a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
    <?php include_once 'inc/small-footer.php'; ?>
</div>

<!-- Add Role Modal -->
<div class="modal fade" id="add-role" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-circle-plus me-2 text-primary"></i>Create Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createRoleForm">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Role Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="e.g. Inventory Clerk">
                    </div>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded">
                        <div>
                            <span class="fw-bold d-block">Active Status</span>
                            <small class="text-muted">Allow assigning this role to staff members</small>
                        </div>
                        <div class="form-check form-switch fs-5 mb-0">
                            <input class="form-check-input" type="checkbox" name="status" checked>
                        </div>
                    </div>
                    <div class="alert alert-info d-flex align-items-start gap-2 mt-3 mb-0 py-2 px-3 border-info border-opacity-25 bg-info bg-opacity-10">
                        <i class="ti ti-info-circle fs-18 text-info flex-shrink-0 mt-1"></i>
                        <div class="small">
                            <strong class="text-dark d-block mb-1">Assigning Permissions:</strong>
                            Because there are over 100 granular permissions across all modules, click <strong>Create Role</strong> first. You can then click the blue <span class="badge bg-outline-info text-info border border-info px-1 py-0"><i class="ti ti-shield-lock me-1"></i>Permissions</span> button in the roles list to configure permissions for this role.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="saveRoleBtn" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm d-none" id="roleSpinner"></span>
                        <span id="roleBtnText">Create Role</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Role Modal -->
<div class="modal fade" id="edit-role" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-edit me-2 text-primary"></i>Edit Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editRoleForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="editRoleId">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Role Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="editRoleName" required>
                    </div>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded">
                        <div>
                            <span class="fw-bold d-block">Active Status</span>
                            <small class="text-muted">Allow assigning this role to staff members</small>
                        </div>
                        <div class="form-check form-switch fs-5 mb-0">
                            <input class="form-check-input" type="checkbox" name="status" id="editRoleStatus">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="updateRoleBtn" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm d-none" id="editSpinner"></span>
                        <span id="editBtnText">Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Role Modal -->
<div class="modal fade" id="delete_modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-danger"><i class="ti ti-alert-triangle me-2"></i>Confirm Role Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="deleteRoleForm">
                <div class="modal-body p-4">
                    <p class="mb-3">You are deleting the role <strong id="deleteRoleName" class="text-dark"></strong>. Please confirm your administrator password to proceed:</p>
                    <input type="hidden" id="deleteRoleId" name="id">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Admin Password <span class="text-danger">*</span></label>
                        <input type="password" id="deletePassword" name="password" class="form-control" placeholder="Enter your password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnDeleteRole" class="btn btn-danger">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastMsg" class="toast align-items-center text-bg-success border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
function liveFilterRoles(val) {
    const term = val.toLowerCase().trim();
    const rows = document.querySelectorAll('#rolesTable tbody tr');
    rows.forEach(r => {
        const text = r.textContent.toLowerCase();
        r.style.display = text.includes(term) ? '' : 'none';
    });
}
</script>

<?php include_once 'inc/footer.php'; ?>
<script src="js/roles-permissions.js"></script>