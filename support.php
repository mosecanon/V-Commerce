<?php
/**
 * V-Commerce - Support Centre
 * In-system help: operating guides (FAQs), a map of how modules connect,
 * and a ticket form that lands in the Super Admin "Support Tickets" inbox.
 */
require_once 'inc/dbconn.php';
require_once 'inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);
$userId   = (int)($_SESSION['uid'] ?? 0);
if ($tenantId <= 0 || $userId <= 0) {
    header('Location: ' . url('login'));
    exit;
}

/* ---------------- Ticket submission ---------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['action'] ?? '') === 'send_support_message')) {
    if (!vc_csrf_check()) {
        $_SESSION['flash_error'] = 'Security check failed. Please reload the page and try again.';
        header('Location: ' . url('support')); exit;
    }
    $subject  = trim((string)($_POST['subject'] ?? ''));
    $message  = trim((string)($_POST['message'] ?? ''));
    $category = trim((string)($_POST['category'] ?? 'general'));
    $priority = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high', 'urgent'], true) ? $_POST['priority'] : 'normal';
    $module   = trim((string)($_POST['module'] ?? ''));

    if (strlen($subject) < 4 || strlen($message) < 10) {
        $_SESSION['flash_error'] = 'Please add a short subject and a message with a little more detail.';
        header('Location: ' . url('support')); exit;
    }

    $uStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
    $uStmt->execute([$userId, $tenantId]);
    $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $bStmt = $pdo->prepare("SELECT name FROM tenants WHERE id = ? LIMIT 1");
    $bStmt->execute([$tenantId]);
    $business = (string)($bStmt->fetchColumn() ?: '');

    $pdo->prepare("
        INSERT INTO support_tickets (tenant_id, user_id, user_name, user_email, business_name, subject, category, priority, module, message, status, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', ?)
    ")->execute([
        $tenantId, $userId,
        $user['name'] ?? ($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Staff'),
        $user['email'] ?? ($_SESSION['user_email'] ?? ''),
        $business, $subject, $category, $priority, $module !== '' ? $module : null,
        $message, $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $newTicketId = (int)$pdo->lastInsertId();

    // Seed the opening message so the conversation exists for BOTH sides
    // (Super Admin list/thread are driven by support_messages rows).
    try {
        $pdo->prepare("
            INSERT INTO support_messages (ticket_id, tenant_id, sender_type, sender_id, sender_name, message, is_read_by_user, is_read_by_support)
            VALUES (?, ?, 'user', ?, ?, ?, 1, 0)
        ")->execute([
            $newTicketId, $tenantId, $userId,
            $user['name'] ?? ($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Staff'),
            $message,
        ]);
    } catch (Throwable $e) { /* ticket still exists; thread view falls back to ticket.message */ }
    vc_csrf_rotate();
    $_SESSION['flash_success'] = 'Message sent to the V-Commerce support team. Ticket #' . $newTicketId . ' — replies appear here under “My requests”.';
    header('Location: ' . url('support') . '#ticket-' . $newTicketId);
    exit;
}

/* ---------------- Load my tickets ---------------- */
$tickets = [];
try {
    $tStmt = $pdo->prepare("SELECT * FROM support_tickets WHERE tenant_id = ? ORDER BY id DESC LIMIT 20");
    $tStmt->execute([$tenantId]);
    $tickets = $tStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) { $tickets = []; }

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

