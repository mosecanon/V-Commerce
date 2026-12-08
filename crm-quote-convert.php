<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('create_invoices');
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
$id = (int)($_GET['id'] ?? ($_GET['params'][0] ?? 0));

if (!$id) {
    header('Location: ' . url('crm-quotes'));
    exit;
}

// Fetch quotation
$stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ? AND tenant_id = ?");
$stmt->execute([$id, $tenant_id]);
$quote = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quote) {
    header('Location: ' . url('crm-quotes') . '?error=' . urlencode('Quotation not found.'));
    exit;
}

// Fetch quotation items
$iStmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC, id ASC");
$iStmt->execute([$id]);
$items = $iStmt->fetchAll(PDO::FETCH_ASSOC);

try {
    $pdo->beginTransaction();

    $inv_no   = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
    $inv_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+30 days'));

    $subtotal = (float)($quote['subtotal'] ?? $quote['total_amount'] ?? 0);
    $tax_amt  = (float)($quote['tax_amount'] ?? 0);
    $disc_amt = (float)($quote['discount_amount'] ?? $quote['discount'] ?? 0);
    $total    = (float)($quote['total_amount'] ?? max(0, $subtotal + $tax_amt - $disc_amt));
    $template = in_array($quote['template'] ?? '', ['modern','premium','minimal','corporate','creative','african']) ? $quote['template'] : 'modern';

    $cName    = $quote['client_name'] ?: ($quote['customer_name'] ?? 'Valued Customer');
    $cEmail   = $quote['client_email'] ?: ($quote['customer_email'] ?? '');
    $cPhone   = $quote['client_phone'] ?: ($quote['customer_phone'] ?? '');
    $cAddress = $quote['client_address'] ?: ($quote['customer_address'] ?? '');

    $notes = $quote['notes'] ?? '';
    if (!empty($quote['quotation_number'])) {
        $notes = "Converted from Quotation #" . $quote['quotation_number'] . (!empty($notes) ? "\n\n" . $notes : "");
    }

    $insStmt = $pdo->prepare("
        INSERT INTO invoices (
            tenant_id, customer_id, customer_name, client_name, client_email, client_phone, client_address,
            invoice_number, invoice_date, issue_date, due_date, template, currency_symbol,
            subtotal, sub_total, tax_amount, discount, discount_amount, total_amount,
            amount_paid, paid_amount, amount_due, remaining_balance, status,
            notes, note, payment_instructions, created_by, created_at
        ) VALUES (
            ?,?,?,?,?,?,?,
            ?,?,?,?,?,?,
            ?,?,?,?,?,?,
            0,0,?,?,?,
            ?,?,?,?,NOW()
        )
    ");
    $insStmt->execute([
        $tenant_id,
        $quote['customer_id'] ?: null,
        $cName,
        $cName,
        $cEmail,
        $cPhone,
        $cAddress,
        $inv_no,
        $inv_date,
        $inv_date,
        $due_date,
        $template,
        $quote['currency_symbol'] ?? '',
        $subtotal,
        $subtotal,
        $tax_amt,
        $disc_amt,
        $disc_amt,
        $total,
        $total,
        $total,
        'sent',
        $notes,
        $notes,
        $quote['payment_instructions'] ?? '',
        $user_id
    ]);
    $invoice_id = (int)$pdo->lastInsertId();

    // Insert line items
    if (!empty($items)) {
        $insItem = $pdo->prepare("
            INSERT INTO invoice_items (
                invoice_id, item_name, description, item_description, item_details,
                quantity, qty, unit_price, price, tax_rate, total, amount, sort_order, created_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ");

        foreach ($items as $idx => $it) {
            $desc = $it['item_description'] ?: ($it['description'] ?: ('Quoted Item #' . ($idx + 1)));
            $dtls = $it['item_details'] ?? '';
            $qty  = (float)($it['quantity'] ?: 1);
            $price = (float)($it['unit_price'] ?: 0);
            $taxRate = (float)($it['tax_rate'] ?: 0);
            $lineTotal = (float)($it['line_total'] ?: ($it['amount'] ?: ($qty * $price)));

            $insItem->execute([
                $invoice_id,
                $desc,
                $desc,
                $desc,
                $dtls,
                $qty,
                $qty,
                $price,
                $price,
                $taxRate,
                $lineTotal,
                $lineTotal,
                $idx
            ]);
        }
    }

    // Mark quotation status as accepted
    $updQuote = $pdo->prepare("UPDATE quotations SET status = 'accepted', updated_at = NOW() WHERE id = ? AND tenant_id = ?");
    $updQuote->execute([$id, $tenant_id]);

    $pdo->commit();

    // Invalidate Redis dashboard cache
    if (function_exists('cache_forget')) {
        cache_forget("tenant:{$tenant_id}:dashboard_data");
    }

    header('Location: ' . url('crm-invoices/view/' . $invoice_id) . '?converted=1');
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: ' . url('crm-quotes/view/' . $id) . '?error=' . urlencode('Conversion failed: ' . $e->getMessage()));
    exit;
}
