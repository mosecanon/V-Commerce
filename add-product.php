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
                    <h4 class="fw-bold">Create Product</h4>
                    <h6>Create new product</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn mt-0">
                <a href="<?= url('products') ?>" class="btn btn-secondary"><i data-feather="arrow-left" class="me-2"></i>Back to Product</a>
            </div>
        </div>
        <form action="#" method="POST" enctype="multipart/form-data" class="add-product-form">
            <div class="add-product">
                <div class="accordions-items-seperate" id="accordionSpacingExample">

                <!-- 1. Product Information -->
                <div class="accordion-item border mb-4">
                    <h2 class="accordion-header" id="headingInfo">
                        <div class="accordion-button bg-white" data-bs-toggle="collapse" data-bs-target="#infoCollapse" aria-expanded="true">
                            <h5><i data-feather="info" class="text-primary me-2"></i> Product Information</h5>
                        </div>
                    </h2>
                    <div id="infoCollapse" class="accordion-collapse collapse show">
                        <div class="accordion-body border-top">
                            <div class="row">
                                <!-- Product Name -->
                                <div class="col-sm-6">
                                    <label class="form-label">Product Name<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>

                                <!-- Slug -->
                                <div class="col-sm-6">
                                    <label class="form-label">Slug <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="slug" placeholder="e.g. organic-honey-500ml">
                                    <small class="form-text text-muted">
                                        A slug is a short, unique identifier (no spaces, use dashes). Example: <code>fresh-milk-1l</code>
                                    </small>
                                </div>

                                <!-- SKU -->
                                <div class="col-sm-6">
                                    <label class="form-label">SKU<span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="sku" id="skuInput">
                                        <button type="button" id="generateSku" class="btn btn-outline-primary">Generate</button>
                                    </div>
                                </div>

                                <!-- Barcode Symbology -->
                                <div class="row">
                                    <div class="col-sm-6">
                                        <label class="form-label">Barcode Symbology <span class="text-danger"></span></label>
                                        <select name="barcode_symbology" id="barcodeSymbology" class="form-control">
                                            <option>-- Select Symbology --</option>
                                            <optgroup label="General Purpose">
                                                <option value="code128">Code 128 - Compact, supports alphanumeric</option>
                                                <option value="code39">Code 39 - Simple, widely used</option>
                                            </optgroup>
                                            <optgroup label="Retail">
                                                <option value="upc-a">UPC-A - Retail products (12 digits)</option>
                                                <option value="ean-13">EAN-13 - International retail (13 digits)</option>
                                            </optgroup>
                                        </select>
                                        <small class="form-text text-muted">
                                            Choose a barcode type based on your industry (e.g. retail → UPC/EAN).
                                        </small>
                                    </div>

                                    <!-- Barcode Input + Preview -->
                                    <div class="col-sm-6">
                                        <label class="form-label">Barcode</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="barcodeInput" name="barcode" placeholder="">
                                            <button type="button" class="btn btn-outline-primary" id="generateBarcode">Generate</button>
                                        </div>
                                        <small class="form-text text-muted">
                                            Select symbology or click Generate to create a barcode
                                        </small>
                                        <!-- Preview -->
                                        <div id="barcodeSection" class="mt-3 text-center" style="display: none;">
                                            <div id="barcodeLabel" class="barcode-box">
                                                <div id="barcodeLabelTitle" class="text-truncate fw-semibold mb-1 small text-dark" style="max-width: 260px; margin: 0 auto;"></div>
                                                <svg id="barcodePreview"></svg>
                                                <div id="barcodeLabelPrice" class="small fw-bold text-muted mt-1"></div>
                                            </div>
                                            <div class="mt-2 d-flex justify-content-center gap-2">
                                                <button type="button" id="printBarcodeBtn" class="btn btn-sm btn-primary">
                                                    <i class="ti ti-printer me-1"></i> Print Label
                                                </button>
                                                <button type="button" id="downloadBarcode" class="btn btn-sm btn-outline-secondary">
                                                    <i class="ti ti-download me-1"></i> Download Label
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Category - Changed to native select -->
                                <div class="col-sm-6">
                                    <label class="form-label">Category <span class="text-danger">*</span></label>
                                    <select class="form-control" name="category_id" id="category_id" style="appearance: auto !important;">
                                        <option value="">Loading...</option>
                                    </select>
                                    <small>
                                        <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#quickAddCategoryModal" class="text-primary fw-medium"><i class="ti ti-plus me-1"></i>Add New Category</a>
                                    </small>
                                </div>

                                <!-- Sub Category - Changed to native select -->
                                <div class="col-sm-6">
                                    <label class="form-label">Sub Category</label>
                                    <select class="form-control" name="subcategory_id" id="subcategory_id" style="appearance: auto !important;">
                                        <option value="">Select Category First</option>
                                    </select>
                                    <small>
                                        <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#quickAddSubcategoryModal" class="text-primary fw-medium"><i class="ti ti-plus me-1"></i>Add New Sub Category</a>
                                    </small>
                                </div>

                                <!-- Brand - Changed to native select -->
                                <div class="col-sm-6">
                                    <label class="form-label">Brand</label>
                                    <select class="form-control" name="brand_id" id="brandSelect" style="appearance: auto !important;">
                                        <option value="">Select Brand</option>
                                    </select>
                                    <small class="form-text text-muted">
                                        <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#quickAddBrandModal" id="addBrandLink" class="text-primary fw-medium"><i class="ti ti-plus me-1"></i>Add new brand</a>
                                    </small>
                                </div>

                                <!-- Unit - Changed to native select -->
                                <div class="col-sm-6">
                                    <label class="form-label">Unit<span class="text-danger">*</span></label>
                                    <select class="form-control" name="unit" style="appearance: auto !important;">
                                        <option value="pcs">Pcs</option>
                                        <option value="kg">Kg</option>
                                        <option value="l">L</option>
                                        <option value="box">Box</option>
                                        <option value="dz">Dozen</option>
                                    </select>
                                </div>

                                <!-- Sales Channel - Changed to native select -->
                                <div class="col-sm-6">
                                    <label class="form-label">Sales Channel</label>
                                    <select class="form-control" name="sales_channel" style="appearance: auto !important;">
                                        <option value="pos">POS</option>
                                        <option value="online">Online</option>
                                        <option value="both">Both</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mt-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Pricing & Stocks -->
                <div class="accordion-item border mb-4">
                    <h2 class="accordion-header">
                        <div class="accordion-button bg-white" data-bs-toggle="collapse" data-bs-target="#pricingCollapse">
                            <h5><i class="fa fa-gear text-primary me-2"></i> Stock Settings</h5>
                        </div>
                    </h2>
                    <div id="pricingCollapse" class="accordion-collapse collapse show">
                        <div class="accordion-body border-top">
                            <div class="row">
                                <div class="col-sm-6">
                                    <label class="form-label">Price</label>
                                    <input type="number" step="0.01" class="form-control" name="price" value="0">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Cost</label>
                                    <input type="number" step="0.01" class="form-control" name="cost" value="0">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" class="form-control" name="quantity" value="0">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Reorder Level</label>
                                    <input type="number" class="form-control" name="reorder_level">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Discount Type</label>
                                    <select class="form-control" name="discount_type" style="appearance: auto !important;">
                                        <option value="none">None</option>
                                        <option value="percent">Percentage</option>
                                        <option value="fixed">Fixed</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Discount Value</label>
                                    <input type="number" class="form-control" name="discount_value">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Tax Type</label>
                                    <select class="form-control" name="tax_type" style="appearance: auto !important;">
                                        <option value="exclusive">Exclusive</option>
                                        <option value="inclusive">Inclusive</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Tax Rate</label>
                                    <select class="form-control" name="tax_rate" style="appearance: auto !important;">
                                        <option value="0">0%</option>
                                        <option value="5">5%</option>
                                        <option value="8">8%</option>
                                        <option value="16">16%</option>
                                        <option value="18">18%</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Images -->
                <div class="accordion-item border mb-4">
                    <h2 class="accordion-header">
                        <div class="accordion-button bg-white" data-bs-toggle="collapse" data-bs-target="#imagesCollapse">
                            <h5><i data-feather="image" class="text-primary me-2"></i> Images</h5>
                        </div>
                    </h2>
                    <div id="imagesCollapse" class="accordion-collapse collapse show">
                        <div class="accordion-body border-top">
                            <input type="file" class="form-control" name="images[]" multiple>
                        </div>
                    </div>
                </div>

                <!-- 4. Custom Fields -->
                <div class="accordion-item border mb-4">
                    <h2 class="accordion-header">
                        <div class="accordion-button bg-white" data-bs-toggle="collapse" data-bs-target="#customCollapse">
                            <h5><i data-feather="list" class="text-primary me-2"></i> Custom Fields <small>(Optional)</small></h5>
                        </div>
                    </h2>
                    <div id="customCollapse" class="accordion-collapse collapse show">
                        <div class="accordion-body border-top">
                            <div class="row">
                                <div class="col-sm-6">
                                    <label class="form-label">Warranty</label>
                                    <input type="text" class="form-control" name="warranty">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Manufacturer</label>
                                    <input type="text" class="form-control" name="manufacturer">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Manufactured Date</label>
                                    <input type="date" class="form-control" name="manufactured_date">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Expiry Date</label>
                                    <input type="date" class="form-control" name="expiry_date">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Supplier</label>
                                    <select class="form-control" name="supplier_id" id="supplierSelect" style="appearance: auto !important;">
                                        <option value="">Select Supplier</option>
                                    </select>
                                    <small class="form-text text-muted">
                                        <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#quickAddSupplierModal" id="addSupplierLink" class="text-primary fw-medium"><i class="ti ti-plus me-1"></i>Add New Supplier</a>
                                    </small>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Tags</label>
                                    <input type="text" class="form-control" name="tags" placeholder="e.g. fast-selling, featured">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Weight (kg)</label>
                                    <input type="number" step="0.01" class="form-control" name="weight">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Dimensions (L x W x H cm)</label>
                                    <input type="text" class="form-control" name="dimensions">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" name="status" style="appearance: auto !important;">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                        <option value="draft">Draft</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                </div>
            </div>

            <!-- Buttons -->
            <div class="d-flex justify-content-end mt-3">
                <button type="reset" class="btn btn-secondary me-2">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Product</button>
            </div>
        </form>
    </div>
    <?php include_once 'inc/small-footer.php'; ?>
