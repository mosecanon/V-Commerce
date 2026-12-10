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
								<h4 class="fw-bold">Customers</h4>
								<h6>Manage your customers</h6>
							</div>
						</div>
						<div class="page-btn d-flex align-items-center gap-2">
							<?php 
							$custTenantId = (int)($_SESSION['tenant_id'] ?? 0);
							if (class_exists('EntitlementService') && EntitlementService::isFreePlan($custTenantId)): 
								$cEnt = EntitlementService::checkEntitlement($custTenantId, 'customers');
								$badgeCls = $cEnt['allowed'] ? (($cEnt['used'] >= 12) ? 'bg-warning-subtle text-warning border-warning' : 'bg-light text-muted border') : 'bg-danger-subtle text-danger border-danger';
							?>
							<span class="badge <?= $badgeCls ?> border px-2 py-2 fs-12 d-inline-flex align-items-center gap-1" title="Free Plan Customer Limit">
								<i class="ti ti-users"></i> <?= $cEnt['used'] ?> / <?= $cEnt['limit'] ?> Customers
							</span>
							<?php endif; ?>
							<a href="#" class="btn btn-primary text-white" data-bs-toggle="modal" data-bs-target="#add-customer"><i class="ti ti-circle-plus me-1"></i>Add Customer</a>
						</div>
					</div>
					<!-- /product list -->
					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<!-- 🔍 Search Input -->
							<div class="search-set flex-fill me-3">
								<div class="search-input position-relative">
									<input type="text" 
										id="searchInput" 
										placeholder="Search customers by name, email, phone, code..." 
										class="form-control border-0 shadow-none ps-5">
									<span class="btn-searchset position-absolute start-0 top-0">
										<i class="ti ti-search fs-14"></i>
									</span>
									<button type="button" 
											class="btn-close position-absolute end-0 top-50 translate-middle-y me-2 clear-search d-none" 
											aria-label="Clear"
											id="clearSearchBtn">
									</button>
								</div>
							</div>
							
							<!-- 🏷️ Active Filters Badges -->
							<div id="activeFilters" class="d-none flex-fill mb-2 mb-xl-0">
								<div class="d-flex flex-wrap align-items-center">
									<small class="text-muted me-2">Active filters:</small>
									<div id="filterTags" class="d-flex flex-wrap"></div>
									<button class="btn btn-link btn-sm text-danger ms-2" id="clearAllFilters">
										<i class="ti ti-x me-1"></i>Clear all
									</button>
								</div>
							</div>
							
							<!-- ⚙️ Filter Controls -->
							<div class="d-flex table-dropdown right-content align-items-center flex-wrap row-gap-3">
								<!-- Status Filter with Badge Indicator -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
									data-bs-toggle="dropdown"
									id="statusFilterBtn">
										<i class="ti ti-filter me-1"></i>
										Status
										<span class="badge bg-primary rounded-circle position-absolute top-0 end-0 translate-middle d-none" 
											id="statusFilterBadge" style="width: 6px; height: 6px;"></span>
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-2">
										<li>
											<a href="javascript:void(0);" 
											class="dropdown-item rounded-1 status-filter" 
											data-status="all">
											<i class="ti ti-list me-2"></i> All Status
											</a>
										</li>
										<li><hr class="dropdown-divider"></li>
										<li>
											<a href="javascript:void(0);" 
											class="dropdown-item rounded-1 status-filter" 
											data-status="active">
											<i class="ti ti-circle-check me-2 text-success"></i> Active
											</a>
										</li>
										<li>
											<a href="javascript:void(0);" 
											class="dropdown-item rounded-1 status-filter" 
											data-status="inactive">
											<i class="ti ti-circle-x me-2 text-secondary"></i> Inactive
											</a>
										</li>
									</ul>
								</div>
								
								<!-- Country Filter (Optional - Add if you have many countries) -->
								<!--
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center position-relative" 
									data-bs-toggle="dropdown"
									id="countryFilterBtn">
										<i class="ti ti-world me-1"></i>
										Country
									</a>
									<ul class="dropdown-menu dropdown-menu-end p-2" style="max-height: 200px; overflow-y: auto;">
										<li><a href="javascript:void(0);" class="dropdown-item rounded-1 country-filter" data-country="">All Countries</a></li>
										Countries will be loaded dynamically
									</ul>
								</div>
								-->
								
								<!-- Export Dropdown -->
								<div class="dropdown me-2">
									<a href="javascript:void(0);" 
									class="btn btn-white btn-md d-inline-flex align-items-center" 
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
									</ul>
								</div>
								
								<!-- Page Size Selector -->
								<div class="me-2">
									<select class="form-select form-select-sm" id="pageSize" style="width: auto;">
										<option value="10">10 per page</option>
										<option value="20" selected>20 per page</option>
										<option value="50">50 per page</option>
										<option value="100">100 per page</option>
									</select>
								</div>
								
								<!-- Bulk Actions (Hidden by default) -->
								<div id="bulkActions" class="d-none">
									<div class="d-flex align-items-center">
										<span class="text-muted me-2" id="selectedCount">0 customers selected</span>
										<div class="btn-group btn-group-sm">
											<button class="btn btn-outline-success" id="bulkActivateBtn">
												<i class="ti ti-check"></i> Activate
											</button>
											<button class="btn btn-outline-secondary" id="bulkDeactivateBtn">
												<i class="ti ti-x"></i> Deactivate
											</button>
											<button class="btn btn-outline-danger" id="bulkDeleteBtn">
												<i class="ti ti-trash"></i> Delete
											</button>
											<button class="btn btn-outline-primary" id="clearSelectionBtn">
												<i class="ti ti-x"></i> Clear
											</button>
										</div>
									</div>
								</div>
							</div>
						</div>
						
						<div class="card-body p-0">    
							<div class="table-responsive">
								<table class="table table-hover" id="customersTable">
									<thead class="thead-light">
										<tr>
											<th width="40">
												<label class="checkboxs">
													<input type="checkbox" id="select-all">
													<span class="checkmarks"></span>
												</label>
											</th>
											<th>Code</th>
											<th>Customer</th>
											<th>Email</th>
											<th>Phone</th>
											<th>Country</th>
											<th>Outstanding Owed</th>
											<th>Status</th>
											<th class="text-end">Actions</th>
										</tr>
									</thead>
									<tbody id="customersTableBody">
										<!-- Data will be loaded here via AJAX -->
									</tbody>
								</table>
							</div>
							
							<!-- Fast Pagination -->
							<div class="card-footer bg-white border-0">
								<div class="d-flex justify-content-between align-items-center">
									<div class="pagination-info" id="paginationInfo">
										Loading...
									</div>
									<nav>
										<ul class="pagination pagination-sm mb-0" id="paginationContainer">
											<!-- Pagination will be loaded here -->
										</ul>
									</nav>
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
		 <style>
			/* Active filters styling */
			#filterTags .badge {
				font-size: 0.75rem;
				padding: 0.25rem 0.5rem;
			}

			/* Search input styling */
			.search-input .form-control:focus {
				box-shadow: none;
			}

			/* Badge indicators */
			.badge-indicator {
				width: 6px;
				height: 6px;
				top: 5px;
				right: 5px;
			}

			/* Table row hover */
			#customersTable tbody tr:hover {
				background-color: rgba(0, 0, 0, 0.02);
			}

			/* Avatar styling */
			.customer-avatar {
				width: 36px;
				height: 36px;
				font-size: 14px;
			}

			/* Bulk actions panel */
			#bulkActions {
				transition: all 0.3s ease;
			}

			/* Empty state styling */
			.empty-state {
				padding: 2rem 0;
			}

			.empty-state i {
				font-size: 3rem;
				opacity: 0.5;
			}

			/* Pagination active state */
			.page-item.active .page-link {
				background-color: #4CAF50;
				border-color: #4CAF50;
			}
		 </style>

		<!-- Add Customer -->
		<div class="modal fade" id="add-customer">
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
					<form id="addCustomerForm" action="api/customers/add_customer.php" method="POST">
						<div class="modal-body">
							<div id="formMessage"></div>
							<div class="row">
								<div class="col-lg-6 mb-3">
									<label class="form-label">First Name<span class="text-danger ms-1">*</span></label>
									<input type="text" name="first_name" class="form-control" required>
								</div>
								<div class="col-lg-6 mb-3">
									<label class="form-label">Last Name<span class="text-danger ms-1">*</span></label>
									<input type="text" name="last_name" class="form-control" required>
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Email</label>
									<input type="email" name="email" class="form-control">
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Phone<span class="text-danger ms-1">*</span></label>
									<input type="tel" name="phone" class="form-control" required>
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Address</label>
									<input type="text" name="address_line1" class="form-control">
								</div>
								<div class="col-lg-6 mb-3">
									<label class="form-label">City</label>
									<input type="text" name="city" class="form-control" placeholder="Enter city">
								</div>
								<div class="col-lg-6 mb-3">        
									<label class="form-label">Country<span class="text-danger ms-1">*</span></label>
									<select class="form-select" name="country" id="countrySelect" required>
										<option value="">Loading countries...</option>
									</select>                                            
								</div>
								<div class="col-lg-12">
									<div class="status-toggle modal-status d-flex justify-content-between align-items-center">
										<span class="status-label">Active Status</span>
										<input type="checkbox" id="customer_status" name="status" class="check" checked value="active">
										<label for="customer_status" class="checktoggle"></label>
									</div>
								</div>                
							</div>    
						</div>
						<div class="modal-footer">
							<button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-primary fs-13 fw-medium p-2 px-3" id="submitBtn">
								<span class="btn-text">Add Customer</span>
								<div class="spinner-border spinner-border-sm d-none" role="status" id="spinner">
									<span class="visually-hidden">Loading...</span>
								</div>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<!-- /Add Customer -->

        <!-- Edit Customer -->
		<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="editCustomerModalLabel">Edit Customer</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="editCustomerForm" action="api/customers/update_customer.php" method="POST">
						<input type="hidden" name="customer_id" id="editCustomerId">
						<div class="modal-body">
							<div id="editFormMessage"></div>
							<div class="row">
								<div class="col-lg-6 mb-3">
									<label class="form-label">First Name<span class="text-danger ms-1">*</span></label>
									<input type="text" name="first_name" id="editFirstName" class="form-control" required>
								</div>
								<div class="col-lg-6 mb-3">
									<label class="form-label">Last Name<span class="text-danger ms-1">*</span></label>
									<input type="text" name="last_name" id="editLastName" class="form-control" required>
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Email</label>
									<input type="email" name="email" id="editEmail" class="form-control">
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Phone<span class="text-danger ms-1">*</span></label>
									<input type="tel" name="phone" id="editPhone" class="form-control" required>
								</div>
								<div class="col-lg-12 mb-3">
									<label class="form-label">Address</label>
									<input type="text" name="address_line1" id="editAddress" class="form-control">
								</div>
								<div class="col-lg-6 mb-3">
									<label class="form-label">City</label>
									<input type="text" name="city" id="editCity" class="form-control" placeholder="Enter city">
								</div>
								<div class="col-lg-6 mb-3">        
									<label class="form-label">Country<span class="text-danger ms-1">*</span></label>
									<select class="form-select" name="country" id="editCountry" required>
										<option value="">Loading countries...</option>
									</select>                                            
								</div>
								<div class="col-lg-12">
									<div class="status-toggle modal-status d-flex justify-content-between align-items-center">
										<span class="status-label">Active Status</span>
										<input type="checkbox" id="editCustomerStatus" name="status" class="check" value="active">
										<label for="editCustomerStatus" class="checktoggle"></label>
									</div>
								</div>                
							</div>    
						</div>
						<div class="modal-footer">
							<button type="button" class="btn me-2 btn-secondary fs-13 fw-medium p-2 px-3 shadow-none" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-primary fs-13 fw-medium p-2 px-3" id="editSubmitBtn">
								<span class="btn-text">Update Customer</span>
								<div class="spinner-border spinner-border-sm d-none" role="status" id="editSpinner">
									<span class="visually-hidden">Loading...</span>
								</div>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>

		<!-- View Customer Modal -->
		<div class="modal fade" id="viewCustomerModal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content border-0 shadow">
					<div class="modal-header bg-primary text-white">
						<h5 class="modal-title text-white fw-bold"><i class="ti ti-user me-2"></i>Customer Profile</h5>
						<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
					</div>
					<div class="modal-body p-4">
						<div class="text-center mb-4">
							<div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width:64px;height:64px;">
								<i class="ti ti-user fs-1"></i>
							</div>
							<h4 class="fw-bold mb-1" id="vc_name">Customer Name</h4>
							<span class="badge bg-light text-dark border font-monospace" id="vc_code">CODE</span>
						</div>
						<div class="row g-3">
							<div class="col-6">
								<small class="text-muted d-block">Phone Number</small>
								<strong id="vc_phone">-</strong>
							</div>
							<div class="col-6">
								<small class="text-muted d-block">Email Address</small>
								<strong id="vc_email">-</strong>
							</div>
							<div class="col-6">
								<small class="text-muted d-block">Country</small>
								<strong id="vc_country">-</strong>
							</div>
							<div class="col-6">
								<small class="text-muted d-block">City</small>
								<strong id="vc_city">-</strong>
							</div>
							<div class="col-12">
								<small class="text-muted d-block">Physical Address</small>
								<strong id="vc_address">-</strong>
							</div>
							<div class="col-6">
								<small class="text-muted d-block">Account Status</small>
								<div id="vc_status">-</div>
							</div>
							<div class="col-6">
								<small class="text-muted d-block">Current Balance</small>
								<strong class="text-primary fs-6" id="vc_balance">KSh 0.00</strong>
							</div>
						</div>
					</div>
					<div class="modal-footer bg-light">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
					</div>
				</div>
			</div>
		</div>

		  

		<!-- Customer Statement of Account Modal -->
		<div class="modal fade" id="customerStatementModal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content border-0 shadow">
					<div class="modal-header bg-dark text-white d-flex justify-content-between align-items-center">
						<div>
							<h5 class="modal-title text-white fw-bold mb-0">
								<i class="ti ti-file-text me-2"></i>Statement of Account
							</h5>
							<small class="text-white-50" id="stmCustSubTitle">Client Account Ledger &amp; Transactions</small>
						</div>
						<div class="d-flex align-items-center gap-2">
							<button type="button" class="btn btn-sm btn-outline-light" onclick="printCustomerStatement()">
								<i class="ti ti-printer me-1"></i>Print
							</button>
							<a href="javascript:void(0);" id="btnDownloadStatementPdf" class="btn btn-sm btn-primary" target="_blank">
								<i class="ti ti-download me-1"></i>Download PDF
							</a>
							<button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal"></button>
						</div>
					</div>
					<div class="modal-body p-4" id="statementPrintArea">
						<!-- Period Filter Bar (Hidden on Print) -->
						<div class="card bg-light border-0 mb-4 d-print-none">
							<div class="card-body py-2 px-3">
								<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
									<div class="d-flex align-items-center gap-2">
										<span class="small fw-bold text-muted"><i class="ti ti-filter me-1"></i>Period:</span>
										<input type="date" id="stmStartDate" class="form-control form-control-sm" style="width:140px;">
										<span class="small text-muted">to</span>
										<input type="date" id="stmEndDate" class="form-control form-control-sm" style="width:140px;">
										<button type="button" class="btn btn-sm btn-dark" onclick="reloadStatementData()">Filter</button>
										<button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetStatementFilter()">All Time</button>
									</div>
									<div>
										<button type="button" class="btn btn-sm btn-warning text-dark fw-bold" id="btnStmTriggerReminder">
											<i class="ti ti-bell-ringing me-1"></i>Send Payment Reminder
										</button>
									</div>
								</div>
							</div>
						</div>

						<!-- Header Meta -->
						<div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 flex-wrap gap-3">
							<div>
								<h4 class="fw-bolder mb-1" id="stmCompName">Company Name</h4>
								<p class="text-muted small mb-0" id="stmCompAddress">Company Address</p>
								<p class="text-muted small mb-0" id="stmCompContact">email &bull; phone</p>
							</div>
							<div class="text-md-end">
								<h3 class="text-primary fw-bolder mb-0">STATEMENT OF ACCOUNT</h3>
								<div class="text-muted small" id="stmAsOfDate">As of: Date</div>
								<div class="small fw-bold text-dark mt-1" id="stmCustCodeBadge">Code: CUST-000</div>
							</div>
						</div>

						<!-- Client Card -->
						<div class="p-3 bg-light rounded border mb-4">
							<small class="text-muted text-uppercase fw-bold d-block mb-1">Account Billed To:</small>
							<h5 class="fw-bold mb-1 text-dark" id="stmCustName">Customer Name</h5>
							<div class="small text-muted" id="stmCustContact">email &bull; phone &bull; address</div>
						</div>

						<!-- Financial Summary Band -->
						<div class="row g-3 mb-4 text-center">
							<div class="col-md-4">
								<div class="p-3 border rounded bg-white shadow-sm h-100">
									<small class="text-muted text-uppercase fw-bold" style="font-size:11px;">Total Invoiced (Debits)</small>
									<h4 class="fw-bolder text-dark mb-0 mt-1" id="stmTotalInvoiced">KSh 0.00</h4>
								</div>
							</div>
							<div class="col-md-4">
								<div class="p-3 border rounded bg-white shadow-sm h-100 border-success-subtle">
									<small class="text-success text-uppercase fw-bold" style="font-size:11px;">Total Paid (Credits)</small>
									<h4 class="fw-bolder text-success mb-0 mt-1" id="stmTotalPaid">KSh 0.00</h4>
								</div>
							</div>
							<div class="col-md-4">
								<div class="p-3 border rounded bg-danger-subtle shadow-sm h-100 border-danger">
									<small class="text-danger text-uppercase fw-bold" style="font-size:11px;">Outstanding Amount Owed</small>
									<h3 class="fw-bolder text-danger mb-0 mt-1" id="stmBalanceDue">KSh 0.00</h3>
								</div>
							</div>
						</div>

						<!-- Ledger Table -->
						<h6 class="fw-bold text-uppercase small text-muted mb-2">Detailed Transaction Ledger</h6>
						<div class="table-responsive mb-3">
							<table class="table table-bordered table-hover mb-0" id="statementLedgerTable">
								<thead class="table-dark small text-uppercase">
									<tr>
										<th style="width:110px;">Date</th>
										<th style="width:90px;">Type</th>
										<th style="width:130px;">Doc Ref</th>
										<th>Description / Details</th>
										<th class="text-end" style="width:120px;">Debit</th>
										<th class="text-end" style="width:120px;">Credit</th>
										<th class="text-end" style="width:130px;">Balance</th>
									</tr>
								</thead>
								<tbody id="statementLedgerBody">
									<tr><td colspan="7" class="text-center py-4 text-muted">Loading ledger transactions...</td></tr>
								</tbody>
							</table>
						</div>
					</div>
					<div class="modal-footer bg-light">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
					</div>
				</div>
			</div>
		</div>

		<!-- Payment Reminder Modal -->
		<div class="modal fade" id="paymentReminderModal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content border-0 shadow">
					<div class="modal-header bg-warning text-dark">
						<h5 class="modal-title fw-bold">
							<i class="ti ti-bell-ringing me-2"></i>Send Payment Reminder
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>
					<form id="paymentReminderForm">
						<input type="hidden" name="customer_id" id="remCustId">
						<input type="hidden" name="amount_due" id="remAmountDueVal">
						<div class="modal-body p-4">
							
							<!-- Client Balance Banner -->
							<div class="alert alert-warning py-3 px-3 d-flex justify-content-between align-items-center mb-3">
								<div>
									<h6 class="fw-bold mb-1" id="remCustNameTitle">Client Name</h6>
									<div class="small text-muted" id="remCustContactTitle">phone &bull; email</div>
								</div>
								<div class="text-end">
									<small class="text-muted d-block" style="font-size:11px;">Total Outstanding</small>
									<h4 class="fw-bolder text-danger mb-0" id="remAmountDueDisplay">KSh 0.00</h4>
								</div>
							</div>

							<!-- Channel Selector -->
							<div class="mb-3">
								<label class="form-label fw-bold">Select Reminder Channel</label>
								<div class="row g-2">
									<div class="col-4">
										<input type="radio" class="btn-check" name="channel" id="remChanWa" value="whatsapp" checked onchange="updateReminderTemplate()">
										<label class="btn btn-outline-success w-100 py-2 d-flex flex-column align-items-center" for="remChanWa">
											<i class="ti ti-brand-whatsapp fs-3 mb-1"></i>
											<span class="fw-bold fs-12">WhatsApp</span>
										</label>
									</div>
									<div class="col-4">
										<input type="radio" class="btn-check" name="channel" id="remChanEmail" value="email" onchange="updateReminderTemplate()">
										<label class="btn btn-outline-primary w-100 py-2 d-flex flex-column align-items-center" for="remChanEmail">
											<i class="ti ti-mail fs-3 mb-1"></i>
											<span class="fw-bold fs-12">Email</span>
										</label>
									</div>
									<div class="col-4">
										<input type="radio" class="btn-check" name="channel" id="remChanSms" value="sms" onchange="updateReminderTemplate()">
										<label class="btn btn-outline-secondary w-100 py-2 d-flex flex-column align-items-center" for="remChanSms">
											<i class="ti ti-message-dots fs-3 mb-1"></i>
											<span class="fw-bold fs-12">SMS</span>
										</label>
									</div>
								</div>
							</div>

							<!-- Recipient Field & Tone -->
							<div class="row g-3 mb-3">
								<div class="col-md-6">
									<label class="form-label fw-bold" id="lblRemRecipient">Recipient Phone / WhatsApp</label>
									<input type="text" name="recipient" id="remRecipientInput" class="form-control" required>
								</div>
								<div class="col-md-6">
									<label class="form-label fw-bold">Reminder Tone / Urgency</label>
									<select id="remToneSelect" class="form-select" onchange="updateReminderTemplate()">
										<option value="friendly">Gentle Courtesy Reminder</option>
										<option value="standard" selected>Standard Due Reminder</option>
										<option value="urgent">Urgent Overdue Notice</option>
									</select>
								</div>
							</div>

							<!-- Message Preview Textarea -->
							<div class="mb-3">
								<label class="form-label fw-bold">Message Content (Editable)</label>
								<textarea name="message" id="remMessageTextarea" class="form-control" rows="6" required></textarea>
								<small class="text-muted">You can customize the message above before sending. The reminder will be logged in the company audit trail.</small>
							</div>

							<!-- Past Reminders Tracker Accordion -->
							<div class="border rounded p-3 bg-light">
								<div class="d-flex justify-content-between align-items-center cursor-pointer" onclick="$('#remHistoryCollapse').collapse('toggle')">
									<span class="fw-bold small text-dark"><i class="ti ti-history me-1"></i>Past Reminder Audit Trail (<span id="remHistoryCount">0</span> sent)</span>
									<i class="ti ti-chevron-down"></i>
								</div>
								<div class="collapse mt-2" id="remHistoryCollapse">
									<div class="table-responsive">
										<table class="table table-sm table-bordered bg-white mb-0" style="font-size:12px;">
											<thead class="table-light">
												<tr>
													<th>Date</th>
													<th>Channel</th>
													<th>Recipient</th>
													<th>Amount Reminded</th>
													<th>Sent By</th>
												</tr>
											</thead>
											<tbody id="remHistoryBody">
												<tr><td colspan="5" class="text-center text-muted">No reminders sent yet.</td></tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>

						</div>
						<div class="modal-footer bg-light">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
							<button type="submit" class="btn btn-warning text-dark fw-bold px-4" id="btnSubmitReminder">
								<span class="btn-text"><i class="ti ti-send me-1"></i>Dispatch &amp; Log Reminder</span>
								<span class="spinner-border spinner-border-sm d-none" id="remSpinner"></span>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>

