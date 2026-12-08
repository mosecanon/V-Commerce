<?php
require_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_mpesa_setup');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenantId = (int)($_SESSION['tenant_id'] ?? 0);
if ($tenantId <= 0) {
    header('Location: signin.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('edit_mpesa_setup');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_mpesa_config') {
        // Prepare data for database
        $data = [
            ':consumer_key' => $_POST['consumer_key'] ?? '',
            ':consumer_secret' => $_POST['consumer_secret'] ?? '',
            ':shortcode' => $_POST['shortcode'] ?? '',
            ':passkey' => $_POST['passkey'] ?? '',
            ':environment' => $_POST['environment'] ?? 'sandbox',
            ':callback_url' => $_POST['callback_url'] ?? '',
            ':mpesa_enabled' => isset($_POST['mpesa_enabled']) ? 1 : 0,
            ':payment_type' => $_POST['payment_type'] ?? 'paybill',
            ':till_number' => $_POST['till_number'] ?? '',
            ':tenant_id' => $tenantId
        ];
        
        // Update tenant config
        $sql = "UPDATE tenants SET 
                mpesa_consumer_key = :consumer_key,
                mpesa_consumer_secret = :consumer_secret,
                mpesa_shortcode = :shortcode,
                mpesa_passkey = :passkey,
                mpesa_environment = :environment,
                mpesa_callback_url = :callback_url,
                mpesa_enabled = :mpesa_enabled,
                mpesa_payment_type = :payment_type,
                mpesa_till_number = :till_number
                WHERE id = :tenant_id";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($data);
            
            $_SESSION['success'] = 'M-Pesa configuration saved successfully.';
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error saving configuration: ' . $e->getMessage();
        }
        
        header('Location: mpesa-setup.php');
        exit;
        
    } elseif ($action === 'test_mpesa') {
        // Test M-Pesa credentials
        require_once 'inc/MpesaService.php';
        
        try {
            $mpesa = new MpesaService($tenantId);
            $testResult = $mpesa->testCredentials();
            
            if ($testResult['success']) {
                // Mark as tested
                $pdo->prepare("UPDATE tenants SET mpesa_tested = 1 WHERE id = ?")
                    ->execute([$tenantId]);
                
                $_SESSION['success'] = 'M-Pesa credentials test successful!';
            } else {
                $_SESSION['error'] = 'Test failed: ' . $testResult['error'];
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Test failed: ' . $e->getMessage();
        }
        
        header('Location: mpesa-setup.php');
        exit;
    }
}