/* ---------------- FAQ content ---------------- */
$faqGroups = [
    'Getting Started' => [
        ['I just logged in — what should I set up first?', 'Work in this order: (1) Company Profile — business name, logo, currency and tax defaults. (2) Branches & Warehouses — every sale/stock record belongs to a branch. (3) Users & Roles — invite staff and give each role only the permissions it needs. (4) Products & stock (or your Service Catalog). (5) Customers. The system is safe to explore afterwards — most setup screens can be edited later.'],
        ['What does “read-only mode” mean?', 'When a subscription expires, the system locks all changes (no new sales, invoices or edits) but you can still view everything. Renew under Subscription & Billing to restore full access instantly.'],
        ['How do roles and permissions work?', 'Each user has one role. Roles carry permissions (e.g. view products, edit invoices, manage M-Pesa setup). Business owners/admins automatically have full access. Use Roles & Permissions to build cashier, manager or accountant profiles instead of sharing one login.'],
    ],
    'POS, Sales & Invoices' => [
        ['How does a POS sale flow work?', 'Products (with stock per branch) are picked at the POS till, totals and tax are calculated, payment is taken (cash, card, bank or M-Pesa), stock deducts automatically, and a receipt can be printed or shared. If M-Pesa is connected, the customer gets an STK Push and the sale completes the moment Safaricom confirms — no manual code entry needed.'],
        ['How do I record a payment on an invoice?', 'Open the invoice → Record Payment → choose the mode (Cash, M-Pesa, Bank, Card…), amount and date. Partial payments are allowed; the invoice status moves to Partial, then Paid when the balance reaches zero. Every payment gets an official receipt number.'],
        ['The customer paid by M-Pesa but I have no STK confirmation — what now?', 'Use the transaction code from their SMS: open the invoice, Record Payment → M-Pesa → paste the 10-character code. The system checks it against webhook-received transactions when available. See the M-Pesa section below to connect PayBill/Till so this becomes automatic.'],
        ['Can I convert a quotation into an invoice?', 'Yes — open the quotation and choose Convert to Invoice. Items, customer and totals carry over, and stock handling follows your invoice settings.'],
    ],
    'Inventory & Purchases' => [
        ['Where does stock come from and go?', 'Stock in: Purchases/goods receiving and manual stock adjustments (Manage Stocks). Stock out: POS sales and invoices marked as deducting stock. Every movement is recorded per branch, so branch stock reports always reconcile to movements.'],
        ['How do I fix a wrong stock quantity?', 'Use Stock Adjustment with a reason (e.g. “count correction”). Avoid editing product quantities directly — adjustments keep an audit trail.'],
        ['How do low-stock and expiry alerts work?', 'Products have reorder and expiry thresholds; the dashboard and reports (Low Stock, Expiry) list items that need attention. Keep purchase prices/costs updated so margins in reports stay accurate.'],
    ],
    'Logistics — How the Modules Connect' => [
        ['What is the end-to-end logistics flow?', 'Zones define where you deliver. Tariffs & Zones price each origin→destination route. Booking a consignment creates a Waybill; you can print it (A4 or thermal label). Shipments are then bundled onto Trips (with a vehicle + driver) to produce a highway manifest, or bundled as House Waybills (HAWBs) under a Master Consolidation (MAWB/MBL) for air/ocean freight. Proof of Delivery closes the loop.'],
        ['Where do shipment charges come from?', 'Charges are dynamic: the booking form looks up the tariff for origin zone → destination zone → service speed. Freight = base fee + per-kg beyond the base weight (chargeable weight is the higher of actual and volumetric L×W×H÷5000). Insurance is a % of declared value; COD handling is a % of the COD amount (minimum KES 50). If no tariff exists for a route, safe defaults apply (KES 250 base) — create rate cards under Tariffs & Zones to price your real routes.'],
        ['What is the difference between a Trip Manifest and a Master Consolidation?', 'A Trip Manifest is a road journey: one vehicle + driver carrying many waybills between hubs, printed as a highway manifest. A Master Consolidation is an air/ocean master waybill (MAWB/MBL): many house waybills (HAWBs) bundled under one master number for customs/carrier handling, printed as a master manifest.'],
        ['Why won’t my trip/manifest include a vehicle?', 'The vehicle must exist in Fleet & Vehicles and not be out of service. Drivers likewise come from Couriers & Drivers. If the manifest weight exceeds the vehicle payload, the system warns or blocks dispatch.'],
        ['How does COD work on a consignment?', 'Enter the COD amount (“goods value to be collected”) and the payment mode switches to Cash on Delivery automatically. The COD handling fee is added to Total Charges. At delivery, record Proof of Delivery (POD) with the recipient details and any cash collected.'],
    ],
    'Payments & M-Pesa' => [
        ['How do I connect my own PayBill or Till?', 'Go to M-Pesa Connect (Administration). Enter your Daraja Consumer Key, Consumer Secret, Passkey, PayBill/Till numbers and environment. Save (credentials are encrypted — see below), then Test Connection, then enable M-Pesa.'],
        ['Are my M-Pesa credentials safe?', 'Yes. They are encrypted with AES-256-GCM envelope encryption: each business gets its own random key, wrapped by a master key that exists only on the server and never in the database. Even a full database leak reveals nothing usable. Secrets are never displayed back (only the last 4 characters), changes are audit-logged, and forms are CSRF-protected.'],
        ['How does automatic verification work?', 'Two paths, both instant: (1) STK Push — the customer enters their PIN and Safaricom calls our callback, completing the POS/invoice payment immediately. (2) PayBill/Till payments — registering callbacks (done by Test Connection) makes every customer payment post to us in real time and auto-match to the invoice/order reference they entered.'],
        ['What if a webhook is delayed?', 'Enter the M-Pesa code manually: on the invoice/order Record Payment screen (paste the code), or check the code on the M-Pesa Connect page under “Verify a Transaction Code”. Every received webhook is also listed under Recent Transactions there.'],
        ['Changing credentials resets the connection — why?', 'Any credential change invalidates the previous test (the old keys may no longer be yours). Save, re-run Test Connection, then re-enable. This prevents a stale or wrong key set from silently going live.'],
    ],
    'Account, Subscription & Security' => [
        ['How do I renew or upgrade my subscription?', 'Open Subscription & Billing to see your plan, usage and renewal options. Payments are verified automatically where M-Pesa is connected.'],
        ['Can I restrict what staff can see?', 'Yes — Roles & Permissions controls modules and sensitive screens per role (including M-Pesa setup). Review roles after staff changes and remove departed users promptly.'],
        ['Where do I see business performance?', 'Dashboard widgets summarise sales, stock and logistics today; Reports cover sales, products, expiry, deliveries and tariffs. Figures reconcile to the underlying POS, invoice and shipment records.'],
    ],
];

