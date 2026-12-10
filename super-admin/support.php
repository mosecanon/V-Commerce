<?php
$pageTitle = 'Support Tickets';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/../inc/csrf.php';

$saName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Super Admin';

/* --- Status-only updates (chat replies go through ajax/support_chat.php) --- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'update_ticket')) {
    if (!vc_csrf_check()) {
        $_SESSION['sa_flash_error'] = 'Security check failed. Please reload and try again.';
        header('Location: ' . saUrl('support')); exit;
    }
    $ticketId = (int)($_POST['ticket_id'] ?? 0);
    $status   = in_array($_POST['status'] ?? '', ['open', 'in_progress', 'resolved', 'closed'], true) ? $_POST['status'] : 'open';
    $reply    = trim((string)($_POST['admin_reply'] ?? ''));

    if ($ticketId > 0) {
        if ($reply !== '') {
            $pdo->prepare("UPDATE support_tickets SET status = ?, admin_reply = ?, replied_by = ?, replied_at = NOW() WHERE id = ?")
                ->execute([$status, $reply, $saName, $ticketId]);
        } else {
            $pdo->prepare("UPDATE support_tickets SET status = ? WHERE id = ?")
                ->execute([$status, $ticketId]);
        }
        $_SESSION['sa_flash_success'] = 'Ticket #' . $ticketId . ' updated. The business will see your reply in their Support Centre.';
    }
    header('Location: ' . saUrl('support') . '#ticket-' . $ticketId);
    exit;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$counts = ['open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0, 'total' => 0];
try {
    foreach ($pdo->query("SELECT status, COUNT(*) c FROM support_tickets GROUP BY status")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $counts[$r['status']] = (int)$r['c'];
        $counts['total'] += (int)$r['c'];
    }
} catch (Throwable $e) {}

$flashSuccess = $_SESSION['sa_flash_success'] ?? null;
$flashError   = $_SESSION['sa_flash_error'] ?? null;
unset($_SESSION['sa_flash_success'], $_SESSION['sa_flash_error']);
?>

<div class="sa-content-wrapper">
    <div class="sa-page-head d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <span class="sa-eyebrow"><i class="ti ti-life-buoy"></i> Support · Platform</span>
            <h3><i class="ti ti-headset"></i>Support Tickets</h3>
            <p>Live conversations from business staff inside V-Commerce. Replies appear in their Support Centre instantly — and unread replies notify them in the top bar.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="sa-pill amber"><i class="ti ti-clock"></i> <?= (int)$counts['open'] ?> open</span>
            <span class="sa-pill"><i class="ti ti-progress"></i> <?= (int)$counts['in_progress'] ?> in progress</span>
            <span class="sa-pill green"><i class="ti ti-check"></i> <?= (int)$counts['resolved'] ?> resolved</span>
            <span class="sa-pill"><?= (int)$counts['total'] ?> total</span>
        </div>
    </div>

    <?php if ($flashSuccess): ?><div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div><?php endif; ?>
    <?php if ($flashError): ?><div class="alert alert-danger"><?= htmlspecialchars($flashError) ?></div><?php endif; ?>

    <style>
        /* Chat — normal messenger feel: mine right (blue), theirs left (neutral).
           Rows constrain bubbles (max-width + min-width:0) so nothing can overflow. */
        .sa-chat-messages{height:440px;overflow-y:auto;padding:16px 14px;background:var(--sa-surface-2);border:1px solid var(--sa-border);border-radius:12px;display:flex;flex-direction:column;gap:2px}
        .sa-chat-messages::-webkit-scrollbar{width:5px}
        .sa-chat-messages::-webkit-scrollbar-thumb{background:rgba(99,102,241,.35);border-radius:4px}
        .sa-chat-day{text-align:center;margin:14px 0 8px}
        .sa-chat-day span{display:inline-block;background:var(--sa-surface-3);color:var(--sa-text-2);font-size:11px;font-weight:650;padding:3px 12px;border-radius:999px}
        .sa-chat-msg{display:flex;align-items:flex-end;gap:8px;max-width:78%;margin-top:2px}
        .sa-chat-msg.mine{align-self:flex-end;flex-direction:row-reverse}
        .sa-chat-msg.theirs{align-self:flex-start}
        .sa-chat-msg.grouped{margin-top:1px}
        .sa-chat-msg:not(.grouped){margin-top:10px}
        .sa-chat-ava{width:30px;height:30px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:#fff;background:linear-gradient(135deg,#4f46e5,#06b6d4)}
        .sa-chat-msg.mine .sa-chat-ava{background:linear-gradient(135deg,#176FB8,#38bdf8)}
        .sa-chat-msg.noava .sa-chat-ava{visibility:hidden}
        .sa-chat-main{display:flex;flex-direction:column;max-width:100%;min-width:0}
        .sa-chat-msg.mine .sa-chat-main{align-items:flex-end}
        .sa-chat-msg.theirs .sa-chat-main{align-items:flex-start}
        .sa-chat-bubble{padding:9px 13px;border-radius:18px;font-size:14px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;max-width:100%}
        .sa-chat-msg.mine .sa-chat-bubble{background:#176FB8;color:#fff;border-bottom-right-radius:6px;box-shadow:0 4px 12px -6px rgba(23,111,184,.55)}
        .sa-chat-msg.theirs .sa-chat-bubble{background:var(--sa-surface);color:var(--sa-text);border:1px solid var(--sa-border);border-bottom-left-radius:6px;box-shadow:0 2px 8px -4px rgba(16,24,64,.12)}
        .sa-chat-meta{font-size:11px;color:var(--sa-text-3);margin-top:3px;display:flex;align-items:center;gap:4px}
        .sa-chat-meta .ticks{color:#38bdf8;font-size:13px;line-height:1}
        .sa-ticket-row{cursor:pointer;border-radius:10px}
        .sa-ticket-row:hover{background:rgba(23,111,184,.07)}
        .sa-ticket-row.active{background:rgba(23,111,184,.10)}
        .sa-chat-scroll{overflow-y:auto}
        .sa-chat-scroll::-webkit-scrollbar{width:5px}
        .sa-chat-scroll::-webkit-scrollbar-thumb{background:rgba(23,111,184,.35);border-radius:4px}
        @media (max-width:575px){ .sa-chat-msg{max-width:88%} }
    </style>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="sa-card p-2">
                <div class="d-flex justify-content-between align-items-center px-2 pt-2 pb-1">
                    <strong class="small">Conversations</strong>
                    <span class="small text-success"><span class="spinner-grow spinner-grow-sm" style="width:8px;height:8px"></span> live</span>
                </div>
                <div id="saTicketList" class="sa-chat-scroll px-1 pb-1" style="max-height:640px">
                    <p class="text-muted small p-2 mb-0">Loading conversations…</p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="sa-card p-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <strong id="saThreadTitle">Select a conversation</strong>
                    <form method="POST" class="d-flex gap-2 align-items-center" id="saStatusForm">
                        <?= vc_csrf_field() ?>
                        <input type="hidden" name="action" value="update_ticket">
                        <input type="hidden" name="ticket_id" id="saStatusTicketId" value="0">
                        <select name="status" id="saStatusSelect" class="form-select form-select-sm" style="width:auto" disabled>
                            <option value="open">open</option>
                            <option value="in_progress">in progress</option>
                            <option value="resolved">resolved</option>
                            <option value="closed">closed</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary" id="saStatusBtn" disabled>Save status</button>
                    </form>
                </div>
                <div id="saThreadMeta" class="small text-muted mb-2"></div>
                <div id="saChatMessages" class="sa-chat-messages">
                    <p class="text-muted small text-center mt-5 mb-0">Pick a conversation on the left.<br>New customer messages appear here automatically.</p>
                </div>
                <form id="saChatComposer" class="d-flex gap-2 mt-2">
                    <textarea id="saChatInput" class="form-control" rows="2" maxlength="4000" placeholder="Reply to the business…" disabled></textarea>
                    <button type="submit" id="saChatSendBtn" class="btn btn-primary align-self-end" disabled><i class="ti ti-send"></i></button>
                </form>
                <small class="text-muted">Enter to send · Shift+Enter for a new line. The business gets a top-bar notification the moment you reply.</small>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var API = '../ajax/support_chat.php';
    var CSRF = '<?= vc_csrf_token() ?>';
    var selectedId = null;
    var knownCount = 0;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function fmt(dt) {
        if (!dt) return '';
        var d = new Date(String(dt).replace(' ', 'T'));
        return isNaN(d) ? dt : d.toLocaleString(undefined, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    }
    function scrollBottom() { var b = document.getElementById('saChatMessages'); if (b) b.scrollTop = b.scrollHeight; }

    function statusBadge(s) {
        var cls = s === 'resolved' ? 'bg-success' : (s === 'closed' ? 'bg-secondary' : (s === 'in_progress' ? 'bg-primary' : 'bg-warning text-dark'));
        return '<span class="badge ' + cls + '">' + esc(String(s).replace('_', ' ')) + '</span>';
    }

    function renderTickets(tickets) {
        var list = document.getElementById('saTicketList');
        if (!tickets.length) { list.innerHTML = '<p class="text-muted small p-2 mb-0">No conversations yet.</p>'; return; }
        list.innerHTML = tickets.map(function(t) {
            var unread = parseInt(t.unread_count, 10) || 0;
            return '<div class="sa-ticket-row p-2 mb-1 ' + (String(t.id) === String(selectedId) ? 'active' : '') + '" data-ticket-id="' + t.id + '">'
                + '<div class="d-flex justify-content-between gap-2 align-items-center"><strong class="small text-truncate ' + (unread > 0 ? '' : 'text-muted fw-normal') + '">#' + t.id + ' · ' + esc(t.subject || 'Conversation') + '</strong>'
                + (unread > 0 ? '<span class="badge bg-danger rounded-pill">' + unread + '</span>' : '') + '</div>'
                + '<div class="small text-muted text-truncate">' + esc(t.business_name || ('Tenant #' + t.tenant_id || '')) + ' — ' + esc(t.last_message || '') + '</div>'
                + '<div class="small text-muted">' + statusBadge(t.status) + ' <span class="ms-1">' + fmt(t.last_at || t.updated_at) + '</span></div>'
                + '</div>';
        }).join('');
        list.querySelectorAll('.sa-ticket-row').forEach(function(row) {
            row.addEventListener('click', function() { selectTicket(row.getAttribute('data-ticket-id')); });
        });
    }

    function initialsOf(name) {
        var parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
        return ((parts[0] || '?')[0] + ((parts[1] || '')[0] || '')).toUpperCase();
    }
    function dayKey(dt) {
        var d = new Date(String(dt || '').replace(' ', 'T'));
        return isNaN(d) ? '' : d.toDateString();
    }
    function dayLabel(dt) {
        var d = new Date(String(dt || '').replace(' ', 'T'));
        if (isNaN(d)) return '';
        var today = new Date(); today.setHours(0,0,0,0);
        var yday = new Date(today); yday.setDate(yday.getDate() - 1);
        if (d.toDateString() === today.toDateString()) return 'Today';
        if (d.toDateString() === yday.toDateString()) return 'Yesterday';
        return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    }
    function timeOnly(dt) {
        var d = new Date(String(dt || '').replace(' ', 'T'));
        return isNaN(d) ? '' : d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
    }

    function renderMessages(messages) {
        var box = document.getElementById('saChatMessages');
        if (!messages.length) { box.innerHTML = '<p class="text-muted small text-center mt-5 mb-0">No messages yet.</p>'; knownCount = 0; return; }
        var nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        var html = '', lastDay = '', lastType = null;
        messages.forEach(function(m) {
            var mine = m.sender_type === 'support';
            var who = mine ? 'You (Support)' : (m.sender_name || 'Business staff');
            var dk = dayKey(m.created_at);
            if (dk && dk !== lastDay) {
                html += '<div class="sa-chat-day"><span>' + esc(dayLabel(m.created_at)) + '</span></div>';
                lastDay = dk; lastType = null; // force fresh group under a new day
            }
            var grouped = (lastType === m.sender_type);
            var ticks = mine ? (parseInt(m.is_read_by_user, 10) ? '<span class="ticks" title="Read"><i class="ti ti-checks"></i></span>' : '<span class="ticks" style="opacity:.45" title="Sent"><i class="ti ti-check"></i></span>') : '';
            html += '<div class="sa-chat-msg ' + (mine ? 'mine' : 'theirs') + (grouped ? ' grouped noava' : '') + '">'
                + '<span class="sa-chat-ava" aria-hidden="true">' + esc(initialsOf(mine ? 'You' : (m.sender_name || 'B'))) + '</span>'
                + '<div class="sa-chat-main"><div class="sa-chat-bubble">' + esc(m.message) + '</div>'
                + (grouped ? '' : '<div class="sa-chat-meta">' + esc(who) + ' · ' + esc(timeOnly(m.created_at)) + ticks + '</div>')
                + '</div></div>';
            lastType = m.sender_type;
        });
        box.innerHTML = html;
        if (nearBottom || messages.length !== knownCount) scrollBottom();
        knownCount = messages.length;
    }

    function loadTickets(done) {
        fetch(API + '?action=list_tickets')
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.success) { renderTickets(res.tickets || []); if (done) done(res.tickets || []); }
            }).catch(function() {});
    }

    function loadThread(polling) {
        if (!selectedId) return;
        fetch(API + '?action=get_thread&ticket_id=' + encodeURIComponent(selectedId))
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (!res || !res.success) return;
                var t = res.ticket || {};
                document.getElementById('saThreadTitle').textContent = '#' + t.id + ' · ' + (t.subject || 'Conversation');
                document.getElementById('saThreadMeta').textContent = (t.business_name || ('Tenant #' + t.tenant_id)) + ' · ' + (t.user_name || '') + (t.user_email ? ' (' + t.user_email + ')' : '') + ' · ' + (t.category || '');
                document.getElementById('saStatusTicketId').value = t.id;
                var sel = document.getElementById('saStatusSelect');
                if (t.status) sel.value = t.status;
                renderMessages(res.messages || []);
                loadTickets(); // opening marked customer messages read — refresh badges
                if (window.VC_SUPPORT_REFRESH) { window.VC_SUPPORT_REFRESH(); }
                if (!polling) scrollBottom();
            }).catch(function() {});
    }

    function selectTicket(id) {
        selectedId = id;
        knownCount = 0;
        document.getElementById('saChatInput').disabled = false;
        document.getElementById('saChatSendBtn').disabled = false;
        document.getElementById('saStatusSelect').disabled = false;
        document.getElementById('saStatusBtn').disabled = false;
        document.getElementById('saChatMessages').innerHTML = '<p class="text-muted small text-center mt-5 mb-0">Loading conversation…</p>';
        loadThread(false);
        loadTickets();
        try { history.replaceState(null, '', '#ticket-' + id); } catch (e) {}
    }

    /* Hash changes (back/forward, manual edits, old bookmarks) re-drive the
       selection without a page reload — so #ticket-2 can never trap the view. */
    window.addEventListener('hashchange', function() {
        var h = location.hash.match(/ticket-(\d+)/);
        var wanted = h ? h[1] : null;
        if (wanted && String(wanted) !== String(selectedId)) { selectTicket(wanted); }
        else if (!wanted) { selectedId = null; }
    });

    document.getElementById('saChatComposer').addEventListener('submit', function(e) {
        e.preventDefault();
        var input = document.getElementById('saChatInput');
        var text = input.value.trim();
        if (!text || !selectedId) return;
        var btn = document.getElementById('saChatSendBtn');
        btn.disabled = true;
        var body = new URLSearchParams({ action: 'send_message', as: 'support', vc_csrf: CSRF, ticket_id: selectedId, message: text });
        fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                if (res && res.success) { input.value = ''; loadThread(false); loadTickets(); }
                else if (window.Swal) { Swal.fire('Error', (res && res.message) || 'Could not send.', 'error'); }
            })
            .catch(function() { btn.disabled = false; });
    });

    document.getElementById('saChatInput').addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.getElementById('saChatComposer').requestSubmit(); }
    });

    var m = location.hash.match(/ticket-(\d+)/);
    loadTickets(function(tickets) {
        // Prefer an explicit #ticket-N from the URL. Otherwise open the newest
        // *needs-attention* ticket (open first, then in-progress) — never
        // default to a resolved/closed thread while open ones wait.
        var initial = m ? parseInt(m[1], 10) : null;
        if (!initial && tickets.length) {
            var open = tickets.find(function(t) { return t.status === 'open'; });
            var prog = tickets.find(function(t) { return t.status === 'in_progress'; });
            initial = parseInt((open || prog || tickets.find(function(t) { return t.status !== 'resolved' && t.status !== 'closed'; }) || tickets[0]).id, 10);
        }
        if (initial) selectTicket(initial);
        else {
            // Nothing to open: clear any stale hash so refresh doesn't resurrect it.
            try { history.replaceState(null, '', location.pathname); } catch (e) {}
        }
    });

    setInterval(function() {
        loadTickets();
        if (selectedId) loadThread(true);
    }, 5000);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
