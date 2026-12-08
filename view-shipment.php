<?php
/**
 * V-Commerce - View Shipment Redirect
 */
$viewParam = trim($_GET['uuid'] ?? $_GET['id'] ?? ($_GET['params'][0] ?? ''));
header('Location: ' . url('shipments') . (!empty($viewParam) ? '?view=' . urlencode($viewParam) : ''));
exit;
