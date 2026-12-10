<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_email_box');
include_once 'inc/navigation.php';
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);
$commCheck = EntitlementService::canUseCommunication($tenant_id, true);

// Get current account status for this user
$accStmt = $pdo->prepare("SELECT email_address, account_type, sender_name, is_active FROM email_settings WHERE tenant_id = ? AND user_id = ? ORDER BY is_default DESC, id DESC LIMIT 1");
$accStmt->execute([$tenant_id, $user_id]);
$connectedAccount = $accStmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- Load CKEditor 5 for advanced email composition -->
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>

<style>
/* Modern Webmail Styles */
.email-app-wrapper {
    background: #f8fafc;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    min-height: calc(100vh - 210px);
    display: flex;
}
.email-sidebar {
    width: 260px;
    background: #ffffff;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}
.email-content-pane {
    flex-grow: 1;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: relative;
}
.email-pane-view {
    height: 100%;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
    overflow: hidden;
    width: 100%;
}
.email-pane-view.d-none {
    display: none !important;
}
.email-folder-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 18px;
    color: #475569;
    font-weight: 500;
    font-size: 14px;
    border-radius: 10px;
    margin: 3px 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}
.email-folder-item:hover {
    background: #f1f5f9;
    color: #1e293b;
}
.email-folder-item.active {
    background: #eff6ff;
    color: #2563eb;
    font-weight: 600;
}
.email-folder-item i {
    font-size: 18px;
    margin-right: 10px;
}
.email-row-item {
    display: flex;
    align-items: center;
    padding: 12px 18px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.15s ease;
    position: relative;
}
.email-row-item:hover {
    background: #f8fafc;
    box-shadow: inset 3px 0 0 #2563eb;
}
.email-row-item.unread {
    background: #ffffff;
    font-weight: 700;
}
.email-row-item.unread .email-subject {
    color: #0f172a;
    font-weight: 700;
}
.email-row-item.unread .email-from {
    color: #0f172a;
    font-weight: 700;
}
.email-star-btn {
    color: #cbd5e1;
    cursor: pointer;
    font-size: 18px;
    transition: color 0.15s;
    background: none;
    border: none;
    padding: 2px 6px;
}
.email-star-btn:hover {
    color: #f59e0b;
}
.email-star-btn.starred {
    color: #f59e0b;
}
.sender-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    color: #fff;
    flex-shrink: 0;
}
.ck-editor__editable {
    min-height: 240px !important;
    max-height: 400px !important;
    font-size: 14px;
}
/* CKEditor 5 Balloon, Link Popup & Dropdowns inside Bootstrap Modals Fix */
:root {
    --ck-z-default: 100000 !important;
    --ck-z-modal: 100005 !important;
}
.ck-body-wrapper,
.ck.ck-body-wrapper {
    position: relative !important;
    z-index: 100005 !important;
}
.ck.ck-balloon-panel,
.ck-balloon-panel,
.ck.ck-balloon-panel[class*="ck-balloon-panel_visible"] {
    z-index: 100005 !important;
    position: absolute !important;
    pointer-events: auto !important;
}
.ck.ck-balloon-panel .ck-balloon-rotator__content,
.ck.ck-balloon-panel .ck-link-form,
.ck.ck-balloon-panel .ck-input,
.ck.ck-balloon-panel .ck-button {
    pointer-events: auto !important;
    z-index: 100006 !important;
}
.ck.ck-balloon-panel input.ck-input-text {
    z-index: 100007 !important;
    background: #ffffff !important;
    color: #1e293b !important;
}
/* Compose Modal Styles */
.compose-chip-tag {
    background: #e2e8f0;
    border-radius: 14px;
    padding: 2px 10px;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin: 2px;
}
.compose-chip-tag .remove-chip {
    cursor: pointer;
    color: #64748b;
}
.compose-chip-tag .remove-chip:hover {
    color: #ef4444;
}
.attachment-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 12px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
}
#detailBody img {
    max-width: 100% !important;
    height: auto !important;
}
#detailBody table {
    max-width: 100% !important;
}
#detailBody {
    overflow-x: auto;
    word-break: break-word;
    font-size: 14px;
    line-height: 1.6;
}
.ti-spin {
    display: inline-block;
    animation: spinAnimation 1s linear infinite;
}
@keyframes spinAnimation {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@media (max-width: 768px) {
    .email-app-wrapper {
        flex-direction: column;
    }
    .email-sidebar {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #e2e8f0;
    }
}
</style>

<div class="page-wrapper">
  <div class="content">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <div class="page-title">
        <h4 class="fw-bold mb-1"><i class="ti ti-mail me-2 text-primary"></i>Email Box</h4>
        <h6>Modern business correspondence, Gmail connection &amp; webmail client</h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <span class="fs-12 text-muted me-1 d-none d-sm-inline" id="lastSyncedTimeBadge">
          <i class="ti ti-clock me-1 text-primary"></i><span id="lastSyncedTimeText">Syncing...</span>
        </span>
        <div class="btn-group">
          <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center" onclick="syncMailbox(this, false, false)" title="Sync / Fetch incoming emails">
            <i class="ti ti-refresh me-1" id="syncSpinner"></i> <span>Sync Mail</span>
          </button>
          <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" title="More sync options">
            <span class="visually-hidden">Toggle Dropdown</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><a class="dropdown-item fs-13" href="javascript:void(0)" onclick="syncMailbox(null, false, false)"><i class="ti ti-refresh me-2 text-primary"></i>Check Recent Incoming</a></li>
            <li><a class="dropdown-item fs-13" href="javascript:void(0)" onclick="syncMailbox(null, false, true)"><i class="ti ti-cloud-download me-2 text-success"></i>Sync All Emails (Full Sync)</a></li>
          </ul>
        </div>
        <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#emailSettingsModal">
          <i class="ti ti-settings me-1"></i> <span>Settings</span>
        </button>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center shadow-sm" onclick="openComposer()">
          <i class="ti ti-pencil me-1"></i> <span>Compose Email</span>
        </button>
      </div>
    </div>

    <!-- Communication Entitlement Trial Alert -->
    <?php if (!$commCheck['allowed']): ?>
    <div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm border-0" style="border-radius: 12px; border-left: 5px solid #f59e0b !important; background: #fffbeb;">
      <div class="d-flex align-items-center">
        <i class="ti ti-lock fs-24 text-warning me-3 flex-shrink-0"></i>
        <div>
          <h6 class="mb-1 fw-bold text-dark">Communication Access Period Ended</h6>
          <p class="mb-0 text-muted fs-13">Communication tools are available on paid plans. Upgrade your V-Commerce plan to continue sending and receiving messages.</p>
        </div>
      </div>
      <a href="<?= url('subscription') ?>" class="btn btn-warning text-dark fw-bold btn-sm px-3 shadow-sm"><i class="ti ti-crown me-1"></i>Upgrade Plan</a>
    </div>
    <?php elseif (!empty($commCheck['trial_status']['is_trial'])): ?>
      <?php if (!empty($commCheck['trial_status']['just_activated'])): ?>
      <div class="alert alert-info alert-dismissible fade show p-3 mb-3 border-0 shadow-sm" style="border-radius: 12px; background: #eff6ff;">
        <i class="ti ti-sparkles me-2 text-primary"></i><strong>Communication trial started!</strong> You have <?= (int)($commCheck['limit'] ?? (class_exists('EntitlementService') ? EntitlementService::getTrialDays() : 30)) ?> days of introductory access to explore communication tools.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php else: ?>
      <div class="alert alert-light border d-flex align-items-center justify-content-between p-2 px-3 mb-3" style="border-radius: 10px;">
        <span class="fs-13 text-secondary"><i class="ti ti-clock me-1 text-primary"></i>Communication Trial: <strong><?= $commCheck['remaining'] ?> days remaining</strong></span>
        <a href="<?= url('subscription') ?>" class="btn btn-outline-primary btn-sm py-1 fs-12">Upgrade Plan</a>
      </div>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Webmail Container -->
    <div class="email-app-wrapper shadow-sm">
      <!-- Left Sidebar -->
      <div class="email-sidebar p-2">
        <!-- Outlook-Style Account Switcher -->
        <div class="p-1 mb-2">
          <div class="dropdown">
            <button class="btn btn-light border w-100 d-flex align-items-center justify-content-between p-2 text-start rounded-3 shadow-2xs" type="button" id="accountSwitcherBtn" data-bs-toggle="dropdown" aria-expanded="false" style="background: #f8fafc;">
              <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold fs-12" id="activeAccountAvatar" style="width: 28px; height: 28px; background: #2563eb; flex-shrink: 0;">
                  <i class="ti ti-mail fs-14"></i>
                </div>
                <div class="text-truncate" style="max-width: 145px;">
                  <div class="fs-12 fw-bold text-dark text-truncate lh-1 mb-1" id="activeAccountName">All Inboxes</div>
                  <div class="fs-10 text-muted text-truncate lh-1" id="activeAccountEmail">Unified Mailbox</div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <span class="badge bg-primary rounded-pill px-2 fs-10" id="activeAccountUnreadBadge">0</span>
                <i class="ti ti-chevron-down fs-12 text-muted"></i>
              </div>
            </button>
            <ul class="dropdown-menu shadow-lg w-100 py-2 border-0" id="accountSwitcherMenu" style="min-width: 250px; font-size: 13px; border-radius: 12px;">
              <!-- Populated dynamically via JS -->
              <li><div class="text-center py-2 text-muted fs-12"><div class="spinner-border spinner-border-sm me-1"></div> Loading accounts...</div></li>
            </ul>
          </div>
        </div>

        <div class="p-1 mb-2">
          <button type="button" class="btn btn-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2 shadow-sm rounded-pill" onclick="openComposer()">
            <i class="ti ti-plus fs-16"></i> <span class="fw-bold">Compose</span>
          </button>
        </div>

        <nav class="nav flex-column mb-auto">
          <a class="email-folder-item active" data-folder="inbox" onclick="switchFolder('inbox', this)">
            <span class="d-flex align-items-center"><i class="ti ti-inbox text-primary"></i> Inbox</span>
            <span class="badge bg-primary rounded-pill px-2" id="badgeInboxCount">0</span>
          </a>
          <a class="email-folder-item" data-folder="starred" onclick="switchFolder('starred', this)">
            <span class="d-flex align-items-center"><i class="ti ti-star text-warning"></i> Starred</span>
            <span class="badge bg-light text-muted border rounded-pill px-2" id="badgeStarredCount">0</span>
          </a>
          <a class="email-folder-item" data-folder="sent" onclick="switchFolder('sent', this)">
            <span class="d-flex align-items-center"><i class="ti ti-send text-success"></i> Sent</span>
            <span class="badge bg-light text-muted border rounded-pill px-2" id="badgeSentCount">0</span>
          </a>
          <a class="email-folder-item" data-folder="drafts" onclick="switchFolder('drafts', this)">
            <span class="d-flex align-items-center"><i class="ti ti-file text-secondary"></i> Drafts</span>
            <span class="badge bg-light text-muted border rounded-pill px-2" id="badgeDraftsCount">0</span>
          </a>
          <a class="email-folder-item" data-folder="trash" onclick="switchFolder('trash', this)">
            <span class="d-flex align-items-center"><i class="ti ti-trash text-danger"></i> Trash</span>
            <span class="badge bg-light text-muted border rounded-pill px-2" id="badgeTrashCount">0</span>
          </a>
        </nav>

        <!-- Connected Account Card -->
        <div class="p-2 border-top mt-auto">
          <div class="p-2 rounded bg-light border">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <span class="fs-11 fw-bold text-uppercase text-muted">Active Scope</span>
              <span class="badge bg-primary rounded-pill" id="sidebarAccountBadge" style="font-size: 9px;">
                Unified
              </span>
            </div>
            <div class="text-truncate fs-12 fw-semibold text-dark" id="sidebarAccountEmail">
              All Connected Accounts
            </div>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
              <a href="javascript:void(0)" onclick="openManageAccountsModal()" class="fs-12 text-primary text-decoration-none fw-semibold">
                <i class="ti ti-settings me-1"></i>Manage (<span id="sidebarAccountsCount">1</span>)
              </a>
              <a href="javascript:void(0)" onclick="openAddAccountModal()" class="fs-12 text-success text-decoration-none fw-semibold">
                <i class="ti ti-plus me-1"></i>Add
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Pane -->
      <div class="email-content-pane">
        <!-- 1. Mail List View -->
        <div id="mailListView" class="email-pane-view">
          <!-- Toolbar -->
          <div class="p-3 border-bottom bg-white d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <input type="checkbox" class="form-check-input m-0" id="selectAllCheckbox" onchange="toggleSelectAll(this)" title="Select all">
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="syncMailbox(this, false, false)" title="Sync &amp; Refresh">
                <i class="ti ti-refresh" id="listRefreshSpinner"></i>
              </button>
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="bulkAction('mark_read')" title="Mark as read">
                <i class="ti ti-mail-opened"></i>
              </button>
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="bulkAction('move_trash')" title="Move to trash">
                <i class="ti ti-trash text-danger"></i>
              </button>
            </div>

            <!-- Search bar -->
            <div class="position-relative" style="min-width: 260px; max-width: 400px; flex-grow: 1;">
              <input type="text" class="form-control form-control-sm ps-4 pe-4 rounded-pill" id="searchEmailInput" placeholder="Search emails..." onkeyup="handleEmailSearch(event)">
              <i class="ti ti-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted"></i>
            </div>
          </div>

          <!-- Message List Container -->
          <div class="flex-grow-1 overflow-auto" id="messageListContainer" style="max-height: calc(100vh - 280px);">
            <div class="text-center py-5 text-muted" id="loadingState">
              <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
              <div>Loading emails...</div>
            </div>
          </div>
        </div>

        <!-- 2. Single Message Detail View (Gmail Style - Replaces List) -->
        <div id="mailDetailView" class="email-pane-view d-none">
          <!-- Gmail-Style Action Toolbar -->
          <div class="p-2 px-3 border-bottom bg-white d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-2xs">
            <div class="d-flex align-items-center gap-1">
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="closeMessageDetail()" title="Back to Inbox">
                <i class="ti ti-arrow-left fs-16 me-1"></i> <span class="d-none d-sm-inline fs-13">Back</span>
              </button>
              <span class="text-muted mx-1">|</span>
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="deleteCurrentMessage()" title="Move to Trash">
                <i class="ti ti-trash fs-16 text-danger"></i>
              </button>
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="markCurrentAsUnread()" title="Mark as unread">
                <i class="ti ti-mail fs-16 text-secondary"></i>
              </button>
              <button class="btn btn-sm btn-light border px-2 py-1 email-star-btn" id="detailStarBtn" onclick="toggleDetailStar()" title="Star message">
                <i class="ti ti-star fs-16"></i>
              </button>
              <button class="btn btn-sm btn-light border px-2 py-1" onclick="printCurrentMessage()" title="Print email">
                <i class="ti ti-printer fs-16 text-secondary"></i>
              </button>
            </div>

            <!-- Gmail-Style Pagination / Navigation (< and >) -->
            <div class="d-flex align-items-center gap-2">
              <span class="fs-12 text-muted fw-semibold" id="detailPaginationText">1 of 1</span>
              <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-light border px-2 py-1" id="detailPrevBtn" onclick="navigateDetailMessage(-1)" title="Newer email">
                  <i class="ti ti-chevron-left"></i>
                </button>
                <button type="button" class="btn btn-light border px-2 py-1" id="detailNextBtn" onclick="navigateDetailMessage(1)" title="Older email">
                  <i class="ti ti-chevron-right"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- Loading indicator -->
          <div class="text-center py-5 text-muted" id="detailLoadingSpinner" style="display: none;">
            <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
            <div>Opening email...</div>
          </div>

          <!-- Detail Content Pane -->
          <div class="p-4 flex-grow-1 overflow-auto bg-white" id="detailContentPane" style="max-height: calc(100vh - 280px);">
            <div id="detailActualContent">
              <!-- Subject Header -->
              <div class="d-flex align-items-start justify-content-between mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <h4 class="fw-bold text-dark mb-0 fs-18" id="detailSubject">(No Subject)</h4>
                  <span class="badge bg-light text-secondary border fs-11 text-uppercase" id="detailFolderBadge">INBOX</span>
                </div>
              </div>

              <!-- Sender info (Gmail Style) -->
              <div class="d-flex align-items-start justify-content-between mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                  <div class="sender-avatar bg-primary" id="detailSenderAvatar" style="width: 40px; height: 40px; font-size: 15px;">V</div>
                  <div>
                    <div class="d-flex align-items-baseline gap-2 flex-wrap">
                      <span class="fw-bold text-dark fs-14" id="detailFromName">Sender Name</span>
                      <span class="text-muted fs-12" id="detailFromEmail">&lt;sender@domain.com&gt;</span>
                    </div>
                    <div class="text-muted fs-12 mt-1">
                      <span id="detailRecipientsShort">to me</span>
                      <a href="javascript:void(0)" onclick="$('#detailHeaderDetailsCollapse').toggle()" class="text-muted text-decoration-none ms-1" title="Show recipient details">
                        <i class="ti ti-caret-down fs-11"></i>
                      </a>
                    </div>
                  </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                  <span class="fs-12 text-muted" id="detailDateFormatted">-</span>
                  <button class="btn btn-sm btn-light border px-2 py-1" onclick="replyCurrentMessage()" title="Reply">
                    <i class="ti ti-arrow-back-up me-1"></i> Reply
                  </button>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-light border px-2 py-1" data-bs-toggle="dropdown" title="More options">
                      <i class="ti ti-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm fs-13">
                      <li><a class="dropdown-item" href="javascript:void(0)" onclick="replyCurrentMessage()"><i class="ti ti-arrow-back-up me-2 text-primary"></i>Reply</a></li>
                      <li><a class="dropdown-item" href="javascript:void(0)" onclick="forwardCurrentMessage()"><i class="ti ti-arrow-forward-up me-2 text-info"></i>Forward</a></li>
                      <li><a class="dropdown-item" href="javascript:void(0)" onclick="printCurrentMessage()"><i class="ti ti-printer me-2 text-secondary"></i>Print email</a></li>
                      <li><a class="dropdown-item" href="javascript:void(0)" onclick="markCurrentAsUnread()"><i class="ti ti-mail me-2 text-warning"></i>Mark as unread</a></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteCurrentMessage()"><i class="ti ti-trash me-2"></i>Delete message</a></li>
                    </ul>
                  </div>
                </div>
              </div>

              <!-- Collapsible Detailed Sender/Recipient Meta -->
              <div id="detailHeaderDetailsCollapse" class="card card-body bg-light border p-3 mb-3 fs-12 text-secondary" style="display: none; border-radius: 10px;">
                <div class="row g-2">
                  <div class="col-sm-2 fw-semibold text-dark">From:</div>
                  <div class="col-sm-10" id="detailMetaFrom">-</div>
                  <div class="col-sm-2 fw-semibold text-dark">To:</div>
                  <div class="col-sm-10" id="detailMetaTo">-</div>
                  <div class="col-sm-2 fw-semibold text-dark">Date:</div>
                  <div class="col-sm-10" id="detailMetaDate">-</div>
                  <div class="col-sm-2 fw-semibold text-dark">Subject:</div>
                  <div class="col-sm-10" id="detailMetaSubject">-</div>
                </div>
              </div>

              <!-- Rendered Email Body -->
              <div class="p-4 rounded bg-white border mb-4 shadow-sm" id="detailBody" style="min-height: 220px; font-size: 14px; line-height: 1.7; color: #1e293b;">
                <!-- HTML Email content rendered safely here -->
              </div>

              <!-- Attachments container -->
              <div id="detailAttachmentsBox" class="mb-4 p-3 bg-light rounded border" style="display: none;">
                <h6 class="fw-bold fs-13 text-dark text-uppercase mb-3 d-flex align-items-center gap-2">
                  <i class="ti ti-paperclip text-primary fs-16"></i>
                  <span id="detailAttachmentsTitle">Attachments</span>
                </h6>
                <div class="d-flex flex-wrap gap-2" id="detailAttachmentsList"></div>
              </div>

              <!-- Bottom Gmail Quick Action Area (Reply / Forward pills) -->
              <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill d-flex align-items-center gap-2" onclick="replyCurrentMessage()">
                  <i class="ti ti-arrow-back-up fs-16"></i> Reply
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill d-flex align-items-center gap-2" onclick="forwardCurrentMessage()">
                  <i class="ti ti-arrow-forward-up fs-16"></i> Forward
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include_once 'inc/small-footer.php'; ?>
</div>

<!-- ========================================== -->
<!-- 1. MODERN EMAIL COMPOSER MODAL             -->
<!-- ========================================== -->
<div class="modal fade" id="composeModal" aria-labelledby="composeModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
      <div class="modal-header text-white p-3 px-4" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);">
        <h5 class="modal-title fw-bold fs-16 text-white mb-0" id="composeModalLabel">
          <i class="ti ti-pencil me-1"></i> New Message
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <form id="composeEmailForm" onsubmit="handleSendEmail(event)">
        <div class="modal-body p-4">
          <!-- Sender indicator & Account Picker -->
          <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom fs-12 text-muted">
            <div class="d-flex align-items-center gap-2 flex-grow-1 me-2">
              <span class="fw-bold text-dark" style="min-width: 40px;">From:</span>
              <select class="form-select form-select-sm border shadow-none" id="composeFromAccountSelect" name="account_id" onchange="onComposeAccountChanged(this.value)" style="border-radius: 8px;">
                <!-- Filled dynamically by loadAccounts() -->
              </select>
            </div>
            <a href="javascript:void(0)" onclick="$('#composeModal').modal('hide'); openAddAccountModal();" class="text-primary text-decoration-none text-nowrap fs-12 fw-semibold">
              <i class="ti ti-plus me-1"></i>New Account
            </a>
          </div>

          <!-- To Field -->
          <div class="mb-2">
            <div class="d-flex align-items-center">
              <span class="fs-13 fw-semibold text-muted me-2" style="width: 40px;">To:</span>
              <input type="text" class="form-control form-control-sm border-0 border-bottom rounded-0 shadow-none" id="composeToInput" name="to" placeholder="recipient@example.com (comma separated for multiple)" required>
              <div class="d-flex gap-1 ms-2">
                <button type="button" class="btn btn-sm btn-link text-muted p-0 fs-12 text-decoration-none" onclick="$('#ccRow').toggle();">Cc</button>
                <button type="button" class="btn btn-sm btn-link text-muted p-0 fs-12 text-decoration-none" onclick="$('#bccRow').toggle();">Bcc</button>
              </div>
            </div>
          </div>

          <!-- CC Field (hidden by default) -->
          <div class="mb-2" id="ccRow" style="display: none;">
            <div class="d-flex align-items-center">
              <span class="fs-13 fw-semibold text-muted me-2" style="width: 40px;">Cc:</span>
              <input type="text" class="form-control form-control-sm border-0 border-bottom rounded-0 shadow-none" id="composeCcInput" name="cc" placeholder="cc@example.com">
            </div>
          </div>

          <!-- BCC Field (hidden by default) -->
          <div class="mb-2" id="bccRow" style="display: none;">
            <div class="d-flex align-items-center">
              <span class="fs-13 fw-semibold text-muted me-2" style="width: 40px;">Bcc:</span>
              <input type="text" class="form-control form-control-sm border-0 border-bottom rounded-0 shadow-none" id="composeBccInput" name="bcc" placeholder="bcc@example.com">
            </div>
          </div>

          <!-- Subject -->
          <div class="mb-3">
            <div class="d-flex align-items-center">
              <span class="fs-13 fw-semibold text-muted me-2" style="width: 40px;">Sub:</span>
              <input type="text" class="form-control form-control-sm border-0 border-bottom rounded-0 shadow-none fw-bold" id="composeSubjectInput" name="subject" placeholder="Subject" required>
            </div>
          </div>

          <!-- CKEditor Rich Text Body -->
          <div class="mb-3">
            <textarea id="composeEditor" name="body_html" placeholder="Write your message here..."></textarea>
          </div>

          <!-- File Attachments Preview Container -->
          <div id="attachmentsPreviewContainer" class="d-flex flex-wrap gap-2 mb-2"></div>

          <!-- Options Row -->
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="checkbox" id="attachSignatureCheckbox" name="include_signature" value="1" checked>
              <label class="form-check-label fs-13 text-muted" for="attachSignatureCheckbox">Attach my signature</label>
            </div>
            <div>
              <label for="composeAttachmentFiles" class="btn btn-sm btn-light border px-2 py-1 mb-0" style="cursor: pointer;" title="Attach files">
                <i class="ti ti-paperclip me-1"></i> Attach Files
              </label>
              <input type="file" id="composeAttachmentFiles" name="attachments[]" multiple style="display: none;" onchange="handleFileSelection(this)">
            </div>
          </div>
        </div>

        <div class="modal-footer bg-light p-3 d-flex justify-content-between align-items-center">
          <button type="button" class="btn btn-link text-danger p-0" data-bs-dismiss="modal" title="Discard">
            <i class="ti ti-trash fs-18"></i>
          </button>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary px-4 fw-bold d-flex align-items-center gap-1 shadow-sm" id="sendEmailSubmitBtn">
              <i class="ti ti-send"></i> <span>Send Email</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- 2. EMAIL CONFIGURATION & SETTINGS MODAL    -->
