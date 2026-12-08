<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
include_once 'inc/navigation.php';
include_once 'inc/sms.php';

global $pdo;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$credits       = getTenantSMSCredits($tenant_id);
$approvedIds   = getTenantApprovedSenderIDs($tenant_id);
$pricing       = getSMSPricing();

// Fetch contact counts
$custCount = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE tenant_id = {$tenant_id} AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL")->fetchColumn();
$suppCount = (int)$pdo->query("SELECT COUNT(*) FROM suppliers WHERE tenant_id = {$tenant_id} AND phone IS NOT NULL AND TRIM(phone) != ''")->fetchColumn();
$staffCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE tenant_id = {$tenant_id} AND phone IS NOT NULL AND TRIM(phone) != '' AND deleted_at IS NULL")->fetchColumn();

// Fetch recent SMS logs
$logStmt = $pdo->prepare("
    SELECT * FROM sms_logs 
    WHERE tenant_id = ? 
    ORDER BY id DESC 
    LIMIT 50
");
$logStmt->execute([$tenant_id]);
$smsLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending/approved sender ID requests
$reqStmt = $pdo->prepare("
    SELECT * FROM sms_sender_ids 
    WHERE tenant_id = ? 
    ORDER BY id DESC
");
$reqStmt->execute([$tenant_id]);
$senderIdRequests = $reqStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-wrapper">
  <div class="content">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
      <div class="page-title">
        <h4 class="fw-bold mb-1"><i class="ti ti-messages me-2 text-primary"></i>Enterprise Bulk SMS Hub</h4>
        <h6 class="text-muted">Engage customers, suppliers, and team members with instant branded bulk SMS communications.</h6>
      </div>
      <div class="page-btn d-flex gap-2">
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestSenderIdModal">
          <i class="ti ti-id me-1"></i>Request Custom Sender ID
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#topupModal">
          <i class="ti ti-wallet me-1"></i>Top Up SMS Credits
        </button>
      </div>
    </div>

    <!-- Top KPI Cards -->
    <div class="row g-3 mb-4">
      <!-- Balance Card -->
      <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted small fw-semibold">Available SMS Balance</span>
                <h3 class="fw-bold text-primary mb-0 mt-1" id="kpiBalance"><?= number_format($credits['balance']) ?> <span class="fs-14 fw-normal text-muted">units</span></h3>
                <span class="badge bg-success-subtle text-success mt-2 font-11">
                  <i class="ti ti-gift me-1"></i>10 Free Trial Units Included
                </span>
              </div>
              <div class="avatar avatar-lg bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center">
                <i class="ti ti-coins fs-24"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Active Sender ID Card -->
      <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted small fw-semibold">Active Sender ID</span>
                <h4 class="fw-bold text-dark mb-0 mt-1">
                  <span class="badge bg-dark text-white px-2 py-1 fs-14 font-monospace">
                    <?= htmlspecialchars($approvedIds[0]['sender_id']) ?>
                  </span>
                </h4>
                <span class="text-muted small d-block mt-2">
                  <?= count($approvedIds) > 1 ? (count($approvedIds) . ' Sender IDs available') : 'Default shared sender ID' ?>
                </span>
              </div>
              <div class="avatar avatar-lg bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center">
                <i class="ti ti-id-badge-2 fs-24"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Total Sent Card -->
      <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <span class="text-muted small fw-semibold">Total SMS Dispatched</span>
                <h3 class="fw-bold text-success mb-0 mt-1"><?= number_format($credits['total_sent']) ?> <span class="fs-14 fw-normal text-muted">delivered</span></h3>
                <span class="text-muted small d-block mt-2">All-time volume</span>
              </div>
              <div class="avatar avatar-lg bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center">
                <i class="ti ti-circle-check fs-24"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Dynamic Telco Rates Card -->
      <div class="col-xl-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100 bg-light">
          <div class="card-body p-3">
            <span class="text-dark small fw-bold d-block mb-1"><i class="ti ti-chart-dots me-1 text-primary"></i>Live Telco Tariffs</span>
            <div class="d-flex flex-column gap-1 small">
              <div class="d-flex justify-content-between">
                <span class="text-muted">Safaricom:</span>
                <strong class="text-dark"><?= number_format($pricing['safaricom']['price'], 2) ?> <?= $pricing['safaricom']['currency'] ?> / SMS</strong>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Airtel:</span>
                <strong class="text-dark"><?= number_format($pricing['airtel']['price'], 2) ?> <?= $pricing['airtel']['currency'] ?> / SMS</strong>
              </div>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Telkom:</span>
                <strong class="text-dark"><?= number_format($pricing['telkom']['price'], 2) ?> <?= $pricing['telkom']['currency'] ?> / SMS</strong>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Section: Compose & History -->
    <div class="row g-4">
      <!-- Compose Card -->
      <div class="col-lg-6">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-transparent border-bottom p-3">
            <h5 class="card-title mb-0 fw-bold"><i class="ti ti-pencil me-2 text-primary"></i>Compose &amp; Dispatch SMS</h5>
          </div>
          <div class="card-body p-4">
            <form id="bulkSmsForm" onsubmit="handleSendBulkSMS(event)">
              <input type="hidden" name="action" value="send_sms">

              <!-- Sender ID Selection -->
              <div class="mb-3">
                <label class="form-label fw-bold">Sender ID / Mask <span class="text-danger">*</span></label>
                <select name="sender_id" id="sender_id" class="form-select" required>
                  <?php foreach ($approvedIds as $s): ?>
                    <option value="<?= htmlspecialchars($s['sender_id']) ?>">
                      <?= htmlspecialchars($s['sender_id']) ?> <?= !empty($s['is_default']) ? '(Default System Shortcode)' : '(Custom Branded)' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted">
                  Want your own business name here? 
                  <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#requestSenderIdModal" class="fw-bold text-primary">Request an 11-char custom Sender ID</a>.
                </small>
              </div>

              <!-- Contact Groups -->
              <div class="mb-3">
                <label class="form-label fw-bold d-block">Quick Target Groups</label>
                <div class="d-flex flex-wrap gap-2">
                  <div class="form-check form-check-inline border rounded p-2 px-3 m-0 bg-white shadow-xs">
                    <input class="form-check-input group-chk" type="checkbox" name="groups[]" value="customers" id="chkCust" onchange="calculateRecipientTotals()">
                    <label class="form-check-label fw-semibold" for="chkCust">
                      <i class="ti ti-users me-1 text-primary"></i>Customers <span class="badge bg-primary-subtle text-primary ms-1"><?= $custCount ?></span>
                    </label>
                  </div>

                  <div class="form-check form-check-inline border rounded p-2 px-3 m-0 bg-white shadow-xs">
                    <input class="form-check-input group-chk" type="checkbox" name="groups[]" value="suppliers" id="chkSupp" onchange="calculateRecipientTotals()">
                    <label class="form-check-label fw-semibold" for="chkSupp">
                      <i class="ti ti-truck me-1 text-info"></i>Suppliers <span class="badge bg-info-subtle text-info ms-1"><?= $suppCount ?></span>
                    </label>
                  </div>

                  <div class="form-check form-check-inline border rounded p-2 px-3 m-0 bg-white shadow-xs">
                    <input class="form-check-input group-chk" type="checkbox" name="groups[]" value="staff" id="chkStaff" onchange="calculateRecipientTotals()">
                    <label class="form-check-label fw-semibold" for="chkStaff">
                      <i class="ti ti-user-shield me-1 text-warning"></i>Staff <span class="badge bg-warning-subtle text-warning ms-1"><?= $staffCount ?></span>
                    </label>
                  </div>
                </div>
              </div>

              <!-- Manual Recipients -->
              <div class="mb-3">
                <label class="form-label fw-bold">Manual Recipient Phone Numbers (Optional)</label>
                <textarea name="recipients" id="manual_recipients" class="form-control" rows="3" placeholder="0712345678, 254799887766, 0733001122&#10;Separate multiple numbers with commas or newlines." oninput="calculateRecipientTotals()"></textarea>
                <small class="text-muted">Accepts 07..., 01..., or 254... formats.</small>
              </div>

              <!-- Message Content -->
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="form-label fw-bold mb-0">Message Content <span class="text-danger">*</span></label>
                  <span class="small text-muted" id="charCounter">0 / 160 characters (1 SMS page)</span>
                </div>
                <textarea name="message" id="sms_message" class="form-control" rows="4" placeholder="Type your SMS message here..." required oninput="handleMessageInput()"></textarea>
              </div>

              <!-- Cost & Summary Box -->
              <div class="p-3 mb-3 rounded bg-light border">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                  <span class="text-muted">Total Target Recipients:</span>
                  <strong class="text-dark" id="summaryRecipients">0 recipients</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center small mb-1">
                  <span class="text-muted">Pages Per Recipient:</span>
                  <strong class="text-dark" id="summaryPages">1 page</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center small border-top pt-2">
                  <span class="fw-bold text-dark">Estimated Units Required:</span>
                  <strong class="fw-bold text-primary fs-15" id="summaryUnits">0 units</strong>
                </div>
              </div>

              <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg" id="sendSmsBtn">
                  <i class="ti ti-send me-1"></i>Send Bulk SMS Now
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Right Column: Outbox Logs & Sender ID Tracking -->
      <div class="col-lg-6">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-transparent border-bottom p-3">
            <ul class="nav nav-tabs card-header-tabs" id="smsTabs" role="tablist">
              <li class="nav-item">
                <button class="nav-link active fw-bold" id="outbox-tab" data-bs-toggle="tab" data-bs-target="#outboxPane" type="button" role="tab">
                  <i class="ti ti-send me-1"></i>Delivery Logs
                </button>
              </li>
              <li class="nav-item">
                <button class="nav-link fw-bold" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requestsPane" type="button" role="tab">
                  <i class="ti ti-id me-1"></i>Sender ID Requests (<?= count($senderIdRequests) ?>)
                </button>
              </li>
            </ul>
          </div>
          <div class="card-body p-0">
            <div class="tab-content" id="smsTabContent">
              <!-- Tab 1: Delivery Logs -->
              <div class="tab-pane fade show active p-3" id="outboxPane" role="tabpanel">
                <div class="table-responsive" style="max-height: 480px;">
                  <table class="table table-hover align-middle mb-0 font-13">
                    <thead class="table-light">
                      <tr>
                        <th>Recipient</th>
                        <th>Sender ID</th>
                        <th>Network</th>
                        <th>Units</th>
                        <th>Status</th>
                        <th>Sent At</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($smsLogs)): ?>
                        <tr>
                          <td colspan="6" class="text-center py-4 text-muted">
                            <i class="ti ti-message-off fs-24 d-block mb-1"></i>No SMS logs found yet. Send your first broadcast!
                          </td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($smsLogs as $log): ?>
                          <tr>
                            <td><strong><?= htmlspecialchars($log['recipient']) ?></strong></td>
                            <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($log['sender_id']) ?></span></td>
                            <td class="text-uppercase small"><?= htmlspecialchars($log['network']) ?></td>
                            <td><?= (int)$log['units_deducted'] ?></td>
                            <td>
                              <?php if ($log['status'] === 'Sent'): ?>
                                <span class="badge bg-success-subtle text-success"><i class="ti ti-check me-1"></i>Sent</span>
                              <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger" title="<?= htmlspecialchars($log['error_message'] ?? '') ?>"><i class="ti ti-x me-1"></i>Failed</span>
                              <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?= date('M d, H:i', strtotime($log['created_at'])) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Tab 2: Sender ID Requests -->
              <div class="tab-pane fade p-3" id="requestsPane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h6 class="fw-bold mb-0">Your Requested Sender IDs</h6>
                  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestSenderIdModal">
                    <i class="ti ti-plus me-1"></i>New Request
                  </button>
                </div>

                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 font-13">
                    <thead class="table-light">
                      <tr>
                        <th>Requested ID</th>
                        <th>Business Name</th>
                        <th>Status</th>
                        <th>Requested On</th>
                        <th>Admin Feedback</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($senderIdRequests)): ?>
                        <tr>
                          <td colspan="5" class="text-center py-4 text-muted">
                            No custom Sender ID requests yet. Currently utilizing default shortcode <strong><?= TEXTSMS_DEFAULT_SHORTCODE ?></strong>.
                          </td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($senderIdRequests as $req): ?>
                          <tr>
                            <td><strong class="font-monospace text-primary fs-14"><?= htmlspecialchars($req['sender_id']) ?></strong></td>
                            <td><?= htmlspecialchars($req['business_name']) ?></td>
                            <td>
                              <?php if ($req['status'] === 'approved'): ?>
                                <span class="badge bg-success"><i class="ti ti-check me-1"></i>Approved</span>
                              <?php elseif ($req['status'] === 'rejected'): ?>
                                <span class="badge bg-danger"><i class="ti ti-x me-1"></i>Rejected</span>
                              <?php else: ?>
                                <span class="badge bg-warning text-dark"><i class="ti ti-clock me-1"></i>Under Telecom Review</span>
                              <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?= date('M d, Y', strtotime($req['requested_at'])) ?></td>
                            <td class="small"><?= !empty($req['admin_notes']) ? htmlspecialchars($req['admin_notes']) : '<span class="text-muted">-</span>' ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================= REQUEST SENDER ID MODAL ================= -->
