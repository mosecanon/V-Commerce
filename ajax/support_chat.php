<?php
/**
 * Support Centre chat API.
 * Actions (GET/POST, JSON):
 *   unread_count  — badge + dropdown data for the top-bar poller
 *   list_tickets  — ticket summaries with last message + unread counts
 *   get_thread    — full conversation for one ticket (marks read for the viewer side)
 *   send_message  — POST a message as tenant user or support (CSRF required)
 *
 * Actor resolution: Super Admins (isSuperAdmin) act as "support";
 * everyone else acts as the tenant "user" scoped to their tenant.
 */

ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../inc/dbconn.php';
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

function chat_json($data) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    echo json_encode($data);
    exit;
}

$uid       = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
$tenantId  = (int)($_SESSION['tenant_id'] ?? 0);
if ($uid === 0) {
    chat_json(['success' => false, 'message' => 'Please sign in.']);
}

// Actor is decided by WHERE the request comes from, not merely who the
// account is. Dual-role accounts (super-admin email AND tenant user — e.g.
// owner test accounts) must not be force-classified as support when they
// are chatting as a business. Callers pass as=support | as=user explicitly;
// requests without it fall back to the session role (top-bar poller etc.).
$requestedAs = trim((string)($_REQUEST['as'] ?? ''));
$sessionIsSupport = function_exists('isSuperAdmin') && isSuperAdmin();
if ($requestedAs === 'support' && $sessionIsSupport) {
    $isSupport = true;
} elseif ($requestedAs === 'user') {
    $isSupport = false;
} else {
    $isSupport = $sessionIsSupport;
}
$actorType = $isSupport ? 'support' : 'user';

// Support actors from the Super Admin panel see ALL tenants. The only
// exception is Ghost Mode (impersonation): only then is the super admin
// scoped to the tenant they're operating inside. A normal super-admin
// session may still carry a tenant_id (their own store) — that must NOT
// narrow the platform-wide inbox.
$isGhostMode   = !empty($_SESSION['orig_superadmin_uid']);
$scopeTenantId = $isSupport ? ($isGhostMode ? $tenantId : 0) : $tenantId;
if (!$isSupport && $tenantId <= 0) {
    chat_json(['success' => false, 'message' => 'No business context for this session.']);
}

