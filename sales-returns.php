<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
if (!hasPermission('read_sales') && !hasPermission('all_sales')) {
    requirePermission('read_sales');
}
include_once 'inc/navigation.php';
?>

				<div class="page-wrapper">
					<div class="content">
						<div class="page-header">
							<div class="add-item d-flex">
								<div class="page-title">
									<h4>Sales Return</h4>
									<h6>Manage your returns</h6>
								</div>
							</div>
							<?php if (hasPermission('create_sales') || hasPermission('all_sales')): ?>
							<div class="page-btn">
								<a href="javascript:void(0);" class="btn btn-primary"  data-bs-toggle="modal" data-bs-target="#add-sales-new"><i class="ti ti-circle-plus me-1"></i>Add Sales Return</a>
							</div>
							<?php endif; ?>
						</div>

						<div class="card">
							<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
								<div class="search-set flex-fill me-3">
									<div class="search-input position-relative">
										<input type="text" 
											class="form-control border-0 shadow-none ps-5" 
											placeholder="Search returns, products, customers..."
											id="searchReturns">
										<span class="btn-searchset position-absolute start-0 top-2">
											<i class="ti ti-search fs-14"></i>
										</span>
										<button type="button" 
												class="btn-close position-absolute end-0 top-50 translate-middle-y me-2 clear-search d-none" 
												aria-label="Clear"></button>
									</div>
								</div>
								
								<!-- Active Filters Badges -->
								<div id="activeFilters" class="d-none flex-fill mb-2 mb-xl-0">
									<div class="d-flex flex-wrap align-items-center">
										<small class="text-muted me-2">Active filters:</small>
										<div id="filterTags" class="d-flex flex-wrap"></div>
										<button class="btn btn-link btn-sm text-danger ms-2" id="clearAllFilters">
											<i class="ti ti-x me-1"></i>Clear all
										</button>
									</div>
								</div>
								
								<div class="d-flex table-dropdown right-content align-items-center flex-wrap row-gap-3">
									<!-- Customer Filter -->
									<div class="dropdown me-2">
										<a href="javascript:void(0);" 
										class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
										data-bs-toggle="dropdown"
										id="customerFilterBtn">
											<i class="ti ti-users me-1"></i>
											Customer
											<span class="badge bg-primary rounded-circle position-absolute top-0 end-0 translate-middle d-none" 
												id="customerFilterBadge" style="width: 6px; height: 6px;"></span>
										</a>
										<ul class="dropdown-menu dropdown-menu-end p-3" style="min-width: 250px;">
											<li>
												<input type="text" 
													class="form-control form-control-sm mb-2" 
													placeholder="Search customers..."
													id="customerSearch">
											</li>
											<li>
												<div class="customer-list" style="max-height: 200px; overflow-y: auto;">
													<a href="javascript:void(0);" 
													class="dropdown-item rounded-1 filter-customer" 
													data-id="all">
														<i class="ti ti-users me-2"></i> All Customers
													</a>
													<!-- Customers will be loaded dynamically -->
												</div>
											</li>
										</ul>
									</div>
									
									<!-- Status Filter -->
									<div class="dropdown me-2">
										<a href="javascript:void(0);" 
										class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
										data-bs-toggle="dropdown"
										id="statusFilterBtn">
											<i class="ti ti-circle-check me-1"></i>
											Status
											<span class="badge bg-primary rounded-circle position-absolute top-0 end-0 translate-middle d-none" 
												id="statusFilterBadge" style="width: 6px; height: 6px;"></span>
										</a>
										<ul class="dropdown-menu dropdown-menu-end p-2">
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-status" 
												data-status="all">
												All Status
												</a>
											</li>
											<li><hr class="dropdown-divider"></li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-status" 
												data-status="pending">
												<span class="badge bg-warning me-2">●</span> Pending
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-status" 
												data-status="approved">
												<span class="badge bg-success me-2">●</span> Approved
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-status" 
												data-status="rejected">
												<span class="badge bg-danger me-2">●</span> Rejected
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-status" 
												data-status="completed">
												<span class="badge bg-info me-2">●</span> Completed
												</a>
											</li>
										</ul>
									</div>
									
									<!-- Refund Status Filter -->
									<div class="dropdown me-2">
										<a href="javascript:void(0);" 
										class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
										data-bs-toggle="dropdown"
										id="refundStatusFilterBtn">
											<i class="ti ti-credit-card me-1"></i>
											Refund Status
											<span class="badge bg-primary rounded-circle position-absolute top-0 end-0 translate-middle d-none" 
												id="refundStatusFilterBadge" style="width: 6px; height: 6px;"></span>
										</a>
										<ul class="dropdown-menu dropdown-menu-end p-2">
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-refund-status" 
												data-status="all">
												All Refund Status
												</a>
											</li>
											<li><hr class="dropdown-divider"></li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-refund-status" 
												data-status="pending">
												<span class="badge bg-warning me-2">●</span> Pending
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-refund-status" 
												data-status="refunded">
												<span class="badge bg-success me-2">●</span> Refunded
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-refund-status" 
												data-status="failed">
												<span class="badge bg-danger me-2">●</span> Failed
												</a>
											</li>
											<li>
												<a href="javascript:void(0);" 
												class="dropdown-item rounded-1 filter-refund-status" 
												data-status="partial">
												<span class="badge bg-info me-2">●</span> Partial
												</a>
											</li>
										</ul>
									</div>
									
									<!-- Date Range Filter -->
									<div class="dropdown me-2">
										<a href="javascript:void(0);" 
										class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
										data-bs-toggle="dropdown"
										id="dateFilterBtn">
											<i class="ti ti-calendar me-1"></i>
											<span id="dateFilterText">Date Range</span>
											<span class="badge bg-primary rounded-circle position-absolute top-0 end-0 translate-middle d-none" 
												id="dateFilterBadge" style="width: 6px; height: 6px;"></span>
										</a>
										<div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 300px;">
											<div class="mb-2">
												<label class="form-label small mb-1">From Date</label>
												<input type="date" class="form-control form-control-sm" id="dateFrom">
											</div>
											<div class="mb-3">
												<label class="form-label small mb-1">To Date</label>
												<input type="date" class="form-control form-control-sm" id="dateTo">
											</div>
											<div class="d-flex gap-2">
												<button class="btn btn-primary btn-sm flex-fill" id="applyDateRange">
													<i class="ti ti-check me-1"></i> Apply
												</button>
												<button class="btn btn-outline-secondary btn-sm flex-fill" id="clearDateRange">
													<i class="ti ti-x me-1"></i> Clear
												</button>
											</div>
										</div>
									</div>
									
									<!-- Export Dropdown -->
									<div class="dropdown me-2">
										<a href="javascript:void(0);" 
										class="btn btn-white btn-md d-inline-flex align-items-center" 
										data-bs-toggle="dropdown"
										id="exportBtn">
											<i class="ti ti-download me-1"></i>
											Export
										</a>
										<ul class="dropdown-menu dropdown-menu-end">
											<li>
												<a class="dropdown-item export-option" href="javascript:void(0);" data-format="excel">
													<i class="ti ti-file-spreadsheet me-2"></i> Excel (.xls)
												</a>
											</li>
											<li>
												<a class="dropdown-item export-option" href="javascript:void(0);" data-format="csv">
													<i class="ti ti-file-text me-2"></i> CSV (.csv)
												</a>
											</li>
										</ul>
									</div>
									
									<!-- Page Size Selector -->
									<div class="me-2">
										<select class="form-select form-select-sm" id="pageSize" style="width: auto;">
											<option value="10">10 per page</option>
											<option value="25" selected>25 per page</option>
											<option value="50">50 per page</option>
											<option value="100">100 per page</option>
										</select>
									</div>
									
									<!-- Bulk Actions (Hidden by default) -->
									<div id="bulkActions" class="d-none">
										<div class="d-flex align-items-center">
											<span class="text-muted me-2" id="selectedCount">0 items selected</span>
											<div class="btn-group btn-group-sm">
												<button class="btn btn-outline-success" id="bulkApproveBtn">
													<i class="ti ti-check"></i> Approve
												</button>
												<button class="btn btn-outline-danger" id="bulkRejectBtn">
													<i class="ti ti-x"></i> Reject
												</button>
												<button class="btn btn-outline-secondary" id="clearSelectionBtn">
													<i class="ti ti-x"></i> Clear
												</button>
											</div>
										</div>
									</div>
								</div>
							</div>
							
							<div class="card-body p-0">
								<div class="table-responsive">
									<table class="table table-hover" id="returnsTable">
										<thead class="thead-light">
											<tr>
												<th width="40">
													<label class="checkboxs">
														<input type="checkbox" id="select-all">
														<span class="checkmarks"></span>
													</label>
												</th>
												<th>Return No</th>
												<th>Product</th>
												<th>Date</th>
												<th>Customer</th>
												<th>Status</th>
												<th>Total</th>
												<th>Refund Method</th>
												<th>Due</th>
												<th>Refund Status</th>
												<th class="text-end">Actions</th>
											</tr>
										</thead>
										<tbody>
											<!-- Data will be loaded here -->
										</tbody>
									</table>
									
									<!-- Pagination Info -->
									<div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
										<div class="text-muted small">
											Showing <span id="startRow">0</span> to <span id="endRow">0</span> of <span id="totalRows">0</span> returns
										</div>
										<div id="pagination" class="d-flex justify-content-end gap-1"></div>
									</div>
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

			<!-- add popup -->
			<div class="modal fade" id="add-sales-new">
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<div class="modal-content border-0 shadow-lg rounded-3">

					<!-- Header -->
					<div class="modal-header bg-light border-bottom">
						<h5 class="modal-title fw-bold" id="returnsModalLabel">
						<i class="ti ti-package me-2 text-primary"></i> Process Product Return
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>

					<!-- Body -->
					<div class="modal-body">
						<form id="returnForm" autocomplete="off">
						<input type="hidden" name="tenant_id" value="<?php echo $_SESSION['tenant_id']; ?>">
						<input type="hidden" name="processed_by" value="<?php echo $_SESSION['uid']; ?>">

						<div class="row g-3">
							<div class="col-md-6">
							<label class="form-label">Order Number</label>
							<input type="text" class="form-control" id="order_no" name="order_no" placeholder="Enter Order Number">
							<div class="form-check mt-1">
								<input class="form-check-input" type="checkbox" id="no_receipt">
								<label class="form-check-label text-muted small" for="no_receipt">
								Customer lost receipt (no order number)
								</label>
							</div>
							</div>

							<div class="col-md-6">
							<label class="form-label">Product SKU / Barcode</label>
							<input type="text" class="form-control" id="product_code" name="product_code" placeholder="Scan or Enter SKU" required>
							</div>

							<div class="col-md-12">
							<label class="form-label">Product Name</label>
							<input type="text" class="form-control" id="product_name" name="product_name" readonly>
							</div>

							<div class="col-md-6">
							<label class="form-label">Quantity to Return</label>
							<input type="number" class="form-control" id="return_qty" name="return_qty" min="1" placeholder="1" required>
							</div>

							<div class="col-md-6">
							<label class="form-label">Condition</label>
							<select class="form-select" id="return_condition" name="return_condition" required>
								<option value="">Select Condition</option>
								<option value="damaged">Damaged</option>
								<option value="defective">Defective</option>
								<option value="wrong-item">Wrong Item</option>
								<option value="customer-remorse">Customer Remorse</option>
							</select>
							</div>

							<div class="col-12">
							<label class="form-label">Return Reason</label>
							<textarea class="form-control" id="return_reason" name="return_reason" rows="3" placeholder="Describe reason..." required></textarea>
							</div>
						</div>
						</form>
					</div>

					<!-- Footer -->
					<div class="modal-footer border-top">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
						<i class="ti ti-x me-1"></i> Cancel
						</button>
						<button type="submit" form="returnForm" class="btn btn-primary">
						<i class="ti ti-check me-1"></i> Submit Return Request
						</button>
					</div>

					</div>
				</div>
			</div>
			<!-- /add popup -->

			<!-- Edit popup -->
			<div class="modal fade" id="edit-sales-new">
				<div class="modal-dialog add-centered">
					<div class="modal-content">
						<div class="modal-header">
							<div class="page-title">
								<h4>Edit Sales Return</h4>
							</div>
							<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
								<span aria-hidden="true">&times;</span>
							</button>
						</div>
						<form action="#">
							<div class="card border-0">
								<div class="card-body pb-0">
									<div class="row">
										<div class="col-lg-4 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Customer Name<span class="text-danger ms-1">*</span></label>
												<div class="row">
													<div class="col-lg-10 col-sm-10 col-10">
														<select class="select">
															<option>Thomas</option>
															<option>Benjamin</option>
															<option>Bruklin</option>
														</select>
													</div>
													<div class="col-lg-2 col-sm-2 col-2 ps-0">
														<div class="add-icon">
															<a href="#" class="bg-dark text-white p-2 rounded" data-bs-toggle="modal" data-bs-target="#add_customer"><i data-feather="plus-circle" class="plus"></i></a>
														</div>
													</div>
												</div>
											</div>
										</div>
										<div class="col-lg-4 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Date<span class="text-danger ms-1">*</span></label>
												<div class="input-groupicon calender-input">
													<i data-feather="calendar" class="info-img"></i>
													<input type="text" class="datetimepicker form-control" placeholder="Choose">
												</div>
											</div>
										</div>
										<div class="col-lg-4 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Reference<span class="text-danger ms-1">*</span></label>
												<input type="text" class="form-control" value="555444">
											</div>
										</div>
										<div class="col-lg-12 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Product<span class="text-danger ms-1">*</span></label>
												<div class="input-groupicon select-code">
													<input type="text" class="form-control" placeholder="Please type product code and select">
													<div class="addonset">
														<img src="assets/img/icons/qrcode-scan.svg" alt="img">
													</div>
												</div>
											</div>
										</div>
									</div>
									<div class="table-responsive no-pagination mb-3">
										<table class="table  datanew">
											<thead>
												<tr>
													<th>Product Name</th>
													<th>Net Unit Price($)	</th>
													<th>Stock</th>
													<th>QTY	</th>
													<th>Discount($)	</th>
													<th>Tax %</th>
													<th>Subtotal ($)</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td>
														<div class="d-flex align-items-center">
															<a href="javascript:void(0);" class="avatar avatar-md me-2">
																<img src="assets/img/products/product6.jpg" alt="product">
															</a>
															<a href="javascript:void(0);">Apple Earpods</a>
														</div>													
													</td>
													<td>300</td>
													<td>400</td>
													<td>500</td>
													<td>100</td>
													<td>50</td>
													<td>300</td>
												</tr>
												<tr>
													<td>
														<div class="d-flex align-items-center">
															<a href="javascript:void(0);" class="avatar avatar-md me-2">
																<img src="assets/img/products/product7.jpg" alt="product">
															</a>
															<a href="javascript:void(0);">Apple Earpods</a>
														</div>													
													</td>
													<td>150</td>
													<td>500</td>
													<td>300</td>
													<td>100</td>
													<td>50</td>
													<td>300</td>
												</tr>
											</tbody>
										</table>
									</div>
		
									<div class="row">
										<div class="col-lg-6 ms-auto">
											<div class="total-order w-100 max-widthauto m-auto mb-4">
												<ul class="rounded-1 border-1">
													<li class="border-0 border-bottom">
														<h4 class="border-end">Order Tax</h4>
														<h5>$ 0.00</h5>
													</li>
													<li class="border-0 border-bottom">
														<h4 class="border-end">Discount</h4>
														<h5>$ 0.00</h5>
													</li>
													<li class="border-0 border-bottom">
														<h4 class="border-end">Shipping</h4>
														<h5>$ 0.00</h5>
													</li>
													<li class="border-0 border-bottom">
														<h4 class="border-end">Grand Total</h4>
														<h5>$ 0.00</h5>
													</li>
												</ul>
											</div>
										</div>
									</div>
									
									<div class="row">
										<div class="col-lg-3 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Order Tax<span class="text-danger ms-1">*</span></label>
												<div class="input-groupicon select-code">
													<input type="text" value="0" class="form-control p-2">
												</div>
												
											</div>
										</div>
										<div class="col-lg-3 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Discount<span class="text-danger ms-1">*</span></label>
												<div class="input-groupicon select-code">
													<input type="text" value="0" class="form-control p-2">
												</div>
											</div>
										</div>
										<div class="col-lg-3 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Shipping<span class="text-danger ms-1">*</span></label>
												<div class="input-groupicon select-code">
													<input type="text" value="0" class="form-control p-2">
												</div>
											</div>
										</div>
										<div class="col-lg-3 col-sm-6 col-12">
											<div class="mb-3 mb-5">
												<label class="form-label">Status<span class="text-danger ms-1">*</span></label>
												<select class="select">
													<option>Select</option>
													<option>Pending</option>
													<option>Received</option>
												</select>
											</div>
										</div>
									</div>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button"  class="btn btn-secondary add-cancel me-3" data-bs-dismiss="modal">Cancel</button>
								<button type="submit" class="btn btn-primary add-sale">Save Changes</button>
							</div>
						</form>
					</div>
				</div>
			</div>
			<!-- /Edit popup -->
  
			<!-- Add Customer -->
		<div class="modal fade" id="add_customer">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Add Customer</h4>
						</div>
						<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form action="#">
						<div class="modal-body">
							<div>
								<label class="form-label">Customer <span class="text-danger">*</span></label>
								<input type="text" class="form-control">
							</div>												
						</div>
						<div class="modal-footer">
							<button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
							<button  type="submit" class="btn btn-primary fs-13 fw-medium p-2 px-3">Add Customer</button>
						</div>						
					</form>
				</div>
			</div>
		</div>
		<!-- /Add Customer -->
			<!-- Delete -->
			<div class="modal fade modal-default" id="delete">
				<div class="modal-dialog modal-dialog-centered">
					<div class="modal-content">
						<div class="modal-body p-0">
							<div class="success-wrap text-center">
								<form action="#">
									<div class="icon-success bg-danger-transparent text-danger mb-2">
										<i class="ti ti-trash"></i>
									</div>
									<h3 class="mb-2">Delete Sales Return</h3>
									<p class="fs-16 mb-3">Are you sure you want to delete sales return?</p>
									<div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
										<button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">No, Cancel</button>
										<button type="submit" class="btn btn-md btn-primary">Yes, Delete</button>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- /Delete -->
<?php
include_once 'inc/footer.php';
?>
<script src="js/sales/sales-returns.js"></script>
<script src="js/notifications/toastr.js"></script>
<script src="js/actions/action.js"></script>