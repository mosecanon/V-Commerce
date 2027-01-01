<?php
include_once __DIR__ . '/dbconn.php';

global $pdo;

if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
    // Redirect to signin page
    echo "<script> window.location.href='" . url('signin') . "';</script>";
    exit();
}
if (!isset($_SESSION['tenant_id'])) {
    $_SESSION['tenant_id'] = 0;
}
include_once __DIR__ . '/../api/auth/permission_helper.php';

// ================= SUBSCRIPTION CHECK & FEATURE RESTRICTION =================
include_once __DIR__ . '/helpers.php';
$tenant_id_sub = (int)($_SESSION['tenant_id'] ?? 0);
$is_superuser = (isset($_SESSION['uid']) && $_SESSION['uid'] == -1 && ($_SESSION['role'] ?? '') === 'superuser');
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
$req_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$is_subscription_page = (
    strpos($req_path, 'subscription') !== false ||
    strpos($_SERVER['PHP_SELF'] ?? '', 'subscription') !== false ||
    (isset($_SERVER['SCRIPT_FILENAME']) && strpos($_SERVER['SCRIPT_FILENAME'], 'subscription.php') !== false) ||
    $current_page === 'subscription.php'
);

$_SESSION['subscription_expired'] = is_subscription_expired();
$is_free_user = class_exists('EntitlementService') ? EntitlementService::isFreePlan($tenant_id_sub) : false;
$system_trial_days = class_exists('EntitlementService') ? EntitlementService::getTrialDays() : (function_exists('get_system_trial_days') ? get_system_trial_days() : 30);

// Intercept write actions (POST) when expired
if (!empty($_SESSION['subscription_expired']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $reqUri = $_SERVER['REQUEST_URI'] ?? '';
    if (!$is_subscription_page && strpos($reqUri, 'logout') === false && strpos($reqUri, 'subscription') === false && strpos($reqUri, 'pay') === false) {
        if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Action disabled. Your subscription has expired. Please renew your plan to restore full access.']);
            exit;
        } else {
            echo "<script>window.location.href='" . url('subscription') . "?expired=1';</script>";
            exit;
        }
    }
}

