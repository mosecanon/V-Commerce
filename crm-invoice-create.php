<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('create_invoices');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Generate invoice number
$inv_no = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

// Store POST data for form repopulation on error
$postData = $_POST ?? [];

// Helper function to convert technical errors to user-friendly messages
function getUserFriendlyError($message) {
    $message = strtolower($message);
    
    // Duplicate entry
    if (strpos($message, 'duplicate entry') !== false || strpos($message, 'duplicate key') !== false) {
        return 'This invoice number already exists. Please use a different invoice number.';
    }
    
    // Foreign key constraint
    if (strpos($message, 'foreign key constraint') !== false || strpos($message, 'cannot add or update a child row') !== false) {
        return 'Invalid reference. Please check that the customer, product, or tax exists.';
    }
    
    // Invalid datetime/date format
    if (strpos($message, 'invalid datetime format') !== false || 
        strpos($message, 'incorrect date value') !== false ||
        strpos($message, 'incorrect datetime value') !== false) {
        return 'Invalid date format. Please check the invoice date and due date fields.';
    }
    
    // Data too long
    if (strpos($message, 'data too long') !== false || strpos($message, 'value too long') !== false) {
        return 'One of the fields contains too much text. Please shorten your input.';
    }
    
    // Cannot add or update child row
    if (strpos($message, 'cannot add or update') !== false) {
        return 'Invalid selection. Please check that all selected items (customer, products, taxes) are valid.';
    }
    
    // Out of range
    if (strpos($message, 'out of range') !== false) {
        return 'A number is too large. Please check quantities, prices, or amounts.';
    }
    
    // Column cannot be null
    if (strpos($message, 'cannot be null') !== false || strpos($message, 'column .* cannot be null') !== false) {
        return 'A required field is missing. Please fill in all required fields marked with *.';
    }
    
    // Integrity constraint
    if (strpos($message, 'integrity constraint') !== false) {
        return 'Data integrity error. Please check your input and try again.';
    }
    
    // Connection/timeout
    if (strpos($message, 'connection') !== false || strpos($message, 'timeout') !== false) {
        return 'Database connection issue. Please try again in a moment.';
    }
    
    // Generic fallback - show first sentence only, clean it up
    $clean = preg_replace('/\s+/', ' ', $message);
    $clean = trim($clean);
    $clean = ucfirst($clean);
    if (strlen($clean) > 200) {
        $clean = substr($clean, 0, 200) . '...';
    }
    return 'An error occurred while saving the invoice. ' . $clean;
}