<div class="modal fade" id="requestSenderIdModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title text-white fw-bold"><i class="ti ti-id me-2"></i>Request Custom Branded Sender ID</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="requestSenderIdForm" enctype="multipart/form-data" onsubmit="handleRequestSenderId(event)">
        <input type="hidden" name="action" value="request_sender_id">
        <div class="modal-body p-4">
          <div class="alert alert-info p-2 small mb-3">
            <i class="ti ti-info-circle me-1"></i> According to Communications Authority of Kenya (CA) regulations, alphanumeric sender IDs must be <strong>maximum 11 characters</strong>. Spaces are allowed and count as a character towards the 11-character limit.
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Requested Sender ID (Max 11 chars) <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="text" name="sender_id" id="req_sender_id" class="form-control form-control-lg text-uppercase font-monospace fw-bold" maxlength="11" placeholder="e.g. VEEN POS" required oninput="validateSenderIdInput(this)">
              <span class="input-group-text font-monospace small" id="senderIdCharCount">0/11</span>
            </div>
            <small class="text-muted">Letters, numbers, and single spaces allowed (space counts as 1 character).</small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Registered Business / Company Name <span class="text-danger">*</span></label>
            <input type="text" name="business_name" class="form-control" placeholder="e.g. Veen Africa Retailers Ltd" required>
          </div>

          <!-- Company Certificate Upload -->
          <div class="mb-3">
            <label class="form-label fw-bold">Company Registration Certificate / CR12 <span class="text-danger">*</span></label>
            <input type="file" name="certificate" id="req_certificate" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
            <small class="text-muted">Upload Certificate of Incorporation, Business Registration, or CR12 (PDF, JPG, PNG - Max 10MB) to verify brand ownership.</small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Sample SMS Message Text <span class="text-danger">*</span></label>
            <textarea name="sample_content" class="form-control" rows="2" placeholder="e.g. Dear customer, your receipt for order #123 is ready. Thank you for shopping with us!" required></textarea>
            <small class="text-muted">Required by telecom operators to verify message category.</small>
          </div>

          <div class="p-3 bg-light rounded border text-muted small">
            <div class="d-flex justify-content-between">
              <span>One-Time Operator Registration Fee:</span>
              <strong class="text-dark"><?= number_format($pricing['sender_id_registration']['price'], 2) ?> <?= $pricing['sender_id_registration']['currency'] ?></strong>
            </div>
            <div class="mt-1">Upon submission, an email alert is sent to our telecoms compliance team with your certificate attached. Operator activation completes within 24-48 business hours.</div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4" id="submitReqBtn">Submit Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= TOP UP CREDITS & PAYMENT MODAL (JUST LIKE SUBSCRIPTION) ================= -->
