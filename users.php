<?php
include_once 'inc/navigation.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

global $pdo;
$u_tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$subStmt = $pdo->prepare("
    SELECT pt.max_users, pt.tier_name, s.status AS sub_status 
    FROM subscriptions s
    JOIN pricing_tiers pt ON s.plan_id = pt.tier_id
    WHERE s.tenant_id = ?
    ORDER BY s.id DESC LIMIT 1
");
$subStmt->execute([$u_tenant_id]);
$planInfo = $subStmt->fetch(PDO::FETCH_ASSOC);

$maxUsers = $planInfo ? (int)$planInfo['max_users'] : 1;
$planName = $planInfo ? $planInfo['tier_name'] : 'Basic';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND (deleted_at IS NULL)");
$countStmt->execute([$u_tenant_id]);
$currentUserCount = (int)$countStmt->fetchColumn();
$userLimitReached = ($currentUserCount >= $maxUsers);
?>
			<!-- /Sidebar -->

			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4 class="fw-bold">Users</h4>
								<h6>Manage your users (<?= $currentUserCount ?>/<?= $maxUsers ?> active on <?= htmlspecialchars($planName) ?>)</h6>
							</div>
						</div>
						<div class="page-btn">
							<?php if ($userLimitReached): ?>
								<a href="<?= url('subscription') ?>" class="btn btn-outline-warning shadow-sm"><i class="ti ti-crown me-1"></i>Upgrade Plan to Add Users</a>
							<?php else: ?>
								<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="ti ti-circle-plus me-1"></i>Add User</a>
							<?php endif; ?>
						</div>
					</div>

					<?php if ($userLimitReached): ?>
					<div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm border-warning" role="alert">
						<div class="d-flex align-items-center gap-3">
							<i class="ti ti-users-group fs-1 text-warning"></i>
							<div>
								<strong class="fs-15 d-block text-dark">Plan User Limit Reached (<?= $currentUserCount ?> of <?= $maxUsers ?> User Accounts)</strong>
								<span class="small text-muted">Your current <strong><?= htmlspecialchars($planName) ?></strong> plan allows a maximum of <?= $maxUsers ?> user account(s). To add more staff or team members, upgrade your subscription plan.</span>
							</div>
						</div>
						<a href="<?= url('subscription') ?>" class="btn btn-primary btn-sm fw-bold px-3 py-2 text-nowrap shadow-sm">
							<i class="ti ti-crown me-1"></i> Upgrade Plan
						</a>
					</div>
					<?php endif; ?>


					<!-- /product list -->
					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<div class="input-group" style="max-width: 280px;">
								<span class="input-group-text bg-light border-end-0"><i class="ti ti-search text-muted"></i></span>
								<input type="text" class="form-control border-start-0 ps-0" placeholder="Search users..." id="searchInput">
							</div>
							<div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
								
								<!-- Items Per Page -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
										<i class="ti ti-list me-1"></i> <span id="perPageLabel">10</span> per page
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-2">
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 per-page-option" data-per-page="10">10 per page</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 per-page-option" data-per-page="25">25 per page</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 per-page-option" data-per-page="50">50 per page</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 per-page-option" data-per-page="100">100 per page</a></li>
									</ul>
								</div>
								
								<!-- Status Filter -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
										<i class="ti ti-user-check me-1"></i> Status
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-3">
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="all">All Status</a></li>
										<li><hr class="dropdown-divider"></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="1">Active</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="0">Inactive</a></li>
									</ul>
								</div>
								
								<!-- Export Dropdown -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" class="dropdown-toggle btn btn-primary btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
										<i class="ti ti-download me-1"></i> Export
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-2">
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 export-btn" data-format="csv"><i class="ti ti-file-type-csv fs-14 me-2"></i> Export as CSV</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 export-btn" data-format="excel"><i class="ti ti-file-type-xls fs-14 me-2"></i> Export as Excel</a></li>
									</ul>
								</div>
								
								<!-- Add New Button -->
								<?php if ($userLimitReached): ?>
								<a href="<?= url('subscription') ?>" class="btn btn-outline-warning btn-md d-inline-flex align-items-center">
									<i class="ti ti-crown me-1"></i> Upgrade to Add
								</a>
								<?php else: ?>
								<a href="javascript:void(0);" class="btn btn-success btn-md d-inline-flex align-items-center" id="addUserBtn">
									<i class="ti ti-plus me-1"></i> Add New
								</a>
								<?php endif; ?>
							</div>
						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table" id="usersTable">
									<thead class="thead-light">
										<tr>
											<th class="no-sort">
												<label class="checkboxs">
													<input type="checkbox" id="select-all">
													<span class="checkmarks"></span>
												</label>
											</th>
											<th>User Name</th>
											<th>Phone</th>
											<th>Email</th>
											<th>Role</th>
											<th>Status</th>
											<th class="no-sort">Actions</th>
										</tr>
									</thead>
									<tbody id="usersTableBody">
										<!-- Data loaded via AJAX -->
										<tr>
											<td colspan="7" class="text-center py-4">
												<div class="spinner-border" role="status">
													<span class="visually-hidden">Loading...</span>
												</div>
												<p class="mt-2 mb-0">Loading users...</p>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
							
							<!-- Custom Pagination -->
							<div class="card-footer border-0">
								<div class="d-flex justify-content-between align-items-center flex-wrap">
									<div class="pagination-info">
										Showing <span id="showingFrom">0</span> to <span id="showingTo">0</span> of <span id="totalRecords">0</span> entries
									</div>
									<nav>
										<ul class="pagination mb-0" id="pagination">
											<!-- Pagination will be generated here -->
										</ul>
									</nav>
								</div>
							</div>
						</div>
					</div>
					<!-- /product list -->
				</div>
				<?php
				include_once 'inc/small-footer.php';
				?>
			</div>
			
        </div>
		<!-- /Main Wrapper -->

		<!-- Add User Modal -->
		<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered modal-lg">
				<div class="modal-content">
					<form action="add_user.php" method="post" id="addUserForm">
						<div class="modal-header">
							<h5 class="modal-title fw-bold" id="addUserModalLabel">
								<i class="ti ti-user-plus me-1 text-primary"></i> Add User
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<div class="row">
								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
										<input type="text" name="name" id="add_name" class="form-control" placeholder="Enter full name" required>
									</div>
								</div>

								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
										<select name="role_id" id="add_role_id" class="form-select" required>
											<option value="">Select Role</option>
											<?php
											$rolesTenantId = $_SESSION['tenant_id'] ?? 0;
											try {
												$rolesStmt = $pdo->prepare("SELECT id, name FROM roles WHERE (tenant_id = ? OR tenant_id = 0) ORDER BY name ASC");
												$rolesStmt->execute([$rolesTenantId]);
												$roles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
												if (empty($roles)) {
													$roles = $pdo->query("SELECT id, name FROM roles ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
												}
											} catch (Exception $e) {
												$roles = [];
											}
											foreach ($roles as $role) {
												echo "<option value='{$role['id']}'>".htmlspecialchars($role['name'])."</option>";
											}
											?>
										</select>
									</div>
								</div>

								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
										<input type="email" name="email" id="add_email" class="form-control" placeholder="user@example.com" required>
									</div>
								</div>

								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label fw-medium">Phone Number <span class="text-danger">*</span></label>
										<input type="tel" name="phone" id="add_phone" class="form-control" placeholder="e.g. 0712345678" required>
									</div>
								</div>

								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label fw-medium">Password <span class="text-danger">*</span></label>
										<div class="pass-group position-relative">
											<input type="password" name="password" id="add_password" class="pass-input form-control" placeholder="Enter password" required>
											<span class="toggle-password" style="cursor: pointer; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #64748b;">
												<i class="ti ti-eye-off toggle-password-icon"></i>
											</span>
										</div>
									</div>
								</div>

								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
										<div class="pass-group position-relative">
											<input type="password" name="confirm_password" id="add_confirm_password" class="pass-input form-control" placeholder="Confirm password" required>
											<span class="toggle-password" style="cursor: pointer; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #64748b;">
												<i class="ti ti-eye-off toggle-password-icon"></i>
											</span>
										</div>
									</div>
								</div>

								<div class="col-lg-12">
									<div class="status-toggle modal-status d-flex justify-content-between align-items-center mt-2 p-2 bg-light rounded">
										<span class="status-label fw-medium">Active Status</span>
										<input type="checkbox" id="add_status" name="status" class="check" value="1" checked>
										<label for="add_status" class="checktoggle"></label>
									</div>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-primary" id="saveUserBtn">
								<i class="ti ti-check me-1"></i> Create User
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<!-- /Add User Modal -->
		<!-- Edit User Modal -->
		<div class="modal fade" id="editUserModal">
			<div class="modal-dialog modal-lg">
				<div class="modal-content">
					<form action="update_user.php" method="post" id="editUserForm">
						<div class="modal-header">
							<h5 class="modal-title">Edit User</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
						</div>
						<div class="modal-body">
							<div class="row">
								<input type="hidden" name="id" id="editUserId">
								
								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label">User Name<span class="text-danger ms-1">*</span></label>
										<input type="text" name="name" id="editUserName" class="form-control" required>
									</div>
								</div>
								
								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label">Role<span class="text-danger ms-1">*</span></label>
										<select name="role" id="editUserRole" class="select form-control" required>
											<option value="">Select Role</option>
											<?php
											$roles = $pdo->query("SELECT id, name FROM roles ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
											foreach ($roles as $role) {
												echo "<option value='{$role['id']}'>".htmlspecialchars($role['name'])."</option>";
											}
											?>
										</select>
									</div>
								</div>
								
								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label">Email<span class="text-danger ms-1">*</span></label>
										<input type="email" name="email" id="editUserEmail" class="form-control" required>
									</div>
								</div>
								
								<div class="col-lg-12">
									<div class="mb-3">
										<label class="form-label">Phone<span class="text-danger ms-1">*</span></label>
										<input type="tel" name="phone" id="editUserPhone" class="form-control" required>
									</div>
								</div>
								
								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label">Password</label>
										<div class="pass-group">
											<input type="password" name="password" id="editUserPassword" class="pass-input form-control">
											<span class="toggle-password">
												<i class="ti ti-eye-off toggle-password-icon"></i>
											</span>
										</div>
										<small class="text-muted">Leave blank if you don't want to change password</small>
									</div>
								</div>
								
								<div class="col-lg-6">
									<div class="mb-3">
										<label class="form-label">Confirm Password</label>
										<div class="pass-group">
											<input type="password" name="confirm_password" id="editUserConfirmPassword" class="pass-input form-control">
											<span class="toggle-password">
												<i class="ti ti-eye-off toggle-password-icon"></i>
											</span>
										</div>
									</div>
								</div>
								
								<div class="col-lg-12">
									<div class="status-toggle modal-status d-flex justify-content-between align-items-center">
										<span class="status-label">Status</span>
										<input type="checkbox" id="editUserStatus" name="status" class="check" value="1">
										<label for="editUserStatus" class="checktoggle"></label>
									</div>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-primary">Save Changes</button>
						</div>
					</form>
				</div>
			</div>
		</div>


		<!-- delete modal -->
			<div class="modal fade" id="delete-modal">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="page-wrapper-new p-0">
						<div class="content p-5 px-3 text-center">
								<span class="rounded-circle d-inline-flex p-2 bg-danger-transparent mb-2"><i class="ti ti-trash fs-24 text-danger"></i></span>
								<h4 class="fs-20 fw-bold mb-2 mt-1">Delete User</h4>
								<p class="mb-0 fs-16">Are you sure you want to delete user?</p>
								<div class="modal-footer-btn mt-3 d-flex justify-content-center">
									<button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
									<button type="submit" class="btn btn-primary fs-13 fw-medium p-2 px-3">Yes Delete</button>
								</div>						
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="toast-container position-fixed bottom-0 end-0 p-3">
			<div id="toastMsg" class="toast align-items-center text-bg-success border-0" role="alert">
				<div class="d-flex">
					<div class="toast-body"></div>
					<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
				</div>
			</div>
		</div>
	
<?php
include_once 'inc/footer.php';
?>
<script src="js/users/users.js"></script>
<script>
// Helper to show notification
function displayUserMessage(msg, type) {
    if (typeof showNotification === 'function') {
        showNotification(msg, type === 'error' ? 'danger' : type);
    } else if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type === 'error' || type === 'danger' ? 'error' : 'success',
            title: msg,
            timer: 2500,
            showConfirmButton: false
        });
    } else {
        alert(msg);
    }
}

