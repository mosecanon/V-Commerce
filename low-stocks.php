<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;
?>

<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title me-auto">
                <h4 class="fw-bold">Low Stock Alerts</h4>
                <h6>Products below their reorder level, per branch</h6>
            </div>
        </div>

        <!-- Summary strip -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                             style="width:48px;height:48px;background:rgba(220,53,69,0.1);">
                            <i class="ti ti-alert-octagon fs-4 text-danger"></i>
                        </div>
                        <div>
                            <div class="text-muted small text-uppercase fw-bold">Out of Stock</div>
                            <div class="fs-4 fw-bold" id="summaryOut">—</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                             style="width:48px;height:48px;background:rgba(255,193,7,0.1);">
                            <i class="ti ti-alert-triangle fs-4 text-warning"></i>
                        </div>
                        <div>
                            <div class="text-muted small text-uppercase fw-bold">Low Stock</div>
                            <div class="fs-4 fw-bold" id="summaryLow">—</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                             style="width:48px;height:48px;background:rgba(23,111,184,0.1);">
                            <i class="ti ti-list fs-4 text-primary"></i>
                        </div>
                        <div>
                            <div class="text-muted small text-uppercase fw-bold">Total Alerts</div>
                            <div class="fs-4 fw-bold" id="summaryTotal">—</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <!-- Search -->
                <div class="search-set" style="max-width:320px;width:100%;">
                    <div class="search-input position-relative">
                        <input type="text" placeholder="Search products or SKU…"
                               class="form-control stock-search ps-4">
                        <span class="position-absolute start-0 top-0 h-100 d-flex align-items-center ps-2 text-muted">
                            <i class="ti ti-search"></i>
                        </span>
                    </div>
                </div>

                <!-- Filters -->
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="dropdown location-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-map-pin me-1"></i> All Locations
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2" style="min-width:240px;">
                            <li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Locations</a></li>
                        </ul>
                    </div>

                    <div class="dropdown type-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-category me-1"></i> All Types
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item active" data-type="">All Types</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-type="warehouse">
                                <span class="badge bg-primary me-2">●</span> Warehouse</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-type="branch">
                                <span class="badge bg-success me-2">●</span> Branch</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-type="depot">
                                <span class="badge bg-warning me-2">●</span> Depot</a></li>
                        </ul>
                    </div>

                    <div class="dropdown category-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-tag me-1"></i> Category
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2" style="min-width:220px;">
                            <li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Categories</a></li>
                        </ul>
                    </div>

                    <div class="dropdown status-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-stack me-1"></i> Status
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item active" data-status="">All</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-status="out">
                                <span class="badge bg-danger me-2">●</span> Out of Stock</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-status="low">
                                <span class="badge bg-warning text-dark me-2">●</span> Low Stock</a></li>
                        </ul>
                    </div>

                    <div class="dropdown sort-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <i class="ti ti-arrows-sort me-1"></i> Sort
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a href="javascript:void(0);" class="dropdown-item active" data-sort="current_stock|ASC">Lowest Stock First</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-sort="current_stock|DESC">Highest Stock First</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-sort="product_name|ASC">Product A → Z</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-sort="location_name|ASC">Location A → Z</a></li>
                            <li><a href="javascript:void(0);" class="dropdown-item" data-sort="last_updated|DESC">Recently Updated</a></li>
                        </ul>
                    </div>

                    <button class="btn btn-outline-danger btn-md clear-filters">
                        <i class="ti ti-x me-1"></i> Clear
                    </button>

                    <button class="btn btn-success btn-md export-excel-btn">
                        <i class="ti ti-file-spreadsheet me-1"></i> Export
                    </button>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="alertsTable">
                        <thead class="thead-light">
                            <tr>
                                <th width="50">
                                    <label class="checkboxs">
                                        <input type="checkbox" id="select-all">
                                        <span class="checkmarks"></span>
                                    </label>
                                </th>
                                <th>Location</th>
                                <th>Type</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th class="text-end">Current</th>
                                <th class="text-end">Reorder</th>
                                <th class="text-end">Gap</th>
                                <th class="text-end">Price</th>
                                <th>Status</th>
                                <th class="text-end" width="140">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="alertsBody">
                            <tr class="loading-row">
                                <td colspan="11" class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status"></div>
                                    <p class="mt-2 text-muted">Loading low stock items…</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
                    <div class="text-muted small" id="alertsPaginationInfo">—</div>
                    <div class="d-flex align-items-center gap-3">
                        <nav aria-label="Page navigation">
                            <ul class="pagination pagination-sm mb-0" id="alertsPagination"></ul>
                        </nav>
                        <select class="form-select form-select-sm" id="alertsPageSize" style="width:auto;">
                            <option value="25">25 / page</option>
                            <option value="50" selected>50 / page</option>
                            <option value="100">100 / page</option>
                            <option value="200">200 / page</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <style>
            .stock-critical { background-color: rgba(220,53,69,0.04) !important; }
            .stock-warning  { background-color: rgba(255,193,7,0.04) !important; }
            .loading-row td { border: none !important; }
            .search-input .form-control { padding-left: 36px; height: 42px; }
            .btn-white { background: #fff; border: 1px solid #E2E8F0; }
            .btn-white:hover { background: #F8FAFC; }
            .checkboxs { display: inline-block; position: relative; }
            .checkboxs input { position: absolute; opacity: 0; }
            .checkmarks {
                display: inline-block; width: 18px; height: 18px;
                background: #fff; border: 2px solid #CBD5E1; border-radius: 4px;
                transition: all .15s ease; cursor: pointer;
            }
            .checkboxs input:checked ~ .checkmarks { background: #176FB8; border-color: #176FB8; }
            .checkboxs input:checked ~ .checkmarks:after {
                content: ''; position: absolute; left: 6px; top: 2px;
                width: 5px; height: 10px;
                border: solid white; border-width: 0 2px 2px 0;
                transform: rotate(45deg);
            }
        </style>
    </div>
    <?php include_once 'inc/small-footer.php'; ?>
</div>

<?php include_once 'inc/footer.php'; ?>
<script src="js/stocks/stock-alerts.js"></script>