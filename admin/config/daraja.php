<?php

require_once '../../inc/auth.php';
require_once '../../vpay/core/ConfigManager.php';

$configManager = \Vpay\Core\ConfigManager::getInstance();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_daraja') {
        $darajaConfig = [
            'consumer_key' => $_POST['consumer_key'] ?? '',
            'consumer_secret' => $_POST['consumer_secret'] ?? '',
            'shortcode' => $_POST['shortcode'] ?? '',
            'passkey' => $_POST['passkey'] ?? '',
            'environment' => $_POST['environment'] ?? 'sandbox',
            'callback_url' => $_POST['callback_url'] ?? ''
        ];
        
        $success = $configManager->setDarajaConfig($darajaConfig);
        
        if ($success) {
            $_SESSION['success_message'] = 'Daraja configuration saved successfully.';
        } else {
            $_SESSION['error_message'] = 'Failed to save Daraja configuration.';
        }
        
        header('Location: daraja.php');
        exit;
        
    } elseif ($action === 'test_daraja') {
        require_once '../../vpay/services/DarajaService.php';
        $daraja = new \Vpay\Services\DarajaService();
        $testResult = $daraja->testCredentials();
        
        if ($testResult['success']) {
            $_SESSION['success_message'] = 'Daraja credentials test successful! Environment: ' . $testResult['environment'];
        } else {
            $_SESSION['error_message'] = 'Daraja test failed: ' . $testResult['error'];
        }
        
        header('Location: daraja.php');
        exit;
    }
}

// Get current configuration
$currentConfig = $configManager->getDarajaConfig();