<!-- ========================================== -->
<div class="modal fade" id="emailSettingsModal" tabindex="-1" aria-labelledby="settingsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-header bg-primary text-white p-3 px-4">
        <h5 class="modal-title fw-bold fs-16 text-white mb-0" id="settingsModalLabel">
          <i class="ti ti-settings me-1"></i> Email Box &amp; Mail Server Configuration
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Settings Tabs -->
      <ul class="nav nav-tabs px-4 pt-3 bg-light border-bottom" id="settingsTabs" role="tablist">
        <li class="nav-item">
          <button class="nav-link active fw-semibold" id="tab-accounts-btn" data-bs-toggle="tab" data-bs-target="#tab-accounts-list" type="button" role="tab">
            <i class="ti ti-mail-opened me-1"></i> Connected Accounts (<span id="tabAccountsBadgeCount">0</span>)
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link fw-semibold" id="tab-setup-btn" data-bs-toggle="tab" data-bs-target="#tab-account-form" type="button" role="tab">
            <i class="ti ti-plus me-1" id="tabSetupIcon"></i> <span id="tabSetupLabel">Connect Account</span>
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link fw-semibold" id="tab-signature-btn" data-bs-toggle="tab" data-bs-target="#tab-signature" type="button" role="tab">
            <i class="ti ti-signature me-1"></i> Email Signature
          </button>
        </li>
      </ul>

      <div class="tab-content" id="settingsTabContent">
        <!-- Tab 1: Connected Accounts List (Outlook Style) -->
        <div class="tab-pane fade show active p-4" id="tab-accounts-list" role="tabpanel">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h6 class="fw-bold fs-15 text-dark mb-1">Your Connected Email Accounts</h6>
              <p class="text-muted fs-12 mb-0">Manage incoming and outgoing accounts or connect additional mailboxes.</p>
            </div>
            <button type="button" class="btn btn-primary btn-sm px-3 fw-bold rounded-pill" onclick="openAddAccountModal()">
              <i class="ti ti-plus me-1"></i> Connect New Account
            </button>
          </div>

          <!-- Accounts Cards Container -->
          <div id="accountsListCardsContainer" class="d-flex flex-column gap-3 mb-3">
            <div class="text-center py-4 text-muted">
              <div class="spinner-border spinner-border-sm text-primary mb-2"></div>
              <div>Loading accounts...</div>
            </div>
          </div>
        </div>

        <!-- Tab 2: Account Setup & Edit Form -->
        <div class="tab-pane fade p-4" id="tab-account-form" role="tabpanel">
          <form id="emailSettingsForm" onsubmit="handleSaveSettings(event)">
            <input type="hidden" name="account_id" id="settingsAccountId" value="0">
            
            <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
              <h6 class="fw-bold fs-14 text-dark mb-0" id="accountFormHeading">
                <i class="ti ti-mail-fast text-primary me-2"></i>Connect New Email Account
              </h6>
              <button type="button" class="btn btn-outline-secondary btn-sm py-1" onclick="$('#tab-accounts-btn').tab('show')">
                <i class="ti ti-arrow-left me-1"></i> Back to Accounts
              </button>
            </div>

            <!-- Account Friendly Name -->
            <div class="mb-3">
              <label class="form-label fs-13 fw-semibold">Account Label / Display Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="account_name" id="settingsAccountName" placeholder="e.g., Primary Work, Support, Personal Gmail" required>
              <small class="text-muted fs-11">Helps you distinguish between multiple connected mailboxes.</small>
            </div>

            <!-- Account Type Choice -->
            <label class="form-label fw-bold mb-2">Select Your Email Service Provider:</label>
            <div class="row g-2 mb-3">
              <div class="col-md-4">
                <label class="card p-3 border text-center cursor-pointer h-100 provider-card" style="cursor: pointer;">
                  <input type="radio" name="account_type" value="gmail" class="form-check-input mx-auto mb-2" checked onchange="toggleProviderFields('gmail')">
                  <div class="fw-bold text-dark fs-14">Gmail / Google Workspace</div>
                  <small class="text-muted fs-11">Recommended for fast setup</small>
                </label>
              </div>
              <div class="col-md-4">
                <label class="card p-3 border text-center cursor-pointer h-100 provider-card" style="cursor: pointer;">
                  <input type="radio" name="account_type" value="smtp_imap" class="form-check-input mx-auto mb-2" onchange="toggleProviderFields('smtp_imap')">
                  <div class="fw-bold text-dark fs-14">Custom IMAP &amp; SMTP</div>
                  <small class="text-muted fs-11">Company business domain</small>
                </label>
              </div>
              <div class="col-md-4">
                <label class="card p-3 border text-center cursor-pointer h-100 provider-card" style="cursor: pointer;">
                  <input type="radio" name="account_type" value="pop3" class="form-check-input mx-auto mb-2" onchange="toggleProviderFields('pop3')">
                  <div class="fw-bold text-dark fs-14">POP3 &amp; SMTP</div>
                  <small class="text-muted fs-11">Standard POP3 server</small>
                </label>
              </div>
            </div>

            <!-- Helpful Gmail App Password Guide Callout -->
            <div class="alert alert-info border-0 p-3 mb-3" id="gmailHelpBox" style="background: #eef2ff; border-radius: 10px;">
              <div class="d-flex align-items-start gap-2">
                <i class="ti ti-info-circle text-primary fs-20 mt-1"></i>
                <div class="fs-13">
                  <strong>Connecting a Gmail Account:</strong><br>
                  Google requires an <strong>App Password</strong> instead of your standard login password:<br>
                  1. Go to your <a href="https://myaccount.google.com/security" target="_blank" class="fw-bold text-primary">Google Account Security</a> settings and ensure 2-Step Verification is ON.<br>
                  2. Search for <strong>"App Passwords"</strong>, create an app named <em>V-Commerce</em>, and generate a 16-character code.<br>
                  3. Paste that 16-character code into the password field below.
                </div>
              </div>
            </div>

            <!-- Account Details -->
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fs-13 fw-semibold">Display Sender Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="sender_name" id="settingsSenderName" placeholder="e.g., John Doe - Sales" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fs-13 fw-semibold">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" name="email_address" id="settingsEmailAddress" placeholder="you@domain.com" required>
              </div>
              <div class="col-md-12">
                <label class="form-label fs-13 fw-semibold">Password or App Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" name="smtp_password" id="settingsPassword" placeholder="Enter password (or leave blank to keep current)">
                <small class="text-muted fs-11">Stored securely and encrypted for SMTP &amp; IMAP synchronization.</small>
              </div>
            </div>

            <!-- Advanced Server Settings Accordion (Custom SMTP / IMAP) -->
            <div class="mb-3" id="advancedServerBox" style="display: none;">
              <div class="p-3 bg-light rounded border">
                <h6 class="fw-bold fs-13 text-dark mb-3"><i class="ti ti-server me-1 text-primary"></i> Advanced Server Details</h6>
                <div class="row g-2">
                  <div class="col-md-4">
                    <label class="form-label fs-12 fw-semibold">SMTP Host</label>
                    <input type="text" class="form-control form-control-sm" name="smtp_host" id="settingsSmtpHost" value="smtp.gmail.com">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fs-12 fw-semibold">SMTP Port</label>
                    <input type="number" class="form-control form-control-sm" name="smtp_port" id="settingsSmtpPort" value="587">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fs-12 fw-semibold">SMTP Encryption</label>
                    <select class="form-select form-select-sm" name="smtp_encryption" id="settingsSmtpEnc">
                      <option value="tls" selected>TLS (Port 587)</option>
                      <option value="ssl">SSL (Port 465)</option>
                      <option value="none">None</option>
                    </select>
                  </div>
                  <div class="col-md-4 mt-2">
                    <label class="form-label fs-12 fw-semibold">Incoming Server (IMAP/POP)</label>
                    <input type="text" class="form-control form-control-sm" name="incoming_host" id="settingsIncomingHost" value="imap.gmail.com">
                  </div>
                  <div class="col-md-4 mt-2">
                    <label class="form-label fs-12 fw-semibold">Incoming Port</label>
                    <input type="number" class="form-control form-control-sm" name="incoming_port" id="settingsIncomingPort" value="993">
                  </div>
                  <div class="col-md-4 mt-2">
                    <label class="form-label fs-12 fw-semibold">Incoming Encryption</label>
                    <select class="form-select form-select-sm" name="incoming_encryption" id="settingsIncomingEnc">
                      <option value="ssl" selected>SSL (Port 993/995)</option>
                      <option value="tls">TLS</option>
                      <option value="none">None</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- Set as Default Checkbox -->
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="settingsIsDefault" name="is_default" value="1">
              <label class="form-check-label fs-13 text-dark fw-semibold" for="settingsIsDefault">
                Set as Primary / Default Email Account
              </label>
            </div>

            <!-- Test Connection Result Banner -->
            <div id="testConnResultBanner" class="alert p-2 mb-3 fs-13" style="display: none;"></div>

            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="testEmailConnection(this)">
                <i class="ti ti-wifi me-1"></i> Test Connection
              </button>
              <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold" id="saveAccountSubmitBtn">
                <i class="ti ti-device-floppy me-1"></i> Save Account
              </button>
            </div>
          </form>
        </div>

        <!-- Tab 3: Signature -->
        <div class="tab-pane fade p-4" id="tab-signature" role="tabpanel">
          <form id="signatureForm" onsubmit="handleSaveSignature(event)">
            <div class="mb-3">
              <label class="form-label fs-13 fw-semibold">Account for this Signature:</label>
              <select class="form-select form-select-sm" id="signatureAccountSelect" onchange="onSignatureAccountChanged(this.value)">
                <!-- Dynamically filled with connected accounts -->
              </select>
            </div>

            <label class="form-label fw-bold mb-2">Compose Email Signature:</label>
            <p class="text-muted fs-13 mb-3">This signature will automatically appear at the bottom of outgoing business emails sent from this account.</p>
            
            <div class="mb-3">
              <textarea id="signatureEditor" name="signature"></textarea>
            </div>

            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="autoAppendSignatureCheck" name="auto_append_signature" value="1" checked>
              <label class="form-check-label fs-13" for="autoAppendSignatureCheck">
                Automatically append signature to outgoing messages
              </label>
            </div>

            <div class="d-flex justify-content-end pt-2 border-top">
              <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                <i class="ti ti-device-floppy me-1"></i> Save Signature
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- 3. WEBMAIL CLIENT JAVASCRIPT               -->
<!-- ========================================== -->
<script>
let currentFolder = 'inbox';
let currentAccountId = 0; // 0 = All Inboxes (Unified Outlook Mode)
let connectedAccounts = []; // Loaded from api/email/settings.php?action=list
let currentMessages = [];
let activeMessage = null;
let composeEditorInstance = null;
let signatureEditorInstance = null;
let pendingAttachments = [];