<div class="modal fade" id="topupModal" tabindex="-1" aria-labelledby="topupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <div>
          <h5 class="modal-title fw-bold text-white mb-0" id="topupModalLabel"><i class="ti ti-wallet me-2"></i>Top Up SMS Credits</h5>
          <small class="text-white-50">Select credit package and payment method</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <!-- Package Selector -->
        <label class="form-label fw-bold text-dark mb-2">1. Select SMS Credit Package</label>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <div class="border rounded p-3 text-center cursor-pointer package-card active" onclick="selectPackage(500, 325, this)">
              <h5 class="fw-bold text-primary mb-1">500 Units</h5>
              <div class="small fw-semibold text-dark">KES 325</div>
              <small class="text-muted font-11">0.65 / SMS</small>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded p-3 text-center cursor-pointer package-card" onclick="selectPackage(1000, 650, this)">
              <h5 class="fw-bold text-primary mb-1">1,000 Units</h5>
              <div class="small fw-semibold text-dark">KES 650</div>
              <small class="text-muted font-11">0.65 / SMS</small>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded p-3 text-center cursor-pointer package-card" onclick="selectPackage(5000, 3250, this)">
              <h5 class="fw-bold text-primary mb-1">5,000 Units</h5>
              <div class="small fw-semibold text-dark">KES 3,250</div>
              <small class="text-muted font-11">0.65 / SMS</small>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded p-3 text-center cursor-pointer package-card" onclick="selectPackage(10000, 6500, this)">
              <h5 class="fw-bold text-primary mb-1">10,000 Units</h5>
              <div class="small fw-semibold text-dark">KES 6,500</div>
              <small class="text-muted font-11">0.65 / SMS</small>
            </div>
          </div>
        </div>

        <!-- Custom Units Input -->
        <div class="mb-4">
          <label class="form-label fw-bold text-dark small mb-1">Or Enter Custom Units</label>
          <div class="input-group">
            <input type="number" id="custom_units" class="form-control" value="500" min="50" step="50" oninput="updateCustomCost(this.value)">
            <span class="input-group-text bg-light text-primary fw-bold" id="customCostText">KES 325.00</span>
          </div>
        </div>

        <!-- Payment Method Selection -->
        <label class="form-label fw-bold text-dark mb-2">2. Select Payment Method</label>
        <div class="d-flex flex-column gap-2 mb-3">
          <!-- Option 1: Card / Paystack -->
          <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative selected-method cursor-pointer" id="methodCardLabel" style="background: #f0f7ff; border-color: #0d6efd !important;">
            <input type="radio" name="topup_payment_method" value="card" class="form-check-input mt-1 pay-radio" checked onchange="handlePaymentMethodChange('card')">
            <div class="flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark fs-14"><i class="ti ti-credit-card me-1 text-primary"></i>Debit / Credit Card</span>
                <span class="badge bg-success bg-opacity-10 text-success fs-11 fw-semibold">Instant</span>
              </div>
              <p class="text-muted fs-12 mb-0">Pay securely with Visa, Mastercard, or Verve via Paystack</p>
            </div>
          </label>

          <!-- Option 2: M-Pesa Express (STK Push) -->
          <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative cursor-pointer" id="methodMpesaLabel" onchange="handlePaymentMethodChange('mpesa')">
            <input type="radio" name="topup_payment_method" value="mpesa" class="form-check-input mt-1 pay-radio">
            <div class="flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark fs-14"><i class="ti ti-device-mobile me-1 text-success"></i>M-Pesa Express (STK Push)</span>
                <span class="badge bg-success bg-opacity-10 text-success fs-11 fw-semibold">Instant</span>
              </div>
              <p class="text-muted fs-12 mb-0">Direct prompt to your phone — enter PIN to complete</p>

              <!-- M-Pesa Phone Field -->
              <div id="smsMpesaPhoneContainer" class="mt-2" style="display: none;">
                <label class="form-label fs-12 fw-semibold text-dark mb-1">M-Pesa Phone Number</label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-light text-muted fw-bold">+254</span>
                  <input type="tel" id="smsMpesaPhone" class="form-control" placeholder="712345678" maxlength="12">
                </div>
                <small class="text-muted fs-11">Enter 9 digits without leading 0 (e.g. 712345678)</small>
              </div>
            </div>
          </label>

          <!-- Option 3: Bank Transfer -->
          <label class="pay-method-option p-3 rounded-3 border d-flex align-items-start gap-3 position-relative cursor-pointer" id="methodBankLabel" onchange="handlePaymentMethodChange('bank')">
            <input type="radio" name="topup_payment_method" value="bank" class="form-check-input mt-1 pay-radio">
            <div class="flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark fs-14"><i class="ti ti-building-bank me-1 text-secondary"></i>Bank Transfer / EFT</span>
                <span class="badge bg-secondary bg-opacity-10 text-secondary fs-11 fw-semibold">Manual</span>
              </div>
              <p class="text-muted fs-12 mb-0">Direct bank deposit or EFT transfer</p>
              <div id="smsBankDetailsContainer" class="mt-2 p-2 bg-light rounded text-muted fs-12" style="display: none;">
                <div><strong>Bank:</strong> Equity Bank Kenya</div>
                <div><strong>Account Name:</strong> Veen Africa Technologies Ltd</div>
                <div><strong>Account Number:</strong> 0123456789012</div>
                <div class="mt-2">
                  <label class="form-label fs-11 fw-semibold mb-1">Bank Payment Reference / Slip ID</label>
                  <input type="text" id="smsBankPaymentRef" class="form-control form-control-sm" placeholder="e.g. TXN987654321">
                </div>
              </div>
            </div>
          </label>
        </div>

        <div id="topupAlertBox" class="alert alert-danger p-2 small d-none mb-3"></div>

        <!-- Submit Button -->
        <button type="button" id="proceedTopupBtn" onclick="handleExecuteTopup()" class="btn btn-primary btn-lg w-100 py-3 d-flex justify-content-center align-items-center gap-2" style="border-radius: 12px; font-weight: 700;">
          <span class="spinner-border spinner-border-sm d-none" id="topupSpinner" role="status"></span>
          <span id="topupBtnText">Pay KES 325.00 &amp; Add Credits</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const custTotalCount = <?= $custCount ?>;
