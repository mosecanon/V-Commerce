<?php
include_once 'inc/navigation.php';
?>

			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4>Sales Report</h4>
								<h6>Manage your Sales report</h6>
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
					<div class="row" id="salesSummary">
                        <div class="col-xl-3 col-sm-6 col-12 d-flex">
                            <div class="card border border-success sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-success text-white">
                                        <i class="ti ti-align-box-bottom-left-filled fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Amount</p>
                                        <div>
                                            <h3 id="totalAmount"><?= htmlspecialchars($_SESSION['currency_symbol'] ?? 'KSh') ?> 0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-sm-6 col-12 d-flex">
                            <div class="card border border-info sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-info text-white">
                                        <i class="ti ti-align-box-bottom-left-filled fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Paid</p>
                                        <div>
                                            <h3 id="totalPaid"><?= htmlspecialchars($_SESSION['currency_symbol'] ?? 'KSh') ?> 0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-sm-6 col-12 d-flex">
                            <div class="card border border-orange sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-orange text-white">
                                        <i class="ti ti-moneybag fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Unpaid</p>
                                        <div>
                                            <h3 id="totalUnpaid"><?= htmlspecialchars($_SESSION['currency_symbol'] ?? 'KSh') ?> 0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-sm-6 col-12 d-flex">
                            <div class="card border border-danger sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-danger text-white">
                                        <i class="ti ti-alert-circle-filled fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Overdue</p>
                                        <div>
                                            <h3 id="overdueAmount"><?= htmlspecialchars($_SESSION['currency_symbol'] ?? 'KSh') ?> 0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div id="salesSummaryLoading" class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading sales summary...</span>
                                    </div>
                                    <p class="mt-2 mb-0">Loading sales data...</p>
                                </div>
                            </div>
                        </div>
                    </div>
					<div class="card">
                        <div class="card-body pb-1">
                            <form id="salesReportForm">
                                <div class="row align-items-end">
                                    <div class="col-lg-10">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label class="form-label">Date Range</label>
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
                                                    <select class="form-select" id="locationFilter">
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
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label class="form-label">Results Limit</label>
                                                    <select class="form-select" id="limitFilter">
                                                        <option value="100">Top 100</option>
                                                        <option value="500">Top 500</option>
                                                        <option value="1000">Top 1000</option>
                                                        <option value="0">All Results</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="mb-3">
                                            <button type="submit" class="btn btn-primary w-100" id="generateReportBtn">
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
                    <div class="row mb-4" id="reportSummary" style="display: none;">
                        <div class="col-xl-4 col-sm-6 col-12 d-flex">
                            <div class="card border border-primary sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-primary text-white">
                                        <i class="ti ti-package fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Products Sold</p>
                                        <div>
                                            <h3 id="totalProductsCount">0</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-sm-6 col-12 d-flex">
                            <div class="card border border-success sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-success text-white">
                                        <i class="ti ti-shopping-cart fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Quantity Sold</p>
                                        <div>
                                            <h3 id="totalSoldQty">0</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-sm-6 col-12 d-flex">
                            <div class="card border border-info sale-widget flex-fill">
                                <div class="card-body d-flex align-items-center">
                                    <span class="sale-icon bg-info text-white">
                                        <i class="ti ti-currency-dollar fs-24"></i>
                                    </span>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-1">Total Sales Amount</p>
                                        <div>
                                            <h3 id="totalSoldAmount">$0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card no-search">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                            <div>
                                <h4>Sales Report</h4>
                            </div>
                            <ul class="table-top-head">
                                <li class="me-2">
                                    <a href="javascript:void(0);" onclick="exportReport('pdf')" data-bs-toggle="tooltip" data-bs-placement="top" title="PDF">
                                        <img src="assets/img/icons/pdf.svg" alt="pdf">
                                    </a>
                                </li>
                                <li class="me-2">
                                    <a href="javascript:void(0);" onclick="exportReport('excel')" data-bs-toggle="tooltip" data-bs-placement="top" title="Excel">
                                        <img src="assets/img/icons/excel.svg" alt="excel">
                                    </a>
                                </li>
                                <li>
                                    <a href="javascript:void(0);" onclick="printReport()" data-bs-toggle="tooltip" data-bs-placement="top" title="Print">
                                        <i class="ti ti-printer"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table" id="salesReportTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>SKU</th>
                                            <th>Product Name</th>
                                            <th>Brand</th>
                                            <th>Category</th>
                                            <th>Sold Qty</th>
                                            <th>Sold Amount</th>
                                            <th>Instock Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody id="salesReportBody">
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="spinner-border" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <p class="mt-2 mb-0">Loading sales report...</p>
                                            </td>
                                        </tr>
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
<?php
include_once 'inc/footer.php';
?>
<style>
    .table-top-head {
    display: flex;
    align-items: center;
    margin: 0;
    padding: 0;
    list-style: none;
}

.table-top-head li a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    text-decoration: none;
}

.table-top-head li a:hover {
    background: #007bff;
    border-color: #007bff;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
}

.table-top-head li a:hover img {
    filter: brightness(0) invert(1);
}

.table-top-head li a:hover i {
    color: white !important;
}

.table-top-head img {
    width: 20px;
    height: 20px;
    transition: all 0.3s ease;
}

/* Loading states */
.spinner-border-sm {
    width: 1rem;
    height: 1rem;
}

/* Print styles */
@media print {
    .no-print,
    .table-top-head,
    .card-header .btn,
    #salesReportForm {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>
<script src="js/reports/sales-reports.js"></script>
<script src="js/reports/export_sales_report.js"></script>