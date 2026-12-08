<?php
/**
 * V-Commerce - Customs Compliance & Harmonized System (HS) Tariffs
 * Global Carrier Tier: DHL / FedEx / Cross-Border Trade
 */
include_once("inc/navigation.php");

$tenant_id = (int)$_SESSION['tenant_id'];

// Filter
$searchQ = trim($_GET['q'] ?? '');
$catFilter = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM logistics_hs_codes WHERE 1=1";
$params = [];

if (!empty($searchQ)) {
    $sql .= " AND (hs_code LIKE ? OR description LIKE ?)";
    $like = "%{$searchQ}%";
    $params[] = $like;
    $params[] = $like;
}
if (!empty($catFilter)) {
    $sql .= " AND category = ?";
    $params[] = $catFilter;
}

$sql .= " ORDER BY hs_code ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hsCodes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Categories
$categories = $pdo->query("SELECT DISTINCT category FROM logistics_hs_codes WHERE category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

// Active cross-border shipments with customs channel breakdown
$shipCustoms = $pdo->query("
    SELECT customs_channel, COUNT(*) as cnt, COALESCE(SUM(customs_declared_value), 0) as total_val
    FROM logistics_shipments
    WHERE tenant_id = {$tenant_id} AND current_status != 'delivered'
    GROUP BY customs_channel
")->fetchAll(PDO::FETCH_ASSOC);

$channelCounts = ['green' => 0, 'yellow' => 0, 'red' => 0];
foreach ($shipCustoms as $sc) {
    if (isset($channelCounts[$sc['customs_channel']])) {
        $channelCounts[$sc['customs_channel']] = (int)$sc['cnt'];
    }
}
?>

<div class="page-wrapper">
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="page-title d-flex align-items-center">
                        <i class="ti ti-shield-check text-primary me-2 fs-24"></i>
                        Customs Compliance &amp; Harmonized System (HS) Tariffs
                    </h3>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= url('dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="<?= url('logistics-dashboard') ?>">Logistics</a></li>
                        <li class="breadcrumb-item active">Customs &amp; HS Tariffs</li>
                    </ul>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#dutySimModal">
                        <i class="ti ti-calculator me-1"></i> CIF Duty &amp; Tax Calculator
                    </button>
                </div>
            </div>
        </div>

        <!-- Clearance Channel Snapshot -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 border-start border-success border-4">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-success-subtle text-success me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-circle-check fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Green Channel (Direct Release)</span>
                            <h4 class="mb-0 fw-bold"><?= $channelCounts['green'] ?> Consignments</h4>
                            <span class="text-success font-11">Low risk; immediate clearance</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 border-start border-warning border-4">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-warning-subtle text-warning me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-file-search fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Yellow Channel (Document Audit)</span>
                            <h4 class="mb-0 fw-bold"><?= $channelCounts['yellow'] ?> Consignments</h4>
                            <span class="text-warning font-11">Invoice, packing list &amp; COO verification</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 border-start border-danger border-4">
                    <div class="card-body d-flex align-items-center">
                        <div class="avatar avatar-lg rounded-3 bg-danger-subtle text-danger me-3 d-flex align-items-center justify-content-center">
                            <i class="ti ti-alert-triangle fs-24"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium">Red Channel (Physical Inspection)</span>
                            <h4 class="mb-0 fw-bold"><?= $channelCounts['red'] ?> Consignments</h4>
                            <span class="text-danger font-11">Port scanner / verification officer check</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HS Tariff Table -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-transparent border-0 pt-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0 fw-bold">Harmonized System (HS) Tariff Directory</h5>
                <form method="GET" action="<?= url('customs-compliance') ?>" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search HS Code or product..." value="<?= htmlspecialchars($searchQ) ?>" style="width: 220px;">
                    <select name="category" class="form-select form-select-sm" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="ti ti-search"></i></button>
                    <?php if (!empty($searchQ) || !empty($catFilter)): ?>
                    <a href="<?= url('customs-compliance') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase font-11 text-muted">
                            <tr>
                                <th class="ps-3">HS Tariff Code</th>
                                <th>Product Commodity Description</th>
                                <th>Sector / Category</th>
                                <th>Import Duty</th>
                                <th>VAT</th>
                                <th>Excise Tax</th>
                                <th>Import Fees (IDF/RDL)</th>
                                <th>Regulatory Permit</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($hsCodes)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="ti ti-file-unknown fs-36 d-block mb-2"></i>
                                    No HS Tariff codes matched your filter criteria.
                                </td>
                            </tr>
                            <?php else: foreach ($hsCodes as $h): ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bold font-monospace text-primary fs-14"><?= htmlspecialchars($h['hs_code']) ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= htmlspecialchars($h['description']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-11"><?= htmlspecialchars($h['category'] ?: 'General') ?></span>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark font-12"><?= (float)$h['duty_rate_percent'] ?>%</span>
                                </td>
                                <td>
                                    <span class="fw-semibold text-muted font-12"><?= (float)$h['vat_rate_percent'] ?>%</span>
                                </td>
                                <td>
                                    <span class="fw-semibold text-muted font-12"><?= (float)$h['excise_rate_percent'] ?>%</span>
                                </td>
                                <td>
                                    <span class="text-muted font-11">IDF: <?= (float)$h['idf_fee_percent'] ?>% | RDL: <?= (float)$h['rdl_fee_percent'] ?>%</span>
                                </td>
                                <td>
                                    <?php if ($h['requires_permit']): ?>
                                        <span class="badge bg-danger-subtle text-danger font-11"><i class="ti ti-shield-alert me-1"></i>Required</span>
                                        <div class="text-muted font-11"><?= htmlspecialchars($h['permit_issuing_agency'] ?: 'Designated Authority') ?></div>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success font-11"><i class="ti ti-check me-1"></i>Free Circulation</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-sm btn-light border btn-calc-fast" data-code="<?= htmlspecialchars($h['hs_code']) ?>">
                                        <i class="ti ti-calculator me-1"></i>Simulate
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: CIF Duty & Tax Calculator -->
<div class="modal fade" id="dutySimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="ti ti-calculator me-2"></i>Customs CIF Duty &amp; Tax Simulator</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="dutySimForm">
                <input type="hidden" name="action" value="calculate_customs_duty">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select HS Tariff Code <span class="text-danger">*</span></label>
                        <select name="hs_code" id="simHsCode" class="form-select" required>
                            <option value="">-- Choose Commodity --</option>
                            <?php foreach ($hsCodes as $h): ?>
                            <option value="<?= htmlspecialchars($h['hs_code']) ?>">
                                <?= htmlspecialchars($h['hs_code']) ?> - <?= htmlspecialchars($h['description']) ?> (Duty: <?= (float)$h['duty_rate_percent'] ?>%)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Customs Declared CIF Value (USD / KES) <span class="text-danger">*</span></label>
                        <input type="number" name="cif_value" id="simCifVal" class="form-control" placeholder="e.g. 5000" step="10" required>
                        <div class="form-text">CIF = Cost of Goods + Marine/Air Insurance + Freight Shipping charges.</div>
                    </div>

                    <!-- Output Card -->
                    <div id="simResultBox" class="border rounded-3 p-3 bg-light d-none">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-1">Tax Assessment Breakdown</h6>
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Import Duty:</span><strong id="resDuty">$0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Import Declaration Fee (IDF 3.5%):</span><strong id="resIdf">$0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Railway Levy (RDL 2.0%):</span><strong id="resRdl">$0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Excise Duty:</span><strong id="resExcise">$0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span>VAT (16%):</span><strong id="resVat">$0.00</strong>
                        </div>
                        <div class="border-top pt-2 d-flex justify-content-between text-danger fs-14 fw-bold">
                            <span>Total Payable Duty &amp; Taxes:</span><span id="resTotal">$0.00</span>
                        </div>
                        <div id="resPermitAlert" class="mt-2 small text-warning d-none">
                            <i class="ti ti-alert-triangle me-1"></i> Requires regulatory import permit.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="btnSimulate">
                        <i class="ti ti-sparkles me-1"></i> Calculate Duties
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>

<script>
$(document).ready(function() {
    $('.btn-calc-fast').on('click', function() {
        var code = $(this).data('code');
        $('#simHsCode').val(code);
        $('#simCifVal').val(5000);
        $('#dutySimModal').modal('show');
        $('#dutySimForm').trigger('submit');
    });

    $('#dutySimForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSimulate');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Calculating...');

        $.ajax({
            url: 'ajax/logistics_handler.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="ti ti-sparkles me-1"></i> Calculate Duties');
                if (res.success) {
                    var d = res.data;
                    $('#resDuty').text('$' + parseFloat(d.import_duty).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#resIdf').text('$' + parseFloat(d.idf_amount).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#resRdl').text('$' + parseFloat(d.rdl_amount).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#resExcise').text('$' + parseFloat(d.excise_tax).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#resVat').text('$' + parseFloat(d.vat_amount).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#resTotal').text('$' + parseFloat(d.total_payable).toLocaleString(undefined, {minimumFractionDigits: 2}));

                    if (d.requires_permit) {
                        $('#resPermitAlert').removeClass('d-none').text('⚠️ Agency Permit Required: ' + (d.permit_agency || 'Regulatory body'));
                    } else {
                        $('#resPermitAlert').addClass('d-none');
                    }
                    $('#simResultBox').removeClass('d-none');
                } else {
                    Swal.fire({ icon: 'error', title: 'Calculation Error', text: res.message });
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="ti ti-sparkles me-1"></i> Calculate Duties');
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to tariff service.' });
            }
        });
    });
});
</script>
