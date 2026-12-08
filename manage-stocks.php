<?php
include_once("inc/navigation.php");
?>

<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Stock & Pricing by Branch</h4>
                    <h6>View and manage stock levels and prices per branch</h6>
                </div>
            </div>
            <div class="page-btn d-flex gap-2">
				<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStockModal">
					<i class="ti ti-circle-plus me-1"></i>Add Stocks
				</button>
				<button class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#transferStockModal">
					<i class="ti ti-arrow-right-left me-1"></i>Transfer Stock
				</button>
				<button class="btn btn-success position-relative" id="openReceiveModalBtn">
					<i class="ti ti-package-import me-1"></i>Receive Transfers
					<span id="receiveBadge"
						class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none"
						style="font-size: 0.7rem;">
						0
						<span class="visually-hidden">pending transfers</span>
					</span>
				</button>
			</div>
        </div>

        <div class="card">
            <!-- ============================ FILTERS ============================ -->
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="filters-section d-flex flex-wrap align-items-center gap-2 flex-grow-1">

                    <!-- Search -->
                    <div class="search-set flex-grow-1" style="max-width: 320px;">
                        <div class="search-input position-relative">
                            <input type="text"
                                   id="searchBox"
                                   class="form-control ps-4"
                                   placeholder="Search product, SKU or branch..."
                                   autocomplete="off">
                            <span class="btn-searchset position-absolute start-0 top-10 h-100 d-flex align-items-center ps-2">
                                <i class="ti ti-search fs-14 "></i>
                            </span>
                            <div class="position-absolute end-0 top-0 h-100 d-flex align-items-center pe-3">
                                <button class="btn btn-link p-0 clear-search" type="button" style="display:none;">
                                    <i class="ti ti-x fs-14"></i>
                                </button>
                                <div class="search-loading spinner-border spinner-border-sm text-primary ms-2"
                                     role="status" style="display:none;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Branch filter -->
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown"
                           id="branchFilterBtn">
                            <i class="ti ti-building me-2"></i>
                            <span id="branchFilterText">All Branches</span>
                            <span id="branchFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3" style="min-width: 280px;">
                            <li>
                                <div class="mb-2">
                                    <input type="text" class="form-control form-control-sm"
                                           placeholder="Search branches..." id="branchSearch">
                                </div>
                                <div class="branch-list" style="max-height: 220px; overflow-y: auto;">
                                    <a href="javascript:void(0);"
                                       class="dropdown-item rounded-1 filter-branch active"
                                       data-id="all">
                                        <i class="ti ti-building-warehouse me-2"></i> All Branches
                                    </a>
                                    <!-- Filled by JS -->
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Location type -->
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown"
                           id="typeFilterBtn">
                            <i class="ti ti-category me-2"></i>
                            <span id="typeFilterText">All Types</span>
                            <span id="typeFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item filter-type active" data-type="">All Types</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-type" data-type="warehouse">
                                <span class="badge bg-primary me-2">●</span> Warehouse</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-type" data-type="branch">
                                <span class="badge bg-success me-2">●</span> Branch</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-type" data-type="depot">
                                <span class="badge bg-warning me-2">●</span> Depot</a></li>
                        </ul>
                    </div>

                    <!-- Stock status -->
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown"
                           id="stockStatusFilterBtn">
                            <i class="ti ti-stack me-2"></i>
                            <span id="stockStatusFilterText">Stock Status</span>
                            <span id="stockStatusFilterBadge" class="badge bg-primary ms-2 d-none">0</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item filter-stock-status active" data-status="">All</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-stock-status" data-status="in_stock">
                                <span class="badge bg-success me-2">●</span> In Stock</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-stock-status" data-status="low_stock">
                                <span class="badge bg-warning me-2">●</span> Low Stock</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-stock-status" data-status="out_of_stock">
                                <span class="badge bg-danger me-2">●</span> Out of Stock</a></li>
                        </ul>
                    </div>

                    <!-- Sort -->
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown"
                           id="sortFilterBtn">
                            <i class="ti ti-arrows-sort me-2"></i>
                            <span id="sortFilterText">Sort</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort active" data-sort="last_updated|DESC">Recently Updated</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="product_name|ASC">Product A → Z</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="product_name|DESC">Product Z → A</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="location_name|ASC">Branch A → Z</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="current_stock|DESC">Highest Stock</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="current_stock|ASC">Lowest Stock</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="price|DESC">Highest Price</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item filter-sort" data-sort="price|ASC">Lowest Price</a></li>
                        </ul>
                    </div>

                    <!-- Clear filters -->
                    <button class="btn btn-outline-secondary btn-md d-inline-flex align-items-center" id="clearFiltersBtn">
                        <i class="ti ti-filter-off me-2"></i> Clear
                    </button>
                </div>

                <!-- Export -->
                <div class="export-section">
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="btn btn-success d-inline-flex align-items-center dropdown-toggle"
                           id="exportBtn"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-download me-2"></i> Export
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a class="dropdown-item export-option" href="javascript:void(0);" data-format="csv">
                                <i class="ti ti-file-type-csv me-2"></i> CSV</a></li>
                            <li><a class="dropdown-item export-option" href="javascript:void(0);" data-format="excel">
                                <i class="ti ti-file-type-xls me-2"></i> Excel</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Active Filters -->
            <div id="activeFilters" class="px-3 py-2 bg-light border-bottom d-none">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold me-2">Active Filters:</span>
                        <span id="filterTags"></span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllFilters">
                        <i class="ti ti-x me-1"></i> Clear All
                    </button>
                </div>
            </div>

            <!-- Bulk actions (kept for future) -->
            <div id="bulkActions" class="px-3 py-2 bg-light border-bottom d-none">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <span id="selectedCount" class="fw-bold me-3">0 items selected</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="bulkSetPriceBtn">
                            <i class="ti ti-tag me-1"></i> Bulk Set Price
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-link" id="clearSelectionBtn">Clear Selection</button>
                </div>
            </div>

            <!-- Table -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="stockTable">
                        <thead class="thead-light">
                            <tr>
                                <th width="50"><input type="checkbox" id="selectAll"></th>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Branch / Store</th>
                                <th>Type</th>
                                <th class="text-end">Opening</th>
                                <th class="text-end">Stock In</th>
                                <th class="text-end">Stock Out</th>
                                <th class="text-end">Current Stock</th>
                                <th class="text-end">Reorder</th>
                                <th class="text-end">Branch Price</th>
                                <th class="text-end">Base Price</th>
                                <th class="text-end">Last Cost</th>
                                <th class="text-end">Stock Value</th>
                                <th>Updated</th>
                                <th class="text-end" width="140">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="stockBody"></tbody>
                        <tfoot id="stockSummary"></tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="pagination-container d-flex justify-content-between align-items-center p-3 border-top">
                    <div class="pagination-info">
                        Showing <span id="startRow">0</span> to <span id="endRow">0</span> of <span id="totalRows">0</span> entries
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0" id="pagination"></ul>
                    </nav>
                    <div class="page-size-selector">
                        <select class="form-select form-select-sm" id="pageSize" style="width:auto;">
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
            .filters-section { gap: 0.5rem; }
            .search-input .form-control { padding-left: 40px; padding-right: 40px; }
            #activeFilters { font-size: 0.875rem; }
            #filterTags .badge { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
            .pagination-container { background-color: #f8f9fa; }
            #bulkActions { background-color: #e7f1ff; }
            .stock-badge { font-size: 0.72rem; padding: 0.25rem 0.5rem; }
            .price-cell { font-weight: 600; }
            .price-cell.fallback { color: #6c757d; font-style: italic; font-weight: 400; }
            .table tbody td { vertical-align: middle; }
            .action-buttons { min-width: 120px; }
        </style>
    </div>
    <?php include_once("inc/small-footer.php"); ?>
</div>

<!-- ============================ EDIT PRICE MODAL ============================ -->
<div class="modal fade" id="editPriceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="ti ti-tag me-2"></i>Update Branch Price & Cost</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editPriceForm">
                <div class="modal-body">
                    <input type="hidden" id="ep_stock_id">
                    <input type="hidden" id="ep_product_id">
                    <input type="hidden" id="ep_location_id">

                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <input type="text" id="ep_product_name" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Branch / Store</label>
                        <input type="text" id="ep_location_name" class="form-control" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Branch Selling Price <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" id="ep_price" class="form-control" required>
                            <small class="text-muted">Set 0 to fall back to base price</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Cost (Wholesale)</label>
                            <input type="number" step="0.0001" min="0" id="ep_cost" class="form-control">
                        </div>
                    </div>
                    <div class="alert alert-info small mb-0">
                        <i class="ti ti-info-circle me-1"></i>
                        Changing this price only affects <strong>this branch</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark" id="ep_saveBtn">
                        <span class="spinner-border spinner-border-sm d-none" id="ep_spinner"></span>
                        <span id="ep_btnText">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================ VIEW DETAILS MODAL ============================ -->
<div class="modal fade" id="viewStockModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="ti ti-package me-2"></i>Stock Record Details
                    </h5>
                    <small class="opacity-75" id="vs_subtitle">Loading…</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="viewStockBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================ DELETE MODAL ============================ -->
<div class="modal fade" id="deleteStockModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold">
                    You're about to delete the stock record for
                    <span id="deleteProductName" class="text-danger"></span>
                    at <span id="deleteLocationName" class="text-danger"></span>.
                </p>
                <div class="alert alert-warning small">
                    <i class="ti ti-alert-triangle me-1"></i>
                    This only deletes the stock row for this branch — other branches are unaffected.
                </div>
                <label for="deletePassword" class="form-label">Enter your password to confirm:</label>
                <input type="password" id="deletePassword" class="form-control" autocomplete="off">
                <input type="hidden" id="deleteStockId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteStockBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================ TRANSFER MODAL ============================ -->
<div class="modal fade" id="transferStockModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="ti ti-arrow-right-left me-2"></i>Transfer Stock
                    </h5>
                    <small class="opacity-75">Move stock from one branch to another</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form id="transferStockForm" autocomplete="off">
                <div class="modal-body p-0">

                    <!-- SECTION 1: From -->
                    <div class="modal-section">
                        <div class="modal-section-header">
                            <span class="step-number">1</span>
                            <div>
                                <h6 class="mb-0">Where is it coming from?</h6>
                                <small class="text-muted">Pick the source branch</small>
                            </div>
                        </div>

                        <div class="combo-wrap position-relative">
                            <label class="form-label">
                                <i class="ti ti-arrow-up-right text-danger me-1"></i>Source Branch
                            </label>
                            <input type="text"
                                   id="transferFromSearch"
                                   class="form-control"
                                   placeholder="Search branches by name or code…"
                                   autocomplete="off">
                            <input type="hidden" id="transferFromId">
                            <div class="combo-results" id="transferFromResults" style="display:none;"></div>
                        </div>
                    </div>

                    <!-- SECTION 2: Product -->
                    <div class="modal-section">
                        <div class="modal-section-header">
                            <span class="step-number">2</span>
                            <div>
                                <h6 class="mb-0">What are you moving?</h6>
                                <small class="text-muted">Search products available at the source</small>
                            </div>
                        </div>

                        <div class="combo-wrap position-relative">
                            <label class="form-label">
                                <i class="ti ti-box text-primary me-1"></i>Product
                            </label>
                            <input type="text"
                                   id="transferProductSearch"
                                   class="form-control"
                                   placeholder="Select a source branch first, then search…"
                                   autocomplete="off"
                                   disabled>
                            <input type="hidden" id="transferProductId">
                            <div class="combo-results" id="transferProductResults" style="display:none;"></div>
                        </div>

                        <!-- Live stock info -->
                        <div id="transferAvailability" class="transfer-avail mt-3" style="display:none;">
                            <div class="avail-item">
                                <span class="avail-label">Available</span>
                                <span class="avail-value" id="ta_available">0</span>
                            </div>
                            <div class="avail-item">
                                <span class="avail-label">Selling price</span>
                                <span class="avail-value" id="ta_price">0.00</span>
                            </div>
                            <div class="avail-item">
                                <span class="avail-label">Unit cost</span>
                                <span class="avail-value" id="ta_cost">0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: To -->
                    <div class="modal-section">
                        <div class="modal-section-header">
                            <span class="step-number">3</span>
                            <div>
                                <h6 class="mb-0">Where is it going?</h6>
                                <small class="text-muted">Pick the destination branch</small>
                            </div>
                        </div>

                        <div class="combo-wrap position-relative">
                            <label class="form-label">
                                <i class="ti ti-arrow-down-left text-success me-1"></i>Destination Branch
                            </label>
                            <input type="text"
                                   id="transferToSearch"
                                   class="form-control"
                                   placeholder="Search branches by name or code…"
                                   autocomplete="off">
                            <input type="hidden" id="transferToId">
                            <div class="combo-results" id="transferToResults" style="display:none;"></div>
                        </div>
                    </div>

                    <!-- SECTION 4: Qty & Notes -->
                    <div class="modal-section border-bottom-0">
                        <div class="modal-section-header">
                            <span class="step-number">4</span>
                            <div>
                                <h6 class="mb-0">How many?</h6>
                                <small class="text-muted">Quantity must not exceed available stock</small>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="ti ti-hash text-primary me-1"></i>Quantity <span class="text-danger">*</span>
                                </label>
                                <input type="number" id="transfer_qty" class="form-control"
                                       step="0.01" min="0.01" required placeholder="0.00">
                                <small class="text-danger d-none" id="transferQtyError">
                                    Exceeds available stock
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="ti ti-notes text-primary me-1"></i>Notes
                                </label>
                                <input type="text" id="transfer_notes" class="form-control"
                                       placeholder="Reason, truck ref, etc.">
                            </div>
                        </div>

                        <div class="alert alert-info small mt-3 mb-0">
                            <i class="ti ti-info-circle me-1"></i>
                            Stock leaves the source branch immediately. The destination branch
                            must <strong>receive</strong> the transfer to complete it.
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="ti ti-x me-1"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-info text-white px-4" id="initiateTransferBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="transferSpinner"></span>
                        <i class="ti ti-arrow-right-left me-1"></i>
                        <span id="transferBtnText">Initiate Transfer</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================ RECEIVE MODAL ============================ -->
<div class="modal fade" id="receiveStockModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="ti ti-package-import me-2"></i>Receive Transfer
                    </h5>
                    <small class="opacity-75">Confirm arrival of transferred stock</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="receiveStockBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-success"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================ REJECT TRANSFER MODAL ============================ -->
<div class="modal fade" id="rejectTransferModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="ti ti-x me-2"></i>Reject Transfer
                    </h5>
                    <small class="opacity-75">Stock will be returned to the source branch</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectTransferForm">
                <div class="modal-body">
                    <input type="hidden" id="rj_transfer_id">

                    <div class="alert alert-warning small">
                        <i class="ti ti-alert-triangle me-1"></i>
                        Rejecting this transfer will <strong>reverse the stock movement</strong> — the quantity
                        moves back to the source branch. This action is logged.
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Transfer</label>
                        <input type="text" id="rj_transfer_no" class="form-control" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Route</label>
                        <input type="text" id="rj_transfer_route" class="form-control" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Reason for rejection <span class="text-danger">*</span>
                        </label>
                        <select id="rj_preset_reason" class="form-select mb-2">
                            <option value="">Choose a common reason (optional)</option>
                            <option value="Wrong product shipped">Wrong product shipped</option>
                            <option value="Wrong quantity">Wrong quantity</option>
                            <option value="Item damaged in transit">Item damaged in transit</option>
                            <option value="Duplicate transfer">Duplicate transfer</option>
                            <option value="Destination not ready">Destination not ready</option>
                            <option value="Other">Other (specify below)</option>
                        </select>
                        <textarea id="rj_reason" class="form-control" rows="3"
                                  placeholder="Describe why this transfer is being rejected…"
                                  required></textarea>
                        <small class="text-muted">This will be visible in the audit log.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="rj_submitBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="rj_spinner"></span>
                        <i class="ti ti-x me-1"></i>
                        <span id="rj_btnText">Reject Transfer</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================ ADD STOCK MODAL ============================ -->
<div class="modal fade" id="addStockModal" tabindex="-1">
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

            <form id="addStockForm" novalidate>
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
                                <select id="addStockWarehouseSelect" name="location_id" class="form-select" required>
                                    <option value="">Loading locations...</option>
                                </select>
                            </div>

                            <div class="col-md-6 position-relative">
                                <label class="form-label">
                                    <i class="ti ti-box text-primary me-1"></i>
                                    Product <span class="text-danger">*</span>
                                </label>
                                <input id="addStockProductSearch" type="text" class="form-control"
                                    placeholder="Search by name or SKU…"
                                    autocomplete="off" required>
                                <input type="hidden" id="addStockProductId" name="product_id">
                                <div id="addStockProductResults" class="list-group position-absolute w-100 shadow"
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
                                <select name="movement_type" id="addStockMovementType" class="form-select" required>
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
                                    name="quantity" id="addStockQuantity" placeholder="0.00" required>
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
                                    name="cost_per_unit" id="addStockCostPerUnit"
                                    placeholder="What you paid per unit">
                                <small class="text-muted">Used for profit calculation</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="ti ti-tag text-success me-1"></i>
                                    Selling Price (this branch)
                                </label>
                                <input type="number" step="0.01" min="0" class="form-control"
                                    name="selling_price" id="addStockSellingPrice"
                                    placeholder="What customers pay here">
                                <small class="text-muted">Leave blank to keep the current branch price</small>
                            </div>

                            <!-- Live preview -->
                            <div class="col-12">
                                <div class="pricing-preview" id="addStockPricingPreview" style="display:none;">
                                    <div class="preview-item">
                                        <span class="preview-label">Qty</span>
                                        <span class="preview-value" id="addStockPvQty">0</span>
                                    </div>
                                    <div class="preview-item">
                                        <span class="preview-label">Total Cost</span>
                                        <span class="preview-value text-warning" id="addStockPvCost">0.00</span>
                                    </div>
                                    <div class="preview-item">
                                        <span class="preview-label">Total Retail</span>
                                        <span class="preview-value text-success" id="addStockPvRetail">0.00</span>
                                    </div>
                                    <div class="preview-item highlight">
                                        <span class="preview-label">Margin / Unit</span>
                                        <span class="preview-value" id="addStockPvMargin">0.00</span>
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
                    <button type="submit" id="addStockSaveBtn" class="btn btn-primary px-4">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="addStockSpinner"></span>
                        <i class="ti ti-check me-1" id="addStockBtnIcon"></i>
                        <span id="addStockBtnText">Submit Stock</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script src="js/stocks/manage-stocks.js"></script>

<script>
// ============================================================
// ADD STOCK MODAL IN MANAGE STOCKS
// ============================================================
(function() {
    let addStockLocationsLoaded = false;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    function loadAddStockLocations() {
        if (addStockLocationsLoaded) return;
        $.getJSON('api/locations/get_locations.php')
            .done(function(res) {
                const $select = $('#addStockWarehouseSelect');
                $select.html('<option value="">Select Branch / Store</option>');
                const locations = res.locations || res.data || [];
                const links = res.links || [];

                if (!locations.length) {
                    $select.html('<option value="">No locations found</option>');
                    return;
                }

                const warehouses = locations.filter(l => l.type === 'warehouse');
                const branches = locations.filter(l => l.type === 'branch');
                const depots = locations.filter(l => l.type === 'depot');

                const warehouseMap = {};
                links.forEach(link => {
                    if (!warehouseMap[link.warehouse_id]) warehouseMap[link.warehouse_id] = [];
                    warehouseMap[link.warehouse_id].push(parseInt(link.branch_id));
                });
                const linkedBranchIds = new Set(Object.values(warehouseMap).flat().map(Number));

                if (warehouses.length > 0) {
                    warehouses.forEach(wh => {
                        $select.append(`<option value="${wh.id}">🏭 ${escapeHtml(wh.name)} (Warehouse)</option>`);
                        const linked = branches.filter(b => (warehouseMap[wh.id] || []).includes(parseInt(b.id)));
                        linked.forEach(b => {
                            $select.append(`<option value="${b.id}">&nbsp;&nbsp;&nbsp;↳ 🏪 ${escapeHtml(b.name)}</option>`);
                        });
                    });
                }

                const unlinked = branches.filter(b => !linkedBranchIds.has(parseInt(b.id)));
                if (unlinked.length > 0) {
                    if (warehouses.length > 0) {
                        $select.append(`<option disabled class="fw-bold text-uppercase text-secondary">Branches</option>`);
                    }
                    unlinked.forEach(b => {
                        $select.append(`<option value="${b.id}">🏪 ${escapeHtml(b.name)}</option>`);
                    });
                }

                if (depots.length > 0) {
                    $select.append(`<option disabled class="fw-bold text-uppercase text-secondary">Depots</option>`);
                    depots.forEach(d => {
                        $select.append(`<option value="${d.id}">📦 ${escapeHtml(d.name)}</option>`);
                    });
                }

                // If currently filtered by a specific location, select it; otherwise select Main Branch
                const activeLoc = (window.manageStocks && window.manageStocks.filters.location_id !== 'all') 
                    ? window.manageStocks.filters.location_id 
                    : null;

                if (activeLoc && $select.find(`option[value="${activeLoc}"]`).length) {
                    $select.val(activeLoc);
                } else {
                    const mainOpt = $select.find('option').filter(function() {
                        return $(this).text().toLowerCase().includes('main');
                    }).first();
                    if (mainOpt.length) {
                        $select.val(mainOpt.val());
                    }
                }

                addStockLocationsLoaded = true;
            });
    }

    // Modal show trigger
    $('#addStockModal').on('show.bs.modal', function() {
        loadAddStockLocations();
    });

    // Reset on hide
    $('#addStockModal').on('hidden.bs.modal', function() {
        $('#addStockForm')[0].reset();
        $('#addStockProductId').val('');
        $('#addStockProductResults').hide().empty();
        $('#addStockPricingPreview').hide();
    });

    // Product search autocomplete
    let searchTimer = null;
    $('#addStockProductSearch').on('keyup', function() {
        clearTimeout(searchTimer);
        const q = $(this).val().trim();
        const $box = $('#addStockProductResults');
        $('#addStockProductId').val('');

        if (q.length < 2) {
            $box.hide().empty();
            return;
        }

        searchTimer = setTimeout(function() {
            $.getJSON('api/product_stocks/search.php?q=' + encodeURIComponent(q))
                .done(function(res) {
                    $box.empty();
                    if (!res.success || !res.data || res.data.length === 0) {
                        $box.hide();
                        return;
                    }
                    res.data.forEach(p => {
                        const label = `${p.sku ? '[' + p.sku + '] ' : ''}${p.name}${p.unit ? ' - ' + p.unit : ''}`;
                        const $item = $(`<button type="button" class="list-group-item list-group-item-action"></button>`)
                            .text(label)
                            .attr('data-id', p.id);

                        $item.on('click', function() {
                            $('#addStockProductSearch').val(label);
                            $('#addStockProductId').val(p.id);

                            if (p.price) $('#addStockSellingPrice').val(p.price);
                            if (p.cost) $('#addStockCostPerUnit').val(p.cost);
                            updateAddStockPricingPreview();

                            $box.hide().empty();
                        });
                        $box.append($item);
                    });
                    $box.show();
                })
                .fail(function() { $box.hide().empty(); });
        }, 300);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#addStockProductResults, #addStockProductSearch').length) {
            $('#addStockProductResults').hide();
        }
    });

    function updateAddStockPricingPreview() {
        const qty = parseFloat($('#addStockQuantity').val()) || 0;
        const cost = parseFloat($('#addStockCostPerUnit').val()) || 0;
        const price = parseFloat($('#addStockSellingPrice').val()) || 0;

        if (qty > 0 && (cost > 0 || price > 0)) {
            $('#addStockPvQty').text(qty.toLocaleString('en-US'));
            $('#addStockPvCost').text((qty * cost).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            $('#addStockPvRetail').text((qty * price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            const margin = price - cost;
            $('#addStockPvMargin').text(margin.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            $('#addStockPricingPreview').show();
        } else {
            $('#addStockPricingPreview').hide();
        }
    }

    $('#addStockQuantity, #addStockCostPerUnit, #addStockSellingPrice').on('input', updateAddStockPricingPreview);

    // Form submit
    $('#addStockForm').on('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);

        if (!fd.get('product_id')) {
            if (typeof showToast === 'function') showToast('Please choose a product from the list.', 'warning');
            else alert('Please choose a product from the list.');
            return;
        }
        if (!fd.get('location_id')) {
            if (typeof showToast === 'function') showToast('Please select a branch/location.', 'warning');
            else alert('Please select a branch/location.');
            return;
        }
        if (!fd.get('quantity') || parseFloat(fd.get('quantity')) <= 0) {
            if (typeof showToast === 'function') showToast('Quantity must be greater than 0.', 'warning');
            else alert('Quantity must be greater than 0.');
            return;
        }

        $('#addStockSaveBtn').prop('disabled', true);
        $('#addStockSpinner').removeClass('d-none');

        $.ajax({
            url: 'api/product_stocks/request.php',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.status === 'pending' || res.status === 'approved') {
                    $('#addStockModal').modal('hide');
                    if (typeof showToast === 'function') {
                        showToast(res.message || 'Stock submitted successfully', 'success');
                    } else {
                        alert(res.message || 'Stock submitted successfully');
                    }
                    if (window.manageStocks) {
                        window.manageStocks.loadStocks();
                    }
                } else {
                    if (typeof showToast === 'function') {
                        showToast(res.message || 'Failed to save stock', 'error');
                    } else {
                        alert(res.message || 'Failed to save stock');
                    }
                }
            },
            error: function(xhr) {
                let msg = 'Server error';
                try {
                    const json = JSON.parse(xhr.responseText);
                    msg = json.message || msg;
                } catch(e) {
                    msg = xhr.status + ' ' + xhr.statusText;
                }
                if (typeof showToast === 'function') showToast(msg, 'error');
                else alert(msg);
            },
            complete: function() {
                $('#addStockSaveBtn').prop('disabled', false);
                $('#addStockSpinner').addClass('d-none');
            }
        });
    });
})();
</script>

<style>
	/* ============ VIEW STOCK MODAL ============ */
	#viewStockModal .vs-hero {
		background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
		color: #fff;
		padding: 24px 28px;
	}
	#viewStockModal .vs-hero .vs-product {
		font-size: 1.35rem;
		font-weight: 700;
		margin-bottom: 4px;
	}
	#viewStockModal .vs-hero .vs-meta {
		font-size: 0.85rem;
		opacity: 0.85;
	}

	#viewStockModal .vs-section {
		padding: 20px 28px;
		border-bottom: 1px solid #eef1f5;
	}
	#viewStockModal .vs-section:last-child { border-bottom: none; }
	#viewStockModal .vs-section-title {
		font-size: 0.78rem;
		font-weight: 700;
		letter-spacing: 0.05em;
		text-transform: uppercase;
		color: #6c757d;
		margin-bottom: 12px;
	}

	/* Stat cards */
	.vs-stat-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
		gap: 12px;
	}
	.vs-stat {
		background: #f8f9fa;
		border: 1px solid #eef1f5;
		border-radius: 10px;
		padding: 14px 16px;
		display: flex;
		flex-direction: column;
		transition: transform 0.15s ease, box-shadow 0.15s ease;
	}
	.vs-stat:hover {
		transform: translateY(-2px);
		box-shadow: 0 4px 12px rgba(0,0,0,0.06);
	}
	.vs-stat .vs-stat-label {
		font-size: 0.72rem;
		color: #6c757d;
		text-transform: uppercase;
		letter-spacing: 0.04em;
		margin-bottom: 4px;
	}
	.vs-stat .vs-stat-value {
		font-size: 1.15rem;
		font-weight: 700;
		color: #1a1d21;
	}
	.vs-stat.success .vs-stat-value { color: #198754; }
	.vs-stat.danger  .vs-stat-value { color: #dc3545; }
	.vs-stat.warning .vs-stat-value { color: #d97706; }
	.vs-stat.primary .vs-stat-value { color: #0d6efd; }
	.vs-stat .vs-stat-sub {
		font-size: 0.72rem;
		color: #6c757d;
		margin-top: 2px;
	}

	/* Breakdown bar */
	.vs-breakdown {
		display: flex;
		height: 36px;
		border-radius: 8px;
		overflow: hidden;
		border: 1px solid #eef1f5;
	}
	.vs-breakdown-segment {
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 0.78rem;
		font-weight: 600;
		color: #fff;
		white-space: nowrap;
		padding: 0 8px;
		transition: filter 0.15s ease;
	}
	.vs-breakdown-segment:hover { filter: brightness(0.92); }
	.vs-breakdown-segment.opening { background: #6c757d; }
	.vs-breakdown-segment.in      { background: #198754; }
	.vs-breakdown-segment.out     { background: #dc3545; }
	.vs-breakdown-segment.current { background: #0d6efd; }

	/* Profit badge */
	.vs-profit-badge {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		padding: 8px 14px;
		border-radius: 20px;
		font-size: 0.85rem;
		font-weight: 600;
	}
	.vs-profit-badge.positive { background: #d1e7dd; color: #0f5132; }
	.vs-profit-badge.negative { background: #f8d7da; color: #842029; }
	.vs-profit-badge.neutral  { background: #e2e3e5; color: #41464b; }

	/* Updated by footer */
	.vs-footer-meta {
		display: flex;
		flex-wrap: wrap;
		gap: 20px;
		font-size: 0.85rem;
		color: #6c757d;
	}
	.vs-footer-meta i { margin-right: 6px; }

	@media (max-width: 576px) {
		#viewStockModal .vs-hero { padding: 18px; }
		#viewStockModal .vs-section { padding: 16px 18px; }
		.vs-stat-grid { grid-template-columns: repeat(2, 1fr); }
	}

	/* ============ TRANSFER MODAL ============ */
	#transferStockModal .modal-section {
		padding: 20px 24px;
		border-bottom: 1px solid #eef1f5;
	}
	#transferStockModal .modal-section-header {
		display: flex;
		align-items: center;
		gap: 12px;
		margin-bottom: 16px;
	}
	#transferStockModal .step-number {
		width: 28px; height: 28px;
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
	.transfer-avail {
		display: grid;
		grid-template-columns: repeat(3, 1fr);
		gap: 10px;
		padding: 12px;
		background: #f8f9fa;
		border: 1px dashed #ced4da;
		border-radius: 8px;
	}
	.transfer-avail .avail-item {
		display: flex;
		flex-direction: column;
		align-items: center;
		padding: 8px;
		background: #fff;
		border-radius: 6px;
		border: 1px solid #eef1f5;
	}
	.transfer-avail .avail-label {
		font-size: 0.7rem;
		color: #6c757d;
		text-transform: uppercase;
		letter-spacing: 0.03em;
	}
	.transfer-avail .avail-value {
		font-size: 1rem;
		font-weight: 700;
	}

	/* Pending transfers card list */
	.pending-transfer-card {
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 14px 16px;
		border: 1px solid #eef1f5;
		border-radius: 10px;
		margin-bottom: 10px;
		background: #fff;
		transition: box-shadow 0.15s ease;
	}
	.pending-transfer-card:hover {
		box-shadow: 0 4px 12px rgba(0,0,0,0.06);
	}

	/* ============ AUTOCOMPLETE COMBOBOX ============ */
	.combo-wrap { position: relative; }

	.combo-results {
		position: absolute;
		top: 100%;
		left: 0;
		right: 0;
		background: #fff;
		border: 1px solid #ced4da;
		border-radius: 8px;
		box-shadow: 0 8px 20px rgba(0,0,0,0.1);
		max-height: 280px;
		overflow-y: auto;
		z-index: 1060;
		margin-top: 4px;
	}

	.combo-item {
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 10px 14px;
		cursor: pointer;
		border-bottom: 1px solid #f1f3f5;
		transition: background 0.1s ease;
	}
	.combo-item:last-child { border-bottom: none; }
	.combo-item:hover,
	.combo-item.active {
		background: #e7f1ff;
	}
	.combo-item .combo-main {
		flex: 1;
		min-width: 0;
	}
	.combo-item .combo-title {
		font-weight: 600;
		font-size: 0.9rem;
		color: #1a1d21;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.combo-item .combo-sub {
		font-size: 0.75rem;
		color: #6c757d;
		margin-top: 2px;
	}
	.combo-item .combo-meta {
		flex-shrink: 0;
		font-size: 0.75rem;
		color: #495057;
		text-align: right;
		margin-left: 12px;
	}
	.combo-item .combo-meta .stock-pill {
		display: inline-block;
		padding: 2px 8px;
		border-radius: 10px;
		font-weight: 600;
		font-size: 0.72rem;
	}
	.combo-item .combo-meta .stock-pill.ok  { background: #d1e7dd; color: #0f5132; }
	.combo-item .combo-meta .stock-pill.low { background: #fff3cd; color: #664d03; }
	.combo-item .combo-meta .stock-pill.out { background: #f8d7da; color: #842029; }

	.combo-empty {
		padding: 18px;
		text-align: center;
		color: #6c757d;
		font-size: 0.85rem;
	}
	.combo-loading {
		padding: 14px;
		text-align: center;
		color: #6c757d;
		font-size: 0.85rem;
	}
	.combo-loading .spinner-border-sm { width: 0.9rem; height: 0.9rem; }

	/* Highlight selected input */
	.combo-wrap input.has-selection {
		background: #f0fdf4;
		border-color: #198754;
		font-weight: 600;
	}

	/* Receive badge pulse */
	#receiveBadge {
		animation: pulseBadge 2s ease-in-out infinite;
	}
	@keyframes pulseBadge {
		0%, 100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
		50%      { box-shadow: 0 0 0 8px rgba(220, 53, 69, 0); }
	}

	.pending-transfer-card .btn {
		min-width: 90px;
	}
	.pending-transfer-card .btn-sm {
		padding: 6px 10px;
		font-size: 0.8rem;
	}

	/* Add Stock Modal */
	#addStockModal .modal-body {
		padding: 0;
		max-height: 70vh;
		overflow-y: auto;
	}
	#addStockModal .modal-section {
		padding: 20px 24px;
		border-bottom: 1px solid #e9ecef;
	}
	#addStockModal .modal-section-header {
		display: flex;
		align-items: center;
		gap: 12px;
		margin-bottom: 16px;
	}
	#addStockModal .step-number {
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
	#addStockModal .pricing-preview {
		display: grid;
		grid-template-columns: repeat(4, 1fr);
		gap: 12px;
		padding: 14px;
		background: #f8f9fa;
		border: 1px dashed #ced4da;
		border-radius: 8px;
		margin-top: 4px;
	}
	#addStockModal .pricing-preview .preview-item {
		display: flex;
		flex-direction: column;
		align-items: center;
		padding: 6px;
		border-radius: 6px;
		background: #fff;
		border: 1px solid #e9ecef;
	}
	#addStockModal .pricing-preview .preview-item.highlight {
		background: #e7f1ff;
		border-color: #b6d4fe;
	}
	#addStockModal .pricing-preview .preview-label {
		font-size: 0.72rem;
		color: #6c757d;
		text-transform: uppercase;
		letter-spacing: 0.03em;
		margin-bottom: 2px;
	}
	#addStockModal .pricing-preview .preview-value {
		font-size: 1rem;
		font-weight: 700;
	}
	#addStockModal .form-label {
		font-weight: 600;
		font-size: 0.88rem;
		margin-bottom: 4px;
	}
	#addStockModal .form-control,
	#addStockModal .form-select {
		border-radius: 8px;
	}
	@media (max-width: 576px) {
		#addStockModal .pricing-preview { grid-template-columns: repeat(2, 1fr); }
	}
</style>