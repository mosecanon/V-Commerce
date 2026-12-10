<?php
$pageTitle = 'Customer Messages';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$messages = [];
try {
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $messages = []; }

function saTimeAgo($ts) {
    $diff = time() - strtotime($ts);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}
$grads = ['linear-gradient(135deg,#4f46e5,#06b6d4)', 'linear-gradient(135deg,#059669,#34d399)', 'linear-gradient(135deg,#d97706,#f59e0b)', 'linear-gradient(135deg,#db2777,#f43f5e)', 'linear-gradient(135deg,#0891b2,#22d3ee)'];
?>

<div class="sa-content-wrapper">
    <div class="sa-page-head d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <span class="sa-eyebrow"><i class="ti ti-mailbox"></i> Inbox · Platform</span>
            <h3><i class="ti ti-mail"></i>Customer Messages</h3>
            <p>Every enquiry sent through the public V-Commerce channels lands here — the heart sees it first.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="sa-pill"><i class="ti ti-mail-opened"></i> <?= number_format((int)$intel['contact_messages_total']) ?> total</span>
            <span class="sa-pill amber"><i class="ti ti-clock"></i> <?= number_format((int)$intel['contact_messages_today']) ?> today</span>
            <span class="sa-pill green"><i class="ti ti-calendar-week"></i> <?= number_format((int)$intel['contact_messages_7d']) ?> this week</span>
        </div>
    </div>

    <?php if (empty($messages)): ?>
        <div class="sa-card sa-empty">
            <div class="ico"><i class="ti ti-mail-check"></i></div>
            <h5 class="fw-bold mb-1">Inbox Zero</h5>
            <p class="mb-0">No customer messages have arrived yet. New enquiries will appear here instantly.</p>
        </div>
    <?php else: ?>
        <?php foreach ($messages as $i => $m): ?>
            <?php $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $m['name'] ?? 'U') ?: 'U', 0, 2)); ?>
            <article class="sa-msg sa-rise" style="animation-delay:<?= min($i * 0.04, 0.5) ?>s">
                <div class="d-flex align-items-start gap-3 flex-wrap">
                    <span class="sa-tenant-ava" style="--ava-grad:<?= $grads[$i % count($grads)] ?>"><?= htmlspecialchars($initials) ?></span>
                    <div class="flex-grow-1" style="min-width:min(100%,280px)">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <strong style="color:var(--sa-text);font-size:16px"><?= htmlspecialchars($m['name']) ?></strong>
                            <span class="sa-pill"><?= htmlspecialchars($m['subject'] ?: 'General enquiry') ?></span>
                            <?php if (date('Y-m-d', strtotime($m['created_at'])) === date('Y-m-d')): ?><span class="sa-pill amber">New today</span><?php endif; ?>
                        </div>
                        <div class="small" style="color:var(--sa-text-2)">
                            <i class="ti ti-mail me-1"></i><?= htmlspecialchars($m['email'] ?: 'No email') ?>
                            <?php if (!empty($m['phone'])): ?> &nbsp;·&nbsp; <i class="ti ti-phone me-1"></i><?= htmlspecialchars($m['phone']) ?><?php endif; ?>
                            &nbsp;·&nbsp; <?= saTimeAgo($m['created_at']) ?> (<?= date('M d, Y · H:i', strtotime($m['created_at'])) ?>)
                        </div>
                        <div class="sa-msg-body mt-2"><?= htmlspecialchars(mb_strimwidth($m['message'] ?? '', 0, 420, '…')) ?></div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php if (!empty($m['email'])): ?><a class="btn btn-primary btn-sm" href="mailto:<?= htmlspecialchars($m['email']) ?>?subject=Re:%20<?= urlencode($m['subject'] ?: 'Your enquiry') ?>"><i class="ti ti-reply me-1"></i>Reply</a><?php endif; ?>
                        <?php if (!empty($m['phone'])): ?><a class="btn btn-light btn-sm border" href="tel:<?= htmlspecialchars($m['phone']) ?>"><i class="ti ti-phone me-1"></i>Call</a><?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
