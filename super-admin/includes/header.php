<?php
require_once __DIR__ . '/auth_guard.php';

$currentPage = basename($_SERVER['PHP_SELF']);
if ($currentPage === '' || $currentPage === 'super-admin') $currentPage = 'index.php'; // clean URLs: /super-admin/ has no filename
$superAdminEmail = $_SESSION['user_email'] ?? $_SESSION['email'] ?? 'info@veen.africa';
$superAdminName = $_SESSION['user_name'] ?? 'Super Admin';
$intel = getPlatformIntelligence($pdo);
$saInitials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $superAdminName) ?: 'SA', 0, 2));
$saAttentionCount = (int)($intel['pending_sender_ids'] ?? 0) + (int)($intel['locked_users_count'] ?? 0) + (int)($intel['contact_messages_today'] ?? 0);

// Tenant quick-search suggestions for the topbar search
$saSuggestTenants = [];
try {
    $saSuggestTenants = $pdo->query("SELECT name FROM tenants ORDER BY id DESC LIMIT 12")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) { $saSuggestTenants = []; }
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="V-Commerce Founder Center — platform operations, tenants, revenue and intelligence.">
    <title><?= htmlspecialchars($pageTitle ?? 'Command Center') ?> | V-Commerce Super Admin</title>
    <link rel="shortcut icon" type="image/x-icon" href="../images/veenfavicon.png">

    <!-- Apply saved theme before first paint (no flash) -->
    <script>
      (function () {
        try {
          var t = localStorage.getItem('sa-theme');
          if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
          document.documentElement.setAttribute('data-bs-theme', t);
          if (localStorage.getItem('sa-sidebar') === 'collapsed') document.documentElement.classList.add('sa-pre-collapsed');
        } catch (e) {}
      })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/plugins/icons/tabler-icons/tabler-icons.css">
    <link rel="stylesheet" href="../assets/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/super-admin.css?v=5">
    <style> html.sa-pre-collapsed body.superadmin-body .sa-sidebar { width: var(--sa-sidebar-w-collapsed); } </style>
</head>
<body class="superadmin-body">
<?php if (!empty($_SESSION['orig_superadmin_uid'])): ?>
<div class="impersonation-bar">
    <div><i class="ti ti-eye me-2"></i><strong>GHOST MODE ACTIVE:</strong> You are inside Tenant #<?= (int)$_SESSION['tenant_id'] ?> (<?= htmlspecialchars($_SESSION['tenant_name'] ?? 'Store') ?>). Actions affect their live store.</div>
    <button class="btn btn-dark btn-sm rounded-pill px-3" onclick="exitGhostMode()"><i class="ti ti-logout me-1"></i> Return to Super Admin</button>
</div>
<?php endif; ?>

<!-- ============ TOPBAR ============ -->
<header class="sa-topbar">
    <button class="sa-icon-btn d-lg-none" id="sidebarToggleBtn" aria-label="Open navigation"><i class="ti ti-menu-2"></i></button>
    <button class="sa-icon-btn d-none d-lg-inline-flex" id="sidebarCollapseBtn" aria-label="Collapse sidebar" title="Collapse sidebar"><i class="ti ti-layout-sidebar-left-collapse"></i></button>

    <form class="sa-search" method="GET" action="<?= saUrl('tenants') ?>" role="search">
        <i class="ti ti-search"></i>
        <input type="text" name="search" id="saGlobalSearch" placeholder="Search businesses, emails, phones…" autocomplete="off" list="saTenantSuggest" aria-label="Search tenants">
        <datalist id="saTenantSuggest">
            <?php foreach ($saSuggestTenants as $st): ?><option value="<?= htmlspecialchars((string)$st) ?>"></option><?php endforeach; ?>
        </datalist>
        <kbd>⌘K</kbd>
    </form>

    <div class="sa-live-clock d-none d-xl-block" aria-label="Current time, East Africa">
        <div class="t" id="saClock">--:--:--</div>
        <div class="d" id="saDateLine">East Africa Time</div>
    </div>

    <div class="sa-top-divider d-none d-md-block"></div>

    <!-- Health status (compact, one pill) -->
    <div class="d-none d-md-flex align-items-center gap-2 px-3 py-2 rounded-pill border" style="background:var(--sa-surface);border-color:var(--sa-border)!important" title="Database · TextSMS · SMTP">
        <span class="sa-pulse-dot"></span>
        <span class="small fw-semibold" style="color:var(--sa-text-2)">All systems <strong style="color:var(--sa-green)">live</strong></span>
    </div>

    <!-- Theme toggle -->
    <button class="sa-icon-btn sa-theme-toggle" id="saThemeToggle" aria-label="Toggle light and dark mode" title="Toggle theme">
        <span class="sa-theme-track">
            <i class="ti ti-sun"></i><i class="ti ti-moon-stars"></i>
            <span class="sa-theme-thumb"><i class="ti ti-sun-high" id="saThumbIcon"></i></span>
        </span>
    </button>

    <!-- Attention / inbox -->
    <div class="dropdown">
        <button class="sa-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Attention inbox">
            <i class="ti ti-bell"></i>
            <?php if ($saAttentionCount > 0): ?><span class="dot-badge"><?= $saAttentionCount ?></span><?php endif; ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header">Needs your attention</h6></li>
            <li><a class="dropdown-item" href="<?= saUrl('messages') ?>"><i class="ti ti-mail text-info"></i> Customer messages <span class="badge bg-info-subtle ms-auto"><?= (int)($intel['contact_messages_total'] ?? 0) ?></span></a></li>
            <li><a class="dropdown-item" href="<?= saUrl('sender-ids') ?>"><i class="ti ti-id-badge text-warning"></i> Sender ID reviews <span class="badge bg-warning-subtle ms-auto"><?= (int)$intel['pending_sender_ids'] ?></span></a></li>
            <li><a class="dropdown-item" href="<?= saUrl('troubleshoot') ?>"><i class="ti ti-lock text-danger"></i> Locked accounts <span class="badge bg-danger-subtle ms-auto"><?= (int)$intel['locked_users_count'] ?></span></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= url('dashboard') ?>"><i class="ti ti-building-arch text-warning"></i> Switch to my Store POS</a></li>
        </ul>
    </div>

    <div class="sa-top-divider d-none d-sm-block"></div>

    <!-- Admin account -->
    <div class="dropdown">
        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="sa-admin-avatar" style="width:42px;height:42px;border-radius:13px"><?= htmlspecialchars($saInitials) ?></span>
            <span class="d-none d-md-block text-start" style="line-height:1.15">
                <span class="d-block fw-bold small" style="color:var(--sa-text)"><?= htmlspecialchars($superAdminName) ?></span>
                <span class="d-block" style="font-size:12px;color:var(--sa-text-3)"><?= htmlspecialchars($superAdminEmail) ?></span>
            </span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header">Super Admin</h6></li>
            <li><a class="dropdown-item" href="<?= saUrl('troubleshoot') ?>"><i class="ti ti-tool text-primary"></i> System Diagnostics</a></li>
            <li><a class="dropdown-item" href="<?= saUrl('activity-logs') ?>"><i class="ti ti-history text-info"></i> Global Audit Trail</a></li>
            <li><a class="dropdown-item" href="<?= url('dashboard') ?>"><i class="ti ti-arrow-back-up text-warning"></i> Switch to Store POS</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= url('logout') ?>"><i class="ti ti-logout"></i> Sign Out</a></li>
        </ul>
    </div>
</header>
<div class="sa-scrim" id="saScrim"></div>