const suppTotalCount = <?= $suppCount ?>;
const staffTotalCount = <?= $staffCount ?>;
const safaricomRate = <?= (float)$pricing['safaricom']['price'] ?>;

let currentTopupUnits = 500;
let currentTopupAmount = 325.00;

function validateSenderIdInput(input) {
    // Allow letters, digits, and spaces. Space counts towards 11 character limit.
    let val = input.value.replace(/[^a-zA-Z0-9 ]/g, '').toUpperCase();
    val = val.replace(/\s+/g, ' '); // collapse consecutive spaces
    if (val.length > 11) {
        val = val.substring(0, 11);
    }
    input.value = val;
    document.getElementById('senderIdCharCount').innerText = `${val.length}/11`;
}

function handleMessageInput() {
    const text = document.getElementById('sms_message').value;
    const len = text.length;
    let pages = 1;
    if (len > 160) {
        pages = Math.ceil(len / 153);
    }
    document.getElementById('charCounter').innerText = `${len} characters (${pages} SMS page${pages > 1 ? 's' : ''})`;
    document.getElementById('summaryPages').innerText = `${pages} page${pages > 1 ? 's' : ''}`;
    calculateRecipientTotals();
}

function calculateRecipientTotals() {
    let count = 0;
    if (document.getElementById('chkCust').checked) count += custTotalCount;
    if (document.getElementById('chkSupp').checked) count += suppTotalCount;
    if (document.getElementById('chkStaff').checked) count += staffTotalCount;

    const manual = document.getElementById('manual_recipients').value.trim();
    if (manual) {
        const split = manual.split(/[\r\n,]+/).filter(x => x.trim().length >= 9);
        count += split.length;
    }

    const text = document.getElementById('sms_message').value;
    let pages = 1;
    if (text.length > 160) {
        pages = Math.ceil(text.length / 153);
    }

    const totalUnits = count * pages;
    document.getElementById('summaryRecipients').innerText = `${count} recipient${count === 1 ? '' : 's'}`;
    document.getElementById('summaryUnits').innerText = `${totalUnits} unit${totalUnits === 1 ? '' : 's'}`;
}

