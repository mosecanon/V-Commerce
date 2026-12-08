<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_team_chat');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Ensure room column exists
try {
    $cols = $pdo->query("SHOW COLUMNS FROM chat_messages LIKE 'room'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE chat_messages ADD COLUMN room VARCHAR(100) DEFAULT 'general' AFTER receiver_id");
    }
} catch (Exception $e) {}

// Handle new message BEFORE HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    requirePermission('send_team_chat');
    $commCheck = EntitlementService::canUseCommunication($tenant_id, true);
    if (!$commCheck['allowed']) {
        header('Location: ' . url('team-chat') . '?error=' . urlencode($commCheck['message']) . '&upgrade=1&feature=communication');
        exit;
    }
    $rName = trim($_POST['room'] ?? 'general');
    $pdo->prepare("INSERT INTO chat_messages (tenant_id, sender_id, room, message, created_at) VALUES (?,?,?,?,NOW())")
        ->execute([$tenant_id, $user_id, $rName, trim($_POST['message'])]);
    header('Location: ' . url('team-chat') . '?room=' . urlencode($rName) . '#bottom');
    exit;
}

// Now include navigation and HTML
include_once 'inc/navigation.php';

$room = $_GET['room'] ?? 'general';

// If viewing announcements, auto-mark all announcements as read for this user
if ($room === 'announcements' && $user_id > 0) {
    try {
        $pdo->prepare("
            INSERT IGNORE INTO chat_announcement_reads (tenant_id, user_id, message_id)
            SELECT ?, ?, id FROM chat_messages 
            WHERE tenant_id = ? AND room = 'announcements'
        ")->execute([$tenant_id, $user_id, $tenant_id]);
    } catch (Exception $e) {}
}

// Query counts per room
$channelCounts = [];
try {
    $cStmt = $pdo->prepare("SELECT room, COUNT(*) as cnt FROM chat_messages WHERE tenant_id = ? GROUP BY room");
    $cStmt->execute([$tenant_id]);
    while ($row = $cStmt->fetch(PDO::FETCH_ASSOC)) {
        $channelCounts[$row['room'] ?? 'general'] = (int)$row['cnt'];
    }
} catch (Exception $e) {}

// Unread announcement count for this user
$unreadAnnounceCount = 0;
if ($user_id > 0) {
    try {
        $uStmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM chat_messages m 
            WHERE m.tenant_id = ? 
              AND m.room = 'announcements'
              AND m.id NOT IN (SELECT message_id FROM chat_announcement_reads WHERE user_id = ?)
        ");
        $uStmt->execute([$tenant_id, $user_id]);
        $unreadAnnounceCount = (int)$uStmt->fetchColumn();
    } catch (Exception $e) {}
}

// Fetch latest unread announcement for top alert banner
$latestAnnouncement = null;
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
            LIMIT 1
        ");
        $aStmt->execute([$tenant_id, $user_id]);
        $latestAnnouncement = $aStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

try {
    $stmt = $pdo->prepare("
        SELECT m.*, u.name AS sender_name 
        FROM chat_messages m 
        LEFT JOIN users u ON m.sender_id = u.id 
        WHERE m.tenant_id = ? AND (m.room = ? OR m.room IS NULL)
        ORDER BY m.created_at ASC 
        LIMIT 100
    ");
    $stmt->execute([$tenant_id, $room]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $messages = []; }
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4 class="fw-bold" style="font-size:24px;">Team Chat & Announcements</h4>
        <h6>Real-time Team Communication & Company Announcements</h6>
      </div>
    </div>

<?php 
$commCheck = EntitlementService::canUseCommunication($tenant_id, true);
?>
<?php if (!$commCheck['allowed']): ?>
<div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm border-0" role="alert" style="border-radius: 12px; border-left: 5px solid #f59e0b !important; background: #fffbeb;">
  <div class="d-flex align-items-center">
    <i class="ti ti-lock fs-24 text-warning me-3 flex-shrink-0"></i>
    <div>
      <h6 class="mb-1 fw-bold text-dark">Communication Access Period Ended</h6>
      <p class="mb-0 text-muted fs-13">Communication tools are available on paid plans. Upgrade your V-Commerce plan to continue team messaging and announcements.</p>
    </div>
  </div>
  <a href="<?= url('subscription') ?>" class="btn btn-warning text-dark fw-bold btn-sm px-3 shadow-sm"><i class="ti ti-crown me-1"></i>Upgrade Plan</a>
</div>
<?php elseif (!empty($commCheck['trial_status']['is_trial'])): ?>
  <?php if (!empty($commCheck['trial_status']['just_activated'])): ?>
  <div class="alert alert-info alert-dismissible fade show p-3 mb-3 border-0 shadow-sm" style="border-radius: 12px; background: #eff6ff;">
    <i class="ti ti-sparkles me-2 text-primary"></i><strong>Communication trial started!</strong> You have <?= (int)($commCheck['limit'] ?? (class_exists('EntitlementService') ? EntitlementService::getTrialDays() : 30)) ?> days of introductory access to explore team communication.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php else: ?>
  <div class="alert alert-light border d-flex align-items-center justify-content-between p-2 px-3 mb-3" style="border-radius: 10px;">
    <span class="fs-13 text-secondary"><i class="ti ti-clock me-1 text-primary"></i>Communication Trial: <strong><?= $commCheck['remaining'] ?> days remaining</strong></span>
    <a href="<?= url('subscription') ?>" class="btn btn-outline-primary btn-sm py-1 fs-12">Upgrade Plan</a>
  </div>
  <?php endif; ?>
<?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body p-0">
        <div class="row g-0" style="height:74vh; border-radius:8px; overflow:hidden;">
          <!-- Rooms sidebar -->
          <div class="col-md-3 border-end bg-light d-flex flex-column">
            <div class="p-3 fw-bold border-bottom text-uppercase small text-muted d-flex align-items-center justify-content-between">
              <span><i class="ti ti-hash me-1"></i> Channels</span>
              <span class="badge bg-secondary rounded-pill"><?= array_sum($channelCounts) ?> msgs</span>
            </div>
            <ul class="list-group list-group-flush flex-grow-1 overflow-auto">
              <?php 
              $channelList = ['general', 'announcements', 'sales', 'support', 'hr', 'management'];
              foreach ($channelList as $r): 
                $cnt = $channelCounts[$r] ?? 0;
                $isAnnounce = ($r === 'announcements');
              ?>
              <li class="list-group-item list-group-item-action <?= $room == $r ? 'active' : '' ?> py-2 px-3">
                <a href="<?= url('team-chat') ?>?room=<?= $r ?>" class="text-decoration-none d-flex align-items-center justify-content-between <?= $room == $r ? 'text-white fw-bold' : 'text-dark' ?>">
                  <span class="d-flex align-items-center">
                    <i class="ti <?= $isAnnounce ? 'ti-speakerphone text-warning' : 'ti-hash' ?> me-2 fs-16"></i> 
                    <?= htmlspecialchars(ucfirst($r)) ?>
                  </span>
                  <?php if ($cnt > 0): ?>
                    <span class="badge <?= $isAnnounce ? ($room == $r ? 'bg-white text-danger fw-bold' : 'bg-danger') : ($room == $r ? 'bg-white text-primary fw-bold' : 'bg-secondary') ?> rounded-pill" style="font-size:11px;">
                      <?= $cnt ?>
                    </span>
                  <?php endif; ?>
                </a>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <!-- Chat area -->
          <div class="col-md-9 d-flex flex-column bg-white">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-white shadow-sm">
              <div class="d-flex align-items-center">
                <div class="rounded-circle <?= $room === 'announcements' ? 'bg-warning bg-opacity-10 text-warning' : 'bg-primary bg-opacity-10 text-primary' ?> p-2 me-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                  <i class="ti <?= $room === 'announcements' ? 'ti-speakerphone' : 'ti-hash' ?> fs-3"></i>
                </div>
                <div>
                  <h4 class="mb-0 fw-bolder text-capitalize" style="font-size:20px; color:#176FB8;">
                    <?= $room === 'announcements' ? '<span class="text-danger"><i class="ti ti-speakerphone me-1"></i> Announcements</span>' : '#' . htmlspecialchars((string)$room) ?>
                  </h4>
                  <small class="text-muted" style="font-size:12px;">
                    <?= $room === 'announcements' ? 'Broadcast company news, alerts and updates to all staff' : 'Active Discussion Channel' ?>
                  </small>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-2">
                  <i class="ti ti-messages me-1"></i> <?= count($messages) ?> Messages
                </span>
              </div>
            </div>

            <!-- Pin Announcement Notice at the top of chat -->
            <?php if (!empty($latestAnnouncement) && $room !== 'announcements'): ?>
            <div class="p-3 pb-0">
              <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center m-0" role="alert" style="border-left: 5px solid #f59e0b !important; background: #fffbeb;">
                <div class="p-2 bg-warning text-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width:36px;height:36px;flex-shrink:0;">
                  <i class="ti ti-speakerphone fs-18"></i>
                </div>
                <div class="flex-grow-1" style="min-width:0;">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
                    <strong class="text-dark" style="font-size:13px;">Latest Announcement &bull; <?= htmlspecialchars($latestAnnouncement['sender_name'] ?? 'Admin') ?></strong>
                    <small class="text-muted" style="font-size:11px;"><?= date('M d, Y H:i', strtotime($latestAnnouncement['created_at'])) ?></small>
                  </div>
                  <div class="text-dark mt-1 text-truncate" style="font-size:12px;"><?= htmlspecialchars($latestAnnouncement['message']) ?></div>
                </div>
                <a href="<?= url('team-chat') ?>?room=announcements" class="btn btn-xs btn-warning text-dark fw-bold ms-3 text-nowrap">
                  View Notice <i class="ti ti-arrow-right ms-1"></i>
                </a>
              </div>
            </div>
            <?php endif; ?>

            <div class="flex-grow-1 p-3 overflow-auto" style="background:#f8f9fa;">
              <?php if (empty($messages)): ?>
                <div class="text-center text-muted py-5">
                  <i class="ti <?= $room === 'announcements' ? 'ti-speakerphone' : 'ti-messages' ?> fs-1 d-block mb-2 text-primary opacity-50"></i>
                  <h6>Welcome to <?= $room === 'announcements' ? 'Announcements' : '#' . htmlspecialchars($room) ?></h6>
                  <p class="small"><?= $room === 'announcements' ? 'No company announcements posted yet.' : 'Start the conversation with your team!' ?></p>
                </div>
              <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                <div class="d-flex mb-3 <?= $msg['sender_id'] == $user_id ? 'flex-row-reverse' : '' ?>">
                  <div class="rounded-circle <?= $room === 'announcements' ? 'bg-danger' : 'bg-primary' ?> d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width:36px;height:36px;">
                    <span class="text-white fw-bold" style="font-size:13px;"><?= strtoupper(substr($msg['sender_name'] ?? 'U', 0, 1)) ?></span>
                  </div>
                  <div class="mx-2 <?= $msg['sender_id'] == $user_id ? 'text-end' : '' ?>" style="max-width:70%;">
                    <div class="text-muted mb-1" style="font-size:11px;">
                      <?= htmlspecialchars((string)($msg['sender_name'] ?? 'Team Member')) ?> &bull; <?= date('M d, H:i', strtotime($msg['created_at'])) ?>
                      <?php if ($room === 'announcements'): ?>
                        <span class="badge bg-danger ms-1" style="font-size:9px;">Official</span>
                      <?php endif; ?>
                    </div>
                    <div class="p-2 px-3 rounded shadow-sm <?= $msg['sender_id'] == $user_id ? 'bg-primary text-white' : ($room === 'announcements' ? 'bg-white border border-danger border-opacity-25' : 'bg-white border') ?>" style="display:inline-block; text-align:left;">
                      <?= nl2br(htmlspecialchars((string)$msg['message'])) ?>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php endif; ?>
              <div id="bottom"></div>
            </div>
            <!-- Input -->
            <div class="border-top p-3 bg-white">
              <?php if (hasPermission('send_team_chat')): ?>
              <form method="POST" class="d-flex gap-2">
                <input type="hidden" name="room" value="<?= htmlspecialchars($room) ?>">
                <input type="text" name="message" class="form-control" placeholder="Type a message in #<?= htmlspecialchars($room) ?>..." required autocomplete="off">
                <button type="submit" class="btn btn-primary px-4"><i class="ti ti-send me-1"></i> Send</button>
              </form>
              <?php else: ?>
              <div class="text-center text-muted py-2 small">
                <i class="ti ti-lock me-1"></i> You do not have permission to post messages in this channel.
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
window.addEventListener('DOMContentLoaded', function() {
    var b = document.getElementById('bottom');
    if (b) b.scrollIntoView({ behavior: 'smooth' });
});
</script>
<?php include_once 'inc/footer.php'; ?>
