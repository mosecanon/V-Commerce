<?php
include_once 'inc/navigation.php';
?>

			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4>Warehouses</h4>
								<h6>Manage your warehouses</h6>
							</div>
						</div>
						<ul class="table-top-head">							
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="assets/img/icons/pdf.svg" alt="img"></a>
							</li>
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="assets/img/icons/excel.svg" alt="img"></a>
							</li>
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
							</li>
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
							</li>
						</ul>
						<div class="page-btn">
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-warehouse"><i class="ti ti-circle-plus me-1"></i>Add Warehouse</a>
						</div>
					</div>
					<!-- /product list -->
					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<div class="search-set">
								<div class="search-input">
									<span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
								</div>
							</div>
							<div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
								<div class="dropdown">
									<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
										Status
									</a>
									<ul class="dropdown-menu  dropdown-menu-end p-3">
										<li>
											<a href="javascript:void(0);" class="dropdown-item rounded-1">Active</a>
										</li>
										<li>
											<a href="javascript:void(0);" class="dropdown-item rounded-1">Inactive</a>
										</li>
									</ul>
								</div>
							</div>
						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table datatable" id="warehouseTable">
									<thead class="thead-light">
										<tr>
											<th class="no-sort">
												<label class="checkboxs">
													<input type="checkbox" id="select-all">
													<span class="checkmarks"></span>
												</label>
											</th>
											<th>Warehouse</th>
                                            <th>Branch</th>
											<th>Contact Person</th>
											<th>Phone</th>
											<th>Total Products</th>
											<th>Stock</th>
											<th>Qty</th>
											<th>Created On</th>
											<th>status</th>
											<th class="no-sort"></th>
										</tr>
									</thead>
									<tbody>
													
									</tbody>
								</table>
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

		<!-- Add Warehouse -->
		<div class="modal fade" id="add-warehouse">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Add Warehouse</h4>
						</div>
						<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form action="#" method="POST" id="addWarehouseForm">
                        <div class="modal-body">
                            <div class="row">
                                <!-- Branch -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Branch <span class="text-danger">*</span></label>
                                        <select class="form-control select" name="branch_id" required>
                                            <option value="">Select Branch</option>
                                            <?php
                                            $safeTenantId = (int)($_SESSION['tenant_id'] ?? 0);
                                            $branches = $pdo->query("SELECT id, name 
                                                                    FROM branches 
                                                                    WHERE tenant_id = {$safeTenantId} AND status = 1 
                                                                    ORDER BY name ASC")
                                                            ->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($branches as $branch) {
                                                echo "<option value='{$branch['id']}'>" . htmlspecialchars($branch['name']) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Warehouse Name -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Warehouse Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                </div>

                                <!-- Contact Person (User) -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                        <select class="form-control select" name="contact_person" required>
                                            <option value="">Select</option>
                                            <?php
                                            $users = $pdo->query("SELECT id, name 
                                                                FROM users 
                                                                WHERE tenant_id = {$safeTenantId} AND status = 1 
                                                                ORDER BY name ASC")
                                                        ->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($users as $user) {
                                                echo "<option value='{$user['id']}'>" . htmlspecialchars($user['name']) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>

                                <!-- Phone Numbers -->
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone (Work)</label>
                                        <input type="text" class="form-control" name="phone_work">
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                </div>

                                <!-- Location -->
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">City <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">State <span class="text-danger"></span></label>
                                        <input type="text" class="form-control" name="state">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Country <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="country" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Postal Code <span class="text-danger"></span></label>
                                        <input type="text" class="form-control" name="postal_code">
                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="col-md-12">
                                    <div class="mb-0">
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label">Status</span>
                                            <input type="checkbox" id="warehouse_status" name="status" class="check" value="1" checked>
                                            <label for="warehouse_status" class="checktoggle mb-0"></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Add Warehouse</button>
                        </div>
                    </form>


				</div>
			</div>
		</div>
		<!-- /Add Warehouse -->

		<!-- Edit Warehouse -->
		<div class="modal fade" id="edit-warehouse">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Edit Warehouse</h4>
						</div>
						<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form action="#" method="POST" id="editWarehouseForm">
                        <input type="hidden" name="id"> <!-- warehouse id -->

                        <div class="modal-body">
                            <div class="row">
                                <!-- Branch -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Branch <span class="text-danger">*</span></label>
                                        <select class="form-control select" name="branch_id" required>
                                            <option value="">Select Branch</option>
                                            <?php
                                            $branches = $pdo->query("SELECT id, name 
                                                                    FROM branches 
                                                                    WHERE tenant_id = {$safeTenantId} AND status = 1 
                                                                    ORDER BY name ASC")
                                                            ->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($branches as $branch) {
                                                echo "<option value='{$branch['id']}'>" . htmlspecialchars($branch['name']) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Warehouse Name -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Warehouse Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                </div>

                                <!-- Contact Person (User) -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                        <select class="form-control select" name="contact_person" required>
                                            <option value="">Select</option>
                                            <?php
                                            $users = $pdo->query("SELECT id, name 
                                                                FROM users 
                                                                WHERE tenant_id = {$safeTenantId} AND status = 1 
                                                                ORDER BY name ASC")
                                                        ->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($users as $user) {
                                                echo "<option value='{$user['id']}'>" . htmlspecialchars($user['name']) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>

                                <!-- Phone Numbers -->
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone (Work)</label>
                                        <input type="text" class="form-control" name="phone_work">
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                </div>

                                <!-- Location -->
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">City <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">State</label>
                                        <input type="text" class="form-control" name="state">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Country <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="country" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" class="form-control" name="postal_code">
                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="col-md-12">
                                    <div class="mb-0">
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label">Status</span>
                                            <input type="checkbox" id="edit_warehouse_status" name="status" class="check" value="1">
                                            <label for="edit_warehouse_status" class="checktoggle mb-0"></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Warehouse</button>
                        </div>
                    </form>

				</div>
			</div>
		</div>
		<!-- /Edit Warehouse -->

		<!-- Delete Modal -->
        <div class="modal fade" id="delete-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="deleteWarehouseForm" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                <input type="hidden" name="id" id="delete_warehouse_id">
                <p>Are you sure you want to delete this warehouse?</p>

                <div class="mb-3">
                    <label class="form-label">Enter Password to Confirm</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                </div>
                <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </div>
            </form>
        </div>
        </div>

		<!-- /Delete Modal -->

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

<script>
$('#addWarehouseForm').on('submit', function(e) {
    e.preventDefault();

    $.ajax({
        url: 'add_warehouse.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message , 'success');
                $('#editUserModal').modal('hide');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'danger');
            }
        },
        error: function() {
            showToast('Unexpected error occurred. Please try again.', 'danger');
        }
    });
});

$(document).ready(function () {
    $.ajax({
        url: 'get_warehouses_list.php',
        type: 'GET',
        dataType: 'json',
        success: function (res) {
            console.log(res)
            if (res.success) {
                let tbody = $(".table.datatable tbody");
                tbody.empty();

                $.each(res.data, function (i, warehouse) {
                    let statusBadge = warehouse.status == 1 
                        ? '<span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span>' 
                        : '<span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span>';

                    tbody.append(`
                        <tr>
                            <td>
                                <label class="checkboxs">
                                    <input type="checkbox" value="${warehouse.id}">
                                    <span class="checkmarks"></span>
                                </label>
                            </td>
                            <td class="text-gray-9">${warehouse.warehouse_name}</td>
                            <td class="text-gray-9">${warehouse.branch_name}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <!--
                                    <a href="#" class="avatar avatar-md">
                                        <img src="assets/img/warehouse/avatar-01.png" class="img-fluid rounded-2" alt="img">
                                    </a>-->
                                    <div class="ms-2">
                                        <p class="mb-0"><a href="#" class="text-default">${warehouse.contact_name ?? 'N/A'}</a></p>
                                    </div>
                                </div>
                            </td>
                            <td>${warehouse.phone}</td>
                            <td>${warehouse.total_products}</td>
                            <td>${warehouse.total_stock}</td>
                            <td>${warehouse.total_qty}</td>
                            <td>${warehouse.created_at ? warehouse.created_at.split(" ")[0] : ''}</td>
                            <td>${statusBadge}</td>
                            <td class="action-table-data">
                                <div class="edit-delete-action">
                                    <!--
                                    <a class="me-2 p-2" href="view_warehouse.php?id=${warehouse.id}">
                                        <i data-feather="eye" class="feather-eye"></i>
                                    </a>-->
                                    <a class="me-2 p-2 edit-warehouse-btn" data-id="${warehouse.id}" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#edit-warehouse">
                                        <i data-feather="edit" class="feather-edit"></i>
                                    </a>
                                    <a class="p-2 delete-warehouse-btn" data-id="${warehouse.id}" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#delete-modal">
                                        <i data-feather="trash-2" class="feather-trash-2"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    `);
                });

                feather.replace(); // re-init feather icons
            } else {
                showToast("Failed to load warehouses", 'error');
            }
        },
        error: function () {
            showToast("Error fetching warehouses", 'error');
        }
    });
});

$(document).on('click', '.edit-warehouse-btn', function () {
    let warehouseId = $(this).data('id');

    if (!warehouseId) return;

    $.ajax({
        url: 'get_warehouse.php',
        type: 'POST',
        data: { id: warehouseId },
        dataType: 'json',
        success: function (res) {
            if (res.success) {
                let w = res.data;

                // Fill modal form
                $('#editWarehouseForm input[name="id"]').val(w.id);
                $('#editWarehouseForm input[name="name"]').val(w.name);

                // Preselect dropdowns
                $('#editWarehouseForm select[name="branch_id"]').val(w.branch_id).trigger('change');
                $('#editWarehouseForm select[name="contact_person"]').val(w.contact_person).trigger('change');

                // Other fields
                $('#editWarehouseForm input[name="email"]').val(w.email);
                $('#editWarehouseForm input[name="phone"]').val(w.phone);
                $('#editWarehouseForm input[name="phone_work"]').val(w.phone_work);
                $('#editWarehouseForm input[name="address"]').val(w.address);
                $('#editWarehouseForm input[name="city"]').val(w.city);
                $('#editWarehouseForm input[name="state"]').val(w.state);
                $('#editWarehouseForm input[name="country"]').val(w.country);
                $('#editWarehouseForm input[name="postal_code"]').val(w.postal_code);

                // Status checkbox
                $('#editWarehouseForm input[name="status"]').prop('checked', w.status == 1);
            } else {
                if (window.AppAlert) { AppAlert.error('Warehouse not found'); } else { alert('Warehouse not found'); }
            }
        },
        error: function () {
            if (window.AppAlert) { AppAlert.error('Error fetching warehouse details'); } else { alert('Error fetching warehouse details'); }
        }
    });
});



// Submit update warehouse form
$('#editWarehouseForm').on('submit', function(e) {
    e.preventDefault();

    $.ajax({
        url: 'update_warehouse.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#edit-warehouse').modal('hide');
                showToast(response.message || 'Warehouse updated successfully', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message || 'Failed to update warehouse, please try again', 'error');
            }
        },
        error: function() {
            showToast('Server error while updating warehouse', error);
        }
    });
});

// Capture warehouse id on delete button click
$(document).on('click', '.delete-warehouse-btn', function () {
    let warehouseId = $(this).data('id');
    $('#delete_warehouse_id').val(warehouseId);
});

// Handle delete form submit
$('#deleteWarehouseForm').on('submit', function (e) {
    e.preventDefault();

    $.ajax({
        url: 'delete_warehouse.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function (res) {
            if (res.success) {
                showToast('Warehouse deleted successfully');
                $('#delete-modal').modal('hide');
                // Reload warehouses table/list
                setTimeout(() => location.reload(), 1000);
            } else {
               showToast(res.message || 'Failed to delete warehouse', 'error');
            }
        },
        error: function () {
            showToast('Error while deleting warehouse', 'danger');
        }
    });
});


</script>
