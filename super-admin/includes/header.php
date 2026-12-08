<?php
require_once __DIR__ . '/auth_guard.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$superAdminEmail = $_SESSION['user_email'] ?? $_SESSION['email'] ?? 'info@veen.africa';
$superAdminName = $_SESSION['user_name'] ?? 'Super Admin';
$intel = getPlatformIntelligence($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <title><?= $pageTitle ?? 'Command Center' ?> | V-Commerce Super Admin</title>
    <link rel="shortcut icon" type="image/x-icon" href="../images/veenfavicon.png">
    
    <!-- CSS Dependencies -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/plugins/tabler-icons/tabler-icons.css">
    <link rel="stylesheet" href="../assets/plugins/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="../assets/plugins/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="../assets/plugins/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="../assets/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        :root {
            --sa-primary: #4f46e5;
            --sa-primary-dark: #3730a3;
            --sa-bg: #f8fafc;
            --sa-card-bg: #ffffff;
            --sa-sidebar-bg: #0f172a;
            --sa-sidebar-text: #94a3b8;
            --sa-sidebar-active: #6366f1;
        }

        body.superadmin-body {
            background-color: var(--sa-bg);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
        }

        .sa-header {
            background: #0f172a;
            border-bottom: 1px solid #1e293b;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 64px;
            z-index: 1040;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
        }

        .sa-sidebar {
            width: 260px;
            position: fixed;
            top: 64px;
            bottom: 0;
            left: 0;
            background: var(--sa-sidebar-bg);
            border-right: 1px solid #1e293b;
            overflow-y: auto;
            z-index: 1030;
            padding: 18px 0;
        }

        .sa-content-wrapper {
            margin-left: 260px;
            margin-top: 64px;
            padding: 30px;
            min-height: calc(100vh - 64px);
        }

        @media (max-width: 991px) {
            .sa-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            .sa-sidebar.show {
                transform: translateX(0);
            }
            .sa-content-wrapper {
                margin-left: 0;
                padding: 18px;
            }
        }

        .sa-nav-item {
            display: flex;
            align-items: center;
            padding: 11px 22px;
            color: var(--sa-sidebar-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }

        .sa-nav-item i {
            font-size: 18px;
            margin-right: 12px;
            width: 22px;
            text-align: center;
        }

        .sa-nav-item:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
        }

        .sa-nav-item.active {
            color: #ffffff;
            background: rgba(99, 102, 241, 0.15);
            border-left-color: var(--sa-sidebar-active);
            font-weight: 600;
        }

        .sa-badge {
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 9999px;
            font-weight: 600;
        }

        .sa-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
        }

        .sa-kpi-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
            position: relative;
            overflow: hidden;
        }

        .sa-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .status-dot.online { background-color: #10b981; box-shadow: 0 0 6px #10b981; }
        .status-dot.warning { background-color: #f59e0b; }
        .status-dot.danger { background-color: #ef4444; }

        .impersonation-bar {
            background: #f59e0b;
            color: #78350f;
            padding: 8px 24px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 64px;
            z-index: 1035;
        }
    </style>
</head>
<body class="superadmin-body">

<!-- Super Admin Top Header -->
<header class="sa-header">
    <div class="d-flex align-items-center">
        <button class="btn btn-dark d-lg-none me-2" id="sidebarToggleBtn">
            <i class="ti ti-menu-2 fs-18"></i>
        </button>
        <a href="index.php" class="d-flex align-items-center text-decoration-none">
            <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px;">
                <i class="ti ti-shield-lock fs-20"></i>
            </div>
            <div>
                <h6 class="text-white fw-bold mb-0">V-COMMERCE</h6>
                <span class="badge bg-danger text-uppercase" style="font-size: 9px; letter-spacing: 0.8px;">Founder Center</span>
            </div>
        </a>
    </div>

    <!-- Live System Indicators & Actions -->
    <div class="d-flex align-items-center gap-3">
        <div class="d-none d-md-flex align-items-center bg-dark bg-opacity-50 px-3 py-1 rounded-pill border border-secondary border-opacity-25 text-white small">
            <span class="status-dot online"></span>
            <span class="me-3">Database: <strong class="text-success">Connected</strong></span>
            <span class="status-dot online"></span>
            <span class="me-3">TextSMS: <strong class="text-success">Active</strong></span>
            <span class="status-dot online"></span>
            <span>SMTP: <strong class="text-success">Online</strong></span>
        </div>

        <a href="<?= url('dashboard') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3 d-none d-sm-inline-flex align-items-center">
            <i class="ti ti-arrow-back-up me-1"></i> Switch to Store POS
        </a>

        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold me-2" style="width: 34px; height: 34px; font-size: 13px;">
                    SA
                </div>
                <div class="d-none d-sm-block text-start">
                    <span class="d-block fw-semibold small text-white"><?= htmlspecialchars($superAdminName) ?></span>
                    <span class="d-block text-muted" style="font-size: 11px;"><?= htmlspecialchars($superAdminEmail) ?></span>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li><h6 class="dropdown-header">Super Admin Account</h6></li>
                <li><a class="dropdown-item" href="troubleshoot.php"><i class="ti ti-tool me-2 text-primary"></i>System Diagnostics</a></li>
                <li><a class="dropdown-item" href="activity-logs.php"><i class="ti ti-history me-2 text-info"></i>Global Audit Trail</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= url('logout') ?>"><i class="ti ti-logout me-2"></i>Sign Out</a></li>
            </ul>
        </div>
    </div>
</header>

<!-- Impersonation Notice if Active -->
<?php if (!empty($_SESSION['orig_superadmin_uid'])): ?>
<div class="impersonation-bar">
    <div>
        <i class="ti ti-alert-triangle-filled me-2"></i>
        <span><strong>GHOST MODE ACTIVE:</strong> You are currently operating inside Tenant #<?= (int)$_SESSION['tenant_id'] ?> (<?= htmlspecialchars($_SESSION['tenant_name'] ?? 'Store') ?>). Actions will affect their live store.</span>
    </div>
    <button class="btn btn-dark btn-sm rounded-pill px-3" onclick="exitGhostMode()">
        <i class="ti ti-logout me-1"></i> Return to Super Admin
    </button>
</div>
<?php endif; ?>
