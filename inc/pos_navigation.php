<?php
include_once 'dbconn.php';
global $pdo;
if (!isset($_SESSION['uid']) || empty($_SESSION['uid'])) {
    // Redirect to signin page
    echo "<script> window.location.href='signin.php';</script>";
    exit();
}


?>

<!DOCTYPE html>
<html lang="en">
	
<?php
// config.php or at the top
$site_name = "VeenPOS"; // change globally
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$base_url = $protocol . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . "/";
?>
<head>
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


	<script src="<?= $base_url ?>assets/js/theme-script.js" type="32f2430617a0c48d7519e7c8-text/javascript"></script>

	<!-- Favicon -->
	<link rel="shortcut icon" type="image/x-icon" href="<?= $base_url ?>assets/img/favicon.png">

	<!-- Apple Touch Icon -->
	<link rel="apple-touch-icon" sizes="180x180" href="<?= $base_url ?>assets/img/apple-touch-icon.png">
	
	<!-- Bootstrap CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/css/bootstrap.min.css">

	<!-- Datetimepicker CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/css/bootstrap-datetimepicker.min.css">
	
	<!-- animation CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/css/animate.css">

	<!-- Select2 CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/select2/css/select2.min.css">

	<!-- Datatable CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/css/dataTables.bootstrap5.min.css">
	
	<!-- Fontawesome CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/fontawesome/css/fontawesome.min.css">
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/fontawesome/css/all.min.css">

	<!-- Daterangepikcer CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/daterangepicker/daterangepicker.css">

	<!-- Tabler Icon CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/tabler-icons/tabler-icons.min.css">

	<!-- Owl Carousel CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/owlcarousel/owl.carousel.min.css">
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/owlcarousel/owl.theme.default.min.css">
	
	<!-- Color Picker Css -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/plugins/%40simonwep/pickr/themes/nano.min.css">

	<!-- Main CSS -->
	<link rel="stylesheet" href="<?= $base_url ?>assets/css/style.css">
	
