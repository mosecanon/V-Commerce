<?php
require_once '../../inc/dbconn.php';
require_once '../../inc/cache.php';

if (!isset($_SESSION['tenant_id'])) {
    header('Location: ../../crm-invoices.php');
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);
$id        = (int)($_GET['id'] ?? 0);

require_once __DIR__ . '/../auth/permission_helper.php';
requirePermission('edit_invoices');

if ($id > 0) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ? AND tenant_id = ? FOR UPDATE");
        $stmt->execute([$id, $tenant_id]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($inv) {
            $total = (float)($inv['total_amount'] ?? $inv['total'] ?? 0);
            $currentPaid = (float)($inv['amount_paid'] ?: ($inv['paid_amount'] ?? 0));
            $balToPay = max(0, $total - $currentPaid);
            $inv_no = $inv['invoice_number'] ?? $inv['invoice_no'] ?? ('INV-' . $id);
            $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            // Record in invoice_payments
            $insP = $pdo->prepare("
                INSERT INTO invoice_payments 
                (tenant_id, invoice_id, receipt_no, amount_paid, mode_of_payment, transaction_code, transaction_details, notes, created_by, paid_at)
                VALUES (?, ?, ?, ?, 'Cash', '', 'Direct Mark Paid Full Settlement', 'Settled via Quick Pay', ?, NOW())
            ");
            $insP->execute([$tenant_id, $id, $receiptNo, $balToPay, $user_id]);
            $paymentId = (int)$pdo->lastInsertId();

            // Update invoice
            $upd = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_amount = ?, amount_paid = ?, amount_due = 0, remaining_balance = 0, mode_of_payment = 'Cash', updated_at = NOW() WHERE id = ? AND tenant_id = ?");
            $upd->execute([$total, $total, $id, $tenant_id]);

            // Auto-post to General Ledger
            $catStmt = $pdo->prepare("SELECT id FROM transaction_categories WHERE name = 'Invoice Payments' AND tenant_id = ? LIMIT 1");
            $catStmt->execute([$tenant_id]);
            $cat_id = $catStmt->fetchColumn();
            if (!$cat_id) {
                $insC = $pdo->prepare("INSERT INTO transaction_categories (tenant_id, name, type, description, status) VALUES (?, 'Invoice Payments', 'credit', 'Payments received from client invoices', 'active')");
                $insC->execute([$tenant_id]);
                $cat_id = (int)$pdo->lastInsertId();
            }

            $tx = $pdo->prepare("
                INSERT INTO transactions (tenant_id, category_id, reference_no, description, credit, debit, payment_method, mode_of_payment, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, 0, 'Cash', 'Cash', ?, NOW())
            ");
            $tx->execute([
                $tenant_id,
                $cat_id,
                $receiptNo,
                "Payment Received: {$inv_no} ({$receiptNo})",
                $balToPay,
                $user_id
            ]);

            // Sync customer balance
            if (!empty($inv['customer_id'])) {
                try {
                    $custStmt = $pdo->prepare("
                        UPDATE customers c
                        SET current_balance = (
                            SELECT COALESCE(SUM(total_amount - paid_amount), 0)
                            FROM invoices
                            WHERE customer_id = c.id AND is_deleted = 0 AND status != 'cancelled'
                        ),
                        total_spent = (
                            SELECT COALESCE(SUM(paid_amount), 0)
                            FROM invoices
                            WHERE customer_id = c.id AND is_deleted = 0
                        )
                        WHERE c.id = ? AND c.tenant_id = ?
                    ");
                    $custStmt->execute([$inv['customer_id'], $tenant_id]);
                } catch (Exception $e) {}
            }
        }

        $pdo->commit();

        if (function_exists('cache_forget')) {
            cache_forget("tenant:{$tenant_id}:dashboard_data");
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log("Mark paid error: " . $e->getMessage());
    }
}

if (!empty($_SERVER['HTTP_REFERER'])) {
    header('Location: ' . $_SERVER['HTTP_REFERER']);
} else {
    header('Location: ' . url('crm-invoices/view/' . $id) . '?updated=1');
}
exit;