// Outlook & Gmail-style Recipient Email Filter:
// Extracts pure email addresses from strings like "Mose Canon <mosecanon46@gmail.com>"
function cleanRecipientEmails(str) {
    if (!str || typeof str !== 'string') return '';
    const emailRegex = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g;
    const matches = str.match(emailRegex);
    if (!matches) return str.trim();
    const unique = [];
    for (const em of matches) {
        const lower = em.toLowerCase().trim();
        if (!unique.includes(lower)) {
            unique.push(lower);
        }
    }
    return unique.join(', ');
}

function setupRecipientFilter(input) {
    if (!input) return;

    // 1. Paste event: if pasting text like "Mose Canon <mosecanon46@gmail.com>", immediately clean it
    input.addEventListener('paste', function() {
        setTimeout(function() {
            const cleaned = cleanRecipientEmails(input.value);
            if (cleaned && cleaned !== input.value) {
                input.value = cleaned;
            }
        }, 0);
    });

    // 2. Blur & Change event: when leaving field or selection changes
    input.addEventListener('blur', function() {
        const cleaned = cleanRecipientEmails(input.value);
        if (cleaned) {
            input.value = cleaned;
        }
    });

    input.addEventListener('change', function() {
        const cleaned = cleanRecipientEmails(input.value);
        if (cleaned) {
            input.value = cleaned;
        }
    });

    // 3. Keydown event: when user presses Enter, comma, or semicolon
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ',' || e.key === ';') {
            e.preventDefault();
            const cleaned = cleanRecipientEmails(input.value);
            if (cleaned) {
                input.value = cleaned + (e.key === 'Enter' ? '' : ', ');
            }
        }
    });

    // 4. Input event: if user finishes typing closing angle bracket ">"
    input.addEventListener('input', function() {
        if (input.value.includes('>')) {
            const cleaned = cleanRecipientEmails(input.value);
            if (cleaned) {
                input.value = cleaned;
            }
        }
    });
}

