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
									<h4>Product Report</h4>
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
                                <form id="productReportForm">
                                    <div class="row align-items-end">
                                        <div class="col-lg-10">
                                            <div class="row">
                                                <div class="col-lg-9">
                                                    <div class="row">
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Store</label>
                                                                <select class="form-select" id="storeFilter">
                                                                    <option value="all">Loading stores...</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Category</label>
                                                                <select class="form-select" id="categoryFilter">
                                                                    <option value="all">Loading categories...</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Brand</label>
                                                                <select class="form-select" id="brandFilter">
                                                                    <option value="all">Loading brands...</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 col-md-4 col-sm-6">
                                                            <div class="mb-3">
                                                                <label class="form-label">Product</label>
                                                                <select class="form-select" id="productFilter">
                                                                    <option value="all">Loading products...</option>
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

                        <div class="card no-search">
                            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                                <div>
                                    <h4>Product Report</h4>
                                </div>
                                <ul class="table-top-head">
                                    <li class="me-2">
                                        <a href="javascript:void(0);" onclick="exportProductReport('pdf')" data-bs-toggle="tooltip" data-bs-placement="top" title="PDF">
                                            <img src="assets/img/icons/pdf.svg" alt="pdf">
                                        </a>
                                    </li>
                                    <li class="me-2">
                                        <a href="javascript:void(0);" onclick="exportProductReport('excel')" data-bs-toggle="tooltip" data-bs-placement="top" title="Excel">
                                            <img src="assets/img/icons/excel.svg" alt="excel">
                                        </a>
                                    </li>
                                    <li>
                                        <a href="javascript:void(0);" onclick="printProductReport()" data-bs-toggle="tooltip" data-bs-placement="top" title="Print">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table" id="productReportTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>SKU</th>
                                                <th>Product Name</th>
                                                <th>Category</th>
                                                <th>Brand</th>
                                                <th>Qty</th>
                                                <th>Price</th>
                                                <th>Total Ordered</th>
                                                <th>Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <div class="spinner-border" role="status">
                                                        <span class="visually-hidden">Loading...</span>
                                                    </div>
                                                    <p class="mt-2 mb-0">Loading product report...</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Pagination -->
                                <div class="card-footer" id="productReportPagination" style="display: none;"></div>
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

<script src="js/reports/product_report.js"></script>