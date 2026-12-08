<?php
include_once ("inc/navigation.php");
?>
			<div class="page-wrapper">
				<div class="content">
					<div class="page-header">
						<div class="add-item d-flex">
							<div class="page-title">
								<h4 class="fw-bold">Category</h4>
								<h6>Manage your categories</h6>
							</div>
						</div>
						<div class="page-btn">
							<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-category"><i class="ti ti-circle-plus me-1"></i>Add Category</a>
						</div>
					</div>
					<!-- /product list -->
					<div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                            <div class="search-set">
                                <div class="search-input">
                                    <input type="text" placeholder="Search categories..." class="form-control category-search">
                                </div>
                            </div>
                            <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                                <!-- Excel Export Button -->
                                <button class="btn btn-success btn-md me-2 export-excel-btn" title="Export to Excel">
                                    <img src="assets/img/icons/excel.svg" alt="Excel" style="width: 20px; height: 20px; margin-right: 5px;">
                                    Export Excel
                                </button>
                                
                                <!-- Status Filter -->
                                <div class="dropdown">
                                    <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                        Status
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end p-3">
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1 active" data-status="">All Status</a></li>
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-status="1">Active</a></li>
                                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-status="0">Inactive</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table" id="categoriesTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="no-sort">
                                                <label class="checkboxs">
                                                    <input type="checkbox" id="select-all">
                                                    <span class="checkmarks"></span>
                                                </label>
                                            </th>
                                            <th>Category</th>
                                            <th>Category Slug</th>
                                            <th>Created On</th>
                                            <th>Status</th>
                                            <th class="no-sort">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="categoriesTableBody">
                                        <!-- Data will be loaded here by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
					<!-- /product list -->
				</div>
				<?php
                include_once ("inc/small-footer.php");
                ?>
			</div>
        </div>
		<!-- /Main Wrapper -->

		<!-- Add Category -->
		<div class="modal fade" id="add-category">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Add Category</h4>
						</div>
						<button type="button" class="close bg-danger text-white fs-16" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form id="addCategoryForm">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Category <span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category Slug <span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="slug" placeholder="e.g. electronics-accessories" required>
                            </div>
                            <div class="mb-0">
                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                    <span class="status-label">Status <span class="text-danger ms-1">*</span></span>
                                    <input type="checkbox" id="categoryStatus" class="check" checked>
                                    <label for="categoryStatus" class="checktoggle"></label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Add Category</button>
                        </div>
                    </form>

				</div>
			</div>
		</div>
		<!-- /Add Category -->

		<!-- Edit Category -->
		<div class="modal fade" id="edit-category">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<div class="page-title">
							<h4>Edit Category</h4>
						</div>
						<button type="button" class="close bg-danger text-white fs-16" data-bs-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<form id="editCategoryForm" method="POST">
                        <input type="hidden" name="id">

                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Category Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Category Slug <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="slug" required>
                            </div>
                            <div class="mb-0">
                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                    <span class="status-label">Status</span>
                                    <input type="checkbox" id="editCategoryStatus" name="status" class="check" value="1">
                                    <label for="editCategoryStatus" class="checktoggle mb-0"></label>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn me-2 btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Category</button>
                        </div>
                    </form>

				</div>
			</div>
		</div>

		<!-- delete modal -->
		<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please enter your password to confirm deletion:</p>
                    <input type="password" id="deletePassword" class="form-control" placeholder="Enter password">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="confirmDeleteCategory" class="btn btn-danger">Delete</button>
                </div>
                </div>
            </div>
            </div>

        

		<!-- /Edit Category -->
		  
<?php
include_once ("inc/footer.php");
?>
<link rel="stylesheet" href="assets/css/categories.css">
<script src="js/products/categories.js"></script>