</div>

<style>
    .barcode-box {
        display: inline-block;
        background: #fff;
        padding: 15px 25px;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    #barcodePreview {
        display: block;
        margin: 0 auto;
    }

    #barcodePreview text {
        font-family: 'Arial', sans-serif;
        font-size: 16px;
        text-anchor: middle;
    }
</style>

<!-- Quick Add Category Modal -->
<div class="modal fade" id="quickAddCategoryModal" tabindex="-1" aria-labelledby="quickAddCategoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickAddCategoryLabel"><i class="ti ti-category me-2 text-primary"></i>Quick Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddCategoryForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="modalCatName" placeholder="e.g. Beverages" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input type="text" class="form-control" name="slug" id="modalCatSlug" placeholder="Auto-generated if left blank">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="status" id="modalCatStatus" checked value="1">
                        <label class="form-check-label" for="modalCatStatus">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveCategory">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="catSpin"></span>
                        Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Subcategory Modal -->
<div class="modal fade" id="quickAddSubcategoryModal" tabindex="-1" aria-labelledby="quickAddSubcategoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickAddSubcategoryLabel"><i class="ti ti-sitemap me-2 text-primary"></i>Quick Add Sub Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddSubcategoryForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Parent Category <span class="text-danger">*</span></label>
                        <select class="form-select" name="modal_category_id" id="modalSubcatParent" required>
                            <option value="">Select Parent Category</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sub Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="subcategory_name" id="modalSubcatName" placeholder="e.g. Soft Drinks" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="modalSubcatDesc" rows="2" placeholder="Optional description"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="status" id="modalSubcatStatus" checked value="1">
                        <label class="form-check-label" for="modalSubcatStatus">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveSubcat">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="subcatSpin"></span>
                        Save Sub Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Brand Modal -->