// Get tenant-specific configuration if viewing tenant config
$tenantId = $_GET['tenant_id'] ?? null;
$tenantConfig = null;
if ($tenantId) {
    $tenantConfig = $configManager->getDarajaConfig($tenantId);
    $tenantName = getTenantName($tenantId);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daraja API Configuration - VPAY Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .config-card {
            border-left: 4px solid #0d6efd;
        }
        .test-btn {
            min-width: 120px;
        }
    </style>
</head>
<body>
    <?php //include '../includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-gear"></i> Daraja API Configuration</h2>
                        <p class="text-muted">
                            <?php if ($tenantId): ?>
                                Configuration for tenant: <strong><?php echo htmlspecialchars($tenantName); ?></strong>
                                <a href="daraja.php" class="btn btn-sm btn-outline-secondary ms-2">
                                    <i class="bi bi-arrow-left"></i> Back to Global Config
                                </a>
                            <?php else: ?>
                                Global VPAY Daraja Configuration
                            <?php endif; ?>
                        </p>
                    </div>
                    <a href="tenants.php" class="btn btn-outline-primary">
                        <i class="bi bi-people"></i> Manage Tenants
                    </a>
                </div>
                
                <!-- Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Configuration Form -->
                <div class="card config-card shadow">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-shield-lock"></i> 
                            <?php echo $tenantId ? 'Tenant-Specific' : 'Global'; ?> Daraja Settings
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="darajaConfigForm">
                            <input type="hidden" name="action" value="save_daraja">
                            
                            <div class="row">
                                <!-- Environment -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Environment</label>
                                    <select name="environment" class="form-select" required>
                                        <option value="sandbox" <?php echo ($currentConfig['daraja_environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : ''; ?>>Sandbox (Testing)</option>
                                        <option value="production" <?php echo ($currentConfig['daraja_environment'] ?? '') === 'production' ? 'selected' : ''; ?>>Production (Live)</option>
                                    </select>
                                    <div class="form-text">
                                        <i class="bi bi-info-circle"></i> Use Sandbox for testing, Production for real transactions
                                    </div>
                                </div>
                                
                                <!-- Shortcode -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Business Shortcode</label>
                                    <input type="text" name="shortcode" class="form-control" 
                                           value="<?php echo htmlspecialchars($currentConfig['daraja_shortcode'] ?? ''); ?>"
                                           required>
                                    <div class="form-text">
                                        <i class="bi bi-123"></i> Your M-Pesa Business Shortcode (e.g., 174379 for sandbox)
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <!-- Consumer Key -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Consumer Key</label>
                                    <div class="input-group">
                                        <input type="password" name="consumer_key" class="form-control" 
                                               value="<?php echo htmlspecialchars($currentConfig['daraja_consumer_key'] ?? ''); ?>"
                                               required>
                                        <button class="btn btn-outline-secondary" type="button" id="toggleConsumerKey">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <i class="bi bi-key"></i> Daraja API Consumer Key
                                    </div>
                                </div>
                                
                                <!-- Consumer Secret -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Consumer Secret</label>
                                    <div class="input-group">
                                        <input type="password" name="consumer_secret" class="form-control" 
                                               value="<?php echo htmlspecialchars($currentConfig['daraja_consumer_secret'] ?? ''); ?>"
                                               required>
                                        <button class="btn btn-outline-secondary" type="button" id="toggleConsumerSecret">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <i class="bi bi-shield-lock"></i> Daraja API Consumer Secret
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <!-- Passkey -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Passkey</label>
                                    <div class="input-group">
                                        <input type="password" name="passkey" class="form-control" 
                                               value="<?php echo htmlspecialchars($currentConfig['daraja_passkey'] ?? ''); ?>"
                                               required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePasskey">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <i class="bi bi-key-fill"></i> Daraja API Passkey
                                    </div>
                                </div>
                                
                                <!-- Callback URL -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Callback URL (Optional)</label>
                                    <input type="url" name="callback_url" class="form-control" 
                                           value="<?php echo htmlspecialchars($currentConfig['daraja_callback_url'] ?? ''); ?>"
                                           placeholder="https://yourdomain.com/api/vpay/daraja-callback.php">
                                    <div class="form-text">
                                        <i class="bi bi-link"></i> Leave blank to auto-detect
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="d-flex justify-content-between mt-4">
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Save Configuration
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="testConfigBtn">
                                        <i class="bi bi-plug"></i> Test Connection
                                    </button>
                                </div>
                                <a href="config.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left"></i> Back to Config
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Configuration Status -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-info-circle"></i> Configuration Status</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6>Environment</h6>
                                        <span class="badge bg-<?php echo ($currentConfig['daraja_environment'] ?? 'sandbox') === 'sandbox' ? 'warning' : 'success'; ?>">
                                            <?php echo strtoupper($currentConfig['daraja_environment'] ?? 'sandbox'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6>Consumer Key</h6>
                                        <span class="badge bg-<?php echo !empty($currentConfig['daraja_consumer_key']) ? 'success' : 'danger'; ?>">
                                            <?php echo !empty($currentConfig['daraja_consumer_key']) ? 'SET' : 'NOT SET'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6>Shortcode</h6>
                                        <span class="badge bg-<?php echo !empty($currentConfig['daraja_shortcode']) ? 'success' : 'danger'; ?>">
                                            <?php echo !empty($currentConfig['daraja_shortcode']) ? 'SET' : 'NOT SET'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6>Last Updated</h6>
                                        <small class="text-muted">
                                            <?php 
                                            $stmt = $pdo->prepare("
                                                SELECT updated_at FROM vpay_config 
                                                WHERE config_key LIKE 'daraja_%' 
                                                ORDER BY updated_at DESC LIMIT 1
                                            ");
                                            $stmt->execute();
                                            $lastUpdate = $stmt->fetchColumn();
                                            echo $lastUpdate ? date('M d, Y H:i', strtotime($lastUpdate)) : 'Never';
                                            ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Test Connection Modal -->
    <div class="modal fade" id="testModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plug"></i> Testing Daraja Connection</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status" id="testSpinner">
                            <span class="visually-hidden">Testing...</span>
                        </div>
                        <p id="testMessage">Testing Daraja API connection...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('[id^="toggle"]').forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.id.replace('toggle', '').toLowerCase();
                const input = document.querySelector(`[name="${targetId}"]`);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        });
        
        // Test configuration
        document.getElementById('testConfigBtn').addEventListener('click', function() {
            const form = document.getElementById('darajaConfigForm');
            const formData = new FormData(form);
            
            // Show modal
            const testModal = new bootstrap.Modal(document.getElementById('testModal'));
            const testSpinner = document.getElementById('testSpinner');
            const testMessage = document.getElementById('testMessage');
            
            testModal.show();
            
            // Send test request
            fetch('daraja.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'test_daraja',
                    consumer_key: formData.get('consumer_key'),
                    consumer_secret: formData.get('consumer_secret'),
                    shortcode: formData.get('shortcode'),
                    passkey: formData.get('passkey'),
                    environment: formData.get('environment')
                })
            })
            .then(response => response.text())
            .then(() => {
                // The page will reload after test
                testMessage.innerHTML = '<div class="alert alert-info">Test completed. Page will reload...</div>';
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            })
            .catch(error => {
                testSpinner.classList.remove('spinner-border');
                testSpinner.classList.add('text-danger');
                testSpinner.innerHTML = '<i class="bi bi-x-circle" style="font-size: 2rem;"></i>';
                testMessage.innerHTML = `<div class="alert alert-danger">Test failed: ${error.message}</div>`;
            });
        });
    </script>
</body>
</html>