<?php
include_once 'inc/footer.php';
?>
<script src="<?= $base_url ?>js/customers/customers.js"></script>
<script>
// Global action dispatchers ensuring click handlers always resolve
window.viewCustomer = window.viewCustomer || function(id) {
    if (typeof loadCustomerDetails === 'function') {
        loadCustomerDetails(id);
    } else {
        $.getJSON('<?= $base_url ?>api/customers/get_customer.php', { id: id }, function(res) {
            if (res.success && res.data) {
                const c = res.data;
                const name = (c.first_name ? c.first_name + ' ' + (c.last_name || '') : c.name) || 'Valued Customer';
                $('#vc_name').text(name);
                $('#vc_code').text(c.customer_code || 'N/A');
                $('#vc_email').text(c.email || 'None provided');
                $('#vc_phone').text(c.phone || 'None provided');
                $('#vc_country').text(c.country || 'N/A');
                $('#vc_city').text(c.city || 'N/A');
                $('#vc_address').text(c.address_line1 || c.address || 'None provided');
                $('#vc_status').html(c.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>');
                $('#vc_balance').text('KSh ' + parseFloat(c.current_balance || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));
                new bootstrap.Modal(document.getElementById('viewCustomerModal')).show();
            }
        });
    }
};

window.editCustomer = window.editCustomer || function(id) {
    $.getJSON('<?= $base_url ?>api/customers/get_customer.php', { id: id }, function(res) {
        if (res.success && res.data) {
            const c = res.data;
            $('#editCustomerId').val(c.id);
            $('#editFirstName').val(c.first_name || '');
            $('#editLastName').val(c.last_name || '');
            $('#editEmail').val(c.email || '');
            $('#editPhone').val(c.phone || '');
            $('#editAddress').val(c.address_line1 || c.address || '');
            $('#editCity').val(c.city || '');
            $('#editCountry').val(c.country || 'Kenya');
            $('#editCustomerStatus').prop('checked', c.status === 'active');
            new bootstrap.Modal(document.getElementById('editCustomerModal')).show();
        }
    });
};

window.deleteCustomer = window.deleteCustomer || function(id) {
    return window.AppConfirm('Are you sure you want to delete this customer? This action will archive their record.').then(function (ok) { if (!ok) return;
    $.post('<?= $base_url ?>api/customers/delete_customer.php', { id: id }, function(res) {
        if (res.success) {
            if (typeof showToast === 'function') showToast('Customer deleted successfully', 'success');
            if (typeof loadCustomers === 'function') loadCustomers();
            else window.location.reload();
        } else {
            alert(res.message || 'Failed to delete customer');
        }
    }, 'json');
    });
};
</script>
