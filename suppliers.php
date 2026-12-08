<?php
include_once 'inc/navigation.php';
?>

			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4>Suppliers</h4>
								<h6>Manage your suppliers</h6>
							</div>
						</div>

                        <div class="dropdown ms-2">
                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-primary btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                <i class="ti ti-download fs-14 me-1"></i> Export
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-2">
                                <li><a href="javascript:void(0);" class="dropdown-item rounded-1 export-btn" data-type="csv"><i class="ti ti-file-type-csv fs-14 me-2"></i> Export as CSV</a></li>
                                <li><a href="javascript:void(0);" class="dropdown-item rounded-1 export-btn" data-type="excel"><i class="ti ti-file-type-xls fs-14 me-2"></i> Export as Excel</a></li>
                            </ul>
                        </div>
						<div class="page-btn">
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-supplier"><i class="ti ti-circle-plus me-1"></i>Add Supplier</a>
						</div>

					</div>
					
					<div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                            <div class="search-set">
                                <div class="search-input">
                                    <input type="text" placeholder="Search suppliers..." id="searchInput">
                                </div>
                            </div>
                            <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                                <div class="dropdown">
                                    <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                        Status
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end p-3">
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="all">All</a></li>
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="1">Active</a></li>
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1 filter-status" data-status="0">Inactive</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table datatable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="no-sort">
                                                <label class="checkboxs">
                                                    <input type="checkbox" id="select-all">
                                                    <span class="checkmarks"></span>
                                                </label>
                                            </th>
                                            <th>Code</th>
                                            <th>Supplier</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Country</th>
                                            <th>Status</th>
                                            <th class="no-sort">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="suppliersTableBody">
                                        <!-- Data will be loaded here dynamically -->
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="spinner-border text-primary" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <p class="mt-2">Loading suppliers...</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="card-footer border-0">
                                <div class="d-flex justify-content-between align-items-center flex-wrap">
                                    <div class="pagination-info">
                                        Showing <span id="showingFrom">0</span> to <span id="showingTo">0</span> of <span id="totalRecords">0</span> entries
                                    </div>
                                    <nav>
                                        <ul class="pagination mb-0" id="pagination">
                                            <!-- Pagination will be generated here -->
                                        </ul>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
					
				</div>
				<?php
                include_once 'inc/small-footer.php';
                ?>
			</div>
        </div>
		<!-- /Main Wrapper -->

		<!-- Add Supplier Modal -->
        <div class="modal fade" id="add-supplier">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="page-title">
                            <h4>Add Supplier</h4>
                        </div>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="addSupplierForm">
                        <div class="modal-body">
                            <div id="formMessage"></div>
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" id="supplierName" required>
                                    </div>
                                </div>	
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email" id="supplierEmail" required>
                                    </div>
                                </div>								
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" id="supplierPhone" required>
                                    </div>
                                </div>									
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" id="supplierAddress" required>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-sm-10 col-10">
                                    <div class="mb-3">
                                        <label class="form-label">City <span class="text-danger">*</span></label>
                                        <select class="form-select" name="city" id="supplierCity" required>
                                            <option value="">Select City</option>
                                            <option value="Nairobi">Nairobi</option>
                                            <option value="Mombasa">Mombasa</option>
                                            <option value="Kisumu">Kisumu</option>
                                            <option value="Nakuru">Nakuru</option>
                                            <option value="Eldoret">Eldoret</option>
                                            <option value="Thika">Thika</option>
                                            <option value="Malindi">Malindi</option>
                                            <option value="Kitale">Kitale</option>
                                            <option value="Garissa">Garissa</option>
                                            <option value="Kakamega">Kakamega</option>
                                            <option value="Embu">Embu</option>
                                            <option value="Nyeri">Nyeri</option>
                                            <option value="Meru">Meru</option>
                                            <option value="Machakos">Machakos</option>
                                            <option value="Nanyuki">Nanyuki</option>
                                            <option value="Lamu">Lamu</option>
                                            <option value="Naivasha">Naivasha</option>
                                            <option value="Karatina">Karatina</option>
                                            <option value="Kiambu">Kiambu</option>
                                            <option value="Kilifi">Kilifi</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-sm-10 col-10">
                                    <div class="mb-3">
                                        <label class="form-label">Country <span class="text-danger">*</span></label>
                                        <select class="form-select" name="country" id="supplierCountry" required>
                                            <option value="">Select Country</option>
                                            <option value="Kenya">Kenya</option>
                                            <option value="Nigeria">Nigeria</option>
                                            <option value="Egypt">Egypt</option>
                                            <option value="South Africa">South Africa</option>
                                            <option value="Ethiopia">Ethiopia</option>
                                            <option value="Tanzania">Tanzania</option>
                                            <option value="Uganda">Uganda</option>
                                            <option value="Ghana">Ghana</option>
                                            <option value="Algeria">Algeria</option>
                                            <option value="Morocco">Morocco</option>
                                            <option value="Angola">Angola</option>
                                            <option value="Sudan">Sudan</option>
                                            <option value="Mozambique">Mozambique</option>
                                            <option value="Madagascar">Madagascar</option>
                                            <option value="Cameroon">Cameroon</option>
                                            <option value="Côte d'Ivoire">Côte d'Ivoire</option>
                                            <option value="Niger">Niger</option>
                                            <option value="Burkina Faso">Burkina Faso</option>
                                            <option value="Mali">Mali</option>
                                            <option value="Malawi">Malawi</option>
                                            <option value="Zambia">Zambia</option>
                                            <option value="Senegal">Senegal</option>
                                            <option value="Chad">Chad</option>
                                            <option value="Somalia">Somalia</option>
                                            <option value="Zimbabwe">Zimbabwe</option>
                                            <option value="Rwanda">Rwanda</option>
                                            <option value="Tunisia">Tunisia</option>
                                            <option value="Benin">Benin</option>
                                            <option value="Burundi">Burundi</option>
                                            <option value="South Sudan">South Sudan</option>
                                            <option value="Togo">Togo</option>
                                            <option value="Eritrea">Eritrea</option>
                                            <option value="Sierra Leone">Sierra Leone</option>
                                            <option value="Libya">Libya</option>
                                            <option value="Central African Republic">Central African Republic</option>
                                            <option value="Liberia">Liberia</option>
                                            <option value="Mauritania">Mauritania</option>
                                            <option value="Namibia">Namibia</option>
                                            <option value="Botswana">Botswana</option>
                                            <option value="Lesotho">Lesotho</option>
                                            <option value="Gambia">Gambia</option>
                                            <option value="Gabon">Gabon</option>
                                            <option value="Guinea">Guinea</option>
                                            <option value="Mauritius">Mauritius</option>
                                            <option value="Eswatini">Eswatini</option>
                                            <option value="Djibouti">Djibouti</option>
                                            <option value="Comoros">Comoros</option>
                                            <option value="Cabo Verde">Cabo Verde</option>
                                            <option value="Seychelles">Seychelles</option>
                                            <option value="Equatorial Guinea">Equatorial Guinea</option>
                                            <option value="Guinea-Bissau">Guinea-Bissau</option>
                                            <option value="Sao Tome and Principe">Sao Tome and Principe</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="mb-0">
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label">Status</span>
                                            <input type="checkbox" id="supplierStatus" name="status" class="check" checked>
                                            <label for="supplierStatus" class="checktoggle mb-0"></label>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="btn-text">Add Supplier</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
		<!-- /Add Supplier -->

		<!-- Edit Supplier -->
        <div class="modal fade" id="edit-supplier">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="page-title">
                            <h4>Edit Supplier</h4>
                        </div>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="editSupplierForm">
                        <input type="hidden" id="editSupplierId" name="id">
                        <div class="modal-body">
                            <div id="editFormMessage"></div>
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" id="editSupplierName" required>
                                    </div>
                                </div>	
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email" id="editSupplierEmail" required>
                                    </div>
                                </div>								
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" id="editSupplierPhone" required>
                                    </div>
                                </div>									
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label class="form-label">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" id="editSupplierAddress" required>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-sm-10 col-10">
                                    <div class="mb-3">
                                        <label class="form-label">City <span class="text-danger">*</span></label>
                                        <select class="form-select" name="city" id="editSupplierCity" required>
                                            <option value="">Select City</option>
                                            <option value="Nairobi">Nairobi</option>
                                            <option value="Mombasa">Mombasa</option>
                                            <option value="Kisumu">Kisumu</option>
                                            <option value="Nakuru">Nakuru</option>
                                            <option value="Eldoret">Eldoret</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-sm-10 col-10">
                                    <div class="mb-3">
                                        <label class="form-label">Country <span class="text-danger">*</span></label>
                                        <select class="form-select" name="country" id="editSupplierCountry" required>
                                            <option value="">Select Country</option>
                                            <option value="Kenya">Kenya</option>
                                            <option value="Nigeria">Nigeria</option>
                                            <option value="South Africa">South Africa</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="mb-0">
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label">Status</span>
                                            <input type="checkbox" id="editSupplierStatus" name="status" class="check">
                                            <label for="editSupplierStatus" class="checktoggle mb-0"></label>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="editSubmitBtn">
                                <span class="btn-text">Update Supplier</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
		<!-- /Edit Supplier -->
		  
		<!-- Delete Confirmation Modal -->
        <div class="modal fade" id="delete-supplier-modal">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="page-title">
                            <h4>Confirm Delete</h4>
                        </div>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="deleteSupplierForm">
                        <input type="hidden" id="deleteSupplierId" name="supplier_id">
                        <div class="modal-body">
                            <div id="deleteFormMessage"></div>
                            
                            <div class="text-center mb-4">
                                <div class="delete-icon mb-3">
                                    <i class="ti ti-alert-triangle text-warning" style="font-size: 3rem;"></i>
                                </div>
                                <h5 class="text-danger">Are you sure you want to delete this supplier?</h5>
                                <p class="text-muted">You are about to delete supplier: <strong id="deleteSupplierName"></strong></p>
                                <p class="text-muted small">This action cannot be undone. All associated data will be permanently removed.</p>
                            </div>

                            <div class="mb-3">
                                <label for="deletePassword" class="form-label">Enter your password to confirm <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="deletePassword" name="password" required placeholder="Enter your account password">
                                <div class="form-text">For security reasons, please enter your password to confirm this action.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger" id="deleteSubmitBtn">
                                <span class="btn-text">Delete Supplier</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
		 
<?php
include_once 'inc/footer.php';
?>
<script src="js/suppliers/suppliers.js"></script>