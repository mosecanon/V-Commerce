<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;
?>
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<div class="page-wrapper">
	<div class="content">
		<div class="page-header">
			<div class="add-item d-flex">
				<div class="page-title">
					<h4>Quotations</h4>
					<h6>Manage quotations</h6>
				</div>							
			</div>
			<ul class="table-top-head">
				<li>
					<a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="assets/img/icons/pdf.svg" alt="img"></a>
				</li>
				<li>
					<a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="assets/img/icons/excel.svg" alt="img"></a>
				</li>
				<li>
					<a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
				</li>
				<li>
					<a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
				</li>
			</ul>
		</div>
		
		<div class="card">
			<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
				<div class="search-set">
					<div class="search-input position-relative">
                        <input type="text" 
                            class="form-control border-0 shadow-none ps-5" 
                            placeholder="Search quotations..."
                            id="searchReturns">
                        <span class="btn-searchset position-absolute start-0 top-2">
                            <i class="ti ti-search fs-14"></i>
                        </span>
                        <button type="button" 
                                class="btn-close position-absolute end-0 top-50 translate-middle-y me-2 clear-search d-none" 
                                aria-label="Clear"></button>
                    </div>
				</div>
				<div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
					<!-- Customer Filter -->
					<div class="dropdown me-2">
						<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown" data-filter="customer">
							Customer
						</a>
						<ul class="dropdown-menu dropdown-menu-end p-3 customer-filter" style="max-height: 300px; overflow-y: auto;">
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="all">All Customers</a>
							</li>
							<!-- Dynamic customer list will be added here -->
						</ul>
					</div>

					<!-- Status Filter -->
					<div class="dropdown me-2">
						<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown" data-filter="status">
							Status
						</a>
						<ul class="dropdown-menu dropdown-menu-end p-3 status-filter" id="status-filter">
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="all">All Status</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="paid" id="paid-ic">Paid</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="pending">Pending</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="overdue">Overdue</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="draft">Draft</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="cancelled">Cancelled</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="partial">Partial</a>
							</li>
						</ul>
					</div>

					<!-- Sort Filter -->
					<div class="dropdown me-2">
						<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown" data-filter="sort">
							Sort By: Last 7 Days
						</a>
						<ul class="dropdown-menu dropdown-menu-end p-3 sort-filter">
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="recently">Recently Added</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="last7days">Last 7 Days</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="last30days">Last 30 Days</a>
							</li>
						</ul>
					</div>

					<!-- Export Dropdown -->
					<div class="dropdown me-2">
						<a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
							Export
						</a>
						<ul class="dropdown-menu dropdown-menu-end p-3">
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" onclick="exportToExcel()">
									<i class="ti ti-file-spreadsheet me-2"></i>Export All to Excel
								</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" onclick="exportToCSV()">
									<i class="ti ti-file-text me-2"></i>Export All to CSV
								</a>
							</li>
							<li><hr class="dropdown-divider"></li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" onclick="exportSelectedToExcel()">
									<i class="ti ti-file-spreadsheet me-2"></i>Export Selected to Excel
								</a>
							</li>
							<li>
								<a href="javascript:void(0);" class="dropdown-item rounded-1" onclick="clearFilters()">
									<i class="ti ti-refresh me-2"></i>Clear Filters
								</a>
							</li>
						</ul>
					</div>
					
					<button class="btn btn-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#createQuotationModal">
						<i class="ti ti-plus me-2"></i>Create Quotation
					</button>
				</div>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive">
					<table class="table" id="invoicesTable">
						<thead class="thead-light">
							<tr>
								<th class="no-sort">
									<label class="checkboxs">
										<input type="checkbox" id="select-all">
										<span class="checkmarks"></span>
									</label>
								</th>
								<th>Quotation No</th>
								<th>Customer</th>
								<th>Due Date</th>
								<th>Amount</th>
								<th>Paid</th>
								<th>Amount Due</th>
								<th>Status</th>
								<th class="no-sort">Actions</th>
							</tr>
						</thead>
						<tbody>
							<!-- Invoices will be loaded here via AJAX -->
						</tbody>
					</table>

					<div class="d-flex align-items-center justify-content-between flex-wrap p-3 border-top">
						<div class="d-flex align-items-center">
							<span class="me-2">Show</span>
							<select class="form-select form-select-sm w-auto" id="itemsPerPage">
								<option value="10">10</option>
								<option value="25">25</option>
								<option value="50">50</option>
								<option value="100">100</option>
							</select>
							<span class="ms-2">entries</span>
						</div>
						<div class="pagination-info">
							Showing 1 to 10 of 0 entries
						</div>
						<ul class="pagination mb-0">
							<!-- Pagination will be inserted here -->
						</ul>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php include_once 'inc/small-footer.php'; ?>