// Initialize Editors & Mailbox
document.addEventListener('DOMContentLoaded', function() {
    // Prevent Bootstrap modal focus trap from blocking CKEditor balloon inputs (e.g. Link URL input)
    document.addEventListener('focusin', function(e) {
        if (e.target && e.target.closest && e.target.closest('.ck, .ck-balloon-panel, .ck-body-wrapper, .ck-link-form')) {
            e.stopImmediatePropagation();
        }
    }, true);

    // Bind Outlook/Gmail style email cleaner to composer inputs
    setupRecipientFilter(document.getElementById('composeToInput'));
    setupRecipientFilter(document.getElementById('composeCcInput'));
    setupRecipientFilter(document.getElementById('composeBccInput'));

    // Initialize CKEditor on compose textarea
    ClassicEditor.create(document.querySelector('#composeEditor'), {
        toolbar: [
            'heading', '|',
            'bold', 'italic', 'underline', 'strikethrough', '|',
            'link', 'bulletedList', 'numberedList', 'blockQuote', '|',
            'insertTable', '|',
            'undo', 'redo'
        ]
    }).then(editor => {
        composeEditorInstance = editor;
    }).catch(err => {
        console.warn('CKEditor fallback to standard textarea:', err);
    });

    // Initialize CKEditor on signature textarea
    ClassicEditor.create(document.querySelector('#signatureEditor'), {
        toolbar: [
            'bold', 'italic', 'underline', '|',
            'link', 'bulletedList', '|',
            'undo', 'redo'
        ]
    }).then(editor => {
        signatureEditorInstance = editor;
    }).catch(err => {
        console.warn('Signature editor fallback:', err);
    });

    // Load initial accounts and mailbox
    loadAccounts(function() {
        loadMessages(1);
    });

    // Auto background sync immediately on inbox load (silent mode)
    setTimeout(function() {
        syncMailbox(null, true, false);
    }, 1500);

    // Periodic automatic background sync every 60 seconds
    setInterval(function() {
        syncMailbox(null, true, false);
    }, 60000);
});

// Load all connected accounts and update UI
function loadAccounts(callback) {
    $.get('api/email/settings.php', { action: 'list' }, function(res) {
        if (res.success) {
            connectedAccounts = res.accounts || [];
            renderAccountSwitcher(res.total_unread || 0, res.total_inbox || 0);
            renderAccountsSettingsList(connectedAccounts);
            populateComposeAccountsDropdown(connectedAccounts);
            populateSignatureAccountsDropdown(connectedAccounts);
            if (typeof callback === 'function') callback();
        }
    }, 'json');
}

