<?php
/**
 * Product tour bootstrap (included at the end of inc/navigation.php).
 * Emits window.VC_TOUR + the tour script when the current user has not seen
 * the tour yet, or when ?tour=1 requests a replay. The tour JS itself then
 * decides whether to auto-start (dashboard only, unless replaying).
 */
if (!empty($_SESSION['uid'])) {
    $tourSeen = false;
    try {
        $tourStmt = $pdo->prepare("SELECT tour_seen_at FROM user_preferences WHERE user_id = ? LIMIT 1");
        $tourStmt->execute([(int)$_SESSION['uid']]);
        $tourSeen = !empty($tourStmt->fetchColumn());
    } catch (Throwable $e) {
        $tourSeen = false;
    }
    $tourOnDashboard = basename((string)($_SERVER['PHP_SELF'] ?? '')) === 'dashboard.php';
    $tourReplay = isset($_GET['tour']) && (string)$_GET['tour'] === '1';

    if ($tourReplay || !$tourSeen) {
        if (!function_exists('vc_csrf_token')) {
            require_once __DIR__ . '/csrf.php';
        }
        ?>
        <script>
        window.VC_TOUR = {
            seen: <?= $tourSeen ? 'true' : 'false' ?>,
            onDashboard: <?= $tourOnDashboard ? 'true' : 'false' ?>,
            replay: <?= $tourReplay ? 'true' : 'false' ?>,
            csrf: '<?= htmlspecialchars(vc_csrf_token(), ENT_QUOTES) ?>',
            modulesUrl: '<?= htmlspecialchars(url('company-profile') . '#modules', ENT_QUOTES) ?>'
        };
        </script>
        <script src="<?= $base_url ?>assets/js/product-tour.js"></script>
        <?php
    }
}
