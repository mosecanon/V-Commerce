<?php
/**
 * V-Commerce - Service Operations & Financial Reports
 * Comprehensive reporting for Service & Repair businesses:
 * - Sales & Revenue Collected (Weekly, Monthly, Yearly, Custom)
 * - Complete Payments Audit Ledger (Who paid, when, payment method, cashier)
 * - Uncollected Items & Pickup Aging Report
 * - Outstanding Balances & Partial Payments Receivables
 * - Top Service Offerings & Revenue by Category
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter parameters
$period   = trim($_GET['period'] ?? 'month'); // 'today', 'week', 'month', 'year', 'custom', 'all'
$fromDate = trim($_GET['from_date'] ?? '');
$toDate   = trim($_GET['to_date'] ?? '');
$activeTab = trim($_GET['tab'] ?? 'overview'); // 'overview', 'payments', 'uncollected', 'balances', 'services'

// Compute Date Bounds
switch ($period) {
    case 'today':
        $startDate   = date('Y-m-d 00:00:00');
        $endDate     = date('Y-m-d 23:59:59');
        $periodLabel = "Today (" . date('d M Y') . ")";
        $groupFormat = '%Y-%m-%d';
        break;

    case 'week':
        $startDate   = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $endDate     = date('Y-m-d 23:59:59', strtotime('sunday this week'));
        $periodLabel = "This Week (" . date('d M', strtotime($startDate)) . " - " . date('d M Y', strtotime($endDate)) . ")";
        $groupFormat = '%Y-%m-%d';
        break;

    case 'year':
        $startDate   = date('Y-01-01 00:00:00');
        $endDate     = date('Y-12-31 23:59:59');
        $periodLabel = "This Year (" . date('Y') . ")";
        $groupFormat = '%Y-%m';
        break;

    case 'custom':
        if (!empty($fromDate) && !empty($toDate)) {
            $startDate   = date('Y-m-d 00:00:00', strtotime($fromDate));
            $endDate     = date('Y-m-d 23:59:59', strtotime($toDate));
            $periodLabel = date('d M Y', strtotime($startDate)) . " to " . date('d M Y', strtotime($endDate));
        } else {
            $startDate   = date('Y-m-01 00:00:00');
            $endDate     = date('Y-m-t 23:59:59');
            $periodLabel = "This Month (" . date('F Y') . ")";
            $period      = 'month';
        }
        $groupFormat = '%Y-%m-%d';
        break;

    case 'all':
        $startDate   = '2020-01-01 00:00:00';
        $endDate     = '2030-12-31 23:59:59';
        $periodLabel = "All Time";
        $groupFormat = '%Y-%m';
        break;

    case 'month':
    default:
        $period      = 'month';
        $startDate   = date('Y-m-01 00:00:00');
        $endDate     = date('Y-m-t 23:59:59');
        $periodLabel = "This Month (" . date('F Y') . ")";
        $groupFormat = '%Y-%m-%d';
        break;
}

// ----------------------------------------------------------------------
// 1. TOP METRICS IN SELECTED PERIOD
// ----------------------------------------------------------------------
// Job cards created in period
$stmtJobTotals = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(grand_total), 0) as total_invoiced,
        COALESCE(SUM(deposit_paid), 0) as total_deposits_on_jobs,
        COALESCE(SUM(balance_due), 0) as total_uncollected_on_jobs,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_jobs,
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_in_full_jobs,
        SUM(CASE WHEN payment_status = 'partial' THEN 1 ELSE 0 END) as partial_paid_jobs,
        SUM(CASE WHEN payment_status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_jobs
    FROM job_cards 
    WHERE tenant_id = ? AND created_at BETWEEN ? AND ?
");
$stmtJobTotals->execute([$tenant_id, $startDate, $endDate]);
$jobTotals = $stmtJobTotals->fetch(PDO::FETCH_ASSOC);

// Actual cash & payment transactions collected in period
$stmtPaymentsTotals = $pdo->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(amount), 0) as total_money_collected
    FROM job_card_payments
    WHERE tenant_id = ? AND created_at BETWEEN ? AND ?
");
$stmtPaymentsTotals->execute([$tenant_id, $startDate, $endDate]);
$payTotals = $stmtPaymentsTotals->fetch(PDO::FETCH_ASSOC);

// Uncollected items currently sitting ready for pickup (active snapshot)
$stmtUncollectedSnap = $pdo->prepare("
    SELECT 
        COUNT(*) as uncollected_count,
        COALESCE(SUM(balance_due), 0) as uncollected_balance,
        COALESCE(SUM(deposit_paid), 0) as uncollected_partial_paid,
        COALESCE(SUM(grand_total), 0) as uncollected_total_val
    FROM job_cards 
    WHERE tenant_id = ? AND status = 'ready'
");
$stmtUncollectedSnap->execute([$tenant_id]);
$uncollectedSnap = $stmtUncollectedSnap->fetch(PDO::FETCH_ASSOC);

// Total active outstanding receivables across entire shop
$stmtReceivables = $pdo->prepare("
    SELECT 
        COUNT(*) as debtor_jobs_count,
        COALESCE(SUM(balance_due), 0) as total_debt_due,
        COALESCE(SUM(deposit_paid), 0) as total_partially_collected
    FROM job_cards 
    WHERE tenant_id = ? AND balance_due > 0.001 AND status != 'cancelled'
");
$stmtReceivables->execute([$tenant_id]);
$receivablesSnap = $stmtReceivables->fetch(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 2. PAYMENT METHODS BREAKDOWN IN PERIOD
// ----------------------------------------------------------------------
$stmtPayMethods = $pdo->prepare("
    SELECT 
        payment_method, 
        COUNT(*) as transaction_count, 
        COALESCE(SUM(amount), 0) as total_amount
    FROM job_card_payments
    WHERE tenant_id = ? AND created_at BETWEEN ? AND ?
    GROUP BY payment_method
    ORDER BY total_amount DESC
");
$stmtPayMethods->execute([$tenant_id, $startDate, $endDate]);
$payMethods = $stmtPayMethods->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 3. PERIODIC BREAKDOWN (Grouped by Day or Month)
// ----------------------------------------------------------------------
$stmtPeriodic = $pdo->prepare("
    SELECT 
        DATE_FORMAT(p.created_at, '{$groupFormat}') as period_bucket,
        COUNT(DISTINCT p.id) as payment_count,
        COALESCE(SUM(p.amount), 0) as money_collected
    FROM job_card_payments p
    WHERE p.tenant_id = ? AND p.created_at BETWEEN ? AND ?
    GROUP BY period_bucket
    ORDER BY period_bucket DESC
");
$stmtPeriodic->execute([$tenant_id, $startDate, $endDate]);
$periodicRows = $stmtPeriodic->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 4. PAYMENTS AUDIT LEDGER (Who paid, when, method, cashier)
// ----------------------------------------------------------------------
$stmtLedger = $pdo->prepare("
    SELECT 
        p.*, 
        j.job_number, j.uuid as job_uuid, j.item_name, j.grand_total as job_grand_total, j.balance_due as job_current_balance,
        c.name as customer_name, c.phone as customer_phone,
        u.name as cashier_name
    FROM job_card_payments p
    LEFT JOIN job_cards j ON p.job_card_id = j.id
    LEFT JOIN customers c ON p.customer_id = c.id
    LEFT JOIN users u ON p.received_by = u.id
    WHERE p.tenant_id = ? AND p.created_at BETWEEN ? AND ?
    ORDER BY p.created_at DESC
");
$stmtLedger->execute([$tenant_id, $startDate, $endDate]);
$paymentsLedger = $stmtLedger->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 5. UNCOLLECTED ITEMS / READY FOR PICKUP REPORT
// ----------------------------------------------------------------------
$stmtReadyItems = $pdo->prepare("
    SELECT 
        j.*, 
        c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
        u.name as technician_name,
        DATEDIFF(NOW(), COALESCE(j.completed_date, j.updated_at)) as days_ready,
        DATEDIFF(NOW(), j.created_at) as days_in_shop
    FROM job_cards j
    LEFT JOIN customers c ON j.customer_id = c.id
    LEFT JOIN users u ON j.assigned_to = u.id
    WHERE j.tenant_id = ? AND j.status = 'ready'
    ORDER BY j.completed_date ASC, j.id ASC
");
$stmtReadyItems->execute([$tenant_id]);
$uncollectedItems = $stmtReadyItems->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 6. OUTSTANDING BALANCES & PARTIAL PAYMENTS
// ----------------------------------------------------------------------
$stmtBalances = $pdo->prepare("
    SELECT 
        j.*, 
        c.name as customer_name, c.phone as customer_phone,
        s.name as stage_name, s.color as stage_color
    FROM job_cards j
    LEFT JOIN customers c ON j.customer_id = c.id
    LEFT JOIN service_stages s ON j.stage_id = s.id
    WHERE j.tenant_id = ? AND j.balance_due > 0.001 AND j.status != 'cancelled'
    ORDER BY j.balance_due DESC
");
$stmtBalances->execute([$tenant_id]);
$balanceJobs = $stmtBalances->fetchAll(PDO::FETCH_ASSOC);

// ----------------------------------------------------------------------
// 7. SERVICES BREAKDOWN IN PERIOD
// ----------------------------------------------------------------------
$stmtServicesPerf = $pdo->prepare("
    SELECT 
        i.name, i.item_type,
        COUNT(*) as times_ordered,
        COALESCE(SUM(i.quantity), 0) as total_volume,
        COALESCE(SUM(i.subtotal), 0) as total_revenue,
        COALESCE(AVG(i.unit_price), 0) as average_rate
    FROM job_card_items i
    INNER JOIN job_cards j ON i.job_card_id = j.id
    WHERE j.tenant_id = ? AND j.created_at BETWEEN ? AND ?
    GROUP BY i.name, i.item_type
    ORDER BY total_revenue DESC
    LIMIT 30
");
$stmtServicesPerf->execute([$tenant_id, $startDate, $endDate]);
$servicesPerformance = $stmtServicesPerf->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Page Header -->
        <div class="page-header mb-3">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-chart-bar text-primary me-2"></i>Service Operations &amp; Financial Reports</h4>
                    <h6>Track revenue collections, payment audit trail, uncollected items &amp; outstanding balances</h6>
                </div>
            </div>
            <div class="page-btn d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                    <i class="ti ti-printer me-1"></i>Print Report
                </button>
                <a href="<?= url('job-cards') ?>" class="btn btn-outline-secondary">
                    <i class="ti ti-clipboard-list me-1"></i>Job Cards
                </a>
                <a href="<?= url('service-dashboard') ?>" class="btn btn-primary">
                    <i class="ti ti-layout-kanban me-1"></i>Pipeline Board
                </a>
            </div>
        </div>

        <!-- Period Filter Toolbar Card -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?= url('service-reports') ?>" id="reportFilterForm" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" id="activeTabInput" value="<?= htmlspecialchars($activeTab) ?>">
                    
                    <!-- Pre-set Period Buttons -->
                    <div class="col-lg-6 col-12">
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <a href="<?= url('service-reports?period=today&tab=' . urlencode($activeTab)) ?>" class="btn <?= $period === 'today' ? 'btn-primary' : 'btn-outline-secondary' ?>">Today</a>
                            <a href="<?= url('service-reports?period=week&tab=' . urlencode($activeTab)) ?>" class="btn <?= $period === 'week' ? 'btn-primary' : 'btn-outline-secondary' ?>">This Week</a>
                            <a href="<?= url('service-reports?period=month&tab=' . urlencode($activeTab)) ?>" class="btn <?= $period === 'month' ? 'btn-primary' : 'btn-outline-secondary' ?>">This Month</a>
                            <a href="<?= url('service-reports?period=year&tab=' . urlencode($activeTab)) ?>" class="btn <?= $period === 'year' ? 'btn-primary' : 'btn-outline-secondary' ?>">This Year</a>
                            <a href="<?= url('service-reports?period=all&tab=' . urlencode($activeTab)) ?>" class="btn <?= $period === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">All Time</a>
                        </div>
                    </div>

                    <!-- Custom Date Range -->
                    <div class="col-lg-2 col-sm-6">
                        <input type="date" name="from_date" id="filterFromDate" class="form-control form-control-sm" value="<?= htmlspecialchars($fromDate ?: date('Y-m-01', strtotime($startDate))) ?>" title="Start Date">
                    </div>
                    <div class="col-lg-2 col-sm-6">
                        <input type="date" name="to_date" id="filterToDate" class="form-control form-control-sm" value="<?= htmlspecialchars($toDate ?: date('Y-m-d', strtotime($endDate))) ?>" title="End Date">
                    </div>
                    <div class="col-lg-2 col-12 d-flex gap-1">
                        <button type="submit" name="period" value="custom" class="btn btn-sm btn-outline-primary flex-fill">
                            <i class="ti ti-filter me-1"></i>Apply Filter
                        </button>
                        <a href="<?= url('service-reports?period=month') ?>" class="btn btn-sm btn-outline-secondary" title="Reset">
                            <i class="ti ti-rotate"></i>
                        </a>
                    </div>
                </form>
                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between font-12 text-muted">
                    <span><i class="ti ti-calendar-event me-1 text-primary"></i>Active Reporting Period: <strong class="text-dark"><?= htmlspecialchars($periodLabel) ?></strong></span>
                    <span><i class="ti ti-clock me-1"></i>Generated at <?= date('d M Y, H:i A') ?></span>
                </div>
            </div>
        </div>

        <!-- 4 Top Executive KPI Cards -->
        <div class="row g-3 mb-4">
            <!-- 1. Money Collected -->
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Money Collected in Period</span>
                            <h3 class="fw-bold mb-0 text-success">KES <?= number_format((float)($payTotals['total_money_collected'] ?? 0), 2) ?></h3>
                            <span class="font-11 text-muted"><?= (int)($payTotals['total_transactions'] ?? 0) ?> payment transactions</span>
                        </div>
                        <div class="rounded-3 p-3 bg-success-subtle text-success">
                            <i class="ti ti-cash fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Total Invoiced / Work Orders -->
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Work Orders Billed</span>
                            <h3 class="fw-bold mb-0 text-primary">KES <?= number_format((float)($jobTotals['total_invoiced'] ?? 0), 2) ?></h3>
                            <span class="font-11 text-muted"><?= (int)($jobTotals['total_orders'] ?? 0) ?> jobs intake (<?= (int)($jobTotals['delivered_jobs'] ?? 0) ?> delivered)</span>
                        </div>
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                            <i class="ti ti-file-invoice fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Uncollected Items Ready for Pickup -->
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100 border-start border-warning border-3">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Uncollected Items (Ready)</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= (int)($uncollectedSnap['uncollected_count'] ?? 0) ?> Items</h3>
                            <span class="font-11 text-danger fw-semibold">KES <?= number_format((float)($uncollectedSnap['uncollected_balance'] ?? 0), 2) ?> pending collection</span>
                        </div>
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning">
                            <i class="ti ti-package fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Total Shop Outstanding Receivables -->
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0 h-100 border-start border-danger border-3">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-medium">Total Shop Receivables</span>
                            <h3 class="fw-bold mb-0 text-danger">KES <?= number_format((float)($receivablesSnap['total_debt_due'] ?? 0), 2) ?></h3>
                            <span class="font-11 text-muted">Across <?= (int)($receivablesSnap['debtor_jobs_count'] ?? 0) ?> unpaid/partial jobs</span>
                        </div>
                        <div class="rounded-3 p-3 bg-danger-subtle text-danger">
                            <i class="ti ti-alert-triangle fs-24"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="card shadow-sm border-0 rounded-3 mb-3">
            <div class="card-header bg-white border-bottom p-2">
                <ul class="nav nav-pills card-header-pills gap-1" id="reportTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'overview' ? 'active' : '' ?>" id="tab-overview-btn" data-bs-toggle="pill" href="#tab-overview" role="tab">
                            <i class="ti ti-chart-pie me-1"></i>Revenue Overview
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'payments' ? 'active' : '' ?>" id="tab-payments-btn" data-bs-toggle="pill" href="#tab-payments" role="tab">
                            <i class="ti ti-receipt-2 me-1"></i>Payments Ledger (<?= count($paymentsLedger) ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'uncollected' ? 'active' : '' ?>" id="tab-uncollected-btn" data-bs-toggle="pill" href="#tab-uncollected" role="tab">
                            <i class="ti ti-package me-1 text-warning"></i>Uncollected Items (<?= count($uncollectedItems) ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'balances' ? 'active' : '' ?>" id="tab-balances-btn" data-bs-toggle="pill" href="#tab-balances" role="tab">
                            <i class="ti ti-wallet me-1 text-danger"></i>Outstanding Balances (<?= count($balanceJobs) ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'services' ? 'active' : '' ?>" id="tab-services-btn" data-bs-toggle="pill" href="#tab-services" role="tab">
                            <i class="ti ti-tools me-1"></i>Top Services (<?= count($servicesPerformance) ?>)
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-0">
                <div class="tab-content" id="reportTabsContent">

                    <!-- ==========================================
                         TAB 1: REVENUE OVERVIEW & PERIODIC TRENDS
                         ========================================== -->
                    <div class="tab-pane fade <?= $activeTab === 'overview' ? 'show active' : '' ?> p-3" id="tab-overview" role="tabpanel">
                        <div class="row g-3">
                            <!-- Periodic Breakdown Table -->
                            <div class="col-lg-8 col-12">
                                <div class="card border rounded-3 h-100">
                                    <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-calendar-stats text-primary me-2"></i>Collections Breakdown by <?= $period === 'year' ? 'Month' : 'Date' ?></h6>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportTableToCSV('periodicTable', 'service_collections_<?= $period ?>.csv')">
                                            <i class="ti ti-download me-1"></i>CSV
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0" id="periodicTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th><?= $period === 'year' ? 'Month' : 'Date' ?></th>
                                                    <th class="text-center">Payments</th>
                                                    <th class="text-end">Total Collected</th>
                                                    <th class="text-end" style="width: 150px;">Share</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($periodicRows)): ?>
                                                    <tr><td colspan="4" class="text-center py-4 text-muted">No payment collections recorded in this period.</td></tr>
                                                <?php else: 
                                                    $totalSum = array_sum(array_column($periodicRows, 'money_collected'));
                                                    foreach ($periodicRows as $row):
                                                        $pct = $totalSum > 0 ? (($row['money_collected'] / $totalSum) * 100) : 0;
                                                        $dateDisp = $period === 'year' ? date('F Y', strtotime($row['period_bucket'] . '-01')) : date('D, d M Y', strtotime($row['period_bucket']));
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold text-dark"><?= $dateDisp ?></td>
                                                        <td class="text-center"><span class="badge bg-light text-dark border font-11"><?= $row['payment_count'] ?> txns</span></td>
                                                        <td class="text-end fw-bold text-success font-monospace">KES <?= number_format($row['money_collected'], 2) ?></td>
                                                        <td class="text-end">
                                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                                <div class="progress flex-fill" style="height: 6px;">
                                                                    <div class="progress-bar bg-success" style="width: <?= number_format($pct, 1) ?>%;"></div>
                                                                </div>
                                                                <small class="font-11 text-muted" style="min-width: 40px;"><?= number_format($pct, 1) ?>%</small>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; endif; ?>
                                            </tbody>
                                            <?php if (!empty($periodicRows)): ?>
                                            <tfoot class="table-light fw-bold">
                                                <tr>
                                                    <td>Total Collections</td>
                                                    <td class="text-center"><?= array_sum(array_column($periodicRows, 'payment_count')) ?> txns</td>
                                                    <td class="text-end text-success font-monospace">KES <?= number_format($totalSum, 2) ?></td>
                                                    <td class="text-end">100.0%</td>
                                                </tr>
                                            </tfoot>
                                            <?php endif; ?>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Channels Breakdown -->
                            <div class="col-lg-4 col-12">
                                <div class="card border rounded-3 mb-3">
                                    <div class="card-header bg-light py-2 px-3">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-wallet text-success me-2"></i>Payment Channels</h6>
                                    </div>
                                    <div class="card-body p-3">
                                        <?php if (empty($payMethods)): ?>
                                            <div class="text-muted text-center py-3 small">No transactions recorded.</div>
                                        <?php else:
                                            $totPay = array_sum(array_column($payMethods, 'total_amount'));
                                            foreach ($payMethods as $pm):
                                                $pct = $totPay > 0 ? (($pm['total_amount'] / $totPay) * 100) : 0;
                                                $icon = match($pm['payment_method']) {
                                                    'mpesa' => '📱 M-Pesa',
                                                    'cash'  => '💵 Cash',
                                                    'card'  => '💳 Card',
                                                    'bank'  => '🏦 Bank',
                                                    default => '💰 ' . ucfirst($pm['payment_method'])
                                                };
                                        ?>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-semibold text-dark fs-13"><?= $icon ?></span>
                                                    <span class="fw-bold text-success font-monospace font-12">KES <?= number_format($pm['total_amount'], 2) ?></span>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar bg-success" style="width: <?= number_format($pct, 1) ?>%;"></div>
                                                </div>
                                                <div class="d-flex justify-content-between font-11 text-muted mt-1">
                                                    <span><?= $pm['transaction_count'] ?> payments</span>
                                                    <span><?= number_format($pct, 1) ?>% of collections</span>
                                                </div>
                                            </div>
                                        <?php endforeach; endif; ?>
                                    </div>
                                </div>

                                <!-- Job Cards Payment Health -->
                                <div class="card border rounded-3">
                                    <div class="card-header bg-light py-2 px-3">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-stethoscope text-primary me-2"></i>Job Payment Health</h6>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between py-2 border-bottom">
                                            <span class="text-muted font-13"><i class="ti ti-check text-success me-1"></i>Paid in Full:</span>
                                            <span class="fw-bold text-success"><?= (int)($jobTotals['paid_in_full_jobs'] ?? 0) ?> jobs</span>
                                        </div>
                                        <div class="d-flex justify-content-between py-2 border-bottom">
                                            <span class="text-muted font-13"><i class="ti ti-clock text-warning me-1"></i>Partially Paid:</span>
                                            <span class="fw-bold text-warning"><?= (int)($jobTotals['partial_paid_jobs'] ?? 0) ?> jobs</span>
                                        </div>
                                        <div class="d-flex justify-content-between py-2">
                                            <span class="text-muted font-13"><i class="ti ti-x text-danger me-1"></i>Unpaid (Zero Deposit):</span>
                                            <span class="fw-bold text-danger"><?= (int)($jobTotals['unpaid_jobs'] ?? 0) ?> jobs</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==========================================
                         TAB 2: PAYMENTS AUDIT LEDGER (Who paid, when, method)
                         ========================================== -->
                    <div class="tab-pane fade <?= $activeTab === 'payments' ? 'show active' : '' ?> p-3" id="tab-payments" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-receipt-2 text-primary me-2"></i>All Payment Collections Ledger</h6>
                                <span class="badge bg-success-subtle text-success border border-success-subtle font-11"><?= count($paymentsLedger) ?> Payments</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="paymentsSearch" class="form-control form-control-sm" placeholder="Search customer, job #, ref..." style="width: 220px;" onkeyup="filterLedger()">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportTableToCSV('paymentsLedgerTable', 'service_payments_ledger.csv')">
                                    <i class="ti ti-download me-1"></i>Export CSV
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="paymentsLedgerTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date &amp; Time</th>
                                        <th>Job Card #</th>
                                        <th>Who Paid (Customer)</th>
                                        <th>Item / Work Order</th>
                                        <th>Type</th>
                                        <th>Payment Method</th>
                                        <th class="text-end">Amount Paid</th>
                                        <th>Received By</th>
                                        <th>Reference / Notes</th>
                                        <th class="text-end" style="width: 80px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($paymentsLedger)): ?>
                                        <tr><td colspan="10" class="text-center py-5 text-muted">No payments recorded in this period.</td></tr>
                                    <?php else:
                                        foreach ($paymentsLedger as $p):
                                            $typeBadge = match($p['payment_type']) {
                                                'deposit'         => '<span class="badge bg-primary-subtle text-primary border font-11">Intake Deposit</span>',
                                                'full_settlement' => '<span class="badge bg-success-subtle text-success border font-11">Full Settle</span>',
                                                default           => '<span class="badge bg-info-subtle text-info border font-11">Installment</span>'
                                            };

                                            $methodBadge = match($p['payment_method']) {
                                                'mpesa' => '<span class="badge bg-success-subtle text-success border font-11">📱 M-Pesa</span>',
                                                'card'  => '<span class="badge bg-info-subtle text-info border font-11">💳 Card</span>',
                                                'bank'  => '<span class="badge bg-primary-subtle text-primary border font-11">🏦 Bank</span>',
                                                default => '<span class="badge bg-light text-dark border font-11">💵 Cash</span>'
                                            };
                                    ?>
                                        <tr class="ledger-row" data-search="<?= strtolower(htmlspecialchars($p['job_number'] . ' ' . $p['customer_name'] . ' ' . $p['customer_phone'] . ' ' . $p['reference'] . ' ' . $p['notes'])) ?>">
                                            <!-- Date -->
                                            <td>
                                                <div class="fw-semibold text-dark font-12"><?= date('d M Y', strtotime($p['created_at'])) ?></div>
                                                <small class="text-muted font-11"><i class="ti ti-clock me-1"></i><?= date('h:i A', strtotime($p['created_at'])) ?></small>
                                            </td>

                                            <!-- Job # -->
                                            <td>
                                                <a href="javascript:void(0);" onclick="viewJobDetails('<?= $p['job_uuid'] ?>')" class="fw-bold font-monospace text-primary text-decoration-none">
                                                    <?= htmlspecialchars($p['job_number']) ?>
                                                </a>
                                            </td>

                                            <!-- Customer -->
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($p['customer_name'] ?? 'Walk-in') ?></div>
                                                <small class="text-muted font-11"><?= htmlspecialchars($p['customer_phone'] ?: 'No Phone') ?></small>
                                            </td>

                                            <!-- Item -->
                                            <td>
                                                <span class="text-dark font-12"><?= htmlspecialchars($p['item_name']) ?></span>
                                            </td>

                                            <!-- Payment Type -->
                                            <td><?= $typeBadge ?></td>

                                            <!-- Payment Method -->
                                            <td><?= $methodBadge ?></td>

                                            <!-- Amount -->
                                            <td class="text-end fw-bold text-success font-monospace fs-13">
                                                KES <?= number_format($p['amount'], 2) ?>
                                            </td>

                                            <!-- Received By -->
                                            <td>
                                                <span class="font-12 text-muted"><i class="ti ti-user me-1"></i><?= htmlspecialchars($p['cashier_name'] ?: 'Staff') ?></span>
                                            </td>

                                            <!-- Reference / Notes -->
                                            <td>
                                                <span class="font-11 text-muted"><?= htmlspecialchars($p['reference'] ?: ($p['notes'] ?: '-')) ?></span>
                                            </td>

                                            <!-- Action -->
                                            <td class="text-end">
                                                <button type="button" class="btn btn-outline-secondary btn-icon btn-sm" onclick="viewJobDetails('<?= $p['job_uuid'] ?>')" title="View Job Card">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ==========================================
                         TAB 3: UNCOLLECTED ITEMS / READY FOR PICKUP REPORT
                         ========================================== -->
                    <div class="tab-pane fade <?= $activeTab === 'uncollected' ? 'show active' : '' ?> p-3" id="tab-uncollected" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-package text-warning me-2"></i>Uncollected Items Ready for Customer Collection</h6>
                                <p class="small text-muted mb-0">Jobs finished, inspected, and ready on shelves/racks waiting for customer pickup and final balance payment.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="uncollectedSearch" class="form-control form-control-sm" placeholder="Search customer, item, tag..." style="width: 220px;" onkeyup="filterUncollected()">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportTableToCSV('uncollectedItemsTable', 'uncollected_ready_items.csv')">
                                    <i class="ti ti-download me-1"></i>Export CSV
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="uncollectedItemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Job #</th>
                                        <th>Customer &amp; Contact</th>
                                        <th>Item / Asset</th>
                                        <th>Tag / Serial</th>
                                        <th>Aging (Ready Days)</th>
                                        <th>Promised Date</th>
                                        <th class="text-end">Total Billed</th>
                                        <th class="text-end">Deposit Paid</th>
                                        <th class="text-end">Balance Due</th>
                                        <th class="text-end" style="width: 140px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($uncollectedItems)): ?>
                                        <tr>
                                            <td colspan="10" class="text-center py-5 text-muted">
                                                <i class="ti ti-circle-check fs-36 text-success d-block mb-2"></i>
                                                <h6>No Uncollected Items!</h6>
                                                <p class="small mb-0">All finished jobs have been picked up and delivered.</p>
                                            </td>
                                        </tr>
                                    <?php else:
                                        foreach ($uncollectedItems as $ui):
                                            $daysReady = (int)$ui['days_ready'];
                                            $agingBadge = match(true) {
                                                $daysReady > 14 => '<span class="badge bg-danger text-white font-11"><i class="ti ti-alert-circle me-1"></i>' . $daysReady . ' days ready</span>',
                                                $daysReady > 7  => '<span class="badge bg-warning text-dark font-11"><i class="ti ti-clock me-1"></i>' . $daysReady . ' days ready</span>',
                                                default         => '<span class="badge bg-success-subtle text-success border border-success-subtle font-11">' . max(0, $daysReady) . ' days ready</span>'
                                            };
                                            $cleanPhone = preg_replace('/[^0-9]/', '', $ui['customer_phone'] ?? '');
                                    ?>
                                        <tr class="uncollected-row" data-search="<?= strtolower(htmlspecialchars($ui['job_number'] . ' ' . $ui['customer_name'] . ' ' . $ui['customer_phone'] . ' ' . $ui['item_name'] . ' ' . $ui['item_identifier'])) ?>">
                                            <!-- Job # -->
                                            <td>
                                                <a href="javascript:void(0);" onclick="viewJobDetails('<?= $ui['uuid'] ?>')" class="fw-bold font-monospace text-primary text-decoration-none">
                                                    <?= htmlspecialchars($ui['job_number']) ?>
                                                </a>
                                                <small class="text-muted font-11 d-block"><i class="ti ti-calendar me-1"></i><?= date('d M Y', strtotime($ui['created_at'])) ?></small>
                                            </td>

                                            <!-- Customer -->
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($ui['customer_name'] ?? 'Walk-in') ?></div>
                                                <div class="d-flex align-items-center gap-1 font-11 text-muted">
                                                    <span><?= htmlspecialchars($ui['customer_phone'] ?: 'N/A') ?></span>
                                                    <?php if (!empty($cleanPhone)): ?>
                                                        <a href="https://wa.me/<?= $cleanPhone ?>" target="_blank" class="text-success ms-1" title="WhatsApp Customer"><i class="ti ti-brand-whatsapp"></i></a>
                                                        <a href="tel:<?= $cleanPhone ?>" class="text-primary ms-1" title="Call"><i class="ti ti-phone-call"></i></a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <!-- Item -->
                                            <td>
                                                <div class="fw-bold text-dark font-13"><?= htmlspecialchars($ui['item_name']) ?></div>
                                                <small class="text-muted font-11"><?= htmlspecialchars(trim(($ui['brand_model'] ?? '') . ' ' . ($ui['color'] ?? ''))) ?></small>
                                            </td>

                                            <!-- Tag / Identifier -->
                                            <td>
                                                <?php if (!empty($ui['item_identifier'])): ?>
                                                    <span class="badge bg-light text-muted border font-11"><i class="ti ti-barcode me-1"></i><?= htmlspecialchars($ui['item_identifier']) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted font-11">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Aging -->
                                            <td><?= $agingBadge ?></td>

                                            <!-- Promised Date -->
                                            <td>
                                                <span class="font-11 text-muted"><?= !empty($ui['promised_date']) ? date('d M Y, H:i', strtotime($ui['promised_date'])) : 'Not set' ?></span>
                                            </td>

                                            <!-- Total Billed -->
                                            <td class="text-end fw-semibold text-dark font-monospace">
                                                KES <?= number_format($ui['grand_total'], 2) ?>
                                            </td>

                                            <!-- Deposit Paid -->
                                            <td class="text-end text-success font-monospace">
                                                KES <?= number_format($ui['deposit_paid'], 2) ?>
                                            </td>

                                            <!-- Balance Due -->
                                            <td class="text-end fw-bold font-monospace <?= $ui['balance_due'] > 0 ? 'text-danger fs-13' : 'text-success' ?>">
                                                KES <?= number_format($ui['balance_due'], 2) ?>
                                            </td>

                                            <!-- Actions -->
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-secondary btn-icon" onclick="viewJobDetails('<?= $ui['uuid'] ?>')" title="View Details">
                                                        <i class="ti ti-eye"></i>
                                                    </button>
                                                    <a href="<?= url('job-card-print/' . $ui['uuid']) ?>" target="_blank" class="btn btn-outline-primary btn-icon" title="Print Tag">
                                                        <i class="ti ti-printer"></i>
                                                    </a>
                                                    <?php if ($ui['balance_due'] > 0.001): ?>
                                                    <button type="button" class="btn btn-outline-success btn-icon" onclick="openSettlePaymentModal(<?= $ui['id'] ?>, '<?= $ui['job_number'] ?>', <?= $ui['balance_due'] ?>)" title="Collect Balance">
                                                        <i class="ti ti-cash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ==========================================
                         TAB 4: OUTSTANDING BALANCES & PARTIAL PAYMENTS
                         ========================================== -->
                    <div class="tab-pane fade <?= $activeTab === 'balances' ? 'show active' : '' ?> p-3" id="tab-balances" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-wallet text-danger me-2"></i>Outstanding Customer Balances &amp; Receivables</h6>
                                <p class="small text-muted mb-0">Complete list of open and ready job orders with uncollected balances, deposits paid, and remaining debt.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="balancesSearch" class="form-control form-control-sm" placeholder="Search customer, job #..." style="width: 220px;" onkeyup="filterBalances()">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportTableToCSV('balancesTable', 'outstanding_balances.csv')">
                                    <i class="ti ti-download me-1"></i>Export CSV
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="balancesTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Job #</th>
                                        <th>Customer</th>
                                        <th>Item &amp; Stage</th>
                                        <th class="text-end">Total Charge</th>
                                        <th class="text-end">Deposit Paid</th>
                                        <th class="text-end">Balance Due</th>
                                        <th style="width: 130px;">Payment Progress</th>
                                        <th class="text-end" style="width: 120px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($balanceJobs)): ?>
                                        <tr><td colspan="8" class="text-center py-5 text-muted">No outstanding balances found! All jobs are fully paid.</td></tr>
                                    <?php else:
                                        foreach ($balanceJobs as $bj):
                                            $tot = (float)$bj['grand_total'];
                                            $dep = (float)$bj['deposit_paid'];
                                            $bal = (float)$bj['balance_due'];
                                            $pct = $tot > 0 ? min(100, max(0, ($dep / $tot) * 100)) : 0;
                                    ?>
                                        <tr class="balance-row" data-search="<?= strtolower(htmlspecialchars($bj['job_number'] . ' ' . $bj['customer_name'] . ' ' . $bj['customer_phone'] . ' ' . $bj['item_name'])) ?>">
                                            <!-- Job # -->
                                            <td>
                                                <a href="javascript:void(0);" onclick="viewJobDetails('<?= $bj['uuid'] ?>')" class="fw-bold font-monospace text-primary text-decoration-none">
                                                    <?= htmlspecialchars($bj['job_number']) ?>
                                                </a>
                                                <small class="text-muted font-11 d-block"><?= date('d M Y', strtotime($bj['created_at'])) ?></small>
                                            </td>

                                            <!-- Customer -->
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($bj['customer_name'] ?? 'Walk-in') ?></div>
                                                <small class="text-muted font-11"><?= htmlspecialchars($bj['customer_phone'] ?: 'N/A') ?></small>
                                            </td>

                                            <!-- Item & Stage -->
                                            <td>
                                                <div class="text-dark font-12 fw-medium"><?= htmlspecialchars($bj['item_name']) ?></div>
                                                <span class="badge rounded-pill font-10" style="background: #e0f2fe; color: #0284c7;"><?= ucfirst(str_replace('_', ' ', $bj['status'])) ?></span>
                                            </td>

                                            <!-- Total Charge -->
                                            <td class="text-end fw-semibold text-dark font-monospace">
                                                KES <?= number_format($tot, 2) ?>
                                            </td>

                                            <!-- Deposit Paid -->
                                            <td class="text-end text-success font-monospace">
                                                KES <?= number_format($dep, 2) ?>
                                            </td>

                                            <!-- Balance Due -->
                                            <td class="text-end fw-bold text-danger font-monospace fs-13">
                                                KES <?= number_format($bal, 2) ?>
                                            </td>

                                            <!-- Payment Progress -->
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-fill" style="height: 6px;">
                                                        <div class="progress-bar bg-success" style="width: <?= number_format($pct, 0) ?>%;"></div>
                                                    </div>
                                                    <small class="font-11 text-muted"><?= number_format($pct, 0) ?>%</small>
                                                </div>
                                            </td>

                                            <!-- Action -->
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-success btn-sm py-1 px-2" onclick="openSettlePaymentModal(<?= $bj['id'] ?>, '<?= $bj['job_number'] ?>', <?= $bj['balance_due'] ?>)" title="Record Payment">
                                                        <i class="ti ti-cash me-1"></i>Collect
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-icon btn-sm" onclick="viewJobDetails('<?= $bj['uuid'] ?>')" title="View Job Card">
                                                        <i class="ti ti-eye"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ==========================================
                         TAB 5: SERVICES & ITEMS CATALOG BREAKDOWN
                         ========================================== -->
                    <div class="tab-pane fade <?= $activeTab === 'services' ? 'show active' : '' ?> p-3" id="tab-services" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-tools text-primary me-2"></i>Most Ordered Services &amp; Revenue Breakdown</h6>
                                <p class="small text-muted mb-0">Volume of services and replacement parts ordered during the selected period.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportTableToCSV('servicesPerfTable', 'services_breakdown.csv')">
                                    <i class="ti ti-download me-1"></i>Export CSV
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="servicesPerfTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40px;">#</th>
                                        <th>Service / Item Description</th>
                                        <th>Type</th>
                                        <th class="text-center">Times Ordered</th>
                                        <th class="text-center">Total Qty Sold</th>
                                        <th class="text-end">Average Rate</th>
                                        <th class="text-end">Total Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($servicesPerformance)): ?>
                                        <tr><td colspan="7" class="text-center py-5 text-muted">No services recorded in this period.</td></tr>
                                    <?php else:
                                        $srvRank = 1;
                                        $totSrvRevenue = array_sum(array_column($servicesPerformance, 'total_revenue'));
                                        foreach ($servicesPerformance as $sp):
                                            $typeBadge = $sp['item_type'] === 'part' 
                                                ? '<span class="badge bg-info-subtle text-info border font-11">Part</span>' 
                                                : '<span class="badge bg-primary-subtle text-primary border font-11">Service</span>';
                                    ?>
                                        <tr>
                                            <td><?= $srvRank++ ?></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($sp['name']) ?></td>
                                            <td><?= $typeBadge ?></td>
                                            <td class="text-center"><span class="badge bg-light text-dark border"><?= $sp['times_ordered'] ?> jobs</span></td>
                                            <td class="text-center fw-semibold"><?= number_format($sp['total_volume'], 1) ?></td>
                                            <td class="text-end font-monospace">KES <?= number_format($sp['average_rate'], 2) ?></td>
                                            <td class="text-end fw-bold text-success font-monospace fs-13">KES <?= number_format($sp['total_revenue'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                                <?php if (!empty($servicesPerformance)): ?>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="6" class="text-end">Total Revenue Generated:</td>
                                        <td class="text-end text-success font-monospace fs-14">KES <?= number_format($totSrvRevenue, 2) ?></td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: VIEW JOB DETAILS & TIMELINE ================= -->
<div class="modal fade" id="modalViewJob" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="viewJobTitle">
                    <i class="ti ti-clipboard-text text-primary me-2"></i>Job Card Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewJobContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Loading job card information...</div>
                </div>
            </div>
            <div class="modal-footer bg-light" id="viewJobFooter">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: SETTLE / RECORD PAYMENT ================= -->
<div class="modal fade" id="modalSettlePayment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="ti ti-cash text-success me-2"></i>Record Job Card Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="settlePaymentForm">
                <input type="hidden" name="action" value="settle_job_payment">
                <input type="hidden" name="job_card_id" id="settle_job_id" value="">
                
                <div class="modal-body p-4">
                    <div class="alert alert-light border py-2 px-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="small text-muted">Job Number:</span>
                            <span class="fw-bold text-dark font-monospace" id="settle_job_number">JOB-0000</span>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span class="small text-muted">Outstanding Balance:</span>
                            <span class="fw-bold text-danger fs-15" id="settle_balance_text">KES 0.00</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Amount (KES) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-success-subtle text-success fw-bold">KES</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="settle_amount" class="form-control fw-bold fs-15 text-end text-success" required>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="cash">💵 Cash</option>
                                <option value="mpesa">📱 M-Pesa</option>
                                <option value="card">💳 Card</option>
                                <option value="bank">🏦 Bank Transfer</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Payment Reference / Notes</label>
                            <input type="text" name="reference" class="form-control" placeholder="e.g. M-Pesa confirmation code, check #">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="settlePayBtn"><i class="ti ti-check me-1"></i>Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
// Service Modern Notification Helper
const ServiceNotify = {
    toast: function(type, message, title = '') {
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: type,
                title: title ? `<strong>${title}</strong><br>${message}` : message
            });
        } else if (typeof toastr !== 'undefined' && toastr[type]) {
            toastr[type](message);
        } else {
            console.log(`[${type}]`, message);
        }
    },
    success: function(msg, title = '') { this.toast('success', msg, title); },
    error: function(msg, title = '') { this.toast('error', msg, title); },
    warning: function(msg, title = '') { this.toast('warning', msg, title); },
    info: function(msg, title = '') { this.toast('info', msg, title); }
};

$(document).ready(function() {
    // Settle Payment Submit
    $('#settlePaymentForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#settlePayBtn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

        $.ajax({
            url: 'ajax/services_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Record Payment');
                if (res.success) {
                    $('#modalSettlePayment').modal('hide');
                    ServiceNotify.success(res.message);
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    ServiceNotify.error(res.message);
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Record Payment');
                ServiceNotify.error('Failed to record payment.');
            }
        });
    });

    // Save active tab on click
    $('#reportTabs a[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
        var tabId = $(e.target).attr('href').replace('#tab-', '');
        $('#activeTabInput').val(tabId);
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', currentUrl);
    });
});

function filterLedger() {
    var search = $('#paymentsSearch').val().toLowerCase().trim();
    $('.ledger-row').each(function() {
        var row = $(this);
        var rSearch = row.data('search') || '';
        if (!search || rSearch.indexOf(search) !== -1) {
            row.show();
        } else {
            row.hide();
        }
    });
}

function filterUncollected() {
    var search = $('#uncollectedSearch').val().toLowerCase().trim();
    $('.uncollected-row').each(function() {
        var row = $(this);
        var rSearch = row.data('search') || '';
        if (!search || rSearch.indexOf(search) !== -1) {
            row.show();
        } else {
            row.hide();
        }
    });
}

function filterBalances() {
    var search = $('#balancesSearch').val().toLowerCase().trim();
    $('.balance-row').each(function() {
        var row = $(this);
        var rSearch = row.data('search') || '';
        if (!search || rSearch.indexOf(search) !== -1) {
            row.show();
        } else {
            row.hide();
        }
    });
}

function openSettlePaymentModal(jobId, jobNum, balance) {
    $('#settle_job_id').val(jobId);
    $('#settle_job_number').text(jobNum);
    $('#settle_balance_text').text('KES ' + parseFloat(balance).toLocaleString(undefined, {minimumFractionDigits: 2}));
    $('#settle_amount').val(parseFloat(balance).toFixed(2));
    $('#modalSettlePayment').modal('show');
}

function viewJobDetails(jobId) {
    $('#modalViewJob').modal('show');
    $('#viewJobContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">Loading job card information...</div></div>');

    $.get('ajax/services_handler.php', {
        action: 'get_job_details',
        job_card_id: jobId
    }, function(res) {
        if (!res.success) {
            $('#viewJobContent').html('<div class="alert alert-danger">' + res.message + '</div>');
            return;
        }

        var j = res.job;
        var items = res.items || [];
        var logs = res.logs || [];

        $('#viewJobTitle').html('<i class="ti ti-clipboard-text text-primary me-2"></i>Job Card: ' + j.job_number);

        var itemsHtml = '';
        if (items.length > 0) {
            items.forEach(function(it, idx) {
                var badge = it.item_type === 'part' ? '<span class="badge bg-info-subtle text-info font-11">Part</span>' : '<span class="badge bg-primary-subtle text-primary font-11">Service</span>';
                itemsHtml += `
                    <tr>
                        <td>${idx + 1}</td>
                        <td>${badge}</td>
                        <td>
                            <div class="fw-semibold text-dark">${it.name}</div>
                            ${it.notes ? '<small class="text-muted">' + it.notes + '</small>' : ''}
                        </td>
                        <td class="text-center">${parseFloat(it.quantity)}</td>
                        <td class="text-end">KES ${parseFloat(it.unit_price).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        <td class="text-end fw-bold">KES ${parseFloat(it.subtotal).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                    </tr>
                `;
            });
        } else {
            itemsHtml = '<tr><td colspan="6" class="text-center py-2 text-muted">No items recorded</td></tr>';
        }

        var logsHtml = '';
        if (logs.length > 0) {
            logs.forEach(function(l) {
                logsHtml += `
                    <li class="timeline-item d-flex gap-3 mb-2">
                        <div class="timeline-point rounded-circle p-1 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                            <i class="ti ti-check fs-12"></i>
                        </div>
                        <div>
                            <div class="fw-semibold text-dark fs-12">${l.action}</div>
                            <div class="font-11 text-muted">${l.notes ? l.notes + ' &bull; ' : ''}by ${l.staff_name || 'System'} at ${l.created_at}</div>
                        </div>
                    </li>
                `;
            });
        }

        var html = `
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-user me-1"></i>Customer Details</h6>
                        <div><strong>Name:</strong> ${j.customer_name || 'Walk-in'}</div>
                        <div><strong>Phone:</strong> ${j.customer_phone || 'N/A'}</div>
                        <div><strong>Email:</strong> ${j.customer_email || 'N/A'}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold mb-2 text-primary"><i class="ti ti-device-laptop me-1"></i>Item &amp; Intake Info</h6>
                        <div><strong>Item:</strong> ${j.item_name}</div>
                        <div><strong>Tag / Serial:</strong> ${j.item_identifier || 'N/A'}</div>
                        <div><strong>Brand &amp; Color:</strong> ${[j.brand_model, j.color].filter(Boolean).join(' / ') || 'N/A'}</div>
                        <div><strong>Condition:</strong> <span class="text-muted">${j.intake_condition || 'Standard'}</span></div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-2"><i class="ti ti-list-check me-1 text-primary"></i>Line Items &amp; Charges</h6>
            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30px;">#</th>
                            <th style="width: 70px;">Type</th>
                            <th>Description</th>
                            <th class="text-center" style="width: 50px;">Qty</th>
                            <th class="text-end" style="width: 100px;">Price</th>
                            <th class="text-end" style="width: 100px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                    <tfoot>
                        <tr><td colspan="5" class="text-end fw-bold">Grand Total:</td><td class="text-end fw-bold">KES ${parseFloat(j.grand_total).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                        <tr><td colspan="5" class="text-end fw-bold text-success">Deposit Paid:</td><td class="text-end fw-bold text-success">KES ${parseFloat(j.deposit_paid).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                        <tr><td colspan="5" class="text-end fw-bold text-danger">Balance Due:</td><td class="text-end fw-bold text-danger">KES ${parseFloat(j.balance_due).toLocaleString(undefined, {minimumFractionDigits: 2})}</td></tr>
                    </tfoot>
                </table>
            </div>

            <h6 class="fw-bold mb-2"><i class="ti ti-history me-1 text-primary"></i>Activity Log</h6>
            <ul class="list-unstyled mb-0">${logsHtml}</ul>
        `;

        $('#viewJobContent').html(html);

        var editBtnHtml = '';
        if (res.can_edit) {
            editBtnHtml = `<a href="edit-job-card/${j.uuid || j.id}" class="btn btn-primary"><i class="ti ti-edit me-1"></i>Edit Job Card</a>`;
        } else {
            editBtnHtml = `<span class="badge bg-secondary-subtle text-secondary py-2 px-3 border border-secondary-subtle d-inline-flex align-items-center"><i class="ti ti-lock me-1"></i>Closed &amp; Locked</span>`;
        }

        $('#viewJobFooter').html(`
            <a href="job-card-print/${j.uuid || j.id}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer me-1"></i>Print Ticket</a>
            ${editBtnHtml}
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        `);
    }, 'json');
}

// Pure JavaScript CSV Exporter for offline / desktop / web
function exportTableToCSV(tableId, filename) {
    var csv = [];
    var rows = document.querySelectorAll('#' + tableId + ' tr');
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (var j = 0; j < cols.length; j++) {
            // Ignore action button column
            if (cols[j].classList.contains('text-end') && (cols[j].innerText.trim() === 'Action' || cols[j].innerText.trim() === 'Actions')) {
                continue;
            }
            if (cols[j].querySelector('.btn-group') || cols[j].querySelector('.btn-icon')) {
                continue;
            }
            var data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        if (row.length > 0) {
            csv.push(row.join(','));
        }
    }

    var csvFile = new Blob([csv.join('\n')], {type: 'text/csv;charset=utf-8;'});
    var downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<style>
@media print {
    .page-header .page-btn,
    .card-header .btn,
    .btn,
    .nav-pills,
    #reportFilterForm,
    .table-top-head,
    .btn-group,
    #paymentsSearch,
    #uncollectedSearch,
    #balancesSearch {
        display: none !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    .table-responsive {
        overflow: visible !important;
    }
}
</style>
