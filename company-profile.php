<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_company_profile');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$currencies = ['KES','USD','EUR','GBP','NGN','GHS','ZAR','TZS','UGX','RWF','ETB','EGP','ZMW','MAD','XOF','XAF'];

// Load full list of 245 countries from inc/load_countries.php
$countries = [];
$cFile = __DIR__ . '/inc/load_countries.php';
if (file_exists($cFile)) {
    preg_match_all('/<option\s+value="([^"]+)"/i', file_get_contents($cFile), $cMatches);
    if (!empty($cMatches[1])) {
        $countries = array_values(array_filter(array_map('trim', $cMatches[1])));
    }
}
if (empty($countries)) {
    $countries = ['Kenya','United States','United Kingdom','Nigeria','Ghana','South Africa','Tanzania','Uganda','Rwanda','Ethiopia','Egypt','Zambia','Morocco','Senegal','Cameroon','Other'];
}

// Fetch available industries
$industries = [];
try {
    $iStmt = $pdo->query("SELECT industry_id, industry_name FROM industries WHERE is_active = 1 ORDER BY industry_name ASC");
    $industries = $iStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch initial profile directly from tenants table
$profile = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
    $stmt->execute([$tenant_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $profile = [];
}

// Handle module preferences save BEFORE HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_module_preferences'])) {
    if (!hasPermission('edit_company_profile')) {
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied. You cannot edit company settings.']);
            exit;
        }
        requirePermission('edit_company_profile');
    }
    try {
        $selectedModules = $_POST['modules'] ?? [];
        if (!is_array($selectedModules)) $selectedModules = [];
        $modulesJson = json_encode(array_values($selectedModules));

        $prefStmt = $pdo->prepare("
            INSERT INTO business_onboarding_preferences (business_id, selected_features, created_at, updated_at)
            VALUES (?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE selected_features = VALUES(selected_features), updated_at = NOW()
        ");
        $prefStmt->execute([$tenant_id, $modulesJson]);

        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            $moduleName = trim($_POST['module_name'] ?? '');
            $isEnabled = !empty($_POST['enabled']) && $_POST['enabled'] !== 'false';
            $actionWord = $isEnabled ? 'activated' : 'deactivated';
            $msg = $moduleName ? "{$moduleName} {$actionWord} successfully!" : "Module preferences updated!";
            echo json_encode([
                'success' => true,
                'message' => $msg,
                'module'  => $_POST['toggled_module'] ?? '',
                'enabled' => $isEnabled,
                'count'   => count($selectedModules)
            ]);
            exit;
        }

        header('Location: ' . url('company-profile') . '?modules_saved=1#modules');
        exit;
    } catch (Exception $e) {
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
        $error = "Failed to update module preferences: " . $e->getMessage();
    }
}

// Handle save directly into tenants table BEFORE HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    requirePermission('edit_company_profile');
    try {
        $name             = trim($_POST['name'] ?? $_POST['company_name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $industry         = trim($_POST['industry'] ?? '');
        $website          = trim($_POST['website'] ?? '');
        $address          = trim($_POST['address'] ?? '');
        $city             = trim($_POST['city'] ?? '');
        $country          = trim($_POST['country'] ?? 'Kenya');
        $currency         = trim($_POST['currency'] ?? 'KES');
        $tax_pin          = trim($_POST['tax_pin'] ?? '');
        $default_tax_rate = floatval($_POST['default_tax_rate'] ?? 0);
        $receipt_prefix   = trim($_POST['receipt_prefix'] ?? 'REC-');
        $invoice_prefix   = trim($_POST['invoice_prefix'] ?? 'INV-');

        $symbols = [
            'KES'=>'KSh','USD'=>'$','EUR'=>'€','GBP'=>'£','NGN'=>'₦','GHS'=>'₵',
            'ZAR'=>'R','TZS'=>'TSh','UGX'=>'USh','RWF'=>'RWF','ETB'=>'Br','EGP'=>'E£',
            'ZMW'=>'ZK','MAD'=>'MAD','XOF'=>'CFA','XAF'=>'CFA'
        ];
        $currency_symbol = $symbols[$currency] ?? $currency;

        // Handle Logo Upload if provided
        $logoPath = $profile['logo'] ?? null;
        if (!empty($_FILES['company_logo']['name']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/company_logos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['company_logo']['tmp_name']);
            finfo_close($finfo);
            if (in_array($ext, $allowedExts, true) && in_array($mime, $allowedMimes, true)) {
                $filename = 'logo_' . $tenant_id . '_' . time() . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $dest)) {
                    $logoPath = 'uploads/company_logos/' . $filename;
                }
            }
        }

        // Direct update to tenants table
        $upd = $pdo->prepare("
            UPDATE tenants SET 
                name = ?, 
                email = ?, 
                phone = ?, 
                industry = ?,
                website = ?, 
                address = ?, 
                city = ?, 
                country = ?, 
                currency = ?, 
                currency_symbol = ?, 
                tax_pin = ?,
                default_tax_rate = ?,
                receipt_prefix = ?,
                invoice_prefix = ?,
                logo = COALESCE(?, logo)
            WHERE id = ?
        ");
        $upd->execute([
            $name,
            $email,
            $phone,
            $industry,
            $website,
            $address,
            $city,
            $country,
            $currency,
            $currency_symbol,
            $tax_pin,
            $default_tax_rate,
            $receipt_prefix,
            $invoice_prefix,
            $logoPath,
            $tenant_id
        ]);

        // Keep company_profile in sync if table exists
        try {
            $cpUpd = $pdo->prepare("
                INSERT INTO company_profile (tenant_id, company_name, email, phone, website, address, city, country, currency, tax_pin, logo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    company_name = VALUES(company_name),
                    email = VALUES(email),
                    phone = VALUES(phone),
                    website = VALUES(website),
                    address = VALUES(address),
                    city = VALUES(city),
                    country = VALUES(country),
                    currency = VALUES(currency),
                    tax_pin = VALUES(tax_pin),
                    logo = COALESCE(VALUES(logo), logo)
            ");
            $cpUpd->execute([$tenant_id, $name, $email, $phone, $website, $address, $city, $country, $currency, $tax_pin, $logoPath]);
        } catch (Exception $ce) {}

        // Sync active session variables
        $_SESSION['tenant_name']     = $name;
        $_SESSION['currency']        = $currency;
        $_SESSION['currency_symbol'] = $currency_symbol;

        header('Location: ' . url('company-profile') . '?saved=1');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch refreshed data from tenants table for rendering
try {
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
    $stmt->execute([$tenant_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $profile = [];
}

// Fetch active module preferences
$activeModules = [];
try {
    $mStmt = $pdo->prepare("SELECT selected_features FROM business_onboarding_preferences WHERE business_id = ? LIMIT 1");
    $mStmt->execute([$tenant_id]);
    $mRow = $mStmt->fetch(PDO::FETCH_ASSOC);
    if ($mRow && !empty($mRow['selected_features'])) {
        $dec = json_decode($mRow['selected_features'], true);
        if (is_array($dec)) {
            $activeModules = $dec;
        }
    }
} catch (Exception $e) {}

if (empty($activeModules)) {
    // If no preference record exists yet, default all features as enabled
    $activeModules = ['invoicing', 'pos', 'quotations', 'inventory', 'customers', 'expenses', 'hr', 'communication', 'projects', 'services', 'logistics'];
}

// Include navigation and layout
include_once 'inc/navigation.php';
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Company Profile &amp; Settings</h4>
        <h6>Manage Business Identity, Billing Prefixes &amp; Localization (Tenants Table)</h6>
      </div>
    </div>

    <?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
      <i class="ti ti-check-circle me-2 fs-18"></i> Company profile and tenant configurations updated successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="ti ti-alert-triangle me-2"></i> <?= htmlspecialchars((string)$error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Profile Card -->
      <div class="col-lg-4 col-md-5">
        <div class="card text-center shadow-sm border-0 rounded-4">
          <div class="card-body py-4">
            <div class="mb-3 position-relative d-inline-block">
              <?php if (!empty($profile['logo']) && file_exists(__DIR__ . '/' . $profile['logo'])): ?>
                <img src="<?= htmlspecialchars(BASE_URL . $profile['logo']) ?>" alt="Logo" class="rounded-circle shadow object-fit-cover" style="width:90px;height:90px; border: 3px solid #176FB8;">
              <?php else: ?>
                <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center shadow" style="width:90px;height:90px;">
                  <i class="ti ti-building-skyscraper text-white fs-1"></i>
                </div>
              <?php endif; ?>
            </div>
            
            <h5 class="fw-bold mb-1"><?= htmlspecialchars((string)($profile['name'] ?? 'Your Business')) ?></h5>
            <span class="badge bg-light text-primary border border-primary px-3 py-1 rounded-pill mb-2">
              <i class="ti ti-briefcase me-1"></i> <?= htmlspecialchars((string)($profile['industry'] ?? 'General Business')) ?>
            </span>
            <p class="text-muted small mb-1"><i class="ti ti-mail me-1"></i> <?= htmlspecialchars((string)($profile['email'] ?? 'No email set')) ?></p>
            <p class="text-muted small mb-3"><i class="ti ti-phone me-1"></i> <?= htmlspecialchars((string)($profile['phone'] ?? 'No phone set')) ?></p>
            
            <div class="p-3 rounded-4" style="background: linear-gradient(135deg, rgba(23,111,184,0.12), rgba(14,77,128,0.20)); border: 1.5px solid #176FB8;">
              <div class="text-muted small text-uppercase fw-bold mb-1" style="letter-spacing:1px; font-size: 11px;">Active Currency</div>
              <div class="fw-bolder text-primary d-flex align-items-center justify-content-center gap-1" style="font-size: 1.75rem; letter-spacing: 1px;">
                <i class="ti ti-coin fs-2"></i> <?= htmlspecialchars((string)($profile['currency'] ?? 'KES')) ?> (<?= htmlspecialchars((string)($profile['currency_symbol'] ?? 'KSh')) ?>)
              </div>
            </div>

            <div class="mt-3 text-start small text-muted p-3 bg-light rounded-3">
              <div class="d-flex justify-content-between mb-1">
                <span>Country:</span>
                <span class="fw-semibold text-dark"><?= htmlspecialchars((string)($profile['country'] ?? 'Kenya')) ?></span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span>Invoice Prefix:</span>
                <span class="fw-semibold text-dark"><?= htmlspecialchars((string)($profile['invoice_prefix'] ?? 'INV-')) ?></span>
              </div>
              <div class="d-flex justify-content-between mb-1">
                <span>Receipt Prefix:</span>
                <span class="fw-semibold text-dark"><?= htmlspecialchars((string)($profile['receipt_prefix'] ?? 'REC-')) ?></span>
              </div>
              <div class="d-flex justify-content-between">
                <span>Default Tax:</span>
                <span class="fw-semibold text-dark"><?= number_format((float)($profile['default_tax_rate'] ?? 0), 2) ?>%</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Edit Form -->
      <div class="col-lg-8 col-md-7">
        <div class="card shadow-sm border-0 rounded-4">
          <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-0 fw-bold text-dark"><i class="ti ti-edit me-2 text-primary"></i>Company Information</h5>
          </div>
          <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="save_profile" value="1">
              
              <div class="row g-3">
                <!-- Basic Info -->
                <div class="col-md-6">
                  <label class="form-label fw-bold">Company Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string)($profile['name'] ?? '')) ?>" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label fw-bold">Industry / Category</label>
                  <select name="industry" class="form-select">
                    <option value="">-- Select Industry --</option>
                    <?php if (!empty($industries)): ?>
                      <?php foreach ($industries as $ind): ?>
                        <option value="<?= htmlspecialchars($ind['industry_name']) ?>" <?= (($profile['industry'] ?? '') == $ind['industry_name'] || ($profile['industry'] ?? '') == $ind['industry_id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($ind['industry_name']) ?>
                        </option>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <option value="Retail" <?= ($profile['industry'] ?? '') == 'Retail' ? 'selected' : '' ?>>Retail</option>
                      <option value="Supermarket" <?= ($profile['industry'] ?? '') == 'Supermarket' ? 'selected' : '' ?>>Supermarket</option>
                      <option value="Pharmacy" <?= ($profile['industry'] ?? '') == 'Pharmacy' ? 'selected' : '' ?>>Pharmacy</option>
                      <option value="Hospitality" <?= ($profile['industry'] ?? '') == 'Hospitality' ? 'selected' : '' ?>>Hospitality</option>
                      <option value="Services" <?= ($profile['industry'] ?? '') == 'Services' ? 'selected' : '' ?>>Services</option>
                      <option value="Logistics" <?= ($profile['industry'] ?? '') == 'Logistics' ? 'selected' : '' ?>>Logistics &amp; Freight</option>
                    <?php endif; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Official Email</label>
                  <input type="email" name="email" class="form-control" value="<?= htmlspecialchars((string)($profile['email'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Phone Number</label>
                  <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars((string)($profile['phone'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Website</label>
                  <input type="url" name="website" class="form-control" placeholder="https://" value="<?= htmlspecialchars((string)($profile['website'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Company Logo</label>
                  <input type="file" name="company_logo" class="form-control" accept="image/*">
                </div>

                <!-- Location & Currency -->
                <div class="col-12"><hr class="my-2"></div>

                <div class="col-md-6">
                  <label class="form-label">Physical Address</label>
                  <input type="text" name="address" class="form-control" value="<?= htmlspecialchars((string)($profile['address'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">City / Town</label>
                  <input type="text" name="city" class="form-control" value="<?= htmlspecialchars((string)($profile['city'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Country</label>
                  <select name="country" class="form-select">
                    <?php foreach ($countries as $c): ?>
                    <option value="<?= $c ?>" <?= ($profile['country'] ?? '') == $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label fw-bold text-primary">Operating Currency</label>
                  <select name="currency" class="form-select border-primary">
                    <?php foreach ($currencies as $cur): ?>
                    <option value="<?= $cur ?>" <?= ($profile['currency'] ?? 'KES') == $cur ? 'selected' : '' ?>><?= $cur ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Billing & Prefixes -->
                <div class="col-12"><hr class="my-2"></div>

                <div class="col-md-4">
                  <label class="form-label">Tax PIN / VAT Number</label>
                  <input type="text" name="tax_pin" class="form-control" value="<?= htmlspecialchars((string)($profile['tax_pin'] ?? '')) ?>">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Invoice Prefix</label>
                  <input type="text" name="invoice_prefix" class="form-control" value="<?= htmlspecialchars((string)($profile['invoice_prefix'] ?? 'INV-')) ?>">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Receipt Prefix</label>
                  <input type="text" name="receipt_prefix" class="form-control" value="<?= htmlspecialchars((string)($profile['receipt_prefix'] ?? 'REC-')) ?>">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Default Tax Rate (%)</label>
                  <input type="number" step="0.01" name="default_tax_rate" class="form-control" value="<?= htmlspecialchars((string)($profile['default_tax_rate'] ?? '0.00')) ?>">
                </div>
              </div>

              <div class="mt-4 pt-2">
                <?php if (hasPermission('edit_company_profile')): ?>
                <button type="submit" class="btn btn-primary px-4 py-2 shadow-sm rounded-3">
                  <i class="ti ti-device-floppy me-1"></i> Save Changes to Tenants
                </button>
                <?php else: ?>
                <button type="button" class="btn btn-secondary px-4 py-2 shadow-sm rounded-3" disabled>
                  <i class="ti ti-lock me-1"></i> Read Only (No Edit Permission)
                </button>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>

        <!-- Active Modules & System Features Card -->
        <div class="card shadow-sm border-0 rounded-4 mt-4" id="modules">
          <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
              <h5 class="mb-0 fw-bold text-dark"><i class="ti ti-layout-grid-add me-2 text-primary"></i>Active Modules &amp; Feature Preferences</h5>
              <p class="text-muted small mb-0">Toggle modules on or off to tailor your workspace. Changes save instantly and reorder your navigation sidebar.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="moduleAutoSaveStatus" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill" style="font-size: 11px; font-weight: 600;">
                <i class="ti ti-bolt me-1"></i> Auto-saves on toggle
              </span>
            </div>
          </div>
          <div class="card-body p-4">
            <!-- Inline Auto-Save Feedback Notification -->
            <div id="moduleToastAlert" class="alert alert-success d-none py-2 px-3 mb-3 rounded-3 shadow-sm d-flex align-items-center justify-content-between" role="alert" style="transition: all 0.3s ease;">
              <div class="d-flex align-items-center">
                <i class="ti ti-circle-check fs-18 text-success me-2"></i>
                <span id="moduleToastText" class="fw-semibold small">Module updated</span>
              </div>
              <span class="badge bg-white text-success border border-success-subtle font-11">Saved</span>
            </div>

            <form id="activeModulesForm" method="POST" onsubmit="return false;">
              <input type="hidden" name="save_module_preferences" value="1">
              
              <div class="row g-3">
                <?php
                $availableModules = [
                    'pos' => [
                        'title' => 'Point of Sale (POS)',
                        'icon'  => 'ti-device-laptop',
                        'desc'  => 'Quick checkout, barcode scanning, shift registers & receipts'
                    ],
                    'invoicing' => [
                        'title' => 'Invoicing & Billing',
                        'icon'  => 'ti-receipt',
                        'desc'  => 'Client invoices, payment tracking & billing records'
                    ],
                    'quotations' => [
                        'title' => 'Quotations & Proformas',
                        'icon'  => 'ti-file-dollar',
                        'desc'  => 'Draft estimates, customer quotes & convert to sales'
                    ],
                    'inventory' => [
                        'title' => 'Inventory & Products',
                        'icon'  => 'ti-box',
                        'desc'  => 'Product catalog, stock adjustments, low stock alerts & suppliers'
                    ],
                    'customers' => [
                        'title' => 'Customers & CRM',
                        'icon'  => 'ti-users-group',
                        'desc'  => 'Client directory, leads pipeline & business proposals'
                    ],
                    'expenses' => [
                        'title' => 'Finance & Accounting',
                        'icon'  => 'ti-arrows-exchange',
                        'desc'  => 'Ledger transactions, operational expenditures & taxes'
                    ],
                    'hr' => [
                        'title' => 'Human Resources & Staff',
                        'icon'  => 'ti-id-badge',
                        'desc'  => 'Employee management, payroll, leave tracking & timesheets'
                    ],
                    'communication' => [
                        'title' => 'Communications',
                        'icon'  => 'ti-message-circle',
                        'desc'  => 'Internal team chat, company email box & bulk SMS campaigns'
                    ],
                    'projects' => [
                        'title' => 'Workspace & Projects',
                        'icon'  => 'ti-briefcase',
                        'desc'  => 'Project boards, task lists, calendar events & sticky notes'
                    ],
                    'services' => [
                        'title' => 'Services & Job Cards',
                        'icon'  => 'ti-tool',
                        'desc'  => 'Job cards, intake tracking, repair/laundry pipeline, stages & work orders'
                    ],
                    'logistics' => [
                        'title' => 'Logistics & Freight',
                        'icon'  => 'ti-truck-delivery',
                        'desc'  => 'Consignments, waybills, line-haul manifests, fleet vehicles, drivers & live tracking'
                    ],
                ];

                $canEdit = hasPermission('edit_company_profile');

                foreach ($availableModules as $modKey => $modData):
                    $isChecked = in_array($modKey, $activeModules);
                ?>
                <div class="col-md-6">
                  <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between <?= $isChecked ? 'border-primary' : '' ?>" id="card_mod_<?= $modKey ?>" style="background: <?= $isChecked ? '#f8fafc' : '#ffffff' ?>; transition: all 0.25s ease;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <div class="d-flex align-items-center">
                        <div class="rounded-3 p-2 me-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(23,111,184,0.12); color: #176FB8;">
                          <i class="ti <?= $modData['icon'] ?> fs-18"></i>
                        </div>
                        <h6 class="mb-0 fw-bold fs-14"><?= htmlspecialchars($modData['title']) ?></h6>
                      </div>
                      <div class="form-check form-switch m-0">
                        <input class="form-check-input module-toggle-switch" type="checkbox" name="modules[]" value="<?= $modKey ?>" id="mod_<?= $modKey ?>" data-module-key="<?= $modKey ?>" data-module-title="<?= htmlspecialchars($modData['title']) ?>" <?= $isChecked ? 'checked' : '' ?> <?= !$canEdit ? 'disabled' : '' ?> style="cursor: pointer; width: 38px; height: 20px;">
                      </div>
                    </div>
                    <label class="text-muted small mb-0 ps-1" for="mod_<?= $modKey ?>" style="cursor: pointer; font-size: 12px; line-height: 1.4;">
                      <?= htmlspecialchars($modData['desc']) ?>
                    </label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>

              <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="small text-muted">
                  <i class="ti ti-sparkles text-primary me-1"></i>
                  Active modules appear in the primary group at the top of your sidebar navigation.
                </div>
                <div id="moduleLiveSyncState" class="small text-success fw-medium">
                  <i class="ti ti-check me-1"></i> All modules in sync
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include_once 'inc/footer.php'; ?>

<script>
$(document).ready(function() {
  var autoSaveTimer = null;

  $('.module-toggle-switch').on('change', function() {
    var $switch = $(this);
    var modKey = $switch.data('module-key');
    var modTitle = $switch.data('module-title');
    var isChecked = $switch.is(':checked');
    var $card = $('#card_mod_' + modKey);

    // Instant visual update on card
    if (isChecked) {
      $card.addClass('border-primary').css('background', '#f8fafc');
    } else {
      $card.removeClass('border-primary').css('background', '#ffffff');
    }

    // Status indicators
    $('#moduleLiveSyncState').html('<span class="spinner-border spinner-border-sm text-primary me-1" style="width: 12px; height: 12px;"></span> Saving changes...');
    $('#moduleAutoSaveStatus')
      .html('<span class="spinner-border spinner-border-sm text-primary me-1" style="width: 10px; height: 10px;"></span> Saving...')
      .removeClass('bg-success-subtle text-success')
      .addClass('bg-primary-subtle text-primary');

    // Collect all selected modules
    var selectedModules = [];
    $('.module-toggle-switch:checked').each(function() {
      selectedModules.push($(this).val());
    });

    $.ajax({
      url: 'company-profile.php',
      type: 'POST',
      dataType: 'json',
      data: {
        save_module_preferences: 1,
        ajax: 1,
        modules: selectedModules,
        toggled_module: modKey,
        module_name: modTitle,
        enabled: isChecked ? 1 : 0
      },
      success: function(res) {
        if (res.success) {
          var niceMsg = isChecked
            ? '✨ ' + modTitle + ' activated!'
            : '✓ ' + modTitle + ' moved to Other Modules.';

          // Show inline banner
          $('#moduleToastText').text(niceMsg);
          $('#moduleToastAlert')
            .removeClass('d-none alert-danger')
            .addClass('alert-success')
            .stop(true, true)
            .hide()
            .fadeIn(250);

          clearTimeout(autoSaveTimer);
          autoSaveTimer = setTimeout(function() {
            $('#moduleToastAlert').fadeOut(400);
          }, 3500);

          // Trigger top-right notification toast
          if (typeof showToast === 'function') {
            showToast(niceMsg, 'success');
          }

          $('#moduleLiveSyncState').html('<i class="ti ti-check text-success me-1"></i> Auto-saved');
          $('#moduleAutoSaveStatus')
            .html('<i class="ti ti-check me-1"></i> Auto-saved')
            .removeClass('bg-primary-subtle text-primary')
            .addClass('bg-success-subtle text-success');
        } else {
          if (typeof showToast === 'function') {
            showToast(res.message || 'Failed to update module', 'danger');
          }
          $('#moduleLiveSyncState').html('<i class="ti ti-alert-triangle text-danger me-1"></i> Save failed');
        }
      },
      error: function() {
        if (typeof showToast === 'function') {
          showToast('Network error while updating module', 'danger');
        }
        $('#moduleLiveSyncState').html('<i class="ti ti-alert-triangle text-danger me-1"></i> Network error');
      }
    });
  });
});
</script>
