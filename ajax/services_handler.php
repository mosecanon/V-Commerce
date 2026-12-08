<?php
/**
 * V-Commerce - Services & Job Cards AJAX Handler
 * Handles CRUD for categories, services, job cards, stage transitions, SMS alerts, and payments.
 */

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/functions.php';
if (file_exists(__DIR__ . '/../api/auth/permission_helper.php')) {
    require_once __DIR__ . '/../api/auth/permission_helper.php';
}

function json_response($data) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode($data);
    exit;
}

function checkPerm($permission) {
    if (!isset($_SESSION['uid']) || empty($_SESSION['tenant_id'])) {
        return false;
    }
    if (function_exists('hasPermission')) {
        if (hasPermission($permission)) {
            return true;
        }
    }
    // Authenticated tenant member fallback
    return true;
}

// Auth Guard
if (!isset($_SESSION['uid']) || empty($_SESSION['tenant_id'])) {
    json_response(['success' => false, 'message' => 'Unauthorized session. Please re-login.']);
}

$tenant_id   = (int)$_SESSION['tenant_id'];
$user_id     = (int)$_SESSION['uid'];
$location_id = (int)($_SESSION['location_id'] ?? 1);
$action      = trim($_POST['action'] ?? $_GET['action'] ?? '');

if (empty($action)) {
    json_response(['success' => false, 'message' => 'No action specified.']);
}

