<?php
/**
 * V-Commerce - Live Consignment & Waybill Tracking Portal
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';

$wbQuery = trim($_GET['wb'] ?? $_GET['tracking'] ?? ($_GET['params'][0] ?? ''));
$shipment = null;
$logs = [];

if (!empty($wbQuery)) {
    $stmt = $pdo->prepare("
        SELECT s.*, 
               oz.name as origin_zone_name, dz.name as dest_zone_name,
               ob.name as origin_branch_name, db.name as dest_branch_name
        FROM logistics_shipments s
        LEFT JOIN logistics_zones oz ON s.origin_zone_id = oz.id
        LEFT JOIN logistics_zones dz ON s.dest_zone_id = dz.id
        LEFT JOIN branches ob ON s.origin_branch_id = ob.id
        LEFT JOIN branches db ON s.dest_branch_id = db.id
        WHERE s.waybill_number = ? OR s.uuid = ?
        LIMIT 1
    ");
    $stmt->execute([$wbQuery, $wbQuery]);
    $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($shipment) {
        $lStmt = $pdo->prepare("SELECT * FROM logistics_shipment_logs WHERE shipment_id = ? ORDER BY id ASC");
        $lStmt->execute([(int)$shipment['id']]);
        $logs = $lStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Stage progress map
$allStages = [
    'booked'             => ['name' => 'Consignment Booked',    'icon' => 'ti-bookmark'],
    'picked_up'          => ['name' => 'Picked Up by Courier',  'icon' => 'ti-truck-loading'],
    'received_at_hub'    => ['name' => 'Sorted at Origin Hub',  'icon' => 'ti-building-warehouse'],
    'in_transit'         => ['name' => 'In Transit / Line-Haul','icon' => 'ti-truck'],
    'at_destination_hub' => ['name' => 'At Destination Depot',  'icon' => 'ti-package-import'],
    'out_for_delivery'   => ['name' => 'Out for Final Delivery','icon' => 'ti-motorbike'],
    'delivered'          => ['name' => 'Delivered (POD)',       'icon' => 'ti-circle-check']
];

$stageKeys = array_keys($allStages);
$currentStageIndex = $shipment ? array_search($shipment['current_status'], $stageKeys) : -1;
if ($currentStageIndex === false) {
    if ($shipment && $shipment['current_status'] === 'manifested') {
        $currentStageIndex = 2; // At hub / manifested
    } else {
        $currentStageIndex = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Consignment - V-Commerce Freight</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/plugins/tabler-icons/tabler-icons.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #1e293b; }
        .track-hero { background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #fff; padding: 45px 20px; text-align: center; }
        .search-container { max-width: 600px; margin: -28px auto 30px; }
        .card-track { background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .timeline-step { display: flex; gap: 16px; position: relative; padding-bottom: 24px; }
        .timeline-step:last-child { padding-bottom: 0; }
        .timeline-step::before { content: ''; position: absolute; left: 15px; top: 32px; bottom: 0; width: 2px; background: #e2e8f0; }
        .timeline-step:last-child::before { display: none; }
        .step-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; z-index: 1; }
        .step-done { background: #0284c7; color: #fff; }
        .step-pending { background: #f1f5f9; color: #94a3b8; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>

<!-- Hero Section -->
<div class="track-hero">
    <div class="container">
        <h2 class="fw-bold mb-2"><i class="ti ti-truck-delivery me-2"></i>Live Consignment Tracking</h2>
        <p class="opacity-75 mb-0">Track real-time shipment status, hub waypoints &amp; proof of delivery</p>
    </div>
</div>

<div class="container">
    <!-- Search Bar -->
    <div class="search-container">
        <form method="GET" action="<?= url('track-shipment') ?>">
            <div class="card shadow-sm border-0 rounded-pill p-2">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 ps-3"><i class="ti ti-barcode text-primary fs-20"></i></span>
                    <input type="text" name="wb" class="form-control border-0 fw-semibold font-15 shadow-none" placeholder="Enter Waybill Number e.g. WB-202611-0001" value="<?= htmlspecialchars($wbQuery) ?>" required>
                    <button class="btn btn-primary rounded-pill px-4" type="submit">
                        <i class="ti ti-search me-1"></i>Track
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($shipment): ?>
    <!-- Shipment Overview Card -->
    <div class="card card-track p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 border-bottom">
            <div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 mb-1">
                    <?= strtoupper($shipment['service_type']) ?> CARGO
                </span>
                <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars($shipment['waybill_number']) ?></h4>
                <small class="text-muted">Booked on <?= date('d M Y, H:i', strtotime($shipment['created_at'])) ?></small>
            </div>
            <div class="text-end">
                <span class="badge <?= $shipment['current_status'] === 'delivered' ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-14 px-3 py-2">
                    <?= ucwords(str_replace('_', ' ', $shipment['current_status'])) ?>
                </span>
                <div class="small text-muted mt-1"><i class="ti ti-map-pin me-1"></i><?= htmlspecialchars($shipment['current_location'] ?: 'Hub') ?></div>
            </div>
        </div>

        <!-- Route Details -->
        <div class="row g-3 py-4 border-bottom">
            <div class="col-md-5">
                <div class="text-muted font-12 text-uppercase fw-semibold mb-1">Origin City / Hub</div>
                <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($shipment['sender_city'] ?: ($shipment['origin_branch_name'] ?: 'Origin Hub')) ?></h5>
                <div class="small text-muted">Sender: <?= htmlspecialchars($shipment['sender_name']) ?></div>
            </div>
            <div class="col-md-2 text-center d-flex align-items-center justify-content-center">
                <div class="rounded-circle p-2 bg-light text-primary">
                    <i class="ti ti-arrow-right fs-20"></i>
                </div>
            </div>
            <div class="col-md-5 text-md-end">
                <div class="text-muted font-12 text-uppercase fw-semibold mb-1">Destination City / Hub</div>
                <h5 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($shipment['receiver_city'] ?: ($shipment['dest_branch_name'] ?: 'Destination Hub')) ?></h5>
                <div class="small text-muted">Recipient: <?= htmlspecialchars($shipment['receiver_name']) ?></div>
            </div>
        </div>

        <!-- Progress Steps -->
        <div class="pt-4">
            <h6 class="fw-bold mb-4 text-dark"><i class="ti ti-timeline text-primary me-2"></i>Delivery Milestones</h6>
            <div class="ps-2">
                <?php 
                foreach ($allStages as $sKey => $sInfo): 
                    $thisIdx = array_search($sKey, $stageKeys);
                    $isDone = ($thisIdx <= $currentStageIndex && $currentStageIndex >= 0);
                    $isCurrent = ($thisIdx === $currentStageIndex);
                ?>
                <div class="timeline-step">
                    <div class="step-icon <?= $isDone ? 'step-done' : 'step-pending' ?>">
                        <i class="ti <?= $isDone ? 'ti-check' : $sInfo['icon'] ?>"></i>
                    </div>
                    <div>
                        <div class="fw-bold font-14 <?= $isCurrent ? 'text-primary' : ($isDone ? 'text-dark' : 'text-muted') ?>">
                            <?= $sInfo['name'] ?> <?= $isCurrent ? '<span class="badge bg-primary text-white font-10 ms-1">CURRENT</span>' : '' ?>
                        </div>
                        <?php 
                        // Find matching log if any
                        $matchingLogs = array_filter($logs, function($l) use ($sKey) { return $l['status'] === $sKey; });
                        if (!empty($matchingLogs)):
                            $lastLog = end($matchingLogs);
                        ?>
                            <div class="small text-muted"><?= htmlspecialchars($lastLog['notes'] ?: '') ?></div>
                            <div class="font-11 text-muted mt-1"><i class="ti ti-clock me-1"></i><?= date('d M Y, H:i', strtotime($lastLog['created_at'])) ?> &bull; <?= htmlspecialchars($lastLog['location'] ?: 'Sorting Facility') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Back to Login or App -->
    <div class="text-center pb-5">
        <a href="<?= url('logistics-dashboard') ?>" class="btn btn-outline-secondary btn-sm">
            &larr; Return to Control Center
        </a>
    </div>

    <?php elseif (!empty($wbQuery)): ?>
    <!-- Not Found Card -->
    <div class="card card-track p-5 text-center mb-5">
        <i class="ti ti-package-off text-muted fs-40 mb-3 d-block"></i>
        <h4 class="fw-bold text-dark">No Shipment Found</h4>
        <p class="text-muted">We couldn't locate any consignment with tracking number <strong><?= htmlspecialchars($wbQuery) ?></strong>.</p>
        <p class="small text-muted">Please double check your waybill number and try again, or contact customer care for assistance.</p>
    </div>
    <?php endif; ?>
</div>

<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
</body>
</html>
