<?php
/**
 * V-Commerce - Job Card Intake / Work Order Creator
 */
include_once("inc/navigation.php");

$tenant_id   = (int)$_SESSION['tenant_id'];
$location_id = (int)($_SESSION['location_id'] ?? 1);

// Check if editing (supports clean UUID or fallback numeric ID)
$editParam = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$jobCard = null;
$jobItems = [];
$editId = null;

if (!empty($editParam)) {
    $whereClause = is_numeric($editParam) ? "id = ?" : "uuid = ?";
    $jStmt = $pdo->prepare("SELECT * FROM job_cards WHERE {$whereClause} AND tenant_id = ?");
    $jStmt->execute([$editParam, $tenant_id]);
    $jobCard = $jStmt->fetch(PDO::FETCH_ASSOC);

    if ($jobCard) {
        $editId = (int)$jobCard['id'];
        $itStmt = $pdo->prepare("SELECT * FROM job_card_items WHERE job_card_id = ? ORDER BY id ASC");
        $itStmt->execute([$editId]);
        $jobItems = $itStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Fetch active services
$srvStmt = $pdo->prepare("SELECT s.*, c.name as category_name FROM services s LEFT JOIN service_categories c ON s.category_id = c.id WHERE s.tenant_id = ? AND s.is_active = 1 ORDER BY s.name ASC");
$srvStmt->execute([$tenant_id]);
$servicesList = $srvStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch categories for quick service creation
$catStmt = $pdo->prepare("SELECT id, name FROM service_categories WHERE tenant_id = ? ORDER BY name ASC");
$catStmt->execute([$tenant_id]);
$categoriesList = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers
$custStmt = $pdo->prepare("SELECT id, name, phone, email, address FROM customers WHERE tenant_id = ? AND deleted_at IS NULL ORDER BY name ASC LIMIT 200");
$custStmt->execute([$tenant_id]);
$customersList = $custStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch staff/technicians
$staffStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE tenant_id = ? ORDER BY name ASC");
$staffStmt->execute([$tenant_id]);
$staffList = $staffStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch inventory products for spare parts
$prodStmt = $pdo->prepare("SELECT id, name, sku, price, quantity as stock FROM products WHERE tenant_id = ? AND (status != 0 OR status IS NULL) ORDER BY name ASC LIMIT 200");
$prodStmt->execute([$tenant_id]);
$productsList = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

$isEditing = !empty($jobCard);
$isClosed = ($isEditing && $jobCard['status'] === 'delivered' && ($jobCard['payment_status'] === 'paid' || (float)$jobCard['balance_due'] <= 0.001));
$canEditClosed = hasPermission('edit_closed_job_cards');
$isLocked = ($isClosed && !$canEditClosed);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header mb-3">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold mb-1">
                        <i class="ti ti-<?= $isEditing ? 'edit' : 'circle-plus' ?> text-primary me-2"></i>
                        <?= $isEditing ? 'Edit Job Card #' . htmlspecialchars($jobCard['job_number']) : 'New Service Job Card &amp; Intake' ?>
                        <?php if ($isClosed): ?>
                            <span class="badge bg-success-subtle text-success font-12 ms-2"><i class="ti ti-circle-check me-1"></i>Delivered &amp; Paid in Full</span>
                        <?php endif; ?>
                    </h4>
                    <h6><?= $isEditing ? 'Update work order details and service logs' : 'Record client intake, item condition, requested services &amp; issue deposit receipt' ?></h6>
                </div>
            </div>
            <div class="page-btn d-flex align-items-center gap-2">
                <a href="<?= url('job-cards') ?>" class="btn btn-outline-secondary">
                    <i class="ti ti-arrow-left me-1"></i>Back to Job Cards
                </a>
                <?php if ($isEditing): ?>
                <a href="<?= url('job-card-print/' . ($jobCard['uuid'] ?? $jobCard['id'])) ?>" target="_blank" class="btn btn-outline-primary">
                    <i class="ti ti-printer me-1"></i>Print Ticket
                </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isLocked): ?>
        <div class="alert alert-warning border-warning d-flex align-items-center mb-3 p-3 rounded-3 shadow-sm">
            <div class="fs-28 me-3 text-warning">
                <i class="ti ti-lock"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-1 text-dark">Job Card Locked &amp; Closed</h6>
                <p class="mb-0 small text-muted">
                    This work order is marked as <strong>Delivered</strong> and is <strong>Paid in Full</strong>. 
                    Modifications are locked unless authorized with the <code>Edit Closed Job Cards</code> administrative permission.
                </p>
            </div>
        </div>
        <?php endif; ?>

        <form id="jobCardForm">
            <input type="hidden" name="action" value="save_job_card">
            <input type="hidden" name="job_card_id" value="<?= $isEditing ? $jobCard['id'] : '' ?>">
            <input type="hidden" name="job_card_uuid" value="<?= $isEditing ? htmlspecialchars($jobCard['uuid'] ?? '') : '' ?>">
            
            <div class="row g-3">
                <!-- LEFT COLUMN: Customer & Item Intake -->
                <div class="col-xl-8 col-lg-7">
                    <!-- 1. Customer Section -->
                    <div class="card shadow-sm border-0 rounded-3 mb-3">
                        <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                            <h5 class="mb-0 fw-bold fs-15 text-dark">
                                <i class="ti ti-user-check text-primary me-2"></i>Customer Information
                            </h5>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#newCustomerCollapse">
                                <i class="ti ti-user-plus me-1"></i>+ New Walk-in Customer
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold">Select Existing Customer <span class="text-danger">*</span></label>
                                    <select name="customer_id" id="customer_select" class="form-select select2-customer">
                                        <option value="">-- Choose Customer or use New below --</option>
                                        <?php foreach ($customersList as $c): 
                                            $sel = ($isEditing && $jobCard['customer_id'] == $c['id']) ? 'selected' : '';
                                        ?>
                                        <option value="<?= $c['id'] ?>" data-phone="<?= htmlspecialchars($c['phone']) ?>" data-email="<?= htmlspecialchars($c['email']) ?>" data-name="<?= htmlspecialchars($c['name']) ?>" <?= $sel ?>>
                                            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone'] ?: 'No phone') ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Inline New Customer Collapse -->
                            <div class="collapse mt-3 pt-3 border-top" id="newCustomerCollapse">
                                <div class="alert alert-light border py-2 px-3 mb-2 small text-muted">
                                    <i class="ti ti-info-circle me-1 text-primary"></i>Enter customer details here to automatically create a customer record upon saving.
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Customer Full Name</label>
                                        <input type="text" name="customer_name" id="new_cust_name" class="form-control form-control-sm" placeholder="e.g. John Doe">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Phone Number</label>
                                        <input type="tel" name="customer_phone" id="new_cust_phone" class="form-control form-control-sm" placeholder="e.g. 0712345678">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Email Address (Optional)</label>
                                        <input type="email" name="customer_email" id="new_cust_email" class="form-control form-control-sm" placeholder="customer@example.com">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Item & Asset Details -->
                    <div class="card shadow-sm border-0 rounded-3 mb-3">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 fw-bold fs-15 text-dark">
                                <i class="ti ti-device-laptop text-primary me-2"></i>Item / Garment / Vehicle Details
                            </h5>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Item / Garment / Device Description <span class="text-danger">*</span></label>
                                    <input type="text" name="item_name" class="form-control" placeholder="e.g. iPhone 13 Pro, 3-Piece Navy Suit, Toyota Prado" value="<?= htmlspecialchars($jobCard['item_name'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label small fw-semibold mb-0">Tag # / Serial # / Reg Plate / Laundry ID</label>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 font-11 rounded-pill" onclick="generateTagNumber()" title="Click to auto-generate a unique laundry tag or tracking ID">
                                            <i class="ti ti-wand me-1"></i>Auto-Generate Tag
                                        </button>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="ti ti-barcode"></i></span>
                                        <input type="text" name="item_identifier" id="item_identifier_input" class="form-control" placeholder="e.g. TAG-8891, LND-4029, KDD 123X" value="<?= htmlspecialchars($jobCard['item_identifier'] ?? '') ?>">
                                        <button class="btn btn-outline-primary" type="button" onclick="generateTagNumber()" title="Click to auto-generate tag or laundry ID">
                                            <i class="ti ti-sparkles me-1"></i>Auto-Gen
                                        </button>
                                    </div>
                                    <small class="text-muted font-11">Click Auto-Gen to generate a unique tracking tag or laundry ID.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Brand &amp; Model / Fabric Maker</label>
                                    <input type="text" name="brand_model" class="form-control" placeholder="e.g. Apple / A2638, Woolen Blend, Toyota 1GD" value="<?= htmlspecialchars($jobCard['brand_model'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Color / Texture / Distinguishing Marks</label>
                                    <input type="text" name="color" class="form-control" placeholder="e.g. Midnight Blue, Space Grey, White metallic" value="<?= htmlspecialchars($jobCard['color'] ?? '') ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold">Intake Condition / Pre-existing Defects</label>
                                    <textarea name="intake_condition" rows="2" class="form-control" placeholder="Note down any prior scratches, dents, missing buttons, stains, tears, or existing functional faults..."><?= htmlspecialchars($jobCard['intake_condition'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold">Customer Complaint &amp; Instructions</label>
                                    <textarea name="special_instructions" rows="2" class="form-control" placeholder="Specific client requests e.g. 'Dry clean only, do not bleach', 'Replace charging port and clean speaker', 'Check engine oil'"><?= htmlspecialchars($jobCard['special_instructions'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Services & Spare Parts Line Items -->
                    <div class="card shadow-sm border-0 rounded-3 mb-3">
                        <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <h5 class="mb-0 fw-bold fs-15 text-dark">
                                <i class="ti ti-list-check text-primary me-2"></i>Services &amp; Materials Line Items
                            </h5>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-primary" onclick="addServiceRow()">
                                    <i class="ti ti-plus me-1"></i>+ Add Service
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="addPartRow()">
                                    <i class="ti ti-package me-1"></i>+ Add Spare Part / Supply
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="lineItemsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 110px;">Type</th>
                                            <th>Description / Offering</th>
                                            <th style="width: 90px;">Qty / Units</th>
                                            <th style="width: 140px;">Unit Price (KES)</th>
                                            <th style="width: 140px;">Subtotal (KES)</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="lineItemsBody">
                                        <!-- Dynamic items added here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Logistics, Financials & Actions -->
                <div class="col-xl-4 col-lg-5">
                    <!-- Scheduling & Assignment -->
                    <div class="card shadow-sm border-0 rounded-3 mb-3">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 fw-bold fs-15 text-dark">
                                <i class="ti ti-calendar-event text-primary me-2"></i>Scheduling &amp; Assignment
                            </h5>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Priority Level</label>
                                    <select name="priority" class="form-select">
                                        <option value="low" <?= ($isEditing && $jobCard['priority'] === 'low') ? 'selected' : '' ?>>🟢 Low</option>
                                        <option value="normal" <?= (!$isEditing || $jobCard['priority'] === 'normal') ? 'selected' : '' ?>>🔵 Normal</option>
                                        <option value="high" <?= ($isEditing && $jobCard['priority'] === 'high') ? 'selected' : '' ?>>🟠 High / Urgent</option>
                                        <option value="urgent" <?= ($isEditing && $jobCard['priority'] === 'urgent') ? 'selected' : '' ?>>🔴 Express / Same Day</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Promised Delivery Date &amp; Time</label>
                                    <input type="datetime-local" name="promised_date" class="form-control" value="<?= $isEditing && !empty($jobCard['promised_date']) ? date('Y-m-d\TH:i', strtotime($jobCard['promised_date'])) : date('Y-m-d\TH:i', strtotime('+1 day')) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Assigned Technician / Handler</label>
                                    <select name="assigned_to" class="form-select">
                                        <option value="">-- Unassigned (General Pool) --</option>
                                        <?php foreach ($staffList as $stf): 
                                            $sel = ($isEditing && $jobCard['assigned_to'] == $stf['id']) ? 'selected' : '';
                                        ?>
                                        <option value="<?= $stf['id'] ?>" <?= $sel ?>><?= htmlspecialchars($stf['name']) ?> (<?= htmlspecialchars($stf['email']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Billing & Deposit Summary -->
                    <div class="card shadow-sm border-0 rounded-3 mb-3">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 fw-bold fs-15 text-dark">
                                <i class="ti ti-cash text-primary me-2"></i>Cost &amp; Deposit Summary
                            </h5>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted small">Services Total:</span>
                                <span class="fw-bold" id="displayServicesTotal">KES 0.00</span>
                                <input type="hidden" name="total_services_amount" id="input_services_total" value="0.00">
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted small">Parts &amp; Materials:</span>
                                <span class="fw-bold" id="displayPartsTotal">KES 0.00</span>
                                <input type="hidden" name="total_parts_amount" id="input_parts_total" value="0.00">
                            </div>

                            <div class="row g-2 mb-2 align-items-center">
                                <div class="col-6">
                                    <label class="form-label small text-muted mb-0">Discount (KES):</label>
                                </div>
                                <div class="col-6">
                                    <input type="number" step="0.01" min="0" name="discount_amount" id="form_discount" class="form-control form-control-sm text-end" value="<?= $isEditing ? (float)$jobCard['discount_amount'] : '0.00' ?>" onchange="recalculateTotals()">
                                </div>
                            </div>

                            <div class="row g-2 mb-3 align-items-center">
                                <div class="col-6">
                                    <label class="form-label small text-muted mb-0">Tax / VAT (KES):</label>
                                </div>
                                <div class="col-6">
                                    <input type="number" step="0.01" min="0" name="tax_amount" id="form_tax" class="form-control form-control-sm text-end" value="<?= $isEditing ? (float)$jobCard['tax_amount'] : '0.00' ?>" onchange="recalculateTotals()">
                                </div>
                            </div>

                            <hr class="my-2">

                            <div class="d-flex justify-content-between mb-3 py-2 bg-light rounded px-2">
                                <span class="fw-bold fs-15 text-dark">Grand Total:</span>
                                <span class="fw-bold fs-16 text-primary" id="displayGrandTotal">KES 0.00</span>
                            </div>

                            <!-- Deposit Field -->
                            <div class="p-3 border rounded-3 bg-white mb-3">
                                <label class="form-label small fw-bold text-dark mb-1">Advance Deposit Paid</label>
                                <div class="input-group mb-2">
                                    <span class="input-group-text bg-success-subtle text-success fw-bold">KES</span>
                                    <input type="number" step="0.01" min="0" name="deposit_paid" id="form_deposit" class="form-control fw-bold fs-15 text-end text-success" value="<?= $isEditing ? (float)$jobCard['deposit_paid'] : '0.00' ?>" onkeyup="recalculateTotals()" onchange="recalculateTotals()">
                                </div>

                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label font-11 text-muted mb-0">Payment Method</label>
                                        <select name="payment_method" class="form-select form-select-sm">
                                            <option value="cash" <?= ($isEditing && $jobCard['payment_method'] === 'cash') ? 'selected' : '' ?>>💵 Cash</option>
                                            <option value="mpesa" <?= ($isEditing && $jobCard['payment_method'] === 'mpesa') ? 'selected' : '' ?>>📱 M-Pesa</option>
                                            <option value="card" <?= ($isEditing && $jobCard['payment_method'] === 'card') ? 'selected' : '' ?>>💳 Card</option>
                                            <option value="bank" <?= ($isEditing && $jobCard['payment_method'] === 'bank') ? 'selected' : '' ?>>🏦 Bank</option>
                                        </select>
                                    </div>
                                    <div class="col-6 text-end">
                                        <label class="form-label font-11 text-muted mb-0">Balance Due</label>
                                        <div class="fw-bold fs-14 text-danger" id="displayBalanceDue">KES 0.00</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notification & Submission -->
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="send_sms" value="1" id="check_send_sms" checked>
                                <label class="form-check-label small fw-semibold" for="check_send_sms">
                                    <i class="ti ti-message-dots text-primary me-1"></i>Send intake SMS to customer
                                </label>
                            </div>

                            <?php if ($isLocked): ?>
                            <button type="button" class="btn btn-secondary w-100 py-2 shadow-sm mb-2" disabled title="Locked">
                                <i class="ti ti-lock me-1"></i> Job Card Closed &amp; Locked
                            </button>
                            <?php else: ?>
                            <button type="submit" class="btn btn-primary w-100 py-2 shadow-sm mb-2" id="submitJobBtn">
                                <i class="ti ti-device-floppy me-1"></i><?= $isEditing ? 'Save Changes' : 'Create &amp; Issue Job Card' ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL: QUICK ADD SERVICE TO CATALOG ================= -->
<div class="modal fade" id="modalQuickService" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-tools text-primary me-2"></i>Add New Service to Catalog</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickServiceForm">
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" id="quick_service_target_row" value="">
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Service Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="quick_srv_name" class="form-control" placeholder="e.g. Wash &amp; Fold 5kg, Screen Repair, Oil Change" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold d-flex justify-content-between align-items-center mb-1">
                                <span>Category <span class="text-danger">*</span></span>
                                <a href="javascript:void(0);" onclick="openQuickCategoryModal()" class="text-primary text-decoration-none small fw-semibold">
                                    <i class="ti ti-plus me-1"></i>Add Category
                                </a>
                            </label>
                            <div class="input-group">
                                <select name="category_id" id="quick_srv_cat" class="form-select" required>
                                    <option value="">-- Choose Category --</option>
                                    <?php foreach ($categoriesList as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-outline-primary" onclick="openQuickCategoryModal()" title="Add New Category">
                                    <i class="ti ti-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pricing Model</label>
                            <select name="pricing_type" id="quick_srv_pricing" class="form-select" onchange="toggleQuickUnitField()">
                                <option value="fixed">Fixed Flat Price</option>
                                <option value="unit">Per Unit / Weight (e.g. kg, piece)</option>
                                <option value="hourly">Hourly Labor</option>
                                <option value="custom">Custom / Inspection Quote</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="quickUnitContainer" style="display:none;">
                            <label class="form-label small fw-semibold">Unit Label</label>
                            <input type="text" name="unit_name" id="quick_srv_unit" class="form-control" placeholder="e.g. kg, item, pair">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Base Price (KES) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">KES</span>
                                <input type="number" step="0.01" min="0" name="price" id="quick_srv_price" class="form-control" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Estimated Turnaround</label>
                            <input type="text" name="estimated_duration" id="quick_srv_duration" class="form-control" placeholder="e.g. 24 hours, 2 days">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveQuickSrvBtn">
                        <i class="ti ti-check me-1"></i>Save &amp; Select Service
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL: QUICK ADD CATEGORY (STACKED) ================= -->
<div class="modal fade" id="modalQuickCategory" tabindex="-1" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light py-2 px-3 border-bottom">
                <h6 class="modal-title fw-bold text-dark mb-0">
                    <i class="ti ti-folder-plus text-primary me-2"></i>Add New Category
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickCategoryForm">
                <input type="hidden" name="action" value="save_category">
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="quick_cat_name" class="form-control form-control-sm" placeholder="e.g. Dry Cleaning, Electronics" required autocomplete="off">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Icon</label>
                        <select name="icon" id="quick_cat_icon" class="form-select form-select-sm">
                            <option value="ti-tool">🛠️ Tool (ti-tool)</option>
                            <option value="ti-shirt">👕 Shirt / Laundry (ti-shirt)</option>
                            <option value="ti-device-mobile">📱 Mobile / Tech (ti-device-mobile)</option>
                            <option value="ti-car">🚗 Vehicle / Auto (ti-car)</option>
                            <option value="ti-scissors">✂️ Tailoring / Salon (ti-scissors)</option>
                            <option value="ti-home">🏠 Home &amp; Trade (ti-home)</option>
                            <option value="ti-sparkles">✨ Cleaning (ti-sparkles)</option>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Description</label>
                        <input type="text" name="description" id="quick_cat_desc" class="form-control form-control-sm" placeholder="Optional notes">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3 border-top">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary" id="saveQuickCatBtn">
                        <i class="ti ti-check me-1"></i>Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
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
        } else if (typeof showToast === 'function') {
            showToast(message, type === 'error' ? 'danger' : 'success');
        } else if (typeof toastr !== 'undefined') {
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

// Available catalog data for dynamic row generation
const catalogServices = <?= json_encode($servicesList) ?>;
const catalogProducts = <?= json_encode($productsList) ?>;
const initialItems = <?= json_encode($jobItems) ?>;
const isJobLocked = <?= $isLocked ? 'true' : 'false' ?>;

let rowCounter = 0;

$(document).ready(function() {
    if (isJobLocked) {
        $('#jobCardForm input, #jobCardForm select, #jobCardForm textarea').prop('disabled', true);
        $('.btn-outline-primary, .btn-outline-info, .btn-link.text-danger').prop('disabled', true).addClass('disabled').css('pointer-events', 'none');
        setTimeout(function() {
            ServiceNotify.info('This Job Card is closed (Delivered & Paid in Full). Modifications are locked.', 'View-Only Mode');
        }, 300);
    }
    // If editing, populate items
    if (initialItems && initialItems.length > 0) {
        initialItems.forEach(item => {
            if (item.item_type === 'part') {
                addPartRow(item);
            } else {
                addServiceRow(item);
            }
        });
    } else {
        // Add one initial service row by default
        addServiceRow();
    }

    recalculateTotals();

    // Customer Select Change
    $('#customer_select').on('change', function() {
        if ($(this).val()) {
            $('#newCustomerCollapse').collapse('hide');
        }
    });

    // Form Submit
    $('#jobCardForm').on('submit', function(e) {
        e.preventDefault();

        // Collect items into array
        const items = [];
        $('.item-row').each(function() {
            const row = $(this);
            const itemType = row.data('type');
            const srvId = row.find('.row-service-select').val() || null;
            const prodId = row.find('.row-product-select').val() || null;
            const name = row.find('.row-name-input').val();
            const qty = parseFloat(row.find('.row-qty-input').val()) || 1;
            const price = parseFloat(row.find('.row-price-input').val()) || 0;
            const subtotal = qty * price;
            const notes = row.find('.row-notes-input').val() || '';

            if (name) {
                items.push({
                    item_type: itemType,
                    service_id: srvId,
                    product_id: prodId,
                    name: name,
                    quantity: qty,
                    unit_price: price,
                    subtotal: subtotal,
                    notes: notes
                });
            }
        });

        if (items.length === 0) {
            ServiceNotify.warning('Please add at least one service or material line item.');
            return;
        }

        const btn = $('#submitJobBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        const formData = $(this).serializeArray();
        formData.push({ name: 'items', value: JSON.stringify(items) });

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-device-floppy me-1"></i>Save &amp; Issue Job Card');
                if (res.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Job Card Saved!',
                            html: `Job Card <strong>#${res.job_number || ''}</strong> has been saved successfully.<br>Would you like to print the tracking ticket?`,
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: '<i class="ti ti-printer me-1"></i> Print Ticket',
                            cancelButtonText: 'Back to Job Cards',
                            confirmButtonColor: '#0284c7',
                            cancelButtonColor: '#6b7280',
                            reverseButtons: true
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.open('job-card-print/' + (res.uuid || res.job_card_id), '_blank');
                            }
                            window.location.href = 'job-cards';
                        });
                    } else {
                        ServiceNotify.success(res.message);
                        setTimeout(function() { window.location.href = 'job-cards'; }, 700);
                    }
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-device-floppy me-1"></i>Save &amp; Issue Job Card');
                var err = 'An error occurred while saving the job card.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r && r.message) err = r.message;
                } catch(e) {
                    if (xhr.statusText) err += ' (' + xhr.statusText + ')';
                }
                ServiceNotify.error(err);
            }
        });
    });

    // Quick Add Service Form Submit
    $('#quickServiceForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#saveQuickSrvBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var targetRowId = $('#quick_service_target_row').val();
        var srvName = $('#quick_srv_name').val().trim();
        var srvPrice = parseFloat($('#quick_srv_price').val()) || 0;

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save &amp; Select Service');
                if (res.success) {
                    var newSrv = {
                        id: res.service_id,
                        name: srvName,
                        price: srvPrice,
                        category_id: $('#quick_srv_cat').val()
                    };
                    catalogServices.push(newSrv);

                    // Append new service option to all line item selects
                    var optHtml = `<option value="${res.service_id}" data-price="${srvPrice}" data-name="${srvName}">${srvName} (KES ${srvPrice.toLocaleString()})</option>`;
                    $('.row-service-select').each(function() {
                        $(this).append(optHtml);
                    });

                    // Select it in the triggering row
                    if (targetRowId) {
                        var targetRow = $('#row_' + targetRowId);
                        targetRow.find('.row-service-select').val(res.service_id);
                        targetRow.find('.row-name-input').val(srvName);
                        targetRow.find('.row-price-input').val(srvPrice);
                        onItemRowChanged(targetRowId);
                    }

                    $('#modalQuickService').modal('hide');
                    ServiceNotify.success('Service "' + srvName + '" saved and selected!');
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save &amp; Select Service');
                var err = 'Failed to create service.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r && r.message) err = r.message;
                } catch(e) {}
                ServiceNotify.error(err);
            }
        });
    });

    // Stacked Modal Management for Quick Category over Quick Service
    $('#modalQuickCategory').on('show.bs.modal', function () {
        $(this).css('z-index', 1070);
        setTimeout(function() {
            $('.modal-backdrop').not('.modal-stack').last().css('z-index', 1065).addClass('modal-stack');
        }, 10);
    });

    $('#modalQuickCategory').on('hidden.bs.modal', function () {
        // Ensure body retains modal-open if quick service modal is still open
        if ($('#modalQuickService').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });

    // Quick Add Category Form Submit
    $('#quickCategoryForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#saveQuickCatBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Category');
                if (res.success) {
                    // Append new category to #quick_srv_cat select and set as selected
                    var newOpt = $('<option>', {
                        value: res.category_id,
                        text: res.name,
                        selected: true
                    });
                    $('#quick_srv_cat').append(newOpt).val(res.category_id).trigger('change');

                    // Smoothly close ONLY the quick category modal
                    var modalEl = document.getElementById('modalQuickCategory');
                    var inst = bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                    else $('#modalQuickCategory').modal('hide');

                    ServiceNotify.success('Category "' + res.name + '" added successfully!');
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
                        var stripped = xhr.responseText.replace(/<[^>]+>/g, ' ').trim();
                        if (stripped.length > 0 && stripped.length < 250) err = stripped;
                    }
                }
                ServiceNotify.error(err);
            }
        });
    });
});

