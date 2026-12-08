<?php
include_once("inc/navigation.php");
?>
			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4>Stock Adjustment</h4>
								<h6>Manage your stock adjustment</h6>
							</div>							
						</div>
						<div class="page-btn">
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-stock"><i class="ti ti-circle-plus me-1"></i>Add Stock</a>
						</div>
					</div>

					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<!-- Search Section -->
							<div class="search-set flex-grow-1" style="max-width: 300px;">
								<div class="search-input position-relative">
									<input type="text" 
										id="searchPending" 
										class="form-control ps-4" 
										placeholder="Search product, location, or staff...">
									<span class="btn-searchset position-absolute start-0 top-1 h-100 d-flex align-items-center ps-2">
										<i class="ti ti-search fs-14 feather-search"></i>
									</span>
									<button class="btn btn-link position-absolute end-0 top-0 h-100 d-flex align-items-center pe-3 clear-search" 
											type="button" style="display: none;">
										<i class="ti ti-x fs-14"></i>
									</button>
								</div>
							</div>
							
							<!-- Filters Section -->
							<div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
								<!-- Warehouse/Location Filter -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
									data-bs-toggle="dropdown"
									id="locationFilterBtn">
										<i class="ti ti-building-warehouse me-2"></i>
										<span id="locationFilterText">Warehouse</span>
										<span id="locationFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-3" style="min-width: 250px;">
										<li>
											<div class="mb-2">
												<input type="text" class="form-control form-control-sm" 
													placeholder="Search locations..." id="locationSearch">
											</div>
											<div class="location-list" style="max-height: 200px; overflow-y: auto;">
												<a href="javascript:void(0);" class="dropdown-item rounded-1 filter-location" data-id="all">
													All Locations
												</a>
												<!-- Locations will be loaded dynamically -->
											</div>
										</li>
									</ul>
								</div>
								
								<!-- Status Filter -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
									data-bs-toggle="dropdown"
									id="statusFilterBtn">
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
											<a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="pending">
												<span class="badge bg-warning me-2">●</span> Pending
											</a>
										</li>
										<li>
											<a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="approved">
												<span class="badge bg-success me-2">●</span> Approved
											</a>
										</li>
										<li>
											<a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="rejected">
												<span class="badge bg-danger me-2">●</span> Rejected
											</a>
										</li>
									</ul>
								</div>
								
								<!-- Date Range Filter -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
									data-bs-toggle="dropdown"
									id="dateFilterBtn">
										<i class="ti ti-calendar me-2"></i>
										Date
										<span id="dateFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-3" style="min-width: 300px;">
										<li>
											<div class="mb-2">
												<label class="form-label small mb-1">From Date</label>
												<input type="date" class="form-control form-control-sm" id="dateFrom">
											</div>
											<div class="mb-2">
												<label class="form-label small mb-1">To Date</label>
												<input type="date" class="form-control form-control-sm" id="dateTo">
											</div>
											<div class="d-flex gap-2 mt-3">
												<button class="btn btn-sm btn-primary flex-grow-1" id="applyDateRange">
													Apply
												</button>
												<button class="btn btn-sm btn-outline-secondary" id="clearDateRange">
													Clear
												</button>
											</div>
										</li>
									</ul>
								</div>
								
								<!-- Export Button -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="btn btn-success btn-md d-inline-flex align-items-center dropdown-toggle"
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
								
								<!-- Clear Filters Button -->
								<button class="btn btn-outline-secondary btn-md d-inline-flex align-items-center" 
										id="clearFiltersBtn">
									<i class="ti ti-filter-off me-2"></i>
									Clear Filters
								</button>
							</div>
						</div>
						
						<!-- Active Filters Display -->
						<div id="activeFilters" class="px-3 py-2 bg-light border-bottom d-none">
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
						<div id="bulkActions" class="px-3 py-2 bg-light border-bottom d-none">
							<div class="d-flex align-items-center justify-content-between">
								<div class="d-flex align-items-center">
									<span id="selectedCount" class="fw-bold me-3">0 items selected</span>
									<div class="btn-group me-2">
										<button type="button" class="btn btn-sm btn-success" id="bulkApproveBtn">
											<i class="ti ti-check me-1"></i> Approve Selected
										</button>
										<button type="button" class="btn btn-sm btn-danger" id="bulkRejectBtn">
											<i class="ti ti-x me-1"></i> Reject Selected
										</button>
									</div>
								</div>
								<button type="button" class="btn btn-sm btn-link" id="clearSelectionBtn">
									Clear Selection
								</button>
							</div>
						</div>
						
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table datatable" id="pendingTable">
									<thead class="thead-light">
										<tr>
											<th width="50"><input type="checkbox" id="select-all"></th>
											<th>Warehouse / Store</th>
											<th>Product</th>
											<th>Selling Price</th>
											<th>Staff Name</th>
											<th>Date</th>
											<th>Qty</th>
											<th>Status</th>
											<th width="200" class="text-end">Action</th>
										</tr>
									</thead>
									<tbody></tbody>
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
										<option value="50" selected>50 per page</option>
										<option value="100">100 per page</option>
									</select>
								</div>
							</div>
						</div>
					</div>

					<style>
						.search-input .form-control {
							padding-left: 40px;
							padding-right: 40px;
						}
						
						#activeFilters {
							font-size: 0.875rem;
						}
						
						#filterTags .badge {
							font-size: 0.75rem;
							padding: 0.25rem 0.5rem;
						}
						
						.pagination-container {
							background-color: #f8f9fa;
						}
						
						#bulkActions {
							background-color: #e7f1ff;
						}
						
						.status-badge {
							font-size: 0.75rem;
							padding: 0.25rem 0.5rem;
						}
						
						.action-buttons {
							min-width: 180px;
						}
					</style>
					
				</div>
				<?php
                include_once("inc/small-footer.php");
                ?>
			</div>
        </div>
		<!-- /Main Wrapper -->

		<!-- ============================================================ -->
		<!-- Add Stock                                         -->
		<!-- ============================================================ -->
		<div class="modal fade" id="add-stock">
			<div class="modal-dialog modal-dialog-centered modal-lg">
				<div class="modal-content border-0 shadow-lg">

					<!-- Header -->
					<div class="modal-header bg-primary text-white">
						<div>
							<h5 class="modal-title mb-0">
								<i class="ti ti-package me-2"></i>Add / Adjust Stock
							</h5>
							<small class="opacity-75">Record a stock movement for a specific branch</small>
						</div>
						<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
					</div>

					<form id="stockForm" novalidate>
						<div class="modal-body p-0">

							<!-- SECTION 1: Where -->
							<div class="modal-section">
								<div class="modal-section-header">
									<span class="step-number">1</span>
									<div>
										<h6 class="mb-0">Where is this happening?</h6>
										<small class="text-muted">Select the branch / store this stock belongs to</small>
									</div>
								</div>

								<div class="row g-3">
									<div class="col-md-6">
										<label class="form-label">
											<i class="ti ti-building-store text-primary me-1"></i>
											Branch / Store <span class="text-danger">*</span>
										</label>
										<select id="warehouseSelect" name="location_id" class="form-select" required>
											<option value="">Loading...</option>
										</select>
									</div>

									<div class="col-md-6 position-relative">
										<label class="form-label">
											<i class="ti ti-box text-primary me-1"></i>
											Product <span class="text-danger">*</span>
										</label>
										<input id="productSearch" type="text" class="form-control"
											placeholder="Search by name or SKU…"
											autocomplete="off" required>
										<input type="hidden" id="productId" name="product_id">
										<div id="productResults" class="list-group position-absolute w-100 shadow"
											style="z-index:1050; max-height:240px; overflow:auto; display:none; top:100%;"></div>
										<small class="text-muted">Type at least 2 characters</small>
									</div>
								</div>
							</div>

							<!-- SECTION 2: What -->
							<div class="modal-section">
								<div class="modal-section-header">
									<span class="step-number">2</span>
									<div>
										<h6 class="mb-0">What are you doing?</h6>
										<small class="text-muted">Choose movement type and quantity</small>
									</div>
								</div>

								<div class="row g-3">
									<div class="col-md-4">
										<label class="form-label">
											<i class="ti ti-arrows-exchange text-primary me-1"></i>
											Movement Type <span class="text-danger">*</span>
										</label>
										<select name="movement_type" id="movementType" class="form-select" required>
											<option value="purchase">📥 Purchase (stock in)</option>
											<option value="opening">🎬 Opening Stock</option>
											<option value="adjustment">⚖️ Adjustment</option>
											<option value="return">↩️ Return</option>
											<option value="sale">🛒 Sale (stock out)</option>
											<option value="transfer_in">⬅️ Transfer In</option>
											<option value="transfer_out">➡️ Transfer Out</option>
										</select>
									</div>

									<div class="col-md-4">
										<label class="form-label">
											<i class="ti ti-hash text-primary me-1"></i>
											Quantity <span class="text-danger">*</span>
										</label>
										<input type="number" step="0.01" min="0" class="form-control"
											name="quantity" id="quantity" placeholder="0.00" required>
									</div>

									<div class="col-md-4">
										<label class="form-label">
											<i class="ti ti-file-text text-primary me-1"></i>
											Reference / PO
										</label>
										<input type="text" class="form-control" name="reference"
											placeholder="PO-1234, INV-56…">
									</div>
								</div>
							</div>

							<!-- SECTION 3: Money -->
							<div class="modal-section">
								<div class="modal-section-header">
									<span class="step-number">3</span>
									<div>
										<h6 class="mb-0">Pricing</h6>
										<small class="text-muted">Cost & selling price for this branch</small>
									</div>
								</div>

								<div class="row g-3">
									<div class="col-md-6">
										<label class="form-label">
											<i class="ti ti-coin text-warning me-1"></i>
											Cost per Unit (Wholesale)
										</label>
										<input type="number" step="0.0001" min="0" class="form-control"
											name="cost_per_unit" id="costPerUnit"
											placeholder="What you paid per unit">
										<small class="text-muted">Used for profit calculation</small>
									</div>

									<div class="col-md-6">
										<label class="form-label">
											<i class="ti ti-tag text-success me-1"></i>
											Selling Price (this branch)
										</label>
										<input type="number" step="0.01" min="0" class="form-control"
											name="selling_price" id="sellingPrice"
											placeholder="What customers pay here">
										<small class="text-muted">Leave blank to keep the current branch price</small>
									</div>

									<!-- Live preview -->
									<div class="col-12">
										<div class="pricing-preview" id="pricingPreview" style="display:none;">
											<div class="preview-item">
												<span class="preview-label">Qty</span>
												<span class="preview-value" id="pv_qty">0</span>
											</div>
											<div class="preview-item">
												<span class="preview-label">Total Cost</span>
												<span class="preview-value text-warning" id="pv_cost">0.00</span>
											</div>
											<div class="preview-item">
												<span class="preview-label">Total Retail</span>
												<span class="preview-value text-success" id="pv_retail">0.00</span>
											</div>
											<div class="preview-item highlight">
												<span class="preview-label">Margin / Unit</span>
												<span class="preview-value" id="pv_margin">0.00</span>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- SECTION 4: Notes -->
							<div class="modal-section border-bottom-0">
								<div class="modal-section-header">
									<span class="step-number">4</span>
									<div>
										<h6 class="mb-0">Extra Information <span class="text-muted small">(optional)</span></h6>
									</div>
								</div>

								<div>
									<label class="form-label">
										<i class="ti ti-notes text-primary me-1"></i>
										Notes
									</label>
									<textarea name="notes" class="form-control" rows="2"
											placeholder="Reason for adjustment, damage report, etc."></textarea>
								</div>
							</div>

						</div>

						<div class="modal-footer bg-light">
							<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
								<i class="ti ti-x me-1"></i> Cancel
							</button>
							<button type="submit" id="saveStockBtn" class="btn btn-primary px-4">
								<span class="spinner-border spinner-border-sm d-none me-2" id="stockSpinner"></span>
								<i class="ti ti-check me-1" id="stockBtnIcon"></i>
								<span id="stockBtnText">Submit for Approval</span>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<!-- /Add Stock -->

		<!-- Edit Pending Stock Modal -->
		<div class="modal fade" id="editStockModal" tabindex="-1" aria-labelledby="editStockLabel" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content shadow-lg border-0 rounded-3">
				
				<div class="modal-header bg-warning text-dark">
					<h5 class="modal-title" id="editStockLabel">
					<i class="fa fa-edit me-2"></i> Edit Pending Stock
					</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>

				<form id="editStockForm">
					<div class="modal-body">
					<div class="row">
						<input type="hidden" name="id" id="currentEditId">
						<!-- Store -->
						<div class="col-lg-6 mb-3 branch-field">
						<label class="form-label">Warehouse / Store</label>
						<select id="editStoreSelect" name="location_id" class="form-select"></select>
						</div>


						<!-- Product -->
						<div class="col-lg-6 mb-3 position-relative">
						<label class="form-label">Product</label>
						<input type="text" id="editProductSearch" class="form-control" placeholder="Search product" autocomplete="off">
						<input type="hidden" id="editProductId" name="product_id">
						<div id="editProductResults" class="list-group position-absolute w-100" 
							style="z-index:1050; max-height:200px; overflow:auto; display:none"></div>
						</div>

						<!-- Quantity -->
						<div class="col-lg-6 mb-3">
						<label class="form-label">Quantity</label>
						<input type="number" step="0.01" min="0" class="form-control" id="editQuantity" name="quantity" required>
						</div>

						<!-- Movement Type -->
						<div class="col-lg-6 mb-3">
						<label class="form-label">Movement Type</label>
						<select id="editMovementType" name="movement_type" class="form-select" required>
							<option value="opening">Opening</option>
							<option value="purchase">Purchase (stock in)</option>
							<option value="sale">Sale (stock out)</option>
							<option value="transfer_in">Transfer In</option>
							<option value="transfer_out">Transfer Out</option>
							<option value="adjustment">Adjustment</option>
							<option value="return">Return</option>
						</select>
						</div>

						<!-- Cost -->
						<div class="col-lg-6 mb-3">
						<label class="form-label">Cost per Unit</label>
						<input type="number" step="0.0001" min="0" class="form-control" id="editCostPerUnit" name="cost_per_unit" placeholder="0.00">
						</div>

						<!-- Selling Price -->
						<div class="col-lg-6 mb-3">
						<label class="form-label">Selling Price</label>
						<input type="number" step="0.01" min="0" class="form-control" id="editSellingPrice" name="selling_price" placeholder="0.00">
						</div>

						<!-- Reference -->
						<div class="col-lg-12 mb-3">
						<label class="form-label">Reference / PO / Note</label>
						<input type="text" id="editReference" class="form-control" name="reference">
						</div>

						<!-- Notes -->
						<div class="col-lg-12 mb-3">
						<label class="form-label">Notes</label>
						<textarea id="editNotes" name="notes" class="form-control" rows="2"></textarea>
						</div>
					</div>
					</div>

					<div class="modal-footer bg-light">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="submit" id="saveEditStockBtn" class="btn btn-warning text-dark">
						<span class="spinner-border spinner-border-sm d-none" id="editStockSpinner"></span>
						<span id="editBtnText">Save Changes</span>
					</button>
					</div>
				</form>
				</div>
			</div>
		</div>


		<!-- Delete Confirmation Modal -->
		<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content border-danger">
				<div class="modal-header bg-danger text-white">
					<h5 class="modal-title" id="deleteConfirmModalLabel"><i class="fa fa-trash"></i> Confirm Deletion</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close">
						<i class="fa fa-x"></i>
					</button>
				</div>

				<div class="modal-body">
					<p>Enter your password to confirm this deletion:</p>
					<input type="password" id="deletePassword" class="form-control" placeholder="Enter your password">
				</div>

				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="button" class="btn btn-danger" id="confirmDeleteBtn">Confirm Delete</button>
				</div>
				</div>
			</div>
		</div>

		<!-- /Delete -->

		<div class="modal fade" id="detailsModal" tabindex="-1">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Stock Movement Details</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">Loading...</div>
				<div class="modal-footer">
					<button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
				</div>
			</div>
		</div>
		<div id="pagination" class="mt-3 text-center"></div>