// Render Outlook-style account switcher
function renderAccountSwitcher(totalUnread = 0, totalInbox = 0) {
    const $menu = $('#accountSwitcherMenu');
    $menu.empty();

    // 1. Unified Option
    const isUnifiedActive = (currentAccountId === 0);
    $menu.append(`
        <li>
            <a class="dropdown-item d-flex align-items-center justify-content-between py-2 ${isUnifiedActive ? 'active fw-bold' : ''}" href="javascript:void(0)" onclick="selectAccount(0)">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 24px; height: 24px; background: #2563eb; font-size: 11px;">
                        <i class="ti ti-mail"></i>
                    </span>
                    <span>All Inboxes (Unified)</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    ${totalUnread > 0 ? `<span class="badge ${isUnifiedActive ? 'bg-white text-primary' : 'bg-primary text-white'} rounded-pill px-2 fs-10">${totalUnread}</span>` : ''}
                    ${isUnifiedActive ? '<i class="ti ti-check fs-14 ms-1"></i>' : ''}
                </div>
            </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li class="dropdown-header text-uppercase fs-10 fw-bold text-muted px-3 py-1">Connected Mailboxes (${connectedAccounts.length})</li>
    `);

    let activeAcc = null;

    connectedAccounts.forEach(acc => {
        const isCurrent = (currentAccountId === acc.id);
        if (isCurrent) activeAcc = acc;

        const isGmail = acc.account_type === 'gmail';
        const iconColor = isGmail ? '#ea4335' : '#0284c7';
        const unread = parseInt(acc.unread_count) || 0;

        $menu.append(`
            <li>
                <a class="dropdown-item d-flex align-items-center justify-content-between py-2 ${isCurrent ? 'active fw-bold' : ''}" href="javascript:void(0)" onclick="selectAccount(${acc.id})">
                    <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                        <span class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 24px; height: 24px; background: ${iconColor}; font-size: 11px; flex-shrink: 0;">
                            ${isGmail ? '<i class="ti ti-brand-google"></i>' : '<i class="ti ti-server"></i>'}
                        </span>
                        <div class="text-truncate" style="max-width: 150px;">
                            <div class="text-truncate fs-12 fw-semibold">${escapeHtml(acc.account_name || acc.email_address)}</div>
                            <div class="text-truncate fs-10 text-muted">${escapeHtml(acc.email_address)}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        ${acc.is_default == 1 ? '<span class="badge bg-warning text-dark px-1 py-0 fs-9">Default</span>' : ''}
                        ${unread > 0 ? `<span class="badge ${isCurrent ? 'bg-white text-primary' : 'bg-primary text-white'} rounded-pill px-2 fs-10">${unread}</span>` : ''}
                        ${isCurrent ? '<i class="ti ti-check fs-14 ms-1"></i>' : ''}
                    </div>
                </a>
            </li>
        `);
    });

    // Switcher Footer Actions
    $menu.append(`
        <li><hr class="dropdown-divider my-1"></li>
        <li>
            <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-primary fs-12 fw-semibold" href="javascript:void(0)" onclick="openAddAccountModal()">
                <i class="ti ti-plus"></i> Connect New Account
            </a>
        </li>
        <li>
            <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-secondary fs-12" href="javascript:void(0)" onclick="openManageAccountsModal()">
                <i class="ti ti-settings"></i> Manage Accounts
            </a>
        </li>
    `);

    // Update Switcher Button Header
    if (currentAccountId === 0 || !activeAcc) {
        $('#activeAccountName').text('All Inboxes');
        $('#activeAccountEmail').text('Unified Mailbox (' + connectedAccounts.length + ')');
        $('#activeAccountUnreadBadge').text(totalUnread);
        $('#activeAccountAvatar').html('<i class="ti ti-mail fs-14"></i>').css('background', '#2563eb');
        $('#sidebarAccountBadge').text('Unified');
        $('#sidebarAccountEmail').text('All Accounts (' + connectedAccounts.length + ')');
    } else {
        $('#activeAccountName').text(activeAcc.account_name || activeAcc.sender_name);
        $('#activeAccountEmail').text(activeAcc.email_address);
        $('#activeAccountUnreadBadge').text(activeAcc.unread_count || 0);
        const isGm = activeAcc.account_type === 'gmail';
        $('#activeAccountAvatar').html(isGm ? '<i class="ti ti-brand-google fs-14"></i>' : '<i class="ti ti-server fs-14"></i>').css('background', isGm ? '#ea4335' : '#0284c7');
        $('#sidebarAccountBadge').text(activeAcc.is_default == 1 ? 'Default' : 'Active');
        $('#sidebarAccountEmail').text(activeAcc.email_address);
    }

    $('#sidebarAccountsCount').text(connectedAccounts.length);
    $('#tabAccountsBadgeCount').text(connectedAccounts.length);
}

// Select an account from the switcher
function selectAccount(accountId) {
    currentAccountId = parseInt(accountId) || 0;
    renderAccountSwitcher();
    closeMessageDetail();
    loadMessages(1);

    const title = currentAccountId === 0 ? 'All Inboxes' : (connectedAccounts.find(a => a.id === currentAccountId)?.email_address || 'Selected Account');
    showSyncToast('Switched view to: ' + title, 'info');
}

// Load messages by folder and active account
function loadMessages(page = 1) {
    const search = $('#searchEmailInput').val() || '';
    $('#loadingState').show();

    $.get('api/email/messages.php', {
        folder: currentFolder,
        search: search,
        page: page,
        account_id: currentAccountId
    }, function(res) {
        $('#loadingState').hide();
        if (res.success) {
            currentMessages = res.messages || [];
            updateFolderBadges(res.counts || {});
            renderMessageList(currentMessages);
        } else {
            $('#messageListContainer').html(`
                <div class="text-center py-5 text-danger">
                    <i class="ti ti-alert-circle fs-1 d-block mb-2"></i>
                    ${res.error || 'Failed to load messages'}
                </div>
            `);
        }
    }, 'json').fail(function() {
        $('#loadingState').hide();
        $('#messageListContainer').html(`
            <div class="text-center py-5 text-muted">
                <i class="ti ti-mail-off fs-1 d-block mb-2 text-secondary"></i>
                <div>Could not connect to email service. Click Sync to retry.</div>
            </div>
        `);
    });
}

// Update sidebar count pills
function updateFolderBadges(counts) {
    const unread = parseInt(counts.inbox_unread) || 0;
    const total = parseInt(counts.inbox_total) || 0;
    const $badge = $('#badgeInboxCount');

    if (unread > 0) {
        $badge.text(unread).removeClass('bg-light text-muted border').addClass('bg-primary text-white');
    } else {
        $badge.text(total).removeClass('bg-primary text-white').addClass('bg-light text-muted border');
    }

    const $navTopBadge = $('#navTopEmailBadge');
    if ($navTopBadge.length) {
        $navTopBadge.text(unread).toggleClass('d-none', unread <= 0);
    }
    const $navSidebarBadge = $('#navSidebarEmailBadge');
    if ($navSidebarBadge.length) {
        $navSidebarBadge.text(unread).toggleClass('d-none', unread <= 0);
    }

    $('#badgeStarredCount').text(counts.starred || 0);
    $('#badgeSentCount').text(counts.sent || 0);
    $('#badgeDraftsCount').text(counts.drafts || 0);
    $('#badgeTrashCount').text(counts.trash || 0);
}

// Render the list of email rows
function renderMessageList(messages) {
    const $container = $('#messageListContainer');
    if (!messages || messages.length === 0) {
        $container.html(`
            <div class="text-center py-5 text-muted">
                <i class="ti ti-inbox fs-1 d-block mb-2 text-secondary"></i>
                <h6 class="fw-bold">No messages in ${currentFolder.toUpperCase()}</h6>
                <p class="small text-muted mb-3">Your mailbox is all caught up!</p>
                <button class="btn btn-outline-primary btn-sm" onclick="openComposer()">
                    <i class="ti ti-pencil me-1"></i> Compose Email
                </button>
            </div>
        `);
        return;
    }

    const colors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
    let html = '';

    messages.forEach(msg => {
        const isUnread = (msg.is_read == 0 && msg.folder === 'inbox');
        const isStarred = (msg.is_starred == 1);
        const name = msg.from_name || msg.from_email || 'Unknown';
        const initial = name.charAt(0).toUpperCase();
        const color = colors[Math.abs(name.charCodeAt(0)) % colors.length];
        const dateStr = formatDateShort(msg.date_received || msg.date_sent || msg.created_at);

        html += `
            <div class="email-row-item ${isUnread ? 'unread' : ''}" data-id="${msg.id}" onclick="viewMessageDetail(${msg.id}, event)">
                <div class="d-flex align-items-center me-3" onclick="event.stopPropagation()">
                    <input type="checkbox" class="form-check-input msg-select-check me-2 m-0" value="${msg.id}">
                    <button type="button" class="email-star-btn ${isStarred ? 'starred' : ''}" onclick="toggleStar(${msg.id}, this)">
                        <i class="ti ti-star${isStarred ? '-filled' : ''}"></i>
                    </button>
                </div>
                <div class="sender-avatar me-3" style="background: ${color};">${initial}</div>
                <div class="d-flex flex-column flex-grow-1 overflow-hidden me-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-1 text-truncate">
                            ${(currentAccountId === 0 && msg.account_email) ? `<span class="badge bg-light text-primary border px-1 py-0 fs-10 fw-normal flex-shrink-0" title="Mailbox: ${escapeHtml(msg.account_name || msg.account_email)}">${escapeHtml(msg.account_email)}</span>` : ''}
                            <span class="email-from text-truncate fs-14">${escapeHtml(name)}</span>
                        </div>
                        <span class="fs-12 text-muted flex-shrink-0 ms-2">${dateStr}</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="email-subject text-truncate fs-13">${escapeHtml(msg.subject || '(No Subject)')}</span>
                        <span class="text-muted fs-13 ms-2 text-truncate" style="opacity: 0.8;"> - ${escapeHtml(msg.snippet || '')}</span>
                    </div>
                </div>
                ${msg.has_attachments == 1 ? '<i class="ti ti-paperclip text-muted fs-16 flex-shrink-0" title="Has attachment"></i>' : ''}
            </div>
        `;
    });

    $container.html(html);
}

// Switch folder tab
function switchFolder(folder, el) {
    currentFolder = folder;
    $('.email-folder-item').removeClass('active');
    $(el).addClass('active');
    closeMessageDetail();
    loadMessages(1);
}