function handleSendBulkSMS(e) {
    e.preventDefault();
    const btn = document.getElementById('sendSmsBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Broadcasting SMS...';

    const form = document.getElementById('bulkSmsForm');
    const formData = new FormData(form);

    fetch('api/sms/handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-send me-1"></i>Send Bulk SMS Now';
        if (data.success) {
            if (typeof showToast === 'function') {
                showToast(data.message, 'success');
            } else {
                alert(data.message);
            }
            if (data.remaining_balance !== undefined) {
                document.getElementById('kpiBalance').innerHTML = `${data.remaining_balance} <span class="fs-14 fw-normal text-muted">units</span>`;
            }
            form.reset();
            handleMessageInput();
            setTimeout(() => window.location.reload(), 1500);
        } else {
            alert(data.message || 'SMS dispatch failed');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-send me-1"></i>Send Bulk SMS Now';
        alert('Communication error: ' + err);
    });
}

function handleRequestSenderId(e) {
    e.preventDefault();
    const btn = document.getElementById('submitReqBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Uploading &amp; Submitting...';

    const form = document.getElementById('requestSenderIdForm');
    const formData = new FormData(form);

    fetch('api/sms/handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = 'Submit Request';
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('requestSenderIdModal')).hide();
            form.reset();
            alert(data.message);
            window.location.reload();
        } else {
            alert(data.message || 'Error submitting request');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = 'Submit Request';
        alert('Request failed: ' + err);
    });
}