$moduleMap = [
    ['ti-building-skyscraper', 'Company Profile & Branches', 'Foundation: business identity, currency, branches/warehouses. Every other module records against a branch.'],
    ['ti-users', 'Users & Roles', 'Who can log in and what they may do. Permissions gate screens like M-Pesa setup and billing.'],
    ['ti-box', 'Products & Inventory', 'Catalogue + per-branch stock. Feeds POS, quotations and invoices; movements drive stock reports.'],
    ['ti-shopping-cart', 'POS', 'Walk-in sales. Deducts stock, records payments (incl. M-Pesa STK Push), prints receipts.'],
    ['ti-file-invoice', 'CRM: Customers, Quotes & Invoices', 'Customer history, quotations → invoices, payment recording with receipts and balances.'],
    ['ti-map-pin', 'Zones & Tariffs', 'Delivery zones and route pricing. Shipment charges are calculated from these rate cards.'],
    ['ti-package', 'Shipments & Waybills', 'Consignments with live freight calculation, waybill/thermal label printing and milestone tracking.'],
    ['ti-route', 'Trips & Manifests', 'Bundles waybills onto a vehicle + driver for road journeys; prints highway manifests.'],
    ['ti-plane-departure', 'Master Consolidations', 'Air (MAWB) / Ocean (MBL) master manifests bundling house waybills (HAWBs) for customs and carriers.'],
    ['ti-truck', 'Fleet & Drivers', 'Vehicle registry and courier roster assigned to trips and deliveries.'],
    ['ti-device-mobile', 'M-Pesa Connect', 'Your PayBill/Till via Daraja: STK Push checkouts, instant webhook verification, manual-code fallback everywhere payments are recorded.'],
    ['ti-chart-bar', 'Reports', 'Sales, stock, expiry, logistics and payment performance across all modules.'],
];

include_once("inc/navigation.php");
?>

