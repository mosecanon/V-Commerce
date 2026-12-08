<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('edit_invoices');
require_once 'inc/cache.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));

if (!$id) {
    header('Location: ' . url('crm-invoices'));
    exit;
}

// Fetch invoice
$stmt = $pdo->prepare("
    SELECT i.*, 
           c.name AS cust_name, c.email AS cust_email, c.phone AS cust_phone, c.address AS cust_address
    FROM invoices i
    LEFT JOIN customers c ON i.customer_id = c.id
    WHERE i.id = ? AND i.tenant_id = ?
");
$stmt->execute([$id, $tenant_id]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    include_once 'inc/navigation.php';
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Invoice #{$id} not found.</div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

$isPaid = (strtolower((string)($invoice['status'] ?? '')) === 'paid');

// Handle POST updates before navigation & HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $newStatus = in_array($_POST['status'] ?? '', ['draft', 'sent', 'paid', 'overdue', 'cancelled']) ? $_POST['status'] : ($invoice['status'] ?? 'draft');

        // CASE 1: Invoice was already marked as PAID
        // The user can ONLY change the status (e.g. from paid to draft/sent if made a mistake)
        if ($isPaid) {
            $pdo->beginTransaction();
            if ($newStatus !== 'paid') {
                // If reverting from paid, balance due returns to total_amount minus any prior partial payment
                $priorPaid = (float)($invoice['amount_paid'] ?: ($invoice['paid_amount'] ?: 0));
                $totAmt = (float)$invoice['total_amount'];
                // If priorPaid was equal to totAmt when marked paid, revert to 0 or actual paid
                $revertedPaid = 0.00;
                $upd = $pdo->prepare("
                    UPDATE invoices 
                    SET status = ?, paid_amount = ?, amount_paid = ?, amount_due = ?, remaining_balance = ?, updated_at = NOW() 
                    WHERE id = ? AND tenant_id = ?
                ");
                $upd->execute([$newStatus, $revertedPaid, $revertedPaid, $totAmt, $totAmt, $id, $tenant_id]);
            } else {
                // Status remained paid, no change needed or just touch status
                $upd = $pdo->prepare("UPDATE invoices SET status = 'paid', updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $upd->execute([$id, $tenant_id]);
            }
            $pdo->commit();

            if (function_exists('cache_forget')) {
                cache_forget("tenant:{$tenant_id}:dashboard_data");
            }
            header('Location: ' . url('crm-invoices/view/' . $id) . '?updated=1');
            exit;
        }

        // CASE 2: Invoice is NOT marked as paid - Allow full editing
        $pdo->beginTransaction();

        $subtotal  = (float)($_POST['subtotal'] ?? 0);
        $tax_amt   = (float)($_POST['tax_amount'] ?? 0);
        $disc_amt  = (float)($_POST['discount_amount'] ?? 0);
        $total     = max(0, $subtotal + $tax_amt - $disc_amt);
        $cust_id   = (int)($_POST['customer_id'] ?? 0) ?: null;
        $template  = in_array($_POST['template'] ?? '', ['modern','premium','minimal','corporate','creative','african']) ? $_POST['template'] : 'modern';

        $client_name    = trim($_POST['client_name'] ?? '');
        $client_email   = trim($_POST['client_email'] ?? '');
        $client_phone   = trim($_POST['client_phone'] ?? '');
        $client_address = trim($_POST['client_address'] ?? '');

        if ($cust_id && empty($client_name)) {
            $cStmt = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(name),''), CONCAT(first_name,' ',last_name)) AS name, email, phone, address FROM customers WHERE id = ?");
            $cStmt->execute([$cust_id]);
            $cData = $cStmt->fetch(PDO::FETCH_ASSOC);
            if ($cData) {
                $client_name = $cData['name'] ?? '';
                $client_email = $cData['email'] ?? '';
                $client_phone = $cData['phone'] ?? '';
                $client_address = $cData['address'] ?? '';
            }
        }

        $inv_date = !empty($_POST['invoice_date']) ? $_POST['invoice_date'] : date('Y-m-d');
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $notes    = $_POST['notes'] ?? '';
        $pay_instr = $_POST['payment_instructions'] ?? '';

        // If changed to paid during this edit:
        if ($newStatus === 'paid') {
            $paidAmt = $total;
            $amtDue  = 0;
            $remBal  = 0;
        } else {
            $paidAmt = (float)($_POST['paid_amount'] ?? 0);
            $amtDue  = max(0, $total - $paidAmt);
            $remBal  = $amtDue;
        }

        $upd = $pdo->prepare("
            UPDATE invoices SET
                customer_id = ?,
                invoice_number = ?,
                invoice_date = ?,
                issue_date = ?,
                due_date = ?,
                template = ?,
                customer_name = ?,
                client_name = ?,
                client_email = ?,
                client_phone = ?,
                client_address = ?,
                subtotal = ?,
                sub_total = ?,
                tax_amount = ?,
                discount = ?,
                discount_amount = ?,
                total_amount = ?,
                paid_amount = ?,
                amount_paid = ?,
                amount_due = ?,
                remaining_balance = ?,
                status = ?,
                notes = ?,
                note = ?,
                payment_instructions = ?,
                updated_at = NOW()
            WHERE id = ? AND tenant_id = ?
        ");
        $upd->execute([
            $cust_id,
            $_POST['invoice_number'] ?? $invoice['invoice_number'],
            $inv_date,
            $inv_date,
            $due_date,
            $template,
            $client_name,
            $client_name,
            $client_email,
            $client_phone,
            $client_address,
            $subtotal,
            $subtotal,
            $tax_amt,
            $disc_amt,
            $disc_amt,
            $total,
            $paidAmt,
            $paidAmt,
            $amtDue,
            $remBal,
            $newStatus,
            $notes,
            $notes,
            $pay_instr,
            $id,
            $tenant_id
        ]);

        // Replace line items
        $del = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
        $del->execute([$id]);

        if (!empty($_POST['items']) && is_array($_POST['items'])) {
            $insItem = $pdo->prepare("
                INSERT INTO invoice_items (
                    invoice_id, product_id, description, item_description, item_name,
                    quantity, qty, unit_price, price, tax_rate, total, amount, sort_order, created_at
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
            ");

            foreach ($_POST['items'] as $idx => $it) {
                $desc = trim($it['description'] ?? '');
                $pid  = (int)($it['product_id'] ?? 0) ?: null;
                if (empty($desc) && empty($pid)) continue;
                $qty   = max(0.01, (float)($it['quantity'] ?? 1));
                $price = max(0, (float)($it['unit_price'] ?? 0));
                $taxR  = max(0, (float)($it['tax_rate'] ?? 0));
                $lineTot = (float)($it['total'] ?? ($qty * $price));

                $insItem->execute([
                    $id,
                    $pid,
                    $desc,
                    $desc,
                    $desc,
                    $qty,
                    $qty,
                    $price,
                    $price,
                    $taxR,
                    $lineTot,
                    $lineTot,
                    $idx
                ]);
            }
        }

        $pdo->commit();

        if (function_exists('cache_forget')) {
            cache_forget("tenant:{$tenant_id}:dashboard_data");
        }

        header('Location: ' . url('crm-invoices/view/' . $id) . '?updated=1');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Fetch existing line items
$iStmt = $pdo->prepare("
    SELECT ii.*, p.name AS product_name 
    FROM invoice_items ii
    LEFT JOIN products p ON ii.product_id = p.id
    WHERE ii.invoice_id = ?
    ORDER BY ii.sort_order ASC, ii.id ASC
");
$iStmt->execute([$id]);
$existing_items = $iStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers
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

// Fetch products
try {
    $prod_stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, COALESCE(ps.current_stock, 0) AS stock
        FROM products p
        LEFT JOIN product_stocks ps ON ps.product_id = p.id AND ps.tenant_id = ?
        WHERE p.tenant_id = ? AND (p.status IS NULL OR p.status != 'deleted')
        ORDER BY p.name ASC
    ");
    $prod_stmt->execute([$tenant_id, $tenant_id]);
    $products = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $products = []; }

// Fetch taxes
try {
    $tax_stmt = $pdo->prepare("SELECT * FROM taxes WHERE tenant_id = ? AND (status IS NULL OR status = 'active') ORDER BY rate ASC");
    $tax_stmt->execute([$tenant_id]);
    $taxes = $tax_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $taxes = []; }

$activeTemplate = $invoice['template'] ?? 'modern';
if (!in_array($activeTemplate, ['modern','premium','minimal','corporate','creative','african'])) {
    $activeTemplate = 'modern';
}

include_once 'inc/navigation.php';
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Edit Invoice #<?= htmlspecialchars((string)($invoice['invoice_number'] ?? $invoice['invoice_no'] ?? '')) ?></h4>
        <h6><a href="<?= url('crm-invoices') ?>">Invoices</a> &raquo; <a href="<?= url('crm-invoices/view/' . $id) ?>">View Invoice</a> &raquo; Edit Details</h6>
      </div>
      <div class="page-btn">
        <a href="<?= url('crm-invoices/view/' . $id) ?>" class="btn btn-outline-secondary">
          <i class="ti ti-arrow-left me-1"></i> Back to View
        </a>
      </div>
    </div>

    <?php if (isset($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string)$error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($isPaid): ?>
      <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm" role="alert" style="border-left: 5px solid #f59e0b;">
        <i class="ti ti-lock fs-2 me-3 text-warning"></i>
        <div>
          <strong class="fs-15 d-block">Invoice is Marked as PAID (Details Locked)</strong>
          <span class="small text-muted">Because this invoice is paid, line items, customer details, and amounts cannot be altered. To edit invoice details, change the <strong>Status</strong> below to <em>Draft</em> or <em>Sent</em> and click <strong>Update Status</strong>.</span>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" id="invoiceEditForm">
      <div class="row g-4">
        <!-- Main Form Area -->
        <div class="col-lg-8">
          <!-- Basic Info Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
              <h5 class="mb-0 fw-bold"><i class="ti ti-file-invoice me-2 text-primary"></i>Invoice Header</h5>
              <?php if ($isPaid): ?>
                <span class="badge bg-success text-uppercase"><i class="ti ti-check me-1"></i>Paid</span>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label fw-bold">Invoice Number *</label>
                  <input type="text" name="invoice_number" class="form-control" value="<?= htmlspecialchars((string)($invoice['invoice_number'] ?? $invoice['invoice_no'] ?? '')) ?>" required <?= $isPaid ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-bold text-primary">Invoice Status *</label>
                  <select name="status" class="form-select border-primary fw-bold">
                    <?php foreach (['draft'=>'Draft', 'sent'=>'Sent', 'paid'=>'Paid', 'overdue'=>'Overdue', 'cancelled'=>'Cancelled'] as $sVal => $sLbl): ?>
                    <option value="<?= $sVal ?>" <?= (strtolower((string)($invoice['status'] ?? '')) === $sVal) ? 'selected' : '' ?>><?= $sLbl ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ($isPaid): ?>
                    <small class="text-success fw-bold mt-1 d-block"><i class="ti ti-info-circle me-1"></i>Status can be freely changed.</small>
                  <?php endif; ?>
                </div>
                <div class="col-md-4">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold mb-0">Customer</label>
                    <?php if (!$isPaid): ?>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none fw-bold text-primary" onclick="openQuickAddCustomerModal()">
                      + Quick Add
                    </button>
                    <?php endif; ?>
                  </div>
                  <select name="customer_id" id="customerSelect" class="form-select" onchange="autofillInvoiceCustomer(this)" <?= $isPaid ? 'disabled' : '' ?>>
                    <option value="">-- Choose Customer or Enter Below --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>" 
                            <?= ((int)($invoice['customer_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>
                            data-name="<?= htmlspecialchars((string)($c['display_name'] ?? '')) ?>"
                            data-email="<?= htmlspecialchars((string)($c['email'] ?? '')) ?>"
                            data-phone="<?= htmlspecialchars((string)($c['phone'] ?? '')) ?>"
                            data-address="<?= htmlspecialchars((string)($c['address'] ?? '')) ?>">
                      <?= htmlspecialchars((string)($c['display_name'] ?? '')) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label fw-bold">Client / Business Name *</label>
                  <input type="text" name="client_name" id="client_name" class="form-control" value="<?= htmlspecialchars((string)($invoice['client_name'] ?: ($invoice['customer_name'] ?? ''))) ?>" required <?= $isPaid ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Email</label>
                  <input type="email" name="client_email" id="client_email" class="form-control" value="<?= htmlspecialchars((string)($invoice['client_email'] ?? '')) ?>" <?= $isPaid ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Phone</label>
                  <input type="text" name="client_phone" id="client_phone" class="form-control" value="<?= htmlspecialchars((string)($invoice['client_phone'] ?? '')) ?>" <?= $isPaid ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Address</label>
                  <input type="text" name="client_address" id="client_address" class="form-control" value="<?= htmlspecialchars((string)($invoice['client_address'] ?? '')) ?>" <?= $isPaid ? 'readonly' : '' ?>>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Invoice Date *</label>
                  <input type="date" name="invoice_date" class="form-control" value="<?= htmlspecialchars((string)($invoice['invoice_date'] ?: ($invoice['issue_date'] ?? date('Y-m-d')))) ?>" required <?= $isPaid ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Due Date</label>
                  <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars((string)($invoice['due_date'] ?? '')) ?>" <?= $isPaid ? 'readonly' : '' ?>>
                </div>
              </div>
            </div>
          </div>

          <!-- Line Items Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
              <h5 class="mb-0 fw-bold"><i class="ti ti-list me-2 text-primary"></i>Invoice Line Items</h5>
              <?php if (!$isPaid): ?>
              <button type="button" class="btn btn-sm btn-primary" onclick="addLineItem()">
                <i class="ti ti-plus me-1"></i> Add Line
              </button>
              <?php endif; ?>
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
                      <th style="width:50px;"></th>
                    </tr>
                  </thead>
                  <tbody id="lineItems">
                    <?php if (empty($existing_items)): ?>
                    <tr>
                      <td>
                        <select name="items[0][product_id]" class="form-select form-select-sm product-select" onchange="fillPrice(this, 0)" <?= $isPaid ? 'disabled' : '' ?>>
                          <option value="">Custom item</option>
                          <?php foreach ($products as $p): ?>
                          <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>" data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (Stock: <?= $p['stock'] ?>)
                          </option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="items[0][description]" class="form-control form-control-sm mt-1" placeholder="Description" <?= $isPaid ? 'readonly' : '' ?>>
                      </td>
                      <td><input type="number" name="items[0][unit_price]" class="form-control form-control-sm item-price text-end" step="0.01" value="0.00" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[0][quantity]" class="form-control form-control-sm item-qty text-center" min="0.1" step="any" value="1" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[0][tax_rate]" class="form-control form-control-sm item-tax text-center" step="0.5" value="0" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[0][total]" class="form-control form-control-sm item-total text-end fw-bold" step="0.01" value="0.00" readonly></td>
                      <td>
                        <?php if (!$isPaid): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="ti ti-trash"></i></button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($existing_items as $idx => $it): ?>
                    <tr>
                      <td>
                        <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm product-select" onchange="fillPrice(this, <?= $idx ?>)" <?= $isPaid ? 'disabled' : '' ?>>
                          <option value="">Custom item</option>
                          <?php foreach ($products as $p): ?>
                          <option value="<?= $p['id'] ?>" <?= ((int)($it['product_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?> data-price="<?= $p['price'] ?>" data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>" data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (Stock: <?= $p['stock'] ?>)
                          </option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm mt-1" value="<?= htmlspecialchars((string)($it['item_description'] ?: ($it['description'] ?: ($it['product_name'] ?? '')))) ?>" placeholder="Description" <?= $isPaid ? 'readonly' : '' ?>>
                      </td>
                      <td><input type="number" name="items[<?= $idx ?>][unit_price]" class="form-control form-control-sm item-price text-end" step="0.01" value="<?= number_format((float)($it['unit_price'] ?? ($it['price'] ?? 0)), 2, '.', '') ?>" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm item-qty text-center" min="0.1" step="any" value="<?= (float)($it['quantity'] ?? ($it['qty'] ?? 1)) ?>" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[<?= $idx ?>][tax_rate]" class="form-control form-control-sm item-tax text-center" step="0.5" value="<?= (float)($it['tax_rate'] ?? 0) ?>" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>></td>
                      <td><input type="number" name="items[<?= $idx ?>][total]" class="form-control form-control-sm item-total text-end fw-bold" step="0.01" value="<?= number_format((float)($it['total'] ?? ($it['amount'] ?? 0)), 2, '.', '') ?>" readonly></td>
                      <td>
                        <?php if (!$isPaid): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="ti ti-trash"></i></button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Notes & Terms Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
              <h5 class="mb-0 fw-bold"><i class="ti ti-notes me-2 text-primary"></i>Terms, Conditions &amp; Payment</h5>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Payment Instructions (Bank / M-Pesa)</label>
                  <textarea name="payment_instructions" class="form-control" rows="3" placeholder="Bank: Equity Bank, Acc: 123456789&#10;M-Pesa Paybill: 247247, Acc: INV-REF" <?= $isPaid ? 'readonly' : '' ?>><?= htmlspecialchars((string)($invoice['payment_instructions'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Terms &amp; General Notes</label>
                  <textarea name="notes" class="form-control" rows="3" placeholder="Payment terms, notes to customer..." <?= $isPaid ? 'readonly' : '' ?>><?= htmlspecialchars((string)($invoice['notes'] ?: ($invoice['note'] ?? ''))) ?></textarea>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Right: Totals & Template -->
        <div class="col-lg-4">
          <!-- Template Selector Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light"><h6 class="mb-0 fw-bold"><i class="ti ti-palette me-2 text-primary"></i>PDF Template</h6></div>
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
                  <label class="border rounded p-2 text-center d-block cursor-pointer position-relative h-100 inv-template-opt <?= $tKey === $activeTemplate ? 'border-primary bg-primary bg-opacity-10' : '' ?>" style="cursor:pointer;" <?= !$isPaid ? "onclick=\"selectInvTmpl('{$tKey}')\"" : '' ?>>
                    <input type="radio" name="template" value="<?= $tKey ?>" <?= $tKey === $activeTemplate ? 'checked' : '' ?> class="d-none" <?= $isPaid ? 'disabled' : '' ?>>
                    <div class="rounded-circle mx-auto mb-1" style="width:20px;height:20px;background:<?= $tMeta[1] ?>;"></div>
                    <strong class="d-block small"><?= $tMeta[0] ?></strong>
                    <span class="text-muted" style="font-size:10px;"><?= $tMeta[2] ?></span>
                  </label>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Totals Card -->
          <div class="card shadow-sm mb-4 border-2">
            <div class="card-header bg-light"><h6 class="mb-0 fw-bold"><i class="ti ti-calculator me-2 text-primary"></i>Invoice Summary</h6></div>
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                <span class="fw-bold fs-14 text-dark">Subtotal:</span>
                <strong class="fs-4 text-primary fw-bolder" id="display_subtotal"><?= number_format((float)($invoice['subtotal'] ?? $invoice['total_amount'] ?? 0), 2) ?></strong>
                <input type="hidden" name="subtotal" id="subtotal" value="<?= (float)($invoice['subtotal'] ?? $invoice['total_amount'] ?? 0) ?>">
              </div>
              <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="form-label small text-muted mb-0">Tax / VAT</label>
                  <span class="small fw-bold text-primary" id="display_tax"><?= number_format((float)($invoice['tax_amount'] ?? 0), 2) ?></span>
                </div>
                <?php if (!$isPaid): ?>
                <div class="input-group input-group-sm mb-1">
                  <select class="form-select form-select-sm" id="presetTaxSelect" onchange="applyTaxPreset(this)">
                    <option value="">Preset Tax Rate...</option>
                    <option value="0">0% (Zero Tax)</option>
                    <?php foreach ($taxes as $t): ?>
                    <option value="<?= $t['rate'] ?>"><?= htmlspecialchars((string)($t['name'] ?? 'Tax')) ?> (<?= $t['rate'] ?>%)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <?php endif; ?>
                <div class="input-group input-group-sm">
                  <span class="input-group-text small" style="font-size:11px;">Manual Tax:</span>
                  <input type="number" name="tax_amount" id="tax_amount" class="form-control form-control-sm text-end" step="0.01" value="<?= (float)($invoice['tax_amount'] ?? 0) ?>" oninput="calcTotals(true)" <?= $isPaid ? 'readonly' : '' ?>>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label small text-muted">Discount</label>
                <input type="number" name="discount_amount" id="discount_amount" class="form-control form-control-sm text-end" step="0.01" value="<?= (float)($invoice['discount_amount'] ?? ($invoice['discount'] ?? 0)) ?>" oninput="calcTotals()" <?= $isPaid ? 'readonly' : '' ?>>
              </div>
              
              <!-- Large Prominent Total Box -->
              <div class="total-payable-card p-3 rounded text-center text-white mb-3" style="background: linear-gradient(135deg, #176FB8 0%, #0d4a7d 100%);">
                <div class="small text-uppercase opacity-75 fw-bold">Total Invoiced Amount</div>
                <div class="fs-3 fw-bolder" id="display_total"><?= number_format((float)($invoice['total_amount'] ?? 0), 2) ?></div>
              </div>

              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg shadow">
                  <i class="ti ti-device-floppy me-2"></i> <?= $isPaid ? 'Update Status' : 'Save Invoice Changes' ?>
                </button>
                <a href="<?= url('crm-invoices/view/' . $id) ?>" class="btn btn-outline-secondary">
                  Cancel
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
var rowCount = <?= max(1, count($existing_items)) ?>;
var manualTaxOverride = false;
var isPaidInvoice = <?= $isPaid ? 'true' : 'false' ?>;

function addLineItem() {
    if (isPaidInvoice) return;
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
    calcTotals();
}

function removeRow(btn) {
    if (isPaidInvoice) return;
    var tbody = document.getElementById('lineItems');
    if (tbody.querySelectorAll('tr').length > 1) {
        btn.closest('tr').remove();
        calcTotals();
    }
}

function fillPrice(sel, idx) {
    if (isPaidInvoice) return;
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
    if (isPaidInvoice) return;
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
    if (isPaidInvoice || sel.value === '') return;
    var rate = parseFloat(sel.value || 0);
    manualTaxOverride = false;
    document.querySelectorAll('#lineItems .item-tax').forEach(function(inp) {
        inp.value = rate;
    });
    calcTotals();
}

function selectInvTmpl(tmpl) {
    if (isPaidInvoice) return;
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
    if (isPaidInvoice) return;
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('client_name').value = opt.getAttribute('data-name') || '';
    document.getElementById('client_email').value = opt.getAttribute('data-email') || '';
    document.getElementById('client_phone').value = opt.getAttribute('data-phone') || '';
    document.getElementById('client_address').value = opt.getAttribute('data-address') || '';
}

document.addEventListener('DOMContentLoaded', function() {
    if (!isPaidInvoice) {
        calcTotals();
    }
});
</script>

<?php include_once 'inc/footer.php'; ?>
