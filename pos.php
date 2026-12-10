<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
if (!hasPermission('create_sales') && !hasPermission('all_sales')) {
    requirePermission('create_sales');
}
global $pdo;

$tenant_id   = (int)($_SESSION['tenant_id'] ?? 0);
$user_id     = (int)($_SESSION['uid'] ?? 0);
$location_id = (int)($_SESSION['location_id'] ?? 0);

// Load current branch + user for display
$branch = null;
$user   = null;
if ($location_id) {
    $s = $pdo->prepare("SELECT id, name, type FROM locations WHERE id = ? AND tenant_id = ? LIMIT 1");
    $s->execute([$location_id, $tenant_id]);
    $branch = $s->fetch(PDO::FETCH_ASSOC);
}
if ($user_id) {
    $s = $pdo->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
    $s->execute([$user_id]);
    $user = $s->fetch(PDO::FETCH_ASSOC);
}
$branchName = $branch['name'] ?? 'Main Branch';
$userName   = $user['name']   ?? 'User';

// M-Pesa STK Push connection state (same gate as api/payments/initiate-stk.php)
$mpesaStkConnected = false;
try {
    $mpStmt = $pdo->prepare("SELECT mpesa_enabled, mpesa_tested FROM tenants WHERE id = ? LIMIT 1");
    $mpStmt->execute([$tenant_id]);
    $mpRow = $mpStmt->fetch(PDO::FETCH_ASSOC);
    $mpesaStkConnected = !empty($mpRow['mpesa_enabled']) && !empty($mpRow['mpesa_tested']);
} catch (Throwable $e) { $mpesaStkConnected = false; }

// ---- Prefill dashboard with today's cashier totals (server-side, no flash) ----
$todayStart = date('Y-m-d 00:00:00');
$todayEnd   = date('Y-m-d 23:59:59');

$dashCash = $dashMpesa = $dashTotal = $dashCashHand = 0.0;

