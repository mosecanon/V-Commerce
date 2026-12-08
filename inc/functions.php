<?php
if (!defined('BASE_URL')) {
    // Check if POS has its own explicit APP_URL defined in a local .env file
    $envUrl = null;
    $posEnv = __DIR__ . '/../.env';
    if (file_exists($posEnv)) {
        require_once __DIR__ . '/env.php';
        if (class_exists('Environment')) {
            $envUrl = Environment::get('APP_URL') ?: Environment::get('POS_URL');
        }
    }

    if (!empty($envUrl)) {
        define('BASE_URL', rtrim($envUrl, '/') . '/');
    } elseif (isset($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');
        $protocol = $isHttps ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        
        $appDir = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: (__DIR__ . '/..'));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';

        if (!empty($docRoot) && strpos($appDir, $docRoot) === 0) {
            $rel = substr($appDir, strlen($docRoot));
            $basePath = '/' . trim(str_replace('\\', '/', $rel), '/') . '/';
            if ($basePath === '//') {
                $basePath = '/';
            }
        } else {
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            if (strpos($scriptName, '/pos/') === 0) {
                $basePath = '/pos/';
            } else {
                $basePath = '/';
            }
        }
        define('BASE_URL', $protocol . $host . $basePath);
    } else {
        define('BASE_URL', 'http://localhost/pos/');
    }
}

if (!function_exists('url')) {
    function url($path = ''){
        return BASE_URL . ltrim($path, '/');
    }
}