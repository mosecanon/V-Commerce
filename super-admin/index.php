<?php
$pageTitle = 'Founder Overview & Telemetry';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$recentActivities = $pdo->query("
    SELECT al.id, al.created_at, al.action_type, al.description, al.ip_address,
           t.name as tenant_name, u.name as user_name
    FROM action_logs al
    LEFT JOIN tenants t ON al.tenant_id = t.id
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.id DESC LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$recentOrders = $pdo->query("
    SELECT o.id, o.order_no, o.total_amount, o.created_at, o.payment_method, t.name as tenant_name
    FROM orders o LEFT JOIN tenants t ON o.tenant_id = t.id
    ORDER BY o.id DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$pendingSenderReqs = $pdo->query("
    SELECT s.*, t.name as tenant_name FROM sms_sender_ids s
    LEFT JOIN tenants t ON s.tenant_id = t.id
    WHERE s.status = 'pending' ORDER BY s.id DESC LIMIT 4
")->fetchAll(PDO::FETCH_ASSOC);

$latestTenants = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) as user_count,
           (SELECT COUNT(*) FROM products p WHERE p.tenant_id = t.id) as product_count,
           (SELECT COUNT(*) FROM orders o WHERE o.tenant_id = t.id) as order_count,
           (SELECT COALESCE(SUM(total_amount),0) FROM orders o WHERE o.tenant_id = t.id) as order_gmv
    FROM tenants t ORDER BY t.id DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$latestMessages = [];
try { $latestMessages = $pdo->query("SELECT * FROM contact_messages ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}

// Merge orders + activity into one chronological heartbeat stream
$feed = [];
foreach ($recentOrders as $ro) {
    $feed[] = ['ts' => strtotime($ro['created_at']), 'kind' => 'order', 'title' => ($ro['tenant_name'] ?? 'Merchant') . ' · Sale ' . ($ro['order_no'] ?? ''), 'sub' => strtoupper($ro['payment_method'] ?? 'CASH') . ' payment', 'amt' => (float)$ro['total_amount']];
}
foreach ($recentActivities as $act) {
    $feed[] = ['ts' => strtotime($act['created_at']), 'kind' => 'act', 'title' => ($act['tenant_name'] ?? 'System'), 'sub' => $act['description'] ?: $act['action_type'], 'by' => $act['user_name'] ?? 'Admin', 'type' => $act['action_type']];
}
usort($feed, fn($a, $b) => $b['ts'] <=> $a['ts']);
$feed = array_slice($feed, 0, 9);

// What businesses do most — ranked
$moduleLabels = ['customers' => 'Customers', 'products' => 'Products & Catalog', 'invoices' => 'CRM Invoices', 'orders' => 'POS Orders', 'quotes' => 'Quotes', 'sms' => 'Bulk SMS', 'meetings' => 'Meetings', 'projects' => 'Projects', 'employees' => 'Staff / HR'];
$ranked = [];
$totalOps = 0;
foreach ($moduleLabels as $k => $label) { $v = (int)($intel['module_counts'][$k] ?? 0); $ranked[] = ['label' => $label, 'value' => $v]; $totalOps += $v; }
usort($ranked, fn($a, $b) => $b['value'] <=> $a['value']);
$ranked = array_slice($ranked, 0, 8);
$maxOps = max(1, $ranked[0]['value'] ?? 1);
$rankGrads = ['linear-gradient(90deg,#4f46e5,#6366f1)', 'linear-gradient(90deg,#2563eb,#38bdf8)', 'linear-gradient(90deg,#059669,#34d399)', 'linear-gradient(90deg,#0891b2,#22d3ee)', 'linear-gradient(90deg,#d97706,#fbbf24)', 'linear-gradient(90deg,#db2777,#fb7185)', 'linear-gradient(90deg,#7c3aed,#a78bfa)', 'linear-gradient(90deg,#475569,#94a3b8)'];
$topModule = $ranked[0]['label'] ?? 'Catalog & Products';

// 14-day heartbeat sparkline (SVG)
$sparkVals = array_column($intel['gmv_14d'] ?? [], 'value');
$sparkMax = max(1, max($sparkVals ?: [1]));
$sw = 280; $sh = 72; $pts = []; $area = [];
foreach ($sparkVals as $i => $v) {
    $x = $sw * ($i / max(1, count($sparkVals) - 1));
    $y = $sh - 4 - (($v / $sparkMax) * ($sh - 14));
    $pts[] = round($x, 1) . ',' . round($y, 1);
}
$gmv14Total = array_sum($sparkVals);
$prev14 = (float)($intel['gmv_14d_prev'] ?? 0);
$gmvDelta = $prev14 > 0 ? round((($gmv14Total - $prev14) / $prev14) * 100) : 0;

$hourEAT = (int)(new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('H');
$greeting = $hourEAT < 12 ? 'Good morning' : ($hourEAT < 18 ? 'Good afternoon' : 'Good evening');
$avaGrads = ['linear-gradient(135deg,#4f46e5,#06b6d4)', 'linear-gradient(135deg,#059669,#34d399)', 'linear-gradient(135deg,#d97706,#f59e0b)', 'linear-gradient(135deg,#db2777,#f43f5e)', 'linear-gradient(135deg,#0891b2,#22d3ee)'];
function saInitialsOf($name) { return strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$name) ?: 'BZ', 0, 2)); }
?>

<div class="sa-content-wrapper">

    <!-- ===== HERO · THE HEART ===== -->
    <section class="sa-hero sa-rise">
        <div class="row g-4 align-items-stretch">
            <div class="col-xl-8">
                <span class="sa-eyebrow" style="color:#7dd3fc"><i class="ti ti-sparkles"></i> Founder Center · Mission Control</span>
                <h3><?= $greeting ?>, <?= htmlspecialchars(explode(' ', trim($superAdminName))[0]) ?>. This is the heart of V-Commerce.</h3>
                <p class="sub">Every business, shilling and message across the platform — resolved from one mighty place. Here's the pulse right now:</p>
                <div class="sa-hero-stats">
                    <div class="sa-hero-stat">
                        <div class="v" data-count="<?= (float)$intel['gmv_today'] ?>" data-prefix="KES ">KES 0</div>
                        <div class="l">Flowing through stores today</div>
                        <div class="s"><?= number_format((int)$intel['orders_today']) ?> orders today</div>
                    </div>
                    <div class="sa-hero-stat">
                        <div class="v" data-count="<?= (float)$intel['revenue_today'] ?>" data-prefix="KES ">KES 0</div>
                        <div class="l">V-Commerce earned today</div>
                        <div class="s">KES <?= number_format($intel['revenue_30d'], 0) ?> · last 30 days</div>
                    </div>
                    <div class="sa-hero-stat">
                        <div class="v" data-count="<?= (int)$intel['total_users'] ?>">0</div>
                        <div class="l">People inside the system</div>
                        <div class="s"><?= number_format((int)$intel['active_staff_14d']) ?> active in 14 days</div>
                    </div>
                    <div class="sa-hero-stat">
                        <div class="v" data-count="<?= (int)$intel['new_tenants_30d'] ?>">0</div>
                        <div class="l">New businesses · 30 days</div>
                        <div class="s"><?= number_format((int)$intel['total_tenants']) ?> businesses total</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="sa-hero-spark">
                    <div class="l"><span>Platform heartbeat · 14-day GMV</span><span class="live"><span class="sa-pulse-dot"></span> LIVE</span></div>
                    <svg viewBox="0 0 <?= $sw ?> <?= $sh + 6 ?>" width="100%" height="86" preserveAspectRatio="none" aria-label="14 day revenue trend">
                        <defs>
                            <linearGradient id="saSparkFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#22d3ee" stop-opacity=".38"/><stop offset="100%" stop-color="#22d3ee" stop-opacity="0"/>
                            </linearGradient>
                            <linearGradient id="saSparkLine" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%" stop-color="#818cf8"/><stop offset="100%" stop-color="#22d3ee"/>
                            </linearGradient>
                        </defs>
                        <?php if (!empty($pts)): ?>
                        <polygon points="<?= implode(' ', $pts) ?>,<?= $sw ?>,<?= $sh + 4 ?>,0,<?= $sh + 4 ?>" fill="url(#saSparkFill)"/>
                        <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="url(#saSparkLine)" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>
                        <?php endif; ?>
                    </svg>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div style="font-family:var(--sa-font-display);font-weight:800;color:#fff;font-size:18px">KES <?= number_format($gmv14Total, 0) ?></div>
                            <div style="font-size:11.5px;color:#8fa3c4">processed in 14 days</div>
                        </div>
                        <?php if ($gmv14Total <= 0): ?><span class="sa-pill">Quiet period — heartbeat lights up with sales</span>
                        <?php elseif ($gmvDelta !== 0): ?><span class="sa-pill <?= $gmvDelta > 0 ? 'green' : 'red' ?>"><?= $gmvDelta > 0 ? '▲' : '▼' ?> <?= abs($gmvDelta) ?>% vs prior 14d</span><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== ONBOARDING REPORT · growth windows ===== -->
    <?php
    $obToday = (int)($intel['onboard_today'] ?? 0);
    $ob7     = (int)($intel['onboard_7d'] ?? 0);
    $ob30    = (int)($intel['onboard_30d'] ?? 0);
    $obPrev7 = (int)($intel['onboard_prev7d'] ?? 0);
    $obPrev30= (int)($intel['onboard_prev30d'] ?? 0);
    $obDelta7  = $ob7 - $obPrev7;
    $obDelta30 = $ob30 - $obPrev30;
    $obSpark = $intel['onboard_daily_30d'] ?? [];
    $obMax = max(1, max(array_column($obSpark, 'value') ?: [1]));
    $obBars = '';
    foreach ($obSpark as $day) {
        $h = max(3, round(($day['value'] / $obMax) * 100));
        $obBars .= '<span class="sa-ob-bar" style="height:' . $h . '%" title="' . htmlspecialchars($day['label']) . ': ' . (int)$day['value'] . ' onboarded"></span>';
    }
    ?>
    <section class="sa-card sa-card-pad sa-rise sa-rise-2 mb-4" aria-label="Business onboarding report">
        <div class="sa-card-head mb-3">
            <div>
                <h5 class="sa-card-title"><i class="ti ti-user-plus"></i>Onboarding report</h5>
                <p class="sa-card-sub">How fast businesses are joining V-Commerce — today vs the last 7 and 30 days.</p>
            </div>
            <a href="<?= saUrl('tenants') ?>?filter=all" class="btn btn-light btn-sm border">See the businesses <i class="ti ti-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-3 align-items-stretch">
            <div class="col-md-4"><div class="sa-ob-stat">
                <div class="l"><i class="ti ti-sun"></i> Onboarded today</div>
                <div class="v" data-count="<?= $obToday ?>"><?= $obToday ?></div>
                <div class="s"><?= $obToday > 1 ? 'businesses joined' : 'business joined' ?> today · <?= date('D, M j') ?></div>
            </div></div>
            <div class="col-md-4"><div class="sa-ob-stat">
                <div class="l"><i class="ti ti-calendar-week"></i> Last 7 days</div>
                <div class="v" data-count="<?= $ob7 ?>"><?= $ob7 ?></div>
                <div class="s"><?= $ob7 > 0 ? round($ob7 / 7, 1) . ' / day avg' : 'No sign-ups yet' ?> · <?= $obDelta7 >= 0 ? '<span class="up">▲ +' . $obDelta7 . ' vs prior week</span>' : '<span class="down">▼ ' . abs($obDelta7) . ' vs prior week</span>' ?></div>
            </div></div>
            <div class="col-md-4"><div class="sa-ob-stat">
                <div class="l"><i class="ti ti-calendar-month"></i> Last 30 days</div>
                <div class="v" data-count="<?= $ob30 ?>"><?= $ob30 ?></div>
                <div class="s"><?= $ob30 > 0 ? round($ob30 / 30, 1) . ' / day avg' : 'No sign-ups yet' ?> · <?= $obDelta30 >= 0 ? '<span class="up">▲ +' . $obDelta30 . ' vs prior 30d</span>' : '<span class="down">▼ ' . abs($obDelta30) . ' vs prior 30d</span>' ?></div>
            </div></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3 mb-1 small" style="color:var(--sa-text-2)">
            <span class="fw-semibold" style="color:var(--sa-text)">Daily sign-ups · last 30 days</span>
            <span>Peak day: <strong style="color:var(--sa-text)"><?= $obMax ?> businesses</strong></span>
        </div>
        <div class="sa-ob-chart" role="img" aria-label="Daily onboarding chart, last 30 days"><?= $obBars ?></div>
        <div class="d-flex justify-content-between small mt-1" style="color:var(--sa-text-3)"><span><?= !empty($obSpark) ? htmlspecialchars($obSpark[0]['label']) : '' ?></span><span>Today</span></div>
    </section>

    <!-- ===== KPI ROW ===== -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6 sa-rise sa-rise-1">
            <div class="sa-kpi" style="--kpi-grad:linear-gradient(90deg,#4f46e5,#06b6d4);--kpi-color:#4f46e5">
                <div class="sa-kpi-label"><i class="ti ti-building-store"></i> Businesses on platform</div>
                <div class="sa-kpi-value" data-count="<?= (int)$intel['total_tenants'] ?>">0</div>
                <div class="sa-kpi-meta">
                    <span class="up"><i class="ti ti-check"></i> <?= (int)$intel['active_tenants_status'] ?> active</span>
                    <span style="color:var(--sa-amber);font-weight:650"><?= (int)$intel['pending_onboarding'] ?> onboarding</span>
                    <span style="color:var(--sa-red);font-weight:650"><?= (int)$intel['dormant_tenants'] ?> dormant</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 sa-rise sa-rise-2">
            <div class="sa-kpi" style="--kpi-grad:linear-gradient(90deg,#059669,#34d399);--kpi-color:#059669">
                <div class="sa-kpi-label"><i class="ti ti-users"></i> People &amp; customers</div>
                <div class="sa-kpi-value" data-count="<?= (int)$intel['total_users'] ?>">0</div>
                <div class="sa-kpi-meta">
                    <span><strong style="color:var(--sa-text)"><?= number_format((int)$intel['total_customers']) ?></strong> customers</span>
                    <span class="up"><?= number_format((int)$intel['active_staff_14d']) ?> staff active · 14d</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 sa-rise sa-rise-3">
            <div class="sa-kpi" style="--kpi-grad:linear-gradient(90deg,#0891b2,#22d3ee);--kpi-color:#0891b2">
                <div class="sa-kpi-label"><i class="ti ti-shopping-bag"></i> Money through stores</div>
                <div class="sa-kpi-value" style="font-size:clamp(22px,1.9vw,29px)" data-count="<?= (float)$intel['total_gmv'] ?>" data-prefix="KES ">KES 0</div>
                <div class="sa-kpi-meta"><span>All-time GMV · <span class="up">KES <?= number_format((float)$intel['gmv_today'], 0) ?> today</span></span></div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 sa-rise sa-rise-4">
            <div class="sa-kpi" style="--kpi-grad:linear-gradient(90deg,#d97706,#f59e0b);--kpi-color:#d97706">
                <div class="sa-kpi-label"><i class="ti ti-coins"></i> V-Commerce revenue</div>
                <div class="sa-kpi-value" style="font-size:clamp(22px,1.9vw,29px)" data-count="<?= (float)$intel['vcommerce_revenue'] ?>" data-prefix="KES ">KES 0</div>
                <div class="sa-kpi-meta">
                    <span>SMS <strong style="color:var(--sa-text)">KES <?= number_format((float)$intel['sms_revenue'], 0) ?></strong></span>
                    <span>Subs <strong style="color:var(--sa-text)">KES <?= number_format((float)$intel['sub_revenue'], 0) ?></strong></span>
                    <span class="up">KES <?= number_format((float)$intel['revenue_today'], 0) ?> today</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== WHAT THEY DO MOST + FEATURE ADOPTION + ATTENTION ===== -->
    <div class="row g-3 mb-4">
        <div class="col-xl-5 col-lg-7">
            <div class="sa-card sa-card-pad h-100">
                <div class="sa-card-head">
                    <div>
                        <h5 class="sa-card-title"><i class="ti ti-chart-bar"></i>What businesses do most</h5>
                        <p class="sa-card-sub">Total operations executed across every store, ranked live.</p>
                    </div>
                    <a href="<?= saUrl('analytics') ?>" class="btn btn-light btn-sm border">Deep dive <i class="ti ti-arrow-right ms-1"></i></a>
                </div>
                <?php foreach ($ranked as $i => $r): $pct = $totalOps > 0 ? round(($r['value'] / $totalOps) * 100) : 0; ?>
                    <div class="sa-rank-row">
                        <span class="sa-rank-name" title="<?= htmlspecialchars($r['label']) ?>"><?= htmlspecialchars($r['label']) ?></span>
                        <span class="sa-rank-track"><span class="sa-rank-fill d-block" data-w="<?= round(($r['value'] / $maxOps) * 100) ?>%" style="--rank-grad:<?= $rankGrads[$i % count($rankGrads)] ?>"></span></span>
                        <span class="sa-rank-val"><?= number_format($r['value']) ?><small><?= $pct ?>% of all activity</small></span>
                    </div>
                <?php endforeach; ?>
                <div class="d-flex justify-content-between flex-wrap gap-2 mt-3 pt-3 border-top small" style="color:var(--sa-text-2)">
                    <span>#1 activity: <strong style="color:var(--sa-text)"><?= htmlspecialchars($topModule) ?></strong></span>
                    <span><?= number_format($totalOps) ?> total operations tracked</span>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5">
            <div class="sa-card sa-card-pad h-100">
                <div class="sa-card-head">
                    <div>
                        <h5 class="sa-card-title"><i class="ti ti-chart-pie"></i>Feature adoption</h5>
                        <p class="sa-card-sub">Where merchant energy goes, by module.</p>
                    </div>
                </div>
                <div id="featureAdoptionDonut" style="min-height:248px"></div>
                <div class="d-flex justify-content-between flex-wrap gap-2 mt-2 pt-3 border-top small" style="color:var(--sa-text-2)">
                    <span>Top module: <strong style="color:var(--sa-text)"><?= htmlspecialchars($topModule) ?></strong></span>
                    <span><strong style="color:var(--sa-text)"><?= number_format((int)$intel['total_sms_sent']) ?></strong> SMS sent all-time</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-12">
            <h5 class="sa-card-title mb-3"><i class="ti ti-bell-ringing text-danger"></i>Needs your attention</h5>
            <div class="sa-attention">
                <a class="sa-attn-item" href="<?= saUrl('messages') ?>">
                    <span class="sa-attn-icon" style="background:color-mix(in srgb,#0891b2 15%,transparent);color:#0891b2"><i class="ti ti-mail"></i></span>
                    <span><span class="t d-block">Customer messages</span><span class="d"><?= (int)$intel['contact_messages_today'] ?> arrived today</span></span>
                    <span class="n"><?= (int)$intel['contact_messages_total'] ?></span>
                </a>
                <a class="sa-attn-item" href="<?= saUrl('sender-ids') ?>">
                    <span class="sa-attn-icon" style="background:color-mix(in srgb,#d97706 15%,transparent);color:var(--sa-amber)"><i class="ti ti-id-badge"></i></span>
                    <span><span class="t d-block">Sender ID approvals</span><span class="d">Waiting for your review</span></span>
                    <span class="n"><?= (int)$intel['pending_sender_ids'] ?></span>
                </a>
                <a class="sa-attn-item" href="<?= saUrl('troubleshoot') ?>">
                    <span class="sa-attn-icon" style="background:color-mix(in srgb,#dc2626 14%,transparent);color:var(--sa-red)"><i class="ti ti-lock"></i></span>
                    <span><span class="t d-block">Locked accounts</span><span class="d">Security needs a look</span></span>
                    <span class="n"><?= (int)$intel['locked_users_count'] ?></span>
                </a>
                <a class="sa-attn-item" href="<?= saUrl('tenants') ?>?filter=pending">
                    <span class="sa-attn-icon" style="background:color-mix(in srgb,#4f46e5 13%,transparent);color:#6366f1"><i class="ti ti-hourglass"></i></span>
                    <span><span class="t d-block">Onboarding stalls</span><span class="d">Businesses not yet live</span></span>
                    <span class="n"><?= (int)$intel['pending_onboarding'] ?></span>
                </a>
                <a class="sa-attn-item" href="<?= saUrl('troubleshoot') ?>">
                    <span class="sa-attn-icon" style="background:color-mix(in srgb,#059669 14%,transparent);color:var(--sa-green)"><i class="ti ti-tool"></i></span>
                    <span><span class="t d-block">System troubleshooter</span><span class="d">Run full diagnostics</span></span>
                    <span class="n"><i class="ti ti-arrow-right" style="color:var(--sa-text-3)"></i></span>
                </a>
            </div>
        </div>
    </div>

    <!-- ===== LIVE STREAM + MESSAGES + SENDER QUEUE ===== -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="sa-card sa-card-pad h-100">
                <div class="sa-card-head">
                    <div>
                        <h5 class="sa-card-title"><i class="ti ti-broadcast text-danger"></i>Live heartbeat</h5>
                        <p class="sa-card-sub">Sales and actions unfolding across all stores, newest first.</p>
                    </div>
                    <a href="<?= saUrl('activity-logs') ?>" class="btn btn-light btn-sm border">Full audit log</a>
                </div>
                <?php if (empty($feed)): ?>
                    <div class="sa-empty"><div class="ico"><i class="ti ti-inbox"></i></div><p class="mb-0">No activity recorded yet — the platform is quiet.</p></div>
                <?php else: ?>
                    <div class="sa-feed">
                        <?php foreach ($feed as $f): ?>
                            <div class="sa-feed-item">
                                <?php if ($f['kind'] === 'order'): ?>
                                    <span class="sa-feed-ico" style="background:color-mix(in srgb,#059669 14%,transparent);color:var(--sa-green)"><i class="ti ti-shopping-cart"></i></span>
                                    <span><span class="who"><?= htmlspecialchars($f['title']) ?></span><br><span class="what"><?= htmlspecialchars($f['sub']) ?></span><span class="when d-block"><?= date('M d, H:i', $f['ts']) ?></span></span>
                                    <span class="amt">+KES <?= number_format($f['amt'], 0) ?></span>
                                <?php else: ?>
                                    <span class="sa-feed-ico" style="background:color-mix(in srgb,#4f46e5 13%,transparent);color:#6366f1"><i class="ti ti-bolt"></i></span>
                                    <span><span class="who"><?= htmlspecialchars($f['title']) ?></span> <span class="what"><?= htmlspecialchars(mb_strimwidth($f['sub'], 0, 90, '…')) ?></span><span class="when d-block"><?= date('M d, H:i', $f['ts']) ?> · <?= htmlspecialchars($f['by'] ?? 'Admin') ?></span></span>
                                    <span class="sa-pill ms-auto"><?= htmlspecialchars($f['type'] ?? 'action') ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="sa-card sa-card-pad h-100">
                <div class="sa-card-head">
                    <div>
                        <h5 class="sa-card-title"><i class="ti ti-mail text-info"></i>Latest messages</h5>
                        <p class="sa-card-sub">From customers &amp; the public.</p>
                    </div>
                    <a href="<?= saUrl('messages') ?>" class="btn btn-light btn-sm border">Inbox</a>
                </div>
                <?php if (empty($latestMessages)): ?>
                    <div class="sa-empty" style="padding:22px 8px"><div class="ico"><i class="ti ti-mail-check"></i></div><p class="mb-0 small">Inbox zero. Nothing waiting.</p></div>
                <?php else: ?>
                    <?php foreach ($latestMessages as $i => $m): ?>
                        <a href="<?= saUrl('messages') ?>" class="sa-attn-item mb-2 text-decoration-none">
                            <span class="sa-tenant-ava" style="--ava-grad:<?= $avaGrads[$i % count($avaGrads)] ?>;width:40px;height:40px"><?= saInitialsOf($m['name']) ?></span>
                            <span style="min-width:0">
                                <span class="t d-block text-truncate"><?= htmlspecialchars($m['name']) ?></span>
                                <span class="d d-block text-truncate"><?= htmlspecialchars(mb_strimwidth($m['message'] ?? '', 0, 64, '…')) ?></span>
                                <span class="d" style="font-size:11.5px"><?= date('M d, H:i', strtotime($m['created_at'])) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="sa-card sa-card-pad h-100">
                <div class="sa-card-head">
                    <div>
                        <h5 class="sa-card-title"><i class="ti ti-id-badge" style="color:var(--sa-amber)"></i>Sender ID queue</h5>
                        <p class="sa-card-sub">Tags awaiting approval.</p>
                    </div>
                    <a href="<?= saUrl('sender-ids') ?>" class="btn btn-light btn-sm border">View all</a>
                </div>
                <?php if (empty($pendingSenderReqs)): ?>
                    <div class="sa-empty" style="padding:22px 8px"><div class="ico"><i class="ti ti-circle-check"></i></div><h6 class="fw-bold mb-1" style="color:var(--sa-text)">Queue clear</h6><p class="mb-0 small">Every Sender ID has been reviewed.</p></div>
                <?php else: ?>
                    <?php foreach ($pendingSenderReqs as $sr): ?>
                        <div class="sa-attn-item mb-2">
                            <span class="sa-attn-icon" style="background:color-mix(in srgb,#d97706 15%,transparent);color:var(--sa-amber)"><i class="ti ti-hash"></i></span>
                            <span style="min-width:0"><span class="t d-block text-truncate font-monospace"><?= htmlspecialchars($sr['sender_id']) ?></span><span class="d d-block text-truncate"><?= htmlspecialchars($sr['tenant_name'] ?? 'Merchant') ?></span></span>
                            <a href="<?= saUrl('sender-ids') ?>" class="btn btn-primary btn-sm ms-auto">Review</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div class="mt-3 pt-3 border-top d-flex justify-content-between small" style="color:var(--sa-text-2)">
                    <span>SMS sent (all-time)</span><strong style="color:var(--sa-text)"><?= number_format((int)$intel['total_sms_sent']) ?></strong>
                </div>
                <div class="d-flex justify-content-between small" style="color:var(--sa-text-2)">
                    <span>Sent today</span><strong style="color:var(--sa-text)"><?= number_format((int)$intel['sms_today']) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== RECENT BUSINESSES ===== -->
    <div class="sa-card sa-card-pad" id="saMoneyFlow">
        <div class="sa-card-head">
            <div>
                <h5 class="sa-card-title"><i class="ti ti-building-store"></i>Recently onboarded businesses</h5>
                <p class="sa-card-sub">Newest merchants and the footprint they're building.</p>
            </div>
            <a href="<?= saUrl('tenants') ?>" class="btn btn-primary btn-sm">Full business directory <i class="ti ti-arrow-right ms-1"></i></a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Business</th><th>Owner</th><th>Status</th><th>Catalog</th><th>Orders</th><th>GMV</th><th>Joined</th><th class="text-end">Control</th></tr></thead>
                <tbody>
                <?php foreach ($latestTenants as $ti => $t): ?>
                    <tr>
                        <td><div class="sa-tenant-cell"><span class="sa-tenant-ava" style="--ava-grad:<?= $avaGrads[$ti % count($avaGrads)] ?>"><?= saInitialsOf($t['name']) ?></span><span><strong class="d-block"><?= htmlspecialchars($t['name']) ?></strong><small><?= htmlspecialchars($t['country'] ?: 'KE') ?> · <?= htmlspecialchars($t['currency'] ?: 'KES') ?></small></span></div></td>
                        <td><div><?= htmlspecialchars($t['email'] ?: 'No email') ?></div><small><?= htmlspecialchars($t['phone'] ?: 'No phone') ?></small></td>
                        <td><?php if ($t['status'] === 'active'): ?><span class="sa-pill green"><i class="ti ti-check"></i> Active</span><?php elseif ($t['status'] === 'suspended'): ?><span class="sa-pill red"><i class="ti ti-ban"></i> Suspended</span><?php else: ?><span class="sa-pill amber"><?= htmlspecialchars(ucfirst($t['status'] ?: 'Pending')) ?></span><?php endif; ?></td>
                        <td><span class="sa-pill"><?= number_format($t['product_count']) ?> items</span></td>
                        <td><span class="sa-pill green"><?= number_format($t['order_count']) ?> sales</span></td>
                        <td><strong style="color:var(--sa-text)">KES <?= number_format((float)$t['order_gmv'], 0) ?></strong></td>
                        <td class="small"><?= date('M d, Y', strtotime($t['created_at'])) ?></td>
                        <td class="text-end">
                            <button class="btn btn-light btn-sm border" onclick="impersonateTenant(<?= (int)$t['id'] ?>, '<?= addslashes($t['name']) ?>')" title="Ghost login"><i class="ti ti-login"></i></button>
                            <?php if ($t['status'] === 'suspended'): ?>
                                <button class="btn btn-success btn-sm" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'activate', '<?= addslashes($t['name']) ?>')" title="Activate"><i class="ti ti-check"></i></button>
                            <?php else: ?>
                                <button class="btn btn-outline-danger btn-sm" onclick="setTenantStatus(<?= (int)$t['id'] ?>, 'suspend', '<?= addslashes($t['name']) ?>')" title="Suspend"><i class="ti ti-ban"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  var mc = <?= json_encode($intel['module_counts']) ?>;
  var series = [mc.products || 0, mc.invoices || 0, mc.orders || 0, (mc.sms || 0) + 1, (mc.projects || 0) + (mc.employees || 0)];
  var chart = null;
  function render(theme) {
    var el = document.querySelector('#featureAdoptionDonut');
    if (!el || typeof ApexCharts === 'undefined') return;
    if (chart) { chart.destroy(); chart = null; }
    var t = window.saChartTokens ? window.saChartTokens() : { fore: '#64748b', grid: '#e6ebf5' };
    chart = new ApexCharts(el, {
      series: series,
      chart: { type: 'donut', height: 252, fontFamily: 'inherit', foreColor: t.fore, animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches } },
      labels: ['Catalog', 'CRM Invoicing', 'POS Sales', 'Bulk SMS', 'HR & Projects'],
      colors: ['#4f46e5', '#059669', '#d97706', '#0891b2', '#7c3aed'],
      stroke: { width: 3, colors: [t.dark ? '#0d1626' : '#ffffff'] },
      plotOptions: {
        pie: {
          donut: {
            size: '68%',
            labels: {
              show: true,
              value: {
                fontSize: '22px', fontWeight: 800, offsetY: 6,
                formatter: function (v) { return Number(v).toLocaleString(); }
              },
              total: {
                show: true, label: 'Operations', fontSize: '12px',
                formatter: function () { return series.reduce(function (a, b) { return a + b; }, 0).toLocaleString(); }
              }
            }
          }
        }
      },
      dataLabels: { enabled: false },
      legend: { position: 'bottom', fontSize: '12.5px', markers: { size: 7, radius: 4 }, itemMargin: { horizontal: 7 } },
      tooltip: { theme: t.dark ? 'dark' : 'light' }
    });
    chart.render();
  }
  if (window.saRegisterChart) window.saRegisterChart(render); else render(document.documentElement.getAttribute('data-bs-theme'));
})();
</script>
