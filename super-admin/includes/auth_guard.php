<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/sms.php';

// Super Admin Access Guard
if (!isSuperAdmin()) {
    echo "<!DOCTYPE html><html><head><title>Access Restricted</title>
    <link rel='stylesheet' href='../assets/css/bootstrap.min.css'>
    </head><body class='bg-light d-flex align-items-center justify-content-center' style='min-height: 100vh;'>
    <div class='card shadow-sm border-0 text-center p-4' style='max-width: 480px;'>
        <div class='mb-3 text-danger'><i style='font-size: 54px;'>&#9888;</i></div>
        <h4 class='fw-bold text-dark mb-2'>Platform Access Restricted</h4>
        <p class='text-muted small mb-4'>You must be signed in as a V-Commerce platform Super Administrator to access this master control center.</p>
        <div><a href='" . url('dashboard') . "' class='btn btn-primary px-4'>Return to Store Dashboard</a></div>
    </div></body></html>";
    exit;
}

global $pdo;
if (!$pdo && function_exists('getPDO')) {
    $pdo = getPDO();
}

/**
 * Platform Master Intelligence Metrics
 */
function getPlatformIntelligence(PDO $pdo): array {
    $data = [];

    // 1. Tenant Overview
    $data['total_tenants'] = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
    $data['active_tenants_status'] = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'active'")->fetchColumn();
    $data['suspended_tenants'] = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'suspended'")->fetchColumn();
    $data['pending_onboarding'] = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE (status = 'pending' OR status = 'pending_verification' OR abandoned_resume_token IS NOT NULL)")->fetchColumn();

    // 2. Behavioral Activity: Active vs Dormant
    // A tenant is considered "Active" if they have an order, invoice, product, or login in the last 14 days
    $activeQuery = "
        SELECT COUNT(DISTINCT t.id) 
        FROM tenants t
        WHERE t.status != 'suspended'
        AND (
            EXISTS (SELECT 1 FROM orders o WHERE o.tenant_id = t.id AND o.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY))
            OR EXISTS (SELECT 1 FROM invoices i WHERE i.tenant_id = t.id AND i.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY))
            OR EXISTS (SELECT 1 FROM products p WHERE p.tenant_id = t.id AND p.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY))
            OR EXISTS (SELECT 1 FROM users u WHERE u.tenant_id = t.id AND u.last_activity >= DATE_SUB(NOW(), INTERVAL 14 DAY))
        )
    ";
    $data['active_tenants'] = (int)$pdo->query($activeQuery)->fetchColumn();
    $data['dormant_tenants'] = max(0, $data['total_tenants'] - $data['active_tenants'] - $data['suspended_tenants']);

    // 3. Platform Gross Merchandise Value (GMV)
    $ordersGMV = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $invoicesGMV = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE is_deleted = 0")->fetchColumn();
    $data['total_gmv'] = $ordersGMV + $invoicesGMV;

    // 4. V-Commerce Direct Platform Revenue
    $smsRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE (order_no LIKE 'SMS_CREDITS_%' OR reference LIKE 'SMS_%') AND status IN ('completed', 'success', 'paid')")->fetchColumn();
    $subRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE (order_no NOT LIKE 'SMS_CREDITS_%' AND reference NOT LIKE 'SMS_%') AND status IN ('completed', 'success', 'paid')")->fetchColumn();
    $data['vcommerce_revenue'] = $smsRevenue + $subRevenue;
    $data['sms_revenue'] = $smsRevenue;
    $data['sub_revenue'] = $subRevenue;

    // 5. Communications & Sender IDs
    $data['total_sms_sent'] = (int)$pdo->query("SELECT COALESCE(SUM(total_sent), 0) FROM sms_credits")->fetchColumn();
    $data['pending_sender_ids'] = (int)$pdo->query("SELECT COUNT(*) FROM sms_sender_ids WHERE status = 'pending'")->fetchColumn();

    // 6. Security & Health Alerts
    $data['locked_users_count'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_locked_until > NOW() OR login_attempts >= 5")->fetchColumn();

    // 7. Feature Usage & Most Performed Actions
    $data['module_counts'] = [
        'invoices'   => (int)$pdo->query("SELECT COUNT(*) FROM invoices WHERE is_deleted = 0")->fetchColumn(),
        'products'   => (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
        'orders'     => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'quotes'     => (int)$pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn(),
        'customers'  => (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn(),
        'sms'        => (int)$pdo->query("SELECT COUNT(*) FROM sms_logs")->fetchColumn(),
        'meetings'   => (int)$pdo->query("SELECT COUNT(*) FROM calendar_events")->fetchColumn(),
        'projects'   => (int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
        'employees'  => (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn(),
        'logins'     => (int)$pdo->query("SELECT COUNT(*) FROM login_logs")->fetchColumn(),
    ];

    return $data;
}
