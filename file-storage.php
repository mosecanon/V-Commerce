<?php
include_once 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
requirePermission('read_file_storage');
global $pdo, $connection;
$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? 0);

$upload_dir = 'uploads/files/';
if (!is_dir($upload_dir)) @mkdir($upload_dir, 0777, true);

// Handle file upload BEFORE HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_upload'])) {
    requirePermission('upload_file_storage');
    $file = $_FILES['file_upload'];
    if ($file['error'] === 0) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','gif','zip','txt','csv','ppt','pptx'];
        if (in_array($ext, $allowed)) {
            // Check storage entitlement (Free limit: 15 MB)
            $storeCheck = EntitlementService::canUploadFile($tenant_id, (float)$file['size']);
            if (!$storeCheck['allowed']) {
                header('Location: ' . url('file-storage') . '?error=' . urlencode($storeCheck['message']) . '&upgrade=1&feature=storage');
                exit;
            }

            $fname = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            move_uploaded_file($file['tmp_name'], $upload_dir . $fname);
            try {
                $ins = $pdo->prepare("INSERT INTO file_storage (tenant_id, uploaded_by, original_name, stored_name, file_type, file_size, description) VALUES (?,?,?,?,?,?,?)");
                $ins->execute([$tenant_id, $user_id, $file['name'], $fname, $ext, $file['size'], $_POST['description'] ?? '']);
            } catch (Exception $e) {
                // Table auto-created
            }
            header('Location: ' . url('file-storage') . '?uploaded=1');
            exit;
        } else {
            header('Location: ' . url('file-storage') . '?error=' . urlencode('Invalid file type'));
            exit;
        }
    }
}

// Delete file handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file_id'])) {
    requirePermission('delete_file_storage');
    $fid = (int)$_POST['delete_file_id'];
    try {
        $del = $pdo->prepare("SELECT stored_name FROM file_storage WHERE id = ? AND tenant_id = ?");
        $del->execute([$fid, $tenant_id]);
        $stored = $del->fetchColumn();
        if ($stored && file_exists($upload_dir . $stored)) {
            @unlink($upload_dir . $stored);
        }
        $pdo->prepare("DELETE FROM file_storage WHERE id = ? AND tenant_id = ?")->execute([$fid, $tenant_id]);
    } catch (Exception $e) {}
    header('Location: ' . url('file-storage') . '?deleted=1');
    exit;
}

// Now include navigation and HTML
include_once 'inc/navigation.php';

try {
    $stmt = $pdo->prepare("SELECT fs.*, u.name AS uploader FROM file_storage fs LEFT JOIN users u ON fs.uploaded_by = u.id WHERE fs.tenant_id = ? ORDER BY fs.created_at DESC");
    $stmt->execute([$tenant_id]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $files = []; }

$icon_map = [
    'pdf'=>'ti-file-type-pdf text-danger',
    'doc'=>'ti-file-type-doc text-primary',
    'docx'=>'ti-file-type-doc text-primary',
    'xls'=>'ti-file-type-xls text-success',
    'xlsx'=>'ti-file-type-xls text-success',
    'jpg'=>'ti-photo text-warning',
    'jpeg'=>'ti-photo text-warning',
    'png'=>'ti-photo text-info',
    'zip'=>'ti-file-zip text-secondary',
    'csv'=>'ti-file-spreadsheet text-success'
];
?>
<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>File Storage</h4>
        <h6>Manage Company Documents &amp; Files</h6>
      </div>
      <div class="page-btn">
        <?php if (hasPermission('upload_file_storage')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
          <i class="ti ti-upload me-1"></i> Upload File
        </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (isset($_GET['uploaded'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ti ti-check me-2"></i> File uploaded successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="ti ti-info-circle me-2"></i> File removed.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="ti ti-alert-circle me-2"></i> <?= htmlspecialchars((string)$_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Repository Files (<?= count($files) ?>)</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <?php if (empty($files)): ?>
          <div class="col-12 text-center text-muted py-5">
            <i class="ti ti-cloud-upload fs-1 d-block mb-2 text-muted"></i>
            <h6>No files uploaded yet</h6>
            <p class="small">Click "Upload File" to store company documents, contracts, and spreadsheets.</p>
          </div>
          <?php else: ?>
          <?php foreach ($files as $f): ?>
          <div class="col-md-3 col-sm-4 col-6">
            <div class="card border text-center h-100 shadow-sm">
              <div class="card-body py-3 d-flex flex-column justify-content-between">
                <div>
                  <i class="ti <?= $icon_map[$f['file_type']] ?? 'ti-file text-primary' ?> fs-1 mb-2 d-block"></i>
                  <div class="text-truncate fw-bold mb-1" title="<?= htmlspecialchars((string)$f['original_name']) ?>"><?= htmlspecialchars((string)$f['original_name']) ?></div>
                  <div class="text-muted" style="font-size:11px;"><?= strtoupper((string)$f['file_type']) ?> &bull; <?= round(($f['file_size'] ?? 0)/1024, 1) ?> KB</div>
                  <div class="text-muted" style="font-size:11px;"><?= date('d M Y', strtotime($f['created_at'])) ?></div>
                </div>
                <div class="d-flex justify-content-center gap-2 mt-3">
                  <a href="<?= $upload_dir . $f['stored_name'] ?>" class="btn btn-sm btn-outline-primary" target="_blank" download title="Download"><i class="ti ti-download"></i></a>
                  <?php if (hasPermission('delete_file_storage')): ?>
                  <form method="POST" action="<?= url('file-storage') ?>" style="display:inline;" onsubmit="return confirm('Delete this file?');">
                    <input type="hidden" name="delete_file_id" value="<?= $f['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="ti ti-trash"></i></button>
                  </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload File</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= url('file-storage') ?>" enctype="multipart/form-data">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Select File *</label>
            <input type="file" name="file_upload" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip,.txt,.csv,.ppt,.pptx">
            <small class="text-muted">Supported: PDF, DOC, XLS, Images, ZIP, CSV, PPT</small>
          </div>
          <div class="mb-3">
            <label class="form-label">Description / Tags</label>
            <textarea name="description" class="form-control" rows="2" placeholder="Optional description..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="ti ti-upload me-1"></i> Upload</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include_once 'inc/footer.php'; ?>
