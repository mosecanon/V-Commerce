<?php
/**
 * API: Email Messages (List, View, Star, Move, Trash, Read)
 */
require_once __DIR__ . '/../../inc/dbconn.php';
require_once __DIR__ . '/../../inc/EntitlementService.php';
require_once __DIR__ . '/../auth/permission_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$tenant_id = (int)$_SESSION['tenant_id'];
$user_id   = (int)($_SESSION['uid'] ?? 0);
$userName  = $_SESSION['user_name'] ?? 'Partner';
$userEmail = $_SESSION['user_email'] ?? 'me@business.com';

// Release session lock immediately so reading, viewing, and background syncing NEVER block each other
session_write_close();

// Auto-seed welcome email if user inbox has 0 messages
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM email_messages WHERE tenant_id = ? AND user_id = ?");
    $countStmt->execute([$tenant_id, $user_id]);
    if ($countStmt->fetchColumn() == 0) {
        $welcomeHtml = '
        <div style="font-family: Arial, sans-serif; line-height: 1.6; color: #334155;">
            <p>Hello <strong>' . htmlspecialchars($userName) . '</strong>,</p>
            <p>Welcome to your integrated <strong>V-Commerce Email Box</strong>! 🎉</p>
            <p>With this built-in email client, you can communicate directly with your clients, suppliers, and team members right from inside your business management platform.</p>
            <div style="background: #f1f5f9; border-left: 4px solid #3b82f6; padding: 14px 18px; margin: 20px 0; border-radius: 6px;">
                <h4 style="margin: 0 0 8px 0; color: #1e293b;">Key Features Ready for You:</h4>
                <ul style="margin: 0; padding-left: 20px;">
                    <li><strong>Send &amp; Receive:</strong> Connect Gmail (via Google App Password) or your custom business domain (IMAP / POP3 / SMTP).</li>
                    <li><strong>Modern Composer:</strong> Full rich text editing with font controls, lists, links, tables, and colors.</li>
                    <li><strong>Email Signatures:</strong> Automatically append your professional business signature.</li>
                    <li><strong>File Attachments:</strong> Attach quotations, invoices, images, and documents with drag-and-drop.</li>
                </ul>
            </div>
            <p>To configure your email sending address, click <strong>"Settings"</strong> on the top right or the gear icon in the sidebar.</p>
            <p>Happy messaging,<br><strong>The V-Commerce Team</strong></p>
        </div>';

        $ins = $pdo->prepare("
            INSERT INTO email_messages (
                tenant_id, user_id, folder, from_name, from_email,
                to_emails, subject, snippet, body_html, is_read, is_starred,
                date_sent, date_received, created_at
            ) VALUES (
                ?, ?, 'inbox', 'V-Commerce Team', 'support@veen.africa',
                ?, 'Welcome to your V-Commerce Email Box! 🚀',
                'Welcome to your integrated V-Commerce Email Box! With this built-in email client, you can communicate directly with...',
                ?, 0, 1, NOW(), NOW(), NOW()
            )
        ");
        $ins->execute([$tenant_id, $user_id, $userEmail, $welcomeHtml]);
    }
} catch (Exception $e) {}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $msgId = (int)($_GET['id'] ?? 0);

        // Fetch single message
        if ($msgId > 0) {
            $stmt = $pdo->prepare("
                SELECT m.*, s.email_address AS account_email, s.account_name, s.account_type 
                FROM email_messages m
                LEFT JOIN email_settings s ON m.account_id = s.id
                WHERE m.id = ? AND m.tenant_id = ? AND m.user_id = ?
                LIMIT 1
            ");
            $stmt->execute([$msgId, $tenant_id, $user_id]);
            $msg = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$msg) {
                throw new Exception('Message not found');
            }

            // Mark as read
            if (!$msg['is_read']) {
                $upd = $pdo->prepare("UPDATE email_messages SET is_read = 1 WHERE id = ? AND tenant_id = ? AND user_id = ?");
                $upd->execute([$msgId, $tenant_id, $user_id]);
                $msg['is_read'] = 1;
            }

            // Decode attachments if present
            $msg['attachments'] = !empty($msg['attachments_data']) ? json_decode($msg['attachments_data'], true) : [];

            echo json_encode(['success' => true, 'message' => $msg]);
            exit;
        }

        // Fetch folder list
        $folder = trim($_GET['folder'] ?? 'inbox');
        $validFolders = ['inbox', 'sent', 'drafts', 'trash', 'starred'];
        if (!in_array($folder, $validFolders)) {
            $folder = 'inbox';
        }

        // Account filter: 0 or 'all' = unified view across all connected accounts
        $accountId = 0;
        if (isset($_GET['account_id']) && $_GET['account_id'] !== 'all' && $_GET['account_id'] !== '') {
            $accountId = (int)$_GET['account_id'];
        }

        $search = trim($_GET['search'] ?? '');
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 25;
        $offset = ($page - 1) * $limit;

        $where = ["m.tenant_id = ?", "m.user_id = ?"];
        $params = [$tenant_id, $user_id];

        if ($accountId > 0) {
            $where[] = "m.account_id = ?";
            $params[] = $accountId;
        }

        if ($folder === 'starred') {
            $where[] = "m.is_starred = 1 AND m.folder != 'trash'";
        } else {
            $where[] = "m.folder = ?";
            $params[] = $folder;
        }

        if (!empty($search)) {
            $where[] = "(m.subject LIKE ? OR m.from_name LIKE ? OR m.from_email LIKE ? OR m.to_emails LIKE ? OR m.snippet LIKE ?)";
            $sp = "%{$search}%";
            $params = array_merge($params, [$sp, $sp, $sp, $sp, $sp]);
        }

        $whereSql = implode(' AND ', $where);

        // Get unread counts per folder (scoped to account or unified, strictly for current user)
        $countSql = "
            SELECT 
                SUM(CASE WHEN folder = 'inbox' AND is_read = 0 THEN 1 ELSE 0 END) AS unread_inbox,
                SUM(CASE WHEN folder = 'inbox' THEN 1 ELSE 0 END) AS total_inbox,
                SUM(CASE WHEN is_starred = 1 AND folder != 'trash' THEN 1 ELSE 0 END) AS total_starred,
                SUM(CASE WHEN folder = 'sent' THEN 1 ELSE 0 END) AS total_sent,
                SUM(CASE WHEN folder = 'drafts' THEN 1 ELSE 0 END) AS total_drafts,
                SUM(CASE WHEN folder = 'trash' THEN 1 ELSE 0 END) AS total_trash
            FROM email_messages 
            WHERE tenant_id = ? AND user_id = ?
        ";
        $countParams = [$tenant_id, $user_id];
        if ($accountId > 0) {
            $countSql .= " AND account_id = ?";
            $countParams[] = $accountId;
        }
        $countsStmt = $pdo->prepare($countSql);
        $countsStmt->execute($countParams);
        $counts = $countsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Count total matching
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM email_messages m WHERE {$whereSql}");
        $cStmt->execute($params);
        $totalItems = (int)$cStmt->fetchColumn();

        // Fetch messages with account info
        $query = "
            SELECT m.id, m.account_id, m.folder, m.from_name, m.from_email, m.to_emails, m.subject, m.snippet,
                   m.has_attachments, m.is_read, m.is_starred, m.date_received, m.date_sent, m.created_at,
                   s.email_address AS account_email, s.account_name, s.account_type
            FROM email_messages m
            LEFT JOIN email_settings s ON m.account_id = s.id
            WHERE {$whereSql}
            ORDER BY COALESCE(m.date_received, m.date_sent, m.created_at) DESC, m.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success'     => true,
            'folder'      => $folder,
            'account_id'  => $accountId,
            'counts'      => [
                'inbox_unread' => (int)($counts['unread_inbox'] ?? 0),
                'inbox_total'  => (int)($counts['total_inbox'] ?? 0),
                'starred'      => (int)($counts['total_starred'] ?? 0),
                'sent'         => (int)($counts['total_sent'] ?? 0),
                'drafts'       => (int)($counts['total_drafts'] ?? 0),
                'trash'        => (int)($counts['total_trash'] ?? 0),
            ],
            'total'       => $totalItems,
            'page'        => $page,
            'messages'    => $messages
        ]);
        exit;
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';
        $ids    = $_POST['ids'] ?? ($_POST['id'] ?? null);

        if (!is_array($ids)) {
            $ids = $ids ? [$ids] : [];
        }
        $ids = array_map('intval', array_filter($ids));

        if (empty($ids)) {
            throw new Exception('No message IDs specified.');
        }

        $inClause = implode(',', array_fill(0, count($ids), '?'));
        $baseParams = array_merge([$tenant_id, $user_id], $ids);

        if ($action === 'star' || $action === 'unstar') {
            $val = ($action === 'star') ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE email_messages SET is_starred = {$val} WHERE tenant_id = ? AND user_id = ? AND id IN ({$inClause})");
            $stmt->execute($baseParams);
            echo json_encode(['success' => true, 'is_starred' => $val]);
            exit;
        }

        if ($action === 'mark_read' || $action === 'mark_unread') {
            $val = ($action === 'mark_read') ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE email_messages SET is_read = {$val} WHERE tenant_id = ? AND user_id = ? AND id IN ({$inClause})");
            $stmt->execute($baseParams);
            echo json_encode(['success' => true, 'is_read' => $val]);
            exit;
        }

        if ($action === 'move_trash' || $action === 'trash') {
            $stmt = $pdo->prepare("UPDATE email_messages SET folder = 'trash' WHERE tenant_id = ? AND user_id = ? AND id IN ({$inClause})");
            $stmt->execute($baseParams);
            echo json_encode(['success' => true, 'message' => 'Moved to Trash']);
            exit;
        }

        if ($action === 'restore') {
            $stmt = $pdo->prepare("UPDATE email_messages SET folder = 'inbox' WHERE tenant_id = ? AND user_id = ? AND id IN ({$inClause})");
            $stmt->execute($baseParams);
            echo json_encode(['success' => true, 'message' => 'Restored to Inbox']);
            exit;
        }

        if ($action === 'delete_forever') {
            $stmt = $pdo->prepare("DELETE FROM email_messages WHERE tenant_id = ? AND user_id = ? AND id IN ({$inClause})");
            $stmt->execute($baseParams);
            echo json_encode(['success' => true, 'message' => 'Permanently deleted']);
            exit;
        }

        throw new Exception('Unknown action: ' . $action);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