function selectPackage(units, cost, element) {
    document.querySelectorAll('.package-card').forEach(c => c.classList.remove('active', 'border-primary', 'bg-light'));
    element.classList.add('active', 'border-primary', 'bg-light');
    document.getElementById('custom_units').value = units;
    currentTopupUnits = units;
    currentTopupAmount = cost;
    document.getElementById('customCostText').innerText = `KES ${cost.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}`;
    updateTopupButtonText();
}

function updateCustomCost(units) {
    let u = parseInt(units) || 0;
    let c = u * safaricomRate;
    currentTopupUnits = u;
    currentTopupAmount = c;
    document.getElementById('customCostText').innerText = `KES ${c.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}`;
    updateTopupButtonText();
}

function updateTopupButtonText() {
    const btnText = document.getElementById('topupBtnText');
    if (btnText) {
        btnText.innerText = `Pay KES ${currentTopupAmount.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})} & Add Credits`;
    }
}

function handlePaymentMethodChange(method) {
    document.querySelectorAll('.pay-method-option').forEach(l => {
        l.style.background = '#fff';
        l.style.borderColor = '#dee2e6';
    });
    
    if (method === 'card') {
        document.getElementById('methodCardLabel').style.background = '#f0f7ff';
        document.getElementById('methodCardLabel').style.borderColor = '#0d6efd';
    } else if (method === 'mpesa') {
        document.getElementById('methodMpesaLabel').style.background = '#f0fdf4';
        document.getElementById('methodMpesaLabel').style.borderColor = '#16a34a';
    } else if (method === 'bank') {
        document.getElementById('methodBankLabel').style.background = '#f8fafc';
        document.getElementById('methodBankLabel').style.borderColor = '#64748b';
    }

    document.getElementById('smsMpesaPhoneContainer').style.display = (method === 'mpesa') ? 'block' : 'none';
    document.getElementById('smsBankDetailsContainer').style.display = (method === 'bank') ? 'block' : 'none';
}