<div class="modal fade" id="quickAddBrandModal" tabindex="-1" aria-labelledby="quickAddBrandLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickAddBrandLabel"><i class="ti ti-tag me-2 text-primary"></i>Quick Add Brand</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddBrandForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="modalBrandName" placeholder="e.g. Coca-Cola" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2" placeholder="Optional description"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="status" id="modalBrandStatus" checked value="1">
                        <label class="form-check-label" for="modalBrandStatus">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveBrand">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="brandSpin"></span>
                        Save Brand
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Supplier Modal -->
<div class="modal fade" id="quickAddSupplierModal" tabindex="-1" aria-labelledby="quickAddSupplierLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickAddSupplierLabel"><i class="ti ti-user-plus me-2 text-primary"></i>Quick Add Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddSupplierForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="modalSupplierName" placeholder="e.g. Apex Wholesale Distributors" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label">Phone Number</label>
                            <input type="text" class="form-control" name="phone" id="modalSupplierPhone" placeholder="e.g. 0712345678">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" id="modalSupplierEmail" placeholder="supplier@example.com">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label">City / Town</label>
                            <input type="text" class="form-control" name="city" id="modalSupplierCity" placeholder="e.g. Nairobi">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Physical Address</label>
                            <input type="text" class="form-control" name="address" id="modalSupplierAddress" placeholder="e.g. Industrial Area">
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="status" id="modalSupplierStatus" checked value="1">
                        <label class="form-check-label" for="modalSupplierStatus">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveSupplier">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="supplierSpin"></span>
                        Save Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once 'inc/footer.php'; ?>

