<?php
/**
 * V-Commerce - Service Catalog & Pricing Management
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Fetch categories
$catStmt = $pdo->prepare("SELECT * FROM service_categories WHERE tenant_id = ? ORDER BY name ASC");
$catStmt->execute([$tenant_id]);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all services
$srvStmt = $pdo->prepare("
    SELECT s.*, c.name as category_name, c.icon as category_icon 
    FROM services s 
    LEFT JOIN service_categories c ON s.category_id = c.id 
    WHERE s.tenant_id = ? 
    ORDER BY s.id DESC
");
$srvStmt->execute([$tenant_id]);
$services = $srvStmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$totalServices = count($services);
$activeServices = count(array_filter($services, fn($s) => $s['is_active'] == 1));
$totalCategories = count($categories);
$avgPrice = $totalServices > 0 ? (array_sum(array_column($services, 'price')) / $totalServices) : 0;
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold"><i class="ti ti-tools text-primary me-2"></i>Service Catalog</h4>
                    <h6>Manage services, repair offerings, laundry packages &amp; pricing</h6>
                </div>
            </div>
            <div class="page-btn d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalCategory">
                    <i class="ti ti-folder-plus me-1"></i>Manage Categories
                </button>
                <button type="button" class="btn btn-primary" onclick="openServiceModal()">
                    <i class="ti ti-circle-plus me-1"></i>Add New Service
                </button>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Total Services</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $totalServices ?></h3>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-tools fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Active Offerings</span>
                            <h3 class="fw-bold mb-0 text-success"><?= $activeServices ?></h3>
                        </div>
                        <div class="rounded-3 p-3 bg-success-subtle text-success">
                            <i class="ti ti-check fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Service Categories</span>
                            <h3 class="fw-bold mb-0 text-info"><?= $totalCategories ?></h3>
                        </div>
                        <div class="rounded-3 p-3 bg-info-subtle text-info">
                            <i class="ti ti-category fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Avg Base Price</span>
                            <h3 class="fw-bold mb-0 text-warning">KES <?= number_format($avgPrice, 0) ?></h3>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-currency-dollar fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="ti ti-search text-muted"></i></span>
                            <input type="text" id="serviceSearchInput" class="form-control border-start-0" placeholder="Search service name, code, description...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select id="categoryFilterSelect" class="form-select">
                            <option value="">All Categories (<?= $totalCategories ?>)</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="pricingTypeFilterSelect" class="form-select">
                            <option value="">All Pricing Models</option>
                            <option value="fixed">Fixed Price</option>
                            <option value="unit">Per Unit / Weight (e.g. Kg)</option>
                            <option value="hourly">Hourly Rate</option>
                            <option value="custom">Custom / Quote Inspection</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Services Table Card -->
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="servicesTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Service Name</th>
                                <th>Category</th>
                                <th>Pricing Model</th>
                                <th>Rate / Price</th>
                                <th>Turnaround Time</th>
                                <th class="text-center">Status</th>
                                <th class="text-end" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="servicesTableBody">
                            <?php if (empty($services)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="ti ti-tool-off fs-40 text-secondary mb-2 d-block"></i>
                                    <h5>No Services Defined Yet</h5>
                                    <p class="small mb-3">Add your first service offering (e.g., Wash & Fold, Screen Replacement, Oil Change) to start taking job cards.</p>
                                    <button class="btn btn-primary btn-sm" onclick="openServiceModal()"><i class="ti ti-plus me-1"></i>Add First Service</button>
                                </td>
                            </tr>
                            <?php else: 
                                $idx = 1;
                                foreach ($services as $srv):
                                    $pBadge = match($srv['pricing_type']) {
                                        'unit'    => '<span class="badge bg-info-subtle text-info border border-info-subtle"><i class="ti ti-scale me-1"></i>Per ' . htmlspecialchars($srv['unit_name'] ?: 'Unit') . '</span>',
                                        'hourly'  => '<span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="ti ti-clock me-1"></i>Hourly</span>',
                                        'custom'  => '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><i class="ti ti-calculator me-1"></i>Quote / Custom</span>',
                                        default   => '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="ti ti-tag me-1"></i>Fixed Price</span>',
                                    };
                            ?>
                            <tr class="service-row" data-cat-id="<?= $srv['category_id'] ?>" data-pricing="<?= $srv['pricing_type'] ?>" data-name="<?= strtolower(htmlspecialchars($srv['name'])) ?>" data-code="<?= strtolower(htmlspecialchars($srv['code'])) ?>">
                                <td><?= $idx++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm bg-primary-subtle text-primary rounded-3 me-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                            <i class="ti <?= !empty($srv['category_icon']) ? htmlspecialchars($srv['category_icon']) : 'ti-tool' ?> fs-18"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($srv['name']) ?></div>
                                            <span class="badge bg-light text-muted border font-11"><?= htmlspecialchars($srv['code']) ?></span>
                                            <?php if (!empty($srv['description'])): ?>
                                                <small class="text-muted d-block text-truncate" style="max-width: 250px;"><?= htmlspecialchars($srv['description']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="ti <?= !empty($srv['category_icon']) ? htmlspecialchars($srv['category_icon']) : 'ti-folder' ?> me-1 text-primary"></i>
                                        <?= htmlspecialchars($srv['category_name'] ?? 'General') ?>
                                    </span>
                                </td>
                                <td><?= $pBadge ?></td>
                                <td>
                                    <span class="fw-bold text-dark fs-14">KES <?= number_format($srv['price'], 2) ?></span>
                                    <?php if ($srv['pricing_type'] === 'unit'): ?>
                                        <span class="small text-muted">/ <?= htmlspecialchars($srv['unit_name']) ?></span>
                                    <?php elseif ($srv['pricing_type'] === 'hourly'): ?>
                                        <span class="small text-muted">/ hr</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="small text-muted"><i class="ti ti-clock-hour-4 me-1 text-primary"></i><?= htmlspecialchars($srv['estimated_duration'] ?: 'N/A') ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-block m-0">
                                        <input class="form-check-input srv-status-toggle" type="checkbox" role="switch" data-id="<?= $srv['id'] ?>" <?= $srv['is_active'] ? 'checked' : '' ?> style="cursor: pointer; width: 34px; height: 18px;">
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-icon" onclick='editService(<?= json_encode($srv) ?>)' title="Edit Service">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-icon" onclick="deleteService(<?= $srv['id'] ?>, '<?= addslashes(htmlspecialchars($srv['name'])) ?>')" title="Delete Service">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: ADD / EDIT SERVICE ================= -->
<div class="modal fade" id="modalService" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="serviceModalTitle"><i class="ti ti-tool text-primary me-2"></i>Add New Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="serviceForm">
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" name="service_id" id="form_service_id" value="">
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Service Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="form_service_name" class="form-control" placeholder="e.g. Wash &amp; Iron Suit, Screen Replacement, Oil Change" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Service Code</label>
                            <input type="text" name="code" id="form_service_code" class="form-control" placeholder="e.g. SRV-01 (Auto-generated if blank)">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="category_id" id="form_category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-secondary" type="button" onclick="openCategoryModalInline()" title="Quick Add Category">
                                    <i class="ti ti-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pricing Model <span class="text-danger">*</span></label>
                            <select name="pricing_type" id="form_pricing_type" class="form-select" onchange="toggleUnitField()">
                                <option value="fixed">Fixed Price (e.g. 500 KES flat)</option>
                                <option value="unit">Per Unit / Weight (e.g. per kg, per item)</option>
                                <option value="hourly">Hourly Rate (e.g. per hr)</option>
                                <option value="custom">Custom / Inspection Quote (TBD after assessment)</option>
                            </select>
                        </div>

                        <div class="col-md-4" id="unitNameContainer" style="display: none;">
                            <label class="form-label fw-semibold">Unit Label</label>
                            <input type="text" name="unit_name" id="form_unit_name" class="form-control" placeholder="e.g. kg, pair, piece">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Price / Rate (KES) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">KES</span>
                                <input type="number" step="0.01" min="0" name="price" id="form_service_price" class="form-control" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Estimated Turnaround</label>
                            <input type="text" name="estimated_duration" id="form_service_duration" class="form-control" placeholder="e.g. 2 hours, 24 hrs, 3 days">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Description / What's Included</label>
                            <textarea name="description" id="form_service_desc" rows="3" class="form-control" placeholder="Brief details about what this service entails, special precautions or included steps..."></textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="form_is_active" checked>
                                <label class="form-check-label fw-semibold" for="form_is_active">Active &amp; Available for Intake</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveServiceBtn"><i class="ti ti-check me-1"></i>Save Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL: CATEGORIES MANAGEMENT ================= -->
<div class="modal fade" id="modalCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-category text-primary me-2"></i>Service Categories</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Add Category Form -->
                <form id="categoryForm" class="mb-4 p-3 bg-light rounded-3 border">
                    <input type="hidden" name="action" value="save_category">
                    <input type="hidden" name="category_id" id="form_cat_id" value="">
                    <h6 class="fw-bold mb-3" id="catFormTitle"><i class="ti ti-plus text-primary me-1"></i>Add New Category</h6>
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="form_cat_name" class="form-control form-control-sm" placeholder="e.g. Dry Cleaning, Electronics, Garages" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Icon</label>
                            <select name="icon" id="form_cat_icon" class="form-select form-select-sm">
                                <option value="ti-tool">🛠️ Tool (ti-tool)</option>
                                <option value="ti-shirt">👕 Shirt / Laundry (ti-shirt)</option>
                                <option value="ti-device-mobile">📱 Mobile / Tech (ti-device-mobile)</option>
                                <option value="ti-car">🚗 Vehicle / Auto (ti-car)</option>
                                <option value="ti-scissors">✂️ Tailoring / Salon (ti-scissors)</option>
                                <option value="ti-home">🏠 Home &amp; Trade (ti-home)</option>
                                <option value="ti-sparkles">✨ Cleaning (ti-sparkles)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Description</label>
                            <input type="text" name="description" id="form_cat_desc" class="form-control form-control-sm" placeholder="Short description">
                        </div>
                        <div class="col-12 text-end mt-3">
                            <button type="button" class="btn btn-sm btn-secondary d-none" id="cancelCatEditBtn" onclick="resetCategoryForm()">Cancel</button>
                            <button type="submit" class="btn btn-sm btn-primary" id="saveCatBtn"><i class="ti ti-check me-1"></i>Save Category</button>
                        </div>
                    </div>
                </form>

                <!-- Existing Categories List -->
                <h6 class="fw-bold mb-2">Existing Categories</h6>
                <div class="list-group list-group-flush border rounded-3 overflow-hidden" id="categoriesListGroup">
                    <?php foreach ($categories as $c): ?>
                    <div class="list-group-item d-flex align-items-center justify-content-between p-3" id="cat_row_<?= $c['id'] ?>">
                        <div class="d-flex align-items-center">
                            <div class="rounded-3 p-2 bg-primary-subtle text-primary me-2">
                                <i class="ti <?= htmlspecialchars($c['icon'] ?: 'ti-tool') ?> fs-16"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-semibold fs-14"><?= htmlspecialchars($c['name']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($c['description'] ?: 'No description') ?></small>
                            </div>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary btn-icon" onclick='editCategory(<?= json_encode($c) ?>)'>
                                <i class="ti ti-edit"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-icon" onclick="deleteCategory(<?= $c['id'] ?>)">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
// Service Modern Notification Helper
const ServiceNotify = {
    toast: function(type, message, title = '') {
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
            Toast.fire({
                icon: type,
                title: title ? `<strong>${title}</strong><br>${message}` : message
            });
        } else if (typeof toastr !== 'undefined' && toastr[type]) {
            toastr[type](message);
        } else {
            console.log(`[${type}]`, message);
        }
    },
    success: function(msg, title = '') { this.toast('success', msg, title); },
    error: function(msg, title = '') { this.toast('error', msg, title); },
    warning: function(msg, title = '') { this.toast('warning', msg, title); },
    info: function(msg, title = '') { this.toast('info', msg, title); },
    confirm: function(options, onConfirm) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: options.title || 'Are you sure?',
                text: options.text || '',
                html: options.html || undefined,
                icon: options.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: options.confirmBtnColor || '#0284c7',
                cancelButtonColor: '#6b7280',
                confirmButtonText: options.confirmText || 'Yes, proceed',
                cancelButtonText: options.cancelText || 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    onConfirm();
                }
            });
        } else {
            if (confirm(options.title + (options.text ? '\n' + options.text : ''))) {
                onConfirm();
            }
        }
    }
};

$(document).ready(function() {
    // Live Search & Filters
    function filterServices() {
        var searchVal = $('#serviceSearchInput').val().toLowerCase().trim();
        var catVal = $('#categoryFilterSelect').val();
        var priceVal = $('#pricingTypeFilterSelect').val();

        $('.service-row').each(function() {
            var row = $(this);
            var rCat = row.data('cat-id').toString();
            var rPricing = row.data('pricing');
            var rName = row.data('name');
            var rCode = row.data('code');

            var matchSearch = !searchVal || rName.indexOf(searchVal) !== -1 || rCode.indexOf(searchVal) !== -1;
            var matchCat = !catVal || rCat === catVal;
            var matchPricing = !priceVal || rPricing === priceVal;

            if (matchSearch && matchCat && matchPricing) {
                row.show();
            } else {
                row.hide();
            }
        });
    }

    $('#serviceSearchInput').on('keyup', filterServices);
    $('#categoryFilterSelect').on('change', filterServices);
    $('#pricingTypeFilterSelect').on('change', filterServices);

    var openedFromServiceModal = false;

    // Save Service Form
    $('#serviceForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#saveServiceBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Service');
                if (res.success) {
                    $('#modalService').modal('hide');
                    ServiceNotify.success(res.message);
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Service');
                var err = 'An error occurred while saving service.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r && r.message) err = r.message;
                } catch(e) {}
                ServiceNotify.error(err);
            }
        });
    });

    // Save Category Form
    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#saveCatBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Category');
                if (res.success) {
                    ServiceNotify.success(res.message);

                    if (openedFromServiceModal) {
                        openedFromServiceModal = false;
                        $('#modalCategory').modal('hide');
                        $('#form_category_id').append(`<option value="${res.category_id}" selected>${res.name}</option>`);
                        $('#form_category_id').val(res.category_id);
                    } else {
                        setTimeout(function() { location.reload(); }, 600);
                    }
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Category');
                var err = 'Failed to save category.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r && r.message) err = r.message;
                } catch(e) {
                    if (xhr.responseText) {
                        console.error('Save category error raw response:', xhr.responseText);
                        var stripped = xhr.responseText.replace(/<[^>]+>/g, ' ').trim();
                        if (stripped.length > 0 && stripped.length < 250) {
                            err = stripped;
                        }
                    }
                }
                ServiceNotify.error(err);
            }
        });
    });

    // Status Toggle Switch
    $('.srv-status-toggle').on('change', function() {
        var srvId = $(this).data('id');
        $.post('ajax/services_handler.php', {
            action: 'toggle_service_active',
            service_id: srvId
        }, function(res) {
            if (res.success) {
                ServiceNotify.success(res.message);
            }
        }, 'json');
    });

    // Stacked modal management for Category Modal over Service Modal
    $('#modalCategory').on('show.bs.modal', function () {
        if (openedFromServiceModal) {
            $(this).css('z-index', 1070);
            setTimeout(function() {
                $('.modal-backdrop').not('.modal-stack').last().css('z-index', 1065).addClass('modal-stack');
            }, 10);
        } else {
            $(this).css('z-index', '');
        }
    });

    $('#modalCategory').on('hidden.bs.modal', function () {
        if ($('#modalService').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });
});

function openServiceModal() {
    $('#serviceForm')[0].reset();
    $('#form_service_id').val('');
    $('#serviceModalTitle').html('<i class="ti ti-tool text-primary me-2"></i>Add New Service');
    $('#form_is_active').prop('checked', true);
    toggleUnitField();
    $('#modalService').modal('show');
}

function editService(srv) {
    $('#serviceForm')[0].reset();
    $('#form_service_id').val(srv.id);
    $('#form_service_name').val(srv.name);
    $('#form_service_code').val(srv.code);
    $('#form_category_id').val(srv.category_id);
    $('#form_pricing_type').val(srv.pricing_type);
    $('#form_unit_name').val(srv.unit_name);
    $('#form_service_price').val(srv.price);
    $('#form_service_duration').val(srv.estimated_duration);
    $('#form_service_desc').val(srv.description);
    $('#form_is_active').prop('checked', srv.is_active == 1);
    
    toggleUnitField();
    $('#serviceModalTitle').html('<i class="ti ti-edit text-primary me-2"></i>Edit Service: ' + srv.name);
    $('#modalService').modal('show');
}

function toggleUnitField() {
    var pType = $('#form_pricing_type').val();
    if (pType === 'unit') {
        $('#unitNameContainer').show();
    } else {
        $('#unitNameContainer').hide();
    }
}

function openCategoryModalInline() {
    openedFromServiceModal = true;
    resetCategoryForm();
    $('#modalCategory').modal('show');
}

function editCategory(c) {
    $('#form_cat_id').val(c.id);
    $('#form_cat_name').val(c.name);
    $('#form_cat_icon').val(c.icon || 'ti-tool');
    $('#form_cat_desc').val(c.description || '');
    $('#catFormTitle').html('<i class="ti ti-edit text-primary me-1"></i>Edit Category');
    $('#cancelCatEditBtn').removeClass('d-none');
}

function resetCategoryForm() {
    $('#categoryForm')[0].reset();
    $('#form_cat_id').val('');
    $('#catFormTitle').html('<i class="ti ti-plus text-primary me-1"></i>Add New Category');
    $('#cancelCatEditBtn').addClass('d-none');
}

function deleteCategory(catId) {
    ServiceNotify.confirm({
        title: 'Delete Category?',
        text: 'Are you sure you want to delete this category? Services linked to it will become uncategorized.',
        icon: 'warning',
        confirmBtnColor: '#dc2626',
        confirmText: 'Yes, delete it'
    }, function() {
        $.post('ajax/services_handler.php', {
            action: 'delete_category',
            category_id: catId
        }, function(res) {
            if (res.success) {
                $('#cat_row_' + catId).fadeOut(300, function() { $(this).remove(); });
                ServiceNotify.success(res.message);
            } else {
                ServiceNotify.error(res.message);
            }
        }, 'json').fail(function() {
            ServiceNotify.error('Failed to delete category.');
        });
    });
}

function deleteService(srvId, srvName) {
    ServiceNotify.confirm({
        title: 'Delete Service?',
        text: 'Are you sure you want to delete service "' + srvName + '"? This will remove it from the catalog.',
        icon: 'warning',
        confirmBtnColor: '#dc2626',
        confirmText: 'Yes, delete it'
    }, function() {
        $.post('ajax/services_handler.php', {
            action: 'delete_service',
            service_id: srvId
        }, function(res) {
            if (res.success) {
                ServiceNotify.success(res.message);
                setTimeout(function() { location.reload(); }, 500);
            } else {
                ServiceNotify.error(res.message);
            }
        }, 'json').fail(function() {
            ServiceNotify.error('Failed to delete service.');
        });
    });
}
</script>