<?php
include_once("inc/footer.php");
?>
<script src="js/stocks/stock-adjustment.js"></script>
<style>
	/* Modal sections */
	.modal-section {
		padding: 20px 24px;
		border-bottom: 1px solid #e9ecef;
	}
	.modal-section-header {
		display: flex;
		align-items: center;
		gap: 12px;
		margin-bottom: 16px;
	}
	.modal-section-header .step-number {
		width: 28px;
		height: 28px;
		border-radius: 50%;
		background: #e7f1ff;
		color: #0d6efd;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		font-weight: 700;
		font-size: 0.85rem;
		flex-shrink: 0;
	}

	/* Pricing preview */
	.pricing-preview {
		display: grid;
		grid-template-columns: repeat(4, 1fr);
		gap: 12px;
		padding: 14px;
		background: #f8f9fa;
		border: 1px dashed #ced4da;
		border-radius: 8px;
		margin-top: 4px;
	}
	.pricing-preview .preview-item {
		display: flex;
		flex-direction: column;
		align-items: center;
		padding: 6px;
		border-radius: 6px;
		background: #fff;
		border: 1px solid #e9ecef;
	}
	.pricing-preview .preview-item.highlight {
		background: #e7f1ff;
		border-color: #b6d4fe;
	}
	.pricing-preview .preview-label {
		font-size: 0.72rem;
		color: #6c757d;
		text-transform: uppercase;
		letter-spacing: 0.03em;
		margin-bottom: 2px;
	}
	.pricing-preview .preview-value {
		font-size: 1rem;
		font-weight: 700;
	}

	/* Modal body tweaks */
	#add-stock .modal-body {
		padding: 0;
		max-height: 70vh;
		overflow-y: auto;
	}
	#add-stock .form-label {
		font-weight: 600;
		font-size: 0.88rem;
		margin-bottom: 4px;
	}
	#add-stock .form-control,
	#add-stock .form-select {
		border-radius: 8px;
	}

	/* Mobile */
	@media (max-width: 576px) {
		.pricing-preview { grid-template-columns: repeat(2, 1fr); }
	}
</style>