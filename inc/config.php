<?php
$site_name = 'V-Commerce';
$app_version = '2.0';
if (!defined('APP_VERSION')) define('APP_VERSION', '2.0');
$site_email = 'info@veen.africa';
$site_hotline = '+254 741 575274';
$site_address = 'P.O. Box 1234, Nairobi, Kenya';

// ==========================================
// GOOGLE AUTHENTICATION CONFIGURATION
// ==========================================
include_once __DIR__ . '/functions.php';

// Place your Google Cloud Console OAuth 2.0 credentials below.
// Authorized JavaScript origins: http://localhost (or your live domain, e.g. https://pos.veen.africa)
// Authorized redirect URIs:      http://localhost/pos/auth/google/callback or https://v-commerce.veen.africa/auth/google/callback
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
}
if (!defined('GOOGLE_REDIRECT_URI')) {
    define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: url('auth/google/callback'));
}

// ==========================================
// PAYSTACK PAYMENT GATEWAY CONFIGURATION
// ==========================================
if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: '');
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: '');
}