</head>
	<script src="js/pos/check_permission.js" ></script>
	<body class="pos-page">
		<!--
		<div id="global-loader" >
			<div class="whirly-loader"> </div>
		</div>-->
		<!-- Main Wrapper -->
		<div class="main-wrapper pos-five">

			<!-- Header -->
			<div class="header pos-header">
			
				<!-- Logo -->
				 <div class="header-left active">
					<a href="dashboard.php" class="logo logo-normal">
						<img src="images/veenlogo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="dashboard.php" class="logo logo-white">
						<img src="images/v-commerce-white-logo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="dashboard.php" class="logo-small">
						<img src="images/veenlogo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
				 </div>
				<!-- /Logo -->
				
				<a id="mobile_btn" class="mobile_btn d-none" href="#sidebar">
					<span class="bar-icon">
						<span></span>
						<span></span>
						<span></span>
					</span>
				</a>
				
				<!-- Header Menu -->
				<ul class="nav user-menu">

					<!-- Search -->
					<li class="nav-item time-nav">
						<span class="bg-teal text-white d-inline-flex align-items-center"><img src="assets/img/icons/clock-icon.svg" alt="img" class="me-2">09:25:32</span>
					</li>
					<!-- /Search -->
					
					<li class="nav-item pos-nav">
						<a href="dashboard.php" class="btn btn-purple btn-md d-inline-flex align-items-center">
							<i class="ti ti-world me-1"></i>Dashboard
						</a>
					</li>

					<!-- /Select Store -->
					
					<li class="nav-item nav-item-box">
						<a href="#" data-bs-toggle="modal" data-bs-target="#calculator" class="bg-orange border-orange text-white"><i class="ti ti-calculator"></i></a>
					</li>
					<li class="nav-item nav-item-box">
						<a href="javascript:void(0);" id="btnFullscreen" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Maximize" >
							<i class="ti ti-maximize"></i>
						</a>
					</li>
					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Cash Register">
						<a href="#" data-bs-toggle="modal" data-bs-target="#cash-register"><i class="ti ti-cash"></i></a>
					</li>
					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Print Last Receipt">
						<a href="#" id="print-last-receipt-btn"><i class="ti ti-printer"></i></a>
					</li>

					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Today’s Sale">
						<a href="#" data-bs-toggle="modal" data-bs-target="#today-sale"><i class="ti ti-progress"></i></a>
					</li>
					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Refunds">
						<a href="#" data-bs-toggle="modal" data-bs-target="#refunds-modal">
							<i class="ti ti-refresh"></i>
						</a>
					</li>

					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Returns">
						<a href="#" data-bs-toggle="modal" data-bs-target="#returns-modal">
							<i class="ti ti-package"></i>
						</a>
					</li>


					
					<li class="nav-item nav-item-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="POS Settings">
						<a href="pos-settings.html"><i class="ti ti-settings"></i></a>
					</li>
					<li class="nav-item dropdown has-arrow main-drop profile-nav">
						<a href="javascript:void(0);" class="nav-link userset" data-bs-toggle="dropdown">
							<span class="user-info p-0">
								<span class="user-letter">
									<i class="fa fa-user fa-lg text-secondary"></i>
								</span>

							</span>
						</a>
						<div class="dropdown-menu menu-drop-user">
							<?php
							$user_id   = $_SESSION['uid'] ?? null;
							$tenant_id = $_SESSION['tenant_id'] ?? null;

							$user = null;

							if ($user_id && $tenant_id) {
								$stmt = $pdo->prepare("
									SELECT 
										u.name AS user_name,
										u.status AS user_status,
										r.name AS role_name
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
							$user_status = (isset($user['user_status']) && $user['user_status'] == 1) ? 'online' : 'offline';
							?>

							<div class="profilename">
								<div class="profileset">
									<span class="user-img">
										<i class="fa fa-user-circle fa-2x text-primary"></i>
										<span class="status <?= htmlspecialchars($user_status) ?>"></span>
									</span>
									<div class="profilesets">
										<h6><?= htmlspecialchars($user_name) ?></h6>
										<h5><?= htmlspecialchars($user_role) ?></h5>
									</div>
								</div>

								<hr class="m-0">

								<a class="dropdown-item" href="profile.php">
									<i class="me-2" data-feather="user"></i>My Profile
								</a>
								<a class="dropdown-item" href="settings.php">
									<i class="me-2" data-feather="settings"></i>Settings
								</a>

								<hr class="m-0">

								<a class="dropdown-item logout pb-0" href="logout.php">
									<i class="fa fa-sign-out-alt me-2"></i>Logout
								</a>
							</div>


						</div>
					</li>
				</ul>
				<!-- /Header Menu -->
				
				<!-- Mobile Menu -->
				<div class="dropdown mobile-user-menu">
					<a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
					<div class="dropdown-menu dropdown-menu-right">
						<a class="dropdown-item" href="#profile.html">My Profile</a>
						<a class="dropdown-item" href="#general-settings.html">Settings</a>
						<a class="dropdown-item" href="logout.php">Logout</a>
					</div>
				</div>
				<!-- /Mobile Menu -->
			</div>
			<!-- Header -->

			<!-- Sidebar -->
			<div class="sidebar d-none" id="sidebar">
				<!-- Logo -->
				<div class="sidebar-logo">
					<a href="dashboard.php" class="logo logo-normal">
						<img src="images/veenlogo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="dashboard.php" class="logo logo-white">
						<img src="images/v-commerce-white-logo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
					<a href="dashboard.php" class="logo-small">
						<img src="images/veenlogo.webp" alt="<?= $site_name ?>" loading="lazy">
					</a>
				</div>
				<!-- /Logo -->
				<div class="modern-profile p-3 pb-0">
					<div class="text-center rounded bg-light p-3 mb-4 user-profile">
						<div class="avatar avatar-lg online mb-3">
							<img src="assets/img/customer/customer15.jpg" alt="Img" class="img-fluid rounded-circle">
						</div>
						<h6 class="fs-14 fw-bold mb-1">Mose Canon</h6>
						<p class="fs-12 mb-0">System Admin</p>
					</div>
					<div class="sidebar-nav mb-3">
						<ul class="nav nav-tabs nav-tabs-solid nav-tabs-rounded nav-justified bg-transparent" role="tablist">
							<li class="nav-item"><a class="nav-link active border-0" href="#">Menu</a></li>
							<li class="nav-item"><a class="nav-link border-0" href="#chat.html">Chats</a></li>
							<li class="nav-item"><a class="nav-link border-0" href="#email.html">Inbox</a></li>
						</ul>
					</div>
				</div>
				<div class="sidebar-header p-3 pb-0 pt-2">
					<div class="text-center rounded bg-light p-2 mb-4 sidebar-profile d-flex align-items-center">
						<div class="avatar avatar-md onlin">
							<img src="assets/img/customer/customer15.jpg" alt="Img" class="img-fluid rounded-circle">
						</div>
						<div class="text-start sidebar-profile-info ms-2">
							<h6 class="fs-14 fw-bold mb-1">Mose Canon</h6>
							<p class="fs-12">System Admin</p>
						</div>
					</div>
					<div class="d-flex align-items-center justify-content-between menu-item mb-3">
						<div>
							<a href="#index-2.html" class="btn btn-sm btn-icon bg-light">
								<i class="ti ti-layout-grid-remove"></i>
							</a>
						</div>
						<div>
							<a href="#chat.html" class="btn btn-sm btn-icon bg-light">
								<i class="ti ti-brand-hipchat"></i>
							</a>
						</div>
						<div>
							<a href="#email.html" class="btn btn-sm btn-icon bg-light position-relative">
								<i class="ti ti-message"></i>
							</a>
						</div>
						<div class="notification-item">
							<a href="#activities.html" class="btn btn-sm btn-icon bg-light position-relative">
								<i class="ti ti-bell"></i>
								<span class="notification-status-dot"></span>
							</a>
						</div>
						<div class="me-0">
							<a href="#general-settings.html" class="btn btn-sm btn-icon bg-light">
								<i class="ti ti-settings"></i>
							</a>
						</div>
					</div>
				</div>
			</div>

			
		