function openQuickCategoryModal() {
    $('#quickCategoryForm')[0].reset();
    var qModal = new bootstrap.Modal(document.getElementById('modalQuickCategory'), {
        backdrop: 'static'
    });
    qModal.show();
    setTimeout(function() {
        $('#quick_cat_name').focus();
    }, 250);
}

function generateTagNumber() {
    const now = new Date();
    const yy = String(now.getFullYear()).slice(-2);
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const rand = Math.floor(1000 + Math.random() * 9000);
    const tag = 'TAG-' + yy + mm + '-' + rand;
    $('#item_identifier_input').val(tag).focus();
    ServiceNotify.info('Generated Tag: ' + tag);
}

function openQuickAddServiceModal(rowId) {
    $('#quick_service_target_row').val(rowId);
    $('#quickServiceForm')[0].reset();
    toggleQuickUnitField();
    $('#modalQuickService').modal('show');
}

function toggleQuickUnitField() {
    var pType = $('#quick_srv_pricing').val();
    if (pType === 'unit') {
        $('#quickUnitContainer').show();
    } else {
        $('#quickUnitContainer').hide();
    }
}

function addServiceRow(existing = null) {
    rowCounter++;
    let options = '<option value="">-- Select Service --</option>';
    options += '<option value="__NEW__" style="font-weight: 700; color: #176FB8; background: #f0f7fc;">➕ + Add New Service to Catalog...</option>';
    catalogServices.forEach(s => {
        const sel = (existing && existing.service_id == s.id) ? 'selected' : '';
        options += `<option value="${s.id}" data-price="${s.price}" data-name="${s.name}" ${sel}>${s.name} (KES ${parseFloat(s.price).toLocaleString()})</option>`;
    });

    const defaultName = existing ? existing.name : '';
    const defaultQty = existing ? existing.quantity : 1;
    const defaultPrice = existing ? existing.unit_price : 0;
    const defaultSubtotal = existing ? existing.subtotal : 0;
    const defaultNotes = existing ? (existing.notes || '') : '';

    const html = `
        <tr class="item-row" id="row_${rowCounter}" data-type="service">
            <td>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-11">
                    <i class="ti ti-tool me-1"></i>Service
                </span>
            </td>
            <td>
                <div class="input-group input-group-sm mb-1">
                    <select class="form-select row-service-select" onchange="onServiceSelectChanged(${rowCounter})">
                        ${options}
                    </select>
                    <button class="btn btn-outline-primary" type="button" onclick="openQuickAddServiceModal(${rowCounter})" title="Add new service to catalog">
                        <i class="ti ti-plus"></i>
                    </button>
                </div>
                <input type="text" class="form-control form-control-sm row-name-input" placeholder="Service description / item" value="${defaultName}">
                <input type="text" class="form-control form-control-sm font-11 text-muted mt-1 row-notes-input" placeholder="Notes (e.g. gentle cycle, color bleed risk)" value="${defaultNotes}">
            </td>
            <td>
                <input type="number" step="0.1" min="0.1" class="form-control form-control-sm text-center row-qty-input" value="${defaultQty}" onkeyup="onItemRowChanged(${rowCounter})" onchange="onItemRowChanged(${rowCounter})">
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">KES</span>
                    <input type="number" step="0.01" min="0" class="form-control text-end row-price-input" value="${defaultPrice}" onkeyup="onItemRowChanged(${rowCounter})" onchange="onItemRowChanged(${rowCounter})">
                </div>
            </td>
            <td>
                <div class="fw-bold text-end row-subtotal-display">KES ${parseFloat(defaultSubtotal).toFixed(2)}</div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeRow(${rowCounter})" title="Remove item">
                    <i class="ti ti-trash fs-16"></i>
                </button>
            </td>
        </tr>
    `;
    $('#lineItemsBody').append(html);
}

