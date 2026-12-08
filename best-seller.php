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
								<h4>Bestseller Products Report</h4>
								<h6>View Reports of Best Selling Products</h6>
							</div>
						</div>
						<ul class="table-top-head">
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
							</li>
							<li class="me-2">
								<a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
							</li>
						</ul>
					</div>
					<div class="card">
                        <div class="card-body pb-1">
                            <form id="bestSellersForm">
                                <div class="row align-items-end">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Choose Date</label>
                                            <div class="input-icon-start position-relative">
                                                <input type="text" class="form-control date-range bookingrange" id="dateRange" placeholder="dd/mm/yyyy - dd/mm/yyyy">
                                                <span class="input-icon-left">
                                                    <i class="ti ti-calendar"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Store</label>
                                            <select class="form-select" id="storeFilter">
                                                <option value="all">Loading stores...</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Products</label>
                                            <select class="form-select" id="productFilter">
                                                <option value="all">Loading products...</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-3">
                                        <div class="mb-3">
                                            <button class="btn btn-primary w-100" type="submit" id="generateReportBtn">
                                                <span class="btn-text">Generate Report</span>
                                                <div class="spinner-border spinner-border-sm d-none" role="status" id="generateSpinner">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Summary Cards -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-md bg-primary text-white rounded-circle">
                                            <i class="ti ti-shopping-cart"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h4 class="mb-0" id="totalSoldQty">0</h4>
                                            <p class="text-muted mb-0">Total Sold Qty</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-md bg-success text-white rounded-circle">
                                            <i class="ti ti-cash"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h4 class="mb-0" id="totalSoldAmount"><?= htmlspecialchars($_SESSION['currency_symbol'] ?? 'KSh') ?> 0.00</h4>
                                            <p class="text-muted mb-0">Total Revenue</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-md bg-info text-white rounded-circle">
                                            <i class="ti ti-package"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h4 class="mb-0" id="totalProducts">0</h4>
                                            <p class="text-muted mb-0">Products Sold</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Best Sellers Table -->
                    <div class="card no-search">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                            <div>
                                <h4>Best Sellers</h4>
                            </div>
                            <ul class="table-top-head">
                                <li class="me-2">
                                    <a href="javascript:void(0);" onclick="exportBestSellers('pdf')" data-bs-toggle="tooltip" data-bs-placement="top" title="PDF">
                                        <img src="assets/img/icons/pdf.svg" alt="pdf">
                                    </a>
                                </li>
                                <li class="me-2">
                                    <a href="javascript:void(0);" onclick="exportBestSellers('excel')" data-bs-toggle="tooltip" data-bs-placement="top" title="Excel">
                                        <img src="assets/img/icons/excel.svg" alt="excel">
                                    </a>
                                </li>
                                <li>
                                    <a href="javascript:void(0);" onclick="printBestSellers()" data-bs-toggle="tooltip" data-bs-placement="top" title="Print">
                                        <i class="ti ti-printer"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <!-- CHANGE the ID to something DataTables won't recognize -->
                                <table class="table best-sellers-table" id="bestSellersReportTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>SKU</th>
                                            <th>Product Name</th>
                                            <th>Brand</th>
                                            <th>Category</th>
                                            <th class="text-end">Sold Qty</th>
                                            <th class="text-end">Sold Amount</th>
                                            <th class="text-end">Instock Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="spinner-border" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <p class="mt-2 mb-0">Loading best sellers...</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="card-footer" id="paginationContainer" style="display: none;">
                                <!-- Pagination will be inserted here by JavaScript -->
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
		  
<?php
include_once 'inc/footer.php';
?>
<script src="js/reports/best-sellers.js"></script>