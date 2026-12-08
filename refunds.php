<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
if (!hasPermission('approve_refunds') && !hasPermission('read_sales') && !hasPermission('all_sales')) {
    requirePermission('approve_refunds');
}
include_once 'inc/navigation.php';
global $pdo;
?>

				<div class="page-wrapper">
					<div class="content">
						<div class="page-header">
							<div class="add-item d-flex">
								<div class="page-title">
									<h4>Refunds</h4>
									<h6>Manage customer refunds</h6>
								</div>
							</div>
							<?php if (hasPermission('approve_refunds') || hasPermission('create_sales') || hasPermission('all_sales')): ?>
							<div class="page-btn">
								<a href="javascript:void(0);" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-refund"><i class="ti ti-circle-plus me-1"></i>Add Refund</a>
							</div>
							<?php endif; ?>
						</div>

						<div class="card">
							<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
								<!-- 🔍 SEARCH INPUT -->
								<div class="search-set">
									<div class="search-input">
										<input type="text" id="searchRefunds" class="form-control" placeholder="Search order no, amount, reason...">
										<span class="btn-searchset start-0"><i class="ti ti-search fs-14 feather-search"></i></span>
									</div>
								</div>

								<!-- 🎯 FILTERS -->
								<div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
									<!-- Status Filter -->
									<div class="me-2">
										<select id="statusFilter" class="form-select">
											<option value="">All Status</option>
											<option value="pending">Pending</option>
											<option value="approved">Approved</option>
											<option value="completed">Completed</option>
											<option value="rejected">Rejected</option>
										</select>
									</div>

									<!-- Method Filter -->
									<div class="me-2">
										<select id="methodFilter" class="form-select">
											<option value="">All Methods</option>
											<option value="cash">Cash</option>
											<option value="mpesa">M-Pesa</option>
											<option value="paystack">Paystack</option>
											<option value="card">Card</option>
											<option value="other">Other</option>
										</select>
									</div>

									<!-- Date Sort -->
									<div class="me-2">
										<select id="dateSortFilter" class="form-select">
											<option value="newest">Newest First</option>
											<option value="oldest">Oldest First</option>
										</select>
									</div>

									<!-- Date Range -->
									<div class="me-2">
										<input type="date" id="dateFrom" class="form-control" placeholder="From Date">
									</div>
									<div class="me-2">
										<input type="date" id="dateTo" class="form-control" placeholder="To Date">
									</div>

									<!-- Refresh Button -->
									<div class="dropdown">
										<button id="refreshRefunds" class="btn btn-white btn-md d-inline-flex align-items-center" title="Refresh">
											<i class="ti ti-refresh fs-16"></i>
										</button>
									</div>
									<!-- Export Dropdown -->
									<div class="dropdown">
										<a href="javascript:void(0);" 
										class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" 
										data-bs-toggle="dropdown"
										id="exportBtn">
											<i class="ti ti-download me-1"></i>
											Export
										</a>
										<ul class="dropdown-menu dropdown-menu-end p-2">
											<li>
												<a class="dropdown-item rounded-1 export-option" 
												href="javascript:void(0);" 
												data-format="excel">
													<i class="ti ti-file-spreadsheet me-2"></i> Excel (.xls)
												</a>
											</li>
											<li>
												<a class="dropdown-item rounded-1 export-option" 
												href="javascript:void(0);" 
												data-format="csv">
													<i class="ti ti-file-text me-2"></i> CSV (.csv)
												</a>
											</li>
											<li>
												<a class="dropdown-item rounded-1 export-option" 
												href="javascript:void(0);" 
												data-format="pdf">
													<i class="ti ti-file-invoice me-2"></i> PDF (Coming Soon)
												</a>
											</li>
										</ul>
									</div>
								</div>
							</div>
							<div class="card-body p-0">
								<div class="table-responsive">
									<table class="table table-hover table-custom-data" id="refundsTable">
										<thead class="thead-light">
											<tr>
												<th class="no-sort">
													<label class="checkboxs">
														<input type="checkbox" id="select-all">
														<span class="checkmarks"></span>
													</label>
												</th>
												<th>Order No</th>
												<th>Date</th>
												<th>Refund Amount</th>
												<th>Refund Method</th>
												<th>Reason</th>
												<th>Status</th>
												<th>Processed By</th>
												<th class="no-sort">Actions</th>
											</tr>
										</thead>
										<tbody>

										</tbody>
										
									</table>
									<div id="pagination" class="mt-3 mb-4 d-flex justify-content-end gap-1 me-5"></div>
								</div>
							</div>
						</div>
						<!-- /refunds list -->
					</div>
					<?php
                    include_once 'inc/small-footer.php';
                    ?>
				</div>
			</div>
			<!-- /Main Wrapper -->

			<!-- Add Refund Modal -->
			<div class="modal fade" id="add-refund">
				<div class="modal-dialog modal-dialog-centered modal-lg">
					<div class="modal-content border-0 shadow-lg rounded-3">

					<!-- Header -->
					<div class="modal-header bg-light border-bottom">
						<h5 class="modal-title fw-bold" id="refundModalLabel">
						<i class="ti ti-cash me-2 text-primary"></i> Process Refund
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>

					<!-- Body -->
					<div class="modal-body">
						<form id="refundForm" autocomplete="off">
						<input type="hidden" name="tenant_id" value="<?php echo $_SESSION['tenant_id']; ?>">
						<input type="hidden" name="processed_by" value="<?php echo $_SESSION['uid']; ?>">

						<div class="row g-3">
							<div class="col-md-6">
							<label class="form-label">Order Number <span class="text-danger">*</span></label>
							<input type="text" class="form-control" id="order_no" name="order_no" placeholder="Enter Order Number" required>
							</div>

							<div class="col-md-6">
							<label class="form-label">Refund Amount <span class="text-danger">*</span></label>
							<input type="number" step="0.01" class="form-control" id="refund_amount" name="refund_amount" placeholder="0.00" required>
							</div>

							<div class="col-md-6">
							<label class="form-label">Refund Method <span class="text-danger">*</span></label>
							<select class="form-select" id="payment_method" name="payment_method" required>
								<option value="">Select Method</option>
								<option value="cash">Cash</option>
								<option value="mpesa">M-Pesa</option>
								<option value="paystack">Paystack</option>
								<option value="card">Card</option>
								<option value="other">Other</option>
							</select>
							</div>

							<div class="col-md-6">
							<label class="form-label">Transaction ID (Optional)</label>
							<input type="text" class="form-control" id="transaction_id" name="transaction_id" placeholder="Transaction reference">
							</div>

							<div class="col-12">
							<label class="form-label">Refund Reason <span class="text-danger">*</span></label>
							<textarea class="form-control" id="refund_reason" name="refund_reason" rows="3" placeholder="Describe reason for refund..." required></textarea>
							</div>
						</div>
						</form>
					</div>

					<!-- Footer -->
					<div class="modal-footer border-top">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
						<i class="ti ti-x me-1"></i> Cancel
						</button>
						<button type="submit" form="refundForm" class="btn btn-primary">
						<i class="ti ti-check me-1"></i> Submit Refund Request
						</button>
					</div>

					</div>
				</div>
			</div>
			<!-- /Add Refund Modal -->

			<!-- Delete Modal -->
			<div class="modal fade modal-default" id="delete">
				<div class="modal-dialog modal-dialog-centered">
					<div class="modal-content">
						<div class="modal-body p-0">
							<div class="success-wrap text-center">
								<form action="#">
									<div class="icon-success bg-danger-transparent text-danger mb-2">
										<i class="ti ti-trash"></i>
									</div>
									<h3 class="mb-2">Delete Refund</h3>
									<p class="fs-16 mb-3">Are you sure you want to delete this refund?</p>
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
			<!-- /Delete Modal -->
<?php
include_once 'inc/footer.php';
?>
<script src="js/sales/refunds.js"></script>
<script src="js/notifications/toastr.js"></script>
<script src="js/actions/action.js"></script>

