<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;
?>
			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4>Branches & Warehouses </h4>
								<h6>Manage your Branches, Warehouses & Deports</h6>
							</div>
						</div>
						<div class="page-btn d-flex align-items-center gap-2">
							<?php 
							$brTenantId = (int)($_SESSION['tenant_id'] ?? 0);
							if (class_exists('EntitlementService') && EntitlementService::isFreePlan($brTenantId)): 
								$bEnt = EntitlementService::checkEntitlement($brTenantId, 'branches');
								$badgeCls = $bEnt['allowed'] ? 'bg-light text-muted border' : 'bg-warning-subtle text-warning border-warning';
							?>
							<span class="badge <?= $badgeCls ?> border px-2 py-2 fs-12 d-inline-flex align-items-center gap-1" title="Free Plan Branch Limit">
								<i class="ti ti-building"></i> <?= $bEnt['used'] ?> / <?= $bEnt['limit'] ?> Branch (Free Plan)
							</span>
							<?php endif; ?>
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add_company"><i class="ti ti-circle-plus me-1"></i>Add Branch</a>
						</div>
					</div>

                   <?php
                    $tenant_id = $_SESSION['tenant_id'] ?? 0;

                    // Total Locations (all types)
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE tenant_id = ?");
                    $stmt->execute([$tenant_id]);
                    $total_locations = $stmt->fetchColumn();

                    // Branches
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE tenant_id = ? AND type = 'branch'");
                    $stmt->execute([$tenant_id]);
                    $total_branches = $stmt->fetchColumn();

                    // Warehouses
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE tenant_id = ? AND type = 'warehouse'");
                    $stmt->execute([$tenant_id]);
                    $total_warehouses = $stmt->fetchColumn();

                    // Deports
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE tenant_id = ? AND type = 'deport'");
                    $stmt->execute([$tenant_id]);
                    $total_deports = $stmt->fetchColumn();
                    ?>

                    <div class="row">

                        <!-- Branches -->
                        <div class="col-lg-3 col-md-6 d-flex">
                            <div class="card flex-fill">
                                <div class="card-body d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center overflow-hidden">
                                        <span class="avatar avatar-lg bg-primary flex-shrink-0">
                                            <i class="ti ti-building fs-16"></i>
                                        </span>
                                        <div class="ms-2 overflow-hidden">
                                            <p class="fs-12 fw-medium mb-1 text-truncate">Branches</p>
                                            <h4><?= $total_branches ?></h4>
                                        </div>
                                    </div>
                                    <div id="branches-chart"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Warehouses -->
                        <div class="col-lg-3 col-md-6 d-flex">
                            <div class="card flex-fill">
                                <div class="card-body d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center overflow-hidden">
                                        <span class="avatar avatar-lg bg-success flex-shrink-0">
                                            <i class="ti ti-package fs-16"></i>
                                        </span>
                                        <div class="ms-2 overflow-hidden">
                                            <p class="fs-12 fw-medium mb-1 text-truncate">Warehouses</p>
                                            <h4><?= $total_warehouses ?></h4>
                                        </div>
                                    </div>
                                    <div id="warehouses-chart"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Deports -->
                        <div class="col-lg-3 col-md-6 d-flex">
                            <div class="card flex-fill">
                                <div class="card-body d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center overflow-hidden">
                                        <span class="avatar avatar-lg bg-warning flex-shrink-0">
                                            <i class="ti ti-truck fs-16"></i>
                                        </span>
                                        <div class="ms-2 overflow-hidden">
                                            <p class="fs-12 fw-medium mb-1 text-truncate">Deports</p>
                                            <h4><?= $total_deports ?></h4>
                                        </div>
                                    </div>
                                    <div id="deports-chart"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Locations -->
                        <div class="col-lg-3 col-md-6 d-flex">
                            <div class="card flex-fill">
                                <div class="card-body d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center overflow-hidden">
                                        <span class="avatar avatar-lg bg-skyblue flex-shrink-0">
                                            <i class="ti ti-map-pin-check fs-16"></i>
                                        </span>
                                        <div class="ms-2 overflow-hidden">
                                            <p class="fs-12 fw-medium mb-1 text-truncate">Total Locations</p>
                                            <h4><?= $total_locations ?></h4>
                                        </div>
                                    </div>
                                    <div id="locations-chart"></div>
                                </div>
                            </div>
                        </div>

                    </div>

					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<div class="search-set">
								<div class="input-group search-input" style="width: 300px;">
									<input type="text" class="form-control" placeholder="Search locations..." id="searchInput">
									<button class="btn btn-outline-secondary" type="button" id="searchButton">
										<i class="ti ti-search fs-14"></i>
									</button>
								</div>
							</div>
							<div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">
								<!-- Type Filter -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
										<i class="ti ti-filter me-1"></i> Type
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-3">
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-type" data-type="all">All Types</a></li>
										<li><hr class="dropdown-divider"></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-type" data-type="branch">Branch</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-type" data-type="depot">Depot</a></li>
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-type" data-type="warehouse">Warehouse</a></li>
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
								<a href="javascript:void(0);" class="btn btn-success btn-md d-inline-flex align-items-center" id="addLocationBtn" data-bs-toggle="modal" data-bs-target="#add_company">
									<i class="ti ti-plus me-1"></i> Add New
								</a>
							</div>
						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table id="locationsTable" class="table align-middle">
									<thead class="thead-light">
										<tr>
											<th>
												<div class="form-check form-check-md">
													<input class="form-check-input" type="checkbox" id="select-all">
												</div>
											</th>
											<th>Logo</th>
											<th>Name</th>
											<th>Code</th>
											<th>Type</th>
											<th>Address</th>
											<th>Email</th>
											<th>Phone</th>
											<th>Created</th>
											<th>Status</th>
											<th>Actions</th>
										</tr>
									</thead>
									<tbody id="locationsTableBody">
										<!-- Data will be loaded here -->
										<tr>
											<td colspan="11" class="text-center">
												<div class="spinner-border text-primary" role="status">
													<span class="visually-hidden">Loading...</span>
												</div>
												<p class="mt-2">Loading locations...</p>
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
					
				</div>
				<?php
                    include_once 'inc/small-footer.php';
                ?>
			</div>
			
			<!-- Add Company -->
			<div class="modal fade" id="add_company">
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<div class="modal-content">
						<div class="modal-header">
							<h4 class="modal-title">Add New Branch/Warehouse</h4>
							<button type="button" class="btn-close custom-btn-close p-0" data-bs-dismiss="modal" aria-label="Close">
								<i class="ti ti-x"></i>
							</button>
						</div>
						<form id="addLocationForm" enctype="multipart/form-data">
                            <div class="modal-body pb-0">
                                <div class="row">
                                <!-- Logo Upload -->
                                <div class="col-md-12">
                                    <div class="d-flex align-items-center flex-wrap row-gap-3 bg-light w-100 rounded p-3 mb-4">
                                    <div class="d-flex align-items-center justify-content-center avatar avatar-xxl rounded-circle border border-dashed me-2 flex-shrink-0 text-dark frames">
                                        <i class="ti ti-photo"></i>
                                    </div>
                                    <div class="profile-upload">
                                        <div class="mb-2">
                                        <h6 class="mb-1">Upload Location Logo</h6>
                                        <p class="fs-12">Image should be below 4 MB</p>
                                        </div>
                                        <div class="profile-uploader d-flex align-items-center">
                                        <div class="drag-upload-btn btn btn-sm btn-primary me-2">
                                            Upload
                                            <input type="file" name="logo" class="form-control image-sign" accept="image/*">
                                        </div>
                                        <a href="javascript:void(0);" class="btn btn-secondary btn-sm">Cancel</a>
                                        </div>
                                    </div>
                                    </div>
                                </div>

                                <!-- Location Info -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                    <label class="form-label">Location Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="mb-3">
                                    <label class="form-label">Type <span class="text-danger">*</span></label>
                                    <select class="form-control" name="type" id="locationType" required>
                                        <option value="">Select Type</option>
                                        <option value="branch">Branch</option>
                                        <option value="warehouse">Warehouse</option>
                                        <option value="depot">Depot</option>
                                    </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" name="email">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="mb-3">
                                    <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="phone" required>
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <input type="text" class="form-control" name="address">
                                    </div>
                                </div>

                                <!-- Contact Person -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person">
                                    </div>
                                </div>

                                <!-- Assign Warehouse (only visible if type=branch) -->
                                <div class="col-md-6" id="warehouseSelectContainer" style="display:none;">
                                    <div class="mb-3">
                                    <label class="form-label">Assign to Warehouse</label>
                                    <select class="form-control" name="warehouse_id" id="warehouseSelect">
                                        <option value="">Select Warehouse</option>
                                    </select>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" name="status" required>
                                        <option value="1" selected>Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                    </div>
                                </div>
                                </div>
                            </div>

                            <!-- Buttons -->
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" id="saveLocationBtn" class="btn btn-primary">
                                <span class="spinner-border spinner-border-sm d-none" id="locationSpinner"></span>
                                <span id="btnText">Save Location</span>
                                </button>
                            </div>
                            </form>

                            <!-- Toast -->
                            <div class="toast-container position-fixed bottom-0 end-0 p-3">
                            <div id="toastMsg" class="toast align-items-center text-bg-success border-0" role="alert">
                                <div class="d-flex">
                                <div class="toast-body"></div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                                </div>
                            </div>
                            </div>

					</div>
				</div>
			</div>
			<!-- /Add Company -->

			<!-- Edit Company -->
			<div class="modal fade" id="editLocationModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <form id="editLocationForm" enctype="multipart/form-data" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Location</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div id="editLocationSpinner" class="text-center d-none mb-3">
                        <div class="spinner-border text-primary"></div>
                        </div>

                        <input type="hidden" name="id">

                        <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select" required>
                            <option value="warehouse">Warehouse</option>
                            <option value="deport">Deport</option>
                            <option value="branch">Branch</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" required>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">Logo</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            <img id="editLogoPreview" class="img-thumbnail mt-2 d-none" width="80">
                        </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="updateLocationBtn" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm d-none" id="updateLocationSpinner"></span>
                        <span id="updateBtnText">Update</span>
                        </button>
                    </div>
                    </form>
                </div>
                </div>

			<!-- /Edit Company -->

			<!-- Upgrade Information -->
			<div class="modal fade" id="upgrade_info">
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<div class="modal-content">
						<div class="modal-header">
							<h4 class="modal-title">Upgrade Package</h4>
							<button type="button" class="btn-close custom-btn-close p-0" data-bs-dismiss="modal" aria-label="Close">
								<i class="ti ti-x"></i>
							</button>
						</div>
						<div class="p-3 mb-1">
							<div class="rounded bg-light p-3">                                                
								<h5 class="mb-3">Current Plan Details</h5>                                              
								<div class="row align-items-center">
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Company Name</p>
											<p class="text-gray-9">BrightWave Innovations</p>
										</div>
									</div>
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Plan Name</p>
											<p class="text-gray-9">Advanced</p>
										</div>
									</div>
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Plan Type</p>
											<p class="text-gray-9">Monthly</p>
										</div>
									</div>
								</div>
								<div class="row align-items-center">
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Price</p>
											<p class="text-gray-9">200</p>
										</div>
									</div>
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Register Date</p>
											<p class="text-gray-9">12 Sep 2024</p>
										</div>
									</div>
									<div class="col-md-4">
										<div class="mb-3">
											<p class="fs-12 mb-0">Expiring On</p>
											<p class="text-gray-9">11 Oct 2024</p>
										</div>
									</div>
								</div>
							</div>
						</div>
						
						
					</div>
				</div>
			</div>
			<!-- /Upgrade Information -->

			<!-- Delete Modal -->
			<div class="modal fade" id="delete_modal">
				<div class="modal-dialog modal-dialog-centered modal-sm">
					<div class="modal-content">
						<div class="modal-body text-center">
							<span class="avatar avatar-xl bg-danger-transparent rounded-circle text-danger mb-3">
								<i class="ti ti-trash-x fs-36"></i>
							</span>
							<h4 class="mb-1">Confirm Delete</h4>
							<p class="mb-3">You want to delete all the marked items, this cant be undone once you delete.</p>
							<div class="d-flex justify-content-center">
								<a href="javascript:void(0);" class="btn btn-secondary me-3" data-bs-dismiss="modal">Cancel</a>
								<a href="companies.html" class="btn btn-primary">Yes, Delete</a>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- /Delete Modal -->

            <!-- Delete Location Modal -->
            <div class="modal fade" id="deleteLocationModal" tabindex="-1" aria-labelledby="deleteLocationModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-danger">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteLocationModalLabel">Confirm Deletion</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa fa-x"></i>
                        </button>
                    </div>
                    <form id="deleteLocationForm">
                        <div class="modal-body">
                        <input type="hidden" name="location_id" id="deleteLocationId">

                        <p class="mb-3">
                            Are you sure you want to delete this location?
                        </p>

                        <div class="mb-3">
                            <label for="deletePassword" class="form-label">Enter your password to confirm:</label>
                            <input type="password" name="password" id="deletePassword" class="form-control" required>
                        </div>

                        <div id="deleteErrorMsg" class="text-danger small d-none"></div>
                        </div>
                        <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="confirmDeleteBtn" class="btn btn-danger">
                            <span class="spinner-border spinner-border-sm d-none" id="deleteSpinner"></span>
                            <span id="deleteBtnText">Delete</span>
                        </button>
                        </div>
                    </form>
                    </div>
                </div>
            </div>

            <!-- Restore Location Modal -->
            <div class="modal fade" id="restoreModal" tabindex="-1" aria-labelledby="restoreModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                    <form id="restoreForm">
                        <div class="modal-header bg-success text-white">
                        <h5 class="modal-title" id="restoreModalLabel">Restore Location</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close">
                           <i class="fa fa-x"></i>
                        </button>
                        </div>
                        <div class="modal-body">
                        <input type="hidden" id="restoreLocationId" name="id">
                        <p>Are you sure you want to <strong>restore</strong> this location?</p>
                        <p class="text-muted small mb-0">This will reactivate it and make it available for use again.</p>
                        </div>
                        <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <span id="restoreSpinner" class="spinner-border spinner-border-sm d-none"></span>
                            Restore
                        </button>
                        </div>
                    </form>
                    </div>
                </div>
            </div>


                 


        </div>
		<!-- /Main Wrapper -->
		 
		<!-- jQuery -->
        <script data-cfasync="false" src="cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <!-- Feather Icon JS -->
		<script src="assets/js/feather.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Slimscroll JS -->
		<script src="assets/js/jquery.slimscroll.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
		<!-- Datatable JS 
		<script src="assets/js/jquery.dataTables.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
		<script src="assets/js/dataTables.bootstrap5.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
		-->
		<!-- Bootstrap Core JS -->
        <script src="assets/js/bootstrap.bundle.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		
		<!-- Datetimepicker JS -->
		<script src="assets/js/moment.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
		<script src="assets/js/bootstrap-datetimepicker.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Daterangepikcer JS -->
		<script src="assets/plugins/daterangepicker/daterangepicker.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Select2 JS -->
		<script src="assets/plugins/select2/js/select2.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Chart JS -->
		<script src="assets/plugins/apexchart/apexcharts.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
		<script src="assets/plugins/apexchart/chart-data.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Color Picker JS -->
		<script src="assets/plugins/%40simonwep/pickr/pickr.es5.min.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

		<!-- Custom JS -->
		<script src="assets/js/theme-colorpicker.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>
		<script src="assets/js/script.js" type="45bb23d45f75b4af9d3edd92-text/javascript"></script>

	
    <script src="cdn-cgi/scripts/7d0fa10a/cloudflare-static/rocket-loader.min.js" data-cf-settings="45bb23d45f75b4af9d3edd92-|49" defer></script><script defer src="https://static.cloudflareinsights.com/beacon.min.js/vcd15cbe7772f49c399c6a5babf22c1241717689176015" integrity="sha512-ZpsOmlRQV6y907TI0dKBHq9Md29nnaEIPlkf84rnaERnq6zvWvPUqr2ft8M1aS28oN72PdrCzSjY4U6VaAw1EQ==" data-cf-beacon='{"rayId":"980715120a9473fa","version":"2025.8.0","serverTiming":{"name":{"cfExtPri":true,"cfEdge":true,"cfOrigin":true,"cfL4":true,"cfSpeedBrain":true,"cfCacheStatus":true}},"token":"3ca157e612a14eccbb30cf6db6691c29","b":1}' crossorigin="anonymous"></script>
</body>

</html>
<?php
$tenant_id = intval($_SESSION['tenant_id']);
?>
<script src="js/locations/branches.js"></script>

