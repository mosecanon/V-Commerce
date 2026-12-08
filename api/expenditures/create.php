<?php
require_once '../../inc/dbconn.php';
require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('create_expenditures');

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
       || !empty($_POST['ajax']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
    header('Location: ' . url('expenditures'));
    exit;
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? ($_POST['tenant_id'] ?? 0));
$user_id   = (int)($_SESSION['uid'] ?? ($_POST['created_by'] ?? 0));

if ($tenant_id <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid tenant session.']);
        exit;
    }
    header('Location: ' . url('expenditures') . '?error=Invalid+tenant+session');
    exit;
}

$title = trim($_POST['title'] ?? '');
$amount = (float)($_POST['amount'] ?? 0);
if ($title === '' || $amount <= 0) {
    $msg = 'Please provide a valid Title and Amount greater than zero.';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
    header('Location: ' . url('expenditures') . '?error=' . urlencode($msg));
    exit;
}

// Check expense entitlement limit (Free: 30 / month)
if (class_exists('EntitlementService')) {
    $expCheck = EntitlementService::canCreateExpense($tenant_id);
    if (!$expCheck['allowed']) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $expCheck['message'], 'upgrade' => true]);
            exit;
        }
        header('Location: ' . url('expenditures') . '?error=' . urlencode($expCheck['message']) . '&upgrade=1&feature=expenses');
        exit;
    }
}

try {
    $stmt = $pdo->prepare("INSERT INTO expenditures (tenant_id, title, category, amount, payment_method, expense_date, notes, created_by) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $tenant_id,
        $title,
        $_POST['category'] ?? 'Other',
        $amount,
        $_POST['payment_method'] ?? 'Cash',
        !empty($_POST['expense_date']) ? $_POST['expense_date'] : date('Y-m-d'),
        $_POST['notes'] ?? '',
        $user_id,
    ]);
    
    // Post to ledger
    try {
        $catRow = $pdo->prepare("SELECT id FROM transaction_categories WHERE name='Expenses' AND tenant_id = ? LIMIT 1");
        $catRow->execute([$tenant_id]);
        $cat_id = $catRow->fetchColumn() ?: null;
        $pdo->prepare("INSERT INTO transactions (tenant_id, category_id, reference_no, description, credit, debit, payment_method, created_by) VALUES (?,?,?,?,0,?,?,?)")
            ->execute([$tenant_id, $cat_id, 'EXP-'.strtoupper(uniqid()), 'Expenditure: '.$title, $amount, $_POST['payment_method']??'Cash', $user_id]);
    } catch(Exception $le) {}

    if (class_exists('EntitlementService')) {
        EntitlementService::incrementUsage($tenant_id, 'expenses', 1);
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Expenditure recorded successfully!']);
        exit;
    }

    header('Location: ' . url('expenditures') . '?created=1');
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . url('expenditures') . '?error=' . urlencode($e->getMessage()));
}
exit;