// Handle form submit BEFORE any HTML output
$error = null;
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $invCheck = EntitlementService::canCreateInvoice($tenant_id);
        if (!$invCheck['allowed']) {
            throw new Exception($invCheck['message']);
        }
        if (!empty($_POST['save_as_new_customer']) && empty($_POST['customer_id'])) {
            $custCheck = EntitlementService::canCreateCustomer($tenant_id);
            if (!$custCheck['allowed']) {
                throw new Exception($custCheck['message']);
            }
        }

        $pdo->beginTransaction();

        $subtotal = (float)($_POST['subtotal'] ?? 0);
        $tax_amt  = (float)($_POST['tax_amount'] ?? 0);
        $discount = (float)($_POST['discount_amount'] ?? 0);
        $total    = max(0, $subtotal + $tax_amt - $discount);
        $deduct_stock = (int)($_POST['deduct_stock'] ?? 0);
        $cust_id = (int)($_POST['customer_id'] ?? 0) ?: null;

        // Get customer name for denormalized column
        $cName = trim($_POST['client_name'] ?? '');
        $cEmail = trim($_POST['client_email'] ?? '');
        $cPhone = trim($_POST['client_phone'] ?? '');

        if ($cust_id && empty($cName)) {
            $cstmt = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(name),''), CONCAT(first_name,' ',last_name)) AS name, email, phone FROM customers WHERE id = ?");
            $cstmt->execute([$cust_id]);
            $cData = $cstmt->fetch(PDO::FETCH_ASSOC);
            if ($cData) {
                $cName = $cData['name'] ?? '';
                $cEmail = $cData['email'] ?? '';
                $cPhone = $cData['phone'] ?? '';
            }
        } elseif (!$cust_id && !empty($cName) && !empty($_POST['save_as_new_customer'])) {
            try {
                $newCustStmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, first_name, email, phone, status, created_at) VALUES (?,?,?,?,?,'active',NOW())");
                $newCustStmt->execute([$tenant_id, $cName, $cName, $cEmail, $cPhone]);
                $cust_id = (int)$pdo->lastInsertId();
            } catch (Exception $ce) {}
        }

        $inv_date = $_POST['invoice_date'] ?? date('Y-m-d');
        $template = in_array($_POST['template'] ?? '', ['modern', 'premium', 'minimal', 'corporate', 'creative', 'african']) ? $_POST['template'] : 'modern';

        $inv_uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
        $currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($tenant_id) : ['code'=>'KES','symbol'=>'KSh'];
        $currencySymbol = $currInfo['symbol'] ?: 'KSh';

        $stmt = $pdo->prepare("
            INSERT INTO invoices (
              uuid, tenant_id, customer_id, customer_name, client_name, client_email, client_phone,
              invoice_number, invoice_date, issue_date, due_date, template, currency_symbol,
              subtotal, tax_amount, discount, discount_amount, total_amount, amount_paid, paid_amount, amount_due, status,
              deduct_stock, notes, created_by, created_at
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,?,'draft',?,?,?,NOW())
        ");
        $stmt->execute([
            $inv_uuid,
            $tenant_id,
            $cust_id,
            $cName,
            $cName,
            $cEmail,
            $cPhone,
            $_POST['invoice_number'] ?? $inv_no,
            $inv_date,
            $inv_date,
            !empty($_POST['due_date']) ? $_POST['due_date'] : null,
            $template,
            $currencySymbol,
            $subtotal,
            $tax_amt,
            $discount,
            $discount,
            $total,
            $total,
            $deduct_stock,
            $_POST['notes'] ?? '',
            $user_id,
        ]);
        $invoice_id = (int)$pdo->lastInsertId();

        // Insert line items
        $items = $_POST['items'] ?? [];
        $itemStmt = $pdo->prepare("
            INSERT INTO invoice_items (
                invoice_id, product_id, description, item_description, item_name,
                quantity, qty, unit_price, price, tax_rate, total, amount, sort_order, created_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ");
        foreach ($items as $idx => $item) {
            if (empty($item['description']) && empty($item['product_id'])) continue;
            $qty = (float)($item['quantity'] ?? 1);
            $price = (float)($item['unit_price'] ?? 0);
            $taxR = (float)($item['tax_rate'] ?? 0);
            $lineTotal = (float)($item['total'] ?? ($qty * $price));
            $pid = (int)($item['product_id'] ?? 0) ?: null;
            $desc = trim($item['description'] ?? '');

            $itemStmt->execute([
                $invoice_id,
                $pid,
                $desc,
                $desc,
                $desc,
                $qty,
                $qty,
                $price,
                $price,
                $taxR,
                $lineTotal,
                $lineTotal,
                $idx
            ]);

            // DEDUCT STOCK if toggle is ON
            if ($deduct_stock && $pid && $qty > 0) {
                try {
                    $pdo->prepare("UPDATE product_stocks SET current_stock = GREATEST(0, current_stock - ?) WHERE product_id = ? AND tenant_id = ?")
                        ->execute([$qty, $pid, $tenant_id]);
                } catch (Exception $se) {
                    error_log("Stock deduct failed for product {$pid}: " . $se->getMessage());
                }
            }
        }

        $pdo->commit();
        EntitlementService::incrementUsage($tenant_id, 'invoices', 1);
        header('Location: ' . url('crm-invoices/view/' . $invoice_id) . '?created=1');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = getUserFriendlyError($e->getMessage());
    }
}

// Load navigation and dropdown data for GET
include_once 'inc/navigation.php';

try {
    $cust_stmt = $pdo->prepare("
        SELECT id, 
               COALESCE(NULLIF(TRIM(name),''), NULLIF(TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))),''), company, CONCAT('Customer #', id)) AS display_name,
               email, phone, address 
        FROM customers 
        WHERE (tenant_id = ?) AND (status IS NULL OR status != 'deleted') 
        ORDER BY display_name ASC
    ");
    $cust_stmt->execute([$tenant_id]);
    $customers = $cust_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $customers = []; }

