<?php
include_once 'inc/dbconn.php';
include_once 'inc/config.php';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
    
<head>

    <!-- Meta Tags -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Primary Meta -->
    <title>Register - <?php echo $site_name; ?> | Cloud-based Point of Sale for Businesses</title>
    <meta name="description" content="Register today for <?php echo $site_name; ?> – a cloud-based Point of Sale system built for supermarkets, pharmacies, restaurants, hotels, clubs, and retail shops. Step-by-step registration to manage sales, inventory, and billing seamlessly.">
    <meta name="keywords" content="register POS system, SaaS POS signup, point of sale registration, cloud-based POS, inventory management, retail POS, supermarket POS, pharmacy POS, hotel POS, bar and club POS, business management software">
    <meta name="author" content="<?php echo $site_name; ?>">
    <meta name="robots" content="index, follow">

    <!-- Open Graph / Facebook -->
    <meta property="og:title" content="Register - <?php echo $site_name; ?> | Cloud-based POS for Businesses">
    <meta property="og:description" content="Sign up for <?php echo $site_name; ?> in a few easy steps. Perfect for supermarkets, pharmacies, retail shops, hotels, and clubs.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://yourdomain.com/register">
    <meta property="og:image" content="https://yourdomain.com/assets/img/pos-register-preview.png">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Register - <?php echo $site_name; ?>">
    <meta name="twitter:description" content="Join <?php echo $site_name; ?> today – streamline sales, billing, and inventory for your business in minutes.">
    <meta name="twitter:image" content="https://yourdomain.com/assets/img/pos-register-preview.png">
    <meta name="csrf-token" content="<?= $csrf ?>">
    
    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/favicon.png">

    <!-- Apple Touch Icon -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/img/apple-touch-icon.png">
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    
    <!-- Fontawesome CSS -->
    <link rel="stylesheet" href="assets/plugins/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="assets/plugins/fontawesome/css/all.min.css">

    <!-- Tabler Icon CSS -->
    <link rel="stylesheet" href="assets/plugins/tabler-icons/tabler-icons.min.css">

    <!-- Main CSS
    <link rel="stylesheet" href="assets/css/style.css"> -->

</head>