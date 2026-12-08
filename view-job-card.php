<?php
/**
 * V-Commerce - View Job Card Redirect
 */
$viewParam = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
header('Location: ' . url('job-cards') . '?view=' . urlencode($viewParam));
exit;
