<?php
require_once __DIR__ . '/inc/dbconn.php';
global $pdo;

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$branch_id = $_GET['id'] ?? 'all';

if ($branch_id === 'all' || $branch_id === '0' || $branch_id === '') {
    $_SESSION['branch_id'] = 0;
    $_SESSION['branch_name'] = 'All Branches';
} else {
    $bId = (int)$branch_id;
    $stmt = $pdo->prepare("SELECT id, name FROM branches WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$bId, $tenant_id]);
    $branch = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($branch) {
        $_SESSION['branch_id'] = (int)$branch['id'];
        $_SESSION['branch_name'] = $branch['name'];
    }
}

// Redirect back or dashboard
$referer = $_SERVER['HTTP_REFERER'] ?? url('dashboard');
header('Location: ' . $referer);
exit;
