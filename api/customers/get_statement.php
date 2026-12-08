<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$customer_id = (int)($_GET['customer_id'] ?? ($_GET['id'] ?? 0));
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

if (!$tenant_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!$customer_id) {
    echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
    exit;
}

try {
    // 1. Fetch Customer Info
    $cStmt = $pdo->prepare("SELECT * FROM customers WHERE id = ? AND tenant_id = ? LIMIT 1");
    $cStmt->execute([$customer_id, $tenant_id]);
    $customer = $cStmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
        exit;
    }

    $customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
    if (empty($customerName)) {
        $customerName = $customer['name'] ?: 'Valued Client';
    }
    $customer['display_name'] = $customerName;

    // 2. Fetch Company Info
    $cpStmt = $pdo->prepare("
        SELECT cp.*, t.name as tenant_name, t.email as tenant_email, t.phone as tenant_phone, t.address as tenant_address 
        FROM tenants t 
        LEFT JOIN company_profile cp ON cp.tenant_id = t.id 
        WHERE t.id = ? 
        ORDER BY cp.id DESC LIMIT 1
    ");
    $cpStmt->execute([$tenant_id]);
    $comp = $cpStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $companyName = $comp['company_name'] ?: ($comp['tenant_name'] ?: 'V-Commerce Enterprise');
    $companyEmail = $comp['email'] ?: ($comp['tenant_email'] ?: '');
    $companyPhone = $comp['phone'] ?: ($comp['tenant_phone'] ?: '');
    $companyAddress = $comp['address'] ?: ($comp['tenant_address'] ?: '');

    $currInfo = function_exists('get_tenant_currency') ? get_tenant_currency($tenant_id) : ['code'=>'KES','symbol'=>'KSh'];

    // 3. Fetch Invoices
    $invSql = "SELECT id, invoice_number, COALESCE(issue_date, invoice_date, created_at) as doc_date, due_date, total_amount, paid_amount, status, notes
               FROM invoices 
               WHERE customer_id = ? AND tenant_id = ? AND is_deleted = 0 AND status != 'cancelled'";
    $invParams = [$customer_id, $tenant_id];

    if (!empty($start_date)) {
        $invSql .= " AND COALESCE(issue_date, invoice_date, created_at) >= ?";
        $invParams[] = $start_date . ' 00:00:00';
    }
    if (!empty($end_date)) {
        $invSql .= " AND COALESCE(issue_date, invoice_date, created_at) <= ?";
        $invParams[] = $end_date . ' 23:59:59';
    }
    $invSql .= " ORDER BY doc_date ASC, id ASC";

    $iStmt = $pdo->prepare($invSql);
    $iStmt->execute($invParams);
    $invoices = $iStmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Fetch Payments
    $paySql = "SELECT ip.id, ip.invoice_id, ip.receipt_no, ip.amount_paid, ip.mode_of_payment, ip.transaction_code, ip.paid_at as doc_date, ip.notes,
                      i.invoice_number
               FROM invoice_payments ip
               INNER JOIN invoices i ON ip.invoice_id = i.id
               WHERE i.customer_id = ? AND ip.tenant_id = ?";
    $payParams = [$customer_id, $tenant_id];

    if (!empty($start_date)) {
        $paySql .= " AND ip.paid_at >= ?";
        $payParams[] = $start_date . ' 00:00:00';
    }
    if (!empty($end_date)) {
        $paySql .= " AND ip.paid_at <= ?";
        $payParams[] = $end_date . ' 23:59:59';
    }
    $paySql .= " ORDER BY ip.paid_at ASC, ip.id ASC";

    $pStmt = $pdo->prepare($paySql);
    $pStmt->execute($payParams);
    $payments = $pStmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Build Chronological Ledger
    $ledger = [];
    foreach ($invoices as $inv) {
        $ledger[] = [
            'date'           => $inv['doc_date'],
            'type'           => 'invoice',
            'doc_id'         => $inv['id'],
            'ref_no'         => $inv['invoice_number'] ?: ('INV-' . $inv['id']),
            'description'    => 'Invoice #' . ($inv['invoice_number'] ?: $inv['id']),
            'debit'          => (float)$inv['total_amount'],
            'credit'         => 0.00,
            'status'         => $inv['status'],
            'due_date'       => $inv['due_date']
        ];
    }

    foreach ($payments as $pay) {
        $ledger[] = [
            'date'           => $pay['doc_date'],
            'type'           => 'payment',
            'doc_id'         => $pay['id'],
            'ref_no'         => $pay['receipt_no'] ?: ('RCP-' . $pay['id']),
            'description'    => 'Payment Received: ' . ($pay['mode_of_payment'] ?: 'Cash') . ($pay['transaction_code'] ? ' (' . $pay['transaction_code'] . ')' : '') . ' for Inv #' . $pay['invoice_number'],
            'debit'          => 0.00,
            'credit'         => (float)$pay['amount_paid'],
            'status'         => 'completed',
            'due_date'       => null
        ];
    }

    // Sort ledger by date ASC
    usort($ledger, function($a, $b) {
        return strcmp($a['date'], $b['date']);
    });

    // Compute running balances
    $runningBal = 0.00;
    $totalDebits = 0.00;
    $totalCredits = 0.00;

    foreach ($ledger as &$entry) {
        $totalDebits += $entry['debit'];
        $totalCredits += $entry['credit'];
        $runningBal += ($entry['debit'] - $entry['credit']);
        $entry['running_balance'] = $runningBal;
    }
    unset($entry);

    // Fetch unpaid invoices specifically for reminder selection
    $unpaidStmt = $pdo->prepare("
        SELECT id, invoice_number, total_amount, paid_amount, (total_amount - paid_amount) as balance_due, 
               COALESCE(issue_date, invoice_date, created_at) as issue_date, due_date, status
        FROM invoices
        WHERE customer_id = ? AND tenant_id = ? AND is_deleted = 0 AND status NOT IN ('paid', 'cancelled') AND (total_amount - paid_amount) > 0
        ORDER BY due_date ASC, id ASC
    ");
    $unpaidStmt->execute([$customer_id, $tenant_id]);
    $unpaidInvoices = $unpaidStmt->fetchAll(PDO::FETCH_ASSOC);

    // Total lifetime owing
    $lifetimeStmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_amount - paid_amount), 0) as total_owing,
               COALESCE(SUM(total_amount), 0) as lifetime_invoiced,
               COALESCE(SUM(paid_amount), 0) as lifetime_paid
        FROM invoices 
        WHERE customer_id = ? AND tenant_id = ? AND is_deleted = 0 AND status != 'cancelled'
    ");
    $lifetimeStmt->execute([$customer_id, $tenant_id]);
    $lifetime = $lifetimeStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => [
            'customer' => [
                'id'            => $customer['id'],
                'code'          => $customer['customer_code'] ?? '',
                'name'          => $customerName,
                'email'         => $customer['email'] ?? '',
                'phone'         => $customer['phone'] ?? '',
                'address'       => $customer['address_line1'] ?: ($customer['address'] ?? ''),
                'city'          => $customer['city'] ?? '',
                'country'       => $customer['country'] ?? 'Kenya'
            ],
            'company' => [
                'name'          => $companyName,
                'email'         => $companyEmail,
                'phone'         => $companyPhone,
                'address'       => $companyAddress,
                'tax_pin'       => $comp['tax_pin'] ?? '',
                'logo'          => $comp['logo'] ?? ''
            ],
            'summary' => [
                'total_invoiced' => $totalDebits,
                'total_paid'     => $totalCredits,
                'balance_due'    => max(0, (float)$lifetime['total_owing']),
                'lifetime_invoiced' => (float)$lifetime['lifetime_invoiced'],
                'lifetime_paid'     => (float)$lifetime['lifetime_paid'],
                'currency_code'  => $currInfo['code'],
                'currency_symbol'=> $currInfo['symbol'],
                'as_of_date'     => date('d M Y, h:i A')
            ],
            'ledger' => $ledger,
            'unpaid_invoices' => $unpaidInvoices
        ]
    ]);
    exit;

} catch (Exception $e) {
    error_log("Statement fetch error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to generate statement: ' . $e->getMessage()]);
    exit;
}