try {
    $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, COALESCE(ps.current_stock, 0) AS stock FROM products p LEFT JOIN product_stocks ps ON ps.product_id = p.id AND ps.tenant_id = p.tenant_id WHERE p.tenant_id = ? GROUP BY p.id ORDER BY p.name");
    $prod_stmt->execute([$tenant_id]);
    $products = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $products = []; }

try {
    $tax_stmt = $pdo->prepare("SELECT id, COALESCE(name, tax_name) AS name, rate FROM taxes WHERE (tenant_id = ?) AND status = 'active' ORDER BY rate");
    $tax_stmt->execute([$tenant_id]);
    $taxes = $tax_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $taxes = []; }
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Create Invoice</h4>
        <h6><a href="<?= url('crm-invoices') ?>">Invoices</a> &raquo; New</h6>
      </div>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="ti ti-alert-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="invoiceForm">
      <div class="row g-4">
        <!-- Left: Invoice Details -->
        <div class="col-md-8">
          <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light"><h6 class="mb-0 fw-bold">Invoice Details</h6></div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-bold">Invoice Number *</label>
                  <input type="text" name="invoice_number" class="form-control" value="<?= htmlspecialchars((string)($postData['invoice_number'] ?? $inv_no)) ?>" required>
                </div>
                <div class="col-md-6">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold mb-0">Select Existing Customer</label>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none fw-bold text-primary" onclick="openQuickAddCustomerModal()" data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal">
                      <i class="ti ti-plus me-1"></i>+ Quick Add
                    </button>
                  </div>
                  <select name="customer_id" id="invoiceCustomerSelect" class="form-select" onchange="autofillInvoiceCustomer(this)">
                    <option value="">-- Choose Customer or Enter Below --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>"
                            data-name="<?= htmlspecialchars((string)($c['display_name'] ?? '')) ?>"
                            data-email="<?= htmlspecialchars((string)($c['email'] ?? '')) ?>"
                            data-phone="<?= htmlspecialchars((string)($c['phone'] ?? '')) ?>"
                            <?= ($postData['customer_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string)($c['display_name'] ?? '')) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label fw-bold">Customer Name *</label>
                  <input type="text" name="client_name" id="inv_client_name" class="form-control" placeholder="Customer Name or Business" required value="<?= htmlspecialchars((string)($postData['client_name'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Customer Email</label>
                  <input type="email" name="client_email" id="inv_client_email" class="form-control" placeholder="customer@example.com" value="<?= htmlspecialchars((string)($postData['client_email'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Customer Phone</label>
                  <input type="text" name="client_phone" id="inv_client_phone" class="form-control" placeholder="+254 700 000 000" value="<?= htmlspecialchars((string)($postData['client_phone'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Invoice Date</label>
                  <input type="date" name="invoice_date" class="form-control" value="<?= htmlspecialchars((string)($postData['invoice_date'] ?? date('Y-m-d'))) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Due Date</label>
                  <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars((string)($postData['due_date'] ?? '')) ?>">
                </div>
                <div class="col-md-6 d-flex align-items-center pt-3">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="save_as_new_customer" value="1" id="saveInvoiceCustomerCheck" <?= !empty($postData['save_as_new_customer']) ? 'checked' : '' ?>>
                    <label class="form-check-label small text-muted" for="saveInvoiceCustomerCheck">
                      Save entered customer as new contact
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Line Items -->
          <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h6 class="mb-0 fw-bold">Line Items</h6>
              <button type="button" class="btn btn-sm btn-primary" onclick="addLineItem()">
                <i class="ti ti-plus me-1"></i> Add Line
              </button>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table mb-0" id="lineItemsTable">
                  <thead class="table-light">
                    <tr>
                      <th style="width:35%">Product / Description</th>
                      <th>Unit Price</th>
                      <th style="width:12%">Qty</th>
                      <th style="width:12%">Tax %</th>
                      <th>Total</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody id="lineItems">
                    <tr>
                      <td>
                        <select name="items[0][product_id]" class="form-select form-select-sm product-select" onchange="fillPrice(this, 0)">
                          <option value="">Custom item</option>
                          <?php foreach ($products as $p): ?>
                          <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>" data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (Stock: <?= $p['stock'] ?>)
                          </option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="items[0][description]" class="form-control form-control-sm mt-1" placeholder="Description">
                      </td>
                      <td><input type="number" name="items[0][unit_price]" class="form-control form-control-sm item-price text-end" step="0.01" value="0.00" oninput="calcTotals()"></td>
                      <td><input type="number" name="items[0][quantity]" class="form-control form-control-sm item-qty text-center" min="0.1" step="any" value="1" oninput="calcTotals()"></td>
                      <td><input type="number" name="items[0][tax_rate]" class="form-control form-control-sm item-tax text-center" step="0.5" value="0" oninput="calcTotals()"></td>
                      <td><input type="number" name="items[0][total]" class="form-control form-control-sm item-total text-end fw-bold" step="0.01" value="0.00" readonly></td>
                      <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="ti ti-trash"></i></button></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Notes -->
          <div class="card">
            <div class="card-body">
              <label class="form-label fw-bold">Notes / Payment Terms</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Payment terms, notes to customer..."><?= htmlspecialchars((string)($postData['notes'] ?? '')) ?></textarea>
            </div>
          </div>
        </div>

        <!-- Right: Totals & Options -->
        <div class="col-md-4">
          <!-- Stock Deduction Toggle -->
          <div class="card mb-4 border-warning">
            <div class="card-header bg-warning bg-opacity-10">
              <h6 class="mb-0 fw-bold"><i class="ti ti-package me-2"></i>Inventory Deduction</h6>
            </div>
            <div class="card-body">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="deduct_stock" value="1" id="deductStockToggle" <?= !empty($postData['deduct_stock']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-bold" for="deductStockToggle">
                  Deduct from Physical Stock
                </label>
              </div>
              <small class="text-muted d-block">
                When enabled, saving this invoice will <strong>reduce inventory stock levels</strong>
                for each product line item.
              </small>
              <div id="stockWarning" class="alert alert-warning mt-2 mb-0 py-2 d-none" style="font-size:12px;">
                <i class="ti ti-alert-triangle me-1"></i>
                Stock will be deducted immediately on save.
              </div>
            </div>
          </div>

          <!-- Invoice Template Selector -->
          <div class="card mb-4 border-primary">
            <div class="card-header bg-primary bg-opacity-10"><h6 class="mb-0 fw-bold"><i class="ti ti-palette me-2"></i>Invoice Template</h6></div>
            <div class="card-body">
              <div class="row g-2">
                <?php 
                $invTemplates = [
                    'modern'    => ['Modern', '#176FB8', 'Clean & Corporate Cyan'],
                    'premium'   => ['Premium', '#B45309', 'Executive Gold & Slate'],
                    'minimal'   => ['Minimal', '#334155', 'Refined Typography'],
                    'corporate' => ['Corporate', '#1E3A8A', 'Classic Navy Business'],
                    'creative'  => ['Creative', '#7C3AED', 'Vibrant Modern Violet'],
                    'african'   => ['African', '#C2410C', 'Warm Earth & Amber']
                ];
                foreach ($invTemplates as $tKey => $tMeta): ?>
                <div class="col-6">
                  <label class="border rounded p-2 text-center d-block cursor-pointer position-relative h-100 inv-template-opt <?= ($postData['template'] ?? 'modern') === $tKey ? 'border-primary bg-primary bg-opacity-10' : '' ?>" style="cursor:pointer;" onclick="selectInvTmpl('<?= $tKey ?>')">
                    <input type="radio" name="template" value="<?= $tKey ?>" <?= ($postData['template'] ?? 'modern') === $tKey ? 'checked' : '' ?> class="d-none">
                    <div class="rounded-circle mx-auto mb-1" style="width:20px;height:20px;background:<?= $tMeta[1] ?>;"></div>
                    <strong class="d-block small"><?= $tMeta[0] ?></strong>
                    <span class="text-muted" style="font-size:10px;"><?= $tMeta[2] ?></span>
                  </label>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Totals -->
          <div class="card mb-4 border-2 shadow-sm">
            <div class="card-header bg-light"><h6 class="mb-0 fw-bold">Invoice Summary</h6></div>
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                <span class="fw-bold fs-14 text-dark">Subtotal:</span>
                <strong class="fs-4 text-primary fw-bolder" id="display_subtotal">0.00</strong>
              </div>
              <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="form-label small text-muted mb-0">Tax / VAT</label>
                  <span class="small fw-bold text-primary" id="display_tax">0.00</span>
                </div>
                <div class="input-group input-group-sm mb-1">
                  <select class="form-select form-select-sm" id="presetTaxSelect" onchange="applyTaxPreset(this)">
                    <option value="">Preset Tax Rate...</option>
                    <option value="0">0% (Zero Tax)</option>
                    <?php foreach ($taxes as $t): ?>
                    <option value="<?= $t['rate'] ?>"><?= htmlspecialchars((string)($t['name'] ?? 'Tax')) ?> (<?= $t['rate'] ?>%)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="input-group input-group-sm">
                  <span class="input-group-text small" style="font-size:11px;">Manual Tax:</span>
                  <input type="number" name="tax_amount" id="tax_amount" class="form-control form-control-sm text-end" step="0.01" value="0.00" oninput="calcTotals(true)" placeholder="0.00">
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label small text-muted">Discount</label>
                <input type="number" name="discount_amount" id="discount_amount" class="form-control form-control-sm text-end" step="0.01" value="0.00" oninput="calcTotals()">
              </div>
              
              <!-- Large Prominent Total Box -->
              <div class="total-payable-card">
                <div class="total-label">Total Payable</div>
                <div class="total-amount" id="display_total">0.00</div>
              </div>
              <input type="hidden" name="subtotal" id="subtotal" value="0">
            </div>
          </div>

          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary btn-lg shadow">
              <i class="ti ti-device-floppy me-2"></i> Save Invoice
            </button>
            <a href="<?= url('crm-invoices') ?>" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
var rowCount = 1;
var manualTaxOverride = false;

function addLineItem() {
    var idx = rowCount++;
    var pOpts = `<option value="">Custom item</option>`;
    <?php foreach ($products as $p): ?>
    pOpts += `<option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= addslashes((string)$p['name']) ?>" data-stock="<?= $p['stock'] ?>"><?= addslashes((string)$p['name']) ?> (Stock: <?= $p['stock'] ?>)</option>`;
    <?php endforeach; ?>

    var row = `<tr>
      <td>
        <select name="items[${idx}][product_id]" class="form-select form-select-sm product-select" onchange="fillPrice(this, ${idx})">
          ${pOpts}
        </select>
        <input type="text" name="items[${idx}][description]" class="form-control form-control-sm mt-1" placeholder="Description">
      </td>
      <td><input type="number" name="items[${idx}][unit_price]" class="form-control form-control-sm item-price text-end" step="0.01" value="0.00" oninput="calcTotals()"></td>
      <td><input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm item-qty text-center" min="0.1" step="any" value="1" oninput="calcTotals()"></td>
      <td><input type="number" name="items[${idx}][tax_rate]" class="form-control form-control-sm item-tax text-center" step="0.5" value="0" oninput="calcTotals()"></td>
      <td><input type="number" name="items[${idx}][total]" class="form-control form-control-sm item-total text-end fw-bold" step="0.01" value="0.00" readonly></td>
      <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="ti ti-trash"></i></button></td>
    </tr>`;
    document.getElementById('lineItems').insertAdjacentHTML('beforeend', row);
}

function removeRow(btn) {
    var tbody = document.getElementById('lineItems');
    if (tbody.querySelectorAll('tr').length > 1) {
        btn.closest('tr').remove();
        calcTotals();
    }
}

function fillPrice(sel, idx) {
    var opt = sel.options[sel.selectedIndex];
    var price = opt.getAttribute('data-price') || 0;
    var name = opt.getAttribute('data-name') || '';
    var row = sel.closest('tr');
    row.querySelector('.item-price').value = parseFloat(price).toFixed(2);
    var descInput = row.querySelector('input[name*="description"]');
    if (name && (!descInput.value || descInput.value.length === 0)) {
        descInput.value = name;
    }
    calcTotals();
}

function calcTotals(isManualTax = false) {
    if (isManualTax) {
        manualTaxOverride = true;
    }
    var sub = 0;
    var itemTaxSum = 0;
    document.querySelectorAll('#lineItems tr').forEach(function(row) {
        var price = parseFloat(row.querySelector('.item-price')?.value || 0);
        var qty   = parseFloat(row.querySelector('.item-qty')?.value || 0);
        var taxR  = parseFloat(row.querySelector('.item-tax')?.value || 0);
        var lineRaw = price * qty;
        var lineTax = lineRaw * (taxR / 100);
        var totInput = row.querySelector('.item-total');
        if (totInput) totInput.value = lineRaw.toFixed(2);
        sub += lineRaw;
        itemTaxSum += lineTax;
    });

    var taxAmt = 0;
    if (manualTaxOverride) {
        taxAmt = parseFloat(document.getElementById('tax_amount').value || 0);
    } else {
        taxAmt = itemTaxSum;
        document.getElementById('tax_amount').value = taxAmt.toFixed(2);
    }

    var discount = parseFloat(document.getElementById('discount_amount').value || 0);
    var total = Math.max(0, sub + taxAmt - discount);

    document.getElementById('subtotal').value = sub.toFixed(2);
    document.getElementById('display_subtotal').textContent = sub.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('display_tax').textContent = taxAmt.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('display_total').textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function applyTaxPreset(sel) {
    if (sel.value === '') return;
    var rate = parseFloat(sel.value || 0);
    manualTaxOverride = false;
    document.querySelectorAll('#lineItems .item-tax').forEach(function(inp) {
        inp.value = rate;
    });
    calcTotals();
}

// Stock toggle warning
document.getElementById('deductStockToggle').addEventListener('change', function() {
    document.getElementById('stockWarning').classList.toggle('d-none', !this.checked);
});

function selectInvTmpl(tmpl) {
    document.querySelectorAll('.inv-template-opt').forEach(function(el) {
        el.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
        var r = el.querySelector('input[type="radio"]');
        if (r && r.value === tmpl) {
            r.checked = true;
            el.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
        }
    });
}

function autofillInvoiceCustomer(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('inv_client_name').value = opt.getAttribute('data-name') || '';
    document.getElementById('inv_client_email').value = opt.getAttribute('data-email') || '';
    document.getElementById('inv_client_phone').value = opt.getAttribute('data-phone') || '';
}

function openQuickAddCustomerModal() {
    const el = document.getElementById('quickAddCustomerModal');
    if (el) {
        const modal = bootstrap.Modal.getOrCreateInstance(el);
        modal.show();
    }
}

function submitQuickAddCustomer(e) {
    e.preventDefault();
    const form = document.getElementById('quickAddCustomerForm');
    const btn = document.getElementById('btnSaveQuickCustomer');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    const formData = new FormData(form);
    fetch('<?= $base_url ?>api/customers/add_customer.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = 'Save Customer';
        if (res.success) {
            const select = document.getElementById('invoiceCustomerSelect');
            const opt = document.createElement('option');
            opt.value = res.customer_id;
            opt.textContent = res.customer_name;
            opt.dataset.name = res.customer_name;
            opt.dataset.email = res.email || '';
            opt.dataset.phone = res.phone || '';
            opt.dataset.address = res.address || '';
            opt.selected = true;
            select.appendChild(opt);

            // Populate form inputs
            document.getElementById('inv_client_name').value = res.customer_name;
            document.getElementById('inv_client_email').value = res.email || '';
            document.getElementById('inv_client_phone').value = res.phone || '';

            // Close modal
            const modalEl = document.getElementById('quickAddCustomerModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            form.reset();
        } else {
            alert(res.message || 'Could not add customer');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = 'Save Customer';
        alert('Server connection error. Please try again.');
    });
}

calcTotals();
</script>

<!-- Quick Add Customer Modal -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-light">
        <h5 class="modal-title fw-bold"><i class="ti ti-user-plus me-2 text-primary"></i>Quick Add Customer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickAddCustomerForm" onsubmit="submitQuickAddCustomer(event)">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">First Name *</label>
              <input type="text" name="first_name" class="form-control" required placeholder="John">
            </div>
            <div class="col-md-6">
              <label class="form-label">Last Name</label>
              <input type="text" name="last_name" class="form-control" placeholder="Doe">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Phone Number *</label>
              <input type="text" name="phone" class="form-control" required placeholder="+254 700 000 000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" placeholder="john@example.com">
            </div>
            <div class="col-12">
              <label class="form-label">Address / Location</label>
              <input type="text" name="address" class="form-control" placeholder="City, Street, Suite">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="btnSaveQuickCustomer" class="btn btn-primary">Save Customer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include_once 'inc/footer.php'; ?>