$senderName = $isSupport
    ? ($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'V-Commerce Support')
    : ($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Staff');
if (!$isSupport && ($senderName === 'Staff')) {
    try {
        $nStmt = $pdo->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
        $nStmt->execute([$uid]);
        $dbName = $nStmt->fetchColumn();
        if ($dbName) $senderName = (string)$dbName;
    } catch (Throwable $e) {}
}

$action = trim((string)($_REQUEST['action'] ?? ''));

try {
    if ($action === 'unread_count') {
        if ($isSupport) {
            $sql = "SELECT t.id, t.subject, t.status, t.business_name, t.updated_at, COUNT(m.id) AS unread_count,
                           (SELECT message FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) AS last_message,
                           (SELECT created_at FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) AS last_at
                    FROM support_tickets t
                    JOIN support_messages m ON m.ticket_id = t.id AND m.sender_type = 'user' AND m.is_read_by_support = 0";
            $params = [];
            if ($scopeTenantId > 0) { $sql .= " WHERE t.tenant_id = ?"; $params[] = $scopeTenantId; }
            $sql .= " GROUP BY t.id ORDER BY MAX(m.id) DESC LIMIT 12";
            $stmt = $pdo->prepare($sql); $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare("
                SELECT t.id, t.subject, t.status, t.business_name, t.updated_at, COUNT(m.id) AS unread_count,
                       (SELECT message FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) AS last_message,
                       (SELECT created_at FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) AS last_at
                FROM support_tickets t
                JOIN support_messages m ON m.ticket_id = t.id AND m.sender_type = 'support' AND m.is_read_by_user = 0
                WHERE t.tenant_id = ?
                GROUP BY t.id ORDER BY MAX(m.id) DESC LIMIT 12
            ");
            $stmt->execute([$tenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $total = 0;
        foreach ($rows as $r) $total += (int)$r['unread_count'];
        chat_json(['success' => true, 'unread' => $total, 'tickets' => $rows]);
    }

    if ($action === 'list_tickets') {
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $params = [];
        $where = '';
        if (!$isSupport) { $where = "WHERE t.tenant_id = ?"; $params[] = $tenantId; }
        elseif ($scopeTenantId > 0) { $where = "WHERE t.tenant_id = ?"; $params[] = $scopeTenantId; }
        if ($statusFilter !== '' && in_array($statusFilter, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            $where .= ($where === '' ? "WHERE" : " AND") . " t.status = ?";
            $params[] = $statusFilter;
        }

        $unreadExpr = $isSupport
            ? "(SELECT COUNT(*) FROM support_messages WHERE ticket_id = t.id AND sender_type='user' AND is_read_by_support=0)"
            : "(SELECT COUNT(*) FROM support_messages WHERE ticket_id = t.id AND sender_type='support' AND is_read_by_user=0)";

        // No JOIN + GROUP BY: ticket rows must never collapse or vanish.
        // Last-message falls back to the ticket's own opening message,
        // so legacy tickets created before message seeding still show.
        $stmt = $pdo->prepare("
            SELECT t.id, t.subject, t.category, t.priority, t.status, t.business_name, t.user_name, t.tenant_id, t.updated_at, t.created_at,
                   $unreadExpr AS unread_count,
                   (SELECT COUNT(*) FROM support_messages WHERE ticket_id = t.id) AS message_count,
                   COALESCE((SELECT message FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1), t.message) AS last_message,
                   COALESCE((SELECT sender_type FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1), 'user') AS last_sender_type,
                   COALESCE((SELECT created_at FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1), t.created_at) AS last_at
            FROM support_tickets t
            $where
            ORDER BY t.updated_at DESC, t.id DESC
            LIMIT 60
        ");
        $stmt->execute($params);
        chat_json(['success' => true, 'actor' => $actorType, 'tickets' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'get_thread') {
        $ticketId = (int)($_GET['ticket_id'] ?? 0);
        if ($ticketId <= 0) chat_json(['success' => false, 'message' => 'Missing ticket.']);

        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id = ?" . ($isSupport ? "" : " AND tenant_id = ?"));
        $stmt->execute($isSupport ? [$ticketId] : [$ticketId, $tenantId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ticket) chat_json(['success' => false, 'message' => 'Ticket not found.']);

        // Mark messages read for the viewing side.
        if ($isSupport) {
            $pdo->prepare("UPDATE support_messages SET is_read_by_support = 1 WHERE ticket_id = ? AND sender_type = 'user'")->execute([$ticketId]);
        } else {
            $pdo->prepare("UPDATE support_messages SET is_read_by_user = 1 WHERE ticket_id = ? AND sender_type = 'support'")->execute([$ticketId]);
        }

        $mStmt = $pdo->prepare("SELECT * FROM support_messages WHERE ticket_id = ? ORDER BY created_at ASC, id ASC");
        $mStmt->execute([$ticketId]);
        $messages = $mStmt->fetchAll(PDO::FETCH_ASSOC);

        // The opening message must ALWAYS be the first bubble on the left.
        // Tickets created before opening-message seeding have no user row
        // for it — synthesize it from support_tickets.message whenever that
        // text is not already present as the first user message.
        $openingText = trim((string)($ticket['message'] ?? ''));
        $hasOpener = false;
        foreach ($messages as $m) {
            if (($m['sender_type'] ?? '') === 'user' && trim((string)$m['message']) === $openingText) { $hasOpener = true; break; }
        }
        if (!$hasOpener && $openingText !== '') {
            array_unshift($messages, [
                'id' => 0, 'ticket_id' => (int)$ticket['id'], 'tenant_id' => (int)$ticket['tenant_id'],
                'sender_type' => 'user', 'sender_id' => (int)($ticket['user_id'] ?? 0),
                'sender_name' => $ticket['user_name'] ?? 'Business staff',
                'message' => $ticket['message'],
                'is_read_by_user' => 1,
                'is_read_by_support' => ($isSupport ? 1 : 0),
                'created_at' => $ticket['created_at'],
            ]);
        }

        chat_json(['success' => true, 'actor' => $actorType, 'ticket' => $ticket, 'messages' => $messages]);
    }

    if ($action === 'send_message') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !vc_csrf_check()) {
            chat_json(['success' => false, 'message' => 'Security check failed. Reload the page and try again.']);
        }
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $message  = trim((string)($_POST['message'] ?? ''));
        if ($ticketId <= 0 || $message === '') {
            chat_json(['success' => false, 'message' => 'Type a message first.']);
        }
        if (mb_strlen($message) > 4000) {
            chat_json(['success' => false, 'message' => 'Message is too long (max 4000 characters).']);
        }

        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id = ?" . ($isSupport ? "" : " AND tenant_id = ?"));
        $stmt->execute($isSupport ? [$ticketId] : [$ticketId, $tenantId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ticket) chat_json(['success' => false, 'message' => 'Ticket not found.']);

        $ins = $pdo->prepare("
            INSERT INTO support_messages (ticket_id, tenant_id, sender_type, sender_id, sender_name, message, is_read_by_user, is_read_by_support)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $ticketId, (int)$ticket['tenant_id'], $actorType, $uid, $senderName, $message,
            $actorType === 'user' ? 1 : 0,
            $actorType === 'support' ? 1 : 0,
        ]);
        $newId = (int)$pdo->lastInsertId();

        if ($isSupport) {
            // Keep the legacy admin_reply columns in sync (latest support message).
            $pdo->prepare("UPDATE support_tickets SET status = IF(status IN ('resolved','closed','open'), 'in_progress', status), admin_reply = ?, replied_by = ?, replied_at = NOW(), updated_at = NOW() WHERE id = ?")
                ->execute([$message, $senderName, $ticketId]);
        } else {
            // A customer reply reopens completed conversations.
            $pdo->prepare("UPDATE support_tickets SET status = IF(status IN ('resolved','closed'), 'open', status), updated_at = NOW() WHERE id = ?")
                ->execute([$ticketId]);
        }

        chat_json(['success' => true, 'message_id' => $newId,
            'message_row' => ['id' => $newId, 'ticket_id' => $ticketId, 'sender_type' => $actorType, 'sender_name' => $senderName, 'message' => $message, 'created_at' => date('Y-m-d H:i:s')]]);
    }

    chat_json(['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $e) {
    error_log('support_chat error: ' . $e->getMessage());
    chat_json(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
