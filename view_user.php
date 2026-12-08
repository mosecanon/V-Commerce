<?php
require_once 'inc/navigation.php';

global $pdo;
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);
$userId   = (int)($_GET['id'] ?? 0);

if ($userId <= 0) {
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Invalid user ID specified. <a href='".url('users')."' class='alert-link'>Return to Users</a></div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

// Fetch user data scoped to tenant (or all if super admin tenant 0)
$stmt = $pdo->prepare("
    SELECT 
        u.*,
        COALESCE(r.name, u.role, 'Staff') AS role_display_name,
        b.name AS branch_name
    FROM users u
    LEFT JOIN roles r ON (u.role = r.id OR u.role = r.name)
    LEFT JOIN branches b ON (u.location_id = b.id AND (b.tenant_id = ? OR b.tenant_id = 0))
    WHERE u.id = ? AND (u.tenant_id = ? OR ? = 0) AND (u.deleted_at IS NULL)
    LIMIT 1
");
$stmt->execute([$tenantId, $userId, $tenantId, $tenantId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "<div class='page-wrapper'><div class='content'><div class='card shadow-sm p-4 text-center my-4'><div class='py-5'><i class='ti ti-user-x fs-1 text-muted mb-3'></i><h4>User Not Found</h4><p class='text-muted'>The requested user could not be found or has been removed.</p><a href='".url('users')."' class='btn btn-primary mt-2'><i class='ti ti-arrow-left me-1'></i>Back to Users List</a></div></div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

$isActive = ($user['status'] == 1 || $user['status'] === 'success' || $user['status'] === 'active');
$createdDate = !empty($user['created_at']) ? date('M d, Y h:i A', strtotime($user['created_at'])) : 'N/A';
$updatedDate = !empty($user['updated_at']) ? date('M d, Y h:i A', strtotime($user['updated_at'])) : 'N/A';
$lastLoginDate = !empty($user['last_login_at']) ? date('M d, Y h:i A', strtotime($user['last_login_at'])) : 'Never logged in';
$passwordChangedDate = !empty($user['password_changed_at']) ? date('M d, Y', strtotime($user['password_changed_at'])) : 'Never changed';

// Determine avatar
$avatarUrl = '';
if (!empty($user['profile_image'])) {
    if (file_exists(__DIR__ . '/assets/img/customer/' . $user['profile_image'])) {
        $avatarUrl = $base_url . 'assets/img/customer/' . htmlspecialchars($user['profile_image']);
    } elseif (file_exists(__DIR__ . '/' . $user['profile_image'])) {
        $avatarUrl = $base_url . htmlspecialchars($user['profile_image']);
    }
}

// Fetch all available roles for the edit modal
$rolesStmt = $pdo->prepare("SELECT id, name FROM roles WHERE (tenant_id = ? OR tenant_id = 0) ORDER BY name ASC");
$rolesStmt->execute([$tenantId]);
$availableRoles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($availableRoles)) {
    $availableRoles = $pdo->query("SELECT id, name FROM roles ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div class="page-title">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="<?= url('dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= url('users') ?>">Users</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($user['name'] ?: 'User Details') ?></li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-0">User Profile</h4>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= url('users') ?>" class="btn btn-outline-secondary d-inline-flex align-items-center">
                    <i class="ti ti-arrow-left me-1"></i> Back to Users
                </a>
                <button type="button" class="btn btn-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#editUserModal">
                    <i class="ti ti-edit me-1"></i> Edit User
                </button>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: User Profile Summary -->
            <div class="col-xl-4 col-lg-5">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 position-relative d-inline-block">
                            <?php if (!empty($avatarUrl)): ?>
                                <img src="<?= $avatarUrl ?>" alt="<?= htmlspecialchars($user['name']) ?>" class="rounded-circle border border-3 border-light shadow-sm object-fit-cover" style="width: 120px; height: 120px;">
                            <?php else: 
                                $initials = strtoupper(substr($user['name'] ?: 'U', 0, 1));
                            ?>
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 120px; height: 120px; font-size: 42px; font-weight: 700;">
                                    <?= $initials ?>
                                </div>
                            <?php endif; ?>
                            <span class="position-absolute bottom-0 end-0 p-2 border border-2 border-white rounded-circle <?= $isActive ? 'bg-success' : 'bg-danger' ?>" title="<?= $isActive ? 'Active' : 'Inactive' ?>"></span>
                        </div>

                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name'] ?: 'Unnamed User') ?></h4>
                        <?php if (!empty($user['username'])): ?>
                            <p class="text-muted small mb-2">@<?= htmlspecialchars($user['username']) ?></p>
                        <?php endif; ?>

                        <div class="d-flex justify-content-center align-items-center gap-2 mb-3">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-12 fw-medium">
                                <i class="ti ti-shield-check me-1"></i><?= htmlspecialchars(ucfirst($user['role_display_name'])) ?>
                            </span>
                            <?php if ($isActive): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-12 fw-medium">
                                    <i class="ti ti-point-filled me-1"></i>Active
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fs-12 fw-medium">
                                    <i class="ti ti-point-filled me-1"></i>Inactive
                                </span>
                            <?php endif; ?>
                        </div>

                        <hr class="my-3">

                        <div class="text-start">
                            <div class="d-flex align-items-center mb-3">
                                <div class="avatar avatar-sm bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="ti ti-mail fs-16"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="text-muted fs-12">Email Address</div>
                                    <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="fw-medium text-dark text-truncate d-block">
                                        <?= htmlspecialchars($user['email'] ?: 'No email provided') ?>
                                    </a>
                                </div>
                            </div>

                            <div class="d-flex align-items-center mb-3">
                                <div class="avatar avatar-sm bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="ti ti-phone fs-16"></i>
                                </div>
                                <div>
                                    <div class="text-muted fs-12">Phone Number</div>
                                    <?php if (!empty($user['phone'])): ?>
                                        <a href="tel:<?= htmlspecialchars($user['phone']) ?>" class="fw-medium text-dark">
                                            <?= htmlspecialchars($user['phone']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Not specified</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex align-items-center mb-3">
                                <div class="avatar avatar-sm bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="ti ti-building-store fs-16"></i>
                                </div>
                                <div>
                                    <div class="text-muted fs-12">Branch / Store</div>
                                    <div class="fw-medium text-dark">
                                        <?= htmlspecialchars($user['branch_name'] ?: 'Main / All Branches') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="ti ti-calendar fs-16"></i>
                                </div>
                                <div>
                                    <div class="text-muted fs-12">Member Since</div>
                                    <div class="fw-medium text-dark">
                                        <?= $createdDate ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Detailed Information & Security -->
            <div class="col-xl-8 col-lg-7">
                <!-- Account Details -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-bold mb-0"><i class="ti ti-id me-2 text-primary"></i>Account Information</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted fs-12 d-block mb-1">User ID</span>
                                    <span class="fw-bold text-dark fs-14">#<?= (int)$user['id'] ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted fs-12 d-block mb-1">Role / Access Level</span>
                                    <span class="fw-bold text-dark fs-14"><?= htmlspecialchars(ucfirst($user['role_display_name'])) ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted fs-12 d-block mb-1">Email Verification</span>
                                    <span class="fw-bold fs-14 <?= !empty($user['is_email_verified']) ? 'text-success' : 'text-warning' ?>">
                                        <i class="ti <?= !empty($user['is_email_verified']) ? 'ti-circle-check' : 'ti-clock' ?> me-1"></i>
                                        <?= !empty($user['is_email_verified']) ? 'Verified' : 'Pending Verification' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted fs-12 d-block mb-1">Two-Factor Authentication (2FA)</span>
                                    <span class="fw-bold fs-14 <?= !empty($user['two_factor_enabled']) ? 'text-success' : 'text-muted' ?>">
                                        <i class="ti <?= !empty($user['two_factor_enabled']) ? 'ti-shield-lock' : 'ti-shield-off' ?> me-1"></i>
                                        <?= !empty($user['two_factor_enabled']) ? 'Enabled' : 'Disabled' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security & Activity Log -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-bold mb-0"><i class="ti ti-activity me-2 text-primary"></i>Security & Activity</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom">
                                <div>
                                    <div class="fw-medium text-dark"><i class="ti ti-login me-2 text-muted"></i>Last Login Time</div>
                                    <small class="text-muted">Recorded timestamp of latest successful sign in</small>
                                </div>
                                <span class="badge bg-light text-dark fs-12 border px-2 py-1"><?= $lastLoginDate ?></span>
                            </div>

                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom">
                                <div>
                                    <div class="fw-medium text-dark"><i class="ti ti-key me-2 text-muted"></i>Password Last Changed</div>
                                    <small class="text-muted">Date when password was last updated</small>
                                </div>
                                <span class="badge bg-light text-dark fs-12 border px-2 py-1"><?= $passwordChangedDate ?></span>
                            </div>

                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom">
                                <div>
                                    <div class="fw-medium text-dark"><i class="ti ti-edit me-2 text-muted"></i>Last Profile Update</div>
                                    <small class="text-muted">Timestamp of the most recent modifications</small>
                                </div>
                                <span class="badge bg-light text-dark fs-12 border px-2 py-1"><?= $updatedDate ?></span>
                            </div>

                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                                <div>
                                    <div class="fw-medium text-dark"><i class="ti ti-shield-alert me-2 text-muted"></i>Login Attempts Counter</div>
                                    <small class="text-muted">Current failed login strike counter</small>
                                </div>
                                <span class="badge bg-light text-dark fs-12 border px-2 py-1"><?= (int)($user['login_attempts'] ?? 0) ?> attempts</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include_once 'inc/small-footer.php'; ?>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="viewUserEditForm">
                <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editUserModalLabel">
                        <i class="ti ti-edit me-1 text-primary"></i> Edit User Information
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-lg-12">
                            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <?php foreach ($availableRoles as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= ($user['role'] == $r['id'] || strtolower($user['role']) === strtolower($r['name'])) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(ucfirst($r['name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label fw-medium">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>">
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label fw-medium">New Password <small class="text-muted">(Leave empty to keep current)</small></label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••">
                        </div>

                        <div class="col-lg-12">
                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded mt-2">
                                <div>
                                    <div class="fw-medium text-dark">Active Account</div>
                                    <small class="text-muted">Allow this user to sign in to the application</small>
                                </div>
                                <div class="form-check form-switch fs-4 mb-0">
                                    <input class="form-check-input" type="checkbox" name="status" value="1" id="editStatusSwitch" <?= $isActive ? 'checked' : '' ?>>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveEditUserBtn">
                        <i class="ti ti-check me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'inc/footer.php'; ?>

<script>
$('#viewUserEditForm').on('submit', function(e) {
    e.preventDefault();
    const $btn = $('#saveEditUserBtn');
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    $.ajax({
        url: 'update_user.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Save Changes');
            if (res.success || res.status === 'success') {
                showToast(res.message || 'User updated successfully!', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(res.message || 'Failed to update user', 'error');
            }
        },
        error: function() {
            $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Save Changes');
            showToast('Server error while updating user', 'error');
        }
    });
});
</script>