// Support any legacy button targeting #add-user
$(document).on('click', '[data-bs-target="#add-user"]', function(e) {
    e.preventDefault();
    $('#addUserModal').modal('show');
});

// Password visibility toggle
$(document).on('click', '.toggle-password', function() {
    var passGroup = $(this).closest('.pass-group');
    var input = passGroup.find('.pass-input');
    var icon = $(this).find('i');
    if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        icon.removeClass('ti-eye-off').addClass('ti-eye');
    } else {
        input.attr('type', 'password');
        icon.removeClass('ti-eye').addClass('ti-eye-off');
    }
});

// Handle Add User Form Submission
$(document).on('submit', '#addUserForm', function(e) {
    e.preventDefault();

    var pwd = $('#add_password').val();
    var confirmPwd = $('#add_confirm_password').val();
    if (pwd !== confirmPwd) {
        displayUserMessage("Passwords do not match. Please check and try again.", "error");
        return;
    }

    var submitBtn = $('#saveUserBtn');
    submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');

    $.ajax({
        url: 'add_user.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            submitBtn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Create User');

            if (response && response.status === "success") {
                displayUserMessage(response.message || "User created successfully", "success");
                $('#addUserForm')[0].reset();
                $('#addUserModal').modal('hide');
                if (typeof loadUsers === 'function') {
                    loadUsers();
                } else {
                    location.reload();
                }
            } else {
                displayUserMessage(response.message || "Failed to create user", "error");
            }
        },
        error: function(xhr, status, error) {
            submitBtn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Create User');
            var errorMsg = "Failed to create user. Please try again.";
            try {
                var errObj = JSON.parse(xhr.responseText);
                if (errObj && errObj.message) errorMsg = errObj.message;
            } catch(e) {}
            displayUserMessage(errorMsg, "error");
        }
    });
});
/*
$(document).on('click', '.edit-user-btn', function () {
    let userId = $(this).data('id');

    // Disable form while loading
    $('#editUserForm1 input, #editUserForm1 select').prop('disabled', true);

    $.ajax({
        url: 'get_user.php', // backend file
        type: 'POST',
        data: { id: userId },
        dataType: 'json',
        success: function (res) {
		alert(res.status)
		$('#editUserForm1 input, #editUserForm1 select').prop('disabled', false);

		if (res.success) {
			$('#edit_user_id').val(res.data.id);
			$('#edit_name').val(res.data.name);
			$('#edit_role_id').val(res.data.role);
			$('#edit_email').val(res.data.email);
			$('#edit_phone').val(res.data.phone);

			$('#edit_status').prop('checked', res.data.status == 1);

			$('#editUserModal').modal('show');
		} else {
			alert('Failed to load user data');
		}
	}
	,
        error: function (err) {
            //alert(err.status);
            $('#editUserForm1 input, #editUserForm1 select').prop('disabled', false);
        }
    });
});
*/



</script>