// View message detail (Gmail-style view transition)
function viewMessageDetail(msgId, evt) {
    if (evt && $(evt.target).closest('.msg-select-check, .email-star-btn').length) {
        return;
    }

    // 1. Mark as read immediately in the DOM for instant responsive UI
    const $row = $(`.email-row-item[data-id="${msgId}"]`);
    if ($row.hasClass('unread')) {
        $row.removeClass('unread');
        const currUnread = parseInt($('#badgeInboxCount').text()) || 0;
        if (currUnread > 0) {
            const nextUnread = currUnread - 1;
            $('#badgeInboxCount').text(nextUnread);
            $('#navTopEmailBadge').text(nextUnread).toggleClass('d-none', nextUnread <= 0);
            $('#navSidebarEmailBadge').text(nextUnread).toggleClass('d-none', nextUnread <= 0);
        }
    }

    // 2. Hide list view, show detail view immediately in place of list (Gmail style)
    $('#mailListView').addClass('d-none');
    $('#mailDetailView').removeClass('d-none');

    // Instantly populate header and snippet from cached list for 0ms perceptible delay
    const cachedItem = currentMessages.find(m => m.id == msgId);
    if (cachedItem) {
        $('#detailSubject').text(cachedItem.subject || '(No Subject)');
        $('#detailFolderBadge').text((cachedItem.folder || 'inbox').toUpperCase());
        $('#detailFromName').text(cachedItem.from_name || cachedItem.from_email || 'Unknown');
        $('#detailFromEmail').text('<' + (cachedItem.from_email || '') + '>');
        $('#detailDateFormatted').text(cachedItem.date_received || cachedItem.date_sent || '');
        const recips = cachedItem.to_emails || 'Me';
        $('#detailRecipientsShort').text('to ' + (recips.length > 30 ? recips.substring(0, 30) + '...' : recips));
        if (cachedItem.snippet) {
            $('#detailBody').html('<div class="text-muted fs-13 py-2"><span class="spinner-border spinner-border-sm me-2 text-primary"></span>' + escapeHtml(cachedItem.snippet) + '</div>');
        }
        $('#detailActualContent').show();
        $('#detailLoadingSpinner').hide();
    } else {
        $('#detailLoadingSpinner').show();
        $('#detailActualContent').hide();
    }

    // 3. Scroll pane smoothly to top
    $('#detailContentPane').scrollTop(0);

    // 4. Fetch full email body from API (marks is_read = 1)
    $.get('api/email/messages.php', { id: msgId }, function(res) {
        if (res.success && res.message) {
            activeMessage = res.message;
            renderActiveMessage(activeMessage);
        }
    }, 'json').fail(function() {
        // If cached item was already showing, keep it visible without disruptive modal alert
        if (!cachedItem) {
            alert('Could not open message. Network or server error.');
            closeMessageDetail();
        }
    });
}

function renderActiveMessage(msg) {
    $('#detailLoadingSpinner').hide();
    $('#detailActualContent').show();

    $('#detailSubject').text(msg.subject || '(No Subject)');
    $('#detailFolderBadge').text((msg.folder || 'inbox').toUpperCase());
    $('#detailFromName').text(msg.from_name || msg.from_email || 'Unknown');
    $('#detailFromEmail').text('<' + (msg.from_email || '') + '>');
    $('#detailDateFormatted').text(msg.date_received || msg.date_sent || '');

    // Recipients
    const recips = msg.to_emails || 'Me';
    $('#detailRecipientsShort').text('to ' + (recips.length > 30 ? recips.substring(0, 30) + '...' : recips));

    // Detailed header collapse meta
    $('#detailMetaFrom').text((msg.from_name ? msg.from_name + ' ' : '') + '<' + (msg.from_email || '') + '>');
    $('#detailMetaTo').text(msg.to_emails || '');
    $('#detailMetaDate').text(msg.date_received || msg.date_sent || '');
    $('#detailMetaSubject').text(msg.subject || '(No Subject)');

    // Sender avatar
    const name = msg.from_name || msg.from_email || 'U';
    const initial = name.charAt(0).toUpperCase();
    const colors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
    const color = colors[Math.abs(name.charCodeAt(0)) % colors.length];
    $('#detailSenderAvatar').text(initial).css('background', color);

    // Star button state
    if (msg.is_starred == 1) {
        $('#detailStarBtn').addClass('starred').html('<i class="ti ti-star-filled fs-16 text-warning"></i>');
    } else {
        $('#detailStarBtn').removeClass('starred').html('<i class="ti ti-star fs-16"></i>');
    }

    // Render email body safely
    let bodyContent = msg.body_html;
    if (!bodyContent || bodyContent.trim() === '') {
        bodyContent = nl2br(escapeHtml(msg.body_text || ''));
    }
    $('#detailBody').html(bodyContent);

    // Render attachments
    if (msg.attachments && msg.attachments.length > 0) {
        let attHtml = '';
        msg.attachments.forEach(att => {
            const sizeKb = Math.round((att.size || 0) / 1024);
            const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';
            attHtml += `
                <a href="${att.file}" download="${escapeHtml(att.name)}" class="attachment-card text-decoration-none text-dark d-inline-flex align-items-center gap-2 p-2 px-3 border rounded bg-white shadow-2xs">
                    <i class="ti ti-file fs-20 text-primary"></i>
                    <div>
                        <div class="fw-semibold fs-13 text-truncate" style="max-width: 220px;" title="${escapeHtml(att.name)}">${escapeHtml(att.name)}</div>
                        <small class="text-muted fs-11">${sizeStr} &bull; <i class="ti ti-download"></i> Download</small>
                    </div>
                </a>
            `;
        });
        $('#detailAttachmentsTitle').text(`${msg.attachments.length} Attachment${msg.attachments.length > 1 ? 's' : ''}`);
        $('#detailAttachmentsList').html(attHtml);
        $('#detailAttachmentsBox').show();
    } else {
        $('#detailAttachmentsBox').hide();
    }

    // Update pagination & navigation arrows (< and >)
    if (currentMessages && currentMessages.length > 0) {
        const currIdx = currentMessages.findIndex(m => m.id == msg.id);
        const total = currentMessages.length;
        if (currIdx !== -1) {
            $('#detailPaginationText').text(`${currIdx + 1} of ${total}`);
            $('#detailPrevBtn').prop('disabled', currIdx <= 0);
            $('#detailNextBtn').prop('disabled', currIdx >= total - 1);
        } else {
            $('#detailPaginationText').text(`1 of 1`);
            $('#detailPrevBtn').prop('disabled', true);
            $('#detailNextBtn').prop('disabled', true);
        }
    } else {
        $('#detailPaginationText').text('');
        $('#detailPrevBtn').prop('disabled', true);
        $('#detailNextBtn').prop('disabled', true);
    }
}

