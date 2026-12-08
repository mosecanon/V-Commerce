<?php
/**
 * V-Commerce - Logistics & Freight Financial and Operational Reports
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Date range filters
$period = trim($_GET['period'] ?? 'this_month');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

if (empty($startDate) || empty($endDate)) {
    if ($period === 'today') {
        $startDate = date('Y-m-d');
        $endDate   = date('Y-m-d');
    } elseif ($period === 'this_week') {
        $startDate = date('Y-m-d', strtotime('monday this week'));
        $endDate   = date('Y-m-d', strtotime('sunday this week'));
    } elseif ($period === 'this_year') {
        $startDate = date('Y-01-01');
        $endDate   = date('Y-12-31');
    } else { // this_month
        $startDate = date('Y-m-01');
        $endDate   = date('Y-m-t');
    }
}

// 1. Overall Financial & Operational Totals
$totStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_shipments,
        SUM(CASE WHEN current_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
        SUM(CASE WHEN current_status = 'failed_attempt' THEN 1 ELSE 0 END) as failed_count,
        SUM(CASE WHEN current_status IN ('in_transit', 'out_for_delivery') THEN 1 ELSE 0 END) as active_transit,
        SUM(total_charges) as total_freight_revenue,
        SUM(chargeable_weight_kg) as total_weight_kg,
        SUM(CASE WHEN payment_mode = 'cod' THEN cod_amount ELSE 0 END) as total_cod_value,
        SUM(CASE WHEN payment_mode = 'cod' AND current_status = 'delivered' THEN cod_amount ELSE 0 END) as collected_cod,
        SUM(CASE WHEN payment_mode = 'cod' AND current_status != 'delivered' THEN cod_amount ELSE 0 END) as uncollected_cod
    FROM logistics_shipments
    WHERE tenant_id = ? AND DATE(created_at) BETWEEN ? AND ?
");
$totStmt->execute([$tenant_id, $startDate, $endDate]);
$totals = $totStmt->fetch(PDO::FETCH_ASSOC);

// 2. Deliveries by Service Speed
$spdStmt = $pdo->prepare("
    SELECT service_type, COUNT(*) as count, SUM(total_charges) as revenue
    FROM logistics_shipments
    WHERE tenant_id = ? AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY service_type
");
$spdStmt->execute([$tenant_id, $startDate, $endDate]);
$speedBreakdown = $spdStmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Performance by Driver
$drvStmt = $pdo->prepare("
    SELECT d.id, d.name, d.phone,
           COUNT(s.id) as assigned_count,
           SUM(CASE WHEN s.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
           SUM(CASE WHEN s.payment_mode = 'cod' AND s.current_status = 'delivered' THEN s.cod_amount ELSE 0 END) as cod_collected
    FROM logistics_drivers d
    LEFT JOIN logistics_shipments s ON s.assigned_driver_id = d.id AND DATE(s.created_at) BETWEEN ? AND ?
    WHERE d.tenant_id = ?
    GROUP BY d.id
    ORDER BY delivered_count DESC
");
$drvStmt->execute([$startDate, $endDate, $tenant_id]);
$driverReport = $drvStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Volume by Destination Zone
$znStmt = $pdo->prepare("
    SELECT dz.name as zone_name, dz.code as zone_code,
           COUNT(s.id) as volume,
           SUM(s.total_charges) as revenue,
           SUM(s.chargeable_weight_kg) as total_kg
    FROM logistics_zones dz
    LEFT JOIN logistics_shipments s ON s.dest_zone_id = dz.id AND DATE(s.created_at) BETWEEN ? AND ?
    WHERE dz.tenant_id = ?
    GROUP BY dz.id
    ORDER BY volume DESC
");
$znStmt->execute([$startDate, $endDate, $tenant_id]);
$zoneReport = $znStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
    <div class="content">
        <!-- Header -->
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="page-title">
                    <h4 class="fw-bold mb-1"><i class="ti ti-chart-bar text-primary me-2"></i>Logistics &amp; Freight Analytics Reports</h4>
                    <p class="text-muted mb-0 small">Freight revenue, tonnage shipped, driver delivery ratios &amp; COD collection performance.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-dark">
                        <i class="ti ti-arrow-left me-1"></i>Logistics Center
                    </a>
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="ti ti-printer me-1"></i>Print Report
                    </button>
                </div>
            </div>
        </div>

        <!-- Period Filter Bar -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-body p-3">
                <form method="GET" action="<?= url('logistics-reports') ?>" class="row g-2 align-items-center">
                    <div class="col-md-3 col-6">
                        <label class="form-label font-11 text-muted mb-1">Preset Timeframe</label>
                        <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="this_week" <?= $period === 'this_week' ? 'selected' : '' ?>>This Week</option>
                            <option value="this_month" <?= $period === 'this_month' ? 'selected' : '' ?>>This Month</option>
                            <option value="this_year" <?= $period === 'this_year' ? 'selected' : '' ?>>This Year</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label font-11 text-muted mb-1">From Date</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($startDate) ?>">
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label font-11 text-muted mb-1">To Date</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($endDate) ?>">
                    </div>
                    <div class="col-md-3 col-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="ti ti-filter me-1"></i>Apply Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted small fw-medium">Total Freight Revenue</span>
                        <h3 class="fw-bold mb-0 text-primary">KES <?= number_format((float)($totals['total_freight_revenue'] ?? 0), 2) ?></h3>
                        <span class="font-11 text-muted">All booked carriage fees</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted small fw-medium">COD Collected (Settled)</span>
                        <h3 class="fw-bold mb-0 text-success">KES <?= number_format((float)($totals['collected_cod'] ?? 0), 2) ?></h3>
                        <span class="font-11 text-muted">Outstanding: KES <?= number_format((float)($totals['uncollected_cod'] ?? 0), 2) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted small fw-medium">Delivered / Completed</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= number_format((int)($totals['delivered_count'] ?? 0)) ?> <span class="font-14 text-muted fw-normal">/ <?= (int)($totals['total_shipments'] ?? 0) ?></span></h3>
                        <span class="font-11 text-muted"><?= (int)($totals['total_shipments'] ?? 0) > 0 ? round(((int)$totals['delivered_count'] / (int)$totals['total_shipments']) * 100, 1) : 0 ?>% Success Rate</span>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card shadow-sm border-0 rounded-3 mb-0">
                    <div class="card-body p-3">
                        <span class="text-muted small fw-medium">Chargeable Weight Handled</span>
                        <h3 class="fw-bold mb-0 text-info"><?= number_format((float)($totals['total_weight_kg'] ?? 0) / 1000, 2) ?> <span class="font-14 text-muted fw-normal">Tons</span></h3>
                        <span class="font-11 text-muted"><?= number_format((float)($totals['total_weight_kg'] ?? 0), 1) ?> KG Total</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Driver Performance Table -->
            <div class="col-xl-7 col-12">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-steering-wheel text-primary me-2"></i>Courier &amp; Driver Performance</h6>
                        <span class="badge bg-light text-dark border font-11">Period Activity</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light font-12 text-muted">
                                    <tr>
                                        <th>Courier / Driver</th>
                                        <th class="text-center">Assigned</th>
                                        <th class="text-center">Delivered</th>
                                        <th>Completion %</th>
                                        <th class="text-end">COD Remitted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($driverReport)): ?>
                                        <?php foreach ($driverReport as $dr): 
                                            $rate = (int)$dr['assigned_count'] > 0 ? round(((int)$dr['delivered_count'] / (int)$dr['assigned_count']) * 100, 1) : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($dr['name']) ?></div>
                                                <small class="text-muted font-11"><?= htmlspecialchars($dr['phone']) ?></small>
                                            </td>
                                            <td class="text-center"><?= (int)$dr['assigned_count'] ?></td>
                                            <td class="text-center"><span class="badge bg-success-subtle text-success"><?= (int)$dr['delivered_count'] ?></span></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div class="progress-bar bg-primary" style="width: <?= $rate ?>%;"></div>
                                                    </div>
                                                    <span class="font-11 fw-bold"><?= $rate ?>%</span>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold text-dark font-13">
                                                KES <?= number_format((float)$dr['cod_collected'], 2) ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">No driver performance recorded in this period.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Destination Zone Volume Breakdown -->
            <div class="col-xl-5 col-12">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0 text-dark"><i class="ti ti-map-pin text-primary me-2"></i>Destination Zone Distribution</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light font-12 text-muted">
                                    <tr>
                                        <th>Zone Corridor</th>
                                        <th class="text-center">Consignments</th>
                                        <th class="text-end">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($zoneReport)): ?>
                                        <?php foreach ($zoneReport as $zr): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark font-13"><?= htmlspecialchars($zr['zone_name']) ?></div>
                                                <span class="badge bg-light text-muted border font-10"><?= htmlspecialchars($zr['zone_code']) ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary-subtle text-primary font-11"><?= (int)$zr['volume'] ?> pkgs</span>
                                                <div class="font-10 text-muted"><?= number_format((float)$zr['total_kg'], 1) ?> KG</div>
                                            </td>
                                            <td class="text-end fw-bold text-primary font-13">
                                                KES <?= number_format((float)$zr['revenue'], 2) ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" class="text-center py-4 text-muted">No zone distribution data.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