</div>

<!-- Create Quotation Modal -->
<div class="modal fade" id="createQuotationModal" tabindex="-1" aria-labelledby="createQuotationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="createQuotationModalLabel">
                    <i class="ti ti-file-text me-2"></i>Create New Quotation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="quotationForm">
                    <!-- Quotation Header -->
                    <div class="quotation-header-section bg-light p-4 rounded mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Quotation Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="quotation_number" name="quotation_number" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Quotation Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="quotation_date" name="quotation_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Valid Until <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_until" name="valid_until" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Payment Terms</label>
                                    <select class="form-select" id="payment_terms" name="payment_terms">
                                        <option value="net_15">Net 15</option>
                                        <option value="net_30" selected>Net 30</option>
                                        <option value="net_45">Net 45</option>
                                        <option value="net_60">Net 60</option>
                                        <option value="due_on_receipt">Due on Receipt</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Section -->
                    <div class="customer-section border rounded p-4 mb-4">
                        <h6 class="fw-semibold mb-3"><i class="ti ti-user me-2"></i>Customer Information</h6>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select or Enter Customer <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="customer_search" name="customer_name" placeholder="Type customer name or select from list..." autocomplete="off" required>
                                    <input type="hidden" id="customer_id" name="customer_id">
                                    <div id="customerDropdown" class="dropdown-menu w-100" style="max-height: 200px; overflow-y: auto;"></div>
                                    <small class="text-muted d-block mt-2">
                                        <a href="javascript:void(0);" id="addNewCustomerLink" class="text-primary">
                                            <i class="ti ti-plus"></i> Add New Customer to Database
                                        </a>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Add New Customer Form (Initially Hidden) -->
                        <div id="newCustomerForm" class="border-top pt-3 mt-3" style="display: none;">
                            <h6 class="fw-semibold mb-3 text-primary"><i class="ti ti-user-plus me-2"></i>New Customer Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Customer Type</label>
                                        <select class="form-select" id="customer_type" name="customer_type">
                                            <option value="individual">Individual</option>
                                            <option value="business">Business</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Customer Code</label>
                                        <input type="text" class="form-control" id="customer_code" name="customer_code" placeholder="Auto-generated">
                                    </div>
                                </div>
                                <div class="col-md-6" id="firstNameField">
                                    <div class="mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name">
                                    </div>
                                </div>
                                <div class="col-md-6" id="lastNameField">
                                    <div class="mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name">
                                    </div>
                                </div>
                                <div class="col-md-12" id="businessNameField" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Business Name</label>
                                        <input type="text" class="form-control" id="business_name" name="business_name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="customer_email" name="customer_email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="customer_phone" name="customer_phone">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="cancelNewCustomer">
                                        <i class="ti ti-x me-1"></i>Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Line Items Section -->
                    <div class="line-items-section border rounded p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-semibold mb-0"><i class="ti ti-list me-2"></i>Quotation Items</h6>
                            <button type="button" class="btn btn-sm btn-primary" id="addLineItem">
                                <i class="ti ti-plus me-1"></i>Add Item
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="lineItemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 35%;">Description</th>
                                        <th style="width: 15%;">Quantity</th>
                                        <th style="width: 18%;">Unit Price</th>
                                        <th style="width: 10%;">Tax %</th>
                                        <th style="width: 18%;">Amount</th>
                                        <th style="width: 4%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="lineItemsBody">
                                    <tr class="line-item-row">
                                        <td>
                                            <input type="text" class="form-control item-description" name="items[0][description]" placeholder="Item description" required>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control item-quantity" name="items[0][quantity]" value="1" min="0.01" step="0.01" required>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control item-unit-price" name="items[0][unit_price]" value="0.00" min="0" step="0.01" required>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control item-tax" name="items[0][tax_rate]" value="0" min="0" max="100" step="0.01">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control item-amount" name="items[0][amount]" value="0.00" readonly>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-danger remove-line-item" disabled>
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="terms-section mb-3">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Additional notes..."></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Terms & Conditions</label>
                                    <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="3" placeholder="Terms and conditions...">Quotation valid for 30 days. Subject to our standard terms and conditions.</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Totals Section -->
                    <div class="totals-section">
                        <div class="row">
                            <div class="col-md-6">
                                <!-- Empty column for spacing -->
                            </div>
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Subtotal:</span>
                                            <span class="fw-semibold" id="subtotalDisplay">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Tax:</span>
                                            <span class="fw-semibold" id="taxDisplay">$0.00</span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Discount</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="discount" name="discount" value="0" min="0" step="0.01">
                                                <select class="form-select" id="discount_type" name="discount_type" style="max-width: 100px;">
                                                    <option value="fixed">$</option>
                                                    <option value="percentage">%</option>
                                                </select>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0">Total Amount:</h6>
                                            <h5 class="mb-0 text-primary" id="totalDisplay">$0.00</h5>
                                        </div>
                                        <input type="hidden" id="subtotal" name="subtotal" value="0">
                                        <input type="hidden" id="tax_amount" name="tax_amount" value="0">
                                        <input type="hidden" id="total_amount" name="total_amount" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Section -->
                    <div class="status-section border rounded p-3 mt-3">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Quotation Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft" selected>Draft</option>
                                    <option value="sent">Send to Customer</option>
                                    <option value="accepted">Accepted</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="expired">Expired</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="ti ti-x me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-outline-primary" id="saveDraftBtn">
                    <i class="ti ti-device-floppy me-1"></i>Save as Draft
                </button>
                <button type="button" class="btn btn-primary" id="saveQuotationBtn">
                    <i class="ti ti-check me-1"></i>Create Quotation
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Quotation Modal -->
<div class="modal fade" id="editQuotationModal" tabindex="-1" aria-labelledby="editQuotationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="editQuotationModalLabel">
                    <i class="ti ti-file-text me-2"></i>Edit Quotation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editQuotationForm">
                    <input type="hidden" id="edit_quotation_id" name="id">
                    
                    <!-- Quotation Header (same as create modal) -->
                    <div class="quotation-header-section bg-light p-4 rounded mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Quotation Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_quotation_number" name="quotation_number" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Quotation Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="edit_quotation_date" name="quotation_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Valid Until <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="edit_valid_until" name="valid_until" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Payment Terms</label>
                                    <select class="form-select" id="edit_payment_terms" name="payment_terms">
                                        <option value="net_15">Net 15</option>
                                        <option value="net_30">Net 30</option>
                                        <option value="net_45">Net 45</option>
                                        <option value="net_60">Net 60</option>
                                        <option value="due_on_receipt">Due on Receipt</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Section (same as create modal) -->
                    <div class="customer-section border rounded p-4 mb-4">
                        <h6 class="fw-semibold mb-3"><i class="ti ti-user me-2"></i>Customer Information</h6>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Select or Enter Customer <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_customer_search" name="customer_name" placeholder="Type customer name or select from list..." autocomplete="off" required>
                                    <input type="hidden" id="edit_customer_id" name="customer_id">
                                    <div id="edit_customerDropdown" class="dropdown-menu w-100" style="max-height: 200px; overflow-y: auto;"></div>
                                    <small class="text-muted d-block mt-2">
                                        <a href="javascript:void(0);" id="edit_addNewCustomerLink" class="text-primary">
                                            <i class="ti ti-plus"></i> Add New Customer to Database
                                        </a>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Add New Customer Form (same as create modal) -->
                        <div id="edit_newCustomerForm" class="border-top pt-3 mt-3" style="display: none;">
                            <h6 class="fw-semibold mb-3 text-primary"><i class="ti ti-user-plus me-2"></i>New Customer Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Customer Type</label>
                                        <select class="form-select" id="edit_customer_type" name="customer_type">
                                            <option value="individual">Individual</option>
                                            <option value="business">Business</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Customer Code</label>
                                        <input type="text" class="form-control" id="edit_customer_code" name="customer_code" placeholder="Auto-generated">
                                    </div>
                                </div>
                                <div class="col-md-6" id="edit_firstNameField">
                                    <div class="mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="edit_first_name" name="first_name">
                                    </div>
                                </div>
                                <div class="col-md-6" id="edit_lastNameField">
                                    <div class="mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="edit_last_name" name="last_name">
                                    </div>
                                </div>
                                <div class="col-md-12" id="edit_businessNameField" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Business Name</label>
                                        <input type="text" class="form-control" id="edit_business_name" name="business_name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="edit_customer_email" name="customer_email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="edit_customer_phone" name="customer_phone">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="edit_cancelNewCustomer">
                                        <i class="ti ti-x me-1"></i>Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Line Items Section -->
                    <div class="line-items-section border rounded p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-semibold mb-0"><i class="ti ti-list me-2"></i>Quotation Items</h6>
                            <button type="button" class="btn btn-sm btn-primary" id="edit_addLineItem">
                                <i class="ti ti-plus me-1"></i>Add Item
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="edit_lineItemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 35%;">Description</th>
                                        <th style="width: 15%;">Quantity</th>
                                        <th style="width: 18%;">Unit Price</th>
                                        <th style="width: 10%;">Tax %</th>
                                        <th style="width: 18%;">Amount</th>
                                        <th style="width: 4%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="edit_lineItemsBody">
                                    <!-- Items will be populated dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Terms and Conditions (same as create modal) -->
                    <div class="terms-section mb-3">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <textarea class="form-control" id="edit_notes" name="notes" rows="3" placeholder="Additional notes..."></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Terms & Conditions</label>
                                    <textarea class="form-control" id="edit_terms_conditions" name="terms_conditions" rows="3" placeholder="Terms and conditions..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Totals Section -->
                    <div class="totals-section">
                        <div class="row">
                            <div class="col-md-6"></div>
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Subtotal:</span>
                                            <span class="fw-semibold" id="edit_subtotalDisplay">$0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Tax:</span>
                                            <span class="fw-semibold" id="edit_taxDisplay">$0.00</span>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Discount</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="edit_discount" name="discount" value="0" min="0" step="0.01">
                                                <select class="form-select" id="edit_discount_type" name="discount_type" style="max-width: 100px;">
                                                    <option value="fixed">$</option>
                                                    <option value="percentage">%</option>
                                                </select>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0">Total Amount:</h6>
                                            <h5 class="mb-0 text-primary" id="edit_totalDisplay">$0.00</h5>
                                        </div>
                                        <input type="hidden" id="edit_subtotal" name="subtotal" value="0">
                                        <input type="hidden" id="edit_tax_amount" name="tax_amount" value="0">
                                        <input type="hidden" id="edit_total_amount" name="total_amount" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Section -->
                    <div class="status-section border rounded p-3 mt-3">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Quotation Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="draft">Draft</option>
                                    <option value="sent">Send to Customer</option>
                                    <option value="accepted">Accepted</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="expired">Expired</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="ti ti-x me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" id="updateQuotationBtn">
                    <i class="ti ti-check me-1"></i>Update Quotation
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quotation Preview Modal -->
<div class="modal fade" id="quotationPreviewModal" tabindex="-1" aria-labelledby="quotationPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="quotationPreviewModalLabel">
                    <i class="ti ti-file-text me-2"></i>Quotation Preview
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Quotation Preview Container -->
                <div id="quotationPreviewContainer" class="quotation-preview-container">
                    <!-- Content will be loaded here -->
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted">Loading quotation preview...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="ti ti-x me-1"></i>Close
                </button>
                <button type="button" class="btn btn-primary" id="printPreviewBtn">
                    <i class="ti ti-printer me-1"></i>Print
                </button>
                <button type="button" class="btn btn-success" id="downloadPreviewBtn">
                    <i class="ti ti-download me-1"></i>Download PDF
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Preview Modal Styles */
.quotation-preview-container {
    background: #ffffff;
    border: 1px solid #eaeaea;
    border-radius: 8px;
    padding: 30px;
    font-family: 'Helvetica', 'Arial', sans-serif;
    color: #333333;
    max-width: 1000px;
    margin: 0 auto;
}

