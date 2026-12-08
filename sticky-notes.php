<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_sticky_notes');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

// Handle note POST before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        requirePermission('delete_sticky_notes');
        $delId = (int)$_POST['delete_id'];
        $pdo->prepare("DELETE FROM sticky_notes WHERE id = ? AND tenant_id = ?")->execute([$delId, $tenant_id]);
    } elseif (!empty($_POST['note_content'])) {
        requirePermission('create_sticky_notes');
        $pdo->prepare("INSERT INTO sticky_notes (tenant_id, user_id, title, content, color, created_at) VALUES (?,?,?,?,?,NOW())")
            ->execute([
                $tenant_id,
                $user_id,
                $_POST['title'] ?? 'Note',
                trim($_POST['note_content']),
                $_POST['color'] ?? 'warning'
            ]);
    }
    header('Location: ' . url('sticky-notes'));
    exit;
}

// Now include navigation and HTML
include_once 'inc/navigation.php';

try {
    $stmt = $pdo->prepare("SELECT * FROM sticky_notes WHERE tenant_id = ? ORDER BY created_at DESC");
    $stmt->execute([$tenant_id]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $notes = []; }

$note_colors = [
    'warning'   => ['bg'=>'#fff8e1', 'border'=>'#ffc107', 'title'=>'#b78103'],
    'info'      => ['bg'=>'#e1f5fe', 'border'=>'#03a9f4', 'title'=>'#0277bd'],
    'success'   => ['bg'=>'#e8f5e9', 'border'=>'#4caf50', 'title'=>'#2e7d32'],
    'danger'    => ['bg'=>'#ffebee', 'border'=>'#f44336', 'title'=>'#c62828'],
    'primary'   => ['bg'=>'#e3f2fd', 'border'=>'#2196f3', 'title'=>'#1565c0'],
    'secondary' => ['bg'=>'#f5f5f5', 'border'=>'#9e9e9e', 'title'=>'#616161']
];
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Sticky Notes</h4>
        <h6>Quick Reminders &amp; Personal Notes</h6>
      </div>
      <div class="page-btn">
        <?php if (hasPermission('create_sticky_notes')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNoteModal">
          <i class="ti ti-plus me-1"></i> Add Note
        </button>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3">
      <?php if (empty($notes)): ?>
      <div class="col-12 text-center text-muted py-5">
        <i class="ti ti-notes fs-1 d-block mb-2 text-warning"></i>
        <h6>No notes created yet</h6>
        <p class="small">Click "Add Note" to pin your reminders, quick tasks, or ideas.</p>
      </div>
      <?php else: ?>
      <?php foreach ($notes as $n): ?>
      <?php $c = $note_colors[$n['color']] ?? $note_colors['warning']; ?>
      <div class="col-md-3 col-sm-4 col-6">
        <div class="card h-100 shadow-sm border-0" style="background:<?= $c['bg'] ?>; border-left: 5px solid <?= $c['border'] ?> !important; border-radius: 8px;">
          <div class="card-body p-3 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex justify-content-between align-items-start mb-2">
                <strong style="color:<?= $c['title'] ?>; font-size:15px;"><?= htmlspecialchars((string)($n['title'] ?? 'Note')) ?></strong>
                <?php if (hasPermission('delete_sticky_notes')): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this note?');">
                  <input type="hidden" name="delete_id" value="<?= $n['id'] ?>">
                  <button type="submit" class="btn btn-sm p-0 border-0 text-danger opacity-75" title="Delete"><i class="ti ti-x fs-16"></i></button>
                </form>
                <?php endif; ?>
              </div>
              <p style="font-size:13px; color:#333; white-space:pre-wrap; margin-bottom: 12px;"><?= htmlspecialchars((string)$n['content']) ?></p>
            </div>
            <div class="border-top pt-2" style="border-color: rgba(0,0,0,0.08) !important;">
              <small class="text-muted" style="font-size:11px;"><i class="ti ti-clock me-1"></i><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></small>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Add Note Modal -->
<div class="modal fade" id="addNoteModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">New Sticky Note</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" placeholder="Note title...">
          </div>
          <div class="mb-3">
            <label class="form-label">Content *</label>
            <textarea name="note_content" class="form-control" rows="5" required placeholder="Write your note here..."></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Note Color</label>
            <select name="color" class="form-select">
              <option value="warning">Yellow</option>
              <option value="info">Blue</option>
              <option value="success">Green</option>
              <option value="danger">Red</option>
              <option value="primary">Dark Blue</option>
              <option value="secondary">Grey</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Note</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