function addPartRow(existing = null) {
    rowCounter++;
    let options = '<option value="">-- Select Inventory Part --</option>';
    catalogProducts.forEach(p => {
        const sel = (existing && existing.product_id == p.id) ? 'selected' : '';
        options += `<option value="${p.id}" data-price="${p.price}" data-name="${p.name}" ${sel}>${p.name} (Stock: ${p.stock}) - KES ${parseFloat(p.price).toLocaleString()}</option>`;
    });

    const defaultName = existing ? existing.name : '';
    const defaultQty = existing ? existing.quantity : 1;
    const defaultPrice = existing ? existing.unit_price : 0;
    const defaultSubtotal = existing ? existing.subtotal : 0;
    const defaultNotes = existing ? (existing.notes || '') : '';

    const html = `
        <tr class="item-row" id="row_${rowCounter}" data-type="part">
            <td>
                <span class="badge bg-info-subtle text-info border border-info-subtle font-11">
                    <i class="ti ti-package me-1"></i>Part
                </span>
            </td>
            <td>
                <select class="form-select form-select-sm mb-1 row-product-select" onchange="onProductSelectChanged(${rowCounter})">
                    ${options}
                </select>
                <input type="text" class="form-control form-control-sm row-name-input" placeholder="Part description / SKU" value="${defaultName}">
                <input type="text" class="form-control form-control-sm font-11 text-muted mt-1 row-notes-input" placeholder="Part notes (e.g. warranty 6 mos)" value="${defaultNotes}">
            </td>
            <td>
                <input type="number" step="1" min="1" class="form-control form-control-sm text-center row-qty-input" value="${defaultQty}" onkeyup="onItemRowChanged(${rowCounter})" onchange="onItemRowChanged(${rowCounter})">
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">KES</span>
                    <input type="number" step="0.01" min="0" class="form-control text-end row-price-input" value="${defaultPrice}" onkeyup="onItemRowChanged(${rowCounter})" onchange="onItemRowChanged(${rowCounter})">
                </div>
            </td>
            <td>
                <div class="fw-bold text-end row-subtotal-display">KES ${parseFloat(defaultSubtotal).toFixed(2)}</div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeRow(${rowCounter})" title="Remove item">
                    <i class="ti ti-trash fs-16"></i>
                </button>
            </td>
        </tr>
    `;
    $('#lineItemsBody').append(html);
}