/* PDF-like styles for preview */
.preview-header {
    width: 100%;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eaeaea;
    overflow: hidden;
}

.preview-company-info {
    float: left;
    width: 50%;
}

.preview-logo {
    margin-bottom: 10px;
}

.preview-logo img {
    max-height: 60px;
    max-width: 200px;
}

.preview-company-details {
    color: #555555;
    font-size: 11px;
    line-height: 1.6;
}

.preview-quotation-details {
    float: right;
    width: 45%;
    text-align: right;
}

.preview-status-badge {
    display: inline-block;
    padding: 6px 15px;
    background-color: #2ad19d;
    color: #ffffff;
    font-weight: 600;
    text-transform: uppercase;
    border-radius: 30px;
    font-size: 11px;
    letter-spacing: 0.5px;
    margin-bottom: 15px;
}

.preview-status-draft { background-color: #9ca3af; }
.preview-status-sent { background-color: #3b82f6; }
.preview-status-accepted { background-color: #2ad19d; }
.preview-status-rejected { background-color: #ef4444; }
.preview-status-expired { background-color: #f59e0b; }
.preview-status-cancelled { background-color: #6b7280; }

.preview-meta {
    margin-bottom: 5px;
}

.preview-meta .label {
    font-weight: 600;
    color: #111111;
    display: inline-block;
    min-width: 80px;
}

.preview-meta .value {
    color: #555555;
}

.preview-billing-section {
    width: 100%;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eaeaea;
    overflow: hidden;
}

.preview-billing-left {
    float: left;
    width: 48%;
}

.preview-billing-right {
    float: right;
    width: 48%;
    text-align: right;
}

.preview-section-title {
    font-weight: 600;
    color: #111111;
    font-size: 12px;
    margin-bottom: 5px;
    display: block;
}

.preview-table {
    width: 100%;
    margin-bottom: 25px;
}

.preview-table table {
    width: 100%;
    border-collapse: collapse;
}

.preview-table th {
    background: #f8fafc;
    padding: 12px 8px;
    text-align: left;
    font-weight: 600;
    color: #111111;
    border-bottom: 2px solid #eaeaea;
    font-size: 11px;
}

.preview-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f3f4f6;
    color: #555555;
    font-size: 11px;
}

.preview-row-even {
    background-color: #f8fafc;
}

.preview-text-right {
    text-align: right;
}

.preview-width-1 { width: 8%; }
.preview-width-2 { width: 12%; }
.preview-width-3 { width: 35%; }

.preview-totals {
    width: 100%;
    margin-bottom: 25px;
    padding-top: 10px;
    overflow: hidden;
}

.preview-totals table {
    width: 100%;
    border-collapse: collapse;
}

.preview-totals td {
    padding: 6px 0;
}

.preview-totals .label {
    text-align: right;
    padding-right: 20px;
    font-weight: 600;
    color: #111111;
}

.preview-totals .amount {
    text-align: right;
    width: 120px;
    font-weight: 600;
    color: #111111;
}

.preview-total-row {
    border-top: 1px solid #eaeaea;
}

.preview-total-row td {
    padding-top: 10px;
    font-size: 14px;
}

.preview-notes {
    margin-top: 20px;
    padding: 15px;
    background-color: #f9fafb;
    border-radius: 6px;
    color: #555555;
}

.preview-validity {
    margin-top: 15px;
    padding: 10px;
    background-color: #fff3cd;
    border: 1px solid #ffe69c;
    border-radius: 4px;
    color: #856404;
    font-size: 11px;
}

.preview-signature-section {
    width: 100%;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eaeaea;
    overflow: hidden;
}

.preview-signature-left {
    float: left;
    width: 50%;
}

.preview-signature-right {
    float: right;
    width: 50%;
    text-align: right;
}

.preview-footer {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eaeaea;
    color: #888888;
    font-size: 11px;
}

.clearfix:after {
    content: "";
    display: table;
    clear: both;
}

.clear-both {
    clear: both;
}
</style>

<!-- Invoice Preview Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered invoice-modal">
        <div class="modal-content invoice-modal-content">
            <div class="modal-header invoice-modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                    Invoice Preview
                </h5>
                <div style="display: flex; align-items: center;">
                    <button class="modal-print-btn" onclick="printInvoiceFromModal()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <path d="M6 9V3h12v6"/>
                            <rect x="6" y="15" width="12" height="6" rx="2"/>
                        </svg>
                        Print
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body invoice-modal-body" id="invoiceModalBody">
                <div id="invoiceModalContent">
                    <!-- Invoice content will be loaded here -->
                    <div style="text-align: center; padding: 60px 20px; background: white;">
                        <div style="display: inline-block; width: 50px; height: 50px; border: 4px solid #f3f3f3; border-top: 4px solid #667eea; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                        <p style="margin-top: 20px; color: #5f6368; font-size: 16px;">Loading invoice preview...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    if ($.fn.DataTable) {
        $('#invoicesTable').DataTable().destroy();
        $('#invoicesTable').removeClass('dataTable no-footer');
    }

</script>
<?php require_once 'inc/footer.php'; ?>
<script src="js/invoices/quotation.js"></script>
<script src="js/invoices/quotation-edit.js"></script>
<script src="js/invoices/quotation-convert.js"></script>