// Intercept mutating GET actions when expired
if (!empty($_SESSION['subscription_expired']) && !$is_subscription_page) {
    $reqUri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($reqUri, 'subscription') === false && strpos($reqUri, 'logout') === false) {
        $block_keywords = ['delete', 'remove', 'toggle', 'approve', 'reject', 'save', 'update', 'create'];
        $has_blocked_get = false;
        foreach ($block_keywords as $keyword) {
            if (isset($_GET[$keyword]) || (isset($_GET['action']) && strpos($_GET['action'], $keyword) !== false)) {
                $has_blocked_get = true;
                break;
            }
        }
        if ($has_blocked_get) {
            if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Action disabled. Your subscription has expired. Please renew your plan to restore full access.']);
                exit;
            } else {
                echo "<script>window.location.href='" . url('subscription') . "?expired=1';</script>";
                exit;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
	
<?php
$site_name = "V-Commerce"; 
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$base_url = defined('BASE_URL') ? BASE_URL : ($protocol . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . "/");
?>
<head>
    <base href="<?= $base_url ?>">

    <!-- Resource Preconnects for CDN Performance on Slow Networks -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdn.datatables.net">

    <!-- Meta Tags -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO -->
    <title><?= $site_name ?> - Smart POS & Inventory Management SaaS</title>
    <meta name="description" content="<?= $site_name ?> is a modern POS SaaS for supermarkets, pharmacies, hotels, clubs, and retail shops. Manage sales, stock, staff, invoices, and reports all in one dashboard.">
    <meta name="keywords" content="pos system, inventory management, SaaS POS, <?= strtolower($site_name) ?>, billing software, retail POS, supermarket POS, pharmacy POS, hotel POS">
    <meta name="author" content="<?= $site_name ?>">
    <meta name="robots" content="index, follow">

    <!-- Open Graph / Facebook -->
    <meta property="og:title" content="<?= $site_name ?> - Smart POS & Inventory Management">
    <meta property="og:description" content="The all-in-one POS system for businesses. Easy invoicing, sales tracking, and inventory management.">
    <meta property="og:image" content="<?= $base_url ?>assets/img/og-image.png">
    <meta property="og:url" content="<?= $base_url ?>">
    <meta property="og:type" content="website">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $site_name ?> - POS SaaS">
    <meta name="twitter:description" content="Grow your business with <?= $site_name ?> POS SaaS.">
    <meta name="twitter:image" content="<?= $base_url ?>assets/img/og-image.png">

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="<?= $base_url ?>images/veenfavicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $base_url ?>images/veenfavicon.png">

    <!-- CSS Dependencies -->
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/bootstrap-datetimepicker.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/animate.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/select2/css/select2.min.css">
    <!--<link rel="stylesheet" href="<?= $base_url ?>assets/css/dataTables.bootstrap5.min.css">-->
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/tabler-icons/tabler-icons.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/jvectormap/jquery-jvectormap-2.0.5.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/@simonwep/pickr/themes/nano.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/quill/quill.snow.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/dark-mode.css?v=20261208-darkfix1">
		<!-- Mobile CSS-->
		<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/intltelinput/css/intlTelInput.css">
    	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/intltelinput/css/demo.css">

    <!-- Sidebar Full-Height & Scrollable Fix -->
    <!-- Responsive Architecture: Desktop, Tablet & Mobile Support -->
    <style>
        html, body {
            min-height: 100% !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow-x: hidden !important;
        }
        html.menu-opened,
        html.menu-opened body {
            overflow: hidden !important;
        }
        .main-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            overflow-x: hidden !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Base Header, Sidebar & Content Layout */
        .header {
            height: 85px !important;
            border-bottom: 1px solid #E6EAED !important;
            z-index: 1040 !important;
        }
        .header .dropdown-menu,
        .main-header .dropdown-menu {
            z-index: 1050 !important;
        }
        .page-wrapper {
            padding-top: 85px !important;
            min-height: 100vh;
        }

        .sidebar {
            display: flex !important;
            flex-direction: column !important;
            padding: 0 !important;
            margin: 0 !important;
            box-sizing: border-box !important;
            background-color: #ffffff !important;
            border-right: 1px solid #E6EAED !important;
        }
        [data-theme="dark"] .sidebar {
            background-color: var(--vc-surface, #1e293b) !important;
            border-right-color: var(--vc-border, #334155) !important;
        }

        /* Sidebar Logo Bar */
        .sidebar .sidebar-logo {
            flex: 0 0 85px !important;
            height: 85px !important;
            min-height: 85px !important;
            max-height: 85px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            padding: 0 20px !important;
            border-bottom: 1px solid #E6EAED !important;
            box-sizing: border-box !important;
            position: relative !important;
        }
        [data-theme="dark"] .sidebar .sidebar-logo {
            border-bottom-color: var(--vc-border, #334155) !important;
        }
        .sidebar .sidebar-logo .logo,
        .header .header-left .logo {
            display: flex !important;
            align-items: center !important;
            height: 100% !important;
            max-height: 70px !important;
        }
        .sidebar .sidebar-logo .logo img,
        .header .header-left .logo img {
            max-height: 58px !important;
            height: auto !important;
            width: auto !important;
            max-width: 175px !important;
            object-fit: contain !important;
            display: block !important;
        }

        /* Exactly ONE sidebar logo in every mode/state:
           light -> colour logo, dark -> white logo, collapsed mini -> small logo.
           (Previously both colour + white logos could render side-by-side.) */
        .sidebar .sidebar-logo .logo-white,
        .sidebar .sidebar-logo .logo-small {
            display: none !important;
        }
        [data-theme="dark"] .sidebar .sidebar-logo .logo-normal {
            display: none !important;
        }
        [data-theme="dark"] .sidebar .sidebar-logo .logo-white {
            display: flex !important;
        }
        body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-logo .logo-normal,
        body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-logo .logo-white {
            display: none !important;
        }
        body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-logo .logo-small {
            display: block !important;
        }

        /* Sidebar Inner & Scroll */
        .sidebar .modern-profile,
        .sidebar .sidebar-header {
            flex: 0 0 auto !important;
        }
        .sidebar .sidebar-inner {
            flex: 1 1 auto !important;
            width: 100% !important;
            height: calc(100% - 85px) !important;
            min-height: 0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            -webkit-overflow-scrolling: touch !important;
            padding-bottom: 80px !important;
            box-sizing: border-box !important;
        }
        .sidebar .sidebar-menu {
            padding-bottom: 80px !important;
        }
        .sidebar .slimScrollDiv {
            height: 100% !important;
            min-height: 100% !important;
            flex: 1 1 0% !important;
        }
        .sidebar .sidebar-inner::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar .sidebar-inner::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar .sidebar-inner::-webkit-scrollbar-thumb {
            background: rgba(23, 111, 184, 0.35);
            border-radius: 4px;
        }
        .sidebar .sidebar-inner::-webkit-scrollbar-thumb:hover {
            background: rgba(23, 111, 184, 0.65);
        }
        [data-theme="dark"] .sidebar .sidebar-inner::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.25);
        }

        /* =========================================================
           DESKTOP (>= 992px)
           ========================================================= */
        @media (min-width: 992px) {
            .sidebar {
                position: fixed !important;
                top: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                width: 252px !important;
                height: 100vh !important;
                min-height: 100% !important;
                max-height: none !important;
                z-index: 1001 !important;
                transform: none !important;
                visibility: visible !important;
                pointer-events: auto !important;
                transition: width 0.3s ease, margin-left 0.3s ease !important;
            }
            body.mini-sidebar:not(.expand-menu) .sidebar {
                width: 86px !important;
            }
            body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-logo {
                padding: 0 10px !important;
                justify-content: center !important;
            }
            body.mini-sidebar:not(.expand-menu) .sidebar .sidebar-logo .logo-small img,
            body.mini-sidebar:not(.expand-menu) .header-left .logo-small img {
                max-height: 48px !important;
                max-width: 48px !important;
                object-fit: contain !important;
            }
            .sidebar .sidebar-logo #toggle_btn {
                position: absolute !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                right: -13px !important;
                display: flex !important;
                align-items: center;
                justify-content: center;
                z-index: 10;
            }
            .header {
                left: 252px !important;
                right: 0 !important;
                width: auto !important;
                z-index: 999 !important;
                transition: left 0.3s ease !important;
            }
            body.mini-sidebar:not(.expand-menu) .header {
                left: 86px !important;
            }
            .header .header-left {
                display: none !important;
            }
            .header .main-header {
                height: 85px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                width: 100% !important;
                padding: 0 20px !important;
                box-sizing: border-box !important;
            }
            .header .user-menu {
                height: 85px !important;
                display: flex !important;
                align-items: center !important;
                margin-left: auto !important;
            }
            .header .mobile_btn,
            .header .mobile-user-menu {
                display: none !important;
            }
            .page-wrapper {
                margin-left: 252px !important;
                margin-right: 0 !important;
                width: auto !important;
                max-width: none !important;
                transition: margin-left 0.3s ease !important;
            }
            body.mini-sidebar:not(.expand-menu) .page-wrapper {
                margin-left: 86px !important;
            }
            .page-wrapper .content {
                width: 100% !important;
                max-width: none !important;
                box-sizing: border-box !important;
            }
            .sidebar-overlay {
                display: none !important;
            }
        }

        /* =========================================================
           MOBILE & TABLET (<= 991.98px)
           ========================================================= */
        @media (max-width: 991.98px) {
            html {
                zoom: 100% !important;
            }
            .header {
                height: 85px !important;
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                z-index: 1020 !important;
            }
            .header .main-header {
                height: 85px !important;
                position: relative !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            .header .header-left {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                height: 85px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                pointer-events: none !important;
                z-index: 1010 !important;
                padding: 0 65px !important;
                box-sizing: border-box !important;
                margin: 0 !important;
            }
            .header .header-left a {
                pointer-events: auto !important;
            }
            .header .header-left .logo img {
                max-height: 48px !important;
                max-width: 140px !important;
                object-fit: contain !important;
            }
            .header .mobile_btn {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 65px !important;
                height: 85px !important;
                z-index: 1030 !important;
                padding: 0 !important;
                cursor: pointer !important;
                pointer-events: auto !important;
                text-decoration: none !important;
            }
            .header .mobile_btn .bar-icon {
                margin-top: 0 !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: center !important;
                width: 24px !important;
                gap: 5px !important;
            }
            .header .mobile_btn .bar-icon span {
                background-color: #176FB8 !important;
                height: 3px !important;
                width: 24px !important;
                margin: 0 !important;
                border-radius: 2px !important;
                transition: all 0.3s ease !important;
            }
            .header .mobile_btn .bar-icon span:nth-child(2) {
                width: 16px !important;
            }
            [data-theme="dark"] .header .mobile_btn .bar-icon span {
                background-color: #ffffff !important;
            }
            .header .mobile-user-menu {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                position: absolute !important;
                top: 0 !important;
                right: 0 !important;
                width: 65px !important;
                height: 85px !important;
                z-index: 1030 !important;
                padding: 0 !important;
                cursor: pointer !important;
                pointer-events: auto !important;
            }
            .header .mobile-user-menu a {
                color: #176FB8 !important;
                font-size: 20px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 100% !important;
                height: 100% !important;
            }
            [data-theme="dark"] .header .mobile-user-menu a {
                color: #ffffff !important;
            }
            .header .user-menu {
                display: none !important;
            }
            .page-wrapper {
                margin: 0 !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                padding-top: 85px !important;
                overflow-x: hidden !important;
                box-sizing: border-box !important;
            }
            .page-wrapper .content {
                padding: 15px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                margin: 0 !important;
            }

            /* Mobile Sidebar Drawer (Off-screen by default) */
            .sidebar {
                position: fixed !important;
                top: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                width: 285px !important;
                max-width: 85vw !important;
                height: 100vh !important;
                z-index: 1060 !important;
                transform: translateX(-105%) !important;
                -webkit-transform: translateX(-105%) !important;
                visibility: hidden !important;
                pointer-events: none !important;
                transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.35s ease !important;
                box-shadow: none !important;
            }

            /* Mobile Sidebar OPEN state */
            .main-wrapper.slide-nav .sidebar,
            body.slide-nav .sidebar,
            html.menu-opened .sidebar {
                transform: translateX(0) !important;
                -webkit-transform: translateX(0) !important;
                visibility: visible !important;
                pointer-events: auto !important;
                box-shadow: 0 0 30px rgba(0, 0, 0, 0.35) !important;
            }

            /* Mobile Close Button in Sidebar Header */
            .sidebar-close {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 36px !important;
                height: 36px !important;
                border-radius: 50% !important;
                color: #64748b !important;
                background: rgba(0, 0, 0, 0.06) !important;
                cursor: pointer !important;
                border: none !important;
                transition: all 0.2s ease !important;
            }
            .sidebar-close:hover {
                background: rgba(23, 111, 184, 0.15) !important;
                color: #176FB8 !important;
            }
            [data-theme="dark"] .sidebar-close {
                color: #cbd5e1 !important;
                background: rgba(255, 255, 255, 0.1) !important;
            }
            [data-theme="dark"] .sidebar-close:hover {
                background: rgba(23, 111, 184, 0.3) !important;
                color: #ffffff !important;
            }

            /* Dark Overlay Backdrop */
            .sidebar-overlay {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                width: 100% !important;
                height: 100% !important;
                background: rgba(0, 0, 0, 0.6) !important;
                backdrop-filter: blur(2px) !important;
                -webkit-backdrop-filter: blur(2px) !important;
                z-index: 1050 !important;
                display: none;
                opacity: 0;
                transition: opacity 0.3s ease !important;
                cursor: pointer !important;
            }
            .sidebar-overlay.opened {
                display: block !important;
                opacity: 1 !important;
            }

            /* Hamburger icon transformation when open */
            html.menu-opened .header .mobile_btn .bar-icon span:first-child {
                transform: translateY(8px) rotate(45deg) !important;
            }
            html.menu-opened .header .mobile_btn .bar-icon span:nth-child(2) {
                opacity: 0 !important;
                transform: scale(0) !important;
            }
            html.menu-opened .header .mobile_btn .bar-icon span:last-child {
                transform: translateY(-8px) rotate(-45deg) !important;
            }
        }

        /* Subscription Expired Banner & Feature Lockdown */
        .subscription-expired-banner {
            position: sticky;
            top: 85px;
            margin-top: 85px;
            margin-left: 252px;
            z-index: 995;
            background: linear-gradient(90deg, #dc2626 0%, #991b1b 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220,38,38,0.25);
            transition: margin-left 0.3s ease;
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }
        body.mini-sidebar:not(.expand-menu) .subscription-expired-banner {
            margin-left: 86px;
        }
        body.mini-sidebar.expand-menu .subscription-expired-banner {
            margin-left: 252px;
        }
        @media (max-width: 991.98px) {
            .subscription-expired-banner {
                margin-left: 0 !important;
                margin-top: 85px !important;
                top: 85px !important;
            }
        }
        body.subscription-expired-active .page-wrapper {
            padding-top: 15px !important;
        }

        /* Disabled Appearance only for Content Action Buttons (Sidebar links remain 100% active) */
        body.subscription-expired-active:not(.page-subscription) .content .btn-added,
        body.subscription-expired-active:not(.page-subscription) .content .btn-create-action,
        body.subscription-expired-active:not(.page-subscription) .content .page-header button[data-bs-target*="add"],
        body.subscription-expired-active:not(.page-subscription) .content .page-header button[data-bs-target*="create"],
        body.subscription-expired-active:not(.page-subscription) .content .page-header a[data-bs-target*="add"],
        body.subscription-expired-active:not(.page-subscription) .content .page-header a[data-bs-target*="create"] {
            opacity: 0.8;
            cursor: not-allowed !important;
        }

        /* ================= GLOBAL TOP NAV SEARCH & LIVE SUGGESTIONS ================= */
        .top-nav-search {
            position: relative;
        }
        .top-nav-search .searchinputs {
            display: flex;
            align-items: center;
            position: relative;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease-in-out;
            padding: 0 !important;
        }
        .top-nav-search .searchinputs:focus-within {
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .top-nav-search .searchinputs input {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            padding-left: 36px !important;
            padding-right: 58px !important;
            font-size: 13px !important;
            height: 38px !important;
            width: 250px;
            color: #1e293b;
            transition: width 0.2s ease;
        }
        @media (min-width: 1400px) {
            .top-nav-search .searchinputs input {
                width: 320px;
            }
        }
        .top-nav-search .search-addon.default-search-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: #94a3b8;
            font-size: 15px;
            line-height: 1;
        }
        .top-nav-search .search-addon.clear-btn {
            position: absolute;
            right: 42px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            padding: 2px 4px;
            border-radius: 50%;
            line-height: 1;
            font-size: 14px;
            transition: color 0.15s ease;
            z-index: 5;
        }
        .top-nav-search .search-addon.clear-btn:hover {
            color: #dc2626;
            background: rgba(220, 38, 38, 0.1);
        }
        .top-nav-search .input-group-text.cmd-k-badge {
            background: transparent !important;
            border: none !important;
            padding: 0 8px 0 0 !important;
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
        }
        .top-nav-search .input-group-text.cmd-k-badge kbd {
            background: #e2e8f0;
            color: #64748b;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
        }

        /* Dropdown suggestions container */
        .global-search-dropdown {
            position: absolute !important;
            top: calc(100% + 8px) !important;
            left: 0 !important;
            width: 440px !important;
            max-width: 92vw !important;
            max-height: 480px !important;
            overflow-y: auto !important;
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(0, 0, 0, 0.05) !important;
            z-index: 1060 !important;
            padding: 0 !important;
            margin: 0 !important;
            display: none;
            scrollbar-width: thin;
        }
        .global-search-dropdown.show {
            display: block !important;
            animation: gsearchFadeIn 0.15s ease-out;
        }
        @keyframes gsearchFadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .gsearch-header {
            padding: 8px 14px 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #94a3b8;
            background: #fafafa;
            border-bottom: 1px solid #f1f5f9;
        }
        .gsearch-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .gsearch-tag-item {
            font-size: 12px;
            padding: 4px 10px;
            background: #f1f5f9;
            color: #334155;
            border-radius: 20px;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .gsearch-tag-item:hover {
            background: #2563eb;
            color: #ffffff;
        }

        .gsearch-list {
            list-style: none;
            padding: 4px 0;
            margin: 0;
        }
        .gsearch-item-link {
            display: flex;
            align-items: center;
            padding: 8px 14px;
            text-decoration: none !important;
            color: #1e293b;
            border-left: 3px solid transparent;
            transition: background-color 0.12s ease, border-color 0.12s ease;
            cursor: pointer;
        }
        .gsearch-item-link:hover,
        .gsearch-item-link.is-selected {
            background-color: #f1f5f9;
            border-left-color: #2563eb;
            color: #0f172a;
        }
        .gsearch-item-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e0e7ff;
            color: #3730a3;
            font-size: 16px;
            margin-right: 12px;
            flex-shrink: 0;
        }
        .gsearch-item-content {
            flex-grow: 1;
            min-width: 0;
        }
        .gsearch-item-title {
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .gsearch-item-subtitle {
            font-size: 11.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .gsearch-item-badge {
            font-size: 10.5px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            margin-left: 8px;
            flex-shrink: 0;
        }
        .gsearch-item-link:hover .gsearch-item-badge,
        .gsearch-item-link.is-selected .gsearch-item-badge {
            background: #e2e8f0;
            color: #1e293b;
        }
        .gsearch-footer {
            padding: 7px 14px;
            font-size: 11px;
            color: #94a3b8;
            background: #fafafa;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .gsearch-footer kbd {
            background: #e2e8f0;
            color: #475569;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 10px;
        }
        .gsearch-empty {
            padding: 24px 16px;
            text-align: center;
            color: #64748b;
        }
        .gsearch-empty i {
            font-size: 28px;
            color: #cbd5e1;
            display: block;
            margin-bottom: 8px;
        }
        .gsearch-highlight {
            background-color: #fef08a;
            color: #854d0e;
            font-weight: 700;
            padding: 0 1px;
            border-radius: 2px;
        }

        /* Dark Mode Overrides */
        [data-theme="dark"] .top-nav-search .searchinputs {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
        }
        [data-theme="dark"] .top-nav-search .searchinputs:focus-within {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important;
        }
        [data-theme="dark"] .top-nav-search .searchinputs input {
            color: #f8fafc !important;
        }
        [data-theme="dark"] .top-nav-search .input-group-text.cmd-k-badge kbd {
            background: #334155;
            color: #cbd5e1;
            border-color: #475569;
        }
        [data-theme="dark"] .global-search-dropdown {
            background: #1e2430 !important;
            border-color: #334155 !important;
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.08) !important;
        }
        [data-theme="dark"] .gsearch-header {
            background: #191e28;
            border-color: #2a3344;
            color: #94a3b8;
        }
        [data-theme="dark"] .gsearch-tags {
            border-color: #2a3344;
        }
        [data-theme="dark"] .gsearch-tag-item {
            background: #283344;
            color: #cbd5e1;
        }
        [data-theme="dark"] .gsearch-tag-item:hover {
            background: #3b82f6;
            color: #ffffff;
        }
        [data-theme="dark"] .gsearch-item-link {
            color: #e2e8f0;
        }
        [data-theme="dark"] .gsearch-item-link:hover,
        [data-theme="dark"] .gsearch-item-link.is-selected {
            background-color: #283344;
            border-left-color: #3b82f6;
            color: #ffffff;
        }
        [data-theme="dark"] .gsearch-item-icon {
            background: #2a354f;
            color: #93c5fd;
        }
        [data-theme="dark"] .gsearch-item-subtitle {
            color: #94a3b8;
        }
        [data-theme="dark"] .gsearch-item-badge {
            background: #283344;
            color: #94a3b8;
        }
        [data-theme="dark"] .gsearch-item-link:hover .gsearch-item-badge,
        [data-theme="dark"] .gsearch-item-link.is-selected .gsearch-item-badge {
            background: #334155;
            color: #e2e8f0;
        }
        [data-theme="dark"] .gsearch-footer {
            background: #191e28;
            border-color: #2a3344;
            color: #64748b;
        }
        [data-theme="dark"] .gsearch-footer kbd {
            background: #334155;
            color: #cbd5e1;
        }
        [data-theme="dark"] .gsearch-highlight {
            background-color: #854d0e;
            color: #fef08a;
        }

        /* Mobile Search Responsiveness */
        @media (max-width: 991.96px) {
            .header .top-nav-search {
                margin-right: 8px;
            }
            .header .top-nav-search.active {
                position: absolute !important;
                left: 10px !important;
                right: 10px !important;
                top: 15px !important;
                z-index: 1070 !important;
                width: auto !important;
            }
            .header .top-nav-search.active .searchinputs {
                width: 100% !important;
                display: flex !important;
            }
            .header .top-nav-search.active .searchinputs input {
                width: 100% !important;
            }
            .header .top-nav-search:not(.active) .searchinputs {
                display: none !important;
            }
            .global-search-dropdown {
                width: 100% !important;
                max-width: 100% !important;
                left: 0 !important;
                right: 0 !important;
            }
        }

        /* Prevent sidebar text overflow */
        .sidebar .sidebar-menu li a > span:not(.badge):not(.menu-arrow) {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            display: inline-block !important;
            vertical-align: middle !important;
            max-width: 170px !important;
        }

        /* Universal Modal Close Button (X) Fix across all modals & themes */
        .modal-header .btn-close,
        .modal .btn-close,
        .modal-header .close,
        .modal .close {
            box-sizing: border-box !important;
            width: 28px !important;
            height: 28px !important;
            min-width: 28px !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 50% !important;
            background: rgba(0, 0, 0, 0.08) !important;
            color: #1f2937 !important;
            opacity: 0.85 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            z-index: 1060 !important;
            margin: 0 !important;
            text-indent: 0 !important;
            box-shadow: none !important;
            transition: all 0.2s ease !important;
        }
        .modal-header .btn-close::before,
        .modal .btn-close::before,
        .modal-header .close:empty::before,
        .modal .close:empty::before {
            content: "✕" !important;
            font-size: 14px !important;
            font-weight: 800 !important;
            line-height: 1 !important;
            color: inherit !important;
            display: block !important;
        }
        .modal-header .btn-close:hover,
        .modal .btn-close:hover,
        .modal-header .close:hover,
        .modal .close:hover {
            background: #dc2626 !important;
            color: #ffffff !important;
            opacity: 1 !important;
            transform: scale(1.08) !important;
        }
        .modal-header.bg-primary .btn-close,
        .modal-header.bg-dark .btn-close,
        .modal-header.bg-primary .close,
        .modal-header.bg-dark .close {
            background: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
        }
        .modal-header.bg-primary .btn-close:hover,
        .modal-header.bg-dark .btn-close:hover,
        .modal-header.bg-primary .close:hover,
        .modal-header.bg-dark .close:hover {
            background: #dc2626 !important;
            color: #ffffff !important;
        }
    </style>

    <!-- Scripts 
	<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
	<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />-->
    <script src="<?= $base_url ?>assets/js/theme-script.js"></script>
    <script src="<?= $base_url ?>assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
    <!-- Modern alert system (single source for every popup): styles every Swal dialog, routes alert()/showToast()/toastr()/inline confirm() through the modern design -->
    <script src="<?= $base_url ?>assets/js/modern-alerts.js?v=20261209"></script>
	


</head>
	
	<body class="<?= (!empty($_SESSION['subscription_expired']) ? 'subscription-expired-active' : '') . ($is_subscription_page ? ' page-subscription' : '') ?>">
		<!--
		<div id="global-loader" >
			<div class="whirly-loader"> </div>
		</div> -->
		<!-- Main Wrapper -->
		<div class="main-wrapper">

		<?php if (!empty($_SESSION['orig_superadmin_uid'])): ?>
		<div style="background: #f59e0b; color: #78350f; padding: 10px 24px; font-size: 14px; font-weight: 600; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 99999; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
			<div>
				<i class="ti ti-alert-triangle-filled me-2"></i>
				<span><strong>GHOST MODE (SUPER ADMIN):</strong> You are currently impersonating <u><?= htmlspecialchars($_SESSION['tenant_name'] ?? 'Merchant') ?></u> (#<?= (int)$_SESSION['tenant_id'] ?>).</span>
			</div>
			<button type="button" class="btn btn-dark btn-sm rounded-pill px-3 py-1 fw-bold" onclick="$.post('<?= $base_url ?>api/super-admin/actions.php', { action: 'exit_impersonation' }, function(r){ window.location.href='<?= $base_url ?>super-admin/index.php'; }, 'json');">
				<i class="ti ti-logout me-1"></i> Exit &amp; Return to Super Admin
			</button>
		</div>
		<?php endif; ?>

			<!-- Header -->
			<div class="header">
				<div class="main-header">
	
					<!-- Logo removed from header: the single brand logo lives in the sidebar -->

					<a id="mobile_btn" class="mobile_btn" href="#sidebar" aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation menu">
						<span class="bar-icon">
							<span></span>
							<span></span>
							<span></span>
						</span>
					</a>
	
					<!-- Header Menu -->
					<ul class="nav user-menu">
	
						<!-- Global Navigation Search -->
						<?php
						$globalNavSearchIndex = [
							// Main
							[
								'title' => 'Dashboard',
								'category' => 'Main',
								'url' => url('dashboard'),
								'icon' => 'ti ti-layout-grid',
								'badge' => 'Main',
								'tags' => ['overview', 'analytics', 'kpi', 'home', 'main', 'summary'],
								'allowed' => true,
							],
							// Sales & POS
							[
								'title' => 'Point of Sale (POS)',
								'category' => 'Sales',
								'url' => url('pos'),
								'icon' => 'ti ti-device-laptop',
								'badge' => 'POS',
								'tags' => ['pos', 'checkout', 'register', 'cashier', 'terminal', 'billing', 'sell'],
								'allowed' => hasPermission('create_sales') || hasPermission('all_sales'),
							],
							[
								'title' => 'Quotations',
								'category' => 'Sales',
								'url' => url('crm-quotes'),
								'icon' => 'ti ti-file-dollar',
								'badge' => 'Sales',
								'tags' => ['quote', 'quotations', 'estimates', 'proforma', 'pricing'],
								'allowed' => hasPermission('read_quotations'),
							],
							[
								'title' => 'Create Quotation',
								'category' => 'Sales',
								'url' => url('crm-quotes/create'),
								'icon' => 'ti ti-file-plus',
								'badge' => 'Sales',
								'tags' => ['new quote', 'create quotation', 'estimate'],
								'allowed' => hasPermission('create_quotations') || hasPermission('read_quotations'),
							],
							[
								'title' => 'Client Invoices',
								'category' => 'Sales',
								'url' => url('crm-invoices'),
								'icon' => 'ti ti-receipt',
								'badge' => 'Sales',
								'tags' => ['invoice', 'invoices', 'bills', 'billing', 'receipts', 'payments'],
								'allowed' => hasPermission('read_invoices'),
							],
							[
								'title' => 'Create Invoice',
								'category' => 'Sales',
								'url' => url('crm-invoices/create'),
								'icon' => 'ti ti-file-plus',
								'badge' => 'Sales',
								'tags' => ['new invoice', 'create invoice', 'bill customer'],
								'allowed' => hasPermission('create_invoices') || hasPermission('read_invoices'),
							],
							[
								'title' => 'Sales Returns',
								'category' => 'Sales',
								'url' => url('sales-returns'),
								'icon' => 'ti ti-arrow-back-up',
								'badge' => 'Sales',
								'tags' => ['returns', 'returned goods', 'refund', 'credit note'],
								'allowed' => hasPermission('read_sales') || hasPermission('all_sales'),
							],
							[
								'title' => 'Refunds',
								'category' => 'Sales',
								'url' => url('refunds'),
								'icon' => 'ti ti-cash',
								'badge' => 'Sales',
								'tags' => ['refunds', 'refund approval', 'payout', 'money back'],
								'allowed' => hasPermission('approve_refunds') || hasPermission('all_sales'),
							],
							// Customers & CRM
							[
								'title' => 'Customers',
								'category' => 'Customers',
								'url' => url('customers'),
								'icon' => 'ti ti-users-group',
								'badge' => 'CRM',
								'tags' => ['clients', 'buyers', 'contacts', 'customers list', 'debtors'],
								'allowed' => hasPermission('read_customers') || hasPermission('all_customers'),
							],
							[
								'title' => 'Leads Pipeline',
								'category' => 'Customers',
								'url' => url('leads'),
								'icon' => 'ti ti-speakerphone',
								'badge' => 'CRM',
								'tags' => ['leads', 'crm', 'pipeline', 'opportunities', 'prospects'],
								'allowed' => hasPermission('read_leads'),
							],
							[
								'title' => 'Proposals & Deals',
								'category' => 'Customers',
								'url' => url('proposals'),
								'icon' => 'ti ti-file-description',
								'badge' => 'CRM',
								'tags' => ['proposals', 'deals', 'contracts', 'bids'],
								'allowed' => hasPermission('read_proposals'),
							],
							// Inventory & Products
							[
								'title' => 'Products List',
								'category' => 'Inventory',
								'url' => url('products'),
								'icon' => 'ti ti-box',
								'badge' => 'Stock',
								'tags' => ['products', 'items', 'stock', 'catalog', 'sku', 'barcode'],
								'allowed' => hasPermission('read_products') || hasPermission('all_products'),
							],
							[
								'title' => 'Create Product',
								'category' => 'Inventory',
								'url' => url('add-product'),
								'icon' => 'ti ti-table-plus',
								'badge' => 'Stock',
								'tags' => ['new product', 'add product', 'add item', 'create stock'],
								'allowed' => hasPermission('create_products') || hasPermission('all_products'),
							],
							[
								'title' => 'Stock Management',
								'category' => 'Inventory',
								'url' => url('manage-stocks'),
								'icon' => 'ti ti-stack-3',
								'badge' => 'Stock',
								'tags' => ['stock levels', 'inventory management', 'stock history', 'quantity'],
								'allowed' => hasPermission('read_inventory') || hasPermission('all_inventory'),
							],
							[
								'title' => 'Low Stock Alerts',
								'category' => 'Inventory',
								'url' => url('low-stocks'),
								'icon' => 'ti ti-trending-up-2',
								'badge' => 'Stock',
								'tags' => ['low stock', 'warning', 'shortage', 'reorder level'],
								'allowed' => hasPermission('read_products') || hasPermission('all_products'),
							],
							[
								'title' => 'Stock Adjustment',
								'category' => 'Inventory',
								'url' => url('stock-adjustment'),
								'icon' => 'ti ti-stairs-up',
								'badge' => 'Stock',
								'tags' => ['adjust stock', 'reconcile', 'stock count', 'damage', 'discrepancy'],
								'allowed' => hasPermission('write_inventory') || hasPermission('all_inventory'),
							],
							[
								'title' => 'Expired Products',
								'category' => 'Inventory',
								'url' => url('product-expiry-report'),
								'icon' => 'ti ti-progress-alert',
								'badge' => 'Stock',
								'tags' => ['expiry', 'expired stock', 'expiration date', 'spoilage'],
								'allowed' => hasPermission('read_products') || hasPermission('all_products'),
							],
							[
								'title' => 'Categories',
								'category' => 'Inventory',
								'url' => url('categories'),
								'icon' => 'ti ti-list-details',
								'badge' => 'Stock',
								'tags' => ['categories', 'groups', 'item types', 'product classification'],
								'allowed' => hasPermission('read_categories'),
							],
							[
								'title' => 'Sub Categories',
								'category' => 'Inventory',
								'url' => url('subcategories'),
								'icon' => 'ti ti-carousel-vertical',
								'badge' => 'Stock',
								'tags' => ['sub categories', 'child category'],
								'allowed' => hasPermission('read_subcategories'),
							],
							[
								'title' => 'Brands',
								'category' => 'Inventory',
								'url' => url('brands'),
								'icon' => 'ti ti-triangles',
								'badge' => 'Stock',
								'tags' => ['brands', 'manufacturers', 'makers', 'labels'],
								'allowed' => hasPermission('read_brands'),
							],
							// Suppliers
							[
								'title' => 'Suppliers',
								'category' => 'Suppliers',
								'url' => url('suppliers'),
								'icon' => 'ti ti-user-dollar',
								'badge' => 'Suppliers',
								'tags' => ['suppliers', 'vendors', 'creditors', 'purchasing'],
								'allowed' => hasPermission('read_suppliers') || hasPermission('all_suppliers'),
							],
							// Finance & Accounting
							[
								'title' => 'Ledger Transactions',
								'category' => 'Finance',
								'url' => url('transactions'),
								'icon' => 'ti ti-arrows-exchange',
								'badge' => 'Finance',
								'tags' => ['ledger', 'accounting', 'journal', 'cash flow', 'transactions'],
								'allowed' => hasPermission('read_transactions') || hasPermission('read_accounting'),
							],
							[
								'title' => 'Expenditures',
								'category' => 'Finance',
								'url' => url('expenditures'),
								'icon' => 'ti ti-cash-off',
								'badge' => 'Finance',
								'tags' => ['expenditures', 'expenses', 'costs', 'petty cash', 'spending'],
								'allowed' => hasPermission('read_expenditures') || hasPermission('read_accounting'),
							],
							[
								'title' => 'Tax Configuration',
								'category' => 'Finance',
								'url' => url('taxes'),
								'icon' => 'ti ti-percentage',
								'badge' => 'Finance',
								'tags' => ['taxes', 'vat', 'gst', 'tax rates', 'sales tax'],
								'allowed' => hasPermission('read_taxes') || hasPermission('read_settings'),
							],
							[
								'title' => 'Ledger Categories',
								'category' => 'Finance',
								'url' => url('transaction-categories'),
								'icon' => 'ti ti-category',
								'badge' => 'Finance',
								'tags' => ['ledger categories', 'expense categories', 'chart of accounts'],
								'allowed' => hasPermission('read_transactions') || hasPermission('read_accounting'),
							],
							// Reports & Analytics
							[
								'title' => 'Sales Report',
								'category' => 'Reports',
								'url' => url('sales-report'),
								'icon' => 'ti ti-chart-bar',
								'badge' => 'Reports',
								'tags' => ['sales report', 'revenue', 'daily sales', 'sales analytics', 'biller report'],
								'allowed' => hasPermission('read_reports') || hasPermission('all_reports'),
							],
							[
								'title' => 'Best Seller Report',
								'category' => 'Reports',
								'url' => url('best-seller'),
								'icon' => 'ti ti-award',
								'badge' => 'Reports',
								'tags' => ['best seller', 'top products', 'fast moving items'],
								'allowed' => hasPermission('read_reports') || hasPermission('all_reports'),
							],
							[
								'title' => 'Inventory Report',
								'category' => 'Reports',
								'url' => url('inventory-report'),
								'icon' => 'ti ti-triangle-inverted',
								'badge' => 'Reports',
								'tags' => ['inventory report', 'stock report', 'valuation'],
								'allowed' => hasPermission('read_reports') || hasPermission('all_reports'),
							],
							[
								'title' => 'Product Report',
								'category' => 'Reports',
								'url' => url('product-report'),
								'icon' => 'ti ti-report-analytics',
								'badge' => 'Reports',
								'tags' => ['product report', 'product performance', 'quantity sold'],
								'allowed' => hasPermission('read_reports') || hasPermission('all_reports'),
							],
							[
								'title' => 'Product Quantity Alert',
								'category' => 'Reports',
								'url' => url('product-quantity-alert'),
								'icon' => 'ti ti-bell-ringing',
								'badge' => 'Reports',
								'tags' => ['quantity alert', 'min stock', 'stock warning'],
								'allowed' => hasPermission('read_reports') || hasPermission('all_reports'),
							],
							// Company
							[
								'title' => 'Branches & Warehouses',
								'category' => 'Company',
								'url' => url('branches'),
								'icon' => 'ti ti-archive',
								'badge' => 'Company',
								'tags' => ['branches', 'stores', 'warehouses', 'locations', 'outlets'],
								'allowed' => hasPermission('view_branches') || hasPermission('all_branches'),
							],
							// Workspace
							[
								'title' => 'Projects Board',
								'category' => 'Workspace',
								'url' => url('projects'),
								'icon' => 'ti ti-briefcase',
								'badge' => 'Workspace',
								'tags' => ['projects', 'kanban', 'project board', 'milestones'],
								'allowed' => hasPermission('read_projects'),
							],
							[
								'title' => 'Workspace Tasks',
								'category' => 'Workspace',
								'url' => url('workspace-tasks'),
								'icon' => 'ti ti-checkbox',
								'badge' => 'Workspace',
								'tags' => ['tasks', 'to-do', 'assignments', 'checklist'],
								'allowed' => hasPermission('read_tasks'),
							],
							[
								'title' => 'File Storage',
								'category' => 'Workspace',
								'url' => url('file-storage'),
								'icon' => 'ti ti-cloud-upload',
								'badge' => 'Workspace',
								'tags' => ['file storage', 'documents', 'cloud files', 'attachments'],
								'allowed' => hasPermission('read_file_storage'),
							],
							[
								'title' => 'Sticky Notes',
								'category' => 'Workspace',
								'url' => url('sticky-notes'),
								'icon' => 'ti ti-notes',
								'badge' => 'Workspace',
								'tags' => ['sticky notes', 'memos', 'scratchpad', 'reminders'],
								'allowed' => hasPermission('read_sticky_notes'),
							],
							// Human Resources
							[
								'title' => 'Employees',
								'category' => 'Human Resources',
								'url' => url('employees'),
								'icon' => 'ti ti-id-badge',
								'badge' => 'HR',
								'tags' => ['employees', 'staff', 'workers', 'team members'],
								'allowed' => hasPermission('read_employees'),
							],
							[
								'title' => 'Payroll & Salaries',
								'category' => 'Human Resources',
								'url' => url('hr-salaries'),
								'icon' => 'ti ti-moneybag',
								'badge' => 'HR',
								'tags' => ['payroll', 'salaries', 'wages', 'payslips'],
								'allowed' => hasPermission('read_salaries'),
							],
							[
								'title' => 'Leave Management',
								'category' => 'Human Resources',
								'url' => url('hr-leaves'),
								'icon' => 'ti ti-beach',
								'badge' => 'HR',
								'tags' => ['leaves', 'vacation', 'time off', 'sick leave'],
								'allowed' => hasPermission('read_leaves'),
							],
							[
								'title' => 'Timesheets',
								'category' => 'Human Resources',
								'url' => url('hr-timesheets'),
								'icon' => 'ti ti-clock-record',
								'badge' => 'HR',
								'tags' => ['timesheets', 'clock in', 'attendance', 'hours worked'],
								'allowed' => hasPermission('read_timesheets'),
							],
							// Communications
							[
								'title' => 'Email Box',
								'category' => 'Communications',
								'url' => url('email-box'),
								'icon' => 'ti ti-mail',
								'badge' => 'Comms',
								'tags' => ['email box', 'inbox', 'messages', 'mail'],
								'allowed' => hasPermission('read_email_box'),
							],
							[
								'title' => 'Team Chat',
								'category' => 'Communications',
								'url' => url('team-chat'),
								'icon' => 'ti ti-message-circle',
								'badge' => 'Comms',
								'tags' => ['team chat', 'chat', 'announcements', 'instant message'],
								'allowed' => hasPermission('read_team_chat'),
							],
							// Administration
							[
								'title' => 'Users List',
								'category' => 'Administration',
								'url' => url('users'),
								'icon' => 'ti ti-shield-up',
								'badge' => 'Admin',
								'tags' => ['users', 'staff users', 'accounts', 'logins'],
								'allowed' => hasPermission('read_users') || hasPermission('all_users'),
							],
							[
								'title' => 'Add New User',
								'category' => 'Administration',
								'url' => url('add-user'),
								'icon' => 'ti ti-user-plus',
								'badge' => 'Admin',
								'tags' => ['add user', 'create user', 'new user', 'register staff'],
								'allowed' => hasPermission('write_users') || hasPermission('all_users'),
							],
							[
								'title' => 'Roles & Permissions',
								'category' => 'Administration',
								'url' => url('roles-permissions'),
								'icon' => 'ti ti-jump-rope',
								'badge' => 'Admin',
								'tags' => ['roles', 'permissions', 'access control', 'privileges'],
								'allowed' => hasPermission('read_roles') || hasPermission('all_roles'),
							],
							[
								'title' => 'Company Profile & Settings',
								'category' => 'Administration',
								'url' => url('company-profile'),
								'icon' => 'ti ti-building-skyscraper',
								'badge' => 'Settings',
								'tags' => ['company profile', 'business settings', 'receipt settings', 'logo'],
								'allowed' => hasPermission('read_company_profile') || hasPermission('all_settings'),
							],
							[
								'title' => 'Subscription & Billing',
								'category' => 'Administration',
								'url' => url('subscription'),
								'icon' => 'ti ti-crown',
								'badge' => 'Billing',
								'tags' => ['subscription', 'plans', 'renew', 'upgrade', 'billing', 'license'],
								'allowed' => hasPermission('read_subscription') || hasPermission('manage_subscription') || hasPermission('all_settings'),
							],
							[
								'title' => 'Support Centre & FAQs',
								'category' => 'Help & Payments',
								'url' => url('support'),
								'icon' => 'ti ti-life-buoy',
								'badge' => 'Help',
								'tags' => ['support', 'help', 'faqs', 'contact support', 'guide', 'how to'],
								'allowed' => true,
							],
							[
								'title' => 'M-Pesa Connect',
								'category' => 'Help & Payments',
								'url' => url('mpesa-setup'),
								'icon' => 'ti ti-device-mobile',
								'badge' => 'Payments',
								'tags' => ['mpesa', 'm-pesa', 'daraja', 'paybill', 'till', 'stk push', 'lipana mpesa'],
								'allowed' => hasPermission('read_mpesa_setup') || hasPermission('edit_mpesa_setup'),
							],
							[
								'title' => 'My Profile',
								'category' => 'Profile',
								'url' => url('profile'),
								'icon' => 'ti ti-user-circle',
								'badge' => 'Profile',
								'tags' => ['my profile', 'account', 'password', 'profile settings'],
								'allowed' => true,
							],
						];

						// Filter only items current user has permission for
						$globalNavSearchIndex = array_values(array_filter($globalNavSearchIndex, function($item) {
							return !empty($item['allowed']);
						}));
						?>

						<li class="nav-item nav-searchinputs">
							<div class="top-nav-search" id="topNavSearchContainer">
								<a href="javascript:void(0);" class="responsive-search" id="responsiveSearchToggle" aria-label="Toggle Global Search">
									<i class="fa fa-search"></i>
								</a>
								<form action="javascript:void(0);" onsubmit="return false;" class="dropdown position-relative">
									<div class="searchinputs input-group" id="topNavSearchWrapper">
										<input type="text" id="globalNavSearchInput" placeholder="Search pages, actions, items... (Ctrl+K)" autocomplete="off" spellcheck="false">
										<div class="search-addon clear-btn" id="globalNavSearchClear" title="Clear search" style="display: none;">
											<i class="ti ti-x"></i>
										</div>
										<div class="search-addon default-search-icon">
											<i class="ti ti-search"></i>
										</div>
										<span class="input-group-text cmd-k-badge cursor-pointer" onclick="document.getElementById('globalNavSearchInput').focus();" title="Shortcut: Ctrl + K">
											<kbd class="d-flex align-items-center">
												<img src="assets/img/icons/command.svg" alt="cmd" class="me-1">
												K
											</kbd>
										</span>
									</div>
									
									<!-- Suggestions Dropdown -->
									<div class="global-search-dropdown" id="globalNavSearchDropdown">
										<!-- Dynamically populated via JavaScript -->
									</div>
								</form>
							</div>
						</li>
						<!-- /Global Navigation Search -->
	
						<!-- Select Store -->
                          <?php
                            $tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
                            $user_id   = (int)($_SESSION['uid'] ?? 0);

                            // Fetch user email if not in session
                            $userEmail = $_SESSION['user_email'] ?? '';
                            if (empty($userEmail) && $user_id > 0) {
                                try {
                                    $ueStmt = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
                                    $ueStmt->execute([$user_id]);
                                    $userEmail = $ueStmt->fetchColumn() ?: '';
                                    $_SESSION['user_email'] = $userEmail;
                                } catch(Exception $e) {}
                            }

                            // Active company name
                            $currentCompanyName = $_SESSION['tenant_name'] ?? '';
                            if (empty($currentCompanyName) && $tenant_id > 0) {
                                try {
                                    $tnStmt = $pdo->prepare("SELECT name FROM tenants WHERE id = ? LIMIT 1");
                                    $tnStmt->execute([$tenant_id]);
                                    $currentCompanyName = $tnStmt->fetchColumn() ?: ('Company #' . $tenant_id);
                                    $_SESSION['tenant_name'] = $currentCompanyName;
                                } catch(Exception $e) { $currentCompanyName = 'My Company'; }
                            }

                            // Query all companies this user email belongs to
                            $userWorkspaces = [];
                            if (!empty($userEmail)) {
                                try {
                                    $wStmt = $pdo->prepare("
                                        SELECT u.id as user_account_id, u.tenant_id, t.name as company_name, t.logo as company_logo, r.name as role_name
                                        FROM users u
                                        JOIN tenants t ON u.tenant_id = t.id
                                        LEFT JOIN roles r ON u.role = r.id
                                        WHERE u.email = ? AND u.deleted_at IS NULL 
                                          AND (t.status IS NULL OR t.status != 'deleted')
                                        ORDER BY t.name ASC
                                    ");
                                    $wStmt->execute([$userEmail]);
                                    $userWorkspaces = $wStmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (Exception $e) { $userWorkspaces = []; }
                            }

                            // Fetch branches for this tenant (or all if 0)
                            try {
                                $stmt = $pdo->prepare("SELECT id, name, logo FROM branches WHERE tenant_id = ? ORDER BY name ASC");
                                $stmt->execute([$tenant_id]);
                                $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } catch (Exception $e) { $branches = []; }

                            // Active selected branch
                            $currentBranchId = $_SESSION['branch_id'] ?? (isset($branches[0]) ? $branches[0]['id'] : 'all');
                            $activeBranchName = 'All Branches';
                            if ($currentBranchId !== 'all' && $currentBranchId > 0) {
                                foreach ($branches as $b) {
                                    if ($b['id'] == $currentBranchId) {
                                        $activeBranchName = $b['name'];
                                        break;
                                    }
                                }
                            }

                            // Unread announcements for current user
                            $unreadAnnouncementsCount = 0;
                            $unreadAnnouncements = [];
                            if ($user_id > 0) {
                                try {
                                    $aStmt = $pdo->prepare("
                                        SELECT m.*, u.name AS sender_name 
                                        FROM chat_messages m 
                                        LEFT JOIN users u ON m.sender_id = u.id 
                                        WHERE m.tenant_id = ? 
                                          AND m.room = 'announcements'
                                          AND m.id NOT IN (SELECT message_id FROM chat_announcement_reads WHERE user_id = ?)
                                        ORDER BY m.created_at DESC 
                                        LIMIT 5
                                    ");
                                    $aStmt->execute([$tenant_id, $user_id]);
                                    $unreadAnnouncements = $aStmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    $cStmt = $pdo->prepare("
                                        SELECT COUNT(*) 
                                        FROM chat_messages m 
                                        WHERE m.tenant_id = ? 
                                          AND m.room = 'announcements'
                                          AND m.id NOT IN (SELECT message_id FROM chat_announcement_reads WHERE user_id = ?)
                                    ");
                                    $cStmt->execute([$tenant_id, $user_id]);
                                    $unreadAnnouncementsCount = (int)$cStmt->fetchColumn();
                                } catch (Exception $e) {}
                            }

                            // Unread emails count for current tenant
                            $unreadEmailsCount = 0;
                            try {
                                $eStmt = $pdo->prepare("SELECT COUNT(*) FROM email_messages WHERE tenant_id = ? AND user_id = ? AND folder = 'inbox' AND is_read = 0");
                                $eStmt->execute([$tenant_id, $user_id]);
                                $unreadEmailsCount = (int)$eStmt->fetchColumn();
                            } catch (Exception $e) {}

                            // Unread support-chat replies (persist across logins)
                            $supportUnreadCount = 0;
                            try {
                                $isSupportActor = function_exists('isSuperAdmin') && isSuperAdmin();
                                if ($isSupportActor) {
                                    if ($tenant_id > 0) {
                                        $sStmt = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE tenant_id = ? AND sender_type = 'user' AND is_read_by_support = 0");
                                        $sStmt->execute([$tenant_id]);
                                    } else {
                                        $sStmt = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE sender_type = 'user' AND is_read_by_support = 0");
                                        $sStmt->execute();
                                    }
                                } elseif ($tenant_id > 0) {
                                    $sStmt = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE tenant_id = ? AND sender_type = 'support' AND is_read_by_user = 0");
                                    $sStmt->execute([$tenant_id]);
                                }
                                if (isset($sStmt)) $supportUnreadCount = (int)$sStmt->fetchColumn();
                            } catch (Exception $e) {}
                            ?>

						<!-- Active Company / Workspace Switcher -->
						<li class="nav-item dropdown has-arrow main-drop select-company-dropdown">
							<a href="javascript:void(0);" class="dropdown-toggle nav-link select-store" data-bs-toggle="dropdown" title="Company Workspace: <?= htmlspecialchars($currentCompanyName) ?>">
								<span class="user-info">
									<span class="user-letter bg-primary-subtle text-primary">
										<i class="ti ti-building fs-18"></i>
									</span>
									<span class="user-detail d-none d-md-inline-block">
										<span class="user-name fw-bold text-truncate d-inline-block" style="max-width: 140px;" title="<?= htmlspecialchars($currentCompanyName) ?>">
											<?= htmlspecialchars($currentCompanyName) ?>
										</span>
									</span>
								</span>
							</a>
							<div class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2" style="min-width: 250px;">
								<h6 class="dropdown-header text-uppercase small text-muted px-2 py-1">Active Workspace</h6>
								<div class="px-2 py-2 mb-2 bg-light rounded-2">
									<div class="fw-bold text-dark text-truncate"><i class="ti ti-building me-1 text-primary"></i> <?= htmlspecialchars($currentCompanyName) ?></div>
									<div class="small text-muted">Workspace #<?= $tenant_id ?></div>
								</div>
								<?php if (count($userWorkspaces) > 1): ?>
									<hr class="dropdown-divider my-1">
									<h6 class="dropdown-header text-uppercase small text-muted px-2 py-1">Switch Company Workspace</h6>
									<?php foreach ($userWorkspaces as $ws): 
										$isCurrentWs = ($ws['tenant_id'] == $tenant_id);
									?>
										<a href="<?= $isCurrentWs ? 'javascript:void(0);' : (url('switch_company') . '?id=' . $ws['tenant_id']) ?>" 
										   class="dropdown-item rounded-2 py-2 d-flex align-items-center justify-content-between <?= $isCurrentWs ? 'active bg-primary text-white' : '' ?>">
											<div>
												<div class="fw-semibold text-truncate" style="max-width: 170px;"><?= htmlspecialchars($ws['company_name']) ?></div>
												<div class="small <?= $isCurrentWs ? 'text-white-50' : 'text-muted' ?>">Role: <?= htmlspecialchars($ws['role_name'] ?: 'Staff') ?></div>
											</div>
											<?php if ($isCurrentWs): ?><i class="ti ti-check"></i><?php endif; ?>
										</a>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</li>
						<!-- /Active Company -->

						<li class="nav-item dropdown has-arrow main-drop select-store-dropdown">
							<a href="javascript:void(0);" class="dropdown-toggle nav-link select-store" data-bs-toggle="dropdown">
								<span class="user-info">
									<span class="user-letter">
										<i class="fas fa-store fa-lg text-primary"></i>
									</span>
									<span class="user-detail">
										<span class="user-name">
											<?= htmlspecialchars($activeBranchName) ?>
										</span>
									</span>
								</span>
							</a>
							<div class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2" style="min-width: 220px;">
								<h6 class="dropdown-header text-uppercase small text-muted px-2 py-1">Switch Branch Location</h6>
								<a href="<?= url('switch_branch') ?>?id=all" class="dropdown-item rounded-2 py-2 d-flex align-items-center justify-content-between <?= ($currentBranchId === 'all' || empty($currentBranchId)) ? 'active bg-primary text-white' : '' ?>">
									<span><i class="ti ti-building me-2"></i> All Branches (Overview)</span>
									<?php if ($currentBranchId === 'all' || empty($currentBranchId)): ?><i class="ti ti-check"></i><?php endif; ?>
								</a>
								<?php if (!empty($branches)): ?>
									<hr class="dropdown-divider my-1">
									<?php foreach ($branches as $branch): 
										$isSelected = ($currentBranchId == $branch['id']);
									?>
										<a href="<?= url('switch_branch') ?>?id=<?= $branch['id'] ?>" class="dropdown-item rounded-2 py-2 d-flex align-items-center justify-content-between <?= $isSelected ? 'active bg-primary text-white' : '' ?>">
											<span class="d-flex align-items-center">
												<?php if (!empty($branch['logo'])): ?>
													<img src="<?= $base_url ?>uploads/logos/<?= $branch['logo'] ?>" alt="Logo" class="img-fluid me-2" style="width:20px;height:20px;object-fit:cover;border-radius:4px;">
												<?php else: ?>
													<i class="ti ti-building-store me-2"></i>
												<?php endif; ?>
												<?= htmlspecialchars($branch['name']) ?>
											</span>
											<?php if ($isSelected): ?><i class="ti ti-check"></i><?php endif; ?>
										</a>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</li>

						<!-- /Select Store -->

						<!-- ===== QUICK ACTIONS DROPDOWN - COMPACT GRID ===== -->
						<li class="nav-item dropdown top-nav-quick-actions">
							<a href="javascript:void(0);" class="dropdown-toggle nav-link" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Quick Actions" title="Quick Actions (Ctrl+Shift+A)">
								<span class="quick-action-icon">
									<i class="ti ti-bolt fs-18"></i>
								</span>
								<?php 
									$totalUnread = ($unreadEmailsCount ?? 0) + ($unreadAnnouncementsCount ?? 0) + ($supportUnreadCount ?? 0);
									if ($totalUnread > 0): 
								?>
								<span class="action-badge" id="quickActionsBadge"><?= $totalUnread > 99 ? '99+' : $totalUnread ?></span>
								<?php endif; ?>
							</a>
							<div class="dropdown-menu dropdown-menu-end shadow-lg" style="min-width: 520px; max-width: 90vw;">
								<!-- Header -->
								<div class="dropdown-header d-flex align-items-center justify-content-between px-3 py-2">
									<i class="ti ti-bolt text-primary me-2"></i>
									<strong>Quick Actions</strong>
									<?php 
										$totalUnread = ($unreadEmailsCount ?? 0) + ($unreadAnnouncementsCount ?? 0) + ($supportUnreadCount ?? 0);
										if ($totalUnread > 0): 
									?>
									<span class="badge bg-danger rounded-pill"><?= $totalUnread > 99 ? '99+' : $totalUnread ?></span>
									<?php endif; ?>
								</div>

								<!-- Compact Grid Layout -->
								<div class="p-2" style="max-height: 60vh; overflow-y: auto;">
									<div class="row g-2">
										<!-- Column 1: Primary Actions -->
										<div class="col-6 col-md-4">
											<div class="text-xs text-muted text-uppercase fw-bold px-1 py-1 mb-1">Primary</div>
											<?php if (hasPermission('create_sales') || hasPermission('all_sales')): ?>
											<a href="<?= url('pos') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Point of Sale">
												<span class="icon-sm bg-primary-subtle text-primary rounded"><i class="ti ti-device-laptop fs-14"></i></span>
												<span class="flex-fill text-truncate small">POS</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('create_invoices') || hasPermission('read_invoices')): ?>
											<a href="<?= url('crm-invoices/create') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Create Invoice">
												<span class="icon-sm bg-success-subtle text-success rounded"><i class="ti ti-file-plus fs-14"></i></span>
												<span class="flex-fill text-truncate small">New Invoice</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('create_quotations') || hasPermission('read_quotations')): ?>
											<a href="<?= url('crm-quotes/create') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Create Quotation">
												<span class="icon-sm bg-info-subtle text-info rounded"><i class="ti ti-file-dollar fs-14"></i></span>
												<span class="flex-fill text-truncate small">New Quote</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('create_sales') || hasPermission('all_sales')): ?>
											<a href="<?= url('crm-invoices/create') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Record Sale">
												<span class="icon-sm bg-warning-subtle text-warning rounded"><i class="ti ti-receipt fs-14"></i></span>
												<span class="flex-fill text-truncate small">Record Sale</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('create_job_cards')): ?>
											<a href="<?= url('create-job-card') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="New Job Card">
												<span class="icon-sm bg-purple-subtle text-purple rounded"><i class="ti ti-circle-plus fs-14"></i></span>
												<span class="flex-fill text-truncate small">New Job</span>
											</a>
											<?php endif; ?>
										</div>

										<!-- Column 2: Customers & Inventory -->
										<div class="col-6 col-md-4">
											<div class="text-xs text-muted text-uppercase fw-bold px-1 py-1 mb-1">Customers &amp; Stock</div>
											<?php if (hasPermission('read_customers') || hasPermission('all_customers')): ?>
											<a href="<?= url('customers') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Customers">
												<span class="icon-sm bg-primary-subtle text-primary rounded"><i class="ti ti-users-group fs-14"></i></span>
												<span class="flex-fill text-truncate small">Customers</span>
												<?php if (($unreadEmailsCount ?? 0) > 0): ?>
												<span class="badge bg-primary rounded-pill"><?= $unreadEmailsCount > 99 ? '99+' : $unreadEmailsCount ?></span>
												<?php endif; ?>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_leads')): ?>
											<a href="<?= url('leads') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Leads Pipeline">
												<span class="icon-sm bg-purple-subtle text-purple rounded"><i class="ti ti-speakerphone fs-14"></i></span>
												<span class="flex-fill text-truncate small">Leads</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_products') || hasPermission('all_products')): ?>
											<a href="<?= url('products') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Products">
												<span class="icon-sm bg-success-subtle text-success rounded"><i class="ti ti-box fs-14"></i></span>
												<span class="flex-fill text-truncate small">Products</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_inventory') || hasPermission('all_inventory')): ?>
											<a href="<?= url('manage-stocks') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Stock Management">
												<span class="icon-sm bg-warning-subtle text-warning rounded"><i class="ti ti-stack-3 fs-14"></i></span>
												<span class="flex-fill text-truncate small">Stock Mgmt</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_products') || hasPermission('all_products')): ?>
											<?php 
												$lowCount = 0;
												try {
													$lowStmt = $pdo->prepare("SELECT COUNT(*) FROM product_stocks ps JOIN products p ON ps.product_id = p.id WHERE ps.tenant_id = ? AND ps.price > 0 AND (ps.opening_stock + ps.stock_in - ps.stock_out) <= COALESCE(p.reorder_level, 10)");
													$lowStmt->execute([$tenant_id]);
													$lowCount = (int)$lowStmt->fetchColumn();
												} catch (Exception $e) {}
											?>
											<a href="<?= url('low-stocks') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Low Stock Alerts">
												<span class="icon-sm bg-danger-subtle text-danger rounded"><i class="ti ti-trending-up-2 fs-14"></i></span>
												<span class="flex-fill text-truncate small">Low Stock</span>
												<?php if ($lowCount > 0): ?>
												<span class="badge bg-danger rounded-pill"><?= $lowCount > 99 ? '99+' : $lowCount ?></span>
												<?php endif; ?>
											</a>
											<?php endif; ?>
										</div>

										<!-- Column 3: Finance & Reports -->
										<div class="col-6 col-md-4">
											<div class="text-xs text-muted text-uppercase fw-bold px-1 py-1 mb-1">Finance &amp; Reports</div>
											<?php if (hasPermission('read_invoices')): ?>
											<a href="<?= url('crm-invoices') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Client Invoices">
												<span class="icon-sm bg-primary-subtle text-primary rounded"><i class="ti ti-receipt fs-14"></i></span>
												<span class="flex-fill text-truncate small">Invoices</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_quotations')): ?>
											<a href="<?= url('crm-quotes') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Quotations">
												<span class="icon-sm bg-info-subtle text-info rounded"><i class="ti ti-file-dollar fs-14"></i></span>
												<span class="flex-fill text-truncate small">Quotes</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_sales') || hasPermission('all_sales')): ?>
											<a href="<?= url('sales-report') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Sales Report">
												<span class="icon-sm bg-success-subtle text-success rounded"><i class="ti ti-chart-bar fs-14"></i></span>
												<span class="flex-fill text-truncate small">Sales Report</span>
											</a>
											<?php endif; ?>
											<?php if (hasPermission('read_expenditures') || hasPermission('read_accounting')): ?>
											<a href="<?= url('expenditures') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Expenditures">
												<span class="icon-sm bg-warning-subtle text-warning rounded"><i class="ti ti-cash-off fs-14"></i></span>
												<span class="flex-fill text-truncate small">Expenses</span>
											</a>
											<?php endif; ?>
										</div>
									</div>
								</div>

								<div class="dropdown-divider my-2"></div>

								<!-- Column 4: Communications -->
								<div class="row g-2 px-1">
									<div class="col-12">
										<div class="text-xs text-muted text-uppercase fw-bold px-1 py-1 mb-1">Communications</div>
									</div>
									<div class="col-6">
										<?php if (hasPermission('read_email_box')): ?>
										<a href="<?= url('email-box') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Email Box">
											<span class="icon-sm bg-primary-subtle text-primary rounded"><i class="ti ti-mail fs-14"></i></span>
											<span class="flex-fill text-truncate small">Email Box</span>
											<?php if (($unreadEmailsCount ?? 0) > 0): ?>
											<span class="badge bg-primary rounded-pill"><?= $unreadEmailsCount > 99 ? '99+' : $unreadEmailsCount ?></span>
											<?php endif; ?>
										</a>
										<?php endif; ?>
									</div>
									<div class="col-6">
										<?php if (hasPermission('read_team_chat')): ?>
										<a href="<?= url('team-chat') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Team Chat">
											<span class="icon-sm bg-purple-subtle text-purple rounded"><i class="ti ti-message-circle fs-14"></i></span>
											<span class="flex-fill text-truncate small">Team Chat</span>
											<?php if (($unreadAnnouncementsCount ?? 0) > 0): ?>
											<span class="badge bg-danger rounded-pill"><?= $unreadAnnouncementsCount > 99 ? '99+' : $unreadAnnouncementsCount ?></span>
											<?php endif; ?>
										</a>
										<?php endif; ?>
									</div>
									<div class="col-6">
										<a href="<?= url('bulk-sms') ?>" class="dropdown-item d-flex align-items-center gap-2 py-1 px-2" title="Bulk SMS">
											<span class="icon-sm bg-success-subtle text-success rounded"><i class="ti ti-messages fs-14"></i></span>
											<span class="flex-fill text-truncate small">Bulk SMS</span>
											<span class="badge bg-success rounded-pill font-11">10 Free</span>
										</a>
									</div>
								</div>

								<div class="dropdown-divider my-2"></div>

								<!-- Search Shortcut -->
								<div class="px-2 py-2 text-center border-top">
									<kbd class="d-inline-flex align-items-center gap-1 px-2 py-1 bg-light rounded" style="font-size: 11px;">
										<img src="<?= $base_url ?>assets/img/icons/command.svg" alt="cmd" class="me-1" style="width: 12px; height: 12px;"> K
									</kbd>
									<span class="text-muted small ms-2">Ctrl+K Global Search</span>
								</div>
							</div>
						</li>
						<!-- /Quick Actions Dropdown -->

						<li class="nav-item dropdown link-nav">
							<a href="javascript:void(0);" class="btn btn-primary btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
								<i class="ti ti-circle-plus me-1"></i>Add New
							</a>
							<div class="dropdown-menu dropdown-xl dropdown-menu-center">
								<div class="row g-2">
									<div class="col-md-2">
										<a href="<?= url('category-list') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-brand-codepen"></i>
											</span>
											<p>Category</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('add-product') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-square-plus"></i>
											</span>
											<p>Product</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('sales-returns') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-copy"></i>
											</span>
											<p>Return</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('refunds') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-cash"></i>
											</span>
											<p>Refunds</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('users') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-user"></i>
											</span>
											<p>User</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('customers') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-users"></i>
											</span>
											<p>Customer</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('sales-report') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-shield"></i>
											</span>
											<p>Biller</p>
										</a>
									</div>
									<div class="col-md-2">
										<a href="<?= url('suppliers') ?>" class="link-item">
											<span class="link-icon">
												<i class="ti ti-user-check"></i>
											</span>
											<p>Supplier</p>
										</a>
									</div>
									<!--
									<div class="col-md-2">
										<a href="#stock-transfer.html" class="link-item">
											<span class="link-icon">
												<i class="ti ti-truck"></i>
											</span>
											<p>Transfer</p>
										</a>
									</div>-->
								</div>
							</div>
						</li>
						
						<li class="nav-item pos-nav">
							<a href="<?= url('pos') ?>" class="btn btn-dark btn-md d-inline-flex align-items-center">
								<i class="ti ti-device-laptop me-1"></i>POS
							</a>
						</li>
	
						<!-- Flag 
						<li class="nav-item dropdown has-arrow flag-nav nav-item-box">
							<a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="javascript:void(0);"
								role="button">
								<img src="assets/img/flags/us-flag.svg" alt="Language" class="img-fluid">
							</a>
							<div class="dropdown-menu dropdown-menu-right">
								<a href="javascript:void(0);" class="dropdown-item">
									<img src="assets/img/flags/english.svg" alt="Img" height="16">English
								</a>
								<a href="javascript:void(0);" class="dropdown-item">
									<img src="assets/img/flags/arabic.svg" alt="Img" height="16">Arabic
								</a>
							</div>
						</li>-->
						<!-- /Flag -->
	
						<?php if (!empty($is_free_user)): ?>
						<li class="nav-item me-2 d-none d-md-flex align-items-center">
							<a href="<?= url('subscription') ?>" class="badge px-3 py-2 text-decoration-none fw-semibold" style="background: rgba(79, 70, 229, 0.1); color: #4f46e5; border: 1px solid rgba(79, 70, 229, 0.25); border-radius: 20px; font-size: 12px;">
								<i class="ti ti-sparkles me-1 text-primary"></i>Free Plan &bull; Upgrade
							</a>
						</li>
						<?php endif; ?>

						<li class="nav-item nav-item-box" id="darkModeToggleBtn" title="Toggle Dark Mode">

							<a href="javascript:void(0);" id="darkModeToggle" onclick="toggleDarkMode()">

								<i class="ti ti-moon" id="darkModeIcon"></i>

							</a>

						</li>

						<li class="nav-item nav-item-box">

							<a href="javascript:void(0);" id="btnFullscreen">
								<i class="ti ti-maximize"></i>
							</a>
						</li>
						<li class="nav-item nav-item-box">
							<a href="<?= url('email-box') ?>" title="Email Box" class="position-relative">
								<i class="ti ti-mail"></i>
								<span class="badge rounded-pill bg-danger <?= ($unreadEmailsCount > 0) ? '' : 'd-none' ?>" id="navTopEmailBadge" style="position: absolute; top: 6px; right: 6px; font-size: 10px; padding: 2px 5px;"><?= $unreadEmailsCount ?></span>
							</a>
						</li>
						<!-- Support chat (unread replies badge + recent conversations) -->
						<li class="nav-item dropdown nav-item-box">
							<a href="javascript:void(0);" class="dropdown-toggle nav-link position-relative" data-bs-toggle="dropdown" title="Support Messages" id="navSupportToggle">
								<i class="ti ti-brand-hipchat"></i>
								<span class="badge rounded-pill bg-danger position-absolute <?= ($supportUnreadCount > 0) ? '' : 'd-none' ?>" id="navSupportBadge" style="top: 8px; right: 8px; font-size: 10px; padding: 3px 6px;"><?= $supportUnreadCount ?></span>
							</a>
							<div class="dropdown-menu dropdown-menu-end notifications p-0 shadow-lg border-0" style="min-width: 340px;">
								<div class="topnav-dropdown-header p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
									<h6 class="notification-title mb-0 fw-bold"><i class="ti ti-life-buoy me-1 text-primary"></i> Support Messages</h6>
									<span class="badge bg-danger rounded-pill d-none" id="navSupportBadgeHeader">0 new</span>
								</div>
								<div class="noti-content" style="max-height: 320px; overflow-y: auto;">
									<ul class="notification-list list-unstyled mb-0" id="supportChatList">
										<li class="p-3 text-center text-muted small">Loading conversations…</li>
									</ul>
								</div>
								<div class="topnav-dropdown-footer p-2 text-center border-top">
									<a href="<?= url('support') ?>" class="btn btn-sm btn-primary w-100">Open Support Centre</a>
								</div>
							</div>
						</li>
						<!-- Notifications -->
						<li class="nav-item dropdown nav-item-box">
							<a href="javascript:void(0);" class="dropdown-toggle nav-link position-relative" data-bs-toggle="dropdown">
								<i class="ti ti-bell"></i>
								<?php if (!empty($unreadAnnouncementsCount) && $unreadAnnouncementsCount > 0): ?>
									<span class="badge rounded-pill bg-danger position-absolute" style="top: 8px; right: 8px; font-size: 10px; padding: 3px 6px;"><?= $unreadAnnouncementsCount ?></span>
								<?php endif; ?>
							</a>
							<div class="dropdown-menu dropdown-menu-end notifications p-0 shadow-lg border-0" style="min-width: 320px;">
								<div class="topnav-dropdown-header p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
									<h6 class="notification-title mb-0 fw-bold"><i class="ti ti-speakerphone me-1 text-primary"></i> Announcements</h6>
									<?php if (!empty($unreadAnnouncementsCount) && $unreadAnnouncementsCount > 0): ?>
										<span class="badge bg-danger rounded-pill"><?= $unreadAnnouncementsCount ?> new</span>
									<?php endif; ?>
								</div>
								
								<div class="noti-content" style="max-height: 280px; overflow-y: auto;">
									<ul class="notification-list list-unstyled mb-0">
										<?php if (empty($unreadAnnouncements)): ?>
											<li class="p-3 text-center text-muted small">No unread announcements</li>
										<?php else: ?>
											<?php foreach ($unreadAnnouncements as $ann): ?>
												<li class="notification-message border-bottom p-2 px-3">
													<a href="<?= url('team-chat') ?>?room=announcements" class="text-decoration-none text-dark d-block">
														<div class="d-flex align-items-center mb-1">
															<span class="avatar avatar-xs bg-primary text-white rounded-circle me-2 d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;font-size:11px;">
																<i class="ti ti-speakerphone"></i>
															</span>
															<strong class="small text-truncate flex-grow-1"><?= htmlspecialchars($ann['sender_name'] ?? 'Admin') ?></strong>
															<small class="text-muted ms-2" style="font-size: 10px;"><?= date('M d, H:i', strtotime($ann['created_at'])) ?></small>
														</div>
														<p class="mb-0 text-muted small text-truncate"><?= htmlspecialchars($ann['message']) ?></p>
													</a>
												</li>
											<?php endforeach; ?>
										<?php endif; ?>
									</ul>
								</div>
								<div class="topnav-dropdown-footer p-2 text-center border-top">
									<a href="<?= url('team-chat') ?>?room=announcements" class="btn btn-sm btn-primary w-100">Open Announcements Channel</a>
								</div>
							</div>
						</li>
						<!-- /Notifications -->
	
						<li class="nav-item nav-item-box">
							<a href="<?= url('company-profile') ?>" title="Company Profile & Settings"><i class="ti ti-settings"></i></a>
						</li>
						<li class="nav-item dropdown has-arrow main-drop profile-nav">
							<?php
							$user_id   = $_SESSION['uid'] ?? null;
							$tenant_id = $_SESSION['tenant_id'] ?? null;

							$user = null;

							if ($user_id && $tenant_id) {
								$stmt = $pdo->prepare("
									SELECT 
										u.name AS user_name,
										u.status AS user_status,
										r.name AS role_name,
										u.profile_image AS user_profile
									FROM users u
									INNER JOIN roles r ON u.role = r.id
									WHERE u.id = :user_id AND u.tenant_id = :tenant_id
									LIMIT 1
								");
								$stmt->execute([':user_id' => $user_id, ':tenant_id' => $tenant_id]);
								$user = $stmt->fetch(PDO::FETCH_ASSOC);
							}

							// Fallbacks
							$user_name   = $user['user_name'] ?? 'Guest User';
							$user_role   = $user['role_name'] ?? 'Unknown Role';
							$user_profile = $user['user_profile'];
							$user_status = (isset($user['user_status']) && $user['user_status'] == 1) ? 'online' : 'offline';
							?>
							<a href="javascript:void(0);" class="nav-link userset" data-bs-toggle="dropdown">
								<span class="user-info p-0">
									<span class="user-img me-2">
										<i class="fa fa-user" style="font-size: 20px;"></i>
									</span>
								</span>
							</a>
							<div class="dropdown-menu menu-drop-user">
								<div class="profileset d-flex align-items-center">
									<span class="user-img me-2">
										<i class="fa fa-user-circle" style="font-size: 40px;"></i>
									</span>
									<div>
										<h6 class="fw-medium mb-0"><?= htmlspecialchars($user_name) ?></h6>
										<p class="small text-muted mb-0"><?= htmlspecialchars($user_role) ?></p>
										<span class="badge bg-light text-primary border mt-1"><i class="ti ti-building me-1"></i><?= htmlspecialchars($currentCompanyName) ?></span>
									</div>
								</div>
								<a class="dropdown-item" href="<?= url('profile') ?>"><i class="fa fa-user-circle me-2"></i>My Profile</a>
								<a class="dropdown-item" href="<?= url('company-profile') ?>"><i class="fa fa-cogs me-2"></i>Settings</a>
								<a class="dropdown-item" href="<?= url('dashboard') ?>?tour=1"><i class="fa fa-compass me-2"></i>Replay Product Tour</a>
								<?php if (!empty($userWorkspaces) && count($userWorkspaces) > 1): ?>
									<hr class="my-2">
									<div class="dropdown-header text-uppercase small text-muted px-3 py-1">Switch Company</div>
									<?php foreach ($userWorkspaces as $ws): 
										$isCurrentWs = ($ws['tenant_id'] == $tenant_id);
									?>
										<a class="dropdown-item d-flex align-items-center justify-content-between <?= $isCurrentWs ? 'active bg-primary text-white' : '' ?>" href="<?= $isCurrentWs ? 'javascript:void(0);' : (url('switch_company') . '?id=' . $ws['tenant_id']) ?>">
											<span class="text-truncate" style="max-width: 170px;"><i class="ti ti-building me-2"></i><?= htmlspecialchars($ws['company_name']) ?></span>
											<?php if ($isCurrentWs): ?><i class="ti ti-check"></i><?php endif; ?>
										</a>
									<?php endforeach; ?>
								<?php endif; ?>
								<hr class="my-2">
								<a class="dropdown-item logout pb-0" href="<?= url('logout') ?>"><i class="fa fa-sign-out me-2"></i>Logout</a>
							</div>
						</li>
					</ul>
					<!-- /Header Menu -->
	
					<!-- Mobile Menu -->
					<div class="dropdown mobile-user-menu">
						<a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"
							aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
						<div class="dropdown-menu dropdown-menu-right">
							<div class="px-3 py-2 border-bottom bg-light">
								<div class="fw-bold text-dark text-truncate"><?= htmlspecialchars($user_name) ?></div>
								<div class="small text-muted text-truncate"><i class="ti ti-building me-1"></i><?= htmlspecialchars($currentCompanyName) ?></div>
							</div>
							<a class="dropdown-item" href="<?= url('profile') ?>"><i class="fa fa-user-circle me-2"></i>My Profile</a>
							<a class="dropdown-item" href="<?= url('company-profile') ?>"><i class="fa fa-cogs me-2"></i>Settings</a>
							<a class="dropdown-item" href="javascript:void(0);" onclick="toggleDarkMode()"><i class="ti ti-moon me-2"></i>Dark Mode</a>
							<?php if (!empty($userWorkspaces) && count($userWorkspaces) > 1): ?>
								<hr class="my-1">
								<div class="dropdown-header text-uppercase small text-muted px-3 py-1">Switch Company</div>
								<?php foreach ($userWorkspaces as $ws): 
									$isCurrentWs = ($ws['tenant_id'] == $tenant_id);
								?>
									<a class="dropdown-item d-flex align-items-center justify-content-between <?= $isCurrentWs ? 'active bg-primary text-white' : '' ?>" href="<?= $isCurrentWs ? 'javascript:void(0);' : (url('switch_company') . '?id=' . $ws['tenant_id']) ?>">
										<span class="text-truncate" style="max-width: 170px;"><i class="ti ti-building me-2"></i><?= htmlspecialchars($ws['company_name']) ?></span>
										<?php if ($isCurrentWs): ?><i class="ti ti-check"></i><?php endif; ?>
									</a>
								<?php endforeach; ?>
							<?php endif; ?>
							<hr class="my-1">
							<a class="dropdown-item text-danger" href="<?= url('logout') ?>"><i class="fa fa-sign-out me-2"></i>Logout</a>
						</div>
					</div>
					<!-- /Mobile Menu -->
				</div>
			</div>
			<!-- /Header -->

			<?php if (!empty($_SESSION['subscription_expired'])): ?>
			<div class="subscription-expired-banner d-flex align-items-center justify-content-between px-3 py-2">
				<div class="container-fluid d-flex align-items-center justify-content-between flex-wrap gap-2 px-0">
					<div class="d-flex align-items-center gap-2">
						<span class="badge bg-white text-danger fw-bold px-2 py-1"><i class="ti ti-lock me-1"></i>READ-ONLY</span>
						<span class="fw-bold">Subscription Expired:</span>
						<span class="d-none d-md-inline">Your business platform is running in read-only mode. New records and write operations are suspended.</span>
					</div>
					<a href="<?= url('subscription') ?>?expired=1" class="btn btn-sm btn-light text-danger fw-bold px-3 py-1 shadow-sm" style="border-radius: 20px; white-space: nowrap;">
						<i class="ti ti-crown me-1"></i> Renew Plan <i class="ti ti-arrow-right ms-1"></i>
					</a>
				</div>
			</div>
			<?php endif; ?>
			
			<!-- Sidebar -->
			<div class="sidebar" id="sidebar">
				<!-- Logo -->
				<div class="sidebar-logo mb-2">
					<a href="<?= url('dashboard') ?>" class="logo logo-normal">
						<img src="<?= $base_url ?>images/v-commerce-new-logo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="<?= url('dashboard') ?>" class="logo logo-white">
						<img src="<?= $base_url ?>images/v-commerce-white-logo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="<?= url('dashboard') ?>" class="logo-small">
						<img src="<?= $base_url ?>images/v-commerce-new-logo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a id="toggle_btn" href="javascript:void(0);" class="d-none d-lg-flex" aria-label="Toggle mini sidebar">
						<i data-feather="chevrons-left" class="feather-16"></i>
					</a>
					<a id="sidebar_close" class="sidebar-close d-flex d-lg-none" href="javascript:void(0);" aria-label="Close navigation menu">
						<i class="ti ti-x fs-18"></i>
					</a>
				</div>
				<?php
				$userName = "Guest";
				$userRole = "Unknown";
				$profileImage = "fa fa-user";

				// Check if user is logged in
				if (isset($_SESSION['uid']) && isset($_SESSION['tenant_id'])) {
					try {
						$stmt = $pdo->prepare("SELECT name, role, profile_image FROM users WHERE id = ? AND tenant_id = ? AND status = 1");
						$stmt->execute([$_SESSION['uid'], $_SESSION['tenant_id']]);
						$user = $stmt->fetch(PDO::FETCH_ASSOC);
						
						if ($user) {
							$userName = htmlspecialchars($user['name']);
							$userRole = htmlspecialchars($user['role']);
							
							// Use profile image if available, otherwise use fa-icon
							if (!empty($user['profile_image'])) {
								$profileImage = $base_url . 'assets/img/customer/' . htmlspecialchars($user['profile_image']);
							}
						}
					} catch(PDOException $e) {
						error_log("Database error: " . $e->getMessage());
					}
				}
				?>
				<!-- /Logo -->
				<div class="modern-profile p-3 pb-0">
					<div class="text-center rounded bg-light p-3 mb-4 user-profile">
						<div class="avatar avatar-lg online mb-3">
							<?php if (strpos($profileImage, 'fa fa-') === 0): ?>
								<div class="d-flex align-items-center justify-content-center bg-secondary rounded-circle" style="width: 40px; height: 40px;">
									<i class="<?php echo $profileImage; ?> text-white"></i>
								</div>
							<?php else: ?>
								<img src="<?php echo $profileImage; ?>" alt="Profile" class="img-fluid rounded-circle">
							<?php endif; ?>
						</div>
						<h6 class="fs-14 fw-bold mb-1"><?php echo $userName; ?></h6>
						<p class="fs-12 mb-0"><?php echo $userRole; ?></p>
					</div>
				</div>
				
				<div class="sidebar-header p-3 pb-0 pt-2">
					<div class="text-center rounded bg-light p-2 mb-4 sidebar-profile d-flex align-items-center">
						<div class="avatar avatar-md onlin">
							<?php if (strpos($profileImage, 'fa fa-') === 0): ?>
								<div class="d-flex align-items-center justify-content-center bg-secondary rounded-circle" style="width: 40px; height: 40px;">
									<i class="<?php echo $profileImage; ?> text-white"></i>
								</div>
							<?php else: ?>
								<img src="<?php echo $profileImage; ?>" alt="Profile" class="img-fluid rounded-circle">
							<?php endif; ?>
						</div>
						<div class="text-start sidebar-profile-info ms-2">
							<h6 class="fs-14 fw-bold mb-1"><?php echo $userName; ?></h6>
							<p class="fs-12 text-muted"><?php echo $userRole; ?></p>
						</div>
					</div>
				</div>
				<div class="sidebar-inner">
					<div id="sidebar-menu" class="sidebar-menu">
						<?php
						$posEnabled = hasPermission('create_sales') || hasPermission('all_sales');

						// Retrieve user's selected primary goals / features
						$userSelectedGoals = null;
						if (!empty($tenant_id)) {
							try {
								$prefStmt = $pdo->prepare("SELECT selected_features FROM business_onboarding_preferences WHERE business_id = ? LIMIT 1");
								$prefStmt->execute([$tenant_id]);
								$prefRow = $prefStmt->fetch(PDO::FETCH_ASSOC);
								if ($prefRow && !empty($prefRow['selected_features'])) {
									$parsed = json_decode($prefRow['selected_features'], true);
									if (is_array($parsed)) {
										$userSelectedGoals = $parsed;
									}
								}
							} catch (Exception $e) {}
						}

						$hasCustomGoals = ($userSelectedGoals !== null && is_array($userSelectedGoals));
						$isGoalSales = !$hasCustomGoals || in_array('pos', $userSelectedGoals) || in_array('invoicing', $userSelectedGoals) || in_array('quotations', $userSelectedGoals);
						$isGoalCustomers = !$hasCustomGoals || in_array('customers', $userSelectedGoals);
						$isGoalInventory = !$hasCustomGoals || in_array('inventory', $userSelectedGoals);
						$isGoalSuppliers = !$hasCustomGoals || in_array('inventory', $userSelectedGoals) || in_array('suppliers', $userSelectedGoals);
						$isGoalFinance   = !$hasCustomGoals || in_array('expenses', $userSelectedGoals);
						$isGoalWorkspace = !$hasCustomGoals || in_array('projects', $userSelectedGoals);
						$isGoalHR        = !$hasCustomGoals || in_array('hr', $userSelectedGoals);
						$isGoalComm      = !$hasCustomGoals || in_array('communication', $userSelectedGoals);
						$isGoalServices  = in_array('services', $userSelectedGoals ?? []);
						$isGoalLogistics = in_array('logistics', $userSelectedGoals ?? []);

						// 0. Buffer SERVICES & JOB CARDS
						ob_start();
						$canReadServices = hasPermission('read_services') || hasPermission('read_job_cards');
						$currentPage = basename($_SERVER['PHP_SELF']);
						$currentRoute = trim($_GET['url'] ?? '', '/');
						$isServicesPage = in_array($currentPage, ['service-dashboard.php', 'create-job-card.php', 'job-cards.php', 'service-catalog.php', 'view-job-card.php', 'edit-job-card.php', 'service-reports.php']) || in_array($currentRoute, ['service-dashboard', 'create-job-card', 'job-cards', 'service-catalog', 'service-reports']) || strpos($currentRoute, 'edit-job-card') === 0;
						if ($canReadServices && ($isGoalServices || $isServicesPage)): 
							$isDashboardActive = ($currentPage === 'service-dashboard.php' || $currentRoute === 'service-dashboard');
							$isCreateJobActive = ($currentPage === 'create-job-card.php' || $currentPage === 'edit-job-card.php' || $currentRoute === 'create-job-card' || strpos($currentRoute, 'edit-job-card') === 0);
							$isJobCardsActive  = ($currentPage === 'job-cards.php' || $currentPage === 'view-job-card.php' || $currentRoute === 'job-cards');
							$isCatalogActive   = ($currentPage === 'service-catalog.php' || $currentRoute === 'service-catalog');
							$isReportsActive   = ($currentPage === 'service-reports.php' || $currentRoute === 'service-reports');
						?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between">
									<span>Services &amp; Repairs</span>
									<span class="badge bg-primary-subtle text-primary border border-primary-subtle font-11 px-2 py-0">Active</span>
								</h6>
								<ul>
									<li>
										<a href="<?= url('service-dashboard') ?>" class="<?= $isDashboardActive ? 'active' : '' ?>">
											<i class="ti ti-layout-kanban fs-16 me-2"></i>
											<span>Service Pipeline</span>
										</a>
									</li>
									<?php if (hasPermission('create_job_cards')): ?>
									<li>
										<a href="<?= url('create-job-card') ?>" class="<?= $isCreateJobActive ? 'active' : '' ?>">
											<i class="ti ti-circle-plus fs-16 me-2 text-success"></i>
											<span>New Job Card</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('read_job_cards')): ?>
									<li>
										<a href="<?= url('job-cards') ?>" class="<?= $isJobCardsActive ? 'active' : '' ?>">
											<i class="ti ti-clipboard-list fs-16 me-2"></i>
											<span>Job Cards / Orders</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('read_services')): ?>
									<li>
										<a href="<?= url('service-catalog') ?>" class="<?= $isCatalogActive ? 'active' : '' ?>">
											<i class="ti ti-tools fs-16 me-2"></i>
											<span>Service Catalog</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('read_service_reports') || hasPermission('read_job_cards') || hasPermission('read_reports')): ?>
									<li>
										<a href="<?= url('service-reports') ?>" class="<?= $isReportsActive ? 'active' : '' ?>">
											<i class="ti ti-chart-bar fs-16 me-2 text-info"></i>
											<span>Service Reports</span>
										</a>
									</li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secServices = ob_get_clean();

						// 0.5 Buffer LOGISTICS & FREIGHT
						ob_start();
						$canReadLogistics = hasPermission('read_logistics') || hasPermission('create_shipments') || hasPermission('manage_fleet');
						$isLogisticsPage = in_array($currentPage, ['logistics-dashboard.php', 'shipments.php', 'create-shipment.php', 'view-shipment.php', 'fleet-management.php', 'driver-management.php', 'logistics-trips.php', 'create-trip.php', 'logistics-rates.php', 'logistics-reports.php', 'logistics-consolidations.php', 'container-management.php', 'customs-compliance.php']) || in_array($currentRoute, ['logistics', 'logistics-dashboard', 'shipments', 'create-shipment', 'view-shipment', 'fleet-management', 'driver-management', 'logistics-trips', 'create-trip', 'logistics-rates', 'logistics-reports', 'logistics-consolidations', 'container-management', 'customs-compliance']) || strpos($currentRoute, 'create-shipment') === 0;

						if ($canReadLogistics && ($isGoalLogistics || $isLogisticsPage || true)): 
							$isLogisticsDashActive = ($currentPage === 'logistics-dashboard.php' || $currentRoute === 'logistics' || $currentRoute === 'logistics-dashboard');
							$isCreateShipActive    = ($currentPage === 'create-shipment.php' || strpos($currentRoute, 'create-shipment') === 0);
							$isShipmentsActive     = ($currentPage === 'shipments.php' || $currentPage === 'view-shipment.php' || $currentRoute === 'shipments');
							$isConsolActive        = ($currentPage === 'logistics-consolidations.php' || $currentRoute === 'logistics-consolidations');
							$isContainerActive     = ($currentPage === 'container-management.php' || $currentRoute === 'container-management');
							$isCustomsActive       = ($currentPage === 'customs-compliance.php' || $currentRoute === 'customs-compliance');
							$isTripsActive         = ($currentPage === 'logistics-trips.php' || $currentPage === 'create-trip.php' || $currentRoute === 'logistics-trips' || $currentRoute === 'create-trip');
							$isFleetActive         = ($currentPage === 'fleet-management.php' || $currentRoute === 'fleet-management');
							$isDriverActive        = ($currentPage === 'driver-management.php' || $currentRoute === 'driver-management');
							$isRatesActive         = ($currentPage === 'logistics-rates.php' || $currentRoute === 'logistics-rates');
							$isLogReportsActive    = ($currentPage === 'logistics-reports.php' || $currentRoute === 'logistics-reports');
						?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between">
									<span>Logistics &amp; Freight</span>
									<span class="badge bg-primary-subtle text-primary border border-primary-subtle font-11 px-2 py-0">Active</span>
								</h6>
								<ul>
									<li>
										<a href="<?= url('logistics-dashboard') ?>" class="<?= $isLogisticsDashActive ? 'active' : '' ?>">
											<i class="ti ti-truck-delivery fs-16 me-2 text-primary"></i>
											<span>Logistics Center</span>
										</a>
									</li>
									<?php if (hasPermission('create_shipments')): ?>
									<li>
										<a href="<?= url('create-shipment') ?>" class="<?= $isCreateShipActive ? 'active' : '' ?>">
											<i class="ti ti-circle-plus fs-16 me-2 text-success"></i>
											<span>Book Consignment</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('read_logistics')): ?>
									<li>
										<a href="<?= url('shipments') ?>" class="<?= $isShipmentsActive ? 'active' : '' ?>">
											<i class="ti ti-packages fs-16 me-2"></i>
											<span>Waybills &amp; Shipments</span>
										</a>
									</li>
									<?php endif; ?>
									<li>
										<a href="<?= url('logistics-consolidations') ?>" class="<?= $isConsolActive ? 'active' : '' ?>" title="Master Consolidations (MAWB / MBL)">
											<i class="ti ti-plane-departure fs-16 me-2 text-info"></i>
											<span>Master Manifests</span>
										</a>
									</li>
									<li>
										<a href="<?= url('container-management') ?>" class="<?= $isContainerActive ? 'active' : '' ?>" title="Port Authority &amp; ISO Container Management">
											<i class="ti ti-container fs-16 me-2 text-primary"></i>
											<span>Containers &amp; Yard</span>
										</a>
									</li>
									<li>
										<a href="<?= url('customs-compliance') ?>" class="<?= $isCustomsActive ? 'active' : '' ?>" title="Customs Compliance &amp; HS Tariffs">
											<i class="ti ti-shield-check fs-16 me-2 text-success"></i>
											<span>Customs &amp; Tariffs</span>
										</a>
									</li>
									<?php if (hasPermission('manage_trips')): ?>
									<li>
										<a href="<?= url('logistics-trips') ?>" class="<?= $isTripsActive ? 'active' : '' ?>">
											<i class="ti ti-route fs-16 me-2 text-warning"></i>
											<span>Trip Manifests</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('manage_fleet')): ?>
									<li>
										<a href="<?= url('fleet-management') ?>" class="<?= $isFleetActive ? 'active' : '' ?>">
											<i class="ti ti-steering-wheel fs-16 me-2"></i>
											<span>Fleet &amp; Vehicles</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('manage_drivers')): ?>
									<li>
										<a href="<?= url('driver-management') ?>" class="<?= $isDriverActive ? 'active' : '' ?>">
											<i class="ti ti-id-badge-2 fs-16 me-2"></i>
											<span>Couriers &amp; Drivers</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('manage_tariffs')): ?>
									<li>
										<a href="<?= url('logistics-rates') ?>" class="<?= $isRatesActive ? 'active' : '' ?>">
											<i class="ti ti-coin fs-16 me-2"></i>
											<span>Tariffs &amp; Zones</span>
										</a>
									</li>
									<?php endif; ?>
									<?php if (hasPermission('read_logistics_reports') || hasPermission('read_reports')): ?>
									<li>
										<a href="<?= url('logistics-reports') ?>" class="<?= $isLogReportsActive ? 'active' : '' ?>">
											<i class="ti ti-chart-bar fs-16 me-2 text-info"></i>
											<span>Logistics Reports</span>
										</a>
									</li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secLogistics = ob_get_clean();

						// 1. Buffer SALES
						ob_start();
						if ($posEnabled || hasPermission('read_quotations') || hasPermission('read_invoices') || hasPermission('read_sales') || hasPermission('all_sales') || hasPermission('approve_refunds')): ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr">Sales</h6>
								<ul>
									<?php if ($posEnabled): ?>
									<li>
										<a href="<?= url('pos') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'pos.php') ? 'active' : '' ?>">
											<i class="ti ti-device-laptop fs-16 me-2"></i>
											<span>Point of Sale</span>
										</a>
									</li>
									<?php endif; ?>

									<?php if (hasPermission('read_quotations')): ?>
									<li><a href="<?= url('crm-quotes') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'crm-quotes.php') ? 'active' : '' ?>"><i class="ti ti-file-dollar fs-16 me-2"></i><span>Quotations</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_invoices')): ?>
									<li><a href="<?= url('crm-invoices') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'crm-invoices.php') ? 'active' : '' ?>"><i class="ti ti-receipt fs-16 me-2"></i><span>Client Invoices</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_sales') || hasPermission('all_sales')): ?>
									<li><a href="<?= url('sales-returns') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'sales-returns.php') ? 'active' : '' ?>"><i class="ti ti-arrow-back-up fs-16 me-2"></i><span>Sales Returns</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('approve_refunds') || hasPermission('all_sales')): ?>
									<li><a href="<?= url('refunds') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'refunds.php') ? 'active' : '' ?>"><i class="ti ti-cash fs-16 me-2"></i><span>Refunds</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secSales = ob_get_clean();

						// 2. Buffer CUSTOMERS
						ob_start();
						if (hasPermission('read_customers') || hasPermission('all_customers') || hasPermission('read_leads') || hasPermission('read_proposals')): ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr">Customers</h6>
								<ul>
									<?php if (hasPermission('read_customers') || hasPermission('all_customers')): ?>
									<li><a href="<?= url('customers') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'customers.php') ? 'active' : '' ?>"><i class="ti ti-users-group fs-16 me-2"></i><span>Customers</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_leads')): ?>
									<li><a href="<?= url('leads') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'leads.php') ? 'active' : '' ?>"><i class="ti ti-speakerphone fs-16 me-2"></i><span>Leads Pipeline</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_proposals')): ?>
									<li><a href="<?= url('proposals') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'proposals.php') ? 'active' : '' ?>"><i class="ti ti-file-description fs-16 me-2"></i><span>Proposals &amp; Deals</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secCustomers = ob_get_clean();

						// 3. Buffer INVENTORY
						ob_start(); ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr">Inventory</h6>
								<ul>
									<?php if (hasPermission('read_products') || hasPermission('all_products')): ?>
									<li><a href="<?= url('products') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'products.php') ? 'active' : '' ?>"><i data-feather="box"></i><span>Products</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_inventory') || hasPermission('all_inventory')): ?>
									<li><a href="<?= url('manage-stocks') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'manage-stocks.php') ? 'active' : '' ?>"><i class="ti ti-stack-3 fs-16 me-2"></i><span>Stock Management</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_products') || hasPermission('all_products')): ?>
									<li><a href="<?= url('low-stocks') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'low-stocks.php') ? 'active' : '' ?>"><i class="ti ti-trending-up-2 fs-16 me-2"></i><span>Low Stock Alerts</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('write_inventory') || hasPermission('all_inventory')): ?>
									<li><a href="<?= url('stock-adjustment') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'stock-adjustment.php') ? 'active' : '' ?>"><i class="ti ti-stairs-up fs-16 me-2"></i><span>Stock Adjustment</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_products') || hasPermission('all_products')): ?>
									<li><a href="<?= url('product-expiry-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'product-expiry-report.php') ? 'active' : '' ?>"><i class="ti ti-progress-alert fs-16 me-2"></i><span>Expired Products</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('create_products') || hasPermission('all_products')): ?>
									<li><a href="<?= url('add-product') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'add-product.php') ? 'active' : '' ?>"><i class="ti ti-table-plus fs-16 me-2"></i><span>Create Product</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_categories')): ?>
									<li><a href="<?= url('categories') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : '' ?>"><i class="ti ti-list-details fs-16 me-2"></i><span>Categories</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_subcategories')): ?>
									<li><a href="<?= url('subcategories') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'subcategories.php') ? 'active' : '' ?>"><i class="ti ti-carousel-vertical fs-16 me-2"></i><span>Sub Categories</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_brands')): ?>
									<li><a href="<?= url('brands') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'brands.php') ? 'active' : '' ?>"><i class="ti ti-triangles fs-16 me-2"></i><span>Brands</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php
						$secInventory = ob_get_clean();

						// 4. Buffer SUPPLIERS
						ob_start();
						if (hasPermission('read_suppliers') || hasPermission('all_suppliers')): ?>
							<li class="submenu-open primary-module">
								<ul>
									<li><a href="<?= url('suppliers') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'suppliers.php') ? 'active' : '' ?>"><i class="ti ti-user-dollar fs-16 me-2"></i><span>Suppliers</span></a></li>
								</ul>
							</li>
						<?php endif;
						$secSuppliers = ob_get_clean();

						// 5. Buffer FINANCE & ACCOUNTING
						ob_start();
						if (hasPermission('read_transactions') || hasPermission('read_accounting') || hasPermission('read_expenditures') || hasPermission('read_taxes') || hasPermission('read_settings')): ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between">
									<span>Finance &amp; Accounting</span>
									<?php if (!empty($is_free_user)): ?><span class="badge bg-warning text-dark fs-10" style="padding:2px 6px;" title="<?= $system_trial_days ?>-day introductory access"><i class="ti ti-lock me-1"></i><?= $system_trial_days ?>d Trial</span><?php endif; ?>
								</h6>
								<ul>
									<?php if (hasPermission('read_transactions') || hasPermission('read_accounting')): ?>
									<li><a href="<?= url('transactions') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'transactions.php') ? 'active' : '' ?>"><i class="ti ti-arrows-exchange fs-16 me-2"></i><span>Ledger Transactions</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_expenditures') || hasPermission('read_accounting')): ?>
									<li><a href="<?= url('expenditures') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'expenditures.php') ? 'active' : '' ?>"><i class="ti ti-cash-off fs-16 me-2"></i><span>Expenditures</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_taxes') || hasPermission('read_settings')): ?>
									<li><a href="<?= url('taxes') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'taxes.php') ? 'active' : '' ?>"><i class="ti ti-percentage fs-16 me-2"></i><span>Tax Configuration</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_transactions') || hasPermission('read_accounting')): ?>
									<li><a href="<?= url('transaction-categories') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'transaction-categories.php') ? 'active' : '' ?>"><i class="ti ti-category fs-16 me-2"></i><span>Ledger Categories</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secFinance = ob_get_clean();

						// 6. Buffer WORKSPACE
						ob_start();
						if (hasPermission('read_projects') || hasPermission('read_tasks') || hasPermission('read_file_storage') || hasPermission('read_sticky_notes')): ?>
							<li class="submenu-open primary-module">
								<ul>
									<?php if (hasPermission('read_projects')): ?>
									<li><a href="<?= url('projects') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'projects.php') ? 'active' : '' ?>"><i class="ti ti-briefcase fs-16 me-2"></i><span>Projects Board</span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_tasks')): ?>
									<li><a href="<?= url('workspace-tasks') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'workspace-tasks.php') ? 'active' : '' ?>"><i class="ti ti-checkbox fs-16 me-2"></i><span>Tasks</span></a></li>
									<?php endif; ?>
									<li><a href="<?= url('calendar') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'calendar.php') ? 'active' : '' ?>"><i class="ti ti-calendar fs-16 me-2"></i><span>Meeting Calendar</span></a></li>
									<?php if (hasPermission('read_file_storage')): ?>
									<li><a href="<?= url('file-storage') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'file-storage.php') ? 'active' : '' ?>"><i class="ti ti-cloud-upload fs-16 me-2"></i><span>File Storage</span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_sticky_notes')): ?>
									<li><a href="<?= url('sticky-notes') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'sticky-notes.php') ? 'active' : '' ?>"><i class="ti ti-notes fs-16 me-2"></i><span>Sticky Notes</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secWorkspace = ob_get_clean();

						// 7. Buffer HUMAN RESOURCES
						ob_start();
						if (hasPermission('read_employees') || hasPermission('read_salaries') || hasPermission('read_leaves') || hasPermission('read_timesheets')): ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between">
									<span>Human Resources</span>
									<?php if (!empty($is_free_user)): ?><span class="badge bg-warning text-dark fs-10" style="padding:2px 6px;" title="<?= $system_trial_days ?>-day introductory access"><i class="ti ti-lock me-1"></i><?= $system_trial_days ?>d Trial</span><?php endif; ?>
								</h6>
								<ul>
									<?php if (hasPermission('read_employees')): ?>
									<li><a href="<?= url('employees') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'employees.php') ? 'active' : '' ?>"><i class="ti ti-id-badge fs-16 me-2"></i><span>Employees</span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_salaries')): ?>
									<li><a href="<?= url('hr-salaries') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'hr-salaries.php') ? 'active' : '' ?>"><i class="ti ti-moneybag fs-16 me-2"></i><span>Payroll &amp; Salaries</span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_leaves')): ?>
									<li><a href="<?= url('hr-leaves') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'hr-leaves.php') ? 'active' : '' ?>"><i class="ti ti-beach fs-16 me-2"></i><span>Leave Management</span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_timesheets')): ?>
									<li><a href="<?= url('hr-timesheets') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'hr-timesheets.php') ? 'active' : '' ?>"><i class="ti ti-clock-record fs-16 me-2"></i><span>Timesheets</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						<?php endif;
						$secHR = ob_get_clean();

						// 8. Buffer COMMUNICATIONS
						ob_start();
						if (hasPermission('read_email_box') || hasPermission('read_team_chat')): ?>
							<li class="submenu-open primary-module">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between">
									<span>Communications</span>
									<?php if (!empty($is_free_user)): ?><span class="badge bg-warning text-dark fs-10" style="padding:2px 6px;" title="<?= $system_trial_days ?>-day introductory access"><i class="ti ti-lock me-1"></i><?= $system_trial_days ?>d Trial</span><?php endif; ?>
								</h6>
								<ul>
									<?php if (hasPermission('read_email_box')): ?>
									<li><a href="<?= url('email-box') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'email-box.php') ? 'active' : '' ?> d-flex align-items-center justify-content-between"><span><i class="ti ti-mail fs-16 me-2"></i><span>Email Box</span></span><span class="badge bg-primary rounded-pill <?= ($unreadEmailsCount > 0) ? '' : 'd-none' ?>" id="navSidebarEmailBadge"><?= $unreadEmailsCount ?></span></a></li>
									<?php endif; ?>
									<?php if (hasPermission('read_team_chat')): ?>
									<li><a href="<?= url('team-chat') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'team-chat.php') ? 'active' : '' ?> d-flex align-items-center justify-content-between"><span><i class="ti ti-message-circle fs-16 me-2"></i><span>Team Chat</span></span><?php if (!empty($unreadAnnouncementsCount) && $unreadAnnouncementsCount > 0): ?><span class="badge bg-danger rounded-pill"><?= $unreadAnnouncementsCount ?></span><?php endif; ?></a></li>
									<?php endif; ?>
									<li><a href="<?= url('bulk-sms') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'bulk-sms.php') ? 'active' : '' ?> d-flex align-items-center justify-content-between"><span><i class="ti ti-messages fs-16 me-2"></i><span>Bulk SMS</span></span><span class="badge bg-success rounded-pill font-11">10 Free</span></a></li>
								</ul>
							</li>
						<?php endif;
						$secComm = ob_get_clean();

						// Module registry for primary vs other ordering
						$moduleSections = [
							'services'    => ['html' => $secServices,    'is_primary' => $isGoalServices],
							'logistics'   => ['html' => $secLogistics,   'is_primary' => $isGoalLogistics || $isLogisticsPage],
							'sales'       => ['html' => $secSales,       'is_primary' => $isGoalSales],
							'customers'   => ['html' => $secCustomers,   'is_primary' => $isGoalCustomers],
							'inventory'   => ['html' => $secInventory,   'is_primary' => $isGoalInventory],
							'suppliers'   => ['html' => $secSuppliers,   'is_primary' => $isGoalSuppliers],
							'finance'     => ['html' => $secFinance,     'is_primary' => $isGoalFinance],
							'workspace'   => ['html' => $secWorkspace,   'is_primary' => $isGoalWorkspace],
							'hr'          => ['html' => $secHR,          'is_primary' => $isGoalHR],
							'comm'        => ['html' => $secComm,        'is_primary' => $isGoalComm],
						];
						?>

						<ul>

							<!-- ================= MAIN ================= -->
							<li class="submenu-open">
								<h6 class="submenu-hdr">Main</h6>
								<ul>
									<li class="<?= in_array(basename($_SERVER['PHP_SELF']), ['dashboard.php', 'sales-dashboard.php']) ? 'active' : '' ?>">
										<a href="<?= url('dashboard') ?>" class="<?= in_array(basename($_SERVER['PHP_SELF']), ['dashboard.php', 'sales-dashboard.php']) ? 'active' : '' ?>">
											<i class="ti ti-layout-grid fs-16 me-2"></i>
											<span>Dashboard</span>
										</a>
									</li>
								</ul>
							</li>

							<!-- ================= PRIMARY MODULES (Selected Goals at Top) ================= -->
							<?php
							foreach ($moduleSections as $mKey => $mInfo) {
								if ($mInfo['is_primary']) {
									echo $mInfo['html'];
								}
							}
							?>

							<!-- ================= REPORTS & ANALYTICS ================= -->
							<?php if (hasPermission('read_reports') || hasPermission('all_reports')): ?>
							<li class="submenu-open">
								<h6 class="submenu-hdr">Reports &amp; Analytics</h6>
								<ul>
									<?php
									$reports_active = in_array(basename($_SERVER['PHP_SELF']), ['sales-report.php', 'best-seller.php']);
									?>
									<li class="submenu <?= $reports_active ? 'active' : '' ?>">
										<a href="javascript:void(0);">
											<i class="ti ti-chart-bar fs-16 me-2"></i>
											<span>Sales Report</span>
											<span class="menu-arrow"></span>
										</a>
										<ul>
											<li>
												<a href="<?= url('sales-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'sales-report.php') ? 'active' : '' ?>">
													Sales Report
												</a>
											</li>
											<li>
												<a href="<?= url('best-seller') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'best-seller.php') ? 'active' : '' ?>">
													Best Seller
												</a>
											</li>
										</ul>
									</li>

									<?php
									$inventory_reports_active = in_array(basename($_SERVER['PHP_SELF']), ['inventory-report.php', 'manage-stocks.php', 'sales-report.php']);
									?>
									<li class="submenu <?= $inventory_reports_active ? 'active' : '' ?>">
										<a href="javascript:void(0);">
											<i class="ti ti-triangle-inverted fs-16 me-2"></i>
											<span>Inventory Report</span>
											<span class="menu-arrow"></span>
										</a>
										<ul>
											<li>
												<a href="<?= url('inventory-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'inventory-report.php') ? 'active' : '' ?>">
													Inventory Report
												</a>
											</li>
											<li>
												<a href="<?= url('manage-stocks') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'manage-stocks.php') ? 'active' : '' ?>">
													Stock History
												</a>
											</li>
											<li>
												<a href="<?= url('sales-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'sales-report.php') ? 'active' : '' ?>">
													Sold Stock
												</a>
											</li>
										</ul>
									</li>

									<?php
									$product_reports_active = in_array(basename($_SERVER['PHP_SELF']), ['product-report.php', 'product-expiry-report.php', 'product-quantity-alert.php']);
									?>
									<li class="submenu <?= $product_reports_active ? 'active' : '' ?>">
										<a href="javascript:void(0);">
											<i class="ti ti-report-analytics fs-16 me-2"></i>
											<span>Product Report</span>
											<span class="menu-arrow"></span>
										</a>
										<ul>
											<li>
												<a href="<?= url('product-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'product-report.php') ? 'active' : '' ?>">
													Product Report
												</a>
											</li>
											<li>
												<a href="<?= url('product-expiry-report') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'product-expiry-report.php') ? 'active' : '' ?>">
													Product Expiry Report
												</a>
											</li>
											<li>
												<a href="<?= url('product-quantity-alert') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'product-quantity-alert.php') ? 'active' : '' ?>">
													Product Quantity Alert
												</a>
											</li>
										</ul>
									</li>

									<!-- Other report items with active classes -->
								</ul>
							</li>
							<?php endif; ?>

							<!-- ================= OTHER MODULES (Unselected appear at the bottom) ================= -->
							<?php
							$hasUnselected = false;
							foreach ($moduleSections as $mKey => $mInfo) {
								if (!$mInfo['is_primary'] && trim($mInfo['html']) !== '') {
									$hasUnselected = true;
									break;
								}
							}
						?>
						<li class="submenu-open mt-3 pt-2 position-relative sidebar-modules-cta" style="border-top: 1px dashed rgba(0,0,0,0.12);">
								<h6 class="submenu-hdr d-flex align-items-center justify-content-between text-muted mb-2">
									<span>Other Modules</span>
								</h6>
								<div class="sidebar-add-modules-card mb-2">
									<a href="<?= url('company-profile') ?>#modules" class="sidebar-add-modules-visual d-block position-relative" title="Activate or customize modules in Settings" onclick="openQuickAddModuleModal(); return false;">
										<img src="<?= asset('assets/img/sidebar-add-modules.webp') ?>" alt="Add more modules" class="sidebar-add-modules-image" loading="lazy">
										<span class="whats-new-indicator sidebar-add-modules-badge position-absolute">
											<i class="ti ti-sparkles fs-10 me-1"></i> What's New
										</span>
									</a>
									<a href="<?= url('company-profile') ?>#modules" class="btn btn-primary btn-sm rounded-pill px-4 py-2 shadow-sm quick-add-module-btn d-flex align-items-center justify-content-center gap-2 position-relative overflow-hidden w-100 mt-2" style="animation: ctaPulse 2.5s ease-in-out infinite; min-width: 0; font-size: 13px; font-weight: 600;" title="Activate or customize modules in Settings" onclick="openQuickAddModuleModal(); return false;">
										<span class="icon-wrapper position-relative z-1 d-flex align-items-center justify-content-center">
											<i class="ti ti-plus fs-14"></i>
										</span>
										<span class="fw-bold fs-14">Add More Modules</span>
										<!-- Pulse ring -->
										<span class="position-absolute inset-0 rounded-pill border-2 border-primary opacity-50" style="animation: ctaPulseRing 2s ease-out infinite;"></span>
									</a>
								</div>
							</li>

							<!-- ================= COMPANY ================= -->
							<?php if (hasPermission('view_branches') || hasPermission('all_branches')): ?>
							<li class="submenu-open">
								<h6 class="submenu-hdr">Company</h6>
								<ul>
									<li>
										<a href="<?= url('branches') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'branches.php') ? 'active' : '' ?> d-flex align-items-center justify-content-between">
											<span><i class="ti ti-archive fs-16 me-2"></i><span>Branches & Warehouses</span></span>
											<?php if (!empty($is_free_user)): ?><span class="badge bg-light text-secondary border fs-10">1 Free</span><?php endif; ?>
										</a>
									</li>
								</ul>
							</li>
							<?php endif; ?>

							<!-- ================= ADMINISTRATION ================= -->
							<?php if (hasPermission('read_users') || hasPermission('read_roles') || hasPermission('read_company_profile') || hasPermission('read_subscription') || isSuperAdmin()): ?>
							<li class="submenu-open">
								<h6 class="submenu-hdr">Administration</h6>
								<ul>

									<?php if (hasPermission('read_users') || hasPermission('all_users')): ?>
									<li><a href="<?= url('users') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : '' ?>"><i class="ti ti-shield-up fs-16 me-2"></i><span>Users</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_roles') || hasPermission('all_roles')): ?>
									<li><a href="<?= url('roles-permissions') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'roles-permissions.php') ? 'active' : '' ?> d-flex align-items-center justify-content-between"><span><i class="ti ti-jump-rope fs-16 me-2"></i><span>Roles &amp; Permissions</span></span><?php if (!empty($is_free_user)): ?><i class="ti ti-lock text-muted" title="Paid feature" style="font-size:12px;"></i><?php endif; ?></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_company_profile') || hasPermission('read_roles') || hasPermission('all_roles')): ?>
									<li><a href="<?= url('company-profile') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'company-profile.php') ? 'active' : '' ?>"><i class="ti ti-building-skyscraper fs-16 me-2"></i><span>Company Profile</span></a></li>
									<?php endif; ?>

									<?php if (hasPermission('read_subscription') || hasPermission('manage_subscription') || hasPermission('all_settings')): ?>
									<li><a href="<?= url('subscription') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'subscription.php') ? 'active' : '' ?>"><i class="ti ti-crown fs-16 me-2"></i><span>Subscription &amp; Billing</span></a></li>
									<?php endif; ?>

									<?php if (isSuperAdmin()): ?>
									<li><a href="<?= url('super-admin') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'super-admin.php') ? 'active' : '' ?> text-danger"><i class="ti ti-shield-lock fs-16 me-2"></i><span>Super Admin Control</span></a></li>
									<?php endif; ?>

								</ul>
							</li>
							<?php endif; ?>

							<!-- ================= HELP & PAYMENTS ================= -->
							<li class="submenu-open">
								<h6 class="submenu-hdr">Help &amp; Payments</h6>
								<ul>
									<li><a href="<?= url('support') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'support.php') ? 'active' : '' ?>"><i class="ti ti-life-buoy fs-16 me-2"></i><span>Support Centre &amp; FAQs</span></a></li>
									<?php if (hasPermission('read_mpesa_setup') || hasPermission('edit_mpesa_setup')): ?>
									<li><a href="<?= url('mpesa-setup') ?>" class="<?= (basename($_SERVER['PHP_SELF']) == 'mpesa-setup.php') ? 'active' : '' ?>"><i class="ti ti-device-mobile fs-16 me-2"></i><span>M-Pesa Connect</span></a></li>
									<?php endif; ?>
								</ul>
							</li>
						</ul>
					</div>
				</div>
			</div>
			<!-- Sidebar Overlay Backdrop for Mobile -->
			<div class="sidebar-overlay" aria-hidden="true"></div>
				<?php
				$activeCurrency = $_SESSION['currency'] ?? 'KES';
				$activeSymbol   = $_SESSION['currency_symbol'] ?? 'KSh';
				?>
				<script>
				window.VCOMMERCE_CURRENCY = '<?= $activeCurrency ?>';
				window.VCOMMERCE_SYMBOL   = '<?= $activeSymbol ?>';

				// Dark Mode Toggle
				function toggleDarkMode() {
					var body = document.body;
					var icon = document.getElementById("darkModeIcon");
					var isDark = body.getAttribute("data-theme") === "dark";
					if (isDark) {
						body.removeAttribute("data-theme");
						if (icon) icon.className = "ti ti-moon";
						localStorage.setItem("vcommerce_theme", "light");
					} else {
						body.setAttribute("data-theme", "dark");
						if (icon) icon.className = "ti ti-sun";
						localStorage.setItem("vcommerce_theme", "dark");
					}
				}
				(function() {
					var theme = localStorage.getItem("vcommerce_theme");
					if (theme === "dark") {
						document.body.setAttribute("data-theme", "dark");
						var icon = document.getElementById("darkModeIcon");
						if (icon) icon.className = "ti ti-sun";
					}
				})();

				(function() {
					function getActiveSidebarElement(container) {
						if (!container) return null;

						var currentPath = window.location.pathname.replace(/\/+$/, '').toLowerCase();
						var pathParts = currentPath.split('/');
						var currentFile = pathParts.pop().replace(/\.php$/, '');
						var isDashboardPage = (currentFile === 'dashboard' || currentFile === 'sales-dashboard' || currentFile === 'pos' || currentFile === '');

						// If NOT on dashboard, remove active class from dashboard link
						if (!isDashboardPage) {
							var dashLinks = container.querySelectorAll('.sidebar-menu a[href*="dashboard"]');
							dashLinks.forEach(function(el) {
								el.classList.remove('active');
								if (el.parentElement) el.parentElement.classList.remove('active');
							});
						}

						// 1. First priority: match sidebar link by URL
						if (currentFile && !isDashboardPage) {
							var links = container.querySelectorAll('.sidebar-menu a[href]');
							for (var i = 0; i < links.length; i++) {
								var href = (links[i].getAttribute('href') || '').toLowerCase();
								var cleanHref = href.split('?')[0].split('#')[0].replace(/\/+$/, '');
								var linkFile = cleanHref.split('/').pop().replace(/\.php$/, '');
								if (linkFile && linkFile === currentFile) {
									links[i].classList.add('active');
									if (links[i].parentElement) links[i].parentElement.classList.add('active');
									return links[i];
								}
							}
						}

						// 2. Active link inside sidebar menu (excluding dashboard if not on dashboard)
						var activeLinks = container.querySelectorAll('.sidebar-menu a.active:not(.subdrop)');
						for (var j = 0; j < activeLinks.length; j++) {
							var a = activeLinks[j];
							var href = (a.getAttribute('href') || '').toLowerCase();
							if (isDashboardPage || (!href.includes('dashboard') && !href.endsWith('/pos/'))) {
								return a;
							}
						}

						// 3. Active li anchor
						var activeLiLink = container.querySelector('.sidebar-menu li.active > a');
						if (activeLiLink) return activeLiLink;

						// 4. Any a.active fallback
						if (activeLinks.length > 0) return activeLinks[0];

						return null;
					}

					var userScrolledManually = false;

					function scrollToActiveSidebarItem(behavior) {
						if (userScrolledManually) return;

						var sidebar = document.querySelector('.sidebar-inner');
						if (!sidebar) return;

						var target = getActiveSidebarElement(sidebar);
						if (!target) return;

						// If target is inside a submenu that's hidden or collapsed, expand it
						var parentUl = target.closest('ul');
						if (parentUl && parentUl !== sidebar.querySelector('.sidebar-menu > ul')) {
							parentUl.style.display = 'block';
							var parentLi = parentUl.closest('li');
							if (parentLi) {
								parentLi.classList.add('active');
								var toggleLink = parentLi.querySelector(':scope > a');
								if (toggleLink) {
									toggleLink.classList.add('subdrop');
								}
							}
						}

						// Calculate position
						var sidebarRect = sidebar.getBoundingClientRect();
						var targetRect = target.getBoundingClientRect();
						if (targetRect.height === 0 && targetRect.width === 0) return;

						var currentScroll = sidebar.scrollTop;
						var relativeTop = targetRect.top - sidebarRect.top + currentScroll;
						var desiredOffset = Math.max(50, sidebar.clientHeight * 0.25);
						var finalScroll = Math.max(0, Math.round(relativeTop - desiredOffset));

						if (behavior === 'smooth' && typeof sidebar.scrollTo === 'function') {
							sidebar.scrollTo({ top: finalScroll, behavior: 'smooth' });
						} else {
							sidebar.scrollTop = finalScroll;
						}

						// Fallback if SlimScroll is active
						if (window.jQuery && $(sidebar).data('slimScroll')) {
							try {
								$(sidebar).slimScroll({ scrollTo: finalScroll + 'px' });
							} catch(e) {}
						}
					}

					document.addEventListener('DOMContentLoaded', function() {
						var sidebar = document.querySelector('.sidebar-inner');
						if (sidebar) {
							var onUserInteraction = function() {
								userScrolledManually = true;
							};
							sidebar.addEventListener('wheel', onUserInteraction, { passive: true });
							sidebar.addEventListener('touchmove', onUserInteraction, { passive: true });
							sidebar.addEventListener('pointerdown', onUserInteraction, { passive: true });
							sidebar.addEventListener('keydown', onUserInteraction, { passive: true });
						}

						scrollToActiveSidebarItem('auto');
						setTimeout(function() { scrollToActiveSidebarItem('auto'); }, 100);
						setTimeout(function() { scrollToActiveSidebarItem('auto'); }, 300);
						setTimeout(function() { scrollToActiveSidebarItem('auto'); }, 600);
					});

					window.addEventListener('load', function() {
						setTimeout(function() { scrollToActiveSidebarItem('auto'); }, 150);
					});
				})();

				<?php if (!empty($_SESSION['subscription_expired'])): ?>
				(function() {
					function showSubExpiredModal(actionText) {
						if (typeof Swal !== 'undefined') {
							Swal.fire({
								icon: 'warning',
								title: 'Subscription Expired',
								html: 'Your subscription has expired and your platform is currently in <b>Read-Only Mode</b>.<br><br>' +
									  (actionText ? '<b>' + actionText + '</b> is suspended.<br><br>' : '') +
									  'Please subscribe or renew your plan to continue enjoying the service and unlock all capabilities.',
								showCancelButton: true,
								confirmButtonColor: '#dc2626',
								cancelButtonColor: '#6b7280',
								confirmButtonText: '<i class="ti ti-crown me-1"></i> Renew Plan Now',
								cancelButtonText: 'Stay in Read-Only'
							}).then(function(res) {
								if (res.isConfirmed) {
									window.location.href = '<?= url("subscription") ?>?expired=1';
								}
							});
						} else if (typeof AppAlert !== 'undefined') {
							AppAlert.warning('Your subscription has expired and the platform is in read-only mode. Please subscribe to continue enjoying the service.', 'Subscription Expired').then(function() {
								window.location.href = '<?= url("subscription") ?>?expired=1';
							});
						} else {
							window.location.href = '<?= url("subscription") ?>?expired=1';
						}
					}

					document.addEventListener('click', function(e) {
						var el = e.target.closest('a, button, input[type="submit"]');
						if (!el) return;

						var href = (el.getAttribute('href') || '').toLowerCase();
						var bsTarget = (el.getAttribute('data-bs-target') || '').toLowerCase();
						var elText = (el.textContent || '').trim().replace(/\s+/g, ' ');

						// Allow subscription, logout, profile, and all actions on the subscription page/modals
						if (window.location.href.indexOf('subscription') !== -1 ||
							document.body.classList.contains('page-subscription') || 
							el.closest('#paymentMethodModal') || 
							el.closest('.payment-methods-modal') ||
							el.classList.contains('plan-btn') ||
							href.indexOf('subscription') !== -1 || 
							href.indexOf('logout') !== -1 || 
							href.indexOf('profile') !== -1) {
							return;
						}

						// ALWAYS ALLOW ALL NAVIGATION & SIDEBAR LINKS: Users can click ANY sidebar link to view pages & data!
						if (el.closest('.sidebar') || el.closest('#sidebar') || el.closest('.sidebar-menu') || 
							el.closest('.header') || el.closest('.breadcrumb') || el.closest('.nav') ||
							el.closest('.dropdown-menu') || el.closest('.table-top-head')) {
							return;
						}

						// Allow layout toggles, theme toggle, mobile sidebar, dropdowns
						if (el.id === 'toggle_btn' || el.id === 'sidebar_close' || el.closest('.mobile-user-menu') || el.closest('.user-menu') || el.getAttribute('data-bs-toggle') === 'dropdown') {
							return;
						}

						// Allow read-only operations: view, preview, download, print, search, pagination, filter, export
						if (href.indexOf('/view/') !== -1 || href.indexOf('/pdf/') !== -1 || href.indexOf('/download') !== -1 || 
							href.indexOf('view-') !== -1 || href.indexOf('preview') !== -1 || href.indexOf('invoice-pdf') !== -1) {
							return;
						}
						if (el.closest('.paginate_button') || el.closest('.pagination') || el.closest('.search-set') || el.closest('.filter-btn')) {
							return;
						}

						// Allow standard page navigation links (<a> tags without write classes/modal triggers)
						if (el.tagName === 'A' && !el.classList.contains('btn-added') && !el.classList.contains('btn-create-action') && !bsTarget && !el.classList.contains('btn-danger')) {
							return;
						}

						var isBlocked = false;
						var actionName = elText || 'This action';

						// Block explicit create action buttons
						if (el.classList.contains('btn-added') || el.classList.contains('btn-create-action')) {
							isBlocked = true;
							actionName = elText || 'Creating new record';
						}

						// Check modal targets that add, create, edit, or delete
						if (!isBlocked && bsTarget) {
							var blockedModals = ['add', 'create', 'new', 'edit', 'delete', 'remove'];
							for (var j = 0; j < blockedModals.length; j++) {
								if (bsTarget.indexOf(blockedModals[j]) !== -1) {
									isBlocked = true;
									actionName = elText || 'Record management';
									break;
								}
							}
						}

						// Check form submit buttons (except GET search forms)
						if (!isBlocked && el.type === 'submit') {
							var form = el.closest('form');
							if (form && (form.getAttribute('method') || '').toLowerCase() !== 'get') {
								isBlocked = true;
								actionName = elText || 'Saving record';
							}
						}

						// Check button text keywords for operations inside page content
						if (!isBlocked && (el.tagName === 'BUTTON' || (el.tagName === 'A' && el.classList.contains('btn')))) {
							if (/^(add|create|new|save|checkout|pay|delete|remove|import|void)/i.test(elText)) {
								isBlocked = true;
								actionName = elText || 'This operation';
							}
						}

						if (isBlocked) {
							e.preventDefault();
							e.stopPropagation();
							e.stopImmediatePropagation();
							showSubExpiredModal(actionName);
							return false;
						}
					}, true);
				})();
				<?php endif; ?>

				// ================= GLOBAL TOP NAVIGATION SEARCH & LIVE SUGGESTIONS =================
				(function() {
					const searchInput = document.getElementById('globalNavSearchInput');
					const searchDropdown = document.getElementById('globalNavSearchDropdown');
					const searchClearBtn = document.getElementById('globalNavSearchClear');
					const searchContainer = document.getElementById('topNavSearchContainer');
					const responsiveToggle = document.getElementById('responsiveSearchToggle');

					if (!searchInput || !searchDropdown) return;

					// Pre-loaded index from PHP
					const navIndex = <?= json_encode($globalNavSearchIndex ?? [], JSON_UNESCAPED_SLASHES) ?>;

					// Quick tags for popular shortcuts
					const quickTags = [
						{ label: 'POS', query: 'pos' },
						{ label: 'Invoices', query: 'invoice' },
						{ label: 'Quotes', query: 'quote' },
						{ label: 'Products', query: 'product' },
						{ label: 'Customers', query: 'customer' },
						{ label: 'Sales Report', query: 'sales report' },
						{ label: 'Stock', query: 'stock' },
						{ label: 'Users', query: 'user' },
						{ label: 'Settings', query: 'settings' },
						{ label: 'Subscription', query: 'subscription' }
					];

					let activeIndex = -1;
					let fetchDebounceTimer = null;
					let currentQuery = '';

					function escapeHtml(str) {
						if (!str) return '';
						return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
					}

					function highlightMatch(text, query) {
						if (!query || !text) return escapeHtml(text);
						const safeText = escapeHtml(text);
						const escapedQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
						const regex = new RegExp('(' + escapedQuery + ')', 'gi');
						return safeText.replace(regex, '<span class="gsearch-highlight">$1</span>');
					}

					function openDropdown() {
						searchDropdown.classList.add('show');
					}

					function closeDropdown() {
						searchDropdown.classList.remove('show');
						activeIndex = -1;
					}

					function renderDefaultView() {
						let html = `
							<div class="gsearch-header d-flex justify-content-between align-items-center">
								<span>Quick Shortcuts</span>
								<span class="text-lowercase" style="font-size: 10px; font-weight: normal;">Click tag to search</span>
							</div>
							<div class="gsearch-tags">
						`;
						quickTags.forEach(tag => {
							html += `<a href="javascript:void(0);" class="gsearch-tag-item" data-query="${escapeHtml(tag.query)}"><i class="ti ti-hash" style="font-size:11px;"></i>${escapeHtml(tag.label)}</a>`;
						});
						html += `</div>`;

						html += `<div class="gsearch-header">Frequently Visited Pages</div>`;
						html += `<ul class="gsearch-list">`;

						// Display first 7 high priority items
						const topItems = navIndex.slice(0, 7);
						topItems.forEach((item, idx) => {
							html += `
								<li>
									<a href="${item.url}" class="gsearch-item-link" data-index="${idx}">
										<span class="gsearch-item-icon"><i class="${item.icon || 'ti ti-file'}"></i></span>
										<div class="gsearch-item-content">
											<div class="gsearch-item-title">${escapeHtml(item.title)}</div>
											<div class="gsearch-item-subtitle">${escapeHtml(item.category)} &bull; ${escapeHtml(item.tags ? item.tags.slice(0, 3).join(', ') : '')}</div>
										</div>
										<span class="gsearch-item-badge">${escapeHtml(item.badge || item.category)}</span>
									</a>
								</li>
							`;
						});
						html += `</ul>`;

						html += `
							<div class="gsearch-footer">
								<span>Type to search pages, products, invoices...</span>
								<span><kbd>ESC</kbd> Close</span>
							</div>
						`;

						searchDropdown.innerHTML = html;
						attachTagEvents();
						activeIndex = -1;
					}

					function renderSearchResults(query, dbRecords = []) {
						const q = query.trim().toLowerCase();
						if (!q) {
							renderDefaultView();
							return;
						}

						// Filter system pages
						const matchedPages = [];
						navIndex.forEach(item => {
							const title = (item.title || '').toLowerCase();
							const category = (item.category || '').toLowerCase();
							const tags = (item.tags || []).join(' ').toLowerCase();

							let score = 0;
							if (title === q) score = 100;
							else if (title.startsWith(q)) score = 80;
							else if (title.includes(q)) score = 60;
							else if (category.includes(q)) score = 40;
							else if (tags.includes(q)) score = 30;

							if (score > 0) {
								matchedPages.push({ item, score });
							}
						});

						matchedPages.sort((a, b) => b.score - a.score);
						const topPages = matchedPages.slice(0, 7).map(m => m.item);

						let html = '';
						let itemCounter = 0;

						if (topPages.length > 0) {
							html += `<div class="gsearch-header">System Navigation &amp; Pages (${topPages.length})</div>`;
							html += `<ul class="gsearch-list">`;
							topPages.forEach(item => {
								html += `
									<li>
										<a href="${item.url}" class="gsearch-item-link" data-index="${itemCounter++}">
											<span class="gsearch-item-icon"><i class="${item.icon || 'ti ti-file'}"></i></span>
											<div class="gsearch-item-content">
												<div class="gsearch-item-title">${highlightMatch(item.title, query)}</div>
												<div class="gsearch-item-subtitle">${escapeHtml(item.category)} &bull; ${escapeHtml(item.tags ? item.tags.slice(0, 3).join(', ') : '')}</div>
											</div>
											<span class="gsearch-item-badge">${escapeHtml(item.badge || item.category)}</span>
										</a>
									</li>
								`;
							});
							html += `</ul>`;
						}

						if (dbRecords && dbRecords.length > 0) {
							html += `<div class="gsearch-header">Matching Records (${dbRecords.length})</div>`;
							html += `<ul class="gsearch-list">`;
							dbRecords.forEach(rec => {
								html += `
									<li>
										<a href="${rec.url}" class="gsearch-item-link" data-index="${itemCounter++}">
											<span class="gsearch-item-icon" style="background:#fef3c7;color:#b45309;"><i class="${rec.icon || 'ti ti-database'}"></i></span>
											<div class="gsearch-item-content">
												<div class="gsearch-item-title">${highlightMatch(rec.title, query)}</div>
												<div class="gsearch-item-subtitle">${highlightMatch(rec.subtitle || '', query)}</div>
											</div>
											<span class="gsearch-item-badge" style="background:#fef3c7;color:#92400e;">${escapeHtml(rec.category || 'Record')}</span>
										</a>
									</li>
								`;
							});
							html += `</ul>`;
						}

						if (topPages.length === 0 && (!dbRecords || dbRecords.length === 0)) {
							html += `
								<div class="gsearch-empty">
									<i class="ti ti-search-off"></i>
									<div class="fw-bold mb-1">No matching results for "${escapeHtml(query)}"</div>
									<div class="small text-muted">Try searching for POS, Quotations, Invoices, Products, Customers, Reports or Settings</div>
								</div>
							`;
						}

						html += `
							<div class="gsearch-footer">
								<span><kbd>&uarr;</kbd> <kbd>&darr;</kbd> to navigate &bull; <kbd>&crarr;</kbd> to select</span>
								<span><kbd>ESC</kbd> Close</span>
							</div>
						`;

						searchDropdown.innerHTML = html;
						activeIndex = -1;
					}

					function attachTagEvents() {
						const tagBtns = searchDropdown.querySelectorAll('.gsearch-tag-item');
						tagBtns.forEach(btn => {
							btn.addEventListener('click', function(e) {
								e.preventDefault();
								e.stopPropagation();
								const q = this.getAttribute('data-query') || '';
								searchInput.value = q;
								searchInput.focus();
								searchClearBtn.style.display = 'block';
								triggerSearch(q);
							});
						});
					}

					function fetchDbRecords(query) {
						if (!query || query.length < 2) return;
						fetch('<?= $base_url ?>api/global_search.php?q=' + encodeURIComponent(query))
							.then(r => r.json())
							.then(data => {
								if (data && data.success && searchInput.value.trim() === query) {
									renderSearchResults(query, data.records || []);
								}
							})
							.catch(() => {});
					}

					function triggerSearch(val) {
						currentQuery = val.trim();
						if (currentQuery === '') {
							searchClearBtn.style.display = 'none';
							renderDefaultView();
						} else {
							searchClearBtn.style.display = 'block';
							renderSearchResults(currentQuery);

							clearTimeout(fetchDebounceTimer);
							if (currentQuery.length >= 2) {
								fetchDebounceTimer = setTimeout(() => {
									fetchDbRecords(currentQuery);
								}, 180);
							}
						}
						openDropdown();
					}

					// Events
					searchInput.addEventListener('focus', function() {
						triggerSearch(this.value);
					});

					searchInput.addEventListener('input', function() {
						triggerSearch(this.value);
					});

					searchClearBtn.addEventListener('click', function(e) {
						e.preventDefault();
						e.stopPropagation();
						searchInput.value = '';
						searchInput.focus();
						triggerSearch('');
					});

					// Keyboard Navigation
					searchInput.addEventListener('keydown', function(e) {
						const links = searchDropdown.querySelectorAll('.gsearch-item-link');
						if (!links || links.length === 0) {
							if (e.key === 'Escape') {
								closeDropdown();
								searchInput.blur();
							}
							return;
						}

						if (e.key === 'ArrowDown') {
							e.preventDefault();
							openDropdown();
							activeIndex = (activeIndex + 1) >= links.length ? 0 : (activeIndex + 1);
							updateActiveItem(links);
						} else if (e.key === 'ArrowUp') {
							e.preventDefault();
							openDropdown();
							activeIndex = (activeIndex - 1) < 0 ? (links.length - 1) : (activeIndex - 1);
							updateActiveItem(links);
						} else if (e.key === 'Enter') {
							e.preventDefault();
							if (activeIndex >= 0 && activeIndex < links.length) {
								links[activeIndex].click();
							} else if (links.length > 0) {
								links[0].click();
							}
						} else if (e.key === 'Escape') {
							closeDropdown();
							searchInput.blur();
						}
					});

					function updateActiveItem(links) {
						links.forEach((l, idx) => {
							if (idx === activeIndex) {
								l.classList.add('is-selected');
								l.scrollIntoView({ block: 'nearest' });
							} else {
								l.classList.remove('is-selected');
							}
						});
					}

					// Close on click outside
					document.addEventListener('click', function(e) {
						if (!searchContainer.contains(e.target)) {
							closeDropdown();
							if (searchContainer.classList.contains('active')) {
								searchContainer.classList.remove('active');
							}
						}
					});

					// Global Shortcut: Ctrl+K or Cmd+K
					document.addEventListener('keydown', function(e) {
						if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
							e.preventDefault();
							if (searchContainer && !searchContainer.classList.contains('active') && window.innerWidth <= 991) {
								searchContainer.classList.add('active');
							}
							searchInput.focus();
							searchInput.select();
							openDropdown();
						}
					});

					// Mobile toggle
					if (responsiveToggle) {
						responsiveToggle.addEventListener('click', function(e) {
							e.preventDefault();
							e.stopPropagation();
							searchContainer.classList.toggle('active');
							if (searchContainer.classList.contains('active')) {
								setTimeout(() => { searchInput.focus(); }, 100);
							} else {
								closeDropdown();
							}
						});
					}
				})();

				// Global Email Unread Count Poller
				(function() {
					function checkUnreadEmails() {
						fetch('api/email/unread_count.php')
							.then(r => r.json())
							.then(res => {
								if (res.success) {
									const unread = parseInt(res.unread) || 0;
									const topBadge = document.getElementById('navTopEmailBadge');
									const sideBadge = document.getElementById('navSidebarEmailBadge');
									if (topBadge) {
										topBadge.textContent = unread;
										topBadge.classList.toggle('d-none', unread <= 0);
									}
									if (sideBadge) {
										sideBadge.textContent = unread;
										sideBadge.classList.toggle('d-none', unread <= 0);
									}
								}
							}).catch(() => {});
					}
					setInterval(checkUnreadEmails, 60000);
				})();

				// Global Support Chat Poller — badge + dropdown + toast on new replies.
				// Unread state is server-side (per-message read flags), so it survives
				// logout/login: returning users immediately see pending replies.
				(function() {
					var API = 'ajax/support_chat.php';
					var lastUnread = null;
					var firstLoad = true;

					function esc(s) {
						var d = document.createElement('div');
						d.textContent = s == null ? '' : String(s);
						return d.innerHTML;
					}
					function showSupportReplyToast(ticket) {
						var wrap = document.createElement('div');
						wrap.className = 'position-fixed shadow-lg rounded-3 p-3 bg-white border-start border-primary border-4';
						wrap.style.cssText = 'right:18px;bottom:18px;z-index:99999;max-width:340px;cursor:pointer;background:#fff;color:#1e293b';
						wrap.innerHTML = '<div class="d-flex align-items-center gap-2"><i class="ti ti-brand-hipchat text-primary fs-18"></i><strong class="small">New support reply</strong></div>'
							+ '<div class="small mt-1 text-truncate">' + esc(ticket.subject || 'Support conversation') + '</div>'
							+ '<div class="small text-muted text-truncate">' + esc(ticket.last_message || '') + '</div>';
						wrap.addEventListener('click', function() {
							window.location.href = '<?= $base_url ?>support#ticket-' + ticket.id;
						});
                        document.body.appendChild(wrap);
						setTimeout(function() { if (wrap.parentNode) wrap.parentNode.removeChild(wrap); }, 9000);
					}
					function renderDropdown(tickets) {
						var list = document.getElementById('supportChatList');
						if (!list) return;
						if (!tickets || !tickets.length) {
							list.innerHTML = '<li class="p-3 text-center text-muted small">No unread support replies</li>';
							return;
						}
						list.innerHTML = tickets.map(function(t) {
							return '<li class="notification-message border-bottom p-2 px-3">'
								+ '<a href="<?= $base_url ?>support#ticket-' + t.id + '" class="text-decoration-none text-dark d-block">'
								+ '<div class="d-flex align-items-center gap-2"><strong class="small text-truncate flex-grow-1">' + esc(t.subject || 'Support') + '</strong>'
								+ '<span class="badge bg-danger rounded-pill">' + esc(t.unread_count) + '</span></div>'
								+ '<div class="small text-muted text-truncate">' + esc(t.last_message || '') + '</div>'
								+ '<div class="small text-muted" style="font-size:10px">' + esc(t.last_at || '') + '</div>'
								+ '</a></li>';
						}).join('');
					}
					function checkSupport() {
						fetch(API + '?action=unread_count')
							.then(function(r) { return r.json(); })
							.then(function(res) {
								if (!res || !res.success) return;
								var unread = parseInt(res.unread, 10) || 0;
								var badge = document.getElementById('navSupportBadge');
								var headerBadge = document.getElementById('navSupportBadgeHeader');
								if (badge) {
									badge.textContent = unread;
									badge.classList.toggle('d-none', unread <= 0);
								}
								if (headerBadge) {
									headerBadge.textContent = unread + ' new';
									headerBadge.classList.toggle('d-none', unread <= 0);
								}
								renderDropdown(res.tickets || []);
								if (!firstLoad && lastUnread !== null && unread > lastUnread && res.tickets && res.tickets.length) {
									showSupportReplyToast(res.tickets[0]);
								}
								// On the support page itself the thread fetch marks messages
								// read server-side, so this count settles on the next poll.
								if (window.location.pathname.indexOf('support') !== -1) {
									// keep badge accurate without toast spam on the chat page
									lastUnread = unread;
								} else {
									lastUnread = unread;
								}
								firstLoad = false;
							}).catch(function() {});
					}
					window.VC_SUPPORT_REFRESH = checkSupport;
					checkSupport();
					setInterval(checkSupport, 15000);
				})();

				// Quick Add Module Modal
				function openQuickAddModuleModal() {
					$('#quickAddModuleModal').modal('show');
				}
				</script>
				<?php include_once __DIR__ . '/product-tour.php'; ?>
				<?php include_once __DIR__ . '/upgrade_modal.php'; ?>

				<!-- Quick Add Module Modal (Global) -->
				<div class="modal fade" id="quickAddModuleModal" tabindex="-1" aria-labelledby="quickAddModuleModalLabel" aria-hidden="true">
				  <div class="modal-dialog modal-dialog-centered">
				    <div class="modal-content border-0 shadow-lg rounded-4">
				      <div class="modal-header bg-primary text-white rounded-top-4">
				        <h5 class="modal-title fw-bold" id="quickAddModuleModalLabel">
				          <i class="ti ti-plus-circle me-2"></i> Add New Module
				        </h5>
				        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				      </div>
				      <form id="quickAddModuleForm" method="POST">
				        <input type="hidden" name="quick_add_module" value="1">
				        <div class="modal-body p-4">
				          <div class="mb-3">
				            <label for="module_key" class="form-label fw-semibold">Module Key <span class="text-danger">*</span></label>
				            <input type="text" class="form-control" id="module_key" name="module_key" placeholder="e.g., custom_reports" required pattern="^[a-z_]+$" title="Lowercase letters and underscores only">
				            <div class="form-text">Unique identifier (lowercase, underscores only). Used internally.</div>
				          </div>
				          <div class="mb-3">
				            <label for="module_title" class="form-label fw-semibold">Display Title <span class="text-danger">*</span></label>
				            <input type="text" class="form-control" id="module_title" name="module_title" placeholder="e.g., Custom Reports" required>
				            <div class="form-text">Shown in sidebar navigation and module list.</div>
				          </div>
				          <div class="mb-3">
				            <label for="module_icon" class="form-label fw-semibold">Tabler Icon <span class="text-danger">*</span></label>
				            <div class="input-group">
				              <span class="input-group-text"><i class="ti ti-box"></i></span>
				              <input type="text" class="form-control" id="module_icon" name="module_icon" placeholder="e.g., ti-file-analytics" required>
				            </div>
				            <div class="form-text">Use <a href="https://tabler-icons.io/" target="_blank" class="text-primary">Tabler Icons</a> format (e.g., ti-chart-bar, ti-users).</div>
				          </div>
				          <div class="mb-3">
				            <label for="module_desc" class="form-label fw-semibold">Description</label>
				            <textarea class="form-control" id="module_desc" name="module_desc" rows="3" placeholder="Brief description of what this module does..."></textarea>
				            <div class="form-text">Shown as tooltip and in module list.</div>
				          </div>
				          <div class="mb-3">
				            <label class="form-label fw-semibold">Permission Required</label>
				            <select class="form-select" id="module_permission" name="module_permission">
				              <option value="">None (Always visible)</option>
				              <option value="read_custom_module_{module_key}">Custom: read_custom_module_{module_key}</option>
				              <option value="create_invoices">create_invoices</option>
				              <option value="read_customers">read_customers</option>
				              <option value="read_products">read_products</option>
				              <option value="read_reports">read_reports</option>
				            </select>
				            <div class="form-text">Select an existing permission or leave empty for no restriction.</div>
				          </div>
				          <div class="mb-3 form-check">
				            <input type="checkbox" class="form-check-input" id="module_enabled" name="module_enabled" checked>
				            <label class="form-check-label" for="module_enabled">Enabled by default</label>
				          </div>
				        </div>
				        <div class="modal-footer border-0 pt-0">
				          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
				            <i class="ti ti-x me-1"></i> Cancel
				          </button>
				          <button type="submit" class="btn btn-primary px-4">
				            <i class="ti ti-plus me-1"></i> Create Module
				          </button>
				        </div>
				      </form>
				    </div>
				  </div>
				</div>

				<?php include_once __DIR__ . '/product-tour.php'; ?>
				<?php include_once __DIR__ . '/upgrade_modal.php'; ?>
			
		