function ensurePaystackScript(callback) {
    if (typeof PaystackPop !== 'undefined') {
        callback();
        return;
    }
    const script = document.createElement('script');
    script.src = 'https://js.paystack.co/v1/inline.js';
    script.onload = () => callback();
    script.onerror = () => alert('Unable to load Paystack payment library. Please check your internet connection.');
    document.head.appendChild(script);
}

function handleExecuteTopup() {
    const method = document.querySelector('input[name="topup_payment_method"]:checked').value;
    const alertBox = document.getElementById('topupAlertBox');
    alertBox.classList.add('d-none');
    alertBox.textContent = '';

    const btn = document.getElementById('proceedTopupBtn');
    const spinner = document.getElementById('topupSpinner');
    const btnText = document.getElementById('topupBtnText');

    let phoneParam = '';
    if (method === 'mpesa') {
        const rawPhone = document.getElementById('smsMpesaPhone').value.trim().replace(/\D/g, '');
        if (!rawPhone || rawPhone.length < 9) {
            alertBox.textContent = 'Please enter a valid Safaricom phone number (e.g. 712345678)';
            alertBox.classList.remove('d-none');
            return;
        }
        phoneParam = rawPhone.startsWith('254') ? rawPhone : ('254' + rawPhone.replace(/^0/, ''));
    }

    if (method === 'bank') {
        phoneParam = document.getElementById('smsBankPaymentRef').value.trim();
        if (!phoneParam) {
            alertBox.textContent = 'Please enter your bank transfer reference or deposit slip number';
            alertBox.classList.remove('d-none');
            return;
        }
    }

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnText.textContent = (method === 'mpesa') ? 'Sending STK Push...' : 'Initiating Payment...';

    const fd = new FormData();
    fd.append('action', 'initiate_sms_payment');
    fd.append('units', currentTopupUnits);
    fd.append('amount', currentTopupAmount);
    fd.append('payment_method', method);

    fetch('api/sms/handler.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            btn.disabled = false;
            spinner.classList.add('d-none');
            updateTopupButtonText();
            alertBox.textContent = data.error || 'Failed to initiate payment';
            alertBox.classList.remove('d-none');
            return;
        }

        const paymentRef = data.payment_reference;

        if (method === 'mpesa') {
            btnText.textContent = 'Awaiting PIN Verification...';
            if (typeof showToast === 'function') {
                showToast(`STK Push prompt sent to +${phoneParam}. Enter PIN on your phone to complete!`, 'info');
            } else {
                alert(`STK Push prompt sent to +${phoneParam}. Enter PIN on your phone to complete!`);
            }
            setTimeout(() => {
                verifyTopupPayment(paymentRef, method, phoneParam, btn, spinner, btnText);
            }, 2500);
            return;
        }

        if (method === 'bank') {
            btnText.textContent = 'Recording Transfer...';
            verifyTopupPayment(paymentRef, method, phoneParam, btn, spinner, btnText);
            return;
        }

        // Card (Paystack)
        ensurePaystackScript(() => {
            const topupModalInst = bootstrap.Modal.getInstance(document.getElementById('topupModal'));
            if (topupModalInst) topupModalInst.hide();

            try {
                const handler = PaystackPop.setup({
                    key: data.paystack_public_key,
                    email: data.email,
                    amount: Math.round(Number(data.amount) * 100),
                    currency: 'KES',
                    ref: paymentRef,
                    callback: function(response) {
                        if (typeof showToast === 'function') {
                            showToast('Payment received by Paystack! Verifying transaction...', 'info');
                        }
                        verifyTopupPayment(response.reference, 'card', '', btn, spinner, btnText);
                    },
                    onClose: function() {
                        btn.disabled = false;
                        spinner.classList.add('d-none');
                        updateTopupButtonText();
                        if (topupModalInst) topupModalInst.show();
                    }
                });
                handler.openIframe();
            } catch (err) {
                btn.disabled = false;
                spinner.classList.add('d-none');
                updateTopupButtonText();
                alertBox.textContent = 'Paystack launch error: ' + err.message;
                alertBox.classList.remove('d-none');
                if (topupModalInst) topupModalInst.show();
            }
        });
    })
    .catch(err => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        updateTopupButtonText();
        alertBox.textContent = 'Connection error initiating payment: ' + err;
        alertBox.classList.remove('d-none');
    });
}

