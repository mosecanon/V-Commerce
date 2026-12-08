<?php
if (!function_exists('url')) {
    include_once __DIR__ . '/../../inc/functions.php';
}
$reqUri = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '');
$dashboardUrl = function_exists('url') ? url('dashboard') : 'dashboard.php';
$posUrl = function_exists('url') ? url('pos.php') : 'pos.php';
$expendituresUrl = function_exists('url') ? url('expenditures') : 'expenditures.php';
$servicesUrl = function_exists('url') ? url('job-cards') : 'job-cards.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>404 - Page Not Found | V-Commerce 2.0</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      color: #1e293b;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .top-nav {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      padding: 12px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: #0f172a;
      font-weight: 700;
      font-size: 18px;
    }
    .brand-badge {
      background: #2563eb;
      color: #fff;
      font-weight: 800;
      font-size: 14px;
      padding: 4px 8px;
      border-radius: 6px;
    }
    .nav-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .nav-btn {
      padding: 8px 16px;
      font-size: 13px;
      font-weight: 600;
      border-radius: 6px;
      text-decoration: none;
      border: 1px solid #cbd5e1;
      background: #fff;
      color: #334155;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.15s ease;
    }
    .nav-btn:hover {
      background: #f1f5f9;
      border-color: #94a3b8;
    }
    .nav-btn-primary {
      background: #2563eb;
      color: #fff;
      border-color: #2563eb;
    }
    .nav-btn-primary:hover {
      background: #1d4ed8;
      border-color: #1d4ed8;
      color: #fff;
    }
    .error-container {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 30px 20px;
    }
    .error-card {
      background: #ffffff;
      border-radius: 16px;
      max-width: 640px;
      width: 100%;
      padding: 40px;
      box-shadow: 0 20px 40px -15px rgba(0,0,0,0.08), 0 0 1px 1px rgba(0,0,0,0.04);
      text-align: center;
    }
    .error-code {
      font-size: 80px;
      font-weight: 900;
      letter-spacing: -2px;
      background: linear-gradient(135deg, #ef4444 0%, #f97316 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      line-height: 1;
      margin-bottom: 12px;
    }
    .error-title {
      font-size: 24px;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 10px;
    }
    .error-desc {
      font-size: 15px;
      color: #64748b;
      line-height: 1.6;
      margin-bottom: 24px;
    }
    .url-box {
      background: #f8fafc;
      border: 1px dashed #cbd5e1;
      padding: 10px 16px;
      border-radius: 8px;
      font-family: monospace;
      font-size: 13px;
      color: #475569;
      word-break: break-all;
      margin-bottom: 28px;
    }
    .button-group {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      justify-content: center;
      margin-bottom: 28px;
    }
    .btn-main {
      padding: 12px 24px;
      font-size: 15px;
      font-weight: 600;
      border-radius: 8px;
      text-decoration: none;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      border: none;
      transition: all 0.15s ease;
    }
    .btn-back {
      background: #2563eb;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }
    .btn-back:hover {
      background: #1d4ed8;
      transform: translateY(-1px);
    }
    .btn-home {
      background: #0f172a;
      color: #ffffff;
    }
    .btn-home:hover {
      background: #1e293b;
      transform: translateY(-1px);
    }
    .btn-light-alt {
      background: #f1f5f9;
      color: #334155;
      border: 1px solid #cbd5e1;
    }
    .btn-light-alt:hover {
      background: #e2e8f0;
    }
    .shortcuts-panel {
      border-top: 1px solid #e2e8f0;
      padding-top: 20px;
      font-size: 13px;
      color: #64748b;
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 16px;
    }
    .shortcut-pill {
      background: #f1f5f9;
      padding: 4px 10px;
      border-radius: 6px;
      font-weight: 600;
      color: #334155;
      border: 1px solid #e2e8f0;
    }
  </style>
</head>
<body>

  <!-- Top Emergency Navigation Bar -->
  <header class="top-nav">
    <a href="<?= $dashboardUrl ?>" class="brand">
      <span class="brand-badge">V</span>
      <span>V-Commerce 2.0</span>
    </a>
    <div class="nav-actions">
      <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='<?= $dashboardUrl ?>'" class="nav-btn nav-btn-primary">
        ⬅ Go Back
      </button>
      <a href="<?= $dashboardUrl ?>" class="nav-btn">
        🏠 Dashboard
      </a>
      <a href="<?= $posUrl ?>" class="nav-btn">
        🛒 POS
      </a>
      <a href="<?= $expendituresUrl ?>" class="nav-btn">
        📋 Expenses
      </a>
      <a href="<?= $servicesUrl ?>" class="nav-btn">
        🛠 Services
      </a>
      <button type="button" onclick="location.reload()" class="nav-btn" title="Reload (F5)">
        🔄 Reload
      </button>
    </div>
  </header>

  <!-- Error Card Content -->
  <main class="error-container">
    <div class="error-card">
      <div class="error-code">404</div>
      <h1 class="error-title">Page or Resource Not Found</h1>
      <p class="error-desc">
        The screen or address you requested was not found. You can safely return to the previous screen or continue working from the navigation buttons below.
      </p>

      <?php if (!empty($reqUri)): ?>
        <div class="url-box">
          Requested URL: <?= $reqUri ?>
        </div>
      <?php endif; ?>

      <div class="button-group">
        <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='<?= $dashboardUrl ?>'" class="btn-main btn-back">
          ⬅ Return to Previous Screen
        </button>
        <a href="<?= $dashboardUrl ?>" class="btn-main btn-home">
          🏠 Go to Dashboard
        </a>
        <a href="<?= $posUrl ?>" class="btn-main btn-light-alt">
          🛒 Point of Sale
        </a>
        <a href="<?= $expendituresUrl ?>" class="btn-main btn-light-alt">
          📋 Expenditures
        </a>
      </div>

      <div class="shortcuts-panel">
        <div><span class="shortcut-pill">Alt + ⬅</span> Go Back</div>
        <div><span class="shortcut-pill">Alt + Home</span> Dashboard</div>
        <div><span class="shortcut-pill">F5</span> Reload Page</div>
        <div><span class="shortcut-pill">F11</span> Fullscreen Mode</div>
      </div>
    </div>
  </main>

  <script>
    // Universal Keyboard Navigation Handlers
    window.addEventListener('keydown', function(e) {
      // Alt + LeftArrow or Backspace outside inputs -> Back
      if ((e.altKey && e.key === 'ArrowLeft') || (e.key === 'Backspace' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName))) {
        e.preventDefault();
        if (window.history.length > 1) {
          window.history.back();
        } else {
          window.location.href = '<?= $dashboardUrl ?>';
        }
      }
      // Alt + Home -> Dashboard
      if (e.altKey && e.key === 'Home') {
        e.preventDefault();
        window.location.href = '<?= $dashboardUrl ?>';
      }
      // F5 -> Reload
      if (e.key === 'F5') {
        e.preventDefault();
        window.location.reload();
      }
    });
  </script>
</body>
</html>