<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="page-header mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div>
                    <h4 class="fw-bold mb-1"><i class="ti ti-life-buoy text-primary me-2"></i>Support Centre</h4>
                    <p class="text-muted mb-0 small">Guides &amp; FAQs for operating V-Commerce, how every module connects — and a direct line to our support team.</p>
                </div>
                <a href="<?= url('mpesa-setup') ?>" class="btn btn-outline-success"><i class="ti ti-device-mobile me-1"></i>M-Pesa Connect</a>
            </div>
        </div>

        <!-- FAQ search -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body py-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="ti ti-search"></i></span>
                    <input type="text" id="faqSearch" class="form-control" placeholder="Search help articles, e.g. “waybill”, “COD”, “M-Pesa”, “invoice payment”…">
                </div>
                <small class="text-muted">Can't find it below? Send us a message — a human on the V-Commerce team replies here.</small>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <!-- FAQs -->
                <?php foreach ($faqGroups as $group => $items): ?>
                <div class="card border-0 shadow-sm rounded-3 mb-3 faq-group">
                    <div class="card-header bg-transparent border-0 pt-3 pb-0"><h6 class="fw-bold mb-0"><?= htmlspecialchars($group) ?></h6></div>
                    <div class="card-body">
                        <div class="accordion" id="faq-<?= preg_replace('/[^a-z0-9]+/i', '-', strtolower($group)) ?>">
                            <?php foreach ($items as $idx => [$q, $a]): $aid = 'q' . md5($group . $idx); ?>
                            <div class="accordion-item faq-item" data-search="<?= htmlspecialchars(strtolower($group . ' ' . $q . ' ' . $a)) ?>">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $aid ?>" aria-expanded="false"><?= htmlspecialchars($q) ?></button>
                                </h2>
                                <div id="<?= $aid ?>" class="accordion-collapse collapse">
                                    <div class="accordion-body text-muted"><?= htmlspecialchars($a) ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <p class="text-muted small d-none" id="faqNoResults">No articles match your search yet — send us a message and we'll add one.</p>

                <!-- Module map -->
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3"><h6 class="fw-bold mb-0"><i class="ti ti-map-2 me-2 text-primary"></i>How the Modules Connect</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($moduleMap as [$icon, $name, $desc]): ?>
                            <div class="col-md-6">
                                <div class="d-flex gap-2">
                                    <span class="avatar avatar-sm rounded bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"><i class="ti <?= htmlspecialchars($icon) ?>"></i></span>
                                    <div><strong class="small"><?= htmlspecialchars($name) ?></strong><div class="small text-muted"><?= htmlspecialchars($desc) ?></div></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <hr>
                        <p class="small text-muted mb-0"><strong>Typical day:</strong> stock in via purchases/add products → sell at POS or invoice a customer → (logistics) book the shipment, tariffs price it, bundle onto a trip or master consolidation → deliver with POD → payment verified by M-Pesa webhook or recorded manually → reports reconcile everything.</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Contact form -->
                <div class="card border-0 shadow-sm rounded-3 mb-4" id="supportContactCard">
                    <div class="card-header bg-transparent border-0 pt-3"><h6 class="fw-bold mb-0"><i class="ti ti-mail-forward me-2 text-primary"></i>Start a New Conversation</h6></div>
                    <div class="card-body">
                        <form method="POST">
                            <?= vc_csrf_field() ?>
                            <input type="hidden" name="action" value="send_support_message">
                            <div class="mb-2">
                                <label class="form-label fw-semibold font-13">Subject *</label>
                                <input type="text" name="subject" class="form-control" required maxlength="220" placeholder="e.g. Waybill charges look wrong">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label fw-semibold font-13">Category</label>
                                    <select name="category" class="form-select">
                                        <option value="general">General help</option>
                                        <option value="account">Account &amp; subscription</option>
                                        <option value="billing">Billing &amp; payments</option>
                                        <option value="mpesa">M-Pesa connection</option>
                                        <option value="logistics">Logistics</option>
                                        <option value="pos">POS &amp; sales</option>
                                        <option value="technical">Technical problem</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold font-13">Priority</label>
                                    <select name="priority" class="form-select">
                                        <option value="low">Low</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent — business blocked</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold font-13">Module (optional)</label>
                                <input type="text" name="module" class="form-control" maxlength="80" placeholder="e.g. Shipments, POS, Invoices">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold font-13">Message *</label>
                                <textarea name="message" class="form-control" rows="5" required placeholder="Tell us what you were trying to do, what happened, and any reference numbers (waybill, invoice, receipt code)…"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="ti ti-send me-1"></i>Send to Support Team</button>
                            <small class="text-muted d-block mt-2">Replies land in “My requests” below. For urgent payment issues include the M-Pesa code and amount.</small>
                        </form>
                    </div>
                </div>

                <!-- My requests: live chat -->
                <style>
                    /* Chat — normal messenger feel: mine right (blue), theirs left (neutral).
                       Rows constrain bubbles (max-width + min-width:0) so nothing overflows. */
                    .chat-messages{height:340px;overflow-y:auto;padding:14px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;display:flex;flex-direction:column;gap:2px}
                    [data-theme="dark"] .chat-messages{background:#161b22;border-color:#30363d}
                    .chat-day{text-align:center;margin:12px 0 8px}
                    .chat-day span{display:inline-block;background:#e8edf5;color:#5b6b82;font-size:11px;font-weight:650;padding:3px 12px;border-radius:999px}
                    [data-theme="dark"] .chat-day span{background:#232b3a;color:#9fb0c9}
                    .chat-msg{display:flex;align-items:flex-end;gap:8px;max-width:80%;margin-top:2px}
                    .chat-msg.mine{align-self:flex-end;flex-direction:row-reverse}
                    .chat-msg.theirs{align-self:flex-start}
                    .chat-msg.grouped{margin-top:1px}
                    .chat-msg:not(.grouped){margin-top:10px}
                    .chat-ava{width:30px;height:30px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:#fff;background:linear-gradient(135deg,#176FB8,#38bdf8)}
                    .chat-msg.theirs .chat-ava{background:linear-gradient(135deg,#4f46e5,#06b6d4)}
                    .chat-msg.noava .chat-ava{visibility:hidden}
                    .chat-main{display:flex;flex-direction:column;max-width:100%;min-width:0}
                    .chat-msg.mine .chat-main{align-items:flex-end}
                    .chat-msg.theirs .chat-main{align-items:flex-start}
                    .chat-bubble{padding:9px 13px;border-radius:18px;font-size:13.5px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;max-width:100%}
                    .chat-row.mine .chat-bubble,.chat-msg.mine .chat-bubble{background:#176FB8;color:#fff;border-bottom-right-radius:6px;box-shadow:0 4px 12px -6px rgba(23,111,184,.55)}
                    .chat-row.theirs .chat-bubble,.chat-msg.theirs .chat-bubble{background:#fff;color:#1e293b;border:1px solid #e2e8f0;border-bottom-left-radius:6px;box-shadow:0 2px 8px -4px rgba(16,24,64,.12)}
                    [data-theme="dark"] .chat-msg.theirs .chat-bubble{background:#232b3a;color:#e6edf3;border-color:#2e3a4d}
                    .chat-meta{font-size:10.5px;color:#94a3b8;margin-top:3px;display:flex;align-items:center;gap:4px}
                    .chat-meta .ticks{color:#38bdf8;font-size:12px;line-height:1}
                    .chat-ticket-row{cursor:pointer;border-radius:8px}
                    .chat-ticket-row:hover{background:rgba(23,111,184,.07)}
                    .chat-ticket-row.active{background:rgba(23,111,184,.10)}
                    .chat-messages::-webkit-scrollbar,#chatTicketList::-webkit-scrollbar{width:5px}
                    .chat-messages::-webkit-scrollbar-thumb,#chatTicketList::-webkit-scrollbar-thumb{background:rgba(23,111,184,.35);border-radius:4px}
                    @media (max-width:575px){ .chat-msg{max-width:88%} }
                </style>
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-transparent border-0 pt-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="ti ti-brand-hipchat me-2 text-primary"></i>My Requests</h6>
                        <span class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary" id="btnNewConversation"><i class="ti ti-plus me-1"></i>New conversation</button>
                            <span class="small text-success"><span class="spinner-grow spinner-grow-sm" style="width:8px;height:8px"></span> live</span>
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <div id="chatTicketList" style="max-height:168px;overflow-y:auto">
                            <p class="text-muted small mb-0 p-1">Loading your conversations…</p>
                        </div>
                        <hr class="my-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="small" id="chatThreadTitle">Select a conversation</strong>
                            <span class="badge bg-warning text-dark d-none" id="chatThreadStatus"></span>
                        </div>
                        <div id="chatMessages" class="chat-messages">
                            <p class="text-muted small text-center mt-4 mb-0" id="chatEmptyHint">Pick a ticket above to read the conversation.<br>Replies from support appear here automatically.</p>
                        </div>
                        <form id="chatComposer" class="d-flex gap-2 mt-2">
                            <textarea id="chatInput" class="form-control" rows="2" maxlength="4000" placeholder="Type a reply to the support team…" disabled></textarea>
                            <button type="submit" id="chatSendBtn" class="btn btn-primary align-self-end" disabled title="Send"><i class="ti ti-send"></i></button>
                        </form>
                        <small class="text-muted">Enter to send · Shift+Enter for a new line. New replies also notify you in the top bar, even after you log out and back in.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once("inc/footer.php"); ?>
<script>
$(document).ready(function() {
    <?php if (!empty($flashSuccess)): ?>
    if (window.AppAlert) { AppAlert.success(<?= json_encode($flashSuccess) ?>); }
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
    if (window.AppAlert) { AppAlert.error(<?= json_encode($flashError) ?>); }
    <?php endif; ?>

    /* ============ Support Chat (auto-refreshing conversation) ============ */
    var CHAT_API = 'ajax/support_chat.php';
    var VC_CSRF = '<?= vc_csrf_token() ?>';
    var selectedTicketId = null;
    var knownMessageCount = 0;

    function escHtml(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }
    function fmtTime(dt) {
        if (!dt) return '';
        var d = new Date(String(dt).replace(' ', 'T'));
        return isNaN(d) ? dt : d.toLocaleString(undefined, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    }
    function statusBadge(status) {
        var cls = status === 'resolved' ? 'bg-success' : (status === 'closed' ? 'bg-secondary' : (status === 'in_progress' ? 'bg-primary' : 'bg-warning text-dark'));
        return '<span class="badge ' + cls + '">' + escHtml(String(status).replace('_', ' ')) + '</span>';
    }
    function scrollChatToBottom() {
        var box = document.getElementById('chatMessages');
        if (box) box.scrollTop = box.scrollHeight;
    }

    function fmtListTime(dt) {
        if (!dt) return '';
        var d = new Date(String(dt).replace(' ', 'T'));
        if (isNaN(d)) return String(dt);
        var now = new Date();
        var sameDay = d.toDateString() === now.toDateString();
        return sameDay
            ? d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' })
            : d.toLocaleDateString(undefined, { day: '2-digit', month: 'short' });
    }

    function renderTickets(tickets) {
        var list = $('#chatTicketList');
        if (!tickets || !tickets.length) {
            list.html('<p class="text-muted small mb-0 p-2 text-center">No conversations yet.<br>Send a message above to start a new conversation.</p>');
            return;
        }
        var html = '<div class="list-group list-group-flush">';
        tickets.forEach(function(t) {
            var unread = parseInt(t.unread_count, 10) || 0;
            var isOpen = String(t.id) === String(selectedTicketId);
            var senderLabel = t.last_sender_type === 'support' ? 'Support' : 'You';
            html += '<a href="javascript:void(0)" class="list-group-item list-group-item-action chat-ticket-row px-2 ' + (isOpen ? 'active' : '') + '" data-ticket-id="' + t.id + '">'
                + '<div class="d-flex gap-2 align-items-start">'
                + '<span class="avatar avatar-sm rounded-circle ' + (unread > 0 ? 'bg-primary text-white' : 'bg-light text-primary border') + ' d-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px"><i class="ti ti-headset"></i></span>'
                + '<div class="flex-grow-1" style="min-width:0">'
                + '<div class="d-flex justify-content-between gap-2 align-items-center">'
                + '<span class="' + (unread > 0 ? 'fw-bold text-dark' : 'text-muted') + ' small text-truncate">' + escHtml(t.subject) + '</span>'
                + '<small class="text-muted flex-shrink-0">' + fmtListTime(t.last_at || t.updated_at) + '</small>'
                + '</div>'
                + '<div class="small text-truncate ' + (unread > 0 ? 'text-dark fw-semibold' : 'text-muted') + '"><span class="fw-semibold">' + senderLabel + ':</span> ' + escHtml(t.last_message || '') + '</div>'
                + '<div class="d-flex align-items-center gap-2 mt-1">' + statusBadge(t.status)
                + (unread > 0 ? '<span class="badge bg-danger rounded-pill">' + unread + ' new</span>' : '<span class="small text-success"><i class="ti ti-checks me-1"></i>Read</span>')
                + '</div>'
                + '</div></div></a>';
        });
        html += '</div>';
        list.html(html);
        list.find('.chat-ticket-row').on('click', function() { selectTicket($(this).data('ticket-id')); });
    }

    function chatInitials(name) {
        var parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
        return ((parts[0] || '?')[0] + ((parts[1] || '')[0] || '')).toUpperCase();
    }
    function chatDayKey(dt) {
        var d = new Date(String(dt || '').replace(' ', 'T'));
        return isNaN(d) ? '' : d.toDateString();
    }
    function chatDayLabel(dt) {
        var d = new Date(String(dt || '').replace(' ', 'T'));
        if (isNaN(d)) return '';
        var today = new Date(); today.setHours(0,0,0,0);
        var yday = new Date(today); yday.setDate(yday.getDate() - 1);
        if (d.toDateString() === today.toDateString()) return 'Today';
        if (d.toDateString() === yday.toDateString()) return 'Yesterday';
        return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    }

    function renderMessages(messages) {
        var box = $('#chatMessages');
        if (!messages.length) {
            box.html('<p class="text-muted small text-center mt-4 mb-0">No messages yet.</p>');
            knownMessageCount = 0;
            return;
        }
        var nearBottom = box[0].scrollHeight - box.scrollTop() - box.outerHeight() < 80;
        var html = '', lastDay = '', lastType = null;
        messages.forEach(function(m) {
            var mine = m.sender_type === 'user';
            var who = mine ? 'You' : (m.sender_name || 'V-Commerce Support');
            var dk = chatDayKey(m.created_at);
            if (dk && dk !== lastDay) {
                html += '<div class="chat-day"><span>' + escHtml(chatDayLabel(m.created_at)) + '</span></div>';
                lastDay = dk; lastType = null;
            }
            var grouped = (lastType === m.sender_type);
            var ticks = mine ? (parseInt(m.is_read_by_support, 10) ? '<span class="ticks" title="Read by support"><i class="ti ti-checks"></i></span>' : '<span class="ticks" style="opacity:.45" title="Sent"><i class="ti ti-check"></i></span>') : '';
            html += '<div class="chat-msg ' + (mine ? 'mine' : 'theirs') + (grouped ? ' grouped noava' : '') + '">'
                + '<span class="chat-ava" aria-hidden="true">' + escHtml(chatInitials(mine ? 'You' : (m.sender_name || 'S'))) + '</span>'
                + '<div class="chat-main"><div class="chat-bubble">' + escHtml(m.message) + '</div>'
                + (grouped ? '' : '<div class="chat-meta">' + escHtml(who) + ' · ' + escHtml(fmtTime(m.created_at)) + ticks + '</div>')
                + '</div></div>';
            lastType = m.sender_type;
        });
        box.html(html);
        if (nearBottom || messages.length !== knownMessageCount) scrollChatToBottom();
        knownMessageCount = messages.length;
    }

    function loadTickets(done) {
        $.get(CHAT_API, { action: 'list_tickets' }, function(res) {
            if (res && res.success) {
                renderTickets(res.tickets || []);
                if (done) done(res.tickets || []);
            } else {
                showListError((res && res.message) || 'This conversation list could not be loaded.');
                if (done) done([]);
            }
        }, 'json').fail(function() {
            showListError('Could not reach the server to load your conversations.');
            if (done) done([]);
        });
    }

    function showListError(msg) {
        $('#chatTicketList').html('<div class="text-center p-3"><div class="text-danger small mb-2"><i class="ti ti-alert-triangle me-1"></i>' + escHtml(msg) + '</div>'
            + '<button type="button" class="btn btn-sm btn-outline-primary" id="btnRetryTickets"><i class="ti ti-refresh me-1"></i>Retry</button></div>');
        $('#btnRetryTickets').on('click', function() {
            $('#chatTicketList').html('<p class="text-muted small mb-0 p-2 text-center">Loading your conversations…</p>');
            loadTickets();
        });
    }

    function loadThread(polling) {
        if (!selectedTicketId) return;
        $.get(CHAT_API, { action: 'get_thread', ticket_id: selectedTicketId }, function(res) {
            if (!res || !res.success) return;
            var t = res.ticket || {};
            $('#chatThreadTitle').text('#' + t.id + ' · ' + (t.subject || 'Conversation'));
            var st = $('#chatThreadStatus');
            st.removeClass('d-none bg-success bg-warning bg-secondary bg-primary text-dark')
              .addClass(t.status === 'resolved' ? 'bg-success' : (t.status === 'closed' ? 'bg-secondary' : (t.status === 'in_progress' ? 'bg-primary' : 'bg-warning text-dark')))
              .text(String(t.status || '').replace('_', ' '));
            renderMessages(res.messages || []);
            loadTickets(); // opening the thread marked support replies read — refresh badges/list
            if (window.VC_SUPPORT_REFRESH) { window.VC_SUPPORT_REFRESH(); }
            if (!polling) scrollChatToBottom();
        }, 'json').fail(function() {});
    }

    function selectTicket(id) {
        selectedTicketId = id;
        knownMessageCount = 0;
        $('#chatInput').prop('disabled', false).focus();
        $('#chatSendBtn').prop('disabled', false);
        $('#chatMessages').html('<p class="text-muted small text-center mt-4 mb-0">Loading conversation…</p>');
        loadThread(false);
        loadTickets();
        try { history.replaceState(null, '', '#ticket-' + id); } catch (e) {}
    }

    $('#chatComposer').on('submit', function(e) {
        e.preventDefault();
        var text = $.trim($('#chatInput').val());
        if (!text || !selectedTicketId) return;
        var btn = $('#chatSendBtn');
        btn.prop('disabled', true);
        $.post(CHAT_API, { action: 'send_message', as: 'user', vc_csrf: VC_CSRF, ticket_id: selectedTicketId, message: text }, function(res) {
            btn.prop('disabled', false);
            if (res && res.success) {
                $('#chatInput').val('');
                loadThread(false);
                loadTickets();
            } else if (window.AppAlert) {
                AppAlert.error((res && res.message) || 'Could not send your message.');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            if (window.AppAlert) { AppAlert.error('Could not reach the server. Please try again.', 'Network Error'); }
        });
    });

    $('#chatInput').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $('#chatComposer').trigger('submit');
        }
    });

    $('#btnNewConversation').on('click', function() {
        var card = document.getElementById('supportContactCard');
        if (card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var subject = card.querySelector('input[name="subject"]');
            if (subject) { subject.focus(); }
        }
    });

    var hashMatch = location.hash.match(/ticket-(\d+)/);
    loadTickets(function(tickets) {
        var initial = hashMatch ? parseInt(hashMatch[1], 10) : (tickets.length ? parseInt(tickets[0].id, 10) : null);
        if (initial) selectTicket(initial);
    });

    // Auto-refresh: new support replies appear without reloading the page.
    setInterval(function() {
        loadTickets();
        if (selectedTicketId) loadThread(true);
    }, 5000);

    $('#faqSearch').on('input', function() {
        var q = $(this).val().trim().toLowerCase();
        var visible = 0;
        $('.faq-item').each(function() {
            var show = q === '' || $(this).data('search').indexOf(q) !== -1;
            $(this).toggle(show);
            if (show) visible++;
        });
        $('.faq-group').each(function() {
            $(this).toggle($(this).find('.faq-item:visible').length > 0);
        });
        $('#faqNoResults').toggleClass('d-none', visible > 0);
    });
});
</script>
