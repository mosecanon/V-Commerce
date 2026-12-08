<?php
include_once("inc/navigation.php");
?>

			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4 class="fw-bold">Brand</h4>
								<h6>Manage your brands</h6>
							</div>
						</div>
						<div class="page-btn">
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-brand"><i class="ti ti-circle-plus me-1"></i>Add Brand</a>
						</div>
					</div>
					
					<div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                            <div class="search-set flex-grow-1">
                                <div class="search-input position-relative">
                                    <input type="text" id="brandSearch" class="form-control" 
                                        placeholder="Search brands by name, slug or description..." 
                                        style="padding-left: 40px;padding-right:20px">
                                    <span class="btn-searchset position-absolute start-0 top-2 h-100 d-flex align-items-center ps-3">
                                        <i class="ti ti-search fs-14 feather-search"></i>
                                    </span>
                                    <button class="btn btn-link position-absolute end-0 top-0 h-100 d-flex align-items-center pe-0 clear-search" 
                                            type="button" style="display: none;">
                                        <i class="ti ti-x fs-14"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                                <div class="dropdown me-2">
                                    <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
                                    data-bs-toggle="dropdown" id="statusFilterBtn">
                                        <i class="ti ti-adjustments me-2"></i>
                                        Status
                                        <span id="statusFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end p-3">
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="all">
                                                All Status
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="1">
                                                <span class="badge bg-success me-2">●</span> Active
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="0">
                                                <span class="badge bg-danger me-2">●</span> Inactive
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="dropdown me-2">
                                    <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
                                    data-bs-toggle="dropdown" id="sortFilterBtn">
                                        <i class="ti ti-sort-descending me-2"></i>
                                        Sort By: <span id="sortText">Latest</span>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end p-3">
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-sort" data-sort="latest">
                                                <i class="ti ti-clock me-2"></i> Latest
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-sort" data-sort="ascending">
                                                <i class="ti ti-sort-a-z me-2"></i> Ascending
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-sort" data-sort="descending">
                                                <i class="ti ti-sort-z-a me-2"></i> Descending
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="dropdown me-2">
                                    <a href="javascript:void(0);" 
                                    class="btn btn-primary btn-md d-inline-flex align-items-center dropdown-toggle"
                                    id="exportBtn"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                        <i class="ti ti-download me-2"></i>
                                        Export
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end p-2" aria-labelledby="exportBtn">
                                        <li>
                                            <a class="dropdown-item export-option" href="javascript:void(0);" data-format="csv">
                                                <i class="ti ti-file-type-csv me-2"></i> CSV
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item export-option" href="javascript:void(0);" data-format="excel">
                                                <i class="ti ti-file-type-xls me-2"></i> Excel
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item export-option" href="javascript:void(0);" data-format="pdf">
                                                <i class="ti ti-file-type-pdf me-2"></i> PDF
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <button class="btn btn-outline-secondary btn-md d-inline-flex align-items-center" 
                                        id="clearFiltersBtn">
                                    <i class="ti ti-filter-off me-2"></i>
                                    Clear Filters
                                </button>
                            </div>
                        </div>
                        
                        <!-- Active Filters Display -->
                        <div id="activeFilters" class="p-3 bg-light border-bottom d-none">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-bold me-2">Active Filters:</span>
                                    <span id="filterTags"></span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllFilters">
                                    Clear All
                                </button>
                            </div>
                        </div>
                        
                        <!-- Bulk Actions -->
                        <div id="bulkActions" class="p-3 bg-light border-bottom d-none">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <span id="selectedCount" class="fw-bold me-3">0 items selected</span>
                                    <div class="btn-group me-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="bulkActivateBtn">
                                            <i class="ti ti-check me-1"></i> Activate
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" id="bulkDeactivateBtn">
                                            <i class="ti ti-x me-1"></i> Deactivate
                                        </button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="bulkDeleteBtn">
                                        <i class="ti ti-trash me-1"></i> Delete Selected
                                    </button>
                                </div>
                                <button type="button" class="btn btn-sm btn-link" id="clearSelectionBtn">
                                    Clear Selection
                                </button>
                            </div>
                        </div>
                        
                        <div class="card-body p-0">                                        
                            <div class="table-responsive">
                                <table class="table" id="brandsTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="no-sort" width="50">
                                                <label class="checkboxs">
                                                    <input type="checkbox" id="select-all">
                                                    <span class="checkmarks"></span>
                                                </label>
                                            </th>
                                            <th>Brand</th>
                                            <th>Slug</th>
                                            <th>Description</th>
                                            <th>Created Date</th>
                                            <th>Status</th>
                                            <th class="no-sort" width="100">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Data will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="pagination-container d-flex justify-content-between align-items-center p-3 border-top">
                                <div class="pagination-info">
                                    Showing <span id="startRow">0</span> to <span id="endRow">0</span> of <span id="totalRows">0</span> entries
                                </div>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination pagination-sm mb-0" id="pagination">
                                        <!-- Pagination will be dynamically generated -->
                                    </ul>
                                </nav>
                                <div class="page-size-selector">
                                    <select class="form-select form-select-sm" id="pageSize" style="width: auto;">
                                        <option value="10">10 per page</option>
                                        <option value="25">25 per page</option>
                                        <option value="50">50 per page</option>
                                        <option value="100">100 per page</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

				</div>
				<?php
                include_once("inc/small-footer.php");
                ?>
			</div>
		</div>
		<!-- /Main Wrapper -->

		<!-- Add Brand -->
		<div class="modal fade" id="add-brand">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Add Brand</h4>
						</div>
						<button type="button" class="close bg-danger text-white fs-16" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form id="addBrandForm">
                        <div class="modal-content">
                            <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Brand Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Slug</label>
                                <input type="text" class="form-control" name="slug" placeholder="Auto-generated if empty">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description"></textarea>
                            </div>
                            <div class="mb-0">
                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                <span class="status-label">Status</span>
                                <input type="checkbox" id="brand_status" name="status" class="check" value="1" checked>
                                <label for="brand_status" class="checktoggle mb-0"></label>
                                </div>
                            </div>
                            </div>
                            <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Add Brand</button>
                            </div>
                        </div>
                        </form>
				</div>
			</div>
		</div>
		<!-- /Add Brand -->

		<!-- Edit Brand -->
		<div class="modal fade" id="edit-brand">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Edit Brand</h4>
						</div>
						<button type="button" class="close bg-danger text-white fs-16" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form id="editBrandForm">
                        <input type="hidden" name="id">
                        <div class="mb-3">
                            <label class="form-label">Brand Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Slug</label>
                            <input type="text" name="slug" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control"> </textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <input type="checkbox" name="status" value="1">
                        </div>
                        <button type="submit" class="btn btn-primary">Update Brand</button>
                    </form>

				</div>
			</div>
		</div>
		<!-- Edit Brand -->

		<!-- Delete Brand Modal -->
        <div class="modal fade" id="delete-brand-modal" tabindex="-1" aria-labelledby="deleteBrandModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="deleteBrandForm">
                    <input type="hidden" name="brand_id">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteBrandModalLabel">Delete Brand</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-danger">
                                Are you sure you want to delete this brand? This action cannot be undone.
                            </p>
                            <div class="mb-3">
                                <label class="form-label">Enter your password to confirm</label>
                                <input type="password" class="form-control" name="password" required placeholder="Your password">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete Brand</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>


<?php
include_once("inc/footer.php");
?>
<script src="js/products/brands.js"></script>