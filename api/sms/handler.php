<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/sms.php';

if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$action = $_REQUEST['action'] ?? '';

// ==========================================
// 1. Get Group Contacts Count & Preview
// ==========================================
if ($action === 'get_contacts_count') {
    try {
        // Customers
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
        $cStmt->execute([$tenant_id]);
        $customerCount = (int)$cStmt->fetchColumn();

        // Suppliers
        $sStmt = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != ''");
        $sStmt->execute([$tenant_id]);
        $supplierCount = (int)$sStmt->fetchColumn();

        // Staff / Users
        $uStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
        $uStmt->execute([$tenant_id]);
        $staffCount = (int)$uStmt->fetchColumn();

        echo json_encode([
            'success'   => true,
            'customers' => $customerCount,
            'suppliers' => $supplierCount,
            'staff'     => $staffCount
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 2. Fetch Phone Numbers for Selected Groups
// ==========================================
if ($action === 'get_group_numbers') {
    $groups = $_POST['groups'] ?? [];
    if (!is_array($groups)) {
        $groups = explode(',', (string)$groups);
    }

    $numbers = [];
    try {
        if (in_array('customers', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM customers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $numbers[] = $p;
            }
        }

        if (in_array('suppliers', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM suppliers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != ''");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $numbers[] = $p;
            }
        }

        if (in_array('staff', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM users WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $numbers[] = $p;
            }
        }

        $numbers = array_values(array_unique($numbers));
        echo json_encode(['success' => true, 'numbers' => $numbers, 'count' => count($numbers)]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 3. Send Bulk SMS
// ==========================================
if ($action === 'send_sms') {
    $rawNumbers = trim($_POST['recipients'] ?? '');
    $message    = trim($_POST['message'] ?? '');
    $senderId   = trim($_POST['sender_id'] ?? '');
    $groups     = $_POST['groups'] ?? [];

    $recipients = [];

    // Parse manual numbers
    if (!empty($rawNumbers)) {
        $split = preg_split('/[\r\n,]+/', $rawNumbers);
        foreach ($split as $num) {
            $cleaned = normalizePhoneNumber(trim($num));
            if ($cleaned) $recipients[] = $cleaned;
        }
    }

    // Include group contacts if selected
    if (!empty($groups)) {
        if (!is_array($groups)) $groups = explode(',', (string)$groups);

        if (in_array('customers', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM customers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $recipients[] = $p;
            }
        }
        if (in_array('suppliers', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM suppliers WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != ''");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $recipients[] = $p;
            }
        }
        if (in_array('staff', $groups)) {
            $stmt = $pdo->prepare("SELECT phone FROM users WHERE tenant_id = ? AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL");
            $stmt->execute([$tenant_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $p = normalizePhoneNumber($row['phone']);
                if ($p) $recipients[] = $p;
            }
        }
    }

    $recipients = array_values(array_unique($recipients));

    if (empty($recipients)) {
        echo json_encode(['success' => false, 'message' => 'Please provide or select at least one recipient with a valid phone number.']);
        exit;
    }

    $result = sendTenantSMS($tenant_id, $user_id, $recipients, $message, $senderId);
    echo json_encode($result);
    exit;
}

// ==========================================
// 4. Request Custom 11-Character Sender ID (with Certificate)
// ==========================================
if ($action === 'request_sender_id') {
    $senderId     = trim($_POST['sender_id'] ?? '');
    $businessName = trim($_POST['business_name'] ?? '');
    $sampleMsg    = trim($_POST['sample_content'] ?? '');
    $certFile     = $_FILES['certificate'] ?? null;

    $result = requestCustomSenderID($tenant_id, $user_id, $senderId, $businessName, $sampleMsg, $certFile);
    echo json_encode($result);
    exit;
}

// ==========================================
// 5. Initiate SMS Credit Payment (Same as Subscription)
// ==========================================
if ($action === 'initiate_sms_payment') {
    $units  = (int)($_POST['units'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = trim($_POST['payment_method'] ?? 'card');

    if ($units <= 0 || $amount <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid credit amount or unit selection.']);
        exit;
    }

    try {
        // Fetch tenant details for payer email and name
        $tStmt = $pdo->prepare("SELECT name, email, phone FROM tenants WHERE id = ? LIMIT 1");
        $tStmt->execute([$tenant_id]);
        $tenant = $tStmt->fetch(PDO::FETCH_ASSOC);

        $payerEmail = $tenant['email'] ?? ($_SESSION['email'] ?? 'billing@veen.africa');
        $payerName  = $tenant['name'] ?? ($_SESSION['user_name'] ?? 'Tenant User');
        $payerPhone = $tenant['phone'] ?? '';

        $payment_reference = 'SMS_' . strtoupper(uniqid() . bin2hex(random_bytes(6)));

        $stmt = $pdo->prepare("
            INSERT INTO payments 
                (tenant_id, plan_id, order_no, amount, email, name, company, reference, method, status, payment_status, created_at)
            VALUES 
                (:tenant_id, 0, :order_no, :amount, :email, :name, :company, :reference, :method, 'pending', 'pending', NOW())
        ");
        $stmt->execute([
            ':tenant_id' => $tenant_id,
            ':order_no'  => 'SMS_CREDITS_' . $units,
            ':amount'    => $amount,
            ':email'     => $payerEmail,
            ':name'      => $payerName,
            ':company'   => $payerName,
            ':reference' => $payment_reference,
            ':method'    => $method
        ]);

        $paystackKey = defined('PAYSTACK_PUBLIC_KEY') ? PAYSTACK_PUBLIC_KEY : (getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_simulate');

        echo json_encode([
            'success'             => true,
            'payment_reference'   => $payment_reference,
            'amount'              => $amount,
            'units'               => $units,
            'email'               => $payerEmail,
            'name'                => $payerName,
            'phone'               => $payerPhone,
            'payment_method'      => $method,
            'paystack_public_key' => $paystackKey
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error initiating SMS credit payment: ' . $e->getMessage()]);
        exit;
    }
}

// ==========================================
// 6. Verify SMS Credit Payment & Credit Units
// ==========================================
if ($action === 'verify_sms_payment') {
    $reference = trim($_POST['reference'] ?? '');
    $method    = trim($_POST['payment_method'] ?? 'card');
    $phoneNum  = trim($_POST['phone_number'] ?? '');

    if (empty($reference)) {
        echo json_encode(['success' => false, 'error' => 'Missing payment reference.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE reference = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([$reference, $tenant_id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            echo json_encode(['success' => false, 'error' => 'Payment record not found.']);
            exit;
        }

        // If already completed
        if ($payment['status'] === 'completed' || $payment['payment_status'] === 'success') {
            $creds = getTenantSMSCredits($tenant_id);
            echo json_encode([
                'success' => true,
                'message' => 'Payment already verified.',
                'new_balance' => (int)$creds['balance']
            ]);
            exit;
        }

        $transaction_id = $reference;

        // Verify with Paystack if card payment
        if ($method === 'card' && defined('PAYSTACK_SECRET_KEY') && PAYSTACK_SECRET_KEY && strpos(PAYSTACK_SECRET_KEY, 'sk_') === 0 && strpos($reference, 'SMS_SIM_') !== 0) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($reference),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => [
                    "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
                    "Cache-Control: no-cache"
                ],
            ]);
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                error_log("Paystack SMS verify curl error: " . $err);
            } elseif ($response) {
                $paystackRes = json_decode($response, true);
                if ($paystackRes && isset($paystackRes['data'])) {
                    if (($paystackRes['data']['status'] ?? '') === 'success') {
                        $transaction_id = (string)($paystackRes['data']['id'] ?? $reference);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Paystack verification failed: ' . ($paystackRes['data']['gateway_response'] ?? 'Payment unsuccessful')]);
                        exit;
                    }
                }
            }
        }

        // Determine units from order_no (e.g. 'SMS_CREDITS_500')
        $units = 0;
        if (preg_match('/SMS_CREDITS_(\d+)/', $payment['order_no'], $m)) {
            $units = (int)$m[1];
        }
        if ($units <= 0) {
            $units = (int)ceil($payment['amount'] / 0.65);
        }

        // Update payment record
        $updPay = $pdo->prepare("
            UPDATE payments 
            SET status = 'completed', payment_status = 'success', method = :method, transaction_id = :txn_id, paid_at = NOW()
            WHERE reference = :reference
        ");
        $updPay->execute([
            ':method'    => $method,
            ':txn_id'    => $transaction_id,
            ':reference' => $reference
        ]);

        // Credit the tenant's SMS units balance
        $updCred = $pdo->prepare("
            UPDATE sms_credits 
            SET balance = balance + :units, total_purchased = total_purchased + :units, updated_at = NOW()
            WHERE tenant_id = :tenant_id
        ");
        $updCred->execute([
            ':units'     => $units,
            ':tenant_id' => $tenant_id
        ]);

        $creds = getTenantSMSCredits($tenant_id);

        echo json_encode([
            'success'     => true,
            'message'     => "Payment successful! Added {$units} SMS credits to your balance.",
            'units_added' => $units,
            'new_balance' => (int)$creds['balance']
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Fallback legacy topup
if ($action === 'topup_credits') {
    $units = (int)($_POST['units'] ?? 0);
    if ($units <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid unit amount.']);
        exit;
    }

    try {
        $upd = $pdo->prepare("
            UPDATE sms_credits 
            SET balance = balance + ?, total_purchased = total_purchased + ?, updated_at = NOW()
            WHERE tenant_id = ?
        ");
        $upd->execute([$units, $units, $tenant_id]);

        $creds = getTenantSMSCredits($tenant_id);

        echo json_encode([
            'success' => true,
            'message' => "Successfully added {$units} SMS credits. Your new balance is {$creds['balance']} units.",
            'new_balance' => (int)$creds['balance']
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
