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
								<h4 class="fw-bold">Products</h4>
								<h6>Manage your products</h6>
							</div>
						</div>
						
						<div class="page-btn d-flex align-items-center gap-2">
							<?php 
							$prodTenantId = (int)($_SESSION['tenant_id'] ?? 0);
							if (class_exists('EntitlementService') && EntitlementService::isFreePlan($prodTenantId)): 
								$pEnt = EntitlementService::checkEntitlement($prodTenantId, 'products');
								$badgeCls = $pEnt['allowed'] ? (($pEnt['used'] >= 40) ? 'bg-warning-subtle text-warning border-warning' : 'bg-light text-muted border') : 'bg-danger-subtle text-danger border-danger';
							?>
							<span class="badge <?= $badgeCls ?> border px-2 py-2 fs-12 d-inline-flex align-items-center gap-1" title="Free Plan Product Limit">
								<i class="ti ti-package"></i> <?= $pEnt['used'] ?> / <?= $pEnt['limit'] ?> Products
							</span>
							<?php endif; ?>
							<a href="<?= url('add-product') ?>" class="btn btn-primary">
								<i class="ti ti-circle-plus me-1"></i>Add Product
							</a>
						</div>
						
						<!-- Export Button -->
						<div class="page-btn">
							<button class="btn btn-success export-products-btn">
								<img src="assets/img/icons/excel.svg" alt="Excel" style="width: 20px; height: 20px; margin-right: 5px;">
								Export Products
							</button>
						</div>
						
						<!-- Import Button (opens modal) -->
						<div class="page-btn import">
							<button class="btn btn-primary color" data-bs-toggle="modal" data-bs-target="#importProductsModal">
								<i data-feather="download" class="me-2"></i>Import Products
							</button>
						</div>
					</div>
					
					<div class="card">
						<div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
							<div class="search-set">
								<div class="search-input">
									<input type="text" placeholder="Search products..." class="form-control product-search">
								</div>
							</div>
							<div class="dropdown me-2">
                                <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                    Category
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end p-3" id="filter-category"></ul>
                                </div>

                                <div class="dropdown me-2">
                                <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                    Brand
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end p-3" id="filter-brand"></ul>
                                </div>

                                <div class="dropdown me-2">
                                <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                    Created By
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end p-3" id="filter-createdby"></ul>
                                </div>

						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table " id="productsTable">
									<thead class="thead-light">
										<tr>
											<th class="no-sort">
												<label class="checkboxs">
													<input type="checkbox" id="select-all">
													<span class="checkmarks"></span>
												</label>
											</th>
											<th>SKU</th>
											<th>Product</th>
											<th>Category</th>
											<th>Sub Category</th>
											<th>Brand</th>
											<th>Price</th>
											<th>Unit</th>
											<th>Created By</th>
											<th class="no-sort"></th>
										</tr>
									</thead>
									<tbody id="productsTableBody">
                                        
									</tbody>
								</table>
							</div>
						</div>
					</div>
					<!-- /product list -->
				</div>
				<?php
                require_once 'inc/small-footer.php';
                ?>
			</div>
        </div>
		<!-- /Main Wrapper -->
		<style>
			.loading-row {
				background: transparent !important;
			}

			.loading-row td {
				border: none !important;
			}

			.spinner-border-sm {
				width: 1rem;
				height: 1rem;
				border-width: 0.2em;
			}
		</style>
		<!-- Add this modal after your page content -->
		<div class="modal fade" id="importProductsModal" tabindex="-1" aria-labelledby="importProductsModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-lg">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="importProductsModalLabel">Import Products</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<!-- Step 1: Download Template -->
						<div class="step-content active" id="step1">
							<div class="text-center mb-4">
								<i class="feather-download-cloud" style="font-size: 4rem; color: #0d6efd;"></i>
								<h4 class="mt-3">Download Import Template</h4>
								<p class="text-muted">Download our Excel template to ensure proper formatting</p>
							</div>
							
							<div class="alert alert-info">
								<h6><i class="feather-info me-2"></i> Import Instructions:</h6>
								
								<div class="mb-3">
									<strong class="d-block mb-1">📁 File Preparation:</strong>
									<ul class="mb-2">
										<li><strong>Do NOT modify</strong> column headers or their order</li>
										<li>Keep only the header row (Row 1) and your data rows</li>
										<li>Remove any sample rows before uploading</li>
										<li>Ensure your file contains <strong>ONLY</strong> the data table</li>
									</ul>
								</div>
								
								<div class="mb-3">
									<strong class="d-block mb-1 text-success">✅ Required Fields:</strong>
									<ul class="mb-2">
										<li><strong>SKU</strong> - Must be unique (no duplicates)</li>
										<li><strong>Product Name</strong> - Product title/description</li>
										<li><strong>Category</strong> - Must match existing categories exactly(Will create new category if doesn't exist)</li>
										<li><strong>Price</strong> - Must be greater than 0 (e.g., 100.00)</li>
										<li><strong>Quantity</strong> - Whole number, minimum 0</li>
									</ul>
								</div>
								
								<div class="mb-3">
									<strong class="d-block mb-1 text-primary">📝 Optional Fields:</strong>
									<ul class="mb-2">
										<li><strong>Brand</strong> - Will create new brand if doesn't exist</li>
										<li><strong>Unit</strong> - Default: "pcs" (pieces)</li>
										<li><strong>Cost</strong> - Purchase cost price</li>
										<li><strong>Description</strong> - Product description</li>
										<li><strong>Barcode</strong> - Product barcode (optional)</li>
										<li><strong>Reorder Level</strong> - Alert when stock is low</li>
										<li><strong>Tax Rate (%)</strong> - Percentage tax (e.g., 16.00)</li>
										<li><strong>Status</strong> - 1=Active, 0=Inactive (default: 1)</li>
									</ul>
								</div>
								
								<div class="alert alert-warning mb-0">
									<h6 class="mb-2"><i class="feather-alert-triangle me-2"></i> Important Notes:</h6>
									<ul class="mb-0">
										<li><strong>Maximum file size:</strong> 10MB</li>
										<li><strong>Maximum rows:</strong> 5000 products per import</li>
										<li><strong>Formats:</strong> Excel (.xlsx, .xls) or CSV</li>
										<li><strong>Duplicate SKUs:</strong> Will update existing products</li>
										<li><strong>New categories/brands:</strong> Will be created automatically</li>
										<li><strong>Special characters:</strong> Avoid <code>& < > " ' ;</code> in product names</li>
									</ul>
								</div>
							</div>
							
							<div class="d-grid gap-2">
								<button class="btn btn-primary btn-lg" id="downloadTemplateBtn">
									<i class="feather-download me-2"></i> Download Template (.xlsx)
								</button>
								<button class="btn btn-outline-primary" id="skipToUploadBtn">
									Already have template? Skip to upload
								</button>
							</div>
						</div>
						
						<!-- Step 2: Upload File -->
						<div class="step-content" id="step2">
							<div class="upload-area" id="uploadArea">
								<div class="text-center p-5 border-2 border-dashed rounded-3">
									<i class="feather-upload" style="font-size: 4rem; color: #6c757d;"></i>
									<h4 class="mt-3">Upload Your Products File</h4>
									<p class="text-muted mb-3">Drag & drop or click to browse</p>
									<input type="file" id="productsFile" accept=".xlsx,.xls,.csv" class="d-none">
									<label for="productsFile" class="btn btn-primary">
										<i class="feather-upload me-2"></i> Browse Files
									</label>
									<div class="mt-2">
										<small class="text-muted">Max file size: 10MB • Supported: .xlsx, .xls, .csv</small>
									</div>
								</div>
								<div class="file-preview mt-3 d-none" id="filePreview">
									<div class="d-flex align-items-center justify-content-between p-3 border rounded">
										<div>
											<i class="feather-file-text text-primary me-3"></i>
											<span id="fileName"></span>
											<small class="text-muted d-block" id="fileSize"></small>
										</div>
										<button class="btn btn-sm btn-outline-danger" id="removeFileBtn">
											<i class="feather-x"></i>
										</button>
									</div>
								</div>
							</div>
							
							<div class="alert alert-warning mt-3">
								<h6><i class="feather-alert-triangle me-2"></i> Important Notes:</h6>
								<ul class="mb-0">
									<li>Ensure SKU values are unique</li>
									<li>Category names must match existing categories</li>
									<li>Products with existing SKUs will be updated</li>
									<li>Empty required fields will cause import errors</li>
								</ul>
							</div>
						</div>
						
						<!-- Step 3: Preview & Import -->
						<div class="step-content" id="step3">
							<div class="preview-container">
								<h5 class="mb-3">Preview & Import</h5>
								<div class="table-responsive" style="max-height: 300px;">
									<table class="table table-sm table-bordered" id="previewTable">
										<thead class="table-light">
											<tr>
												<th>SKU</th>
												<th>Product Name</th>
												<th>Category</th>
												<th>Price</th>
												<th>Quantity</th>
											</tr>
										</thead>
										<tbody id="previewTableBody">
											<!-- Preview rows will be inserted here -->
										</tbody>
									</table>
								</div>
								
								<div class="import-summary mt-3" id="importSummary">
									<!-- Summary will be shown here -->
								</div>
								
								<div class="import-options mt-3">
									<div class="form-check mb-2">
										<input class="form-check-input" type="checkbox" id="updateExisting" checked>
										<label class="form-check-label" for="updateExisting">
											Update existing products with matching SKU
										</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" id="skipInvalid" checked>
										<label class="form-check-label" for="skipInvalid">
											Skip invalid rows and continue import
										</label>
									</div>
								</div>
							</div>
						</div>
						
						<!-- Import Progress -->
						<div class="step-content" id="step4">
							<div class="text-center p-4">
								<div class="spinner-border text-primary mb-3" role="status" id="importSpinner">
									<span class="visually-hidden">Importing...</span>
								</div>
								<h4>Importing Products</h4>
								<p class="text-muted" id="importStatus">Processing your file...</p>
								
								<div class="progress mb-3" style="height: 10px;">
									<div class="progress-bar progress-bar-striped progress-bar-animated" 
										id="importProgressBar" style="width: 0%"></div>
								</div>
								
								<div class="import-stats" id="importStats">
									<!-- Stats will be shown here -->
								</div>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="cancelBtn">Cancel</button>
						<button type="button" class="btn btn-outline-primary" id="prevStepBtn" style="display: none;">
							<i class="feather-chevron-left me-1"></i> Back
						</button>
						<button type="button" class="btn btn-primary" id="nextStepBtn" style="display: none;">
							Next <i class="feather-chevron-right ms-1"></i>
						</button>
						<button type="button" class="btn btn-success" id="startImportBtn" style="display: none;">
							<i class="feather-upload me-1"></i> Start Import
						</button>
						<button type="button" class="btn btn-primary" id="doneBtn" style="display: none;">
							<i class="feather-check me-1"></i> Done
						</button>
					</div>
				</div>
			</div>
		</div>
		
		

		<!-- Import Product -->
		<div class="modal fade" id="view-notes">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="page-wrapper-new p-0">
						<div class="content">
							<div class="modal-header">
								<div class="page-title">
									<h4>Import Product</h4>
								</div>
								<button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
							</div>
							<div class="modal-body">
								<form action="#">
									<div class="modal-top">
									<div class="row">
										<div class="col-12">
											<div class="input-blocks">
												<label>Product<span class="ms-1 text-danger">*</span></label>
												<select class="select">
													<option>Select</option>
													<option>Bold V3.2</option>
													<option>Nike Jordan</option>
													<option>Iphone 14 Pro</option>
												</select>
											</div>
										</div>
										<div class="col-sm-6 col-12">
											<div class="input-blocks">
												<label>Category<span class="ms-1 text-danger">*</span></label>
												<select class="select">
													<option>Select</option>
													<option>Laptop</option>
													<option>Electronics</option>
													<option>Shoe</option>
												</select>
											</div>
										</div>
										<div class="col-sm-6 col-12">
											<div class="input-blocks">
												<label>Sub Category<span class="ms-1 text-danger">*</span></label>
												<select class="select">
													<option>Select</option>
													<option>Lenovo</option>
													<option>Bolt</option>
													<option>Nike</option>
												</select>
											</div>
										</div>
										<div class="col-lg-12 col-sm-6 col-12">
											<div class="row">
												<div>
													<div class="modal-footer-btn download-file">
														<a href="javascript:void(0)" class="btn btn-submit">Download Sample File</a>
													</div>
												</div>
											</div>
										</div>
										<div class="col-lg-12">
											<div class="input-blocks image-upload-down">
												<label>	Upload CSV File</label>
												<div class="image-upload download">
													<input type="file">
													<div class="image-uploads">
														<img src="assets/img/download-img.png" alt="img">
														<h4>Drag and drop a <span>file to upload</span></h4>
													</div>
												</div>
											</div>
										</div>
										<div class="col-lg-12 col-sm-6 col-12">
											<div class="mb-3">
												<label class="form-label">Created by<span class="ms-1 text-danger">*</span></label>
												<input type="text" class="form-control">
											</div>
										</div>
									</div>
									<div class="row">
									<div class="col-lg-12">
										<div class="mb-3 input-blocks">
											<label class="form-label">Description</label>
											<textarea class="form-control"></textarea>
											<p class="mt-1">Maximum 60 Characters</p>
										</div>
									</div>
								</div>
							</div>
							<div class="modal-btns">
								<div class="row">
									<div class="col-lg-12">
										<div class="modal-footer-btn">
											<button type="button" class="btn btn-cancel me-2 p-2 px-3" data-bs-dismiss="modal">Cancel</button>
											<button type="submit" class="btn btn-submit p-2 px-3">Submit</button>
										</div>
									</div>
								</div>
							</div>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- /Import Product -->

		<!-- Delete Product Modal -->
		<div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title text-danger" id="deleteProductModalLabel">
							<i class="feather-trash-2 me-2"></i>Delete Product
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div class="text-center mb-3">
							<i class="feather-alert-triangle" style="font-size: 4rem; color: #dc3545;"></i>
						</div>
						<div class="alert alert-danger">
							<strong>Warning!</strong> This action cannot be undone. 
							Deleting this product will remove all its data including images, inventory, and stock records.
						</div>
						<p class="fw-bold">Are you sure you want to delete <span id="deleteProductName" class="text-danger"></span>?</p>
						
						<div class="mt-3">
							<label for="deletePassword" class="form-label">Enter your password to confirm:</label>
							<div class="input-group">
								<input type="password" class="form-control" id="deletePassword" placeholder="Enter your password">
								<button class="btn btn-outline-secondary" type="button" id="toggleDeletePassword">
									<i class="feather-eye"></i>
								</button>
							</div>
							<div class="invalid-feedback d-block" id="deleteError" style="display: none;"></div>
						</div>
						
						<input type="hidden" id="deleteProductId">
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="button" class="btn btn-danger" id="confirmDeleteBtn">
							<i class="feather-trash-2 me-1"></i> Delete Product
						</button>
					</div>
				</div>
			</div>
		</div>
		  
<?php
include_once 'inc/footer.php';
?>
<script src="js/products/products.js"></script>
<style>
/* Import Modal Styles */
.step-content {
    display: none;
    animation: fadeIn 0.3s ease-out;
}

.step-content.active {
    display: block;
}

.upload-area {
    border: 2px dashed #dee2e6;
    border-radius: 10px;
    padding: 20px;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.upload-area.dragover {
    border-color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.05);
}

.upload-area:hover:not(.dragover) {
    border-color: #adb5bd;
    background-color: #fff;
}

.file-preview {
    animation: slideDown 0.3s ease-out;
}

.import-stats {
    text-align: left;
    margin-top: 20px;
}

.import-stats .stat-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    padding: 5px 0;
    border-bottom: 1px solid #dee2e6;
}

.import-stats .stat-label {
    font-weight: 500;
}

.import-stats .stat-value {
    font-weight: 600;
}

/* Progress bar animation */
.progress-bar {
    transition: width 0.6s ease;
}

/* Modal step indicators */
.modal-step-indicators {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
}

.modal-step {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e9ecef;
    color: #6c757d;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 10px;
    font-weight: 600;
    position: relative;
}

.modal-step.active {
    background: #0d6efd;
    color: white;
}

.modal-step.completed {
    background: #198754;
    color: white;
}

.modal-step::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 100%;
    width: 20px;
    height: 2px;
    background: #e9ecef;
}

.modal-step:last-child::after {
    display: none;
}

/* Product table styles */
#productsTableBody tr {
    animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Export button */
.export-products-btn {
    background: linear-gradient(135deg, #198754 0%, #146c43 100%);
    border: none;
    color: white;
    font-weight: 500;
    transition: all 0.3s ease;
}

.export-products-btn:hover:not(:disabled) {
    background: linear-gradient(135deg, #146c43 0%, #0f5132 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.export-products-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}


</style>