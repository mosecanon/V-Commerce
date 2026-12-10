<?php
$pageTitle = 'System Diagnostics & Troubleshooter';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// 1. Environment stats
$phpVersion = PHP_VERSION;
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$memoryLimit = ini_get('memory_limit');
$maxExecTime = ini_get('max_execution_time') . 's';
$uploadMax = ini_get('upload_max_filesize');
$postMax = ini_get('post_max_size');

// Extensions check
$requiredExts = ['pdo_mysql', 'curl', 'openssl', 'mbstring', 'gd', 'zip', 'json'];
$extResults = [];
foreach ($requiredExts as $ext) {
    $extResults[$ext] = extension_loaded($ext);
}

// 2. Database Stats (resilient — schema name differs per environment)
$dbName = $pdo->query("SELECT DATABASE()")->fetchColumn() ?: 'v-commerce';
$dbSizeMb = 'Unknown'; $totalTablesCount = 0; $lockedUsers = []; $failedLogins = [];
try {
    $dbSizeResult = $pdo->query("
        SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb'
        FROM information_schema.tables
        WHERE table_schema = '{$dbName}'
    ")->fetch(PDO::FETCH_ASSOC);
    $dbSizeMb = $dbSizeResult['size_mb'] ?? 'Unknown';
    $totalTablesCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '{$dbName}'")->fetchColumn();
} catch (Throwable $e) { /* stats stay Unknown */ }

// 3. Locked User Accounts
try {
    $lockedUsers = $pdo->query("
        SELECT u.id, u.name, u.email, u.login_attempts, u.account_locked_until,
               t.name as tenant_name
        FROM users u
        LEFT JOIN tenants t ON u.tenant_id = t.id
        WHERE u.account_locked_until > NOW() OR u.login_attempts >= 5
        ORDER BY u.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $lockedUsers = []; }

// 4. Recent Failed Login Attempts (last 24 hours)
try {
    $failedLogins = $pdo->query("
        SELECT la.*, u.name as user_name
        FROM login_attempts la
        LEFT JOIN users u ON la.user_id = u.id
        WHERE la.attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY la.id DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $failedLogins = []; }
?>

<div class="sa-content-wrapper">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="ti ti-tool text-danger me-2"></i>System Diagnostics &amp; Troubleshooter
            </h3>
            <p class="text-muted small mb-0">Deep platform health inspection, gateway connectivity tests, table repair, and account security controls.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-danger btn-sm rounded-pill" onclick="purgeCache()">
                <i class="ti ti-trash me-1"></i> Purge System Cache
            </button>
            <button class="btn btn-primary btn-sm rounded-pill" onclick="optimizeDatabase()">
                <i class="ti ti-database me-1"></i> Check &amp; Repair Tables
            </button>
        </div>
    </div>

    <!-- Live Gateway Connectivity Testing Labs -->
    <div class="row g-4 mb-4">
        <!-- SMTP Email Gateway Test Lab -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-mail-check text-primary me-2"></i>SMTP Mailer Connectivity Lab</h5>
                        <p class="text-muted small mb-0">Send a live diagnostic test message through the platform SMTP engine</p>
                    </div>
                    <span class="badge bg-success-subtle text-success">TLS / Port 587</span>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Test Recipient Email</label>
                    <div class="input-group">
                        <input type="email" id="testEmailInput" class="form-control" value="<?= htmlspecialchars($_SESSION['user_email'] ?? 'info@veen.africa') ?>" placeholder="recipient@example.com">
                        <button class="btn btn-primary" type="button" onclick="runEmailDiagnostic()">
                            <i class="ti ti-send me-1"></i> Send Test Email
                        </button>
                    </div>
                    <small class="text-muted">Host: <strong><?= defined('SMTP_HOST') ? SMTP_HOST : 'veen.africa' ?></strong> | From: <strong>info@veen.africa</strong></small>
                </div>

                <div id="emailDiagResult" class="p-3 bg-light rounded small" style="min-height: 80px;">
                    <span class="text-muted"><i class="ti ti-info-circle me-1"></i>Click "Send Test Email" to initiate live TLS handshake and delivery verification.</span>
                </div>
            </div>
        </div>

        <!-- TextSMS Gateway Test Lab -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="ti ti-broadcast text-warning me-2"></i>TextSMS Gateway Lab</h5>
                        <p class="text-muted small mb-0">Ping TextSMS Kenya telecom endpoint and check live API balance</p>
                    </div>
                    <span class="badge bg-warning-subtle text-dark">Partner ID: 11179</span>
                </div>

                <div class="mb-3">
                    <button class="btn btn-warning text-dark fw-bold w-100" type="button" onclick="runSmsDiagnostic()">
                        <i class="ti ti-wifi me-1"></i> Ping TextSMS Gateway &amp; Check Balance
                    </button>
                </div>

                <div id="smsDiagResult" class="p-3 bg-light rounded small" style="min-height: 80px;">
                    <span class="text-muted"><i class="ti ti-info-circle me-1"></i>Click button above to verify API connectivity, partner credentials, and balance.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Lockouts & Brute Force Management -->
    <div class="sa-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-shield-lock text-danger me-2"></i>Locked User Accounts &amp; Security Resets</h5>
                <p class="text-muted small mb-0">Accounts temporarily blocked due to excessive failed password attempts</p>
            </div>
        </div>

        <?php if (empty($lockedUsers)): ?>
            <div class="p-4 bg-light rounded text-center">
                <i class="ti ti-shield-check text-success fs-36 d-block mb-2"></i>
                <h6 class="fw-bold text-dark mb-1">All Clear! No Locked Accounts</h6>
                <p class="small text-muted mb-0">No user accounts are currently locked or under rate-limit lockouts.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>User ID</th>
                            <th>Name &amp; Email</th>
                            <th>Merchant Store</th>
                            <th>Failed Attempts</th>
                            <th>Locked Until</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lockedUsers as $lu): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$lu['id'] ?></td>
                                <td>
                                    <strong class="d-block text-dark"><?= htmlspecialchars($lu['name'] ?: 'User') ?></strong>
                                    <span class="small text-muted"><?= htmlspecialchars($lu['email']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($lu['tenant_name'] ?? 'System') ?></td>
                                <td><span class="badge bg-danger"><?= (int)$lu['login_attempts'] ?> attempts</span></td>
                                <td class="small text-danger fw-semibold"><?= htmlspecialchars($lu['account_locked_until'] ?? 'Locked') ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-success" onclick="unlockUser(<?= (int)$lu['id'] ?>, '<?= addslashes($lu['email']) ?>')">
                                        <i class="ti ti-lock-open me-1"></i> Unlock Account
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Environment & Database Engine Specs -->
    <div class="row g-4">
        <!-- PHP Environment Matrix -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-server text-info me-2"></i>Server &amp; PHP Runtime</h5>
                <p class="text-muted small mb-3">System environment and configuration settings</p>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>PHP Version</span>
                        <strong class="text-dark"><?= $phpVersion ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Web Server Software</span>
                        <strong class="text-dark"><?= htmlspecialchars($serverSoftware) ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Memory Limit</span>
                        <strong class="text-dark"><?= $memoryLimit ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Max Execution Time</span>
                        <strong class="text-dark"><?= $maxExecTime ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Upload Max Filesize</span>
                        <strong class="text-dark"><?= $uploadMax ?> (Post Max: <?= $postMax ?>)</strong>
                    </li>
                </ul>

                <h6 class="fw-bold text-dark mt-3 mb-2 small text-uppercase">Required PHP Extensions</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($extResults as $ext => $loaded): ?>
                        <span class="badge <?= $loaded ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> border">
                            <i class="ti <?= $loaded ? 'ti-check' : 'ti-x' ?> me-1"></i> <?= $ext ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Database Engine Specs -->
        <div class="col-lg-6">
            <div class="sa-card p-4 h-100">
                <h5 class="fw-bold text-dark mb-1"><i class="ti ti-database text-purple me-2"></i>Database Storage &amp; Engine</h5>
                <p class="text-muted small mb-3">MySQL / MariaDB schema diagnostics</p>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Database Name</span>
                        <strong class="text-dark">v-commerce</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Total Registered Tables</span>
                        <strong class="text-dark"><?= $totalTablesCount ?> tables</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Disk Footprint (Data + Indexes)</span>
                        <strong class="text-success"><?= $dbSizeMb ?> MB</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Default Charset</span>
                        <strong class="text-dark">utf8mb4 (Unicode)</strong>
                    </li>
                </ul>

                <div class="p-3 bg-light rounded mt-3">
                    <h6 class="fw-bold text-dark small mb-1"><i class="ti ti-alert-triangle text-warning me-1"></i>Aria / InnoDB Auto-Check</h6>
                    <p class="small text-muted mb-2">If MariaDB tables encounter unclean shutdowns, the table repair tool verifies integrity and rebuilds indexes.</p>
                    <button class="btn btn-sm btn-outline-dark" onclick="optimizeDatabase()">Run Table Repair Now</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function runEmailDiagnostic() {
    var email = $('#testEmailInput').val();
    if (!email) {
        Swal.fire('Input Required', 'Please enter a test email address.', 'warning');
        return;
    }

    $('#emailDiagResult').html('<div class="text-center py-2"><div class="spinner-border spinner-border-sm text-primary me-2"></div> Connecting to SMTP host and dispatching test email...</div>');

    $.post('../api/super-admin/actions.php', {
        action: 'test_smtp',
        recipient: email
    }, function(res) {
        if (res.success) {
            $('#emailDiagResult').html('<div class="alert alert-success mb-0 py-2"><i class="ti ti-check-circle me-1"></i>' + res.message + '</div>');
        } else {
            $('#emailDiagResult').html('<div class="alert alert-danger mb-0 py-2"><i class="ti ti-alert-circle me-1"></i>' + res.message + '</div>');
        }
    }, 'json');
}

function runSmsDiagnostic() {
    $('#smsDiagResult').html('<div class="text-center py-2"><div class="spinner-border spinner-border-sm text-warning me-2"></div> Pinging TextSMS Gateway...</div>');

    $.post('../api/super-admin/actions.php', { action: 'test_sms_gateway' }, function(res) {
        if (res.success) {
            $('#smsDiagResult').html('<div class="alert alert-success mb-0 py-2"><i class="ti ti-check-circle me-1"></i>' + res.message + '</div>');
        } else {
            $('#smsDiagResult').html('<div class="alert alert-danger mb-0 py-2"><i class="ti ti-alert-circle me-1"></i>' + res.message + '</div>');
        }
    }, 'json');
}

function unlockUser(userId, email) {
    Swal.fire({
        title: 'Unlock ' + email + '?',
        text: 'This will reset failed login attempts to 0 and remove account lockouts.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Unlock User'
    }).then((res) => {
        if (res.isConfirmed) {
            $.post('../api/super-admin/actions.php', {
                action: 'unlock_user',
                user_id: userId
            }, function(resp) {
                if (resp.success) {
                    Swal.fire('Unlocked!', resp.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }, 'json');
        }
    });
}

function optimizeDatabase() {
    Swal.fire({
        title: 'Checking & Optimizing Tables...',
        text: 'Inspecting table integrity across v-commerce.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    $.post('../api/super-admin/actions.php', { action: 'optimize_database' }, function(res) {
        if (res.success) {
            Swal.fire('Optimized!', res.message, 'success');
        } else {
            Swal.fire('Error', res.message, 'error');
        }
    }, 'json');
}

function purgeCache() {
    Swal.fire({
        title: 'Purge System Cache?',
        text: 'This will flush PHP OpCode cache, memory caches, and temporary sessions.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Purge Cache'
    }).then((res) => {
        if (res.isConfirmed) {
            $.post('../api/super-admin/actions.php', { action: 'clear_cache' }, function(resp) {
                if (resp.success) {
                    Swal.fire('Cache Cleared!', resp.message, 'success');
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }, 'json');
        }
    });
}
</script>
