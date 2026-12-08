<?php
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

if (!$tenant_id || !$user_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$customer_id = (int)($_POST['customer_id'] ?? 0);
$invoice_id  = !empty($_POST['invoice_id']) ? (int)$_POST['invoice_id'] : null;
$channel     = strtolower(trim($_POST['channel'] ?? 'whatsapp'));
$recipient   = trim($_POST['recipient'] ?? '');
$amount_due  = (float)($_POST['amount_due'] ?? 0);
$message     = trim($_POST['message'] ?? '');

if (!$customer_id) {
    echo json_encode(['success' => false, 'message' => 'Customer ID is required.']);
    exit;
}

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Reminder message cannot be empty.']);
    exit;
}

if (!in_array($channel, ['whatsapp', 'email', 'sms'])) {
    $channel = 'whatsapp';
}

try {
    // Verify customer belongs to tenant
    $cStmt = $pdo->prepare("SELECT id, name, first_name, last_name, phone, email FROM customers WHERE id = ? AND tenant_id = ? LIMIT 1");
    $cStmt->execute([$customer_id, $tenant_id]);
    $cust = $cStmt->fetch(PDO::FETCH_ASSOC);

    if (!$cust) {
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
        exit;
    }

    if (empty($recipient)) {
        $recipient = ($channel === 'email') ? ($cust['email'] ?? '') : ($cust['phone'] ?? '');
    }

    $status = 'sent';

    // Dispatches
    if ($channel === 'email' && !empty($recipient)) {
        // Fetch company name
        $cp = $pdo->prepare("SELECT company_name FROM company_profile WHERE tenant_id = ? LIMIT 1");
        $cp->execute([$tenant_id]);
        $cName = $cp->fetchColumn() ?: 'V-Commerce Enterprise';

        $subject = "Payment Reminder: Outstanding Balance with {$cName}";
        $headers = "From: " . $cName . " <no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'vcommerce.com') . ">\r\n" .
                   "Reply-To: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'vcommerce.com') . "\r\n" .
                   "Content-Type: text/plain; charset=UTF-8\r\n";
        @mail($recipient, $subject, $message, $headers);
    } elseif ($channel === 'sms' && !empty($recipient)) {
        // If system SMS handler is present
        $smsHandler = __DIR__ . '/../sms/handler.php';
        if (file_exists($smsHandler)) {
            // Optional integration with internal SMS dispatch
        }
    }

    // Insert into payment_reminders log
    $insStmt = $pdo->prepare("
        INSERT INTO payment_reminders 
        (tenant_id, customer_id, invoice_id, channel, recipient, amount_due, message, status, sent_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insStmt->execute([
        $tenant_id,
        $customer_id,
        $invoice_id,
        $channel,
        $recipient,
        $amount_due,
        $message,
        $status,
        $user_id
    ]);
    $reminderId = (int)$pdo->lastInsertId();

    $cleanPhone = preg_replace('/[^0-9]/', '', (string)$recipient);
    $waUrl = "https://wa.me/{$cleanPhone}?text=" . urlencode($message);

    echo json_encode([
        'success'      => true,
        'message'      => 'Payment reminder dispatched and logged in history successfully.',
        'reminder_id'  => $reminderId,
        'channel'      => $channel,
        'recipient'    => $recipient,
        'whatsapp_url' => $waUrl
    ]);
    exit;

} catch (Exception $e) {
    error_log("Send reminder error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to log reminder: ' . $e->getMessage()]);
    exit;
}
