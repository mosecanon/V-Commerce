<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
if (!hasPermission('edit_quotations') && !hasPermission('create_quotations')) {
    requirePermission('create_quotations');
}
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));

if (!$id) {
    header('Location: ' . url('crm-quotes'));
    exit;
}

// Fetch existing quotation
$stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ? AND tenant_id = ?");
$stmt->execute([$id, $tenant_id]);
$quote = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quote) {
    include_once 'inc/navigation.php';
    echo "<div class='page-wrapper'><div class='content'><div class='alert alert-danger'>Quotation #{$id} not found.</div></div></div>";
    include_once 'inc/footer.php';
    exit;
}

// Handle POST update before HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $subtotal  = (float)($_POST['subtotal'] ?? 0);
        $tax_amt   = (float)($_POST['tax_amount'] ?? 0);
        $disc_amt  = (float)($_POST['discount_amount'] ?? 0);
        $total     = max(0, $subtotal + $tax_amt - $disc_amt);
        $cust_id   = (int)($_POST['customer_id'] ?? 0) ?: null;
        $template  = in_array($_POST['template'] ?? '', ['modern','premium','minimal','corporate','creative','african']) ? $_POST['template'] : 'modern';
        $status    = in_array($_POST['status'] ?? '', ['draft','sent','accepted','rejected','expired','cancelled']) ? $_POST['status'] : ($quote['status'] ?? 'draft');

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
        } elseif (!$cust_id && !empty($client_name) && !empty($_POST['save_as_new_customer'])) {
            try {
                $newCustStmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, first_name, email, phone, address, status, created_at) VALUES (?,?,?,?,?,?,'active',NOW())");
                $newCustStmt->execute([$tenant_id, $client_name, $client_name, $client_email, $client_phone, $client_address]);
                $cust_id = (int)$pdo->lastInsertId();
            } catch (Exception $ce) {}
        }

        $issue_d = !empty($_POST['issue_date']) ? $_POST['issue_date'] : date('Y-m-d');
        $valid_u = !empty($_POST['valid_until']) ? $_POST['valid_until'] : date('Y-m-d', strtotime('+30 days'));
        $notesCombined = (!empty($_POST['subject']) ? "Scope: " . trim($_POST['subject']) . "\n\n" : "") . ($_POST['notes'] ?? '');

        $upd = $pdo->prepare("
            UPDATE quotations SET
                customer_id = ?,
                quotation_number = ?,
                quotation_date = ?,
                issue_date = ?,
                valid_until = ?,
                template = ?,
                customer_name = ?,
                client_name = ?,
                customer_email = ?,
                client_email = ?,
                customer_phone = ?,
                client_phone = ?,
                customer_address = ?,
                client_address = ?,
                subtotal = ?,
                tax_amount = ?,
                discount_amount = ?,
                discount = ?,
                total_amount = ?,
                status = ?,
                notes = ?,
                payment_instructions = ?,
                updated_at = NOW()
            WHERE id = ? AND tenant_id = ?
        ");
        $upd->execute([
            $cust_id,
            $_POST['quotation_number'] ?? $quote['quotation_number'],
            $issue_d,
            $issue_d,
            $valid_u,
            $template,
            $client_name,
            $client_name,
            $client_email,
            $client_email,
            $client_phone,
            $client_phone,
            $client_address,
            $client_address,
            $subtotal,
            $tax_amt,
            $disc_amt,
            $disc_amt,
            $total,
            $status,
            $notesCombined,
            $_POST['payment_instructions'] ?? '',
            $id,
            $tenant_id
        ]);

        // Replace line items
        $delItems = $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ? AND tenant_id = ?");
        $delItems->execute([$id, $tenant_id]);

        if (!empty($_POST['items']) && is_array($_POST['items'])) {
            $insItem = $pdo->prepare("
                INSERT INTO quotation_items (
                    tenant_id, quotation_id, product_id, description, item_description, item_details,
                    quantity, unit_price, tax_rate, amount, line_total, sort_order
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ");

            foreach ($_POST['items'] as $idx => $it) {
                $desc = trim($it['description'] ?? '');
                $pid  = (int)($it['product_id'] ?? 0) ?: null;
                if (empty($desc) && empty($pid)) continue;
                $details = trim($it['details'] ?? '');
                $qty     = max(0.01, (float)($it['quantity'] ?? 1));
                $price   = max(0, (float)($it['unit_price'] ?? 0));
                $taxR    = max(0, (float)($it['tax_rate'] ?? 0));
                $lineTot = (float)($it['line_total'] ?? ($qty * $price));

                $insItem->execute([
                    $tenant_id,
                    $id,
                    $pid,
                    $desc,
                    $desc,
                    $details,
                    $qty,
                    $price,
                    $taxR,
                    $lineTot,
                    $lineTot,
                    $idx
                ]);
            }
        }

        header('Location: ' . url('crm-quotes/view/' . $id) . '?updated=1');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch line items
$iStmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC, id ASC");
$iStmt->execute([$id]);
$existing_items = $iStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers list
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

// Parse scope if stored in notes
$subjectVal = '';
$notesVal = $quote['notes'] ?? '';
if (preg_match('/^Scope:\s*(.*?)\n\n(.*)$/s', $notesVal, $m)) {
    $subjectVal = trim($m[1]);
    $notesVal   = trim($m[2]);
}

$activeTemplate = $quote['template'] ?? 'modern';
if (!in_array($activeTemplate, ['modern','premium','minimal','corporate','creative','african'])) {
    $activeTemplate = 'modern';
}

include_once 'inc/navigation.php';
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Edit Quotation #<?= htmlspecialchars((string)($quote['quotation_number'] ?? '')) ?></h4>
        <h6><a href="<?= url('crm-quotes') ?>">Quotations</a> &raquo; <a href="<?= url('crm-quotes/view/' . $id) ?>">View Quote</a> &raquo; Modify Details</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <a href="<?= url('crm-quotes/view/' . $id) ?>" class="btn btn-outline-secondary">
          <i class="ti ti-arrow-left me-1"></i> Back to View
        </a>
      </div>
    </div>

    <?php if (isset($error)): ?><div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string)$error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <form method="POST" id="quoteForm">
      <div class="row g-4">
        <!-- Main Form Area -->
        <div class="col-lg-8">
          <!-- Basic Info Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
              <h5 class="mb-0 fw-bold"><i class="ti ti-file-description me-2 text-primary"></i>Quotation Header</h5>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label fw-bold">Quotation Number *</label>
                  <input type="text" name="quotation_number" class="form-control" value="<?= htmlspecialchars((string)($quote['quotation_number'] ?? '')) ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-bold">Status</label>
                  <select name="status" class="form-select">
                    <?php foreach (['draft'=>'Draft', 'sent'=>'Sent', 'accepted'=>'Accepted', 'rejected'=>'Declined / Rejected', 'expired'=>'Expired', 'cancelled'=>'Cancelled'] as $sVal => $sLbl): ?>
                    <option value="<?= $sVal ?>" <?= (strtolower((string)($quote['status'] ?? '')) === $sVal) ? 'selected' : '' ?>><?= $sLbl ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold mb-0">Select Existing Customer</label>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none fw-bold text-primary" onclick="openQuickAddCustomerModal()" data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal">
                      <i class="ti ti-plus me-1"></i>+ Quick Add
                    </button>
                  </div>
                  <select name="customer_id" id="customerSelect" class="form-select" onchange="autofillCustomer(this)">
                    <option value="">-- Choose Customer or Enter Below --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>" 
                            <?= ((int)($quote['customer_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>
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
                  <label class="form-label fw-bold">Client Name / Business *</label>
                  <input type="text" name="client_name" id="client_name" class="form-control" value="<?= htmlspecialchars((string)($quote['client_name'] ?: ($quote['customer_name'] ?? ''))) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Email</label>
                  <input type="email" name="client_email" id="client_email" class="form-control" value="<?= htmlspecialchars((string)($quote['client_email'] ?: ($quote['customer_email'] ?? ''))) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Phone</label>
                  <input type="text" name="client_phone" id="client_phone" class="form-control" value="<?= htmlspecialchars((string)($quote['client_phone'] ?: ($quote['customer_phone'] ?? ''))) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Client Address / Location</label>
                  <input type="text" name="client_address" id="client_address" class="form-control" value="<?= htmlspecialchars((string)($quote['client_address'] ?: ($quote['customer_address'] ?? ''))) ?>">
                </div>

                <div class="col-12">
                  <label class="form-label fw-bold">Subject / Scope of Work</label>
                  <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars((string)$subjectVal) ?>" placeholder="e.g. Supply and Installation of POS Hardware & Software">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Issue Date *</label>
                  <input type="date" name="issue_date" class="form-control" value="<?= htmlspecialchars((string)($quote['issue_date'] ?: ($quote['quotation_date'] ?? date('Y-m-d')))) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Valid Until (Expiry) *</label>
                  <input type="date" name="valid_until" class="form-control" value="<?= htmlspecialchars((string)($quote['valid_until'] ?? date('Y-m-d', strtotime('+30 days')))) ?>" required>
                </div>
              </div>
            </div>
          </div>

          <!-- Line Items Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
              <h5 class="mb-0 fw-bold"><i class="ti ti-list me-2 text-primary"></i>Items &amp; Scope of Services</h5>
              <button type="button" class="btn btn-sm btn-primary" onclick="addQuoteRow()">
                <i class="ti ti-plus me-1"></i> Add Line Item
              </button>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table mb-0" id="quoteItemsTable">
                  <thead class="table-light">
                    <tr>
                      <th style="min-width:240px;">Description &amp; Specifications *</th>
                      <th style="width:100px;">Qty</th>
                      <th style="width:130px;">Unit Rate</th>
                      <th style="width:110px;">Tax %</th>
                      <th style="width:130px;">Line Total</th>
                      <th style="width:50px;"></th>
                    </tr>
                  </thead>
                  <tbody id="quoteItemsBody">
                    <?php if (empty($existing_items)): ?>
                    <tr class="item-row">
                      <td>
                        <select name="items[0][product_id]" class="form-select form-select-sm product-select mb-1" onchange="fillQuoteProduct(this, 0)">
                          <option value="">Custom Item / Service</option>
                          <?php foreach ($products as $p): ?>
                          <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>" data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (Stock: <?= $p['stock'] ?>)
                          </option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="items[0][description]" class="form-control form-control-sm mb-1 item-desc" placeholder="Item name or service title" required>
                        <input type="text" name="items[0][details]" class="form-control form-control-sm item-details text-muted" placeholder="Optional specs, warranty, delivery timeline...">
                      </td>
                      <td>
                        <input type="number" step="0.5" name="items[0][quantity]" class="form-control form-control-sm item-qty text-center" value="1" oninput="calcTotals()" required>
                      </td>
                      <td>
                        <input type="number" step="0.01" name="items[0][unit_price]" class="form-control form-control-sm item-price text-end" value="0.00" oninput="calcTotals()" required>
                      </td>
                      <td>
                        <input type="number" step="0.5" name="items[0][tax_rate]" class="form-control form-control-sm item-tax text-center" value="0" oninput="calcTotals()">
                      </td>
                      <td>
                        <input type="text" name="items[0][line_total]" class="form-control form-control-sm item-total text-end fw-bold" value="0.00" readonly>
                      </td>
                      <td class="text-center align-middle">
                        <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1" onclick="removeQuoteRow(this)"><i class="ti ti-trash"></i></button>
                      </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($existing_items as $idx => $it): ?>
                    <tr class="item-row">
                      <td>
                        <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm product-select mb-1" onchange="fillQuoteProduct(this, <?= $idx ?>)">
                          <option value="">Custom Item / Service</option>
                          <?php foreach ($products as $p): ?>
                          <option value="<?= $p['id'] ?>" <?= ((int)($it['product_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?> data-price="<?= $p['price'] ?>" data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>" data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (Stock: <?= $p['stock'] ?>)
                          </option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="items[<?= $idx ?>][description]" class="form-control form-control-sm mb-1 item-desc" value="<?= htmlspecialchars((string)($it['item_description'] ?: $it['description'])) ?>" placeholder="Item name or service title" required>
                        <input type="text" name="items[<?= $idx ?>][details]" class="form-control form-control-sm item-details text-muted" value="<?= htmlspecialchars((string)$it['item_details']) ?>" placeholder="Optional specs, warranty, delivery timeline...">
                      </td>
                      <td>
                        <input type="number" step="0.5" name="items[<?= $idx ?>][quantity]" class="form-control form-control-sm item-qty text-center" value="<?= (float)($it['quantity'] ?? 1) ?>" oninput="calcTotals()" required>
                      </td>
                      <td>
                        <input type="number" step="0.01" name="items[<?= $idx ?>][unit_price]" class="form-control form-control-sm item-price text-end" value="<?= number_format((float)($it['unit_price'] ?? 0), 2, '.', '') ?>" oninput="calcTotals()" required>
                      </td>
                      <td>
                        <input type="number" step="0.5" name="items[<?= $idx ?>][tax_rate]" class="form-control form-control-sm item-tax text-center" value="<?= (float)($it['tax_rate'] ?? 0) ?>" oninput="calcTotals()">
                      </td>
                      <td>
                        <input type="text" name="items[<?= $idx ?>][line_total]" class="form-control form-control-sm item-total text-end fw-bold" value="<?= number_format((float)($it['line_total'] ?? 0), 2, '.', '') ?>" readonly>
                      </td>
                      <td class="text-center align-middle">
                        <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1" onclick="removeQuoteRow(this)"><i class="ti ti-trash"></i></button>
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
                  <textarea name="payment_instructions" class="form-control" rows="4" placeholder="Bank: Equity Bank, Acc: 123456789&#10;M-Pesa Paybill: 247247, Acc: QTN-REF"><?= htmlspecialchars((string)($quote['payment_instructions'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Terms &amp; General Notes</label>
                  <textarea name="notes" class="form-control" rows="4" placeholder="1. 50% advance upon confirmation.&#10;2. Delivery within 7 business days.&#10;3. Prices valid for 30 days."><?= htmlspecialchars((string)$notesVal) ?></textarea>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Side: Template Selection & Summary -->
        <div class="col-lg-4">
          <!-- Template Selector Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
              <h5 class="mb-0 fw-bold"><i class="ti ti-palette me-2 text-primary"></i>PDF Template</h5>
            </div>
            <div class="card-body">
              <div class="row g-2">
                <?php
                $templates = [
                    'modern'    => ['name' => 'Modern', 'desc' => 'Clean & Corporate Cyan', 'color' => '#176FB8'],
                    'premium'   => ['name' => 'Premium', 'desc' => 'Executive Gold & Slate', 'color' => '#B45309'],
                    'minimal'   => ['name' => 'Minimal', 'desc' => 'Refined Typography', 'color' => '#334155'],
                    'corporate' => ['name' => 'Corporate', 'desc' => 'Classic Navy Business', 'color' => '#1E3A8A'],
                    'creative'  => ['name' => 'Creative', 'desc' => 'Vibrant Modern Violet', 'color' => '#7C3AED'],
                    'african'   => ['name' => 'African', 'desc' => 'Warm Earth & Amber', 'color' => '#C2410C']
                ];
                foreach ($templates as $key => $tInfo):
                ?>
                <div class="col-6">
                  <label class="border rounded p-2 d-block text-center cursor-pointer template-choice position-relative h-100 <?= $key === $activeTemplate ? 'border-primary bg-primary bg-opacity-10' : '' ?>" style="cursor:pointer;" onclick="selectTemplate('<?= $key ?>')">
                    <input type="radio" name="template" value="<?= $key ?>" <?= $key === $activeTemplate ? 'checked' : '' ?> class="d-none">
                    <div class="rounded-circle mx-auto mb-1" style="width:24px; height:24px; background:<?= $tInfo['color'] ?>;"></div>
                    <strong class="d-block small"><?= $tInfo['name'] ?></strong>
                    <span class="text-muted" style="font-size:10px;"><?= $tInfo['desc'] ?></span>
                  </label>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Total Calculation Card -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
              <h5 class="mb-0 fw-bold"><i class="ti ti-calculator me-2 text-primary"></i>Quotation Summary</h5>
            </div>
            <div class="card-body">
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Subtotal:</span>
                <span class="fw-bold" id="displaySubtotal"><?= number_format((float)($quote['subtotal'] ?? 0), 2) ?></span>
                <input type="hidden" name="subtotal" id="inputSubtotal" value="<?= (float)($quote['subtotal'] ?? 0) ?>">
              </div>
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted">Tax Amount:</span>
                <span class="fw-bold" id="displayTax"><?= number_format((float)($quote['tax_amount'] ?? 0), 2) ?></span>
                <input type="hidden" name="tax_amount" id="inputTax" value="<?= (float)($quote['tax_amount'] ?? 0) ?>">
              </div>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted">Discount:</span>
                <div style="width:110px;">
                  <input type="number" step="0.01" name="discount_amount" id="inputDiscount" class="form-control form-control-sm text-end" value="<?= (float)($quote['discount_amount'] ?? 0) ?>" oninput="calcTotals()">
                </div>
              </div>

              <!-- Prominent Total Payable Display -->
              <div class="total-payable-card p-3 rounded text-center text-white mb-3" style="background: linear-gradient(135deg, #176FB8 0%, #0d4a7d 100%);">
                <div class="small text-uppercase opacity-75 fw-bold">Total Estimate Payable</div>
                <div class="fs-3 fw-bolder" id="displayTotal"><?= number_format((float)($quote['total_amount'] ?? 0), 2) ?></div>
              </div>

              <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-primary btn-lg shadow">
                  <i class="ti ti-device-floppy me-1"></i> Update Quotation
                </button>
                <a href="<?= url('crm-quotes/view/' . $id) ?>" class="btn btn-outline-secondary">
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

<!-- Modal Quick Add Customer -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ti ti-user-plus me-1 text-primary"></i>Quick Add Customer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="quickCustomerAlert" class="alert alert-danger d-none py-2 px-3 small"></div>
        <div class="mb-3">
          <label class="form-label fw-bold">Full Name / Business *</label>
          <input type="text" id="quick_name" class="form-control" placeholder="Acme Logistics or John Doe">
        </div>
        <div class="mb-3">
          <label class="form-label">Phone Number</label>
          <input type="text" id="quick_phone" class="form-control" placeholder="+254 700 000 000">
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" id="quick_email" class="form-control" placeholder="contact@domain.com">
        </div>
        <div class="mb-3">
          <label class="form-label">Physical Address</label>
          <input type="text" id="quick_address" class="form-control" placeholder="Nairobi, Westlands">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="submitQuickCustomer()">
          <span id="quickCustSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span> Save Customer
        </button>
      </div>
    </div>
  </div>
</div>

<script>
let rowCount = <?= max(1, count($existing_items)) ?>;

function autofillCustomer(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('client_name').value = opt.getAttribute('data-name') || '';
    document.getElementById('client_email').value = opt.getAttribute('data-email') || '';
    document.getElementById('client_phone').value = opt.getAttribute('data-phone') || '';
    document.getElementById('client_address').value = opt.getAttribute('data-address') || '';
}

function selectTemplate(tmpl) {
    document.querySelectorAll('.template-choice').forEach(el => {
        el.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
        const r = el.querySelector('input[type="radio"]');
        if (r.value === tmpl) {
            r.checked = true;
            el.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
        }
    });
}

function fillQuoteProduct(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    const tr = sel.closest('tr');
    if (!opt) return;
    const price = parseFloat(opt.getAttribute('data-price') || 0);
    const name = opt.getAttribute('data-name') || '';
    if (name) {
        const descInput = tr.querySelector('.item-desc');
        if (descInput) descInput.value = name;
        const priceInput = tr.querySelector('.item-price');
        if (priceInput) priceInput.value = price.toFixed(2);
        calcTotals();
    }
}

function addQuoteRow() {
    const tbody = document.getElementById('quoteItemsBody');
    const tr = document.createElement('tr');
    tr.className = 'item-row';

    var pOpts = `<option value="">Custom Item / Service</option>`;
    <?php foreach ($products as $p): ?>
    pOpts += `<option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= addslashes((string)$p['name']) ?>" data-stock="<?= $p['stock'] ?>"><?= addslashes((string)$p['name']) ?> (Stock: <?= $p['stock'] ?>)</option>`;
    <?php endforeach; ?>

    tr.innerHTML = `
      <td>
        <select name="items[${rowCount}][product_id]" class="form-select form-select-sm product-select mb-1" onchange="fillQuoteProduct(this, ${rowCount})">
          ${pOpts}
        </select>
        <input type="text" name="items[${rowCount}][description]" class="form-control form-control-sm mb-1 item-desc" placeholder="Item name or service title" required>
        <input type="text" name="items[${rowCount}][details]" class="form-control form-control-sm item-details text-muted" placeholder="Optional specs, warranty, delivery timeline...">
      </td>
      <td>
        <input type="number" step="0.5" name="items[${rowCount}][quantity]" class="form-control form-control-sm item-qty text-center" value="1" oninput="calcTotals()" required>
      </td>
      <td>
        <input type="number" step="0.01" name="items[${rowCount}][unit_price]" class="form-control form-control-sm item-price text-end" value="0.00" oninput="calcTotals()" required>
      </td>
      <td>
        <input type="number" step="0.5" name="items[${rowCount}][tax_rate]" class="form-control form-control-sm item-tax text-center" value="0" oninput="calcTotals()">
      </td>
      <td>
        <input type="text" name="items[${rowCount}][line_total]" class="form-control form-control-sm item-total text-end fw-bold" value="0.00" readonly>
      </td>
      <td class="text-center align-middle">
        <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1" onclick="removeQuoteRow(this)"><i class="ti ti-trash"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
    rowCount++;
    calcTotals();
}

function removeQuoteRow(btn) {
    const tbody = document.getElementById('quoteItemsBody');
    if (tbody.querySelectorAll('.item-row').length > 1) {
        btn.closest('tr').remove();
        calcTotals();
    } else {
        alert('Quotation must contain at least one line item.');
    }
}

function calcTotals() {
    let subtotal = 0;
    let totalTax = 0;

    document.querySelectorAll('.item-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;

        const lineRaw = qty * price;
        const lineTax = lineRaw * (taxRate / 100);
        const lineTot = lineRaw;

        row.querySelector('.item-total').value = lineTot.toFixed(2);
        subtotal += lineTot;
        totalTax += lineTax;
    });

    const discount = parseFloat(document.getElementById('inputDiscount').value) || 0;
    const grandTotal = Math.max(0, subtotal + totalTax - discount);

    document.getElementById('inputSubtotal').value = subtotal.toFixed(2);
    document.getElementById('displaySubtotal').innerText = subtotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

    document.getElementById('inputTax').value = totalTax.toFixed(2);
    document.getElementById('displayTax').innerText = totalTax.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

    document.getElementById('displayTotal').innerText = grandTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.addEventListener('DOMContentLoaded', function() {
    calcTotals();
});

function openQuickAddCustomerModal() {
    const el = document.getElementById('quickAddCustomerModal');
    if (el) {
        const modal = bootstrap.Modal.getOrCreateInstance(el);
        modal.show();
    }
}

function submitQuickCustomer() {
    const name = document.getElementById('quick_name').value.trim();
    const phone = document.getElementById('quick_phone').value.trim();
    const email = document.getElementById('quick_email').value.trim();
    const address = document.getElementById('quick_address').value.trim();
    const alertBox = document.getElementById('quickCustomerAlert');
    const spinner = document.getElementById('quickCustSpinner');

    if (!name) {
        alertBox.innerText = 'Customer name is required.';
        alertBox.classList.remove('d-none');
        return;
    }

    alertBox.classList.add('d-none');
    spinner.classList.remove('d-none');

    fetch('<?= url("api/customers/create.php") ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            name: name,
            phone: phone,
            email: email,
            address: address
        })
    })
    .then(res => res.json())
    .then(data => {
        spinner.classList.add('d-none');
        if (data.success && data.customer) {
            const sel = document.getElementById('customerSelect');
            const opt = document.createElement('option');
            opt.value = data.customer.id;
            opt.text = data.customer.name;
            opt.setAttribute('data-name', data.customer.name);
            opt.setAttribute('data-email', data.customer.email || '');
            opt.setAttribute('data-phone', data.customer.phone || '');
            opt.setAttribute('data-address', data.customer.address || '');
            sel.appendChild(opt);
            sel.value = data.customer.id;
            autofillCustomer(sel);

            const modalEl = document.getElementById('quickAddCustomerModal');
            bootstrap.Modal.getInstance(modalEl).hide();
            document.getElementById('quick_name').value = '';
            document.getElementById('quick_phone').value = '';
            document.getElementById('quick_email').value = '';
            document.getElementById('quick_address').value = '';
        } else {
            alertBox.innerText = data.message || 'Error creating customer';
            alertBox.classList.remove('d-none');
        }
    })
    .catch(err => {
        spinner.classList.add('d-none');
        alertBox.innerText = 'Connection error. Please try again.';
        alertBox.classList.remove('d-none');
    });
}
</script>

<?php include_once 'inc/footer.php'; ?>