function verifyTopupPayment(reference, method, phoneOrRef, btn, spinner, btnText) {
    const vfd = new FormData();
    vfd.append('action', 'verify_sms_payment');
    vfd.append('reference', reference);
    vfd.append('payment_method', method);
    vfd.append('phone_number', phoneOrRef);

    fetch('api/sms/handler.php', { method: 'POST', body: vfd })
    .then(r => r.json())
    .then(vdata => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        updateTopupButtonText();

        if (vdata.success) {
            const topupModalInst = bootstrap.Modal.getInstance(document.getElementById('topupModal'));
            if (topupModalInst) topupModalInst.hide();

            let msg = vdata.message || `Successfully added ${vdata.units_added} SMS credits!`;
            if (typeof showToast === 'function') {
                showToast(msg, 'success');
            } else {
                alert(msg);
            }
            if (vdata.new_balance !== undefined) {
                document.getElementById('kpiBalance').innerHTML = `${vdata.new_balance} <span class="fs-14 fw-normal text-muted">units</span>`;
            }
            setTimeout(() => window.location.reload(), 1500);
        } else {
            const alertBox = document.getElementById('topupAlertBox');
            alertBox.textContent = vdata.error || 'Payment verification failed.';
            alertBox.classList.remove('d-none');
        }
    })
    .catch(err => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        updateTopupButtonText();
        alert('Verification error: ' + err);
    });
}
</script>

<style>
.cursor-pointer { cursor: pointer; }
.package-card.active { border-color: #0d6efd !important; background-color: #f0f7ff; }
.shadow-xs { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
</style>

<?php include_once 'inc/footer.php'; ?>
