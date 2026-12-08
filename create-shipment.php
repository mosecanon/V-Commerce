<?php
/**
 * V-Commerce - Consignment Booking & Waybill Intake Engine
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Check if editing
$editParam = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
$shipment = null;
if (!empty($editParam)) {
    $where = is_numeric($editParam) ? "id = ?" : "uuid = ?";
    $st = $pdo->prepare("SELECT * FROM logistics_shipments WHERE {$where} AND tenant_id = ?");
    $st->execute([$editParam, $tenant_id]);
    $shipment = $st->fetch(PDO::FETCH_ASSOC);
}

// Fetch active branches / hubs
$bStmt = $pdo->prepare("SELECT id, name, address, phone FROM branches WHERE tenant_id = ? AND status = 1 ORDER BY name ASC");
$bStmt->execute([$tenant_id]);
$branches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch zones
$zStmt = $pdo->prepare("SELECT id, name, code FROM logistics_zones WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC");
$zStmt->execute([$tenant_id]);
$zones = $zStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers
$cStmt = $pdo->prepare("SELECT id, name, phone, email, address, city FROM customers WHERE tenant_id = ? AND deleted_at IS NULL ORDER BY name ASC LIMIT 300");
$cStmt->execute([$tenant_id]);
$customers = $cStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1">
                        <i class="ti ti-package text-primary me-2"></i>
                        <?= $shipment ? 'Edit Consignment: ' . htmlspecialchars($shipment['waybill_number']) : 'Book New Consignment &amp; Waybill' ?>
                    </h4>
                    <p class="text-muted mb-0 small">Enter shipper &amp; consignee details, measure cargo metrics, and calculate live freight rates.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('shipments') ?>" class="btn btn-outline-secondary">
                        <i class="ti ti-arrow-left me-1"></i>Back to Consignments
                    </a>
                </div>
            </div>
        </div>

        <form id="shipmentBookingForm" class="needs-validation">
            <input type="hidden" name="shipment_id" value="<?= $shipment ? (int)$shipment['id'] : 0 ?>">

            <div class="row g-4">
                <!-- Left Column: Sender, Receiver, Route -->
                <div class="col-xl-8 col-12">
                    <!-- 1. Origin & Shipper (Sender) -->
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-primary">
                                <i class="ti ti-send me-2"></i>1. Shipper / Origin Information
                            </h6>
                            <span class="badge bg-primary-subtle text-primary font-11">Origin Point</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Origin Hub / Branch Store</label>
                                    <select class="form-select" name="origin_branch_id">
                                        <option value="">-- Central Distribution Hub --</option>
                                        <?php foreach ($branches as $b): ?>
                                            <option value="<?= $b['id'] ?>" <?= ($shipment && $shipment['origin_branch_id'] == $b['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($b['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-semibold font-13 mb-0">Origin Zone *</label>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 font-11 rounded" data-bs-toggle="modal" data-bs-target="#newZoneModal" data-zone-target="#sel_origin_zone">
                                            <i class="ti ti-plus me-1"></i>New Zone
                                        </button>
                                    </div>
                                    <select class="form-select" name="origin_zone_id" id="sel_origin_zone" required>
                                        <?php foreach ($zones as $z): ?>
                                            <option value="<?= $z['id'] ?>" <?= ($shipment && $shipment['origin_zone_id'] == $z['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($z['name']) ?> (<?= htmlspecialchars($z['code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Sender Quick Picker -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label text-muted font-12 mb-0">Select Existing Customer as Sender (Optional)</label>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 font-11 rounded" data-bs-toggle="modal" data-bs-target="#newCustomerModal" data-cust-target="sender">
                                        <i class="ti ti-plus me-1"></i>Add New Client
                                    </button>
                                </div>
                                <select class="form-select" id="sender_customer_select">
                                    <option value="">-- Choose Existing Client or Type New Details Below --</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>" 
                                                data-name="<?= htmlspecialchars($c['name']) ?>" 
                                                data-phone="<?= htmlspecialchars($c['phone']) ?>" 
                                                data-email="<?= htmlspecialchars($c['email'] ?? '') ?>" 
                                                data-address="<?= htmlspecialchars($c['address'] ?? '') ?>" 
                                                data-city="<?= htmlspecialchars($c['city'] ?? '') ?>">
                                            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="sender_customer_id" id="sender_customer_id" value="<?= $shipment ? (int)$shipment['sender_customer_id'] : 0 ?>">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Sender Full Name *</label>
                                    <input type="text" class="form-control" name="sender_name" id="sender_name" value="<?= htmlspecialchars($shipment['sender_name'] ?? '') ?>" required placeholder="e.g. Acme Supplies Ltd">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Sender Phone Number *</label>
                                    <input type="text" class="form-control" name="sender_phone" id="sender_phone" value="<?= htmlspecialchars($shipment['sender_phone'] ?? '') ?>" required placeholder="e.g. +254 712 345678">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-13">Sender Email</label>
                                    <input type="email" class="form-control" name="sender_email" id="sender_email" value="<?= htmlspecialchars($shipment['sender_email'] ?? '') ?>" placeholder="shipper@example.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-13">Origin Town / City</label>
                                    <input type="text" class="form-control" name="sender_city" id="sender_city" value="<?= htmlspecialchars($shipment['sender_city'] ?? '') ?>" placeholder="e.g. Nairobi">
                                </div>
                                <div class="col-12">
                                    <label class="form-label font-13">Pickup / Physical Address</label>
                                    <textarea class="form-control" name="sender_address" id="sender_address" rows="2" placeholder="Building, Street, Room / Gate Number"><?= htmlspecialchars($shipment['sender_address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Destination & Consignee (Receiver) -->
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-success">
                                <i class="ti ti-map-pin me-2"></i>2. Consignee / Delivery Destination
                            </h6>
                            <span class="badge bg-success-subtle text-success font-11">Destination Point</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Destination Hub / Depot</label>
                                    <select class="form-select" name="dest_branch_id">
                                        <option value="">-- Direct Last-Mile Delivery --</option>
                                        <?php foreach ($branches as $b): ?>
                                            <option value="<?= $b['id'] ?>" <?= ($shipment && $shipment['dest_branch_id'] == $b['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($b['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label class="form-label fw-semibold font-13 mb-0">Destination Zone *</label>
                                        <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 font-11 rounded" data-bs-toggle="modal" data-bs-target="#newZoneModal" data-zone-target="#sel_dest_zone">
                                            <i class="ti ti-plus me-1"></i>New Zone
                                        </button>
                                    </div>
                                    <select class="form-select" name="dest_zone_id" id="sel_dest_zone" required>
                                        <?php foreach ($zones as $idx => $z): ?>
                                            <option value="<?= $z['id'] ?>" <?= (($shipment && $shipment['dest_zone_id'] == $z['id']) || (!$shipment && $idx === 1)) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($z['name']) ?> (<?= htmlspecialchars($z['code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Receiver Quick Picker -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label text-muted font-12 mb-0">Select Existing Customer as Consignee (Optional)</label>
                                    <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 font-11 rounded" data-bs-toggle="modal" data-bs-target="#newCustomerModal" data-cust-target="receiver">
                                        <i class="ti ti-plus me-1"></i>Add New Client
                                    </button>
                                </div>
                                <select class="form-select" id="receiver_customer_select">
                                    <option value="">-- Choose Existing Client or Type New Details Below --</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>" 
                                                data-name="<?= htmlspecialchars($c['name']) ?>" 
                                                data-phone="<?= htmlspecialchars($c['phone']) ?>" 
                                                data-email="<?= htmlspecialchars($c['email'] ?? '') ?>" 
                                                data-address="<?= htmlspecialchars($c['address'] ?? '') ?>" 
                                                data-city="<?= htmlspecialchars($c['city'] ?? '') ?>">
                                            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="receiver_customer_id" id="receiver_customer_id" value="<?= $shipment ? (int)$shipment['receiver_customer_id'] : 0 ?>">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Receiver Full Name *</label>
                                    <input type="text" class="form-control" name="receiver_name" id="receiver_name" value="<?= htmlspecialchars($shipment['receiver_name'] ?? '') ?>" required placeholder="e.g. Sarah Mwangi">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold font-13">Receiver Phone Number *</label>
                                    <input type="text" class="form-control" name="receiver_phone" id="receiver_phone" value="<?= htmlspecialchars($shipment['receiver_phone'] ?? '') ?>" required placeholder="e.g. +254 722 998877">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-13">Receiver Email</label>
                                    <input type="email" class="form-control" name="receiver_email" id="receiver_email" value="<?= htmlspecialchars($shipment['receiver_email'] ?? '') ?>" placeholder="receiver@example.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-13">Destination City / Town *</label>
                                    <input type="text" class="form-control" name="receiver_city" id="receiver_city" value="<?= htmlspecialchars($shipment['receiver_city'] ?? '') ?>" required placeholder="e.g. Mombasa">
                                </div>
                                <div class="col-12">
                                    <label class="form-label font-13">Drop-off Delivery Address *</label>
                                    <textarea class="form-control" name="receiver_address" id="receiver_address" rows="2" required placeholder="Estate, House/Office Number, Landmark"><?= htmlspecialchars($shipment['receiver_address'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Cargo Details & Dimensions -->
                    <div class="card shadow-sm border-0 rounded-3 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="ti ti-box me-2 text-primary"></i>3. Cargo Details, Weight &amp; Dimensions
                            </h6>
                            <span class="badge bg-light text-dark border font-11">Volumetric / Actual</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold font-13">Package Category</label>
                                    <select class="form-select" name="package_type">
                                        <option value="parcel" <?= ($shipment && $shipment['package_type'] === 'parcel') ? 'selected' : '' ?>>Standard Parcel</option>
                                        <option value="document" <?= ($shipment && $shipment['package_type'] === 'document') ? 'selected' : '' ?>>Document / Envelope</option>
                                        <option value="carton" <?= ($shipment && $shipment['package_type'] === 'carton') ? 'selected' : '' ?>>Heavy Carton</option>
                                        <option value="pallet" <?= ($shipment && $shipment['package_type'] === 'pallet') ? 'selected' : '' ?>>Pallet / Freight Crate</option>
                                        <option value="fragile" <?= ($shipment && $shipment['package_type'] === 'fragile') ? 'selected' : '' ?>>Fragile / Glassware</option>
                                        <option value="perishable" <?= ($shipment && $shipment['package_type'] === 'perishable') ? 'selected' : '' ?>>Perishable Goods</option>
                                        <option value="valuable" <?= ($shipment && $shipment['package_type'] === 'valuable') ? 'selected' : '' ?>>High-Value Electronics</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold font-13">Number of Pieces (Colli)</label>
                                    <input type="number" min="1" step="1" class="form-control" name="piece_count" id="inp_piece_count" value="<?= $shipment ? (int)$shipment['piece_count'] : 1 ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold font-13">Actual Gross Weight (KG) *</label>
                                    <div class="input-group">
                                        <input type="number" step="0.1" min="0.1" class="form-control" name="actual_weight_kg" id="inp_actual_weight" value="<?= $shipment ? (float)$shipment['actual_weight_kg'] : '2.0' ?>" required>
                                        <span class="input-group-text">KG</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Dimensions Row -->
                            <div class="p-3 bg-light rounded-3 mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-semibold font-13 text-dark"><i class="ti ti-ruler-2 me-1"></i>Package Dimensions (For Volumetric Weight: L &times; W &times; H &divide; 5000)</span>
                                    <small class="text-muted font-11">Leave blank if standard parcel</small>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Length</span>
                                            <input type="number" step="1" class="form-control" name="length_cm" id="inp_length" value="<?= $shipment ? (float)$shipment['length_cm'] : '25' ?>" placeholder="cm">
                                            <span class="input-group-text">cm</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Width</span>
                                            <input type="number" step="1" class="form-control" name="width_cm" id="inp_width" value="<?= $shipment ? (float)$shipment['width_cm'] : '20' ?>" placeholder="cm">
                                            <span class="input-group-text">cm</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Height</span>
                                            <input type="number" step="1" class="form-control" name="height_cm" id="inp_height" value="<?= $shipment ? (float)$shipment['height_cm'] : '15' ?>" placeholder="cm">
                                            <span class="input-group-text">cm</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label font-13">Item Description / Goods Contents</label>
                                <textarea class="form-control" name="item_description" rows="2" placeholder="e.g. Spare auto parts, clothing garments, electronic sensors"><?= htmlspecialchars($shipment['item_description'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="form-label font-13">Special Handling / Driver Instructions</label>
                                <input type="text" class="form-control" name="special_instructions" value="<?= htmlspecialchars($shipment['special_instructions'] ?? '') ?>" placeholder="e.g. Handle with care, call customer 30 minutes before arrival">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Tariff Calculation, Financials & Booking Summary -->
                <div class="col-xl-4 col-12">
                    <div class="card shadow-sm border-0 rounded-3 mb-4 sticky-top" style="top: 20px;">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="fw-bold mb-0 text-primary">
                                <i class="ti ti-receipt me-2"></i>Tariff &amp; Billing Summary
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <!-- Service Speed Select -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Service Speed</label>
                                <select class="form-select" name="service_type" id="sel_service_type">
                                    <option value="standard" <?= ($shipment && $shipment['service_type'] === 'standard') ? 'selected' : '' ?>>Standard Ground (24-48 hrs)</option>
                                    <option value="express" <?= ($shipment && $shipment['service_type'] === 'express') ? 'selected' : '' ?>>Express Next-Day (12-24 hrs)</option>
                                    <option value="same_day" <?= ($shipment && $shipment['service_type'] === 'same_day') ? 'selected' : '' ?>>Same-Day Priority (4-6 hrs)</option>
                                    <option value="economy" <?= ($shipment && $shipment['service_type'] === 'economy') ? 'selected' : '' ?>>Economy Bulk Cargo</option>
                                </select>
                            </div>

                            <!-- Weight Computation Display -->
                            <div class="p-3 bg-light rounded-3 mb-3">
                                <div class="d-flex justify-content-between mb-1 font-12 text-muted">
                                    <span>Actual Weight:</span>
                                    <span class="fw-semibold text-dark" id="disp_actual_wt">0.0 KG</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 font-12 text-muted">
                                    <span>Volumetric Weight:</span>
                                    <span class="fw-semibold text-dark" id="disp_volumetric_wt">0.0 KG</span>
                                </div>
                                <div class="d-flex justify-content-between pt-2 border-top">
                                    <span class="fw-bold font-13 text-primary">Chargeable Weight:</span>
                                    <span class="fw-bold font-14 text-primary" id="disp_chargeable_wt">0.0 KG</span>
                                </div>
                                <input type="hidden" name="volumetric_weight_kg" id="val_volumetric_wt" value="<?= $shipment ? (float)$shipment['volumetric_weight_kg'] : 0 ?>">
                                <input type="hidden" name="chargeable_weight_kg" id="val_chargeable_wt" value="<?= $shipment ? (float)$shipment['chargeable_weight_kg'] : 1.0 ?>">
                            </div>

                            <!-- Declared Value & COD Fields -->
                            <div class="mb-3">
                                <label class="form-label font-13">Declared Goods Value (KES)</label>
                                <input type="number" step="0.01" class="form-control" name="declared_value" id="inp_declared_value" value="<?= $shipment ? (float)$shipment['declared_value'] : 0 ?>" placeholder="0.00">
                                <small class="text-muted font-11">For insurance coverage (1% rate)</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label font-13 fw-semibold text-danger">Cash On Delivery (COD) Amount (KES)</label>
                                <input type="number" step="0.01" class="form-control border-danger" name="cod_amount" id="inp_cod_amount" value="<?= $shipment ? (float)$shipment['cod_amount'] : 0 ?>" placeholder="0.00">
                                <small class="text-muted font-11">Goods value to be collected from recipient</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Billing Payment Mode</label>
                                <select class="form-select" name="payment_mode" id="sel_payment_mode">
                                    <option value="prepaid" <?= ($shipment && $shipment['payment_mode'] === 'prepaid') ? 'selected' : '' ?>>Prepaid (Shipper pays freight now)</option>
                                    <option value="cod" <?= ($shipment && $shipment['payment_mode'] === 'cod') ? 'selected' : '' ?>>Cash On Delivery (Collect from receiver)</option>
                                    <option value="freight_collect" <?= ($shipment && $shipment['payment_mode'] === 'freight_collect') ? 'selected' : '' ?>>Freight Collect (Receiver pays freight)</option>
                                    <option value="corporate_account" <?= ($shipment && $shipment['payment_mode'] === 'corporate_account') ? 'selected' : '' ?>>Corporate Monthly Invoicing</option>
                                </select>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label font-12 text-muted">Payment Status</label>
                                    <select class="form-select form-select-sm" name="payment_status" id="sel_payment_status">
                                        <option value="paid" <?= ($shipment && $shipment['payment_status'] === 'paid') ? 'selected' : '' ?>>Paid</option>
                                        <option value="unpaid" <?= (!$shipment || $shipment['payment_status'] === 'unpaid') ? 'selected' : '' ?>>Unpaid</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label font-12 text-muted">Payment Method</label>
                                    <select class="form-select form-select-sm" name="payment_method">
                                        <option value="mpesa" <?= ($shipment && $shipment['payment_method'] === 'mpesa') ? 'selected' : '' ?>>M-Pesa</option>
                                        <option value="cash" <?= ($shipment && $shipment['payment_method'] === 'cash') ? 'selected' : '' ?>>Cash</option>
                                        <option value="card" <?= ($shipment && $shipment['payment_method'] === 'card') ? 'selected' : '' ?>>Card</option>
                                        <option value="bank_transfer" <?= ($shipment && $shipment['payment_method'] === 'bank_transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Financial Breakdown -->
                            <div class="p-3 bg-light rounded-3 mb-3">
                                <div class="d-flex justify-content-between mb-1 font-12 text-muted">
                                    <span>Base Freight:</span>
                                    <span class="fw-semibold text-dark" id="disp_freight">KES 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1 font-12 text-muted" id="row_disp_insurance" style="display: none;">
                                    <span>Insurance (1%):</span>
                                    <span class="fw-semibold text-dark" id="disp_insurance">KES 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 font-12 text-muted" id="row_disp_cod_fee" style="display: none;">
                                    <span>COD Handling:</span>
                                    <span class="fw-semibold text-dark" id="disp_cod_fee">KES 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between pt-2 border-top">
                                    <span class="fw-bold font-14 text-dark">Total Charges:</span>
                                    <span class="fw-bold font-18 text-primary" id="disp_total">KES 0.00</span>
                                </div>

                                <input type="hidden" name="freight_amount" id="val_freight_amount" value="<?= $shipment ? (float)$shipment['freight_amount'] : 0 ?>">
                                <input type="hidden" name="insurance_amount" id="val_insurance_amount" value="<?= $shipment ? (float)$shipment['insurance_amount'] : 0 ?>">
                                <input type="hidden" name="handling_fee" id="val_handling_fee" value="<?= $shipment ? (float)$shipment['handling_fee'] : 0 ?>">
                                <input type="hidden" name="total_charges" id="val_total_charges" value="<?= $shipment ? (float)$shipment['total_charges'] : 0 ?>">
                            </div>

                            <!-- Action Button -->
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold fs-15 shadow-sm" id="btnSubmitShipment">
                                <i class="ti ti-check me-1"></i>
                                <?= $shipment ? 'Update Consignment' : 'Book Consignment &amp; Print Waybill' ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- Modal: Add New Zone -->
<div class="modal fade" id="newZoneModal" tabindex="-1" aria-labelledby="newZoneModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 rounded-3">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title font-16 fw-bold" id="newZoneModalLabel">
                    <i class="ti ti-map-pin me-2"></i>Add New Logistics Zone
                </h5>
                <button type="button" class="btn-close text-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickZoneForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="quickZoneTargetField" value="#sel_origin_zone">
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Zone Name *</label>
                        <input type="text" class="form-control" id="qz_name" required placeholder="e.g. Western Kenya, Nairobi Metro, Mombasa Coastal">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold font-13">Zone Code / Abbreviation *</label>
                        <input type="text" class="form-control text-uppercase" id="qz_code" required placeholder="e.g. WST, NBO, MBA" maxlength="15">
                        <div class="form-text font-11">Short identification code used for routing and billing.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label font-13">Coverage / Description</label>
                        <textarea class="form-control" id="qz_description" rows="2" placeholder="List towns, regions or landmarks covered"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary font-13" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-13" id="btnSaveQuickZone">
                        <i class="ti ti-check me-1"></i>Save &amp; Select Zone
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add New Customer -->
<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-labelledby="newCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow border-0 rounded-3">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title font-16 fw-bold" id="newCustomerModalLabel">
                    <i class="ti ti-user-plus me-2"></i>Add New Client to Database
                </h5>
                <button type="button" class="btn-close text-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickCustomerForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="quickCustomerTargetType" value="sender">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold font-13">Client Full Name / Company *</label>
                            <input type="text" class="form-control" id="qc_name" required placeholder="e.g. Sarah Mwangi or Zenith Logistics Ltd">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold font-13">Phone Number *</label>
                            <input type="text" class="form-control" id="qc_phone" required placeholder="e.g. +254 712 345678">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-13">Email Address</label>
                            <input type="email" class="form-control" id="qc_email" placeholder="client@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-13">Town / City</label>
                            <input type="text" class="form-control" id="qc_city" placeholder="e.g. Nairobi">
                        </div>
                        <div class="col-12">
                            <label class="form-label font-13">Physical / Delivery Address</label>
                            <textarea class="form-control" id="qc_address" rows="2" placeholder="Building, Street, Office / House Number"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary font-13" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success font-13" id="btnSaveQuickCustomer">
                        <i class="ti ti-check me-1"></i>Save Client &amp; Auto-fill
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
$(document).ready(function() {
    // Dynamic Zone Modal setup
    $('#newZoneModal').on('show.bs.modal', function(event) {
        var trigger = $(event.relatedTarget);
        var targetSelect = trigger.data('zone-target') || '#sel_origin_zone';
        $('#quickZoneForm')[0].reset();
        $('#quickZoneTargetField').val(targetSelect);
    });

    $('#quickZoneForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveQuickZone');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
        
        var name = $('#qz_name').val().trim();
        var code = $('#qz_code').val().trim().toUpperCase();
        var desc = $('#qz_description').val().trim();
        var targetField = $('#quickZoneTargetField').val();

        $.post('ajax/logistics_handler.php', {
            action: 'save_zone',
            name: name,
            code: code,
            description: desc
        }, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save &amp; Select Zone');
            if (res.success) {
                var newOpt = $('<option>', {
                    value: res.id,
                    text: res.name + ' (' + res.code + ')'
                });
                
                // Append to both zone selectors so user has it everywhere
                $('#sel_origin_zone').append(newOpt.clone());
                $('#sel_dest_zone').append(newOpt.clone());
                
                // Select in active target
                $(targetField).val(res.id).trigger('change');

                var modalEl = document.getElementById('newZoneModal');
                var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Zone Added!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } else {
                alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save &amp; Select Zone');
            alert('Error adding zone.');
        });
    });

    // Dynamic Customer Modal setup
    $('#newCustomerModal').on('show.bs.modal', function(event) {
        var trigger = $(event.relatedTarget);
        var targetType = trigger.data('cust-target') || 'sender';
        $('#quickCustomerForm')[0].reset();
        $('#quickCustomerTargetType').val(targetType);
        
        if (targetType === 'sender') {
            $('#newCustomerModalLabel').html('<i class="ti ti-user-plus me-2"></i>Add New Sender Client');
        } else {
            $('#newCustomerModalLabel').html('<i class="ti ti-user-plus me-2"></i>Add New Consignee Client');
        }
    });

    $('#quickCustomerForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSaveQuickCustomer');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        var targetType = $('#quickCustomerTargetType').val();
        var cData = {
            action: 'save_customer',
            name: $('#qc_name').val().trim(),
            phone: $('#qc_phone').val().trim(),
            email: $('#qc_email').val().trim(),
            city: $('#qc_city').val().trim(),
            address: $('#qc_address').val().trim()
        };

        $.post('ajax/logistics_handler.php', cData, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Client &amp; Auto-fill');
            if (res.success) {
                var optText = res.name + ' (' + res.phone + ')';
                var opt = $('<option>', {
                    value: res.id,
                    text: optText,
                    'data-name': res.name,
                    'data-phone': res.phone,
                    'data-email': res.email,
                    'data-city': res.city,
                    'data-address': res.address
                });

                // Add to both pickers
                $('#sender_customer_select').append(opt.clone());
                $('#receiver_customer_select').append(opt.clone());

                if (targetType === 'sender') {
                    $('#sender_customer_select').val(res.id);
                    $('#sender_customer_id').val(res.id);
                    $('#sender_name').val(res.name);
                    $('#sender_phone').val(res.phone);
                    $('#sender_email').val(res.email);
                    $('#sender_city').val(res.city);
                    $('#sender_address').val(res.address);
                } else {
                    $('#receiver_customer_select').val(res.id);
                    $('#receiver_customer_id').val(res.id);
                    $('#receiver_name').val(res.name);
                    $('#receiver_phone').val(res.phone);
                    $('#receiver_email').val(res.email);
                    $('#receiver_city').val(res.city);
                    $('#receiver_address').val(res.address);
                }

                var modalEl = document.getElementById('newCustomerModal');
                var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Client Added!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } else {
                alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Save Client &amp; Auto-fill');
            alert('Error adding customer.');
        });
    });

    // 1. Existing Customer Picker (Sender)
    $('#sender_customer_select').on('change', function() {
        var opt = $(this).find(':selected');
        if (opt.val()) {
            $('#sender_customer_id').val(opt.val());
            $('#sender_name').val(opt.data('name'));
            $('#sender_phone').val(opt.data('phone'));
            $('#sender_email').val(opt.data('email'));
            $('#sender_address').val(opt.data('address'));
            $('#sender_city').val(opt.data('city'));
        }
    });

    // 2. Existing Customer Picker (Receiver)
    $('#receiver_customer_select').on('change', function() {
        var opt = $(this).find(':selected');
        if (opt.val()) {
            $('#receiver_customer_id').val(opt.val());
            $('#receiver_name').val(opt.data('name'));
            $('#receiver_phone').val(opt.data('phone'));
            $('#receiver_email').val(opt.data('email'));
            $('#receiver_address').val(opt.data('address'));
            $('#receiver_city').val(opt.data('city'));
        }
    });

    // 3. Live Freight Re-calculation triggers
    var calcFields = '#sel_origin_zone, #sel_dest_zone, #sel_service_type, #inp_actual_weight, #inp_length, #inp_width, #inp_height, #inp_piece_count, #inp_declared_value, #inp_cod_amount';
    $(calcFields).on('input change', recalculateTariff);

    // Initial calculation on load
    recalculateTariff();

    function recalculateTariff() {
        var originZ   = $('#sel_origin_zone').val();
        var destZ     = $('#sel_dest_zone').val();
        var speed     = $('#sel_service_type').val();
        var weight    = parseFloat($('#inp_actual_weight').val()) || 1.0;
        var l         = parseFloat($('#inp_length').val()) || 0;
        var w         = parseFloat($('#inp_width').val()) || 0;
        var h         = parseFloat($('#inp_height').val()) || 0;
        var pcs       = parseInt($('#inp_piece_count').val()) || 1;
        var declared  = parseFloat($('#inp_declared_value').val()) || 0;
        var cod       = parseFloat($('#inp_cod_amount').val()) || 0;

        // Auto-switch payment mode if COD has value
        if (cod > 0 && $('#sel_payment_mode').val() === 'prepaid') {
            $('#sel_payment_mode').val('cod');
            $('#sel_payment_status').val('unpaid');
        }

        $.post('ajax/logistics_handler.php', {
            action: 'calculate_freight',
            origin_zone_id: originZ,
            dest_zone_id: destZ,
            service_type: speed,
            actual_weight_kg: weight,
            length_cm: l,
            width_cm: w,
            height_cm: h,
            piece_count: pcs,
            declared_value: declared,
            cod_amount: cod
        }, function(res) {
            if (res.success) {
                var d = res.data;
                $('#disp_actual_wt').text(weight.toFixed(1) + ' KG');
                $('#disp_volumetric_wt').text(d.volumetric_weight_kg.toFixed(1) + ' KG');
                $('#disp_chargeable_wt').text(d.chargeable_weight_kg.toFixed(1) + ' KG');

                $('#val_volumetric_wt').val(d.volumetric_weight_kg);
                $('#val_chargeable_wt').val(d.chargeable_weight_kg);

                $('#disp_freight').text('KES ' + parseFloat(d.freight_amount).toLocaleString(undefined, {minimumFractionDigits: 2}));
                $('#val_freight_amount').val(d.freight_amount);

                if (d.insurance_amount > 0) {
                    $('#row_disp_insurance').show();
                    $('#disp_insurance').text('KES ' + parseFloat(d.insurance_amount).toLocaleString(undefined, {minimumFractionDigits: 2}));
                } else {
                    $('#row_disp_insurance').hide();
                }
                $('#val_insurance_amount').val(d.insurance_amount);

                if (d.handling_fee > 0) {
                    $('#row_disp_cod_fee').show();
                    $('#disp_cod_fee').text('KES ' + parseFloat(d.handling_fee).toLocaleString(undefined, {minimumFractionDigits: 2}));
                } else {
                    $('#row_disp_cod_fee').hide();
                }
                $('#val_handling_fee').val(d.handling_fee);

                $('#disp_total').text('KES ' + parseFloat(d.total_charges).toLocaleString(undefined, {minimumFractionDigits: 2}));
                $('#val_total_charges').val(d.total_charges);
            }
        }, 'json');
    }

    // 4. Form Submit
    $('#shipmentBookingForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitShipment');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving Consignment...');

        var data = $(this).serialize();
        data += '&action=save_shipment';

        $.post('ajax/logistics_handler.php', data, function(res) {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Book Consignment &amp; Print Waybill');
            if (res.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Consignment Booked!',
                        text: res.message,
                        showCancelButton: true,
                        confirmButtonText: '<i class="ti ti-printer me-1"></i>Print Waybill',
                        cancelButtonText: '<i class="ti ti-list me-1"></i>Go to Shipments',
                        confirmButtonColor: '#0284c7'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.open('waybill-print/' + res.uuid, '_blank');
                            window.location.href = 'shipments';
                        } else {
                            window.location.href = 'shipments';
                        }
                    });
                } else {
                    alert(res.message);
                    window.location.href = 'shipments';
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Booking Error', text: res.message });
                } else {
                    alert(res.message);
                }
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Book Consignment &amp; Print Waybill');
            alert('A network error occurred while booking consignment.');
        });
    });
});
</script>