<script src="<?= url('assets/js/JsBarcode.all.min.js') ?>"></script>
<script src="<?= url('assets/js/html2canvas.min.js') ?>"></script>

<script>
$(document).ready(function () {
    // ==========================================
    // 1. AUTO-GENERATE SLUG
    // ==========================================
    $('input[name="name"]').on('input', function() {
        const productName = $(this).val();
        let slug = productName
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .trim();
        
        $('input[name="slug"]').val(slug);
    });

    // ==========================================
    // 2. GENERATE SKU
    // ==========================================
    function randomString(length) {
        let chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }

    $('#generateSku').on('click', function () {
        let datePart = new Date().toISOString().slice(0,10).replace(/-/g,'');
        let randomPart = randomString(5);
        let sku = "SKU-" + datePart + "-" + randomPart;
        $('#skuInput').val(sku);
    });

    // ==========================================
    // 3. GENERATE BARCODE & PRINT/PREVIEW
    // ==========================================
    $('#generateBarcode').on('click', function () {
        let symbology = $('#barcodeSymbology').val();
        if (!symbology || symbology === '-- Select Symbology --') {
            symbology = 'code128';
            $('#barcodeSymbology').val('code128');
        }

        let finalCode = '';

        if (symbology === 'upc-a') {
            let base = '';
            for (let i = 0; i < 11; i++) base += Math.floor(Math.random() * 10);
            finalCode = base + computeUPCACheckDigit(base);
        } else if (symbology === 'ean-13') {
            let base = '';
            for (let i = 0; i < 12; i++) base += Math.floor(Math.random() * 10);
            finalCode = base + computeEAN13CheckDigit(base);
        } else {
            // Numeric Code 128
            const chars = '0123456789';
            for (let i = 0; i < 12; i++) {
                finalCode += chars.charAt(Math.floor(Math.random() * chars.length));
            }
        }

        $('#barcodeInput').val(finalCode);
        renderBarcode(finalCode, symbology);
    });

    // UPC-A Check Digit
    function computeUPCACheckDigit(base) {
        let sum = 0;
        for (let i = 0; i < base.length; i++) {
            let digit = parseInt(base[i], 10);
            sum += (i % 2 === 0) ? digit * 3 : digit;
        }
        return (10 - (sum % 10)) % 10;
    }

    // EAN-13 Check Digit
    function computeEAN13CheckDigit(base) {
        let sum = 0;
        for (let i = 0; i < base.length; i++) {
            let digit = parseInt(base[i], 10);
            sum += (i % 2 === 0) ? digit : digit * 3;
        }
        return (10 - (sum % 10)) % 10;
    }

    // Render Barcode
    function renderBarcode(code, symbology) {
        code = $.trim(code);
        if (!code) {
            $("#barcodeSection").hide();
            return;
        }

        if (!symbology || symbology === '-- Select Symbology --') {
            symbology = 'code128';
            $('#barcodeSymbology').val('code128');
        }

        let format = symbology;
        if (symbology === 'upc-a') format = 'upc';
        if (symbology === 'ean-13') format = 'ean13';

        // Update label metadata
        const pName = $.trim($('input[name="name"]').val());
        $('#barcodeLabelTitle').text(pName || 'Product Barcode');

        const pPrice = $.trim($('input[name="selling_price"]').val());
        if (pPrice && !isNaN(pPrice)) {
            $('#barcodeLabelPrice').text('Price: KES ' + parseFloat(pPrice).toLocaleString());
        } else {
            $('#barcodeLabelPrice').text('');
        }

        $("#barcodePreview").empty();
        if (typeof JsBarcode !== 'undefined') {
            try {
                JsBarcode("#barcodePreview", code, {
                    format: format,
                    lineColor: "#000",
                    width: 2,
                    height: 65,
                    displayValue: true,
                    fontSize: 15,
                    textMargin: 6,
                    margin: 8,
                    background: "#ffffff"
                });
                $("#barcodeSection").show();
            } catch (err) {
                console.warn('JsBarcode primary format failed, falling back to code128:', err);
                try {
                    JsBarcode("#barcodePreview", code, {
                        format: "code128",
                        lineColor: "#000",
                        width: 2,
                        height: 65,
                        displayValue: true,
                        fontSize: 15,
                        textMargin: 6,
                        margin: 8,
                        background: "#ffffff"
                    });
                    $("#barcodeSection").show();
                } catch (e2) {
                    console.error("Barcode rendering failed:", e2);
                }
            }
        } else {
            console.error("JsBarcode library not detected");
        }
    }

    // Manual barcode input updates preview
    $('#barcodeInput').on('input', function () {
        const val = $(this).val().trim();
        const symbology = $('#barcodeSymbology').val();
        renderBarcode(val, symbology);
    });

    $('#barcodeSymbology').on('change', function () {
        const val = $('#barcodeInput').val().trim();
        if (val) {
            renderBarcode(val, $(this).val());
        }
    });

    // Update barcode title and price dynamically if changed
    $('input[name="name"], input[name="selling_price"]').on('input', function() {
        const val = $('#barcodeInput').val().trim();
        if (val && $('#barcodeSection').is(':visible')) {
            renderBarcode(val, $('#barcodeSymbology').val());
        }
    });

    // Print Barcode Label Ready for Printing
    $('#printBarcodeBtn').on('click', function () {
        const svgEl = document.getElementById('barcodePreview');
        if (!svgEl || !svgEl.innerHTML) {
            alert('Please generate or enter a barcode first.');
            return;
        }

        const titleText = $('#barcodeLabelTitle').text() || 'Product Label';
        const priceText = $('#barcodeLabelPrice').text() || '';
        const barcodeCode = $('#barcodeInput').val().trim();

        const printWin = window.open('', '_blank', 'width=450,height=400');
        printWin.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Print Barcode - ${titleText}</title>
                <style>
                    body {
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                        margin: 0;
                        padding: 20px;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        background: #fff;
                        color: #000;
                    }
                    .no-print {
                        margin-bottom: 20px;
                    }
                    .no-print button {
                        padding: 7px 18px;
                        font-size: 13px;
                        font-weight: 600;
                        cursor: pointer;
                        border-radius: 5px;
                    }
                    .btn-print {
                        background: #176FB8;
                        color: #fff;
                        border: none;
                    }
                    .btn-close {
                        background: #f1f5f9;
                        color: #334155;
                        border: 1px solid #cbd5e1;
                        margin-left: 8px;
                    }
                    .barcode-card {
                        text-align: center;
                        border: 1.5px dashed #475569;
                        padding: 12px 20px;
                        border-radius: 8px;
                        display: inline-block;
                        max-width: 320px;
                    }
                    .barcode-title {
                        font-size: 13px;
                        font-weight: 700;
                        margin-bottom: 5px;
                        word-break: break-word;
                    }
                    .barcode-price {
                        font-size: 13px;
                        font-weight: 700;
                        margin-top: 5px;
                    }
                    @media print {
                        body { padding: 0; }
                        .no-print { display: none !important; }
                        .barcode-card { border: none; padding: 5px; }
                        @page { margin: 5mm; }
                    }
                </style>
            </head>
            <body>
                <div class="no-print">
                    <button class="btn-print" onclick="window.print()">🖨️ Print Label</button>
                    <button class="btn-close" onclick="window.close()">Close</button>
                </div>
                <div class="barcode-card">
                    <div class="barcode-title">${titleText}</div>
                    ${svgEl.outerHTML}
                    ${priceText ? `<div class="barcode-price">${priceText}</div>` : ''}
                </div>
                <script>
                    window.onload = function() {
                        setTimeout(function(){ window.print(); }, 250);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWin.document.close();
    });

    // Download Barcode Label
    $("#downloadBarcode").on("click", function () {
        const label = document.querySelector("#barcodeLabel");
        if (typeof html2canvas !== 'undefined') {
            html2canvas(label, { backgroundColor: "#ffffff", scale: 3 }).then(canvas => {
                let link = document.createElement("a");
                const pName = ($('#barcodeLabelTitle').text() || 'barcode').toLowerCase().replace(/[^a-z0-9]/g, '-');
                link.download = pName + "-barcode.png";
                link.href = canvas.toDataURL("image/png");
                link.click();
            }).catch(err => {
                console.error("html2canvas error:", err);
                alert("Could not generate download. Please try again.");
            });
        } else {
            alert("html2canvas library not loaded. Please check your includes.");
        }
    });

    // ==========================================
    // 4. LOAD CATEGORIES
    // ==========================================
    $.ajax({
        url: 'get_categories.php',
        type: 'GET',
        dataType: 'json',
        success: function (res) {
            if (res.success) {
                let $cat = $('#category_id');
                $cat.empty().append('<option value="">Select Category</option>');
                res.data.forEach(cat => {
                    $cat.append(`<option value="${cat.id}">${cat.name}</option>`);
                });
            }
        },
        error: function() {
            $('#category_id').empty().append('<option value="">Failed to load categories</option>');
        }
    });

    // ==========================================
    // 5. LOAD SUBCATEGORIES
    // ==========================================
    $('#category_id').on('change', function () {
        let categoryId = $(this).val();
        let $subcat = $('#subcategory_id');

        if (!categoryId) {
            $subcat.empty().append('<option value="">Select Sub Category</option>');
            return;
        }

        $subcat.empty().append('<option value="">Loading...</option>');

        $.ajax({
            url: 'get_subcategory.php',
            type: 'POST',
            data: { category_id: categoryId },
            dataType: 'json',
            success: function (res) {
                $subcat.empty().append('<option value="">Select Sub Category</option>');
                if (res.success) {
                    res.data.forEach(sub => {
                        $subcat.append(`<option value="${sub.id}">${sub.name}</option>`);
                    });
                }
            },
            error: function() {
                $subcat.empty().append('<option value="">Failed to load subcategories</option>');
            }
        });
    });

    // ==========================================
    // 6. LOAD BRANDS
    // ==========================================
    function loadBrands() {
        const $brandSelect = $('[name="brand_id"]');
        $brandSelect.empty().append('<option value="">Loading brands...</option>');

        $.getJSON('get_brand.php', function(res) {
            if (res.success) {
                $brandSelect.empty().append('<option value="">Select Brand</option>');
                
                if (Array.isArray(res.data)) {
                    res.data.forEach(brand => {
                        $brandSelect.append(
                            $('<option>', { value: brand.id, text: brand.name })
                        );
                    });
                } else if (res.data && typeof res.data === 'object') {
                    const brand = res.data;
                    $brandSelect.append(
                        $('<option>', { value: brand.id, text: brand.name })
                    );
                }
            } else {
                $brandSelect.empty().append('<option value="">Failed to load brands</option>');
                if (window.AppAlert) {
                    AppAlert.error(res.message || "Failed to load brands");
                }
            }
        }).fail(function(error) {
            console.error("Error loading brands:", error);
            $brandSelect.empty().append('<option value="">Failed to load brands</option>');
            if (window.AppAlert) {
                AppAlert.error("Failed to load brands");
            }
        });
    }
    loadBrands();

    // ==========================================
    // 7. LOAD SUPPLIERS
    // ==========================================
    function loadSuppliers(selectedId) {
        const $supplierSelect = $('[name="supplier_id"]');
        $supplierSelect.empty().append('<option value="">Loading suppliers...</option>');

        $.getJSON('get_suppliers.php', function(res) {
            if (res.success) {
                $supplierSelect.empty().append('<option value="">Select Supplier</option>');
                if (Array.isArray(res.data) && res.data.length > 0) {
                    res.data.forEach(supplier => {
                        $supplierSelect.append(
                            $('<option>', { value: supplier.id, text: supplier.name })
                        );
                    });
                } else {
                    $supplierSelect.empty().append('<option value="">No suppliers yet (Add below)</option>');
                }
                if (selectedId) {
                    $supplierSelect.val(selectedId);
                }
            } else {
                $supplierSelect.empty().append('<option value="">Select Supplier</option>');
            }
        }).fail(function() {
            $supplierSelect.empty().append('<option value="">Failed to load suppliers</option>');
        });
    }
    loadSuppliers();

    // ==========================================
    // 8. FORM SUBMISSION - FIXED
    // ==========================================
    $('.add-product-form').on('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        var formData = new FormData(this);
        
        // Show loading state on submit button
        var $submitBtn = $(this).find('button[type="submit"]');
        var originalText = $submitBtn.text();
        $submitBtn.attr('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Saving...');
        
        // Send AJAX request
        $.ajax({
            url: 'create_product.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(response) {
                // Reset button
                $submitBtn.attr('disabled', false).text(originalText);
                
                if(response.status === 'success') {
                    // Show the same modern success dialog used for quick-add brand/category.
                    if (window.AppAlert) {
                        AppAlert.success('Product added successfully!', 'Success');
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Success', text: 'Product added successfully!', confirmButtonText: 'OK' });
                    } else if (window.__vcNativeAlert) {
                        window.__vcNativeAlert('Product added successfully!');
                    } else {
                        showToast('Product added successfully!', 'success');
                    }
                    
                    // Reset form
                    $('.add-product-form')[0].reset();
                    
                    // Reset select elements to default
                    $('select').each(function() {
                        $(this).val('').trigger('change');
                    });
                    
                    // Clear barcode preview
                    $('#barcodeSection').hide();
                    $('#barcodeInput').val('');
                    $('#barcodePreview').empty();
                    
                    // Reload after short delay to refresh the page
                    /*
                    setTimeout(function() {
                        location.reload();
                    }, 1500);*/
                } else {
                    // Show error message
                    var errorMsg = response.message || 'Failed to add product';
                    showToast(errorMsg, 'error');
                    console.error('Error Details:', response);
                }
            },
            error: function(xhr, status, error) {
                // Reset button
                $submitBtn.attr('disabled', false).text(originalText);
                
                // Show error
                var errorMsg = 'AJAX Error: ' + error;
                if (window.AppAlert) {
                    AppAlert.error(errorMsg);
                } else {
                    alert('Error: ' + errorMsg);
                }
                console.error('XHR Response:', xhr.responseText);
            }
        });
    });

    // ==========================================
    // 9. CANCEL BUTTON - Reset Form
    // ==========================================
    $('button[type="reset"]').on('click', function(e) {
        e.preventDefault();
        
        // Reset the form
        $('.add-product-form')[0].reset();
        
        // Reset selects
        $('select').each(function() {
            $(this).val('').trigger('change');
        });
        
        // Clear barcode
        $('#barcodeSection').hide();
        $('#barcodeInput').val('');
        $('#barcodePreview').empty();
        
        // Reset slug
        $('input[name="slug"]').val('');
        
        if (window.AppAlert) {
            AppAlert.info('Form has been reset');
        }
    });

    // ==========================================
    // 10. QUICK ADD MODALS HANDLERS
    // ==========================================

    // Auto-populate parent category in subcategory modal when shown
    $('#quickAddSubcategoryModal').on('show.bs.modal', function() {
        const currentCatId = $('#category_id').val();
        const $parentSelect = $('#modalSubcatParent');
        $parentSelect.empty().append('<option value="">Select Parent Category</option>');
        
        // Copy options from main category select
        $('#category_id option').each(function() {
            const val = $(this).val();
            const text = $(this).text();
            if (val) {
                $parentSelect.append($('<option>', {
                    value: val,
                    text: text
                }));
            }
        });

        if (currentCatId) {
            $parentSelect.val(currentCatId);
        }
    });

    // Category name to slug in modal
    $('#modalCatName').on('input', function() {
        const slug = $(this).val().toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').trim();
        $('#modalCatSlug').val(slug);
    });

    // Submit Category Modal
    $('#quickAddCategoryForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveCategory');
        const $spin = $('#catSpin');
        
        const catName = $.trim($('#modalCatName').val());
        const catSlug = $.trim($('#modalCatSlug').val());
        const catStatus = $('#modalCatStatus').is(':checked') ? 1 : 0;

        if (!catName) {
            alert('Please enter a category name');
            $('#modalCatName').focus();
            return;
        }

        $btn.prop('disabled', true);
        $spin.removeClass('d-none');

        $.ajax({
            url: 'add_category.php',
            type: 'POST',
            data: {
                name: catName,
                category_name: catName,
                slug: catSlug,
                status: catStatus
            },
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                if (res.success) {
                    // Add to main category select and select it
                    const newOpt = new Option(res.name, res.id, true, true);
                    $('#category_id').append(newOpt).val(res.id).trigger('change');
                    
                    // Hide modal and reset form
                    $('#quickAddCategoryModal').modal('hide');
                    $('#quickAddCategoryForm')[0].reset();
                    
                    if (window.AppAlert) {
                        AppAlert.success('Category added successfully!', 'Success');
                    } else {
                        alert('Category added successfully!');
                    }
                } else {
                    alert(res.message || 'Failed to add category');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                alert('Error adding category. Please try again.');
            }
        });
    });

    // Submit Sub Category Modal
    $('#quickAddSubcategoryForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveSubcat');
        const $spin = $('#subcatSpin');
        
        const catId = $('#modalSubcatParent').val() || $('#category_id').val();
        const subcatName = $.trim($('#modalSubcatName').val());
        const subcatDesc = $.trim($('#modalSubcatDesc').val() || '');
        const subcatStatus = $('#modalSubcatStatus').is(':checked') ? 1 : 0;

        if (!catId) {
            alert('Please select a parent category');
            $('#modalSubcatParent').focus();
            return;
        }

        if (!subcatName) {
            alert('Please enter a sub category name');
            $('#modalSubcatName').focus();
            return;
        }

        $btn.prop('disabled', true);
        $spin.removeClass('d-none');

        $.ajax({
            url: 'add_subcategory.php',
            type: 'POST',
            data: {
                category_id: catId,
                parent_category_id: catId,
                modal_category_id: catId,
                name: subcatName,
                subcategory_name: subcatName,
                description: subcatDesc,
                status: subcatStatus
            },
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                if (res.success) {
                    // Ensure main category matches parent
                    if ($('#category_id').val() != catId) {
                        $('#category_id').val(catId);
                    }
                    
                    // Add to subcategory select and select it
                    const $mainSubcat = $('#subcategory_id');
                    const newOpt = new Option(res.name, res.id, true, true);
                    $mainSubcat.append(newOpt).val(res.id);
                    
                    // Hide modal and reset form
                    $('#quickAddSubcategoryModal').modal('hide');
                    $('#quickAddSubcategoryForm')[0].reset();
                    
                    if (window.AppAlert) {
                        AppAlert.success('Sub Category added successfully!', 'Success');
                    } else {
                        alert('Sub Category added successfully!');
                    }
                } else {
                    alert(res.message || 'Failed to add subcategory');
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                let msg = 'Error adding subcategory. Please try again.';
                try {
                    let err = JSON.parse(xhr.responseText);
                    if (err && err.message) msg = err.message;
                } catch(e) {}
                alert(msg);
            }
        });
    });

    // Submit Brand Modal
    $('#quickAddBrandForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveBrand');
        const $spin = $('#brandSpin');
        
        const brandName = $.trim($('#modalBrandName').val());
        const brandDesc = $.trim($('[name="description"]', this).val() || '');
        const brandStatus = $('#modalBrandStatus').is(':checked') ? 1 : 0;

        if (!brandName) {
            alert('Please enter a brand name');
            $('#modalBrandName').focus();
            return;
        }

        $btn.prop('disabled', true);
        $spin.removeClass('d-none');

        $.ajax({
            url: 'add_brand.php',
            type: 'POST',
            data: {
                name: brandName,
                brand_name: brandName,
                description: brandDesc,
                status: brandStatus
            },
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                if (res.success) {
                    // Add to brand select and select it
                    const newOpt = new Option(res.name, res.id, true, true);
                    $('[name="brand_id"]').append(newOpt).val(res.id);
                    
                    // Hide modal and reset form
                    $('#quickAddBrandModal').modal('hide');
                    $('#quickAddBrandForm')[0].reset();
                    
                    if (window.AppAlert) {
                        AppAlert.success('Brand added successfully!', 'Success');
                    } else {
                        alert('Brand added successfully!');
                    }
                } else {
                    alert(res.message || 'Failed to add brand');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                alert('Error adding brand. Please try again.');
            }
        });
    });

    // ==========================================
    // 12. SUBMIT SUPPLIER MODAL (IN-PAGE PROCESSING)
    // ==========================================
    $('#quickAddSupplierForm').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveSupplier');
        const $spin = $('#supplierSpin');

        const supplierName = $.trim($('#modalSupplierName').val());
        if (!supplierName) {
            alert('Please enter a supplier name');
            $('#modalSupplierName').focus();
            return;
        }

        $btn.prop('disabled', true);
        $spin.removeClass('d-none');

        $.ajax({
            url: 'get_suppliers.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');

                if (res.success) {
                    // Add new option and select it
                    const newOpt = new Option(res.name, res.id, true, true);
                    $('[name="supplier_id"]').append(newOpt).val(res.id);

                    // Close modal and reset form
                    $('#quickAddSupplierModal').modal('hide');
                    $('#quickAddSupplierForm')[0].reset();

                    if (window.AppAlert) {
                        AppAlert.success('Supplier added successfully!', 'Success');
                    } else if (typeof showToast === 'function') {
                        showToast('Supplier added successfully!');
                    } else {
                        alert('Supplier added successfully!');
                    }
                } else {
                    alert(res.message || 'Failed to add supplier');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                $spin.addClass('d-none');
                alert('Error adding supplier. Please try again.');
            }
        });
    });
});

</script>;

</script>;

</script>>