// Get current config
$stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
$stmt->execute([$tenantId]);
$tenant = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .password-toggle {
            cursor: pointer;
        }
        .payment-type-option {
            cursor: pointer;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        .payment-type-option:hover {
            border-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .payment-type-option.active {
            border-color: #0d6efd;
            background-color: #e7f1ff;
        }
        .payment-type-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #6c757d;
        }
        .payment-type-option.active .payment-type-icon {
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2><i class="bi bi-phone"></i> M-Pesa API Configuration</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card mt-3">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Configure M-Pesa Daraja API</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="mpesaForm">
                    <input type="hidden" name="action" value="save_mpesa_config">
                    
                    <!-- Payment Type Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Select Payment Type</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="payment-type-option <?php echo ($tenant['mpesa_payment_type'] ?? 'paybill') === 'paybill' ? 'active' : ''; ?>" 
                                     data-payment-type="paybill">
                                    <div class="text-center">
                                        <div class="payment-type-icon">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <h5>PayBill</h5>
                                        <p class="text-muted small">Customers pay to your business account</p>
                                        <ul class="text-start small">
                                            <li>Use for business payments</li>
                                            <li>Customers enter Business Number</li>
                                            <li>Account number field appears</li>
                                            <li>Better for invoicing</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="payment-type-option <?php echo ($tenant['mpesa_payment_type'] ?? '') === 'buygoods' ? 'active' : ''; ?>" 
                                     data-payment-type="buygoods">
                                    <div class="text-center">
                                        <div class="payment-type-icon">
                                            <i class="bi bi-shop"></i>
                                        </div>
                                        <h5>Buy Goods (Till)</h5>
                                        <p class="text-muted small">Customers pay to your Till number</p>
                                        <ul class="text-start small">
                                            <li>Use for retail/e-commerce</li>
                                            <li>Customers enter Till Number</li>
                                            <li>No account number field</li>
                                            <li>Faster checkout</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="payment_type" id="paymentType" 
                               value="<?php echo htmlspecialchars($tenant['mpesa_payment_type'] ?? 'paybill'); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Consumer Key</label>
                            <div class="input-group">
                                <input type="password" name="consumer_key" class="form-control" 
                                       value="<?php echo htmlspecialchars($tenant['mpesa_consumer_key'] ?? ''); ?>" required>
                                <button type="button" class="btn btn-outline-secondary password-toggle">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Consumer Secret</label>
                            <div class="input-group">
                                <input type="password" name="consumer_secret" class="form-control" 
                                       value="<?php echo htmlspecialchars($tenant['mpesa_consumer_secret'] ?? ''); ?>" required>
                                <button type="button" class="btn btn-outline-secondary password-toggle">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PayBill Fields (initially shown) -->
                    <div id="paybillFields" class="<?php echo ($tenant['mpesa_payment_type'] ?? 'paybill') === 'buygoods' ? 'd-none' : ''; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-building"></i> PayBill Number
                                    <span class="text-muted small">(Your business number)</span>
                                </label>
                                <input type="text" name="shortcode" class="form-control paybill-field" 
                                       value="<?php echo htmlspecialchars($tenant['mpesa_shortcode'] ?? ''); ?>"
                                       placeholder="e.g., 123456">
                                <div class="form-text">This is your business PayBill number</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Passkey</label>
                                <div class="input-group">
                                    <input type="password" name="passkey" class="form-control paybill-field" 
                                           value="<?php echo htmlspecialchars($tenant['mpesa_passkey'] ?? ''); ?>" required>
                                    <button type="button" class="btn btn-outline-secondary password-toggle">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Buy Goods (Till) Fields (initially hidden) -->
                    <div id="buygoodsFields" class="<?php echo ($tenant['mpesa_payment_type'] ?? 'paybill') === 'buygoods' ? '' : 'd-none'; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-shop"></i> Till Number
                                    <span class="text-muted small">(Your merchant Till number)</span>
                                </label>
                                <input type="text" name="till_number" class="form-control buygoods-field" 
                                       value="<?php echo htmlspecialchars($tenant['mpesa_till_number'] ?? ''); ?>"
                                       placeholder="e.g., 1234567">
                                <div class="form-text">This is your merchant Till number</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Shortcode (PartyA)</label>
                                <div class="input-group">
                                    <input type="text" name="shortcode" class="form-control buygoods-field" 
                                           value="<?php echo htmlspecialchars($tenant['mpesa_shortcode'] ?? ''); ?>"
                                           placeholder="e.g., 4111111">
                                    <button type="button" class="btn btn-outline-secondary" onclick="showShortcodeHelp()">
                                        <i class="bi bi-question-circle"></i>
                                    </button>
                                </div>
                                <div class="form-text">This is different from your Till number</div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Passkey</label>
                                <div class="input-group">
                                    <input type="password" name="passkey" class="form-control buygoods-field" 
                                           value="<?php echo htmlspecialchars($tenant['mpesa_passkey'] ?? ''); ?>" required>
                                    <button type="button" class="btn btn-outline-secondary password-toggle">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Environment</label>
                            <select name="environment" class="form-select" required>
                                <option value="sandbox" <?php echo ($tenant['mpesa_environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : ''; ?>>Sandbox (Testing)</option>
                                <option value="production" <?php echo ($tenant['mpesa_environment'] ?? '') === 'production' ? 'selected' : ''; ?>>Production (Live)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Callback URL (Optional)</label>
                            <input type="url" name="callback_url" class="form-control" 
                                   value="<?php echo htmlspecialchars($tenant['mpesa_callback_url'] ?? ''); ?>"
                                   placeholder="https://yourdomain.com/api/mpesa-callback.php">
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check form-switch">
                        <input type="checkbox" name="mpesa_enabled" class="form-check-input" 
                               id="mpesaEnabled" value="1" <?php echo ($tenant['mpesa_enabled'] ?? 0) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="mpesaEnabled">Enable M-Pesa Payments</label>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <?php if (hasPermission('edit_mpesa_setup')): ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Save Configuration
                        </button>
                        <button type="submit" name="action" value="test_mpesa" class="btn btn-outline-primary">
                            <i class="bi bi-plug"></i> Test Connection
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled>
                            <i class="bi bi-lock"></i> Read Only (No Edit Permission)
                        </button>
                        <?php endif; ?>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Help Modal -->
        <div class="modal fade" id="shortcodeHelpModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Understanding Shortcode for Buy Goods</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>For Buy Goods (Till Number) payments:</strong></p>
                        <ul>
                            <li><strong>Till Number:</strong> The number your customers see and enter (e.g., 1234567)</li>
                            <li><strong>Shortcode (PartyA):</strong> A different number used internally by Safaricom API</li>
                            <li>Both numbers are provided by Safaricom when you register for Buy Goods</li>
                            <li>You can find both in your Daraja API dashboard under "API Credentials"</li>
                        </ul>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Tip:</strong> If you only have one number, use it for both fields.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">Testing Instructions</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li>Register for <a href="https://developer.safaricom.co.ke/" target="_blank">Safaricom Daraja API</a></li>
                    <li>Create an app and get Consumer Key/Secret</li>
                    <li><strong>For PayBill:</strong> Get your PayBill number and passkey</li>
                    <li><strong>For Buy Goods:</strong> Get your Till number AND Shortcode (PartyA)</li>
                    <li>For testing, use Sandbox environment with test credentials</li>
                    <li>For production, use your live credentials</li>
                    <li>Test with small amounts first (KES 1-10)</li>
                    <li>Contact Veen Africa support if you need help with setup</li>
                </ol>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">Current Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6>Payment Type</h6>
                                <span class="badge bg-info">
                                    <?php 
                                    $type = $tenant['mpesa_payment_type'] ?? 'paybill';
                                    echo $type === 'paybill' ? 'PayBill' : 'Buy Goods (Till)';
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6>M-Pesa Enabled</h6>
                                <span class="badge bg-<?php echo ($tenant['mpesa_enabled'] ?? 0) ? 'success' : 'danger'; ?>">
                                    <?php echo ($tenant['mpesa_enabled'] ?? 0) ? 'YES' : 'NO'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6>Tested</h6>
                                <span class="badge bg-<?php echo ($tenant['mpesa_tested'] ?? 0) ? 'success' : 'warning'; ?>">
                                    <?php echo ($tenant['mpesa_tested'] ?? 0) ? 'YES' : 'NO'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6>Environment</h6>
                                <span class="badge bg-<?php echo ($tenant['mpesa_environment'] ?? 'sandbox') === 'production' ? 'success' : 'warning'; ?>">
                                    <?php echo strtoupper($tenant['mpesa_environment'] ?? 'sandbox'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6>
                                    <?php echo ($tenant['mpesa_payment_type'] ?? 'paybill') === 'paybill' ? 'PayBill Number' : 'Till Number'; ?>
                                </h6>
                                <code class="fs-5">
                                    <?php 
                                    if (($tenant['mpesa_payment_type'] ?? 'paybill') === 'buygoods' && !empty($tenant['mpesa_till_number'])) {
                                        echo htmlspecialchars($tenant['mpesa_till_number']);
                                    } else {
                                        echo htmlspecialchars($tenant['mpesa_shortcode'] ?? 'Not Set');
                                    }
                                    ?>
                                </code>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <?php if (($tenant['mpesa_payment_type'] ?? 'paybill') === 'buygoods'): ?>
                            <div class="card">
                                <div class="card-body text-center">
                                    <h6>Shortcode (PartyA)</h6>
                                    <code class="fs-5"><?php echo htmlspecialchars($tenant['mpesa_shortcode'] ?? 'Not Set'); ?></code>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment type selection
        document.querySelectorAll('.payment-type-option').forEach(option => {
            option.addEventListener('click', function() {
                // Remove active class from all options
                document.querySelectorAll('.payment-type-option').forEach(opt => {
                    opt.classList.remove('active');
                });
                
                // Add active class to clicked option
                this.classList.add('active');
                
                // Update hidden input
                const paymentType = this.dataset.paymentType;
                document.getElementById('paymentType').value = paymentType;
                
                // Show/hide appropriate fields
                if (paymentType === 'paybill') {
                    document.getElementById('paybillFields').classList.remove('d-none');
                    document.getElementById('buygoodsFields').classList.add('d-none');
                    
                    // Make PayBill fields required
                    document.querySelectorAll('.paybill-field').forEach(field => {
                        if (field.name === 'shortcode' || field.name === 'passkey') {
                            field.required = true;
                        }
                    });
                    
                    // Make Buy Goods fields optional
                    document.querySelectorAll('.buygoods-field').forEach(field => {
                        field.required = false;
                    });
                } else {
                    document.getElementById('paybillFields').classList.add('d-none');
                    document.getElementById('buygoodsFields').classList.remove('d-none');
                    
                    // Make Buy Goods fields required
                    document.querySelectorAll('.buygoods-field').forEach(field => {
                        if (field.name === 'till_number' || field.name === 'shortcode' || field.name === 'passkey') {
                            field.required = true;
                        }
                    });
                    
                    // Make PayBill fields optional
                    document.querySelectorAll('.paybill-field').forEach(field => {
                        field.required = false;
                    });
                }
            });
        });
        
        // Password toggle functionality
        document.querySelectorAll('.password-toggle').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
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
        
        // Show shortcode help modal
        window.showShortcodeHelp = function() {
            const modal = new bootstrap.Modal(document.getElementById('shortcodeHelpModal'));
            modal.show();
        };
        
        // Form validation
        document.getElementById('mpesaForm').addEventListener('submit', function(e) {
            const paymentType = document.getElementById('paymentType').value;
            let requiredFields = [];
            
            if (paymentType === 'paybill') {
                requiredFields = this.querySelectorAll('.paybill-field[required]');
            } else {
                requiredFields = this.querySelectorAll('.buygoods-field[required]');
            }
            
            // Add always-required fields
            const alwaysRequired = this.querySelectorAll('input[name="consumer_key"], input[name="consumer_secret"], select[name="environment"]');
            alwaysRequired.forEach(field => requiredFields.push(field));
            
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields for the selected payment type.');
            }
        });
        
        // Initialize required fields based on current payment type
        document.addEventListener('DOMContentLoaded', function() {
            const paymentType = document.getElementById('paymentType').value;
            if (paymentType === 'paybill') {
                document.querySelectorAll('.paybill-field').forEach(field => {
                    if (field.name === 'shortcode' || field.name === 'passkey') {
                        field.required = true;
                    }
                });
            } else {
                document.querySelectorAll('.buygoods-field').forEach(field => {
                    if (field.name === 'till_number' || field.name === 'shortcode' || field.name === 'passkey') {
                        field.required = true;
                    }
                });
            }
        });
    </script>
<?php include_once __DIR__ . '/inc/brand-footer.php'; ?>
</body>
</html>