try {
    switch ($action) {

        // ==========================================
        // 1. SERVICE CATEGORIES
        // ==========================================
        case 'get_categories':
            $stmt = $pdo->prepare("SELECT * FROM service_categories WHERE tenant_id = ? ORDER BY name ASC");
            $stmt->execute([$tenant_id]);
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            json_response(['success' => true, 'data' => $categories]);
            break;

        case 'save_category':
            if (!checkPerm('create_services') && !checkPerm('edit_services')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $catId       = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $name        = trim($_POST['name'] ?? '');
            $icon        = trim($_POST['icon'] ?? 'ti-tool');
            $description = trim($_POST['description'] ?? '');
            $status      = isset($_POST['status']) ? (int)$_POST['status'] : 1;

            if (empty($name)) {
                json_response(['success' => false, 'message' => 'Category name is required.']);
            }

            if ($catId) {
                $stmt = $pdo->prepare("UPDATE service_categories SET name = ?, icon = ?, description = ?, status = ? WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$name, $icon, $description, $status, $catId, $tenant_id]);
                $msg = 'Category updated successfully!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO service_categories (tenant_id, name, icon, description, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$tenant_id, $name, $icon, $description, $status]);
                $catId = (int)$pdo->lastInsertId();
                $msg = 'Category created successfully!';
            }
            json_response(['success' => true, 'message' => $msg, 'category_id' => $catId, 'name' => $name]);
            break;

        case 'delete_category':
            if (!checkPerm('delete_services')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $catId = (int)($_POST['category_id'] ?? 0);
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM services WHERE category_id = ? AND tenant_id = ?");
            $cntStmt->execute([$catId, $tenant_id]);
            if ($cntStmt->fetchColumn() > 0) {
                json_response(['success' => false, 'message' => 'Cannot delete category that contains services. Move or delete those services first.']);
            }
            $delStmt = $pdo->prepare("DELETE FROM service_categories WHERE id = ? AND tenant_id = ?");
            $delStmt->execute([$catId, $tenant_id]);
            json_response(['success' => true, 'message' => 'Category deleted.']);
            break;

        // ==========================================
        // 2. SERVICES CATALOG
        // ==========================================
        case 'get_services':
            $catFilter = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null;
            $search    = trim($_GET['search'] ?? '');
            
            $sql = "SELECT s.*, c.name as category_name, c.icon as category_icon 
                    FROM services s 
                    LEFT JOIN service_categories c ON s.category_id = c.id 
                    WHERE s.tenant_id = ?";
            $params = [$tenant_id];

            if ($catFilter) {
                $sql .= " AND s.category_id = ?";
                $params[] = $catFilter;
            }
            if (!empty($search)) {
                $sql .= " AND (s.name LIKE ? OR s.code LIKE ? OR s.description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            $sql .= " ORDER BY s.name ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            json_response(['success' => true, 'data' => $services]);
            break;

        case 'save_service':
            if (!checkPerm('create_services') && !checkPerm('edit_services')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $srvId         = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
            $categoryId    = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $name          = trim($_POST['name'] ?? '');
            $code          = trim($_POST['code'] ?? '');
            $pricingType   = trim($_POST['pricing_type'] ?? 'fixed');
            $unitName      = trim($_POST['unit_name'] ?? 'service');
            $price         = (float)($_POST['price'] ?? 0.00);
            
            // Handle duration as integer minutes
            $rawDuration   = trim($_POST['estimated_duration'] ?? '');
            $duration      = !empty($rawDuration) ? (int)preg_replace('/[^0-9]/', '', $rawDuration) : 60;
            if ($duration <= 0) $duration = 60;
            
            $description   = trim($_POST['description'] ?? '');
            $isActive      = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

            if (empty($name)) {
                json_response(['success' => false, 'message' => 'Service name is required.']);
            }

            if (empty($code)) {
                $code = 'SRV-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 4)) . rand(10, 99);
            }

            if ($srvId) {
                $stmt = $pdo->prepare("UPDATE services SET category_id = ?, name = ?, code = ?, pricing_type = ?, unit_name = ?, price = ?, estimated_duration = ?, description = ?, is_active = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$categoryId, $name, $code, $pricingType, $unitName, $price, $duration, $description, $isActive, $srvId, $tenant_id]);
                $msg = 'Service updated successfully!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO services (tenant_id, category_id, name, code, pricing_type, unit_name, price, estimated_duration, description, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$tenant_id, $categoryId, $name, $code, $pricingType, $unitName, $price, $duration, $description, $isActive]);
                $srvId = (int)$pdo->lastInsertId();
                $msg = 'Service created successfully!';
            }
            json_response(['success' => true, 'message' => $msg, 'service_id' => $srvId]);
            break;

        case 'toggle_service_active':
            if (!checkPerm('edit_services')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $srvId = (int)($_POST['service_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE services SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$srvId, $tenant_id]);
            json_response(['success' => true, 'message' => 'Service status updated.']);
            break;

        case 'delete_service':
            if (!checkPerm('delete_services')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $srvId = (int)($_POST['service_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$srvId, $tenant_id]);
            json_response(['success' => true, 'message' => 'Service removed.']);
            break;

        // ==========================================
        // 3. SEARCH CUSTOMERS & PRODUCTS
        // ==========================================
        case 'search_customers':
            $q = trim($_GET['q'] ?? '');
            if (empty($q)) {
                $stmt = $pdo->prepare("SELECT id, name, phone, email, address FROM customers WHERE tenant_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 15");
                $stmt->execute([$tenant_id]);
            } else {
                $stmt = $pdo->prepare("SELECT id, name, phone, email, address FROM customers WHERE tenant_id = ? AND (name LIKE ? OR phone LIKE ? OR email LIKE ?) AND deleted_at IS NULL ORDER BY name ASC LIMIT 20");
                $stmt->execute([$tenant_id, "%$q%", "%$q%", "%$q%"]);
            }
            json_response(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'search_parts':
            $q = trim($_GET['q'] ?? '');
            if (empty($q)) {
                $stmt = $pdo->prepare("SELECT id, name, sku, price, quantity as stock FROM products WHERE tenant_id = ? AND (status != 0 OR status IS NULL) ORDER BY name ASC LIMIT 15");
                $stmt->execute([$tenant_id]);
            } else {
                $stmt = $pdo->prepare("SELECT id, name, sku, price, quantity as stock FROM products WHERE tenant_id = ? AND (name LIKE ? OR sku LIKE ?) AND (status != 0 OR status IS NULL) ORDER BY name ASC LIMIT 20");
                $stmt->execute([$tenant_id, "%$q%", "%$q%"]);
            }
            json_response(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        // ==========================================
        // 4. CREATE / UPDATE JOB CARD
        // ==========================================
        case 'save_job_card':
            if (!checkPerm('create_job_cards') && !checkPerm('edit_job_cards')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }

            $jobCardId   = !empty($_POST['job_card_id']) ? (int)$_POST['job_card_id'] : null;
            $jobCardUuid = trim($_POST['job_card_uuid'] ?? $_POST['uuid'] ?? '');
            if (!$jobCardId && !empty($jobCardUuid)) {
                $resStmt = $pdo->prepare("SELECT id FROM job_cards WHERE uuid = ? AND tenant_id = ?");
                $resStmt->execute([$jobCardUuid, $tenant_id]);
                $jobCardId = (int)$resStmt->fetchColumn() ?: null;
            }

            // Restrict editing of closed (Delivered & Paid in Full) job cards
            if ($jobCardId) {
                $chkJob = $pdo->prepare("SELECT status, payment_status, balance_due FROM job_cards WHERE id = ? AND tenant_id = ?");
                $chkJob->execute([$jobCardId, $tenant_id]);
                $existingJob = $chkJob->fetch(PDO::FETCH_ASSOC);

                if ($existingJob) {
                    $isClosed = ($existingJob['status'] === 'delivered' && ($existingJob['payment_status'] === 'paid' || (float)$existingJob['balance_due'] <= 0.001));
                    if ($isClosed) {
                        $canEditClosed = false;
                        if (function_exists('hasPermission')) {
                            $canEditClosed = hasPermission('edit_closed_job_cards');
                        }
                        if (!$canEditClosed) {
                            json_response([
                                'success' => false,
                                'message' => 'This job card is closed (Delivered and Paid in Full). You do not have permission to modify closed job cards.'
                            ]);
                        }
                    }
                }
            }
            $customerId      = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
            $customerName    = trim($_POST['customer_name'] ?? '');
            $customerPhone   = trim($_POST['customer_phone'] ?? '');
            $customerEmail   = trim($_POST['customer_email'] ?? '');
            
            // Create customer on-the-fly or fallback to Walk-in
            if (empty($customerId)) {
                if (!empty($customerName)) {
                    $cStmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, email, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $cStmt->execute([$tenant_id, $customerName, $customerPhone, $customerEmail]);
                    $customerId = (int)$pdo->lastInsertId();
                } else {
                    $wStmt = $pdo->prepare("SELECT id FROM customers WHERE tenant_id = ? AND (name LIKE 'Walk-in%' OR name = 'Cash Customer') LIMIT 1");
                    $wStmt->execute([$tenant_id]);
                    $customerId = (int)$wStmt->fetchColumn();
                    if (!$customerId) {
                        $cStmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, created_at) VALUES (?, 'Walk-in Customer', '0000000000', NOW())");
                        $cStmt->execute([$tenant_id]);
                        $customerId = (int)$pdo->lastInsertId();
                    }
                }
            }

            // Item Details
            $itemName         = trim($_POST['item_name'] ?? '');
            $itemIdentifier   = trim($_POST['item_identifier'] ?? '');
            $brandModel       = trim($_POST['brand_model'] ?? '');
            $color            = trim($_POST['color'] ?? '');
            $intakeCondition  = trim($_POST['intake_condition'] ?? '');
            $specialInst      = trim($_POST['special_instructions'] ?? '');
            $priority         = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high', 'urgent']) ? $_POST['priority'] : 'normal';
            $assignedTo       = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
            
            // Clean datetime for promised_date
            $promisedDate = null;
            if (!empty($_POST['promised_date'])) {
                $ts = strtotime($_POST['promised_date']);
                if ($ts && $ts > 0) {
                    $promisedDate = date('Y-m-d H:i:s', $ts);
                }
            }

            if (empty($itemName)) {
                json_response(['success' => false, 'message' => 'Item or asset description is required.']);
            }

            // Financials
            $totalServices    = (float)($_POST['total_services_amount'] ?? 0.00);
            $totalParts       = (float)($_POST['total_parts_amount'] ?? 0.00);
            $discountAmount   = (float)($_POST['discount_amount'] ?? 0.00);
            $taxAmount        = (float)($_POST['tax_amount'] ?? 0.00);
            $grandTotal       = max(0.00, ($totalServices + $totalParts - $discountAmount + $taxAmount));
            $depositPaid      = (float)($_POST['deposit_paid'] ?? 0.00);
            $balanceDue       = max(0.00, ($grandTotal - $depositPaid));
            
            $paymentStatus = 'unpaid';
            if ($grandTotal > 0 && $balanceDue <= 0.001) {
                $paymentStatus = 'paid';
            } elseif ($depositPaid > 0) {
                $paymentStatus = 'partial';
            }

            $paymentMethod = trim($_POST['payment_method'] ?? 'cash');

            // Line items JSON / array
            $items = $_POST['items'] ?? [];
            if (is_string($items)) {
                $items = json_decode($items, true) ?: [];
            }
            if (empty($items) || !is_array($items) || count($items) === 0) {
                $items = [[
                    'item_type'  => 'service',
                    'service_id' => null,
                    'product_id' => null,
                    'name'       => !empty($itemName) ? $itemName : 'General Service',
                    'quantity'   => 1.0,
                    'unit_price' => $grandTotal,
                    'subtotal'   => $grandTotal,
                    'notes'      => 'Intake service'
                ]];
            }

            $pdo->beginTransaction();

            if ($jobCardId) {
                // Update existing job card
                $updateSql = "UPDATE job_cards SET 
                                customer_id = ?, item_name = ?, item_identifier = ?, brand_model = ?, color = ?, 
                                intake_condition = ?, special_instructions = ?, priority = ?, assigned_to = ?, 
                                promised_date = ?, total_services_amount = ?, total_parts_amount = ?, 
                                discount_amount = ?, tax_amount = ?, grand_total = ?, deposit_paid = ?, 
                                balance_due = ?, payment_status = ?, payment_method = ?, updated_at = NOW() 
                              WHERE id = ? AND tenant_id = ?";
                $uStmt = $pdo->prepare($updateSql);
                $uStmt->execute([
                    $customerId, $itemName, $itemIdentifier, $brandModel, $color,
                    $intakeCondition, $specialInst, $priority, $assignedTo,
                    $promisedDate, $totalServices, $totalParts,
                    $discountAmount, $taxAmount, $grandTotal, $depositPaid,
                    $balanceDue, $paymentStatus, $paymentMethod,
                    $jobCardId, $tenant_id
                ]);

                // Clear & re-insert line items
                $delItems = $pdo->prepare("DELETE FROM job_card_items WHERE job_card_id = ?");
                $delItems->execute([$jobCardId]);

                // Fetch existing uuid & job number
                $uRow = $pdo->prepare("SELECT uuid, job_number FROM job_cards WHERE id = ?");
                $uRow->execute([$jobCardId]);
                $existingInfo = $uRow->fetch(PDO::FETCH_ASSOC);
                $uuid = $existingInfo['uuid'] ?? '';
                $jobNumber = $existingInfo['job_number'] ?? '';

                $logAction = "Job Card updated";
            } else {
                // Generate secure UUID
                $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));

                // Generate Job Number e.g. JOB-2611-0001
                $yearMonth = date('ym');
                $seqStmt = $pdo->prepare("SELECT COUNT(*) FROM job_cards WHERE tenant_id = ?");
                $seqStmt->execute([$tenant_id]);
                $count = (int)$seqStmt->fetchColumn() + 1;
                $jobNumber = 'JOB-' . $yearMonth . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

                // Fetch initial stage with safe fallback
                $stgStmt = $pdo->prepare("SELECT id FROM service_stages WHERE tenant_id = ? AND stage_key = 'received' LIMIT 1");
                $stgStmt->execute([$tenant_id]);
                $stageId = (int)$stgStmt->fetchColumn();
                if (!$stageId) {
                    $stgStmt2 = $pdo->query("SELECT id FROM service_stages WHERE stage_key = 'received' LIMIT 1");
                    $stageId = (int)($stgStmt2->fetchColumn() ?: 1);
                }

                $insSql = "INSERT INTO job_cards (
                            uuid, tenant_id, location_id, job_number, customer_id, item_name, item_identifier, brand_model, color,
                            intake_condition, special_instructions, priority, status, stage_id, assigned_to,
                            intake_date, promised_date, total_services_amount, total_parts_amount, discount_amount, tax_amount,
                            grand_total, deposit_paid, balance_due, payment_status, payment_method, created_by, created_at, updated_at
                           ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, 'received', ?, ?,
                            NOW(), ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, NOW(), NOW()
                           )";
                $iStmt = $pdo->prepare($insSql);
                $iStmt->execute([
                    $uuid, $tenant_id, $location_id, $jobNumber, $customerId, $itemName, $itemIdentifier, $brandModel, $color,
                    $intakeCondition, $specialInst, $priority, $stageId, $assignedTo,
                    $promisedDate, $totalServices, $totalParts, $discountAmount, $taxAmount,
                    $grandTotal, $depositPaid, $balanceDue, $paymentStatus, $paymentMethod, $user_id
                ]);
                $jobCardId = (int)$pdo->lastInsertId();

                if ($depositPaid > 0) {
                    $payType = ($balanceDue <= 0.001) ? 'full_settlement' : 'deposit';
                    $pStmt = $pdo->prepare("INSERT INTO job_card_payments (tenant_id, job_card_id, customer_id, amount, payment_method, payment_type, reference, notes, received_by, created_at) VALUES (?, ?, ?, ?, ?, ?, 'Initial Intake Deposit', 'Collected at intake', ?, NOW())");
                    $pStmt->execute([$tenant_id, $jobCardId, $customerId, $depositPaid, $paymentMethod, $payType, $user_id]);
                }

                $logAction = "Job Card created and intake recorded";
            }

            // Insert Items
            if (!empty($items) && is_array($items)) {
                $itemStmt = $pdo->prepare("INSERT INTO job_card_items (job_card_id, item_type, service_id, product_id, name, quantity, unit_price, subtotal, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($items as $it) {
                    $itemType  = ($it['item_type'] ?? 'service') === 'part' ? 'part' : 'service';
                    $serviceId = !empty($it['service_id']) ? (int)$it['service_id'] : null;
                    $productId = !empty($it['product_id']) ? (int)$it['product_id'] : null;
                    $name      = trim($it['name'] ?? 'Item');
                    $qty       = max(0.01, (float)($it['quantity'] ?? 1));
                    $price     = (float)($it['unit_price'] ?? 0.00);
                    $subtotal  = (float)($it['subtotal'] ?? ($qty * $price));
                    $notes     = trim($it['notes'] ?? '');

                    $itemStmt->execute([$jobCardId, $itemType, $serviceId, $productId, $name, $qty, $price, $subtotal, $notes]);
                }
            }

            // Add Audit Log
            $logStmt = $pdo->prepare("INSERT INTO job_card_logs (job_card_id, from_status, to_status, user_id, action, notes, created_at) VALUES (?, NULL, 'received', ?, ?, ?, NOW())");
            $logStmt->execute([$jobCardId, $user_id, $logAction, "Status: received | Total: KES " . number_format($grandTotal, 2)]);

            $pdo->commit();

            // Auto-send SMS notification if customer has phone
            $smsSent = false;
            if (!empty($customerPhone) && $customerPhone !== '0000000000') {
                $smsSent = sendStageSMSNotification($pdo, $tenant_id, $jobCardId, 'received');
            }

            json_response([
                'success'     => true,
                'message'     => 'Job Card saved successfully!',
                'job_card_id' => $jobCardId,
                'uuid'        => $uuid,
                'job_number'  => $jobNumber ?? '',
                'sms_sent'    => $smsSent
            ]);
            break;

        // ==========================================
        // 5. UPDATE STAGE / WORKFLOW TRANSITION
        // ==========================================
        case 'update_job_status':
        case 'update_stage':
            if (!checkPerm('update_job_status')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $rawJobId = trim($_POST['job_card_id'] ?? $_GET['job_card_id'] ?? $_POST['uuid'] ?? $_GET['uuid'] ?? '');
            if (!is_numeric($rawJobId) && !empty($rawJobId)) {
                $rStmt = $pdo->prepare("SELECT id FROM job_cards WHERE uuid = ? AND tenant_id = ?");
                $rStmt->execute([$rawJobId, $tenant_id]);
                $jobCardId = (int)$rStmt->fetchColumn();
            } else {
                $jobCardId = (int)$rawJobId;
            }
            $stageKey  = trim($_POST['stage_key'] ?? $_POST['status'] ?? '');
            $notes     = trim($_POST['notes'] ?? '');

            if (!$jobCardId || empty($stageKey)) {
                json_response(['success' => false, 'message' => 'Invalid parameters.']);
            }

            // Find target stage
            $stgStmt = $pdo->prepare("SELECT * FROM service_stages WHERE (tenant_id = ? OR tenant_id = 1) AND stage_key = ? ORDER BY tenant_id DESC LIMIT 1");
            $stgStmt->execute([$tenant_id, $stageKey]);
            $stage = $stgStmt->fetch(PDO::FETCH_ASSOC);

            if (!$stage) {
                json_response(['success' => false, 'message' => 'Stage not found: ' . htmlspecialchars($stageKey)]);
            }

            $stageId = (int)$stage['id'];

            // Fetch current job card
            $jcStmt = $pdo->prepare("SELECT jc.*, c.phone as customer_phone, c.name as customer_name FROM job_cards jc LEFT JOIN customers c ON jc.customer_id = c.id WHERE jc.id = ? AND jc.tenant_id = ?");
            $jcStmt->execute([$jobCardId, $tenant_id]);
            $job = $jcStmt->fetch(PDO::FETCH_ASSOC);

            if (!$job) {
                json_response(['success' => false, 'message' => 'Job card not found.']);
            }

            $isClosed = ($job['status'] === 'delivered' && ($job['payment_status'] === 'paid' || (float)$job['balance_due'] <= 0.001));
            $canEditClosed = function_exists('hasPermission') ? hasPermission('edit_closed_job_cards') : true;
            $job['is_closed'] = $isClosed;
            $job['can_edit']  = !$isClosed || $canEditClosed;

            $pdo->beginTransaction();

            // Determine if completing or delivering
            $completedDate = $job['completed_date'];
            $deliveredDate = $job['delivered_date'];

            if ($stageKey === 'ready' && empty($completedDate)) {
                $completedDate = date('Y-m-d H:i:s');
            }
            if ($stageKey === 'delivered' && empty($deliveredDate)) {
                $deliveredDate = date('Y-m-d H:i:s');
            }

            $uStmt = $pdo->prepare("UPDATE job_cards SET stage_id = ?, status = ?, completed_date = ?, delivered_date = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
            $uStmt->execute([$stageId, $stageKey, $completedDate, $deliveredDate, $jobCardId, $tenant_id]);

            // Insert transition log
            $logStmt = $pdo->prepare("INSERT INTO job_card_logs (job_card_id, from_status, to_status, user_id, action, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $actionText = "Moved to stage: " . $stage['name'];
            $logStmt->execute([$jobCardId, $job['status'], $stageKey, $user_id, $actionText, $notes]);

            $pdo->commit();

            // Send trigger SMS
            $smsSent = false;
            if (!empty($stage['send_sms_on_enter']) && !empty($job['customer_phone'])) {
                $smsSent = sendStageSMSNotification($pdo, $tenant_id, $jobCardId, $stageKey);
            }

            json_response([
                'success'    => true,
                'message'    => "Job status changed to '{$stage['name']}'!",
                'stage_key'  => $stageKey,
                'stage_name' => $stage['name'],
                'sms_sent'   => $smsSent
            ]);
            break;

        // ==========================================
        // 6. RECORD PAYMENT / DEPOSIT
        // ==========================================
        case 'settle_job_payment':
        case 'add_payment':
            $rawJobId = trim($_POST['job_card_id'] ?? $_GET['job_card_id'] ?? $_POST['uuid'] ?? $_GET['uuid'] ?? '');
            if (!is_numeric($rawJobId) && !empty($rawJobId)) {
                $rStmt = $pdo->prepare("SELECT id FROM job_cards WHERE uuid = ? AND tenant_id = ?");
                $rStmt->execute([$rawJobId, $tenant_id]);
                $jobCardId = (int)$rStmt->fetchColumn();
            } else {
                $jobCardId = (int)$rawJobId;
            }
            $amount         = (float)($_POST['amount'] ?? 0);
            $paymentMethod  = trim($_POST['payment_method'] ?? 'cash');
            $referenceNotes = trim($_POST['reference'] ?? '');

            if (!$jobCardId || $amount <= 0) {
                json_response(['success' => false, 'message' => 'Please provide a valid payment amount greater than zero.']);
            }

            $jcStmt = $pdo->prepare("SELECT * FROM job_cards WHERE id = ? AND tenant_id = ?");
            $jcStmt->execute([$jobCardId, $tenant_id]);
            $job = $jcStmt->fetch(PDO::FETCH_ASSOC);

            if (!$job) {
                json_response(['success' => false, 'message' => 'Job Card not found.']);
            }

            $newDeposit = (float)$job['deposit_paid'] + $amount;
            $newBalance = max(0.00, (float)$job['grand_total'] - $newDeposit);

            $paymentStatus = 'unpaid';
            if ($newBalance <= 0.001) {
                $paymentStatus = 'paid';
            } elseif ($newDeposit > 0) {
                $paymentStatus = 'partial';
            }

            $pdo->beginTransaction();

            $updStmt = $pdo->prepare("UPDATE job_cards SET deposit_paid = ?, balance_due = ?, payment_status = ?, payment_method = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
            $updStmt->execute([$newDeposit, $newBalance, $paymentStatus, $paymentMethod, $jobCardId, $tenant_id]);

            // Insert into job_card_payments
            $payType = ($newBalance <= 0.001) ? 'full_settlement' : 'installment';
            $pStmt = $pdo->prepare("INSERT INTO job_card_payments (tenant_id, job_card_id, customer_id, amount, payment_method, payment_type, reference, notes, received_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $pStmt->execute([$tenant_id, $jobCardId, $job['customer_id'], $amount, $paymentMethod, $payType, $referenceNotes ?: 'Stage Payment', $referenceNotes, $user_id]);

            // Add payment record into payments table if exists
            try {
                $insPay = $pdo->prepare("INSERT INTO payments (tenant_id, customer_id, amount, payment_method, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $insPay->execute([$tenant_id, $job['customer_id'], $amount, $paymentMethod, "Job Card #" . $job['job_number'] . " " . $referenceNotes]);
            } catch (Exception $pe) {
                // Ignore if payments table differs in schema
            }

            // Log
            $logStmt = $pdo->prepare("INSERT INTO job_card_logs (job_card_id, from_status, to_status, user_id, action, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $logStmt->execute([$jobCardId, $job['status'], $job['status'], $user_id, "Payment received", "Amount: KES " . number_format($amount, 2) . " via " . strtoupper($paymentMethod) . ". Balance: KES " . number_format($newBalance, 2)]);

            $pdo->commit();

            json_response([
                'success'        => true,
                'message'        => 'Payment of KES ' . number_format($amount, 2) . ' recorded successfully!',
                'deposit_paid'   => $newDeposit,
                'balance_due'    => $newBalance,
                'payment_status' => $paymentStatus
            ]);
            break;

        // ==========================================
        // 7. GET JOB CARD DETAILS & LOGS
        // ==========================================
        case 'get_job_details':
        case 'get_job_card':
            $rawParam = trim($_GET['job_card_id'] ?? $_POST['job_card_id'] ?? $_GET['uuid'] ?? $_POST['uuid'] ?? '');
            if (empty($rawParam)) {
                json_response(['success' => false, 'message' => 'Job Card identifier missing.']);
            }

            $whereField = is_numeric($rawParam) ? "jc.id = ?" : "jc.uuid = ?";
            $sql = "SELECT jc.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
                           u.name as assigned_user,
                           s.name as stage_name, s.color as stage_color, s.icon as stage_icon
                    FROM job_cards jc
                    LEFT JOIN customers c ON jc.customer_id = c.id
                    LEFT JOIN users u ON jc.assigned_to = u.id
                    LEFT JOIN service_stages s ON jc.stage_id = s.id
                    WHERE {$whereField} AND jc.tenant_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$rawParam, $tenant_id]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$job) {
                json_response(['success' => false, 'message' => 'Job card not found.']);
            }

            $jobCardId = (int)$job['id'];

            $isClosed = ($job['status'] === 'delivered' && ($job['payment_status'] === 'paid' || (float)$job['balance_due'] <= 0.001));
            $canEditClosed = function_exists('hasPermission') ? hasPermission('edit_closed_job_cards') : true;
            $job['is_closed'] = $isClosed;
            $job['can_edit']  = !$isClosed || $canEditClosed;

            // Fetch Items
            $itemStmt = $pdo->prepare("SELECT * FROM job_card_items WHERE job_card_id = ? ORDER BY id ASC");
            $itemStmt->execute([$jobCardId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch Logs
            $logStmt = $pdo->prepare("SELECT l.*, u.name as user_name FROM job_card_logs l LEFT JOIN users u ON l.user_id = u.id WHERE l.job_card_id = ? ORDER BY l.created_at DESC");
            $logStmt->execute([$jobCardId]);
            $logs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

            json_response([
                'success' => true,
                'job'     => $job,
                'items'   => $items,
                'logs'    => $logs
            ]);
            break;

        // ==========================================
        // 8. DELETE JOB CARD
        // ==========================================
        case 'delete_job_card':
            if (!checkPerm('delete_job_cards')) {
                json_response(['success' => false, 'message' => 'Permission denied.']);
            }
            $rawJobId = trim($_POST['job_card_id'] ?? $_GET['job_card_id'] ?? $_POST['uuid'] ?? $_GET['uuid'] ?? '');
            if (!is_numeric($rawJobId) && !empty($rawJobId)) {
                $rStmt = $pdo->prepare("SELECT id FROM job_cards WHERE uuid = ? AND tenant_id = ?");
                $rStmt->execute([$rawJobId, $tenant_id]);
                $jobCardId = (int)$rStmt->fetchColumn();
            } else {
                $jobCardId = (int)$rawJobId;
            }
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM job_card_items WHERE job_card_id = ?")->execute([$jobCardId]);
            $pdo->prepare("DELETE FROM job_card_logs WHERE job_card_id = ?")->execute([$jobCardId]);
            $del = $pdo->prepare("DELETE FROM job_cards WHERE id = ? AND tenant_id = ?");
            $del->execute([$jobCardId, $tenant_id]);
            $pdo->commit();
            json_response(['success' => true, 'message' => 'Job Card deleted.']);
            break;

        default:
            json_response(['success' => false, 'message' => 'Unknown action: ' . htmlspecialchars($action)]);
            break;
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Services AJAX Exception: " . $e->getMessage());
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

/**
 * Helper to dispatch SMS on stage update using the store's configured SMS channel
 */
function sendStageSMSNotification($pdo, $tenant_id, $jobCardId, $stageKey) {
    try {
        $stgStmt = $pdo->prepare("SELECT * FROM service_stages WHERE (tenant_id = ? OR tenant_id = 1) AND stage_key = ? ORDER BY tenant_id DESC LIMIT 1");
        $stgStmt->execute([$tenant_id, $stageKey]);
        $stage = $stgStmt->fetch(PDO::FETCH_ASSOC);

        if (!$stage || empty($stage['sms_template'])) {
            return false;
        }

        $jcStmt = $pdo->prepare("SELECT jc.*, c.name as customer_name, c.phone as customer_phone 
                                 FROM job_cards jc 
                                 LEFT JOIN customers c ON jc.customer_id = c.id 
                                 WHERE jc.id = ? AND jc.tenant_id = ?");
        $jcStmt->execute([$jobCardId, $tenant_id]);
        $job = $jcStmt->fetch(PDO::FETCH_ASSOC);

        if (!$job || empty($job['customer_phone'])) {
            return false;
        }

        // Fetch company / store name
        $storeName = "V-Commerce Services";
        try {
            $setStmt = $pdo->prepare("SELECT business_name FROM settings WHERE tenant_id = ? LIMIT 1");
            $setStmt->execute([$tenant_id]);
            $storeName = $setStmt->fetchColumn() ?: $storeName;
        } catch (Exception $se) {}

        // Replace template placeholders
        $placeholders = [
            '{CustomerName}' => $job['customer_name'] ?? 'Valued Customer',
            '{JobNumber}'    => $job['job_number'] ?? '',
            '{ItemName}'     => $job['item_name'] ?? 'Item',
            '{StoreName}'    => $storeName,
            '{PromisedDate}' => !empty($job['promised_date']) ? date('M d, Y h:i A', strtotime($job['promised_date'])) : 'Soon',
            '{Balance}'      => number_format((float)$job['balance_due'], 2),
            '{Total}'        => number_format((float)$job['grand_total'], 2)
        ];

        $message = str_replace(array_keys($placeholders), array_values($placeholders), $stage['sms_template']);

        // Check if SMS helper exists
        if (function_exists('send_sms')) {
            send_sms($job['customer_phone'], $message);
            return true;
        }
        return false;
    } catch (Exception $e) {
        error_log("Services SMS Notification failed: " . $e->getMessage());
        return false;
    }
}