try {
    $q = $pdo->prepare("
        SELECT 
            p.method,
            SUM(p.amount) AS total_amount
        FROM payments p
        INNER JOIN orders o ON o.order_no = p.order_no AND o.tenant_id = p.tenant_id
        WHERE 
            p.tenant_id = :tid
            AND COALESCE(p.processed_by, o.created_by) = :uid
            AND p.created_at BETWEEN :start AND :end
            AND p.payment_status = 'success'
            AND p.is_refund = 0
        GROUP BY p.method
    ");
    $q->execute([
        ':tid'   => $tenant_id,
        ':uid'   => $user_id,
        ':start' => $todayStart,
        ':end'   => $todayEnd,
    ]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $m = strtolower(trim($r['method']));
        $v = (float)$r['total_amount'];
        if ($m === 'cash')  $dashCash  += $v;
        if ($m === 'mpesa') $dashMpesa += $v;
        $dashTotal += $v;
    }

    // Refunds + expenses subtraction
    $refundQ = $pdo->prepare("
        SELECT COALESCE(SUM(refund_amount), 0)
        FROM refunds
        WHERE tenant_id = :tid
          AND COALESCE(processed_by, :uid) = :uid
          AND created_at BETWEEN :start AND :end
          AND status = 'completed'
    ");
    $refundQ->execute([
        ':tid'   => $tenant_id,
        ':uid'   => $user_id,
        ':start' => $todayStart,
        ':end'   => $todayEnd,
    ]);
    $refunds = (float)$refundQ->fetchColumn();
    $dashCashHand = $dashCash - $refunds;
} catch (PDOException $e) {
    // Silent — dashboard will fetch live
}

$currInfo = get_tenant_currency();
$currencyCode = $currInfo['code'] ?? 'KES';
$currencySymbol = $currInfo['symbol'] ?? 'KSh';

$fmtPrefill = function($n) use ($currencySymbol) {
    return $currencySymbol . ' ' . number_format((float)$n, 2, '.', ',');
};

// Load categories (Cached in Redis)
$categories = [];
if ($tenant_id) {
    if (function_exists('cache_remember')) {
        $cat_ver = function_exists('cache_get_version') ? cache_get_version('categories', $tenant_id) : 1;
        $categories = cache_remember("tenant:{$tenant_id}:v{$cat_ver}:pos_categories", 600, function() use ($pdo, $tenant_id) {
            $s = $pdo->prepare("SELECT id, name FROM categories WHERE tenant_id = ? AND status = 1 ORDER BY name ASC");
            $s->execute([$tenant_id]);
            return $s->fetchAll(PDO::FETCH_ASSOC);
        });
    } else {
        $s = $pdo->prepare("SELECT id, name FROM categories WHERE tenant_id = ? AND status = 1 ORDER BY name ASC");
        $s->execute([$tenant_id]);
        $categories = $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>POS — <?= htmlspecialchars($branchName) ?></title>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
<link rel="dns-prefetch" href="https://fonts.googleapis.com">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.47.0/tabler-icons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    :root{
        --brand:#176FB8;
        --brand-dark:#0F5A96;
        --brand-soft:#E8F4FD;
        --brand-ghost:rgba(23,111,184,0.08);
        --bg:#F4F6FA;
        --surface:#FFFFFF;
        --text:#0F172A;
        --text-2:#475569;
        --muted:#94A3B8;
        --border:#E2E8F0;
        --border-2:#F1F5F9;
        --success:#10B981;
        --success-soft:#ECFDF5;
        --danger:#EF4444;
        --danger-soft:#FEF2F2;
        --warning:#F59E0B;
        --warning-soft:#FFFBEB;
        --info:#0EA5E9;
        --info-soft:#F0F9FF;
        --r-sm:8px; --r-md:12px; --r-lg:16px; --r-xl:20px;
        --shadow-sm:0 1px 2px rgba(15,23,42,0.04);
        --shadow-md:0 4px 12px rgba(15,23,42,0.06);
        --shadow-lg:0 12px 32px rgba(15,23,42,0.08);
        --shadow-xl:0 24px 60px rgba(15,23,42,0.12);
        --t:all .2s cubic-bezier(0.4,0,0.2,1);
    }
    *{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;box-sizing:border-box}
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-size:14px;line-height:1.5;overflow:hidden}

    /* ============ LAYOUT ============ */
    .pos-shell{height:100vh;display:flex;flex-direction:column}
    .pos-topbar{
        height:60px;background:var(--surface);border-bottom:1px solid var(--border);
        display:flex;align-items:center;justify-content:space-between;
        padding:0 20px;flex-shrink:0;box-shadow:var(--shadow-sm);z-index:10;
    }
    .brand{display:flex;align-items:center;gap:12px}
    .brand-mark{
        width:38px;height:38px;border-radius:10px;
        background:linear-gradient(135deg,var(--brand),var(--brand-dark));
        display:flex;align-items:center;justify-content:center;color:#fff;
        font-size:20px;box-shadow:0 4px 12px rgba(23,111,184,0.25);
    }
    .brand-text{display:flex;flex-direction:column;line-height:1.15}
    .brand-text strong{font-size:15px;font-weight:800;color:var(--text);letter-spacing:-0.01em}
    .brand-text span{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.05em}

    .branch-pill{
        display:flex;align-items:center;gap:8px;padding:8px 14px;background:var(--brand-soft);
        color:var(--brand);border-radius:100px;font-size:12px;font-weight:700;
        border:1px solid rgba(23,111,184,0.15);
    }
    .branch-pill i{font-size:15px}

    .top-actions{display:flex;align-items:center;gap:10px}
    .top-icon-btn{
        width:38px;height:38px;border-radius:10px;border:1px solid var(--border);
        background:var(--surface);display:flex;align-items:center;justify-content:center;
        color:var(--text-2);text-decoration:none;transition:var(--t);font-size:18px;cursor:pointer;
    }
    .top-icon-btn:hover{background:var(--brand);color:#fff;border-color:var(--brand);transform:translateY(-1px)}
    .cashier{
        display:flex;align-items:center;gap:10px;padding:6px 12px 6px 6px;
        background:var(--bg);border-radius:100px;font-size:13px;
    }
    .cashier .avatar{
        width:30px;height:30px;border-radius:50%;
        background:linear-gradient(135deg,var(--brand),var(--brand-dark));
        color:#fff;display:flex;align-items:center;justify-content:center;
        font-weight:700;font-size:12px;text-transform:uppercase;
    }
    .cashier .name{font-weight:700;color:var(--text)}

    /* ============ MAIN GRID ============ */
    .pos-body{
        flex:1;display:grid;grid-template-columns:1fr 420px;
        gap:16px;padding:16px;overflow:hidden;min-height:0;
    }

    /* ---- LEFT: catalogue ---- */
    .catalogue{display:flex;flex-direction:column;gap:14px;min-height:0;min-width:0}

    .toolbar{
        background:var(--surface);border-radius:var(--r-lg);padding:14px;
        display:flex;flex-direction:column;gap:12px;box-shadow:var(--shadow-sm);
        border:1px solid var(--border);
    }
    .search-row{display:flex;gap:10px;align-items:center}
    .search-box{flex:1;position:relative}
    .search-box i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:18px;pointer-events:none}
    .search-box input{
        width:100%;height:44px;padding:0 16px 0 42px;border-radius:var(--r-md);
        border:1px solid var(--border);background:var(--bg);font-size:14px;font-weight:500;
        transition:var(--t);color:var(--text);
    }
    .search-box input:focus{outline:none;background:#fff;border-color:var(--brand);box-shadow:0 0 0 4px var(--brand-ghost)}
    .search-box input::placeholder{color:var(--muted)}

    .scan-btn{
        height:44px;padding:0 16px;border-radius:var(--r-md);border:1px solid var(--border);
        background:var(--surface);color:var(--text-2);font-weight:600;font-size:13px;
        display:flex;align-items:center;gap:8px;cursor:pointer;transition:var(--t);
        white-space:nowrap;
    }
    .scan-btn:hover{background:var(--brand);color:#fff;border-color:var(--brand)}
    .scan-btn i{font-size:16px}

    .cat-strip{display:flex;gap:8px;overflow-x:auto;padding-bottom:2px;scrollbar-width:thin}
    .cat-strip::-webkit-scrollbar{height:4px}
    .cat-strip::-webkit-scrollbar-thumb{background:var(--border);border-radius:100px}
    .cat-chip{
        display:inline-flex;align-items:center;gap:6px;padding:8px 14px;
        background:var(--bg);border:1px solid var(--border);border-radius:100px;
        font-size:12.5px;font-weight:600;color:var(--text-2);cursor:pointer;
        white-space:nowrap;transition:var(--t);flex-shrink:0;
    }
    .cat-chip:hover{background:#fff;border-color:var(--brand-soft);color:var(--brand)}
    .cat-chip.active{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 2px 8px rgba(23,111,184,0.25)}
    .cat-chip i{font-size:14px}

    /* ---- Product grid ---- */
    .grid-wrap{
        flex:1;overflow-y:auto;overflow-x:hidden;min-height:0;
        padding-right:4px;margin-right:-4px;
    }
    .grid-wrap::-webkit-scrollbar{width:8px}
    .grid-wrap::-webkit-scrollbar-track{background:transparent}
    .grid-wrap::-webkit-scrollbar-thumb{background:var(--border);border-radius:100px}
    .grid-wrap::-webkit-scrollbar-thumb:hover{background:var(--muted)}

    /* ============ PRODUCT LIST (no images) ============ */
    .product-list{
        display:flex;flex-direction:column;gap:8px;
    }
    .product-row{
        display:grid;
        grid-template-columns:1fr auto auto auto;
        align-items:center;
        gap:14px;
        padding:12px 14px;
        background:var(--surface);
        border:1px solid var(--border);
        border-radius:var(--r-md);
        cursor:pointer;
        transition:var(--t);
        position:relative;
    }
    .product-row:hover{
        border-color:var(--brand);
        box-shadow:0 4px 14px rgba(23,111,184,0.10);
        transform:translateX(2px);
    }
    .product-row:active{transform:translateX(1px) scale(0.998)}
    .product-row.is-out{opacity:0.5;cursor:not-allowed}
    .product-row.is-out:hover{transform:none;box-shadow:none;border-color:var(--border)}

    .pr-main{min-width:0;display:flex;flex-direction:column;gap:2px}
    .pr-name{
        font-size:13.5px;font-weight:700;color:var(--text);line-height:1.3;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
    }
    .pr-sub{
        font-size:11px;font-weight:600;color:var(--muted);
        display:flex;align-items:center;gap:8px;flex-wrap:wrap;
    }
    .pr-sku{
        font-family:monospace;background:var(--bg);padding:1px 6px;border-radius:4px;
        color:var(--text-2);font-size:10.5px;
    }
    .pr-branch{
        background:var(--brand-soft);color:var(--brand);
        padding:1px 7px;border-radius:4px;font-size:10px;font-weight:800;
        text-transform:uppercase;letter-spacing:0.03em;
    }

    .pr-stock{
        font-size:11.5px;font-weight:700;color:var(--text-2);
        background:var(--bg);padding:5px 10px;border-radius:100px;
        white-space:nowrap;text-align:center;min-width:66px;
    }
    .pr-stock.low{background:var(--warning-soft);color:#92400E}
    .pr-stock.out{background:var(--danger-soft);color:#991B1B}

    .pr-price{
        font-size:14.5px;font-weight:800;color:var(--text);
        letter-spacing:-0.01em;text-align:right;white-space:nowrap;min-width:110px;
    }
    .pr-price span{font-size:10px;font-weight:600;color:var(--muted);margin-right:3px}

    .pr-add{
        width:32px;height:32px;border-radius:9px;border:1px solid var(--border);
        background:var(--surface);color:var(--text-2);
        display:flex;align-items:center;justify-content:center;
        font-size:16px;transition:var(--t);flex-shrink:0;
    }
    .product-row:hover .pr-add{
        background:var(--brand);border-color:var(--brand);color:#fff;
    }

    @media(max-width:576px){
        .product-row{grid-template-columns:1fr auto;grid-template-areas:"main price" "stock add";gap:8px}
        .pr-main{grid-area:main}
        .pr-price{grid-area:price;text-align:right}
        .pr-stock{grid-area:stock;justify-self:start}
        .pr-add{grid-area:add;justify-self:end}
    }

    /* ---- Empty / loading states ---- */
    .grid-empty{
        padding:60px 20px;text-align:center;color:var(--muted);grid-column:1/-1;
    }
    .grid-empty i{font-size:56px;opacity:0.4;display:block;margin-bottom:12px}
    .grid-empty h6{font-weight:700;color:var(--text-2);margin-bottom:4px}

    /* ---- RIGHT: order panel ---- */
    .cart{
        background:var(--surface);border-radius:var(--r-lg);border:1px solid var(--border);
        display:flex;flex-direction:column;min-height:0;box-shadow:var(--shadow-sm);overflow:hidden;
    }
    .cart-header{
        padding:16px 18px;border-bottom:1px solid var(--border-2);
        display:flex;align-items:center;justify-content:space-between;flex-shrink:0;
    }
    .cart-title{display:flex;align-items:center;gap:10px;font-size:15px;font-weight:800;color:var(--text)}
    .cart-title i{font-size:20px;color:var(--brand)}
    .cart-ref{
        font-size:11px;font-weight:700;padding:4px 10px;background:var(--brand-soft);
        color:var(--brand);border-radius:100px;letter-spacing:0.03em;
    }
    .cart-clear{
        width:32px;height:32px;border-radius:8px;border:none;background:transparent;
        color:var(--muted);cursor:pointer;display:flex;align-items:center;justify-content:center;
        transition:var(--t);font-size:18px;
    }
    .cart-clear:hover{background:var(--danger-soft);color:var(--danger)}

    .cart-body{flex:1;overflow-y:auto;padding:16px 18px;min-height:0}
    .cart-body::-webkit-scrollbar{width:6px}
    .cart-body::-webkit-scrollbar-thumb{background:var(--border);border-radius:100px}

    .customer-row{display:flex;gap:8px;margin-bottom:16px}
    .customer-row select{
        flex:1;height:44px;border-radius:var(--r-md);border:1px solid var(--border);
        background:var(--bg);padding:0 14px;font-size:13.5px;font-weight:600;color:var(--text);
        transition:var(--t);cursor:pointer;
    }
    .customer-row select:focus{outline:none;background:#fff;border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-ghost)}
    .customer-btn{
        width:44px;height:44px;border-radius:var(--r-md);border:1px solid var(--border);
        background:var(--bg);display:flex;align-items:center;justify-content:center;
        color:var(--text-2);cursor:pointer;transition:var(--t);font-size:17px;
    }
    .customer-btn:hover{background:var(--brand);color:#fff;border-color:var(--brand)}

    .items-list{display:flex;flex-direction:column;gap:8px;margin-bottom:16px}
    .cart-item{
        display:grid;grid-template-columns:1fr auto;gap:8px;padding:12px;
        background:var(--bg);border-radius:var(--r-md);border:1px solid transparent;
        transition:var(--t);
    }
    .cart-item:hover{background:#fff;border-color:var(--border)}
    .cart-item .item-top{display:flex;flex-direction:column;gap:2px;grid-column:1/-1}
    .cart-item .item-name{font-size:13px;font-weight:700;color:var(--text);line-height:1.3}
    .cart-item .item-meta{font-size:11px;color:var(--muted);font-weight:600}
    .cart-item .item-controls{display:flex;align-items:center;gap:8px}
    .qty-stepper{
        display:inline-flex;align-items:center;background:#fff;border:1px solid var(--border);
        border-radius:8px;overflow:hidden;
    }
    .qty-stepper button{
        width:28px;height:28px;border:none;background:transparent;color:var(--text-2);
        cursor:pointer;font-size:12px;transition:var(--t);
        display:flex;align-items:center;justify-content:center;
    }
    .qty-stepper button:hover{background:var(--brand-soft);color:var(--brand)}
    .qty-stepper input{
        width:36px;border:none;background:transparent;text-align:center;
        font-size:13px;font-weight:800;color:var(--text);
    }
    .qty-stepper input:focus{outline:none}
    .cart-item .item-line-total{font-size:14px;font-weight:800;color:var(--text);text-align:right}
    .cart-item .item-del{
        width:24px;height:24px;border:none;background:transparent;color:var(--muted);
        cursor:pointer;border-radius:6px;transition:var(--t);font-size:13px;
        display:flex;align-items:center;justify-content:center;
    }
    .cart-item .item-del:hover{background:var(--danger-soft);color:var(--danger)}

    .empty-cart{
        padding:48px 16px;text-align:center;color:var(--muted);
    }
    .empty-cart i{font-size:52px;opacity:0.35;display:block;margin-bottom:12px}
    .empty-cart p{font-weight:600;font-size:13px;margin:0}

    /* ---- Totals ---- */
    .totals{
        background:var(--bg);border-radius:var(--r-md);padding:14px 16px;
        border:1px solid var(--border-2);margin-bottom:14px;
    }
    .total-row{display:flex;justify-content:space-between;align-items:center;padding:5px 0;font-size:13px}
    .total-row .lbl{color:var(--text-2);font-weight:600}
    .total-row .val{font-weight:700;color:var(--text)}
    .total-row.discount .val{color:var(--danger)}
    .total-divider{height:1px;background:var(--border);margin:8px 0}
    .total-row.grand .lbl{font-size:15px;font-weight:800;color:var(--text)}
    .total-row.grand .val{font-size:20px;font-weight:900;color:var(--brand);letter-spacing:-0.02em}

    /* ---- Complete sale ---- */
    .checkout-btn{
        width:100%;padding:16px;border:none;border-radius:var(--r-md);
        background:linear-gradient(135deg,var(--brand),var(--brand-dark));
        color:#fff;font-size:15px;font-weight:800;letter-spacing:0.02em;
        cursor:pointer;transition:var(--t);
        display:flex;align-items:center;justify-content:center;gap:10px;
        box-shadow:0 6px 20px rgba(23,111,184,0.28);
    }
    .checkout-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 10px 28px rgba(23,111,184,0.35)}
    .checkout-btn:active:not(:disabled){transform:translateY(0)}
    .checkout-btn:disabled{opacity:0.5;cursor:not-allowed;box-shadow:none}
    .checkout-btn i{font-size:20px}

    .cart-foot{padding:14px 18px 18px;border-top:1px solid var(--border-2);flex-shrink:0}

    /* ---- Dashboard strip ---- */
    .dash-strip{
        background:var(--surface);border-radius:var(--r-lg);border:1px solid var(--border);
        padding:12px 16px;display:grid;grid-template-columns:repeat(4,1fr);gap:10px;
        box-shadow:var(--shadow-sm);
    }
    .dash-stat{display:flex;align-items:center;gap:10px;padding:6px 8px;border-radius:8px;transition:var(--t)}
    .dash-stat:hover{background:var(--bg)}
    .dash-ico{
        width:34px;height:34px;border-radius:9px;flex-shrink:0;
        display:flex;align-items:center;justify-content:center;font-size:16px;
    }
    .dash-ico.cash{background:var(--success-soft);color:var(--success)}
    .dash-ico.mpesa{background:var(--info-soft);color:var(--info)}
    .dash-ico.total{background:var(--brand-ghost);color:var(--brand)}
    .dash-ico.wallet{background:var(--warning-soft);color:var(--warning)}
    .dash-info{min-width:0}
    .dash-info .lbl{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em}
    .dash-info .val{font-size:14px;font-weight:800;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    /* ---- Scanner flash ---- */
    .scan-flash{
        position:fixed;inset:0;background:rgba(23,111,184,0.15);pointer-events:none;
        opacity:0;transition:opacity .2s ease;z-index:9998;
    }
    .scan-flash.on{opacity:1}

    /* ---- Responsive ---- */
    @media(max-width:1200px){
        .pos-body{grid-template-columns:1fr 380px}
        .product-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px}
    }
    @media(max-width:991px){
        body{overflow:auto}
        .pos-shell{height:auto;min-height:100vh}
        .pos-body{grid-template-columns:1fr;padding:12px;gap:12px}
        .cart{max-height:none}
        .grid-wrap{max-height:60vh}
        .dash-strip{grid-template-columns:repeat(2,1fr)}
    }
    @media(max-width:576px){
        .product-grid{grid-template-columns:repeat(2,1fr);gap:10px}
        .product-thumb{aspect-ratio:4/3}
        .brand-text span{display:none}
        .branch-pill span.label{display:none}
        .cashier .name{display:none}
    }

    /* ---------- Animations ---------- */
    @keyframes cardIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .product-card{animation:cardIn .3s ease both}
    .product-card:nth-child(1){animation-delay:.02s}
    .product-card:nth-child(2){animation-delay:.04s}
    .product-card:nth-child(3){animation-delay:.06s}
    .product-card:nth-child(4){animation-delay:.08s}
    .product-card:nth-child(5){animation-delay:.10s}
    .product-card:nth-child(6){animation-delay:.12s}
    .product-card:nth-child(7){animation-delay:.14s}
    .product-card:nth-child(8){animation-delay:.16s}
</style>
</head>
<body>

<div class="scan-flash" id="scanFlash"></div>

<div class="pos-shell">

    <!-- ================= TOP BAR ================= -->
    <header class="pos-topbar">
        <div class="d-flex align-items-center gap-3">
            <a href="<?= url('dashboard') ?>" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2 rounded-pill px-3 py-1-5 fw-semibold text-decoration-none" title="Back to Main System">
                <i class="ti ti-arrow-left fs-16"></i>
                <span class="d-none d-sm-inline">Back to System</span>
            </a>
            <div class="brand">
                <div class="brand-mark"><i class="ti ti-shopping-cart"></i></div>
                <div class="brand-text">
                    <strong>Point of Sale</strong>
                    <span>Terminal</span>
                </div>
            </div>
        </div>

        <div class="branch-pill d-none d-md-flex">
            <i class="ti ti-building-store"></i>
            <span class="label">Branch:</span>
            <strong><?= htmlspecialchars($branchName) ?></strong>
        </div>

        <div class="top-actions">
            <?php if (hasPermission('create_products') || hasPermission('all_products')): ?>
            <a href="<?= url('add-product') ?>" class="btn btn-primary btn-sm d-flex align-items-center gap-1 rounded-pill px-3 py-1-5 fw-bold text-white text-decoration-none shadow-sm" title="Create / Add Product">
                <i class="ti ti-plus fs-16"></i>
                <span class="d-none d-sm-inline">Create Product</span>
            </a>
            <?php endif; ?>
            <a href="javascript:void(0);" class="top-icon-btn" id="openBarcodeBtn" title="Scan barcode">
                <i class="ti ti-scan"></i>
            </a>
            <a href="<?= url('manage-stocks') ?>" class="top-icon-btn" title="Manage stock">
                <i class="ti ti-package"></i>
            </a>
            <div class="cashier">
                <div class="avatar"><?= htmlspecialchars(substr($userName,0,1)) ?></div>
                <span class="name"><?= htmlspecialchars($userName) ?></span>
            </div>
        </div>
    </header>

    <!-- ================= MAIN ================= -->
    <div class="pos-body">

        <!-- ========== LEFT: CATALOGUE ========== -->
        <section class="catalogue">
            <div class="toolbar">
                <div class="search-row">
                    <div class="search-box">
                        <i class="ti ti-search"></i>
                        <input type="text" id="searchInput" placeholder="Search products by name, SKU or barcode…" autocomplete="off">
                    </div>
                    <button class="scan-btn" id="scanBtn">
                        <i class="ti ti-scan"></i> Scan
                    </button>
                    <?php if (hasPermission('create_products') || hasPermission('all_products')): ?>
                    <a href="<?= url('add-product') ?>" class="scan-btn text-decoration-none text-primary fw-bold" title="Add a Product">
                        <i class="ti ti-plus"></i> <span class="d-none d-md-inline">Add Product</span>
                    </a>
                    <?php endif; ?>
                </div>
                <div class="cat-strip" id="catStrip">
                    <button class="cat-chip active" data-id="all">
                        <i class="ti ti-layout-grid"></i> All Products
                    </button>
                    <?php foreach ($categories as $c): ?>
                        <button class="cat-chip" data-id="<?= (int)$c['id'] ?>">
                            <i class="ti ti-tag"></i> <?= htmlspecialchars($c['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid-wrap">
                <div class="product-list" id="productGrid">
                    <div class="grid-empty">
                        <div class="spinner-border text-primary"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== RIGHT: CART ========== -->
        <aside class="cart">
            <div class="cart-header">
                <div class="cart-title">
                    <i class="ti ti-receipt-2"></i>
                    Current Order
                    <span class="cart-ref" id="orderRef">ORD-NEW</span>
                </div>
                <button class="cart-clear" id="clearCartBtn" title="Clear order">
                    <i class="ti ti-trash-x"></i>
                </button>
            </div>

            <div class="cart-body">
                <div class="customer-row">
                    <select id="customerSelect">
                        <option value="">Walk-in Customer</option>
                    </select>
                    <button class="customer-btn" data-bs-toggle="modal" data-bs-target="#newCustomerModal" title="Add customer">
                        <i class="ti ti-user-plus"></i>
                    </button>
                </div>

                <div class="items-list" id="cartItems">
                    <div class="empty-cart">
                        <i class="ti ti-shopping-cart-off"></i>
                        <p>No items yet</p>
                    </div>
                </div>

                <div class="totals">
                    <div class="total-row"><span class="lbl">Subtotal</span><span class="val" id="tSubtotal"><?= htmlspecialchars($currencySymbol) ?> 0.00</span></div>
                    <div class="total-row"><span class="lbl">Tax</span><span class="val" id="tTax"><?= htmlspecialchars($currencySymbol) ?> 0.00</span></div>
                    <div class="total-row discount"><span class="lbl">Discount</span><span class="val" id="tDiscount">- <?= htmlspecialchars($currencySymbol) ?> 0.00</span></div>
                    <div class="total-divider"></div>
                    <div class="total-row grand"><span class="lbl">Total</span><span class="val" id="tTotal"><?= htmlspecialchars($currencySymbol) ?> 0.00</span></div>
                </div>
            </div>

            <div class="cart-foot">
                <button class="checkout-btn" id="checkoutBtn" disabled>
                    <i class="ti ti-cash-banknote"></i>
                    <span>Complete Sale</span>
                </button>
            </div>
        </aside>
    </div>

    <!-- ================= DASHBOARD ================= -->
    <div class="dash-strip">
        <div class="dash-stat">
            <div class="dash-ico cash"><i class="ti ti-cash"></i></div>
            <div class="dash-info">
                <div class="lbl">Cash</div>
                <div class="val" id="dashCash"><?= $fmtPrefill($dashCash) ?></div>
            </div>
        </div>
        <div class="dash-stat">
            <div class="dash-ico mpesa"><i class="ti ti-device-mobile"></i></div>
            <div class="dash-info">
                <div class="lbl">M-Pesa</div>
                <div class="val" id="dashMpesa"><?= $fmtPrefill($dashMpesa) ?></div>
            </div>
        </div>
        <div class="dash-stat">
            <div class="dash-ico total"><i class="ti ti-chart-bar"></i></div>
            <div class="dash-info">
                <div class="lbl">Total Sales</div>
                <div class="val" id="dashTotal"><?= $fmtPrefill($dashTotal) ?></div>
            </div>
        </div>
        <div class="dash-stat">
            <div class="dash-ico wallet"><i class="ti ti-wallet"></i></div>
            <div class="dash-info">
                <div class="lbl">Cash in Hand</div>
                <div class="val" id="dashCashHand"><?= $fmtPrefill($dashCashHand) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->

<!-- Barcode / search modal -->
<div class="modal fade" id="barcodeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:var(--shadow-xl)">
            <div class="modal-header" style="border-bottom:1px solid var(--border-2);padding:18px 20px">
                <h6 class="modal-title fw-bold mb-0"><i class="ti ti-scan me-2" style="color:var(--brand)"></i>Scan / Enter Barcode</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:24px">
                <input type="text" id="barcodeInput" class="form-control text-center"
                       style="height:56px;font-size:18px;font-weight:700;letter-spacing:2px;border:2px solid var(--brand-soft);border-radius:12px"
                       placeholder="Scan or type code..." autofocus>
            </div>
        </div>
    </div>
</div>

<!-- New customer modal -->
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:var(--shadow-xl)">
            <div class="modal-header" style="border-bottom:1px solid var(--border-2);padding:18px 22px">
                <h6 class="modal-title fw-bold mb-0"><i class="ti ti-user-plus me-2" style="color:var(--brand)"></i>Add Customer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="newCustomerForm">
                <div class="modal-body" style="padding:22px">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Full Name</label>
                        <input name="name" class="form-control" style="height:44px;border-radius:10px" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Phone</label>
                        <input name="phone" class="form-control" style="height:44px;border-radius:10px">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Email</label>
                        <input name="email" type="email" class="form-control" style="height:44px;border-radius:10px">
                    </div>
                    <button type="submit" class="btn w-100 fw-bold" style="background:var(--brand);color:#fff;height:44px;border-radius:10px">
                        <i class="ti ti-check me-1"></i> Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payment modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:var(--shadow-xl)">
            <div class="modal-header" style="border-bottom:1px solid var(--border-2);padding:20px 24px;background:linear-gradient(135deg,var(--brand-soft),#fff)">
                <div>
                    <h6 class="modal-title fw-bold mb-1" style="color:var(--brand-dark)"><i class="ti ti-cash-banknote me-2"></i>Process Payment</h6>
                    <small class="text-muted" style="font-size:12px" id="paymentRefLabel">Order: —</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:24px">
                <div class="text-center mb-4">
                    <div style="font-size:11px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:0.08em">Amount Due</div>
                    <div id="amountDue" style="font-size:38px;font-weight:900;color:var(--brand);letter-spacing:-0.02em"><?= htmlspecialchars($currencySymbol) ?> 0.00</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Payment Method</label>
                    <select id="paymentMethod" class="form-select" style="height:48px;border-radius:10px;font-weight:600">
                        <option value="">Select payment method...</option>
                        <option value="cash">Cash</option>
                        <option value="mpesa_stk">M-Pesa STK Push</option>
                        <option value="mpesa_manual">M-Pesa Manual</option>
                    </select>
                </div>

                <div id="cashSection" style="display:none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Cash Received</label>
                        <input type="number" id="cashReceived" class="form-control" style="height:52px;border-radius:10px;font-size:20px;font-weight:700" placeholder="0.00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Change Due</label>
                        <input type="text" id="changeDue" class="form-control" readonly style="height:52px;border-radius:10px;background:var(--success-soft);font-size:20px;font-weight:700;color:var(--success)" value="0.00">
                    </div>
                </div>

                <div id="stkSection" style="display:none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">M-Pesa Phone</label>
                        <input type="tel" id="mpesaPhone" class="form-control" style="height:52px;border-radius:10px;font-size:16px;font-weight:600" placeholder="7XX XXX XXX">
                    </div>
                    <div id="stkNotConnectedWarning" class="alert alert-warning d-flex gap-2" style="border-radius:10px;<?= $mpesaStkConnected ? 'display:none' : '' ?>" role="alert">
                        <i class="ti ti-alert-triangle fs-18 mt-1"></i>
                        <div class="small">
                            <strong>M-Pesa STK Push is not connected for this business yet.</strong><br>
                            <a href="<?= url('mpesa-setup') ?>" class="fw-bold">Connect M-Pesa →</a> to use STK Push here.
                            <br>Alternatively use <a href="javascript:void(0)" data-switch-method="mpesa_manual" class="fw-bold">M-Pesa Manual</a> (enter the code from the customer's SMS — works without connecting) or <a href="javascript:void(0)" data-switch-method="cash" class="fw-bold">Cash</a>.
                        </div>
                    </div>
                </div>

                <div id="manualSection" style="display:none">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Transaction Code</label>
                        <input type="text" id="mpesaCode" class="form-control" style="height:52px;border-radius:10px;font-size:16px;font-weight:600;text-transform:uppercase" placeholder="QKJ7H8K9L0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:12.5px;color:var(--text-2)">Customer Name</label>
                        <input type="text" id="mpesaCustomerName" class="form-control" style="height:52px;border-radius:10px">
                    </div>
                    <p class="small text-muted mb-0"><i class="ti ti-circle-check me-1 text-success"></i>Manual M-Pesa works without connecting STK Push — just enter the code from the customer's payment SMS.</p>
                </div>

                <div id="paymentStatus" class="alert d-none" style="border-radius:10px;font-size:13px;font-weight:600"></div>

                <button id="processPaymentBtn" class="btn w-100 fw-bold" style="background:var(--brand);color:#fff;height:52px;border-radius:10px;font-size:15px">
                    <i class="ti ti-check me-1"></i> Process Payment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:var(--shadow-xl);overflow:hidden">
            <div class="modal-header" style="border-bottom:1px solid var(--border-2);padding:18px 22px">
                <h6 class="modal-title fw-bold mb-0"><i class="ti ti-receipt me-2" style="color:var(--brand)"></i>Receipt</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="height:540px">
                <iframe id="receiptFrame" style="width:100%;height:100%;border:none"></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="assets/js/modern-alerts.js?v=20261209"></script>

<script>
/* ============================================================
 *  POS — Branch-aware pricing & stock
 * ============================================================ */
const POS = {
    order: {},
    productCache: new Map(),
    currentCategory: 'all',
    searchTerm: '',
    taxRate: 0,
    orderNo: null,
    orderTotal: 0,
    paymentIntent: null,
    isProcessingPayment: false
};

/* ---------- Toast (till feedback — transient modern toast, never blocks scanning) ---------- */
function toast(msg, type = 'info') {
    if (window.__vcShowToast) return window.__vcShowToast(msg, type, '', 2500);
    if (window.console) console.log(msg);
}

/* ---------- Money ---------- */
const CURRENCY_SYMBOL = <?= json_encode($currencySymbol) ?>;
const CURRENCY_CODE = <?= json_encode($currencyCode) ?>;
window.VCOMMERCE_SYMBOL = CURRENCY_SYMBOL;
window.VCOMMERCE_CURRENCY = CURRENCY_CODE;

const fmt = (n) => `${CURRENCY_SYMBOL} ${parseFloat(n||0).toLocaleString('en-KE',{minimumFractionDigits:2,maximumFractionDigits:2})}`;
const fmtNum = (n) => parseFloat(n||0).toLocaleString('en-KE',{minimumFractionDigits:2,maximumFractionDigits:2});

/* ---------- Product fetch ---------- */
let CURRENT_LOCATION_NAME = '';

async function loadProducts() {
    const grid = document.getElementById('productGrid');
    grid.innerHTML = `<div class="grid-empty"><div class="spinner-border text-primary"></div></div>`;

    const key = `${POS.currentCategory}::${POS.searchTerm}`;
    let products = POS.productCache.get(key);

    if (!products) {
        try {
            const res = await fetch(
                `api/product_stocks/fetch.php?category_id=${encodeURIComponent(POS.currentCategory)}&search=${encodeURIComponent(POS.searchTerm)}`,
                { cache: 'no-store' }
            );

            // Handle non-JSON responses gracefully
            const text = await res.text();
            let json;
            try {
                json = JSON.parse(text);
            } catch (e) {
                console.error('Non-JSON response:', text.slice(0, 200));
                throw new Error('Server returned an invalid response. Please try again.');
            }

            // Handle "no_location" specially
            if (json.status === 'no_location') {
                grid.innerHTML = `
                    <div class="grid-empty">
                        <i class="ti ti-building-store"></i>
                        <h6>No branch configured</h6>
                        <p>${escapeHtml(json.message || 'Create a branch first.')}</p>
                        <a href="${window.location.origin}/locations" class="btn btn-primary mt-3" style="background:var(--brand)">
                            <i class="ti ti-plus me-1"></i> Add Branch
                        </a>
                    </div>
                `;
                return;
            }

            if (json.status === 'error') {
                throw new Error(json.message || 'Failed to load products');
            }

            if (json.status !== 'success') {
                throw new Error(json.message || 'Unexpected response from server');
            }

            products = json.data || [];
            CURRENT_LOCATION_NAME = json.location_name || '';

            // Update the branch pill with the resolved branch
            const pill = document.querySelector('.branch-pill strong');
            if (pill && json.location_name) {
                pill.textContent = json.location_name;
            }

            POS.productCache.set(key, products);
        } catch (e) {
            console.error('loadProducts error:', e);
            grid.innerHTML = `
                <div class="grid-empty">
                    <i class="ti ti-alert-circle"></i>
                    <h6>Couldn't load products</h6>
                    <p>${escapeHtml(e.message || 'Unknown error')}</p>
                    <button class="btn btn-primary mt-3" onclick="loadProducts()" style="background:var(--brand)">
                        <i class="ti ti-refresh me-1"></i> Try Again
                    </button>
                </div>
            `;
            return;
        }
    }

    renderProducts(products);
}

function renderProducts(products) {
    const grid = document.getElementById('productGrid');
    grid.className = 'product-list';

    if (!products.length) {
        grid.innerHTML = `
            <div class="grid-empty">
                <i class="ti ti-search-off"></i>
                <h6>No products found</h6>
                <p>Try a different search or category</p>
            </div>
        `;
        return;
    }

    grid.innerHTML = products.map(p => {
        const stock = parseFloat(p.current_stock || 0);
        const isOut = stock <= 0;
        const isLow = !isOut && stock <= 5;
        const price = parseFloat(p.price || 0);

        const stockClass = isOut ? 'out' : (isLow ? 'low' : '');

        return `
            <div class="product-row ${isOut ? 'is-out' : ''}"
                 data-id="${p.id}"
                 data-name="${escapeHtml(p.name)}"
                 data-price="${price}"
                 data-stock="${stock}">
                <div class="pr-main">
                    <div class="pr-name" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>
                    <div class="pr-sub">
                        ${p.sku ? `<span class="pr-sku">${escapeHtml(p.sku)}</span>` : ''}
                        <span>${escapeHtml(p.category_name || 'Uncategorized')}</span>
                        ${p.has_branch_price ? '<span class="pr-branch">Branch Price</span>' : ''}
                    </div>
                </div>
                <div class="pr-stock ${stockClass}">
                    ${isOut ? 'Out of stock' : `${stock} ${escapeHtml(p.unit || 'pcs')}`}
                </div>
                <div class="pr-price"><span>${escapeHtml(CURRENCY_SYMBOL)}</span>${fmtNum(price)}</div>
                <div class="pr-add"><i class="ti ti-plus"></i></div>
            </div>
        `;
    }).join('');

    grid.querySelectorAll('.product-row').forEach(row => {
        row.addEventListener('click', () => {
            if (row.classList.contains('is-out')) {
                toast(`${row.dataset.name} is out of stock`, 'error');
                return;
            }
            addToOrder(
                row.dataset.id,
                row.dataset.name,
                parseFloat(row.dataset.price),
                parseFloat(row.dataset.stock)
            );
        });
    });
}

function escapeHtml(s){ if(s==null) return ''; const d=document.createElement('div'); d.textContent=String(s); return d.innerHTML; }

/* ---------- Cart ---------- */
function addToOrder(id, name, price, stock) {
    if (!POS.order[id]) {
        POS.order[id] = { name, price, qty: 1, stock };
        toast(`${name} added`, 'success');
    } else if (POS.order[id].qty < stock) {
        POS.order[id].qty++;
        toast(`${name} ×${POS.order[id].qty}`, 'info');
    } else {
        toast(`Only ${stock} in stock for ${name}`, 'warning');
        return;
    }
    renderCart();
}

function changeQty(id, qty) {
    if (!POS.order[id]) return;
    if (qty <= 0) { delete POS.order[id]; renderCart(); return; }
    if (qty > POS.order[id].stock) {
        toast(`Only ${POS.order[id].stock} in stock`, 'warning');
        return;
    }
    POS.order[id].qty = qty;
    renderCart();
}

function removeFromOrder(id) {
    delete POS.order[id];
    renderCart();
}

function renderCart() {
    const wrap = document.getElementById('cartItems');
    const ids = Object.keys(POS.order);

    if (!ids.length) {
        wrap.innerHTML = `<div class="empty-cart"><i class="ti ti-shopping-cart-off"></i><p>No items yet</p></div>`;
        updateTotals(0);
        return;
    }

    let subtotal = 0;
    wrap.innerHTML = ids.map(id => {
        const item = POS.order[id];
        const line = item.qty * item.price;
        subtotal += line;
        return `
            <div class="cart-item" data-id="${id}">
                <div class="item-top">
                    <div class="item-name">${escapeHtml(item.name)}</div>
                    <div class="item-meta">${fmtNum(item.price)} × ${item.qty}</div>
                </div>
                <div class="item-controls">
                    <div class="qty-stepper">
                        <button data-act="dec" data-id="${id}"><i class="ti ti-minus"></i></button>
                        <input type="number" min="1" value="${item.qty}" data-act="set" data-id="${id}">
                        <button data-act="inc" data-id="${id}"><i class="ti ti-plus"></i></button>
                    </div>
                    <div class="item-line-total">${fmtNum(line)}</div>
                    <button class="item-del" data-act="del" data-id="${id}"><i class="ti ti-trash"></i></button>
                </div>
            </div>
        `;
    }).join('');

    updateTotals(subtotal);
}

function updateTotals(subtotal) {
    const tax = subtotal * POS.taxRate;
    const discount = 0;
    const total = subtotal + tax - discount;

    document.getElementById('tSubtotal').textContent = fmt(subtotal);
    document.getElementById('tTax').textContent = fmt(tax);
    document.getElementById('tDiscount').textContent = `- ${fmt(discount)}`;
    document.getElementById('tTotal').textContent = fmt(total);

    const btn = document.getElementById('checkoutBtn');
    btn.disabled = subtotal <= 0;
}

/* ---------- Cart event delegation ---------- */
document.getElementById('cartItems').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const id = btn.dataset.id;
    const act = btn.dataset.act;
    if (act === 'inc') changeQty(id, (POS.order[id]?.qty || 0) + 1);
    if (act === 'dec') changeQty(id, (POS.order[id]?.qty || 0) - 1);
    if (act === 'del') removeFromOrder(id);
});

document.getElementById('cartItems').addEventListener('input', (e) => {
    const input = e.target.closest('input[data-act="set"]');
    if (!input) return;
    const id = input.dataset.id;
    const qty = parseInt(input.value || 0);
    if (!isNaN(qty)) changeQty(id, qty);
});

/* ---------- Checkout ---------- */
document.getElementById('checkoutBtn').addEventListener('click', async () => {
    const ids = Object.keys(POS.order);
    if (!ids.length) return;

    let subtotal = 0;
    ids.forEach(id => subtotal += POS.order[id].qty * POS.order[id].price);
    const tax = subtotal * POS.taxRate;
    const total = subtotal + tax;

    const payload = {
        subtotal, tax, total,
        items: ids.map(id => ({
            product_id: parseInt(id),
            quantity: POS.order[id].qty,
            price: POS.order[id].price
        }))
    };

    const btn = document.getElementById('checkoutBtn');
    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Creating order…';

    try {
        const res = await fetch('api/orders/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status !== 'success') throw new Error(data.message || 'Failed');

        POS.orderNo = data.order_no;
        POS.orderTotal = data.total;

        document.getElementById('paymentRefLabel').textContent = `Order: ${data.order_no}`;
        document.getElementById('amountDue').textContent = fmt(data.total);
        document.getElementById('paymentMethod').value = '';
        document.getElementById('cashReceived').value = '';
        document.getElementById('changeDue').value = '0.00';
        document.getElementById('mpesaPhone').value = '';
        document.getElementById('mpesaCode').value = '';
        document.getElementById('mpesaCustomerName').value = '';
        document.getElementById('cashSection').style.display = 'none';
        document.getElementById('stkSection').style.display = 'none';
        document.getElementById('stkNotConnectedWarning').style.display = 'none';
        document.getElementById('manualSection').style.display = 'none';
        document.getElementById('paymentStatus').classList.add('d-none');

        new bootstrap.Modal(document.getElementById('paymentModal')).show();
    } catch (e) {
        toast(e.message, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = original;
    }
});

/* ---------- Payment modal ---------- */
const MPESA_STK_CONNECTED = <?= $mpesaStkConnected ? 'true' : 'false' ?>;
document.getElementById('paymentMethod').addEventListener('change', function () {
    ['cashSection','stkSection','manualSection'].forEach(s => document.getElementById(s).style.display = 'none');
    document.getElementById('stkNotConnectedWarning').style.display = 'none';
    if (this.value === 'cash') document.getElementById('cashSection').style.display = 'block';
    if (this.value === 'mpesa_stk') {
        document.getElementById('stkSection').style.display = 'block';
        document.getElementById('stkNotConnectedWarning').style.display = MPESA_STK_CONNECTED ? 'none' : 'flex';
    }
    if (this.value === 'mpesa_manual') document.getElementById('manualSection').style.display = 'block';
});

// Quick-switch links inside the STK warning (Manual works without connecting)
document.querySelectorAll('[data-switch-method]').forEach(function(el) {
    el.addEventListener('click', function() {
        const sel = document.getElementById('paymentMethod');
        sel.value = el.getAttribute('data-switch-method');
        sel.dispatchEvent(new Event('change'));
    });
});

document.getElementById('cashReceived').addEventListener('input', function () {
    const received = parseFloat(this.value || 0);
    const change = received - POS.orderTotal;
    document.getElementById('changeDue').value = change >= 0 ? change.toFixed(2) : '0.00';
});

document.getElementById('processPaymentBtn').addEventListener('click', async function () {
    const method = document.getElementById('paymentMethod').value;
    if (!method) return setPayStatus('Select a payment method', 'warning');

    this.disabled = true;
    const original = this.innerHTML;
    this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing…';

    try {
        if (method === 'cash') await payCash();
        else if (method === 'mpesa_stk') await payStk();
        else if (method === 'mpesa_manual') await payManual();
    } catch (e) {
        setPayStatus(e.message, 'danger');
    } finally {
        this.disabled = false;
        this.innerHTML = original;
    }
});

function setPayStatus(msg, type) {
    const el = document.getElementById('paymentStatus');
    el.className = `alert alert-${type}`;
    el.textContent = msg;
    el.classList.remove('d-none');
}

async function payCash() {
    const received = parseFloat(document.getElementById('cashReceived').value || 0);
    if (!received || received < POS.orderTotal) throw new Error('Amount received must be at least the total');
    setPayStatus('Processing cash payment…', 'info');

    const res = await fetch('api/payments/process-cash.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            order_no: POS.orderNo,
            amount: POS.orderTotal,
            cash_received: received,
            change_due: received - POS.orderTotal
        })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Payment failed');

    setPayStatus('Payment successful!', 'success');
    setTimeout(() => { showReceipt(data.receipt_url); }, 900);
}

async function payStk() {
    if (!MPESA_STK_CONNECTED) throw new Error('M-Pesa STK Push is not connected for this business. Use M-Pesa Manual or Cash, or connect M-Pesa in M-Pesa Connect settings.');
    const phone = (document.getElementById('mpesaPhone').value || '').replace(/\D/g,'');
    if (phone.length !== 9 || !/^7/.test(phone)) throw new Error('Enter a valid 9-digit M-Pesa number starting with 7');

    setPayStatus('Creating payment intent…', 'info');
    const intentRes = await fetch('api/payments/create-intent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_no: POS.orderNo, amount: POS.orderTotal, payment_method: 'mpesa_stk' })
    });
    const intent = await intentRes.json();
    if (!intent.success) throw new Error(intent.error || 'Could not create intent');
    POS.paymentIntent = intent.intent_reference;

    setPayStatus('Sending STK Push…', 'info');
    const stkRes = await fetch('api/payments/initiate-stk.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ intent_reference: POS.paymentIntent, phone_number: phone, amount: POS.orderTotal })
    });
    const stk = await stkRes.json();
    if (!stk.success) throw new Error(stk.error || 'STK Push failed');

    setPayStatus('Waiting for customer to pay…', 'info');
    pollStk(POS.paymentIntent, 0);
}

async function pollStk(intentRef, attempt) {
    if (attempt >= 60) return setPayStatus('Payment timed out', 'warning');
    const res = await fetch(`api/payments/check-status.php?intent_ref=${encodeURIComponent(intentRef)}`);
    const data = await res.json();

    if (data.status === 'completed') {
        setPayStatus('Payment received!', 'success');
        setTimeout(() => { showReceipt(data.receipt_url); }, 900);
    } else if (data.status === 'failed') {
        setPayStatus('Payment failed: ' + (data.error || 'Unknown error'), 'danger');
    } else {
        setPayStatus(`Waiting… (${attempt+1}/60)`, 'info');
        setTimeout(() => pollStk(intentRef, attempt+1), 2000);
    }
}

async function payManual() {
    const code = (document.getElementById('mpesaCode').value || '').trim().toUpperCase();
    const name = (document.getElementById('mpesaCustomerName').value || '').trim();
    if (code.length !== 10) throw new Error('Enter a valid 10-character M-Pesa code');
    if (!name) throw new Error('Enter the customer name from the M-Pesa SMS');

    setPayStatus('Verifying…', 'info');
    const res = await fetch('api/payments/verify-manual.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            order_no: POS.orderNo,
            amount: POS.orderTotal,
            mpesa_code: code,
            customer_name: name
        })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Verification failed');

    setPayStatus('Verified!', 'success');
    setTimeout(() => { showReceipt(data.receipt_url); }, 900);
}

function showReceipt(url) {
    const modalEl = document.getElementById('receiptModal');
    const frame = document.getElementById('receiptFrame');
    frame.src = url;

    modalEl.addEventListener('hidden.bs.modal', () => {
        setTimeout(() => location.reload(), 300);
    }, { once: true });

    new bootstrap.Modal(modalEl).show();

    frame.onload = () => {
        try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch(e){}
    };
}

/* ---------- Search & category ---------- */
let searchTimer = null;
document.getElementById('searchInput').addEventListener('input', (e) => {
    POS.searchTerm = e.target.value.trim();
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { loadProducts(); }, 300);
});

document.getElementById('catStrip').addEventListener('click', (e) => {
    const chip = e.target.closest('.cat-chip');
    if (!chip) return;
    document.querySelectorAll('.cat-chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    POS.currentCategory = chip.dataset.id;
    loadProducts();
});

document.getElementById('clearCartBtn').addEventListener('click', () => {
    if (!Object.keys(POS.order).length) return;
    const doClear = () => { POS.order = {}; renderCart(); toast('Order cleared', 'info'); };
    if (window.AppConfirm) {
        window.AppConfirm('Clear the entire order?').then(function (ok) { if (ok) doClear(); });
    } else if (window.__vcNativeConfirm && window.__vcNativeConfirm('Clear the entire order?')) {
        doClear();
    }
});

/* ---------- Barcode ---------- */
document.getElementById('scanBtn').addEventListener('click', () => {
    new bootstrap.Modal(document.getElementById('barcodeModal')).show();
    setTimeout(() => document.getElementById('barcodeInput').focus(), 300);
});
document.getElementById('openBarcodeBtn').addEventListener('click', () => {
    new bootstrap.Modal(document.getElementById('barcodeModal')).show();
    setTimeout(() => document.getElementById('barcodeInput').focus(), 300);
});

document.getElementById('barcodeInput').addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.value.trim().length >= 3) {
        const code = e.target.value.trim();
        e.target.value = '';
        bootstrap.Modal.getInstance(document.getElementById('barcodeModal'))?.hide();
        scanProduct(code);
    }
});

// Global fast-scan: any rapid keystrokes ending in Enter = barcode
let globalBuf = '', globalTimer = null;
document.addEventListener('keydown', (e) => {
    if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA' || document.activeElement.tagName === 'SELECT') return;
    if (e.key === 'Enter' && globalBuf.length >= 3) {
        e.preventDefault();
        const code = globalBuf;
        globalBuf = '';
        scanProduct(code);
    } else if (e.key.length === 1) {
        globalBuf += e.key;
        clearTimeout(globalTimer);
        globalTimer = setTimeout(() => globalBuf = '', 250);
    }
});

async function scanProduct(code) {
    const flash = document.getElementById('scanFlash');
    flash.classList.add('on');
    setTimeout(() => flash.classList.remove('on'), 150);

    try {
        const res = await fetch(`api/product_stocks/fetch.php?search=${encodeURIComponent(code)}&category_id=all`, { cache: 'no-store' });
        const json = await res.json();
        const products = json.data || [];

        const hit = products.find(p => p.barcode === code || p.sku === code) || products[0];
        if (!hit) { toast(`No product found for "${code}"`, 'error'); return; }
        if (parseFloat(hit.current_stock) <= 0) { toast(`${hit.name} is out of stock`, 'error'); return; }

        addToOrder(hit.id, hit.name, parseFloat(hit.price), parseFloat(hit.current_stock));
    } catch (e) {
        toast('Scan lookup failed', 'error');
    }
}

/* ---------- Dashboard ---------- */
async function loadDashboard() {
    try {
        const res = await fetch('api/reports/cashier_sales_summary.php', { cache: 'no-store' });
        const json = await res.json();
        if (json.status !== 'success') return;
        const s = json.data || {};
        document.getElementById('dashCash').textContent = fmt(s.cash);
        document.getElementById('dashMpesa').textContent = fmt(s.mpesa);
        document.getElementById('dashTotal').textContent = fmt(s.total_sales);
        const hand = (parseFloat(s.cash||0) - parseFloat(s.refunds||0) - parseFloat(s.expenses||0));
        document.getElementById('dashCashHand').textContent = fmt(hand);
    } catch(e) {}
}

/* ---------- New customer ---------- */
document.getElementById('newCustomerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
        const res = await fetch('api/customers/create.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success || data.status === 'success') {
            toast('Customer added', 'success');
            bootstrap.Modal.getInstance(document.getElementById('newCustomerModal'))?.hide();
            e.target.reset();
            // Optionally add to select
            const opt = new Option(fd.get('name'), data.id || '');
            document.getElementById('customerSelect').add(opt);
            document.getElementById('customerSelect').value = data.id || '';
        } else {
            toast(data.message || data.error || 'Failed', 'error');
        }
    } catch (e) {
        toast('Network error', 'error');
    }
});

/* ---------- Boot ---------- */
document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    loadDashboard();
    window.loadProducts = loadProducts;
    window.escapeHtml  = escapeHtml;
    setInterval(loadDashboard, 30000);
});
</script>
<script src="js/sync-manager.js"></script>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
</body>
</html>