// Close detail view & return to list (Gmail-style back)
function closeMessageDetail() {
    activeMessage = null;
    $('#mailDetailView').addClass('d-none');
    $('#mailListView').removeClass('d-none');
    const wrapper = document.getElementById('emailAppWrapper');
    if (wrapper) {
        wrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Gmail-style next/previous navigation
function navigateDetailMessage(direction) {
    if (!activeMessage || !currentMessages || currentMessages.length === 0) return;
    const currIdx = currentMessages.findIndex(m => m.id == activeMessage.id);
    if (currIdx === -1) return;
    const targetIdx = currIdx + direction;
    if (targetIdx >= 0 && targetIdx < currentMessages.length) {
        viewMessageDetail(currentMessages[targetIdx].id);
    }
}

// Mark current open email as unread and return to list
function markCurrentAsUnread() {
    if (!activeMessage) return;
    const msgId = activeMessage.id;
    $.post('api/email/messages.php', {
        action: 'mark_unread',
        ids: [msgId]
    }, function(res) {
        if (res.success) {
            const $row = $(`.email-row-item[data-id="${msgId}"]`);
            $row.addClass('unread');
            const currUnread = parseInt($('#badgeInboxCount').text()) || 0;
            const nextUnread = currUnread + 1;
            $('#badgeInboxCount').text(nextUnread);
            $('#navTopEmailBadge').text(nextUnread).removeClass('d-none');
            $('#navSidebarEmailBadge').text(nextUnread).removeClass('d-none');
            closeMessageDetail();
            showSyncToast('Marked as unread', 'info');
        }
    }, 'json');
}

// Print currently open message
function printCurrentMessage() {
    if (!activeMessage) return;
    const printWin = window.open('', '_blank', 'width=850,height=650');
    if (!printWin) {
        alert('Please allow popups to print email.');
        return;
    }
    printWin.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${escapeHtml(activeMessage.subject || 'Print Email')}</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; padding: 30px; color: #1e293b; line-height: 1.6; }
                .email-header { border-bottom: 2px solid #e2e8f0; padding-bottom: 16px; margin-bottom: 24px; }
                .email-title { font-size: 22px; font-weight: bold; margin-bottom: 12px; }
                .meta-row { font-size: 13px; color: #475569; margin-bottom: 4px; }
                .email-body { margin-top: 20px; font-size: 14px; }
                img { max-width: 100%; height: auto; }
            </style>
        </head>
        <body>
            <div class="email-header">
                <div class="email-title">${escapeHtml(activeMessage.subject || '(No Subject)')}</div>
                <div class="meta-row"><strong>From:</strong> ${escapeHtml(activeMessage.from_name)} &lt;${escapeHtml(activeMessage.from_email)}&gt;</div>
                <div class="meta-row"><strong>To:</strong> ${escapeHtml(activeMessage.to_emails || '')}</div>
                <div class="meta-row"><strong>Date:</strong> ${escapeHtml(activeMessage.date_received || activeMessage.date_sent || '')}</div>
            </div>
            <div class="email-body">
                ${activeMessage.body_html || nl2br(escapeHtml(activeMessage.body_text || ''))}
            </div>
        </body>
        </html>
    `);
    printWin.document.close();
    printWin.focus();
    setTimeout(function() {
        printWin.print();
        printWin.close();
    }, 400);
}

// Star toggle
function toggleStar(msgId, el) {
    const isStarred = $(el).hasClass('starred');
    const newAction = isStarred ? 'unstar' : 'star';

    $.post('api/email/messages.php', {
        action: newAction,
        ids: [msgId]
    }, function(res) {
        if (res.success) {
            if (newAction === 'star') {
                $(el).addClass('starred').html('<i class="ti ti-star-filled"></i>');
            } else {
                $(el).removeClass('starred').html('<i class="ti ti-star"></i>');
            }
        }
    }, 'json');
}

function toggleDetailStar() {
    if (!activeMessage) return;
    const btn = document.getElementById('detailStarBtn');
    toggleStar(activeMessage.id, btn);
}

// Bulk Actions
function bulkAction(action) {
    const selected = [];
    $('.msg-select-check:checked').each(function() {
        selected.push($(this).val());
    });

    if (selected.length === 0) {
        alert('Please select at least one email to perform this action.');
        return;
    }

    $.post('api/email/messages.php', {
        action: action,
        ids: selected
    }, function(res) {
        if (res.success) {
            loadMessages();
        } else {
            alert(res.error || 'Action failed');
        }
    }, 'json');
}

function toggleSelectAll(master) {
    $('.msg-select-check').prop('checked', $(master).is(':checked'));
}

// Open Composer
function openComposer(prefill = {}) {
    $('#composeEmailForm')[0].reset();
    $('#attachmentsPreviewContainer').empty();
    pendingAttachments = [];

    if (composeEditorInstance) {
        composeEditorInstance.setData(prefill.body || '');
    } else {
        $('#composeEditor').val(prefill.body || '');
    }

    if (prefill.to) $('#composeToInput').val(cleanRecipientEmails(prefill.to));
    if (prefill.cc) $('#composeCcInput').val(cleanRecipientEmails(prefill.cc));
    if (prefill.bcc) $('#composeBccInput').val(cleanRecipientEmails(prefill.bcc));
    if (prefill.subject) $('#composeSubjectInput').val(prefill.subject);

    const modalEl = document.getElementById('composeModal');
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.jQuery && typeof $(modalEl).modal === 'function') {
        $(modalEl).modal('show');
    }
}

// Quick reply & forward prefill
function replyCurrentMessage() {
    if (!activeMessage) return;
    const cleanTo = cleanRecipientEmails(activeMessage.from_email || activeMessage.from_name || '');
    const prefill = {
        to: cleanTo || activeMessage.from_email,
        subject: activeMessage.subject.startsWith('Re:') ? activeMessage.subject : 'Re: ' + activeMessage.subject,
        body: `<br><br><hr><p class="text-muted">On ${activeMessage.date_received || ''}, ${activeMessage.from_name} wrote:</p><blockquote>${activeMessage.body_html || ''}</blockquote>`
    };
    openComposer(prefill);
}

function forwardCurrentMessage() {
    if (!activeMessage) return;
    const prefill = {
        subject: activeMessage.subject.startsWith('Fwd:') ? activeMessage.subject : 'Fwd: ' + activeMessage.subject,
        body: `<br><br><hr><p class="text-muted">---------- Forwarded message ---------<br>From: ${activeMessage.from_name} &lt;${activeMessage.from_email}&gt;<br>Date: ${activeMessage.date_received || ''}<br>Subject: ${activeMessage.subject}</p><blockquote>${activeMessage.body_html || ''}</blockquote>`
    };
    openComposer(prefill);
}

function deleteCurrentMessage() {
    if (!activeMessage) return;
    window.AppConfirm('Move this message to trash?').then(function (ok) { if (ok) {
        $.post('api/email/messages.php', {
            action: 'move_trash',
            ids: [activeMessage.id]
        }, function(res) {
            closeMessageDetail();
            loadMessages();
        }, 'json');
    }
    });
}

// File Attachment handling
function handleFileSelection(input) {
    const files = input.files;
    const $preview = $('#attachmentsPreviewContainer');
    $preview.empty();

    for (let i = 0; i < files.length; i++) {
        const f = files[i];
        $preview.append(`
            <span class="attachment-card">
                <i class="ti ti-file text-primary"></i> ${escapeHtml(f.name)} (${Math.round(f.size/1024)} KB)
            </span>
        `);
    }
}

// Send Email
function handleSendEmail(e) {
    e.preventDefault();

    // Clean recipient addresses right before submission
    const toInput = document.getElementById('composeToInput');
    const ccInput = document.getElementById('composeCcInput');
    const bccInput = document.getElementById('composeBccInput');
    if (toInput) toInput.value = cleanRecipientEmails(toInput.value);
    if (ccInput) ccInput.value = cleanRecipientEmails(ccInput.value);
    if (bccInput) bccInput.value = cleanRecipientEmails(bccInput.value);

    const btn = document.getElementById('sendEmailSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Sending...`;

    const formData = new FormData(document.getElementById('composeEmailForm'));
    formData.set('to', toInput ? toInput.value : '');
    formData.set('cc', ccInput ? ccInput.value : '');
    formData.set('bcc', bccInput ? bccInput.value : '');

    if (composeEditorInstance) {
        formData.set('body_html', composeEditorInstance.getData());
    }

    $.ajax({
        url: 'api/email/send.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        dataType: 'json',
        success: function(res) {
            btn.disabled = false;
            btn.innerHTML = `<i class="ti ti-send"></i> <span>Send Email</span>`;

            if (res.success) {
                $('#composeModal').modal('hide');
                showSyncToast('✓ Email sent successfully!', 'success');
                // Reload list and update sidebar badge counts immediately
                loadMessages(1);
                // Also trigger sync in case the user emailed themselves
                setTimeout(function() {
                    syncMailbox(null, true, false);
                }, 1200);
            } else {
                alert('Failed to send email: ' + (res.error || 'Server error.'));
            }
        },
        error: function(xhr) {
            btn.disabled = false;
            btn.innerHTML = `<i class="ti ti-send"></i> <span>Send Email</span>`;
            alert('Server error while sending email.');
        }
    });
}

let isSyncing = false;

// Sync Mailbox (IMAP / POP3) - scoped to active account or all accounts
function syncMailbox(btn, silent = false, syncAll = false) {
    if (isSyncing) return;
    isSyncing = true;

    const $icons = $('#syncSpinner, #listRefreshSpinner');
    $icons.addClass('ti-spin');
    if (btn) btn.disabled = true;

    const params = {};
    if (syncAll) params.all = 1;
    if (currentAccountId > 0) params.account_id = currentAccountId;

    $.post('api/email/sync.php', params, function(res) {
        isSyncing = false;
        $icons.removeClass('ti-spin');
        if (btn) btn.disabled = false;

        if (res.success) {
            if (res.last_synced) {
                const parts = res.last_synced.split(' ');
                const timeOnly = parts.length > 1 ? parts[1].substring(0, 5) : '';
                $('#lastSyncedTimeText').text('Synced: ' + (timeOnly || 'Just now'));
            }
            if (res.synced_count > 0) {
                // NEVER disrupt the user if they are currently viewing or opening an email
                const isDetailActive = $('#mailDetailView').is(':visible');
                if (isDetailActive) {
                    loadAccounts(); // Only update badges in background
                } else {
                    loadMessages(1);
                    loadAccounts();
                }
                showSyncToast(`📥 Received ${res.synced_count} new email${res.synced_count > 1 ? 's' : ''}!`, 'success');
            } else {
                if (!silent) {
                    showSyncToast(res.message || 'Mailboxes are up to date.', 'info');
                }
                loadAccounts();
            }
        } else if (res.needs_config) {
            if (!silent) {
                window.AppConfirm(res.message + ' Would you like to configure your mailbox now?').then(function (ok) { if (ok) {
                    openAddAccountModal();
                }
                });
            }
        } else {
            if (!silent) {
                showSyncToast(res.error || 'Sync check complete.', 'info');
            }
        }
    }, 'json').fail(function() {
        isSyncing = false;
        $icons.removeClass('ti-spin');
        if (btn) btn.disabled = false;
        if (!silent) {
            showSyncToast('Sync took longer than expected and continues in the background.', 'info');
        }
    });
}

function showSyncToast(msg, type = 'success') {
    const bgClass = type === 'success' ? 'bg-success text-white' : (type === 'info' ? 'bg-primary text-white' : 'bg-warning text-dark');
    const toastHtml = `
        <div class="toast align-items-center ${bgClass} border-0 show shadow-lg mb-2" role="alert" style="border-radius: 10px;">
            <div class="d-flex">
                <div class="toast-body fs-13 py-2 px-3 fw-semibold">
                    ${msg}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close" onclick="$(this).closest('.toast').remove()"></button>
            </div>
        </div>
    `;
    let $container = $('#emailToastContainer');
    if (!$container.length) {
        $('body').append('<div id="emailToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;"></div>');
        $container = $('#emailToastContainer');
    }
    const $toast = $(toastHtml);
    $container.append($toast);
    setTimeout(function() {
        $toast.fadeOut(400, function() { $(this).remove(); });
    }, 4500);
}

// Render list of accounts in the Settings modal (Tab 1)
function renderAccountsSettingsList(accounts) {
    const $container = $('#accountsListCardsContainer');
    if (!accounts || accounts.length === 0) {
        $container.html(`
            <div class="text-center py-5 text-muted border rounded p-4 bg-light">
                <i class="ti ti-mail-off fs-1 d-block mb-2 text-secondary"></i>
                <h6 class="fw-bold">No Email Accounts Connected</h6>
                <p class="small text-muted mb-3">Connect your Gmail or business IMAP/POP3 email account to send and receive emails.</p>
                <button type="button" class="btn btn-primary btn-sm px-3 fw-bold rounded-pill" onclick="openAddAccountModal()">
                    <i class="ti ti-plus me-1"></i> Connect First Account
                </button>
            </div>
        `);
        return;
    }

    let html = '';
    accounts.forEach(acc => {
        const isGm = acc.account_type === 'gmail';
        const isPop = acc.account_type === 'pop3';
        const badgeType = isGm ? '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Gmail</span>' : (isPop ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">POP3</span>' : '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Custom IMAP</span>');
        const isDefault = acc.is_default == 1;
        const unread = parseInt(acc.unread_count) || 0;
        const total = parseInt(acc.total_inbox) || 0;
        const lastSync = acc.last_synced_at ? acc.last_synced_at : 'Never';

        html += `
            <div class="card border rounded-3 p-3 shadow-2xs">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 42px; height: 42px; background: ${isGm ? '#ea4335' : '#0284c7'}; font-size: 18px; flex-shrink: 0;">
                            ${isGm ? '<i class="ti ti-brand-google"></i>' : '<i class="ti ti-server"></i>'}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h6 class="fw-bold mb-0 text-dark fs-14">${escapeHtml(acc.account_name || acc.sender_name)}</h6>
                                ${badgeType}
                                ${isDefault ? '<span class="badge bg-success rounded-pill px-2 fs-10"><i class="ti ti-star-filled me-1"></i>Default</span>' : ''}
                            </div>
                            <div class="fs-12 text-muted mt-1">
                                <strong>${escapeHtml(acc.email_address)}</strong> &bull; Sender: <em>${escapeHtml(acc.sender_name)}</em>
                            </div>
                            <div class="fs-11 text-muted mt-1">
                                <span class="me-2"><i class="ti ti-inbox me-1 text-primary"></i>${total} emails (${unread} unread)</span>
                                <span><i class="ti ti-clock me-1 text-secondary"></i>Last synced: ${lastSync}</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <button type="button" class="btn btn-sm btn-light border px-2" onclick="syncMailboxForAccount(${acc.id}, this)" title="Sync this mailbox now">
                            <i class="ti ti-refresh"></i> Sync
                        </button>
                        ${!isDefault ? `
                            <button type="button" class="btn btn-sm btn-light border px-2" onclick="setDefaultAccount(${acc.id})" title="Set as primary default sender">
                                <i class="ti ti-star"></i> Set Default
                            </button>
                        ` : ''}
                        <button type="button" class="btn btn-sm btn-outline-primary px-2" onclick="openEditAccountModal(${acc.id})" title="Edit credentials">
                            <i class="ti ti-pencil"></i> Edit
                        </button>
                        ${accounts.length > 1 ? `
                            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="deleteAccount(${acc.id})" title="Remove account">
                                <i class="ti ti-trash"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });

    $container.html(html);
}

// Modal open/edit helpers
function openManageAccountsModal() {
    $('#emailSettingsModal').modal('show');
    $('#tab-accounts-btn').tab('show');
}

function openAddAccountModal() {
    $('#emailSettingsModal').modal('show');
    $('#emailSettingsForm')[0].reset();
    $('#settingsAccountId').val(0);
    $('#settingsAccountName').val('');
    $('#settingsSenderName').val('');
    $('#settingsEmailAddress').val('');
    $('#settingsPassword').val('').attr('placeholder', 'Enter password or App Password');
    $('#settingsIsDefault').prop('checked', connectedAccounts.length === 0);
    $('#accountFormHeading').html('<i class="ti ti-plus text-primary me-2"></i>Connect New Email Account');
    $('#tabSetupLabel').text('Add Account');
    toggleProviderFields('gmail');
    $('input[name="account_type"][value="gmail"]').prop('checked', true);
    $('#testConnResultBanner').hide();
    $('#tab-setup-btn').tab('show');
}

function openEditAccountModal(accountId) {
    const acc = connectedAccounts.find(a => a.id == accountId);
    if (!acc) return;

    $('#emailSettingsModal').modal('show');
    $('#settingsAccountId').val(acc.id);
    $('#settingsAccountName').val(acc.account_name || '');
    $('#settingsSenderName').val(acc.sender_name || '');
    $('#settingsEmailAddress').val(acc.email_address || '');
    $('#settingsPassword').val('').attr('placeholder', 'Leave blank to keep existing password');
    $('#settingsIsDefault').prop('checked', acc.is_default == 1);
    $('#settingsSmtpHost').val(acc.smtp_host || 'smtp.gmail.com');
    $('#settingsSmtpPort').val(acc.smtp_port || 587);
    $('#settingsSmtpEnc').val(acc.smtp_encryption || 'tls');
    $('#settingsIncomingHost').val(acc.incoming_host || 'imap.gmail.com');
    $('#settingsIncomingPort').val(acc.incoming_port || 993);
    $('#settingsIncomingEnc').val(acc.incoming_encryption || 'ssl');

    $('input[name="account_type"][value="' + acc.account_type + '"]').prop('checked', true);
    toggleProviderFields(acc.account_type);

    $('#accountFormHeading').html('<i class="ti ti-pencil text-primary me-2"></i>Edit Account (' + escapeHtml(acc.email_address) + ')');
    $('#tabSetupLabel').text('Edit Account');
    $('#testConnResultBanner').hide();
    $('#tab-setup-btn').tab('show');
}

function setDefaultAccount(accountId) {
    $.post('api/email/settings.php', {
        action: 'set_default',
        account_id: accountId
    }, function(res) {
        if (res.success) {
            showSyncToast('✓ Default account updated!', 'success');
            loadAccounts();
        } else {
            alert(res.error || 'Failed to update default account');
        }
    }, 'json');
}

function deleteAccount(accountId) {
    return window.AppConfirm('Are you sure you want to disconnect and delete this email account?').then(function (ok) { if (!ok) return;

    $.post('api/email/settings.php', {
        action: 'delete',
        account_id: accountId
    }, function(res) {
        if (res.success) {
            showSyncToast('✓ Account disconnected', 'success');
            if (currentAccountId == accountId) {
                currentAccountId = 0;
            }
            loadAccounts(function() {
                loadMessages(1);
            });
        } else {
            alert(res.error || 'Failed to delete account');
        }
    }, 'json');
    });
}

function syncMailboxForAccount(accountId, btn) {
    const origHtml = $(btn).html();
    $(btn).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    $.post('api/email/sync.php', { account_id: accountId }, function(res) {
        $(btn).prop('disabled', false).html(origHtml);
        if (res.success) {
            showSyncToast(res.message || 'Mailbox synced!', 'success');
            loadAccounts();
            if (currentAccountId === 0 || currentAccountId == accountId) {
                loadMessages(1);
            }
        } else {
            alert(res.error || 'Sync failed.');
        }
    }, 'json').fail(function() {
        $(btn).prop('disabled', false).html(origHtml);
        alert('Server error while syncing account.');
    });
}

// Populate Composer "From:" accounts dropdown
function populateComposeAccountsDropdown(accounts) {
    const $select = $('#composeFromAccountSelect');
    $select.empty();

    if (!accounts || accounts.length === 0) {
        $select.append('<option value="0">No account connected</option>');
        return;
    }

    let defaultId = 0;
    accounts.forEach(acc => {
        const isDef = acc.is_default == 1;
        if (isDef) defaultId = acc.id;
        $select.append(`
            <option value="${acc.id}">
                ${escapeHtml(acc.sender_name)} &lt;${escapeHtml(acc.email_address)}&gt; ${isDef ? '(Default)' : ''}
            </option>
        `);
    });

    if (currentAccountId > 0 && accounts.some(a => a.id === currentAccountId)) {
        $select.val(currentAccountId);
    } else if (defaultId > 0) {
        $select.val(defaultId);
    }
}

function onComposeAccountChanged(accountId) {
    // Optionally auto-update or notify user of signature change
}

// Populate Signature tab accounts dropdown
function populateSignatureAccountsDropdown(accounts) {
    const $select = $('#signatureAccountSelect');
    $select.empty();

    if (!accounts || accounts.length === 0) {
        $select.append('<option value="0">No account available</option>');
        return;
    }

    accounts.forEach(acc => {
        $select.append(`
            <option value="${acc.id}">
                ${escapeHtml(acc.account_name || acc.sender_name)} (${escapeHtml(acc.email_address)}) ${acc.is_default == 1 ? '- Default' : ''}
            </option>
        `);
    });

    const activeId = $select.val();
    if (activeId) {
        onSignatureAccountChanged(activeId);
    }
}

function onSignatureAccountChanged(accountId) {
    const acc = connectedAccounts.find(a => a.id == accountId);
    if (!acc) return;

    if (signatureEditorInstance) {
        signatureEditorInstance.setData(acc.signature || '');
    } else {
        $('#signatureEditor').val(acc.signature || '');
    }
    $('#autoAppendSignatureCheck').prop('checked', acc.auto_append_signature == 1);
}

// Toggle UI fields based on provider choice
function toggleProviderFields(type) {
    if (type === 'gmail') {
        $('#gmailHelpBox').show();
        $('#advancedServerBox').hide();
    } else {
        $('#gmailHelpBox').hide();
        $('#advancedServerBox').show();
        if (type === 'pop3') {
            $('#settingsIncomingPort').val(995);
            $('#settingsIncomingHost').attr('placeholder', 'pop.domain.com');
        } else {
            $('#settingsIncomingPort').val(993);
            $('#settingsIncomingHost').attr('placeholder', 'mail.domain.com');
        }
    }
}

// Save Settings Form (New or Edit Account)
function handleSaveSettings(e) {
    e.preventDefault();
    const btn = document.getElementById('saveAccountSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    const data = $(e.target).serialize() + '&action=save';

    $.post('api/email/settings.php', data, function(res) {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Save Account';

        if (res.success) {
            showSyncToast('✓ Email account saved successfully!', 'success');
            $('#emailSettingsModal').modal('hide');
            loadAccounts(function() {
                loadMessages(1);
            });
        } else {
            alert('Error: ' + (res.error || 'Failed to save account'));
        }
    }, 'json').fail(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Save Account';
        alert('Server error while saving account.');
    });
}

// Save Signature Form
function handleSaveSignature(e) {
    e.preventDefault();
    const accountId = $('#signatureAccountSelect').val();
    let sigContent = signatureEditorInstance ? signatureEditorInstance.getData() : $('#signatureEditor').val();
    const autoAppend = $('#autoAppendSignatureCheck').is(':checked') ? 1 : 0;

    const acc = connectedAccounts.find(a => a.id == accountId);

    $.post('api/email/settings.php', {
        action: 'save',
        account_id: accountId,
        signature: sigContent,
        auto_append_signature: autoAppend,
        account_name: acc ? acc.account_name : '',
        account_type: acc ? acc.account_type : 'gmail',
        sender_name: acc ? acc.sender_name : '',
        email_address: acc ? acc.email_address : ''
    }, function(res) {
        if (res.success) {
            showSyncToast('✓ Signature updated for ' + (acc ? acc.email_address : 'account'), 'success');
            $('#emailSettingsModal').modal('hide');
            loadAccounts();
        } else {
            alert('Error saving signature: ' + (res.error || ''));
        }
    }, 'json');
}

// Test Connection
function testEmailConnection(btn) {
    const $banner = $('#testConnResultBanner');
    $banner.removeClass('alert-success alert-danger').addClass('alert-info').text('Testing connection with server...').show();
    btn.disabled = true;

    $.post('api/email/settings.php', {
        action: 'test',
        account_id: $('#settingsAccountId').val(),
        email_address: $('#settingsEmailAddress').val(),
        smtp_password: $('#settingsPassword').val(),
        smtp_host: $('#settingsSmtpHost').val(),
        smtp_port: $('#settingsSmtpPort').val(),
        smtp_encryption: $('#settingsSmtpEnc').val()
    }, function(res) {
        btn.disabled = false;
        if (res.success) {
            $banner.removeClass('alert-info alert-danger').addClass('alert-success').html('<i class="ti ti-check me-1"></i> ' + res.message);
        } else {
            $banner.removeClass('alert-info alert-success').addClass('alert-danger').html('<i class="ti ti-alert-triangle me-1"></i> ' + res.error);
        }
    }, 'json').fail(function() {
        btn.disabled = false;
        $banner.removeClass('alert-info').addClass('alert-danger').text('Connection test failed. Check host and port.');
    });
}

function handleEmailSearch(e) {
    if (e.key === 'Enter' || e.keyCode === 13) {
        loadMessages(1);
    }
}

// Utility Helpers
function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function nl2br(str) {
    if (!str) return '';
    return str.replace(/\n/g, '<br>');
}

function formatDateShort(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(' ', 'T'));
    if (isNaN(d.getTime())) return dateStr;
    const now = new Date();
    if (d.toDateString() === now.toDateString()) {
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
    return d.toLocaleDateString([], { month: 'short', day: 'numeric' });
}
</script>

<?php include_once 'inc/footer.php'; ?>
