<?php
include_once 'inc/dbconn.php';
include_once 'inc/navigation.php';
global $pdo;
?>

			<div class="page-wrapper">
				<?php
				if (!isset($_SESSION['tenant_id'])) {
					echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
					exit;
				}

				$tenant_id = $_SESSION['tenant_id'];
				$user_id = $_SESSION['user_id'] ?? null;

				// Fetch dashboard statistics (Cached with Predis / Redis for high performance)
				try {
					$fetchDashboardData = function() use ($pdo, $tenant_id) {
						// Get tenant info
						$stmt = $pdo->prepare("SELECT name, email, phone, currency FROM tenants WHERE id = ?");
						$stmt->execute([$tenant_id]);
						$tenant = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

						// Total branches
						$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM branches WHERE tenant_id = ? AND status = 1");
						$stmt->execute([$tenant_id]);
						$total_branches = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

						// Total active customers
						$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM customers WHERE tenant_id = ? AND status = 'active'");
						$stmt->execute([$tenant_id]);
						$total_customers = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

						// Total products
						$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE tenant_id = ? AND status = 1");
						$stmt->execute([$tenant_id]);
						$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

						// Total users
						$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE tenant_id = ? AND status = 1 AND deleted_at IS NULL");
						$stmt->execute([$tenant_id]);
						$total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

						// Financial Summary
						$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_invoiced, 
													COALESCE(SUM(amount_due), 0) as total_due,
													COUNT(*) as invoice_count
											FROM invoices 
											WHERE tenant_id = ? AND status IN ('pending', 'partial') AND deleted_at IS NULL");
						$stmt->execute([$tenant_id]);
						$invoice_summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_invoiced' => 0, 'total_due' => 0, 'invoice_count' => 0];

						// Total paid invoices
						$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_paid
											FROM invoices 
											WHERE tenant_id = ? AND status = 'paid' AND deleted_at IS NULL");
						$stmt->execute([$tenant_id]);
						$total_paid = $stmt->fetch(PDO::FETCH_ASSOC)['total_paid'] ?? 0;

						// Total sales from orders (completed)
						$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total_sales
											FROM orders 
											WHERE tenant_id = ? AND status = 'completed'");
						$stmt->execute([$tenant_id]);
						$total_sales = $stmt->fetch(PDO::FETCH_ASSOC)['total_sales'] ?? 0;

						// CRM Quotes summary
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total FROM quotations WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$quotes_stat = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'total' => 0];
						} catch (Exception $e) { $quotes_stat = ['cnt' => 0, 'total' => 0]; }

						// CRM Proposals summary
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total FROM proposals WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$proposals_stat = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'total' => 0];
						} catch (Exception $e) { $proposals_stat = ['cnt' => 0, 'total' => 0]; }

						// Leads summary
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(value), 0) as total FROM leads WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$leads_stat = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'total' => 0];
						} catch (Exception $e) { $leads_stat = ['cnt' => 0, 'total' => 0]; }

						// Employees count
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM employees WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$employees_count = (int)($stmt->fetchColumn() ?: 0);
						} catch (Exception $e) { $employees_count = 0; }

						// Pending leaves count
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM leaves WHERE tenant_id = ? AND status = 'pending'");
							$stmt->execute([$tenant_id]);
							$pending_leaves = (int)($stmt->fetchColumn() ?: 0);
						} catch (Exception $e) { $pending_leaves = 0; }

						// Projects count
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM projects WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$projects_count = (int)($stmt->fetchColumn() ?: 0);
						} catch (Exception $e) { $projects_count = 0; }

						// Tasks count
						try {
							$stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(CASE WHEN status != 'Completed' THEN 1 ELSE 0 END), 0) as open_cnt FROM tasks WHERE tenant_id = ?");
							$stmt->execute([$tenant_id]);
							$tasks_stat = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'open_cnt' => 0];
						} catch (Exception $e) { $tasks_stat = ['cnt' => 0, 'open_cnt' => 0]; }

						// Monthly revenue for chart (last 6 months)
						$stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%b') as month, 
													COALESCE(SUM(total), 0) as revenue
											FROM orders 
											WHERE tenant_id = ? AND status = 'completed' 
											AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
											GROUP BY MONTH(created_at)
											ORDER BY created_at ASC");
						$stmt->execute([$tenant_id]);
						$monthly_revenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

						$months = [];
						$revenues = [];
						foreach ($monthly_revenue as $row) {
							$months[] = $row['month'];
							$revenues[] = $row['revenue'];
						}

						// Recent transactions (last 5 orders)
						$stmt = $pdo->prepare("SELECT o.order_no, o.total, o.created_at, o.status, 
													COALESCE(c.first_name, 'Guest') as customer_name
											FROM orders o
											LEFT JOIN customers c ON o.created_by = c.id
											WHERE o.tenant_id = ?
											ORDER BY o.created_at DESC
											LIMIT 5");
						$stmt->execute([$tenant_id]);
						$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

						// Recently registered customers
						$stmt = $pdo->prepare("SELECT customer_code, first_name, last_name, email, phone, created_at
											FROM customers 
											WHERE tenant_id = ? AND status = 'active'
											ORDER BY created_at DESC
											LIMIT 5");
						$stmt->execute([$tenant_id]);
						$recent_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

						// Low stock products
						$stmt = $pdo->prepare("SELECT p.name, p.sku, ps.current_stock, ps.reorder_level
											FROM product_stocks ps
											JOIN products p ON ps.product_id = p.id
											WHERE ps.tenant_id = ? AND ps.current_stock <= ps.reorder_level
											AND ps.reorder_level > 0
											LIMIT 5");
						$stmt->execute([$tenant_id]);
						$low_stock_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

						return [
							'tenant'              => $tenant,
							'total_branches'      => $total_branches,
							'total_customers'     => $total_customers,
							'total_products'      => $total_products,
							'total_users'         => $total_users,
							'invoice_summary'     => $invoice_summary,
							'total_paid'          => $total_paid,
							'total_sales'         => $total_sales,
							'quotes_stat'         => $quotes_stat,
							'proposals_stat'      => $proposals_stat,
							'leads_stat'          => $leads_stat,
							'employees_count'     => $employees_count,
							'pending_leaves'      => $pending_leaves,
							'projects_count'      => $projects_count,
							'tasks_stat'          => $tasks_stat,
							'monthly_revenue'     => $monthly_revenue,
							'months'              => $months,
							'revenues'            => $revenues,
							'recent_transactions' => $recent_transactions,
							'recent_customers'    => $recent_customers,
							'low_stock_products'  => $low_stock_products,
						];
					};

					$dashData = function_exists('cache_remember') 
						? cache_remember("tenant:{$tenant_id}:dashboard_data", 60, $fetchDashboardData)
						: $fetchDashboardData();

					$tenant              = $dashData['tenant'] ?? [];
					$currency            = $_SESSION['currency_symbol'] ?? ($tenant['currency'] ?? 'KSh');
					$total_branches      = $dashData['total_branches'] ?? 0;
					$total_customers     = $dashData['total_customers'] ?? 0;
					$total_products      = $dashData['total_products'] ?? 0;
					$total_users         = $dashData['total_users'] ?? 0;
					$invoice_summary     = $dashData['invoice_summary'] ?? ['total_invoiced' => 0, 'total_due' => 0, 'invoice_count' => 0];
					$total_paid          = $dashData['total_paid'] ?? 0;
					$total_sales         = $dashData['total_sales'] ?? 0;
					$quotes_stat         = $dashData['quotes_stat'] ?? ['cnt' => 0, 'total' => 0];
					$proposals_stat      = $dashData['proposals_stat'] ?? ['cnt' => 0, 'total' => 0];
					$leads_stat          = $dashData['leads_stat'] ?? ['cnt' => 0, 'total' => 0];
					$employees_count     = $dashData['employees_count'] ?? 0;
					$pending_leaves      = $dashData['pending_leaves'] ?? 0;
					$projects_count      = $dashData['projects_count'] ?? 0;
					$tasks_stat          = $dashData['tasks_stat'] ?? ['cnt' => 0, 'open_cnt' => 0];
					$monthly_revenue     = $dashData['monthly_revenue'] ?? [];
					$months              = $dashData['months'] ?? [];
					$revenues            = $dashData['revenues'] ?? [];
					$recent_transactions = $dashData['recent_transactions'] ?? [];
					$recent_customers    = $dashData['recent_customers'] ?? [];
					$low_stock_products  = $dashData['low_stock_products'] ?? [];

					// Calculate percentage changes (simplified - compare with previous month)
					$stmt = $pdo->prepare("SELECT 
										(SELECT COALESCE(SUM(total), 0) FROM orders WHERE tenant_id = ? AND status = 'completed' 
											AND MONTH(created_at) = MONTH(CURRENT_DATE - INTERVAL 1 MONTH)) as prev_month_sales,
										(SELECT COALESCE(SUM(total), 0) FROM orders WHERE tenant_id = ? AND status = 'completed' 
											AND MONTH(created_at) = MONTH(CURRENT_DATE)) as current_month_sales");
					$stmt->execute([$tenant_id, $tenant_id]);
					$monthly_compare = $stmt->fetch(PDO::FETCH_ASSOC);
					
					$sales_growth = 0;
					if ($monthly_compare['prev_month_sales'] > 0) {
						$sales_growth = (($monthly_compare['current_month_sales'] - $monthly_compare['prev_month_sales']) / $monthly_compare['prev_month_sales']) * 100;
					}

				} catch (PDOException $e) {
					error_log("Dashboard Error: " . $e->getMessage());
					// Set default values
					$total_branches = $total_customers = $total_products = $total_users = 0;
					$total_sales = $total_paid = 0;
					$invoice_summary = ['total_invoiced' => 0, 'total_due' => 0, 'invoice_count' => 0];
					$quotes_stat = ['cnt' => 0, 'total' => 0];
					$proposals_stat = ['cnt' => 0, 'total' => 0];
					$leads_stat = ['cnt' => 0, 'total' => 0];
					$employees_count = 0;
					$pending_leaves = 0;
					$projects_count = 0;
					$tasks_stat = ['cnt' => 0, 'open_cnt' => 0];
					$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
					$revenues = [0, 0, 0, 0, 0, 0];
					$recent_transactions = [];
					$recent_customers = [];
					$low_stock_products = [];
					$sales_growth = 0;
				}
				?>

				<style>
					.theme-color {
						color: #176FB8;
					}
					.theme-bg {
						background-color: #176FB8;
					}
					.theme-border {
						border-color: #176FB8;
					}
					.stat-card {
						transition: all 0.3s ease;
						border-radius: 12px;
					}
					.stat-card:hover {
						transform: translateY(-5px);
						box-shadow: 0 10px 25px rgba(0,0,0,0.1);
					}
					.welcome-wrap {
						background: linear-gradient(135deg, #176FB8 0%, #0e4d80 100%);
						border-radius: 16px;
						position: relative;
						overflow: hidden;
					}
					.badge-success-custom {
						background-color: rgba(16, 185, 129, 0.15);
						color: #059669;
						font-weight: 600;
					}
					/* Dashboard Typography Boost (+5px for optimal readability) */
					.content h2, .page-header h2 {
						font-size: 29px !important;
						font-weight: 700;
					}
					.content h3 {
						font-size: 25px !important;
						font-weight: 700;
					}
					.content h4 {
						font-size: 21px !important;
						font-weight: 700;
					}
					.content h5 {
						font-size: 19px !important;
						font-weight: 600;
					}
					.content h6 {
						font-size: 17px !important;
						font-weight: 600;
					}
					.stat-card h2 {
						font-size: 32px !important;
						font-weight: 700;
						letter-spacing: -0.5px;
					}
					.stat-card h3 {
						font-size: 26px !important;
						font-weight: 700;
						letter-spacing: -0.5px;
					}
					.stat-card h4 {
						font-size: 22px !important;
						font-weight: 700;
					}
					.stat-card p, .stat-card .fs-13 {
						font-size: 17px !important;
						font-weight: 500;
					}
					.stat-card small {
						font-size: 14px !important;
					}
					.stat-card .badge {
						font-size: 13px !important;
						padding: 6px 10px !important;
					}
					.welcome-wrap h2 {
						font-size: 30px !important;
					}
					.welcome-wrap p {
						font-size: 17px !important;
					}
					.welcome-wrap .badge {
						font-size: 15px !important;
					}
					.card-body .btn-sm {
						font-size: 15px !important;
						padding: 7px 14px !important;
					}
					.table thead th {
						font-size: 16px !important;
						font-weight: 600 !important;
						padding: 12px 16px !important;
					}
					.table tbody td {
						font-size: 16px !important;
						padding: 12px 16px !important;
					}
					.table tbody td p {
						font-size: 16px !important;
					}
					.table tbody td small {
						font-size: 14px !important;
					}

					/* Responsive typography on small devices (-3px reduction for mobile/tablets) */
					@media (max-width: 768px) {
						.content h2, .page-header h2 {
							font-size: 26px !important;
						}
						.content h3 {
							font-size: 22px !important;
						}
						.content h4 {
							font-size: 18px !important;
						}
						.content h5 {
							font-size: 16px !important;
						}
						.content h6 {
							font-size: 14px !important;
						}
						.stat-card h2 {
							font-size: 29px !important;
						}
						.stat-card h3 {
							font-size: 23px !important;
						}
						.stat-card h4 {
							font-size: 19px !important;
						}
						.stat-card p, .stat-card .fs-13 {
							font-size: 14px !important;
						}
						.stat-card small {
							font-size: 11px !important;
						}
						.stat-card .badge {
							font-size: 10px !important;
							padding: 4px 8px !important;
						}
						.welcome-wrap h2 {
							font-size: 27px !important;
						}
						.welcome-wrap p {
							font-size: 14px !important;
						}
						.welcome-wrap .badge {
							font-size: 12px !important;
						}
						.card-body .btn-sm {
							font-size: 12px !important;
							padding: 5px 10px !important;
						}
						.table thead th {
							font-size: 13px !important;
							padding: 8px 10px !important;
						}
						.table tbody td {
							font-size: 13px !important;
							padding: 8px 10px !important;
						}
						.table tbody td p {
							font-size: 13px !important;
						}
						.table tbody td small {
							font-size: 11px !important;
						}
					}
				</style>

				<div class="content">
					<div class="d-lg-flex align-items-center justify-content-between mb-4">
						<div>
							<h2 class="mb-1">Business Dashboard</h2>
							<p>Welcome back, <span class="theme-color fw-bold"><?= htmlspecialchars($tenant['name'] ?? 'Business') ?></span></p>
						</div>
						<ul class="table-top-head">
							<li>
								<div class="input-icon-start position-relative">
									<span class="input-icon-addon fs-16 text-gray-9">
										<i class="ti ti-calendar"></i>
									</span>
									<input type="text" class="form-control date-range bookingrange" placeholder="Select Date Range">
								</div>
							</li>
							<li>
								<a data-bs-toggle="tooltip" data-bs-placement="top" id="collapse-header" aria-label="Collapse" data-bs-original-title="Collapse" class="">
									<i data-feather="chevron-up" class="feather-16"></i>
								</a>
							</li>
						</ul>
					</div>

					<!-- Welcome Banner -->
					<div class="welcome-wrap mb-4">
						<div class="d-flex align-items-center justify-content-between flex-wrap p-4">
							<div class="mb-3">
								<h2 class="mb-2 text-white">Business Overview</h2>
								<p class="text-white-50 mb-0">Manage your entire business operations from one dashboard</p>
							</div>
							<div class="mb-3">
								<span class="badge bg-white text-dark px-3 py-2">
									<i class="ti ti-calendar me-1"></i> <?= date('F j, Y') ?>
								</span>
							</div>
						</div>
						<div class="welcome-bg">
							<img src="assets/img/bg/welcome-bg-02.svg" alt="img" class="welcome-bg-01">
							<img src="assets/img/bg/welcome-bg-01.svg" alt="img" class="welcome-bg-03">
						</div>
					</div>

					<!-- Quick Launch Actions Row -->
					<div class="row g-2 mb-4">
						<div class="col-12">
							<div class="card border-0 shadow-sm mb-0">
								<div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
									<div class="d-flex align-items-center gap-2">
										<span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-circle"><i class="ti ti-bolt fs-18"></i></span>
										<span class="fw-bold text-dark">Quick Launch</span>
									</div>
									<div class="d-flex align-items-center gap-2 flex-wrap">
										<a href="<?= url('pos') ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center"><i class="ti ti-device-laptop me-1"></i> POS Register</a>
										<a href="<?= url('crm-invoices') ?>/create" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center"><i class="ti ti-receipt me-1"></i> New Invoice</a>
										<a href="<?= url('crm-quotes') ?>/create" class="btn btn-sm btn-outline-info d-inline-flex align-items-center"><i class="ti ti-file-dollar me-1"></i> New Quotation</a>
										<a href="<?= url('leads') ?>" class="btn btn-sm btn-outline-success d-inline-flex align-items-center"><i class="ti ti-speakerphone me-1"></i> Add Lead</a>
										<a href="<?= url('employees') ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center"><i class="ti ti-id-badge me-1"></i> Add Employee</a>
										<a href="<?= url('workspace-tasks') ?>" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center"><i class="ti ti-checkbox me-1"></i> Tasks</a>
									</div>
								</div>
							</div>
						</div>
					</div>

					

					<!-- Statistics Cards -->
					<div class="row">
						<!-- Total Branches -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #176FB8 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between">
										<span class="avatar avatar-md rounded-circle mb-3" style="background: #176FB8; color: #fff;">
											<i class="ti ti-building fs-18 text-white"></i>
										</span>
										<span class="badge bg-success fw-normal mb-3">
											<i class="ti ti-arrow-up"></i> +2
										</span>
									</div>
									<div>
										<h2 class="mb-1"><?= number_format($total_branches) ?></h2>
										<p class="fs-13 text-muted mb-0">Total Branches</p>
									</div>
								</div>
							</div>
						</div>

						<!-- Total Customers -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #10B981 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between">
										<span class="avatar avatar-md rounded-circle mb-3" style="background: #10B981; color: #fff;">
											<i class="ti ti-users fs-18 text-white"></i>
										</span>
										<span class="badge bg-success fw-normal mb-3">
											<i class="ti ti-arrow-up"></i> +12%
										</span>
									</div>
									<div>
										<h2 class="mb-1"><?= number_format($total_customers) ?></h2>
										<p class="fs-13 text-muted mb-0">Active Customers</p>
									</div>
								</div>
							</div>
						</div>

						<!-- Total Products -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #FE9F43 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between">
										<span class="avatar avatar-md rounded-circle mb-3" style="background: #FE9F43; color: #fff;">
											<i class="ti ti-package fs-18 text-white"></i>
										</span>
										<span class="badge bg-warning fw-normal mb-3" style="background: #FE9F43 !important; color: #fff;">
											<i class="ti ti-alert-triangle"></i> Low Stock
										</span>
									</div>
									<div>
										<h2 class="mb-1"><?= number_format($total_products) ?></h2>
										<p class="fs-13 text-muted mb-0">Total Products</p>
									</div>
								</div>
							</div>
						</div>

						<!-- Total Users -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #8B5CF6 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between">
										<span class="avatar avatar-md rounded-circle mb-3" style="background: #8B5CF6; color: #fff;">
											<i class="ti ti-user-check fs-18 text-white"></i>
										</span>
										<span class="badge bg-info fw-normal mb-3" style="background: #8B5CF6 !important; color: #fff;">
											<i class="ti ti-users"></i> Staff
										</span>
									</div>
									<div>
										<h2 class="mb-1"><?= number_format($total_users) ?></h2>
										<p class="fs-13 text-muted mb-0">Active Users</p>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Financial Summary Row -->
					<div class="row">
						<!-- Total Sales -->
						<div class="col-xl-4 col-md-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #10B981 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-sm rounded-circle" style="background: #10B981; color: #fff;">
											<i class="ti ti-currency-dollar fs-16 text-white"></i>
										</span>
										<span class="badge badge-success-custom fw-normal">
											<?= $sales_growth >= 0 ? '+' : '' ?><?= number_format($sales_growth, 1) ?>%
										</span>
									</div>
									<h3 class="mb-1"><?= $currency ?> <?= number_format($total_sales, 2) ?></h3>
									<p class="fs-13 text-muted mb-0">Total Sales Revenue</p>
									<small class="text-muted">From completed orders</small>
								</div>
							</div>
						</div>

						<!-- Invoices Summary -->
						<div class="col-xl-4 col-md-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #FE9F43 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-sm rounded-circle" style="background: #FE9F43; color: #fff;">
											<i class="ti ti-file-invoice fs-16 text-white"></i>
										</span>
										<span class="badge fw-normal" style="background: #FE9F43; color: #fff;">
											<?= $invoice_summary['invoice_count'] ?? 0 ?> Open
										</span>
									</div>
									<h3 class="mb-1"><?= $currency ?> <?= number_format($invoice_summary['total_due'] ?? 0, 2) ?></h3>
									<p class="fs-13 text-muted mb-0">Accounts Receivable</p>
									<small class="text-muted">Out of <?= $currency ?> <?= number_format($invoice_summary['total_invoiced'] ?? 0, 2) ?> total invoiced</small>
								</div>
							</div>
						</div>

						<!-- Paid Invoices -->
						<div class="col-xl-4 col-md-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm" style="border-left: 4px solid #176FB8 !important;">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-sm rounded-circle" style="background: #176FB8; color: #fff;">
											<i class="ti ti-file-check fs-16 text-white"></i>
										</span>
										<span class="badge bg-success fw-normal">
											<i class="ti ti-check"></i> Settled
										</span>
									</div>
									<h3 class="mb-1"><?= $currency ?> <?= number_format($total_paid, 2) ?></h3>
									<p class="fs-13 text-muted mb-0">Total Paid Invoices</p>
									<small class="text-muted">Completed payments</small>
								</div>
							</div>
						</div>
					</div>

					<!-- Operations & Pipeline KPIs -->
					<div class="row g-3 mb-4">
						<!-- CRM Invoices & Quotations -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-md bg-primary bg-opacity-10 text-primary rounded-circle">
											<i class="ti ti-receipt fs-20"></i>
										</span>
										<a href="<?= url('crm-quotes') ?>" class="badge bg-light text-primary border text-decoration-none">
											<?= number_format($quotes_stat['cnt']) ?> Quotes
										</a>
									</div>
									<h4 class="mb-1 fw-bold"><?= $currency ?> <?= number_format($quotes_stat['total'], 2) ?></h4>
									<div class="d-flex justify-content-between align-items-center mt-2">
										<p class="fs-13 text-muted mb-0">Quotes Pipeline</p>
										<a href="<?= url('crm-quotes') ?>" class="text-primary fs-12 fw-medium">View Quotes &rarr;</a>
									</div>
								</div>
							</div>
						</div>

						<!-- Leads & Proposals -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-md bg-success bg-opacity-10 text-success rounded-circle">
											<i class="ti ti-speakerphone fs-20"></i>
										</span>
										<a href="<?= url('leads') ?>" class="badge bg-light text-success border text-decoration-none">
											<?= number_format($leads_stat['cnt']) ?> Leads
										</a>
									</div>
									<h4 class="mb-1 fw-bold"><?= $currency ?> <?= number_format($leads_stat['total'], 2) ?></h4>
									<div class="d-flex justify-content-between align-items-center mt-2">
										<p class="fs-13 text-muted mb-0">Leads Pipeline</p>
										<a href="<?= url('leads') ?>" class="text-success fs-12 fw-medium">Pipeline &rarr;</a>
									</div>
								</div>
							</div>
						</div>

						<!-- HR & Workforce -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-md bg-warning bg-opacity-10 text-warning rounded-circle">
											<i class="ti ti-id-badge fs-20"></i>
										</span>
										<a href="<?= url('hr-leaves') ?>" class="badge bg-<?= $pending_leaves > 0 ? 'warning' : 'light' ?> text-<?= $pending_leaves > 0 ? 'dark' : 'secondary' ?> border text-decoration-none">
											<?= $pending_leaves ?> Pending Leaves
										</a>
									</div>
									<h4 class="mb-1 fw-bold"><?= number_format($employees_count) ?> Employees</h4>
									<div class="d-flex justify-content-between align-items-center mt-2">
										<p class="fs-13 text-muted mb-0">Staff & Payroll</p>
										<a href="<?= url('employees') ?>" class="text-warning fs-12 fw-medium">Manage HR &rarr;</a>
									</div>
								</div>
							</div>
						</div>

						<!-- Projects & Tasks -->
						<div class="col-xl-3 col-sm-6 d-flex">
							<div class="card flex-fill stat-card border-0 shadow-sm">
								<div class="card-body">
									<div class="d-flex align-items-center justify-content-between mb-3">
										<span class="avatar avatar-md bg-info bg-opacity-10 text-info rounded-circle">
											<i class="ti ti-briefcase fs-20"></i>
										</span>
										<a href="<?= url('workspace-tasks') ?>" class="badge bg-light text-info border text-decoration-none">
											<?= (int)$tasks_stat['open_cnt'] ?> Open Tasks
										</a>
									</div>
									<h4 class="mb-1 fw-bold"><?= number_format($projects_count) ?> Projects</h4>
									<div class="d-flex justify-content-between align-items-center mt-2">
										<p class="fs-13 text-muted mb-0">Workspace Board</p>
										<a href="<?= url('projects') ?>" class="text-info fs-12 fw-medium">Workspace &rarr;</a>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Free Plan Usage & Monetization Card (Only for Free tenants) -->
					<?php 
					$is_free_plan = class_exists('EntitlementService') && EntitlementService::isFreePlan($tenant_id);
					if ($is_free_plan): 
						$usageData = EntitlementService::getAllUsageSummary($tenant_id);
						$items = $usageData['summary'] ?? [];
						$period = $usageData['period'] ?? [];
						$days_to_reset = max(0, (int)ceil((strtotime(($period['end'] ?? date('Y-m-t')) . ' 23:59:59') - time()) / 86400));
					?>
					<div class="row mb-4">
						<div class="col-12">
							<div class="card border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
								<div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
									<div class="d-flex align-items-center gap-2">
										<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-12 fw-bold">
											<i class="ti ti-gift me-1"></i>Free Plan
										</span>
										<h5 class="mb-0 fw-bold text-dark fs-17">Current Plan Usage & Quotas</h5>
									</div>
									<div class="d-flex align-items-center gap-2 flex-wrap">
										<span class="badge bg-light text-muted border px-2 py-1 fs-12">
											<i class="ti ti-calendar-time me-1 text-primary"></i>Resets in <strong class="text-dark"><?= $days_to_reset ?> days</strong> (<?= date('M 1', strtotime('+1 month')) ?>)
										</span>
										<button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#upgradeModal">
											<i class="ti ti-crown"></i> <span>Upgrade Plan</span>
										</button>
									</div>
								</div>
								<div class="card-body p-3">
									<div class="row g-3">
										<!-- Monthly Resettable Limits -->
										<div class="col-lg-4 col-md-6 border-end-lg">
											<div class="d-flex align-items-center justify-content-between mb-2">
												<span class="text-uppercase text-muted fs-11 fw-bold tracking-wider">Monthly Allowances</span>
												<span class="badge bg-light text-secondary fs-10">Resets Monthly</span>
											</div>
											<div class="vstack gap-2">
												<?php foreach (['invoices', 'quotations', 'expenses', 'pos_transactions'] as $fKey): 
													$item = $items[$fKey] ?? null;
													if (!$item) continue;
													$barColor = ($item['state'] === 'limit_reached') ? 'bg-danger' : (($item['state'] === 'approaching') ? 'bg-warning' : 'bg-primary');
												?>
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center mb-1">
														<span class="fs-13 fw-semibold text-dark"><i class="<?= $item['icon'] ?> me-1 text-primary"></i> <?= $item['label'] ?></span>
														<span class="fs-12 fw-bold <?= ($item['state'] === 'limit_reached') ? 'text-danger' : (($item['state'] === 'approaching') ? 'text-warning' : 'text-dark') ?>">
															<?= $item['display_text'] ?>
														</span>
													</div>
													<div class="progress" style="height: 6px; border-radius: 4px;">
														<div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= $item['percentage'] ?>%;" aria-valuenow="<?= $item['percentage'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
													</div>
												</div>
												<?php endforeach; ?>
											</div>
										</div>

										<!-- Permanent Resource Limits -->
										<div class="col-lg-4 col-md-6 border-end-lg">
											<div class="d-flex align-items-center justify-content-between mb-2">
												<span class="text-uppercase text-muted fs-11 fw-bold tracking-wider">Capacity Quotas</span>
												<span class="badge bg-light text-secondary fs-10">Permanent</span>
											</div>
											<div class="vstack gap-2">
												<?php foreach (['customers', 'products', 'branches', 'workspace_projects', 'file_storage'] as $fKey): 
													$item = $items[$fKey] ?? null;
													if (!$item) continue;
													$barColor = ($item['state'] === 'limit_reached') ? 'bg-danger' : (($item['state'] === 'approaching') ? 'bg-warning' : 'bg-info');
												?>
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center mb-1">
														<span class="fs-13 fw-semibold text-dark"><i class="<?= $item['icon'] ?> me-1 text-info"></i> <?= $item['label'] ?></span>
														<span class="fs-12 fw-bold <?= ($item['state'] === 'limit_reached') ? 'text-danger' : (($item['state'] === 'approaching') ? 'text-warning' : 'text-dark') ?>">
															<?= $item['display_text'] ?>
														</span>
													</div>
													<div class="progress" style="height: 6px; border-radius: 4px;">
														<div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= $item['percentage'] ?>%;" aria-valuenow="<?= $item['percentage'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
													</div>
												</div>
												<?php endforeach; ?>
											</div>
										</div>

										<!-- Trials & Features -->
										<div class="col-lg-4 col-md-12">
											<div class="d-flex align-items-center justify-content-between mb-2">
												<span class="text-uppercase text-muted fs-11 fw-bold tracking-wider">Features & Introductory Trials</span>
												<span class="badge bg-light text-secondary fs-10">Access Status</span>
											</div>
											<div class="vstack gap-2">
												<?php $dashTrialDays = class_exists('EntitlementService') ? EntitlementService::getTrialDays() : (function_exists('get_system_trial_days') ? get_system_trial_days() : 30); ?>
												<!-- HR Trial -->
												<?php 
												$hrItem = $items['hr'] ?? null;
												$hrRem = $hrItem['trial_status']['remaining_days'] ?? ($hrItem['remaining'] ?? 0);
												?>
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center">
														<span class="fs-13 fw-semibold text-dark"><i class="ti ti-id-badge me-1 text-primary"></i> HR & Payroll</span>
														<?php if ($hrItem && $hrItem['allowed']): ?>
															<span class="badge bg-success-subtle text-success border border-success-subtle fs-11">
																<?= $hrRem ?> days remaining
															</span>
														<?php else: ?>
															<a href="javascript:void(0)" onclick="showUpgradeModal({feature:'HR',limit_type:'trial',message:'Your HR <?= $dashTrialDays ?>-day trial has ended. Upgrade to continue.'})" class="badge bg-danger-subtle text-danger border border-danger-subtle fs-11 text-decoration-none">
																Expired &bull; Upgrade
															</a>
														<?php endif; ?>
													</div>
													<div class="text-muted fs-11 mt-1"><?= $dashTrialDays ?>-day introductory trial</div>
												</div>

												<!-- Communication Trial -->
												<?php 
												$commsItem = $items['communication'] ?? null;
												$commsRem = $commsItem['trial_status']['remaining_days'] ?? ($commsItem['remaining'] ?? 0);
												?>
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center">
														<span class="fs-13 fw-semibold text-dark"><i class="ti ti-message-circle me-1 text-info"></i> Team Communication</span>
														<?php if ($commsItem && $commsItem['allowed']): ?>
															<span class="badge bg-success-subtle text-success border border-success-subtle fs-11">
																<?= $commsRem ?> days remaining
															</span>
														<?php else: ?>
															<a href="javascript:void(0)" onclick="showUpgradeModal({feature:'Communication',limit_type:'trial',message:'Communication tools are available on paid plans.'})" class="badge bg-danger-subtle text-danger border border-danger-subtle fs-11 text-decoration-none">
																Expired &bull; Upgrade
															</a>
														<?php endif; ?>
													</div>
													<div class="text-muted fs-11 mt-1"><?= $dashTrialDays ?>-day introductory trial</div>
												</div>

												<!-- Tasks & Sticky Notes (Unlimited Free) -->
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center">
														<span class="fs-13 fw-semibold text-dark"><i class="ti ti-checkbox me-1 text-success"></i> Tasks & Sticky Notes</span>
														<span class="badge bg-success text-white fs-11">Free Unlimited</span>
													</div>
													<div class="text-muted fs-11 mt-1">Free forever without restrictions</div>
												</div>

												<!-- Additional Roles (Paid only) -->
												<div class="p-2 rounded bg-light bg-opacity-50 border">
													<div class="d-flex justify-content-between align-items-center">
														<span class="fs-13 fw-semibold text-dark"><i class="ti ti-lock me-1 text-warning"></i> Additional Roles</span>
														<a href="javascript:void(0)" onclick="showUpgradeModal({feature:'roles',limit_type:'restricted',message:'Additional roles are available on paid plans.'})" class="badge bg-warning-subtle text-warning border border-warning-subtle fs-11 text-decoration-none">
															Paid Feature
														</a>
													</div>
													<div class="text-muted fs-11 mt-1">Available on Pro & Enterprise plans</div>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<?php endif; ?>

					<!-- Charts Row -->
					<div class="row">
						<!-- Revenue Chart -->
						<div class="col-lg-8 d-flex">
							<div class="card flex-fill border-0 shadow-sm">
								<div class="card-header bg-transparent pb-2 d-flex align-items-center justify-content-between flex-wrap border-0">
									<h5 class="mb-2">Revenue Overview</h5>
									<div class="dropdown mb-2">
										<a href="javascript:void(0);" class="btn btn-light border btn-sm d-inline-flex align-items-center" data-bs-toggle="dropdown">
											<i class="ti ti-calendar me-1"></i>Last 6 Months
										</a>
									</div>
								</div>
								<div class="card-body">
									<div id="revenue-chart" style="height: 320px;"></div>
								</div>
							</div>
						</div>

						<!-- Quick Stats -->
						<div class="col-lg-4 d-flex">
							<div class="card flex-fill border-0 shadow-sm">
								<div class="card-header bg-transparent pb-2 border-0">
									<h5 class="mb-2">Business Snapshot</h5>
								</div>
								<div class="card-body">
									<div class="mb-4">
										<div class="d-flex justify-content-between mb-2">
											<span class="text-muted">Conversion Rate</span>
											<span class="fw-semibold">68%</span>
										</div>
										<div class="progress" style="height: 8px;">
											<div class="progress-bar theme-bg" style="width: 68%"></div>
										</div>
									</div>
									<div class="mb-4">
										<div class="d-flex justify-content-between mb-2">
											<span class="text-muted">Customer Retention</span>
											<span class="fw-semibold">85%</span>
										</div>
										<div class="progress" style="height: 8px;">
											<div class="progress-bar theme-bg" style="width: 85%"></div>
										</div>
									</div>
									<div class="mb-4">
										<div class="d-flex justify-content-between mb-2">
											<span class="text-muted">Stock Health</span>
											<span class="fw-semibold">92%</span>
										</div>
										<div class="progress" style="height: 8px;">
											<div class="progress-bar theme-bg" style="width: 92%"></div>
										</div>
									</div>
									<hr>
									<div class="mt-3">
										<div class="d-flex justify-content-between mb-2">
											<span><i class="ti ti-building theme-color me-2"></i>Branches</span>
											<span class="fw-bold"><?= $total_branches ?></span>
										</div>
										<div class="d-flex justify-content-between mb-2">
											<span><i class="ti ti-users theme-color me-2"></i>Customers</span>
											<span class="fw-bold"><?= number_format($total_customers) ?></span>
										</div>
										<div class="d-flex justify-content-between">
											<span><i class="ti ti-package theme-color me-2"></i>Products</span>
											<span class="fw-bold"><?= number_format($total_products) ?></span>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Recent Transactions -->
					<div class="row">
						<div class="col-xxl-4 col-xl-12 d-flex">
							<div class="card flex-fill border-0 shadow-sm">
								<div class="card-header bg-transparent pb-2 d-flex align-items-center justify-content-between flex-wrap border-0">
									<h5 class="mb-2">Recent Transactions</h5>
									<a href="orders.php" class="btn btn-light btn-sm mb-2">View All</a>
								</div>
								<div class="card-body pb-2">
									<?php if (count($recent_transactions) > 0): ?>
										<?php foreach ($recent_transactions as $transaction): ?>
											<div class="d-sm-flex justify-content-between flex-wrap mb-3 pb-2 border-bottom">
												<div class="d-flex align-items-center mb-2">
													<div class="avatar bg-light rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
														<i class="ti ti-shopping-cart theme-color fs-16"></i>
													</div>
													<div class="ms-2 flex-fill">
														<h6 class="fs-medium text-truncate mb-1">
															<a href="javascript:void(0);"><?= htmlspecialchars($transaction['customer_name']) ?></a>
														</h6>
														<p class="fs-12 text-muted mb-0">
															<span class="text-info">#<?= htmlspecialchars($transaction['order_no']) ?></span>
															<i class="ti ti-circle-filled fs-6 text-muted mx-1" style="font-size: 6px;"></i>
															<?= date('d M Y', strtotime($transaction['created_at'])) ?>
														</p>
													</div>
												</div>
												<div class="text-sm-end mb-2">
													<h6 class="mb-1 <?= $transaction['status'] == 'completed' ? 'text-success' : 'text-warning' ?>">
														<?= $currency ?> <?= number_format($transaction['total'], 2) ?>
													</h6>
													<p class="fs-12 mb-0">
														<span class="badge <?= $transaction['status'] == 'completed' ? 'bg-success' : 'bg-warning' ?> bg-opacity-10 text-<?= $transaction['status'] == 'completed' ? 'success' : 'warning' ?>">
															<?= ucfirst($transaction['status']) ?>
														</span>
													</p>
												</div>
											</div>
										<?php endforeach; ?>
									<?php else: ?>
										<p class="text-muted text-center py-3">No recent transactions</p>
									<?php endif; ?>
								</div>
							</div>
						</div>

						<!-- Recently Registered Customers -->
						<div class="col-xxl-4 col-xl-6 d-flex">
							<div class="card flex-fill border-0 shadow-sm">
								<div class="card-header bg-transparent pb-2 d-flex align-items-center justify-content-between flex-wrap border-0">
									<h5 class="mb-2">New Customers</h5>
									<a href="customers.php" class="btn btn-light btn-sm mb-2">View All</a>
								</div>
								<div class="card-body pb-2">
									<?php if (count($recent_customers) > 0): ?>
										<?php foreach ($recent_customers as $customer): ?>
											<div class="d-sm-flex justify-content-between flex-wrap mb-3 pb-2 border-bottom">
												<div class="d-flex align-items-center mb-2">
													<div class="avatar bg-light rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
														<i class="ti ti-user theme-color fs-16"></i>
													</div>
													<div class="ms-2 flex-fill">
														<h6 class="fs-medium text-truncate mb-1">
															<a href="javascript:void(0);"><?= htmlspecialchars($customer['first_name'] . ' ' . ($customer['last_name'] ?? '')) ?></a>
														</h6>
														<p class="fs-12 text-muted mb-0"><?= htmlspecialchars($customer['customer_code'] ?? '') ?></p>
													</div>
												</div>
												<div class="text-sm-end mb-2">
													<p class="fs-12 text-muted mb-0">
														<i class="ti ti-calendar me-1"></i>
														<?= date('d M Y', strtotime($customer['created_at'])) ?>
													</p>
												</div>
											</div>
										<?php endforeach; ?>
									<?php else: ?>
										<p class="text-muted text-center py-3">No recent customers</p>
									<?php endif; ?>
								</div>
							</div>
						</div>

						<!-- Low Stock Alerts -->
						<div class="col-xxl-4 col-xl-6 d-flex">
							<div class="card flex-fill border-0 shadow-sm">
								<div class="card-header bg-transparent pb-2 d-flex align-items-center justify-content-between flex-wrap border-0">
									<h5 class="mb-2">Low Stock Alerts</h5>
									<a href="product-quantity-alert.php" class="btn btn-light btn-sm mb-2">View All</a>
								</div>
								<div class="card-body pb-2">
									<?php if (count($low_stock_products) > 0): ?>
										<?php foreach ($low_stock_products as $product): ?>
											<div class="d-sm-flex justify-content-between flex-wrap mb-3 pb-2 border-bottom">
												<div class="d-flex align-items-center mb-2">
													<div class="avatar bg-light rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
														<i class="ti ti-package theme-color fs-16"></i>
													</div>
													<div class="ms-2 flex-fill">
														<h6 class="fs-medium text-truncate mb-1">
															<a href="javascript:void(0);"><?= htmlspecialchars($product['name']) ?></a>
														</h6>
														<p class="fs-12 text-muted mb-0">SKU: <?= htmlspecialchars($product['sku'] ?? 'N/A') ?></p>
													</div>
												</div>
												<div class="text-sm-end mb-2">
													<h6 class="mb-1 text-danger">
														<?= number_format($product['current_stock']) ?> left
													</h6>
													<p class="fs-12 text-muted mb-0">
														Reorder at: <?= number_format($product['reorder_level']) ?>
													</p>
												</div>
											</div>
										<?php endforeach; ?>
									<?php else: ?>
										<p class="text-success text-center py-3">
											<i class="ti ti-check-circle me-1"></i> All products have sufficient stock
										</p>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
                <?php
                    include_once 'inc/small-footer.php';
                ?>
			</div>
			

		</div>
		<!-- /Main Wrapper -->
		
<?php
include_once 'inc/footer.php';
?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    // Revenue Chart
    var revenueOptions = {
        series: [{
            name: 'Revenue',
            data: <?= json_encode($revenues) ?>
        }],
        chart: {
            type: 'area',
            height: 320,
            toolbar: { show: false },
            zoom: { enabled: false }
        },
        colors: ['#176FB8'],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.7,
                opacityTo: 0.3,
                stops: [0, 90, 100]
            }
        },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 2 },
        xaxis: {
            categories: <?= json_encode($months) ?>,
            labels: { style: { colors: '#6c757d', fontSize: '12px' } }
        },
        yaxis: {
            labels: {
                formatter: function(value) {
                    return '<?= $currency ?> ' + value.toLocaleString();
                }
            }
        },
        tooltip: {
            y: {
                formatter: function(value) {
                    return '<?= $currency ?> ' + value.toLocaleString();
                }
            }
        },
        grid: { borderColor: '#f1f1f1' }
    };
    
    var revenueChart = new ApexCharts(document.querySelector("#revenue-chart"), revenueOptions);
    revenueChart.render();
</script>