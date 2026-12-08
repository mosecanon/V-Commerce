<?php
/**
 * V-Commerce - Edit Job Card Redirect / Wrapper
 */
if (!empty($_GET['params'][0])) {
    $param = trim($_GET['params'][0]);
    if (is_numeric($param)) {
        $_GET['id'] = (int)$param;
    } else {
        $_GET['uuid'] = $param;
    }
}
require_once __DIR__ . '/create-job-card.php';
