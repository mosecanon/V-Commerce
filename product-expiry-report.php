<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;
?>

			<div class="page-wrapper">
				<div class="content">
					<div class="mb-4">
						<ul class="nav nav-pills">
							<li class="nav-item">
								<a class="nav-link active" href="<?= url('product-report') ?>">Product Report</a>
							</li>
							<li class="nav-item">
							  	<a class="nav-link" href="<?= url('product-expiry-report') ?>">Product Expiry Report</a>
							</li>
							<li class="nav-item">
							  	<a class="nav-link" href="<?= url('product-quantity-alert') ?>">Product Quantity Alert</a>
							</li>
						</ul>
					</div>
					<div>
						<div class="page-header">
							<div class="add-item d-flex">
								<div class="page-title">
									<h4>Product Expiry Report</h4>
									<h6>View Reports of Products</h6>
								</div>
							</div>
							<ul class="table-top-head">
								<li class="me-2">
									<a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
								</li>
								<li>
									<a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
								</li>
							</ul>
						</div>
						<div class="card">
                            <div class="card-body pb-1">
                                <form id="productExpiryReportForm">
                                    <div class="row align-items-end">
                                        <div class="col-lg-10">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="mb-3">
                                                        <label class="form-label">Expiry Date Range</label>
                                                        <div class="input-icon-start position-relative">
                                                            <input type="text" class="form-control date-range bookingrange" id="expiryDateRange" placeholder="dd/mm/yyyy - dd/mm/yyyy">
                                                            <span class="input-icon-left">
                                                                <i class="ti ti-calendar"></i>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-9">
                                                    <div class="row">
                                                        <div class="col-lg-2 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Expiry Status</label>
                                                                <select class="form-select" id="expiryStatusFilter">
                                                                    <option value="all">All Status</option>
                                                                    <option value="expired">Expired</option>
                                                                    <option value="expiring_soon">Expiring Soon (30 days)</option>
                                                                    <option value="future">Future</option>
                                                                    <option value="no_expiry">No Expiry Date</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-2 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Store</label>
                                                                <select class="form-select" id="storeFilter">
                                                                    <option value="all">All Stores</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-2 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Category</label>
                                                                <select class="form-select" id="categoryFilter">
                                                                    <option value="all">All Categories</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Brand</label>
                                                                <select class="form-select" id="brandFilter">
                                                                    <option value="all">All Brands</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Product</label>
                                                                <select class="form-select" id="productFilter">
                                                                    <option value="all">All Products</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-2">
                                            <div class="mb-3">
                                                <button class="btn btn-primary w-100" type="submit">Generate Report</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Summary Cards -->
                        <div class="row g-3 mb-4">
                            <div class="col-xl col-md-4 col-sm-6 d-flex">
                                <div class="card flex-fill border-0 shadow-sm" style="border-left: 4px solid #EF4444 !important; background: linear-gradient(135deg, rgba(239, 68, 68, 0.08) 0%, #ffffff 100%); border-radius: 10px;">
                                    <div class="card-body p-3">
                                        <div class="dash-widget-header d-flex align-items-center justify-content-between">
                                            <span class="dash-widget-icon d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #EF4444; color: #fff;">
                                                <i class="ti ti-alert-triangle fs-20"></i>
                                            </span>
                                            <div class="dash-count text-end">
                                                <div class="dash-title fw-bold text-uppercase fs-12" id="expiredCount" style="color: #DC2626;">Expired</div>
                                                <div class="dash-counts">
                                                    <p class="mb-0 fw-bold fs-22" style="color: #DC2626;">0</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl col-md-4 col-sm-6 d-flex">
                                <div class="card flex-fill border-0 shadow-sm" style="border-left: 4px solid #FE9F43 !important; background: linear-gradient(135deg, rgba(254, 159, 67, 0.12) 0%, #ffffff 100%); border-radius: 10px;">
                                    <div class="card-body p-3">
                                        <div class="dash-widget-header d-flex align-items-center justify-content-between">
                                            <span class="dash-widget-icon d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #FE9F43; color: #fff;">
                                                <i class="ti ti-clock fs-20"></i>
                                            </span>
                                            <div class="dash-count text-end">
                                                <div class="dash-title fw-bold text-uppercase fs-12" id="expiringSoonCount" style="color: #D97706;">Expiring Soon</div>
                                                <div class="dash-counts">
                                                    <p class="mb-0 fw-bold fs-22" style="color: #D97706;">0</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl col-md-4 col-sm-6 d-flex">
                                <div class="card flex-fill border-0 shadow-sm" style="border-left: 4px solid #10B981 !important; background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, #ffffff 100%); border-radius: 10px;">
                                    <div class="card-body p-3">
                                        <div class="dash-widget-header d-flex align-items-center justify-content-between">
                                            <span class="dash-widget-icon d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #10B981; color: #fff;">
                                                <i class="ti ti-calendar-time fs-20"></i>
                                            </span>
                                            <div class="dash-count text-end">
                                                <div class="dash-title fw-bold text-uppercase fs-12" id="futureCount" style="color: #059669;">Future</div>
                                                <div class="dash-counts">
                                                    <p class="mb-0 fw-bold fs-22" style="color: #059669;">0</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl col-md-6 col-sm-6 d-flex">
                                <div class="card flex-fill border-0 shadow-sm" style="border-left: 4px solid #176FB8 !important; background: linear-gradient(135deg, rgba(23, 111, 184, 0.08) 0%, #ffffff 100%); border-radius: 10px;">
                                    <div class="card-body p-3">
                                        <div class="dash-widget-header d-flex align-items-center justify-content-between">
                                            <span class="dash-widget-icon d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #176FB8; color: #fff;">
                                                <i class="ti ti-package fs-20"></i>
                                            </span>
                                            <div class="dash-count text-end">
                                                <div class="dash-title fw-bold text-uppercase fs-12" id="totalStockCount" style="color: #176FB8;">Total Stock</div>
                                                <div class="dash-counts">
                                                    <p class="mb-0 fw-bold fs-22" style="color: #176FB8;">0</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl col-md-6 col-sm-6 d-flex">
                                <div class="card flex-fill border-0 shadow-sm" style="border-left: 4px solid #8B5CF6 !important; background: linear-gradient(135deg, rgba(139, 92, 246, 0.08) 0%, #ffffff 100%); border-radius: 10px;">
                                    <div class="card-body p-3">
                                        <div class="dash-widget-header d-flex align-items-center justify-content-between">
                                            <span class="dash-widget-icon d-flex align-items-center justify-content-center rounded-circle" style="width: 44px; height: 44px; background: #8B5CF6; color: #fff;">
                                                <i class="ti ti-calendar-off fs-20"></i>
                                            </span>
                                            <div class="dash-count text-end">
                                                <div class="dash-title fw-bold text-uppercase fs-12" id="noExpiryCount" style="color: #7C3AED;">No Expiry Date</div>
                                                <div class="dash-counts">
                                                    <p class="mb-0 fw-bold fs-22" style="color: #7C3AED;">0</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card no-search">
                            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                                <div>
                                    <h4>Product Expiry Report</h4>
                                </div>
                                <ul class="table-top-head">
                                    <li class="me-2">
                                        <a href="javascript:void(0);" onclick="exportExpiryReport('pdf')" data-bs-toggle="tooltip" data-bs-placement="top" title="PDF">
                                            <img src="assets/img/icons/pdf.svg" alt="pdf">
                                        </a>
                                    </li>
                                    <li class="me-2">
                                        <a href="javascript:void(0);" onclick="exportExpiryReport('excel')" data-bs-toggle="tooltip" data-bs-placement="top" title="Excel">
                                            <img src="assets/img/icons/excel.svg" alt="excel">
                                        </a>
                                    </li>
                                    <li>
                                        <a href="javascript:void(0);" onclick="printExpiryReport()" data-bs-toggle="tooltip" data-bs-placement="top" title="Print">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table" id="productExpiryReportTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>SKU</th>
                                                <th>Product Name</th>
                                                <th>Category</th>
                                                <th>Brand</th>
                                                <th>Location</th>
                                                <th>Stock</th>
                                                <th>Manufactured Date</th>
                                                <th>Expiry Date</th>
                                                <th>Days Until Expiry</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="10" class="text-center py-4">
                                                    <div class="spinner-border" role="status">
                                                        <span class="visually-hidden">Loading...</span>
                                                    </div>
                                                    <p class="mt-2 mb-0">Loading expiry report...</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Pagination -->
                                <div class="card-footer" id="expiryReportPagination" style="display: none;"></div>
                            </div>
                        </div>
						<!-- /product list -->
					</div>
				</div>
				<?php
                include_once 'inc/small-footer.php';
                ?>
			</div>
        </div>
		<!-- /Main Wrapper -->
<?php
include_once 'inc/footer.php';
?>

<script src="js/reports/product_expiry_report.js"></script>