function onServiceSelectChanged(rowId) {
    const row = $('#row_' + rowId);
    const val = row.find('.row-service-select').val();
    if (val === '__NEW__') {
        row.find('.row-service-select').val('');
        openQuickAddServiceModal(rowId);
        return;
    }
    const sel = row.find('.row-service-select option:selected');
    const price = sel.data('price') || 0;
    const name = sel.data('name') || '';

    row.find('.row-name-input').val(name);
    row.find('.row-price-input').val(price);
    onItemRowChanged(rowId);
}

function onProductSelectChanged(rowId) {
    const row = $('#row_' + rowId);
    const sel = row.find('.row-product-select option:selected');
    const price = sel.data('price') || 0;
    const name = sel.data('name') || '';

    row.find('.row-name-input').val(name);
    row.find('.row-price-input').val(price);
    onItemRowChanged(rowId);
}

function onItemRowChanged(rowId) {
    const row = $('#row_' + rowId);
    const qty = parseFloat(row.find('.row-qty-input').val()) || 0;
    const price = parseFloat(row.find('.row-price-input').val()) || 0;
    const subtotal = qty * price;

    row.find('.row-subtotal-display').text('KES ' + subtotal.toFixed(2));
    recalculateTotals();
}

function removeRow(rowId) {
    $('#row_' + rowId).remove();
    recalculateTotals();
}

function recalculateTotals() {
    let servicesTotal = 0;
    let partsTotal = 0;

    $('.item-row').each(function() {
        const row = $(this);
        const type = row.data('type');
        const qty = parseFloat(row.find('.row-qty-input').val()) || 0;
        const price = parseFloat(row.find('.row-price-input').val()) || 0;
        const sub = qty * price;

        if (type === 'part') {
            partsTotal += sub;
        } else {
            servicesTotal += sub;
        }
    });

    const discount = parseFloat($('#form_discount').val()) || 0;
    const tax = parseFloat($('#form_tax').val()) || 0;
    const grandTotal = Math.max(0, (servicesTotal + partsTotal - discount + tax));
    const deposit = parseFloat($('#form_deposit').val()) || 0;
    const balanceDue = Math.max(0, grandTotal - deposit);

    $('#input_services_total').val(servicesTotal.toFixed(2));
    $('#input_parts_total').val(partsTotal.toFixed(2));

    $('#displayServicesTotal').text('KES ' + servicesTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#displayPartsTotal').text('KES ' + partsTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#displayGrandTotal').text('KES ' + grandTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#displayBalanceDue').text('KES ' + balanceDue.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
}
</script>
