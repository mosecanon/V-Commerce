<?php
/**
 * Veen Africa Quotation Generator
 * Dark Theme — Centered Layout — Redis Cached — Auto-Save — Analytics
 * Next-Gen Design with Glassmorphism & Micro-interactions
 */

require_once 'inc/dbconn.php';
require_once 'inc/redis.php';
require_once 'inc/analytics.php';

// Session required for analytics tracking
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Track page view
$analytics = new InvoiceAnalytics($pdo);
$analytics->track('page_view', [
    'page'     => 'quotation_generator',
    'referrer' => $_SERVER['HTTP_REFERER'] ?? ''
]);

// ─── FETCH RECENT QUOTATIONS (Redis Cached, max 5) ───
$recentQuotations = [];
$user_ip = $_SERVER['REMOTE_ADDR'];
$cacheKey = 'recent_quotations:' . md5($user_ip);

// Try Redis first
$recentQuotations = VeenRedis::get($cacheKey);

if ($recentQuotations === null) {
    try {
        $stmt = $pdo->prepare("SELECT id, quotation_number, client_name, total_amount, currency_symbol, status, quotation_date, created_at 
                    FROM quotations WHERE ip_address = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_ip]);
        $recentQuotations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Cache for 1 hour
        VeenRedis::set($cacheKey, $recentQuotations, 3600);
        
        // Auto-cleanup: keep only 5 in database for this IP
        $pdo->prepare("DELETE FROM quotations WHERE ip_address = ? AND id NOT IN (
            SELECT id FROM (SELECT id FROM quotations WHERE ip_address = ? ORDER BY created_at DESC LIMIT 5) as tmp
        )")->execute([$user_ip, $user_ip]);
        
    } catch (PDOException $e) {
        $recentQuotations = [];
    }
}

// ─── FETCH QUOTATION FOR MODAL VIEW ───
$previewQuotation = null;
$previewItems = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewId = intval($_GET['view']);
    $stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
    $stmt->execute([$viewId]);
    $previewQuotation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($previewQuotation) {
        $itemStmt = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order");
        $itemStmt->execute([$viewId]);
        $previewItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<?php include 'inc/navigation.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <meta name="keywords"
          content="quotation generator, free quotation generator, quotation maker, free quotation maker, online quotation generator, quotation generator PDF, create quotation online, business quotation template, professional quotation maker, quotation maker Kenya, free quotation generator Kenya, multi currency quotation generator">

    <meta name="robots" content="index, follow, max-image-preview:large">

    <link rel="canonical" href="https://veen.africa/generate-quotation">

    <meta name="author" content="Veen Africa">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title"
          content="Free Quotation Generator Online | Create Professional PDF Quotes">
    <meta property="og:description"
          content="Create professional, branded quotations online for free. Add your logo, taxes, discounts and multiple currencies, then download your quotation as a PDF.">
    <meta property="og:url" content="https://veen.africa/generate-quotation">
    <meta property="og:site_name" content="Veen Africa">

    <!-- Twitter / X -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title"
          content="Free Quotation Generator Online | Veen Africa">
    <meta name="twitter:description"
          content="Create professional PDF quotations online for free. No sign-up required.">
    <meta name="twitter:image"
          content="https://veen.africa/images/quotation-generator-og-image.webp">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebApplication",
        "name": "Veen Africa Free Quotation Generator",
        "url": "https://veen.africa/generate-quotation",
        "description": "Free online quotation generator for creating professional, branded PDF quotations.",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web Browser",
        "offers": {
            "@type": "Offer",
            "price": "0",
            "priceCurrency": "USD"
        },
        "provider": {
            "@type": "Organization",
            "name": "Veen Africa",
            "url": "https://veen.africa"
        },
        "featureList": [
            "Free quotation generator",
            "PDF quotation generation",
            "Multi-currency quotations",
            "Tax and VAT calculations",
            "Discount calculations",
            "Company logo upload",
            "Professional quotation templates",
            "No sign-up required"
        ]
    }
    </script>

    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": [
            {
                "@type": "ListItem",
                "position": 1,
                "name": "Veen Africa",
                "item": "https://veen.africa/"
            },
            {
                "@type": "ListItem",
                "position": 2,
                "name": "Business Tools",
                "item": "https://veen.africa/"
            },
            {
                "@type": "ListItem",
                "position": 3,
                "name": "Free Quotation Generator",
                "item": "https://veen.africa/generate-quotation"
            }
        ]
    }
    </script>
    <style>
        /* ─── CSS VARIABLES ─── */
        :root {
            --bg-primary: #0A0A0F;
            --bg-secondary: #0f0f16;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-glass: rgba(255, 255, 255, 0.05);
            --border-light: rgba(255, 255, 255, 0.08);
            --border-hover: rgba(255, 255, 255, 0.15);
            --text-primary: #F0F0F5;
            --text-secondary: #A0A0B0;
            --text-muted: #606070;
            --text-dim: #3A3A4A;
            --shadow-card: 0 8px 32px rgba(0, 0, 0, 0.4);
            --shadow-glow: 0 0 60px rgba(106, 71, 237, 0.15);
            
            --gradient-primary: linear-gradient(135deg, #6A47ED 0%, #8B6CF6 50%, #A78BFA 100%);
            --gradient-secondary: linear-gradient(135deg, #00D4AA 0%, #00B894 100%);
            --gradient-accent: linear-gradient(135deg, #FF6B6B 0%, #FF8E53 100%);
            --gradient-dark: linear-gradient(135deg, #0A0A0F 0%, #1A1A2E 100%);
            
            --glow-purple: rgba(106, 71, 237, 0.3);
            --glow-teal: rgba(0, 212, 170, 0.3);
            
            --radius-lg: 20px;
            --radius-md: 14px;
            --radius-sm: 10px;
            --radius-xs: 6px;
            
            --transition-fast: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-medium: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ─── RESET & BASE ─── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ─── SCROLLBAR ─── */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-secondary); }
        ::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-secondary); }

        /* ─── ANIMATIONS ─── */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes scaleIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        @keyframes glowPulse {
            0%, 100% { box-shadow: 0 0 20px rgba(255, 107, 107, 0.3), 0 4px 16px rgba(255, 107, 107, 0.2); }
            50% { box-shadow: 0 0 40px rgba(255, 107, 107, 0.6), 0 8px 30px rgba(255, 107, 107, 0.4); }
        }

        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.7s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ─── SECTION LABEL ─── */
        .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            background: rgba(106, 71, 237, 0.12);
            border: 1px solid rgba(106, 71, 237, 0.2);
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            color: #A78BFA;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 16px;
        }
        .section-label i { font-size: 0.6rem; }

        .text-gradient {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ─── PAGE HEADER ─── */
        .page-header-section {
            padding-top: 120px;
            padding-bottom: 40px;
            background: var(--bg-primary);
            position: relative;
            overflow: hidden;
        }
        .page-header-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(106, 71, 237, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .page-header-section::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(0, 212, 170, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        .page-header h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 3.2rem;
            font-weight: 700;
            line-height: 1.1;
            color: #fff;
            margin-bottom: 12px;
            letter-spacing: -1.5px;
        }
        .page-header h1 .text-gradient {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .page-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            line-height: 1.7;
            max-width: 560px;
            margin: 0 auto;
        }

        /* ─── GLASS CARD ─── */
        .glass-card {
            background: var(--bg-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            transition: all var(--transition-medium);
        }
        .glass-card:hover {
            border-color: var(--border-hover);
            box-shadow: var(--shadow-card), var(--shadow-glow);
        }

        /* ─── FORM SECTIONS ─── */
        .form-section {
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            padding: 28px 32px;
            margin-bottom: 20px;
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }
        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity var(--transition-medium);
        }
        .form-section:hover::before {
            opacity: 1;
        }
        .form-section:hover {
            border-color: var(--border-hover);
            box-shadow: var(--shadow-card);
            transform: translateY(-2px);
        }

        .form-section-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-light);
        }
        .form-section-title i {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(106, 71, 237, 0.12);
            border-radius: 8px;
            color: #8B6CF6;
            font-size: 0.85rem;
        }

        /* ─── FORM GRID ─── */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group-full { grid-column: 1 / -1; }
        
        .form-group label {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .form-group label .required {
            color: #EF4444;
            font-size: 0.6rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 16px;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-primary);
            transition: all var(--transition-fast);
            outline: none;
            width: 100%;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #6A47ED;
            box-shadow: 0 0 0 4px rgba(106, 71, 237, 0.12);
            background: rgba(255, 255, 255, 0.05);
        }
        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: var(--text-muted);
        }
        .form-group select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23606070' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            padding-right: 40px;
        }
        select option {
            background: #1A1A2E;
            color: #F0F0F5;
            padding: 8px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
            line-height: 1.6;
        }

        /* ─── LOGO UPLOAD ─── */
        .logo-upload {
            position: relative;
            width: 100%;
        }
        .logo-upload-inner {
            border: 2px dashed var(--border-light);
            border-radius: var(--radius-sm);
            padding: 24px 20px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-medium);
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.02);
        }
        .logo-upload-inner:hover {
            border-color: #6A47ED;
            background: rgba(106, 71, 237, 0.05);
            color: var(--text-primary);
            transform: scale(1.01);
        }
        .logo-upload-inner i {
            font-size: 2rem;
            display: block;
            margin-bottom: 8px;
            color: #6A47ED;
        }
        .logo-upload-inner span {
            font-size: 0.9rem;
            font-weight: 500;
            display: block;
        }
        .logo-upload-inner small {
            font-size: 0.7rem;
            color: var(--text-muted);
            display: block;
            margin-top: 4px;
        }
        .logo-preview {
            position: relative;
            display: inline-block;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-sm);
            padding: 8px 12px;
            background: rgba(255, 255, 255, 0.03);
        }
        .logo-preview img {
            max-width: 120px;
            max-height: 70px;
            object-fit: contain;
            border-radius: var(--radius-xs);
        }
        .logo-remove {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 26px;
            height: 26px;
            background: #EF4444;
            border: none;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.6rem;
            transition: transform var(--transition-fast);
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
        }
        .logo-remove:hover { transform: scale(1.15); }

        /* ─── ITEMS CONTAINER ─── */
        .items-container {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .item-row {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            padding: 18px 20px;
            transition: all var(--transition-medium);
        }
        .item-row:hover {
            border-color: var(--border-hover);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .item-row-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-light);
        }
        .item-row-number {
            font-weight: 700;
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-family: 'Space Grotesk', sans-serif;
        }
        .btn-icon-remove {
            width: 30px;
            height: 30px;
            background: transparent;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            color: #EF4444;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            font-size: 0.75rem;
        }
        .btn-icon-remove:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: #EF4444;
            transform: scale(1.05);
        }

        .item-row-body {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .item-field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .item-field-group label {
            font-size: 0.6rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .item-field-group input {
            padding: 10px 12px;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-xs);
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            background: rgba(255, 255, 255, 0.02);
            color: var(--text-primary);
            outline: none;
            transition: all var(--transition-fast);
            width: 100%;
        }
        .item-field-group input:focus {
            border-color: #6A47ED;
            box-shadow: 0 0 0 3px rgba(106, 71, 237, 0.1);
        }
        .item-field-group input::placeholder {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .item-row-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 10px;
        }

        .item-total-display {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            padding-top: 10px;
            margin-top: 6px;
            border-top: 1px solid var(--border-light);
        }
        .item-total-display span {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .item-total-display strong {
            font-size: 1.1rem;
            font-weight: 700;
            color: #00D4AA;
            font-family: 'Space Grotesk', sans-serif;
        }

        .btn-add-item {
            width: 100%;
            padding: 14px;
            background: rgba(106, 71, 237, 0.08);
            border: 2px dashed rgba(106, 71, 237, 0.2);
            border-radius: var(--radius-sm);
            color: #A78BFA;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all var(--transition-medium);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: 'Inter', sans-serif;
            margin-top: 4px;
        }
        .btn-add-item:hover {
            background: rgba(106, 71, 237, 0.15);
            border-color: rgba(106, 71, 237, 0.4);
            transform: translateY(-2px);
        }
        .btn-add-item i { font-size: 0.8rem; }

        /* ─── BUTTONS ─── */
        .btn {
            padding: 12px 28px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all var(--transition-medium);
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 4px 20px rgba(106, 71, 237, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(106, 71, 237, 0.4);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-light);
            color: var(--text-primary);
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--border-hover);
            transform: translateY(-2px);
        }
        .btn-success {
            background: var(--gradient-secondary);
            color: white;
            box-shadow: 0 4px 20px rgba(0, 212, 170, 0.3);
        }
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 212, 170, 0.4);
        }
        .btn-danger {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }
        .btn-danger:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: translateY(-2px);
        }
        .btn-glow {
            background: var(--gradient-accent);
            color: white;
            box-shadow: 0 0 30px rgba(255, 107, 107, 0.3), 0 4px 20px rgba(255, 107, 107, 0.2);
            animation: glowPulse 3s ease-in-out infinite;
            padding: 16px 40px;
            font-size: 1.05rem;
            font-weight: 800;
        }
        .btn-glow::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shimmer 4s infinite;
        }
        .btn-glow:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 0 50px rgba(255, 107, 107, 0.5), 0 8px 30px rgba(255, 107, 107, 0.3);
        }
        .btn-large {
            padding: 16px 36px;
            font-size: 1rem;
        }
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.8rem;
        }
        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* ─── FORM ACTIONS ─── */
        .form-actions {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            padding-top: 8px;
        }
        .form-actions .btn {
            flex: 0 1 auto;
        }

        /* ─── TEMPLATE SELECTOR ─── */
        .template-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
        }
        .template-card {
            position: relative;
            background: rgba(255, 255, 255, 0.02);
            border: 2px solid var(--border-light);
            border-radius: var(--radius-md);
            padding: 14px 10px;
            cursor: pointer;
            text-align: center;
            transition: all var(--transition-medium);
        }
        .template-card:hover {
            border-color: var(--border-hover);
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }
        .template-card.active {
            border-color: #6A47ED;
            background: rgba(106, 71, 237, 0.08);
            box-shadow: 0 0 0 4px rgba(106, 71, 237, 0.12);
        }
        .template-preview {
            width: 100%;
            height: 60px;
            border-radius: var(--radius-xs);
            margin-bottom: 8px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .template-name {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 2px;
        }
        .template-desc {
            display: block;
            font-size: 0.6rem;
            color: var(--text-muted);
        }
        .template-card .check-mark {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.6rem;
            opacity: 0;
            transform: scale(0);
            transition: all var(--transition-medium);
        }
        .template-card.active .check-mark {
            opacity: 1;
            transform: scale(1);
        }

        /* ─── LOADING OVERLAY ─── */
        .loading-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(10, 10, 15, 0.92);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        .loading-overlay.active { display: flex; }
        .loading-spinner { text-align: center; }
        .spinner {
            width: 56px;
            height: 56px;
            border: 3px solid rgba(106, 71, 237, 0.15);
            border-top-color: #6A47ED;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .loading-spinner p {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.1rem;
            color: var(--text-primary);
        }
        .loading-spinner .loading-dots::after {
            content: '...';
            animation: dots 1.5s steps(4, end) infinite;
        }
        @keyframes dots {
            0% { content: ''; }
            25% { content: '.'; }
            50% { content: '..'; }
            75% { content: '...'; }
        }

        /* ─── ALERT ─── */
        .alert-container {
            margin-bottom: 20px;
            display: none;
        }
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: flex-start;
            gap: 14px;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        .alert-success {
            background: rgba(0, 212, 170, 0.1);
            border: 1px solid rgba(0, 212, 170, 0.2);
            color: #00D4AA;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: #F59E0B;
        }
        .alert i { font-size: 1.2rem; flex-shrink: 0; margin-top: 2px; }

        /* ─── TOAST ─── */
        .toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 420px;
            width: 100%;
        }
        .toast {
            background: var(--bg-secondary);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border-left: 4px solid;
        }
        .toast.success { border-left-color: #10B981; }
        .toast.error { border-left-color: #EF4444; }
        .toast.warning { border-left-color: #F59E0B; }
        .toast.info { border-left-color: #3B82F6; }
        .toast-icon { font-size: 1.2rem; flex-shrink: 0; }
        .toast.success .toast-icon { color: #10B981; }
        .toast.error .toast-icon { color: #EF4444; }
        .toast.warning .toast-icon { color: #F59E0B; }
        .toast.info .toast-icon { color: #3B82F6; }
        .toast-content { flex: 1; }
        .toast-title { font-weight: 700; font-size: 0.85rem; color: var(--text-primary); margin-bottom: 2px; }
        .toast-message { font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; }
        .toast-close {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 1rem;
            padding: 0 4px;
            flex-shrink: 0;
        }
        .toast-close:hover { color: var(--text-primary); }
        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
        }
        .toast-progress-bar {
            height: 100%;
            width: 100%;
            animation: shrink 4s linear forwards;
            transform-origin: left;
        }
        .toast.success .toast-progress-bar { background: #10B981; }
        .toast.error .toast-progress-bar { background: #EF4444; }
        .toast.warning .toast-progress-bar { background: #F59E0B; }
        .toast.info .toast-progress-bar { background: #3B82F6; }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        @keyframes shrink {
            from { transform: scaleX(1); }
            to { transform: scaleX(0); }
        }
        .toast.hide { animation: slideOutRight 0.3s ease forwards; }

        /* ─── RECENT QUOTATIONS TABLE ─── */
        .table-wrapper {
            overflow-x: auto;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            background: var(--bg-card);
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .data-table th {
            background: rgba(255, 255, 255, 0.03);
            padding: 14px 16px;
            text-align: left;
            font-weight: 700;
            color: var(--text-secondary);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--border-light);
            white-space: nowrap;
        }
        .data-table td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-light);
            color: var(--text-primary);
            vertical-align: middle;
        }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tr:hover td { background: rgba(106, 71, 237, 0.04); }

        .status-badge {
            display: inline-flex;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            gap: 4px;
            align-items: center;
        }
        .status-draft { background: rgba(107, 107, 123, 0.15); color: var(--text-muted); }
        .status-sent { background: rgba(106, 71, 237, 0.15); color: #8B6CF6; }
        .status-viewed { background: rgba(59, 130, 246, 0.15); color: #3B82F6; }
        .status-accepted { background: rgba(0, 212, 170, 0.15); color: #00D4AA; }
        .status-declined { background: rgba(239, 68, 68, 0.15); color: #EF4444; }
        .status-expired { background: rgba(245, 158, 11, 0.15); color: #F59E0B; }

        .table-actions {
            display: flex;
            gap: 6px;
        }
        .btn-icon-sm {
            width: 32px;
            height: 32px;
            background: transparent;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all var(--transition-fast);
            font-size: 0.75rem;
        }
        .btn-icon-sm:hover {
            background: var(--gradient-primary);
            border-color: transparent;
            color: white;
            transform: scale(1.05);
        }

        /* ─── QUOTATION CTA ─── */
        .quotation-cta {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-secondary);
            text-decoration: none;
            background: transparent;
            border: 1px solid var(--border-light);
            transition: all var(--transition-medium);
        }
        .quotation-cta:hover {
            color: #A78BFA;
            border-color: #6A47ED;
            background: rgba(106, 71, 237, 0.05);
            transform: translateY(-2px);
        }
        .quotation-cta i { color: #6A47ED; }
        .quotation-cta strong { color: var(--text-primary); font-weight: 700; }

        /* ─── MODAL ─── */
        .modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-y: auto;
        }
        .modal-overlay.active { display: flex; }
        .modal-container {
            background: var(--bg-secondary);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
            animation: modalIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes modalIn {
            from { opacity: 0; transform: translateY(30px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-light);
            position: sticky;
            top: 0;
            background: var(--bg-secondary);
            z-index: 10;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        .modal-header h3 {
            font-size: 1rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Space Grotesk', sans-serif;
        }
        .modal-header h3 i { color: #6A47ED; }
        .modal-close {
            width: 34px;
            height: 34px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-light);
            border-radius: 8px;
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            font-size: 0.9rem;
        }
        .modal-close:hover {
            background: #EF4444;
            border-color: #EF4444;
            color: white;
        }
        .modal-body { padding: 24px; }
        .modal-footer {
            display: flex;
            gap: 10px;
            padding: 16px 24px;
            border-top: 1px solid var(--border-light);
            position: sticky;
            bottom: 0;
            background: var(--bg-secondary);
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
            flex-wrap: wrap;
        }

        /* ─── QUOTATION PREVIEW CARD ─── */
        .quotation-preview-card {
            background: #1A1A2E;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-card);
            font-family: 'Inter', sans-serif;
            color: #E8E8F0;
            max-width: 100%;
            overflow: hidden;
        }
        .qp-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.06);
        }
        .qp-company { display: flex; gap: 14px; align-items: flex-start; }
        .qp-logo {
            width: 56px;
            height: 56px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
            overflow: hidden;
        }
        .qp-logo img { width: 100%; height: 100%; object-fit: cover; }
        .qp-company-info h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 2px;
        }
        .qp-company-info p {
            font-size: 0.75rem;
            color: #9A9AB0;
            line-height: 1.4;
            margin: 0;
        }
        .qp-meta { text-align: right; }
        .qp-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #A78BFA;
            letter-spacing: 2px;
            line-height: 1;
        }
        .qp-number {
            font-size: 0.85rem;
            color: #9A9AB0;
            margin-top: 4px;
            font-weight: 500;
        }
        .qp-status {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 12px;
            background: rgba(106, 71, 237, 0.15);
            border: 1px solid rgba(106, 71, 237, 0.2);
            border-radius: 100px;
            font-size: 0.6rem;
            font-weight: 700;
            color: #A78BFA;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .qp-client-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 24px;
            gap: 24px;
        }
        .qp-bill-to label {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9A9AB0;
            font-weight: 700;
            margin-bottom: 6px;
            display: block;
        }
        .qp-bill-to h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 4px;
        }
        .qp-bill-to p {
            font-size: 0.75rem;
            color: #9A9AB0;
            line-height: 1.4;
            margin: 0;
        }
        .qp-dates { min-width: 160px; }
        .qp-date-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .qp-date-row:last-child { border-bottom: none; }
        .qp-date-row span { font-size: 0.7rem; color: #9A9AB0; }
        .qp-date-row strong { font-size: 0.8rem; color: #fff; font-weight: 600; }

        .qp-items-section { margin-bottom: 24px; }
        .qp-items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }
        .qp-items-table th {
            background: rgba(255, 255, 255, 0.04);
            padding: 10px 12px;
            text-align: left;
            font-weight: 700;
            color: #9A9AB0;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.06);
        }
        .qp-items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            color: #E8E8F0;
        }
        .qp-items-table .text-right { text-align: right; }

        .qp-totals-section {
            margin-left: auto;
            max-width: 280px;
            margin-bottom: 24px;
            padding-top: 12px;
            border-top: 2px solid rgba(255, 255, 255, 0.06);
        }
        .qp-totals-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
        }
        .qp-totals-row span { font-size: 0.85rem; color: #9A9AB0; }
        .qp-totals-row strong { font-size: 0.85rem; color: #fff; font-weight: 600; }
        .qp-total-row {
            padding: 10px 0;
            margin-top: 4px;
            border-top: 2px solid rgba(255, 255, 255, 0.08);
        }
        .qp-total-row span { font-size: 1rem; font-weight: 700; color: #fff; }
        .qp-total-row strong { font-size: 1.2rem; font-weight: 800; color: #A78BFA; }

        .qp-footer {
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            text-align: center;
            font-size: 0.75rem;
            color: #9A9AB0;
        }
        .qp-footer i { color: #00D4AA; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 1024px) {
            .template-grid { grid-template-columns: repeat(3, 1fr); }
            .item-row-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .page-header-section { padding-top: 90px; padding-bottom: 24px; }
            .page-header h1 { font-size: 2rem; }
            .page-header p { font-size: 0.95rem; }
            
            .form-grid { grid-template-columns: 1fr; }
            .form-section { padding: 20px; }
            
            .template-grid { grid-template-columns: repeat(2, 1fr); }
            
            .item-row-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
            .item-row { padding: 14px; }
            
            .form-actions { flex-direction: column; }
            .form-actions .btn { width: 100%; justify-content: center; }
            
            .qp-header { flex-direction: column; gap: 16px; }
            .qp-meta { text-align: left; }
            .qp-client-section { flex-direction: column; gap: 16px; }
            .qp-totals-section { max-width: 100%; }
            
            .modal-footer { flex-direction: column; }
            .modal-footer .btn { width: 100%; justify-content: center; }
            
            .container { padding: 0 16px; }
            
            .quotation-cta { width: 100%; justify-content: center; }
            
            .data-table { min-width: 600px; }
            
            .toast-container {
                top: 10px;
                right: 10px;
                left: 10px;
            }
            .toast { width: 100%; }
        }

        @media (max-width: 480px) {
            .page-header h1 { font-size: 1.6rem; }
            .form-section-title { font-size: 0.9rem; }
            .item-row-grid { grid-template-columns: 1fr 1fr; gap: 6px; }
            .item-field-group input { font-size: 0.85rem; padding: 8px 10px; }
            .template-grid { grid-template-columns: repeat(2, 1fr); }
            .template-preview { height: 50px; }
            .btn-glow { padding: 14px 24px; font-size: 0.9rem; }
        }

        /* ─── TOGGLE SWITCH ─── */
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .toggle {
            position: relative;
            width: 44px;
            height: 24px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            cursor: pointer;
            transition: all var(--transition-medium);
            flex-shrink: 0;
        }
        .toggle.active {
            background: var(--gradient-primary);
        }
        .toggle .toggle-thumb {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 50%;
            transition: all var(--transition-medium);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        .toggle.active .toggle-thumb {
            left: 22px;
        }
        .toggle-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* ─── QUICK ACTIONS BAR ─── */
        .quick-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 4px;
        }
        .quick-action {
            padding: 6px 14px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            font-size: 0.7rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all var(--transition-fast);
            font-family: 'Inter', sans-serif;
        }
        .quick-action:hover {
            background: rgba(106, 71, 237, 0.1);
            border-color: #6A47ED;
            color: #A78BFA;
        }

        /* ─── SECTION DIVIDER ─── */
        .section-divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 8px 0 16px;
            color: var(--text-muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .section-divider::before,
        .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-light);
        }

        /* ─── INVOICE LAYOUT — CENTERED ─── */
        .quotation-layout {
            max-width: 900px;
            margin: 0 auto;
            width: 100%;
        }
        .quotation-form-panel { min-width: 0; width: 100%; }

        /* ─── FORM PANEL VISIBILITY ─── */
        .quotation-form-panel.animate-on-scroll {
            opacity: 1;
            transform: translateY(0);
        }
        .quotation-form-panel.animate-on-scroll:not(.visible) {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.7s cubic-bezier(0.4, 0, 0.2, 1), transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @media (max-width: 768px) {
            .quotation-form-panel.animate-on-scroll:not(.visible) {
                opacity: 1 !important;
                transform: translateY(0) !important;
            }
        }

        /* ==================== PAGE HEADER ==================== */

        .page-header-section {
            position: relative;
            padding: 85px 20px 70px;
            overflow: hidden;
            background:
                radial-gradient(circle at 15% 20%, rgba(181, 129, 49, 0.10), transparent 30%),
                radial-gradient(circle at 85% 70%, rgba(181, 129, 49, 0.07), transparent 30%);
        }

        .page-header-section .container {
            max-width: 1150px;
            margin: 0 auto;
        }

        .page-header-section .page-header {
            max-width: 850px;
            margin: 0 auto;
            text-align: center;
        }

        .page-header-section .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            margin-bottom: 22px;
            border: 1px solid rgba(181, 129, 49, 0.22);
            border-radius: 50px;
            background: rgba(181, 129, 49, 0.07);
            color: #9a6c25;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.4px;
        }

        .page-header-section .section-label i {
            font-size: 12px;
        }

        .page-header-section h1 {
            margin: 0 auto 22px;
            max-width: 800px;
            font-size: clamp(42px, 6vw, 72px);
            line-height: 1.02;
            letter-spacing: -2.5px;
            font-weight: 800;
            color: #fff;
        }

        .page-header-section h1 .text-gradient {
            background: linear-gradient(135deg, #b58131, #d4a74f, #8e6428);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-header-section p {
            max-width: 720px;
            margin: 0 auto;
            color: #666;
            font-size: 17px;
            line-height: 1.8;
        }

        .page-header-section .seo-feature-pills {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 30px;
        }

        .page-header-section .seo-feature-pills span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 15px;
            border: 1px solid #e8e8e8;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.85);
            color: #444;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.035);
        }

        .page-header-section .seo-feature-pills span i {
            color: #b58131;
            font-size: 12px;
        }


        /* ==================== USE CASES ==================== */

        .seo-use-cases {
            padding: 95px 20px;
            background: #fafafa;
        }

        .seo-use-cases .container {
            max-width: 1150px;
            margin: 0 auto;
        }

        .seo-use-cases .section-header {
            max-width: 720px;
            margin: 0 auto 50px;
            text-align: center;
        }

        .seo-use-cases .section-label,
        .seo-content-section .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            color: #9a6c25;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .seo-use-cases .section-header h2 {
            margin: 0 0 15px;
            color: #171717;
            font-size: clamp(30px, 4vw, 45px);
            line-height: 1.12;
            letter-spacing: -1.5px;
            font-weight: 800;
        }

        .seo-use-cases .section-header h2 .text-gradient {
            background: linear-gradient(135deg, #b58131, #d2a34d);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .seo-use-cases .section-header p {
            margin: 0;
            color: #707070;
            font-size: 16px;
            line-height: 1.75;
        }


        /* Use Case Grid */

        .seo-use-cases .use-case-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .seo-use-cases .use-case-card {
            position: relative;
            padding: 30px;
            min-height: 185px;
            border: 1px solid #e9e9e9;
            border-radius: 18px;
            background: #ffffff;
            overflow: hidden;
            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease,
                border-color 0.3s ease;
        }

        .seo-use-cases .use-case-card::after {
            content: "";
            position: absolute;
            right: -35px;
            bottom: -35px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(181, 129, 49, 0.06);
            transition: transform 0.3s ease;
        }

        .seo-use-cases .use-case-card:hover {
            transform: translateY(-6px);
            border-color: rgba(181, 129, 49, 0.35);
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.07);
        }

        .seo-use-cases .use-case-card:hover::after {
            transform: scale(1.5);
        }

        .seo-use-cases .use-case-card > i {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            margin-bottom: 20px;
            border-radius: 13px;
            background: rgba(181, 129, 49, 0.10);
            color: #b58131;
            font-size: 19px;
        }

        .seo-use-cases .use-case-card h3 {
            position: relative;
            z-index: 2;
            margin: 0 0 8px;
            color: #202020;
            font-size: 18px;
            font-weight: 750;
        }

        .seo-use-cases .use-case-card p {
            position: relative;
            z-index: 2;
            margin: 0;
            max-width: 280px;
            color: #747474;
            font-size: 14px;
            line-height: 1.65;
        }


        /* ==================== FAQ ==================== */

        .faq-section {
            padding: 100px 20px;
            background: #ffffff;
        }

        .faq-section .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .faq-section .section-header {
            margin-bottom: 42px;
            text-align: center;
        }

        .faq-section .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            color: #9a6c25;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .faq-section .section-header h2 {
            margin: 0;
            color: #171717;
            font-size: clamp(30px, 4vw, 43px);
            line-height: 1.15;
            letter-spacing: -1.3px;
            font-weight: 800;
        }

        .faq-section .section-header h2 .text-gradient {
            background: linear-gradient(135deg, #b58131, #d2a34d);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .faq-section .faq-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .faq-section .faq-list details {
            border: 1px solid #e8e8e8;
            border-radius: 14px;
            background: #fff;
            overflow: hidden;
            transition:
                border-color 0.25s ease,
                box-shadow 0.25s ease;
        }

        .faq-section .faq-list details:hover {
            border-color: rgba(181, 129, 49, 0.30);
        }

        .faq-section .faq-list details[open] {
            border-color: rgba(181, 129, 49, 0.35);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.045);
        }

        .faq-section .faq-list summary {
            position: relative;
            padding: 21px 55px 21px 22px;
            color: #222;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.5;
            cursor: pointer;
            list-style: none;
        }

        .faq-section .faq-list summary::-webkit-details-marker {
            display: none;
        }

        .faq-section .faq-list summary::after {
            content: "+";
            position: absolute;
            right: 22px;
            top: 50%;
            transform: translateY(-50%);
            color: #b58131;
            font-size: 23px;
            font-weight: 400;
            transition: transform 0.25s ease;
        }

        .faq-section .faq-list details[open] summary::after {
            content: "−";
        }

        .faq-section .faq-list details p {
            margin: 0;
            padding: 0 22px 22px;
            color: #707070;
            font-size: 14px;
            line-height: 1.75;
        }


        /* ==================== SEO CONTENT ==================== */

        .seo-content-section {
            padding: 100px 20px;
            background: #fafafa;
        }

        .seo-content-section .container {
            max-width: 1050px;
            margin: 0 auto;
        }

        .seo-content-section .seo-content {
            max-width: 1000px;
            margin: 0 auto;
        }

        .seo-content-section .section-label {
            margin-bottom: 15px;
        }

        .seo-content-section .seo-content > h2 {
            max-width: 800px;
            margin: 0 0 25px;
            color: #171717;
            font-size: clamp(31px, 4vw, 48px);
            line-height: 1.12;
            letter-spacing: -1.7px;
            font-weight: 800;
        }

        .seo-content-section .seo-content > h2 .text-gradient {
            background: linear-gradient(135deg, #b58131, #d2a34d);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .seo-content-section .seo-content > p {
            max-width: 900px;
            margin: 0 0 18px;
            color: #666;
            font-size: 16px;
            line-height: 1.85;
        }


        /* SEO Feature Cards */

        .seo-content-section .seo-feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 45px;
        }

        .seo-content-section .seo-feature-card {
            padding: 26px;
            border: 1px solid #e8e8e8;
            border-radius: 17px;
            background: #fff;
            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease,
                border-color 0.3s ease;
        }

        .seo-content-section .seo-feature-card:hover {
            transform: translateY(-5px);
            border-color: rgba(181, 129, 49, 0.30);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
        }

        .seo-content-section .seo-feature-card > i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            margin-bottom: 17px;
            border-radius: 12px;
            background: rgba(181, 129, 49, 0.09);
            color: #b58131;
            font-size: 17px;
        }

        .seo-content-section .seo-feature-card h3 {
            margin: 0 0 8px;
            color: #222;
            font-size: 16px;
            line-height: 1.4;
            font-weight: 750;
        }

        .seo-content-section .seo-feature-card p {
            margin: 0;
            color: #747474;
            font-size: 13px;
            line-height: 1.7;
        }


        /* ==================== RESPONSIVE ==================== */

        @media (max-width: 900px) {

            .seo-use-cases .use-case-grid,
            .seo-content-section .seo-feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .page-header-section {
                padding-top: 65px;
            }

            .seo-use-cases,
            .faq-section,
            .seo-content-section {
                padding-top: 75px;
                padding-bottom: 75px;
            }
        }


        @media (max-width: 600px) {

            .page-header-section {
                padding: 55px 16px 50px;
            }

            .page-header-section h1 {
                font-size: 42px;
                letter-spacing: -1.8px;
            }

            .page-header-section p {
                font-size: 15px;
                line-height: 1.7;
            }

            .page-header-section .seo-feature-pills {
                gap: 7px;
            }

            .page-header-section .seo-feature-pills span {
                padding: 8px 11px;
                font-size: 11px;
            }


            .seo-use-cases,
            .faq-section,
            .seo-content-section {
                padding: 65px 16px;
            }


            .seo-use-cases .use-case-grid,
            .seo-content-section .seo-feature-grid {
                grid-template-columns: 1fr;
                gap: 13px;
            }


            .seo-use-cases .section-header {
                margin-bottom: 35px;
            }


            .seo-use-cases .use-case-card {
                min-height: auto;
                padding: 25px;
            }


            .faq-section .faq-list summary {
                padding: 18px 48px 18px 18px;
                font-size: 14px;
            }

            .faq-section .faq-list details p {
                padding: 0 18px 19px;
                font-size: 13px;
            }


            .seo-content-section .seo-content > p {
                font-size: 14px;
                line-height: 1.75;
            }


            .seo-content-section .seo-feature-card {
                padding: 23px;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="../assets/js/modern-alerts.js?v=20261209"></script>
</head>
<body>

<!-- ==================== PAGE HEADER ==================== -->
<section class="page-header-section" style="margin-top: 60px !important;">
    <div class="container">
        <div class="page-header animate-on-scroll">

            <div class="section-label mt-8">
                <i class="fas fa-file-signature"></i>
                FREE BUSINESS TOOL
            </div>

            <h1>
                Free Quotation
                <span class="text-gradient">Generator</span>
            </h1>

            <p>
                Create professional quotations online in seconds.
                Add your company logo, products or services, taxes,
                discounts and currency, then generate a polished PDF
                quotation ready to send to your client.
            </p>

            <div class="seo-feature-pills">
                <span><i class="fas fa-check"></i> Free</span>
                <span><i class="fas fa-file-pdf"></i> PDF</span>
                <span><i class="fas fa-coins"></i> Multi-Currency</span>
                <span><i class="fas fa-user-slash"></i> No Sign-Up</span>
            </div>

        </div>
    </div>
</section>

<!-- ==================== ALERT CONTAINER ==================== -->
<div class="container">
    <div class="alert-container" id="alertContainer">
        <div class="alert" id="alertBox">
            <i class="fas" id="alertIcon"></i>
            <div>
                <span id="alertMessage"></span>
                <div id="alertActions" style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap;"></div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== LOADING OVERLAY ==================== -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p>Generating Quotation<span class="loading-dots"></span></p>
    </div>
</div>

<!-- ==================== QUOTATION GENERATOR ==================== -->
<section style="padding-top:20px;padding-bottom:60px;background:var(--bg-primary);" id="createQuotation">
    <div class="container">
        <div class="quotation-layout">
            <!-- ─── FORM PANEL ─── -->
            <div class="quotation-form-panel animate-on-scroll visible">
                <form id="quotationForm" enctype="multipart/form-data" novalidate>

                    <!-- Company Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-building"></i> Your Company
                        </div>
                        <div class="form-grid">
                            <div class="form-group form-group-full">
                                <label>Company Logo</label>
                                <div class="logo-upload" id="logoUpload">
                                    <input type="file"
                                        name="company_logo"
                                        id="companyLogo"
                                        accept="image/*"
                                        style="display:none">
                                    <div class="logo-upload-inner"
                                        id="logoUploadInner"
                                        onclick="document.getElementById('companyLogo').click()">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Click to upload logo</span>
                                        <small>JPG, PNG, GIF, WebP (max 2MB)</small>
                                    </div>
                                    <div class="logo-preview"
                                        id="logoPreview"
                                        style="display:none">
                                        <img src="" alt="Logo preview" id="logoPreviewImg">
                                        <button type="button" class="logo-remove" onclick="removeLogo()">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="companyName">Company Name <span class="required">*</span></label>
                                <input type="text"
                                    name="company_name"
                                    id="companyName"
                                    required
                                    placeholder="e.g. Veen Africa">
                            </div>

                            <div class="form-group">
                                <label for="quotationPrefix">Quotation Prefix</label>
                                <input type="text"
                                    name="quotation_prefix"
                                    id="quotationPrefix"
                                    maxlength="10"
                                    placeholder="e.g. QTN"
                                    value="QTN">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="companyAddress">Business Address</label>
                                <textarea name="company_address"
                                        id="companyAddress"
                                        rows="2"
                                        placeholder="e.g. Nairobi, Kenya"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="companyEmail">Email</label>
                                <input type="email"
                                    name="company_email"
                                    id="companyEmail"
                                    placeholder="e.g. info@company.com">
                            </div>

                            <div class="form-group">
                                <label for="companyPhone">Phone</label>
                                <input type="tel"
                                    name="company_phone"
                                    id="companyPhone"
                                    placeholder="e.g. +254 712 345 678">
                            </div>

                            <div class="form-group">
                                <label for="companyWebsite">Website</label>
                                <input type="url"
                                    name="company_website"
                                    id="companyWebsite"
                                    placeholder="e.g. https://company.com">
                            </div>

                            <div class="form-group">
                                <label for="companyTaxId">Tax / VAT ID</label>
                                <input type="text"
                                    name="company_tax_id"
                                    id="companyTaxId"
                                    placeholder="e.g. KRA PIN: A123456789Z">
                            </div>
                        </div>
                    </div>

                    <!-- Client Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-user"></i> Client Details
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="clientName">Client Name <span class="required">*</span></label>
                                <input type="text"
                                    name="client_name"
                                    id="clientName"
                                    required
                                    placeholder="e.g. ABC Company Ltd">
                            </div>

                            <div class="form-group">
                                <label for="clientEmail">Client Email</label>
                                <input type="email"
                                    name="client_email"
                                    id="clientEmail"
                                    placeholder="e.g. client@example.com">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="clientAddress">Client Address</label>
                                <textarea name="client_address"
                                        id="clientAddress"
                                        rows="2"
                                        placeholder="e.g. Client billing address"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="clientPhone">Client Phone</label>
                                <input type="tel"
                                    name="client_phone"
                                    id="clientPhone"
                                    placeholder="e.g. +254 700 000 000">
                            </div>

                            <div class="form-group">
                                <label for="clientTaxId">Client Tax / VAT ID</label>
                                <input type="text"
                                    name="client_tax_id"
                                    id="clientTaxId"
                                    placeholder="e.g. VAT: 123456789">
                            </div>
                        </div>
                    </div>

                    <!-- Quotation Details -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-file-signature"></i> Quotation Details
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="quotationDate">Quotation Date <span class="required">*</span></label>
                                <input type="date" name="quotation_date" id="quotationDate" required value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="form-group">
                                <label for="expiryDate">Valid Until <span class="required">*</span></label>
                                <input type="date" name="expiry_date" id="expiryDate" required value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                            </div>

                            <div class="form-group">
                                <label for="currency">Currency</label>
                                <select name="currency" id="currency">
                                    <option value='{"code":"USD","symbol":"$"}'>USD ($)</option>
                                    <option value='{"code":"KES","symbol":"KSh"}'>Kenyan Shilling (KSh)</option>
                                    <option value='{"code":"NGN","symbol":"₦"}'>Nigerian Naira (₦)</option>
                                    <option value='{"code":"ZAR","symbol":"R"}'>South African Rand (R)</option>
                                    <option value='{"code":"UGX","symbol":"USh"}'>Ugandan Shilling (USh)</option>
                                    <option value='{"code":"TZS","symbol":"TSh"}'>Tanzanian Shilling (TSh)</option>
                                    <option value='{"code":"GHS","symbol":"GH₵"}'>Ghana Cedi (GH₵)</option>
                                    <option value='{"code":"EUR","symbol":"€"}'>Euro (€)</option>
                                    <option value='{"code":"GBP","symbol":"£"}'>British Pound (£)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="draft">Draft</option>
                                    <option value="sent">Send to Client</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Quotation Items -->
                    <div class="form-section" id="itemsSection">
                        <div class="form-section-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                            <span><i class="fas fa-list"></i> Items</span>
                            <button type="button" class="btn btn-sm btn-primary" onclick="addItemRow()">
                                <i class="fas fa-plus"></i> Add Item
                            </button>
                        </div>

                        <div class="items-container" id="itemsContainer">
                            <!-- Initial item row -->
                            <div class="item-row" data-item-index="1">
                                <div class="item-row-header">
                                    <span class="item-row-number">Item #1</span>
                                    <button type="button" class="btn-icon-remove" onclick="removeItemRow(this)" title="Remove item">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                                <div class="item-row-body">
                                    <div class="item-field-group">
                                        <label>Description <span class="required">*</span></label>
                                        <input type="text" name="item_description[]" placeholder="e.g. Website Design" class="item-desc" required>
                                    </div>
                                    <div class="item-field-group">
                                        <label>Details</label>
                                        <input type="text" name="item_details[]" placeholder="e.g. Full responsive website" class="item-detail">
                                    </div>
                                    <div class="item-row-grid">
                                        <div class="item-field-group">
                                            <label>Qty</label>
                                            <input type="number" name="item_quantity[]" value="1" min="1" step="1" class="item-qty" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Price</label>
                                            <input type="number" name="item_price[]" placeholder="0.00" min="0" step="0.01" class="item-price" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Tax %</label>
                                            <input type="number" name="item_tax_rate[]" placeholder="0" min="0" max="100" step="0.01" class="item-tax" onchange="calculateRow(this)">
                                        </div>
                                        <div class="item-field-group">
                                            <label>Discount</label>
                                            <input type="number" name="item_discount[]" placeholder="0" min="0" step="0.01" class="item-disc" onchange="calculateRow(this)">
                                        </div>
                                    </div>
                                    <div class="item-total-display">
                                        <span>Line Total:</span>
                                        <strong class="item-total">0.00</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="text-align:center; margin-top:14px;">
                            <button type="button" class="btn-add-item" onclick="addItemRow()">
                                <i class="fas fa-plus"></i> Add Another Item
                            </button>
                            <p style="font-size:0.7rem; color:var(--text-muted); margin-top:6px;">
                                <i class="fas fa-info-circle"></i> Add all items you want to quote
                            </p>
                        </div>
                    </div>

                    <!-- Totals & Discounts -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-calculator"></i> Totals & Discounts
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="taxRate">Global Tax/VAT Rate (%)</label>
                                <input type="number"
                                    name="tax_rate"
                                    id="taxRate"
                                    placeholder="e.g. 16"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>

                            <div class="form-group">
                                <label for="discountType">Discount Type</label>
                                <select name="discount_type"
                                        id="discountType"
                                        onchange="calculateTotals()">
                                    <option value="fixed">Fixed Amount</option>
                                    <option value="percentage">Percentage (%)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="discountValue">Discount Value</label>
                                <input type="number"
                                    name="discount_value"
                                    id="discountValue"
                                    placeholder="e.g. 0"
                                    min="0"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>

                            <div class="form-group">
                                <label for="shippingCost">Shipping Cost</label>
                                <input type="number"
                                    name="shipping_cost"
                                    id="shippingCost"
                                    placeholder="0.00"
                                    min="0"
                                    step="0.01"
                                    onchange="calculateTotals()">
                            </div>
                        </div>
                    </div>

                    <!-- Notes & Terms -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-sticky-note"></i> Notes & Terms
                        </div>
                        <div class="form-grid">
                            <div class="form-group form-group-full">
                                <label for="notes">Quotation Notes</label>
                                <textarea name="notes"
                                        id="notes"
                                        rows="2"
                                        placeholder="Add any additional notes for the client"></textarea>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="termsConditions">Terms & Conditions</label>
                                <textarea name="terms_conditions"
                                        id="termsConditions"
                                        rows="3"
                                        placeholder="e.g. Payment due within 15 days of acceptance. Quotation valid for 30 days.">Payment due within 15 days of acceptance. Quotation valid for 30 days from date of issue.</textarea>
                            </div>

                            <div class="form-group">
                                <label for="paymentTerms">Payment Terms</label>
                                <input type="text"
                                    name="payment_terms"
                                    id="paymentTerms"
                                    placeholder="e.g. Net 15"
                                    value="Net 15">
                            </div>

                            <div class="form-group">
                                <label for="validUntil">Valid Until</label>
                                <input type="date"
                                    name="valid_until"
                                    id="validUntil"
                                    value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Template Selection -->
                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="fas fa-palette"></i> Choose Template
                        </div>
                        <div class="template-grid" id="templateGrid">
                            <label class="template-card active" data-template="modern">
                                <input type="radio" name="template" value="modern" checked hidden>
                                <div class="template-preview" style="background:linear-gradient(135deg,#6A47ED,#8B6CF6);display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;">M</div>
                                <span class="template-name">Modern</span>
                                <span class="template-desc">Clean & professional</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>

                            <label class="template-card" data-template="premium">
                                <input type="radio" name="template" value="premium" hidden>
                                <div class="template-preview" style="background:#0F172A;display:flex;align-items:center;justify-content:center;color:#FBBF24;font-weight:800;font-size:14px;border:2px solid #FBBF24;">P</div>
                                <span class="template-name">Premium</span>
                                <span class="template-desc">Luxury gold accent</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>

                            <label class="template-card" data-template="minimal">
                                <input type="radio" name="template" value="minimal" hidden>
                                <div class="template-preview" style="background:#FAFAFA;display:flex;align-items:center;justify-content:center;color:#18181B;font-weight:300;font-size:18px;letter-spacing:2px;">M</div>
                                <span class="template-name">Minimal</span>
                                <span class="template-desc">Ultra refined</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>

                            <label class="template-card" data-template="corporate">
                                <input type="radio" name="template" value="corporate" hidden>
                                <div class="template-preview" style="background:#1E3A5F;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:14px;">C</div>
                                <span class="template-name">Corporate</span>
                                <span class="template-desc">Traditional business</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>

                            <label class="template-card" data-template="creative">
                                <input type="radio" name="template" value="creative" hidden>
                                <div class="template-preview" style="background:linear-gradient(135deg,#FF6B6B,#FF8E53);display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;">C</div>
                                <span class="template-name">Creative</span>
                                <span class="template-desc">Bold & colorful</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>

                            <label class="template-card" data-template="african">
                                <input type="radio" name="template" value="african" hidden>
                                <div class="template-preview" style="background:linear-gradient(135deg,#E8A87C,#D4A574);display:flex;align-items:center;justify-content:center;color:#2C1810;font-weight:800;font-size:14px;">A</div>
                                <span class="template-name">African</span>
                                <span class="template-desc">Inspired by Africa</span>
                                <span class="check-mark"><i class="fas fa-check"></i></span>
                            </label>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="form-actions">
                        <button type="button" class="btn btn-glow btn-large" onclick="submitQuotation()">
                            <i class="fas fa-file-signature"></i> Generate Quotation
                        </button>

                        <a href="<?= url('generate-invoice') ?>" class="quotation-cta">
                            <i class="fas fa-file-invoice"></i>
                            <span>Need an <strong>Invoice?</strong></span>
                            <i class="fas fa-arrow-up-right-from-square"
                            style="font-size:10px;opacity:0.5;"></i>
                        </a>

                        <button type="button" class="btn btn-secondary" onclick="loadDraft()">
                            <i class="fas fa-folder-open"></i> Load Draft
                        </button>

                        <button type="button" class="btn btn-danger" onclick="clearDraft()">
                            <i class="fas fa-trash"></i> Clear Draft
                        </button>

                        <button type="button" class="btn btn-secondary" onclick="resetForm()">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</section>

<!-- ==================== SEO CONTENT ==================== -->
<section class="seo-content-section">
    <div class="container">

        <div class="seo-content">

            <div class="section-label">
                <i class="fas fa-file-invoice"></i>
                ONLINE QUOTATION MAKER
            </div>

            <h2>
                Create Professional Quotations
                <span class="text-gradient">Online for Free</span>
            </h2>

            <p>
                Create professional business quotations with Veen Africa's
                free quotation generator. Whether you are a freelancer,
                consultant, contractor, retailer, agency, service provider
                or growing business, you can create a clear quotation for
                your customers without complicated software.
            </p>

            <p>
                Add your company details, client information, products or
                services, quantities, prices, taxes, discounts and shipping
                costs. You can also upload your company logo and choose from
                professional quotation templates to create a document that
                represents your business.
            </p>

            <p>
                When your quotation is ready, generate a professional PDF
                that you can download, print or share with your client.
                The quotation generator supports multiple currencies,
                making it useful for businesses serving customers locally
                and internationally.
            </p>

            <div class="seo-feature-grid">

                <div class="seo-feature-card">
                    <i class="fas fa-file-pdf"></i>
                    <h3>Quotation PDF Generator</h3>
                    <p>
                        Create polished PDF quotations that are ready to
                        download, print and send to your customers.
                    </p>
                </div>

                <div class="seo-feature-card">
                    <i class="fas fa-coins"></i>
                    <h3>Multi-Currency Quotations</h3>
                    <p>
                        Create quotations using currencies such as KES,
                        USD, EUR, GBP, NGN, ZAR, UGX, TZS and GHS.
                    </p>
                </div>

                <div class="seo-feature-card">
                    <i class="fas fa-calculator"></i>
                    <h3>Automatic Calculations</h3>
                    <p>
                        Calculate quantities, prices, taxes, discounts,
                        shipping and quotation totals automatically.
                    </p>
                </div>

                <div class="seo-feature-card">
                    <i class="fas fa-image"></i>
                    <h3>Add Your Company Logo</h3>
                    <p>
                        Upload your business logo and create branded
                        quotations that look professional.
                    </p>
                </div>

                <div class="seo-feature-card">
                    <i class="fas fa-palette"></i>
                    <h3>Professional Templates</h3>
                    <p>
                        Choose from modern, premium, minimal, corporate,
                        creative and African-inspired quotation designs.
                    </p>
                </div>

                <div class="seo-feature-card">
                    <i class="fas fa-user-lock"></i>
                    <h3>No Sign-Up Required</h3>
                    <p>
                        Start creating your quotation immediately without
                        creating an account or going through a complicated
                        registration process.
                    </p>
                </div>

            </div>

        </div>

    </div>
</section>

<!-- ==================== RECENT QUOTATIONS ==================== -->
<?php if (!empty($recentQuotations)): ?>
<section style="padding-top:40px;padding-bottom:60px;background:var(--bg-secondary);" id="recentQuotations">
    <div class="container">
        <div class="section-header animate-on-scroll" style="margin-bottom:32px;">
            <div class="section-label"><i class="fas fa-history"></i> Recent</div>
            <h2 style="color:#fff;font-family:'Space Grotesk',sans-serif;font-size:1.8rem;">Recently Generated <span class="text-gradient">Quotations</span></h2>
        </div>
        <div class="recent-quotations animate-on-scroll">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Quotation #</th><th>Client</th><th>Date</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentQuotations as $qt): ?>
                        <tr>
                            <td><strong style="color:#fff;"><?php echo htmlspecialchars($qt['quotation_number']); ?></strong></td>
                            <td style="color:var(--text-secondary);"><?php echo htmlspecialchars($qt['client_name']); ?></td>
                            <td style="color:var(--text-secondary);"><?php echo date('M d, Y', strtotime($qt['quotation_date'])); ?></td>
                            <td><strong style="color:#fff;"><?php echo $qt['currency_symbol'] . number_format($qt['total_amount'], 2); ?></strong></td>
                            <td><span class="status-badge status-<?php echo $qt['status']; ?>"><?php echo ucfirst($qt['status']); ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="view-quotation/<?php echo $qt['id']; ?>?view=true" class="btn-icon-sm" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="view-quotation/<?php echo $qt['id']; ?>?download=true" class="btn-icon-sm" title="PDF" target="_blank"><i class="fas fa-file-pdf"></i></a>
                                    <button type="button" class="btn-icon-sm" onclick="copyQuotationLink(<?php echo $qt['id']; ?>)" title="Copy Link"><i class="fas fa-link"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<section class="seo-use-cases">
    <div class="container">

        <div class="section-header">
            <div class="section-label">
                <i class="fas fa-briefcase"></i>
                BUILT FOR BUSINESS
            </div>

            <h2>
                A Free Quotation Maker for
                <span class="text-gradient">Every Business</span>
            </h2>

            <p>
                Create quotations for products, services, projects and
                professional work without complicated accounting software.
            </p>
        </div>

        <div class="use-case-grid">

            <div class="use-case-card">
                <i class="fas fa-laptop-code"></i>
                <h3>Freelancers</h3>
                <p>Create professional quotes for clients and projects.</p>
            </div>

            <div class="use-case-card">
                <i class="fas fa-building"></i>
                <h3>Small Businesses</h3>
                <p>Prepare clear quotations for customers and businesses.</p>
            </div>

            <div class="use-case-card">
                <i class="fas fa-tools"></i>
                <h3>Contractors</h3>
                <p>Quote materials, labour, services and project costs.</p>
            </div>

            <div class="use-case-card">
                <i class="fas fa-bullhorn"></i>
                <h3>Agencies</h3>
                <p>Send branded quotations for marketing and creative services.</p>
            </div>

            <div class="use-case-card">
                <i class="fas fa-store"></i>
                <h3>Retailers</h3>
                <p>Create quotations for products, bulk orders and customers.</p>
            </div>

            <div class="use-case-card">
                <i class="fas fa-globe-africa"></i>
                <h3>African Businesses</h3>
                <p>Create quotations using local and international currencies.</p>
            </div>

        </div>

    </div>
</section>

<!-- ==================== FAQ ==================== -->
<section class="faq-section">
    <div class="container">

        <div class="section-header">
            <div class="section-label">
                <i class="fas fa-circle-question"></i>
                FAQ
            </div>

            <h2>
                Quotation Generator
                <span class="text-gradient">FAQs</span>
            </h2>
        </div>

        <div class="faq-list">

            <details>
                <summary>What is a quotation generator?</summary>
                <p>
                    A quotation generator is an online tool that helps
                    businesses create professional price quotations for
                    customers. You can add products or services, prices,
                    quantities, taxes, discounts and business information
                    before generating the quotation.
                </p>
            </details>

            <details>
                <summary>Is the Veen Africa quotation generator free?</summary>
                <p>
                    Yes. You can use the Veen Africa quotation generator
                    to create professional quotations without paying to
                    generate the document.
                </p>
            </details>

            <details>
                <summary>Can I download my quotation as a PDF?</summary>
                <p>
                    Yes. After generating your quotation, you can download
                    it as a professional PDF document that can be printed
                    or shared with your customer.
                </p>
            </details>

            <details>
                <summary>Can I add my company logo?</summary>
                <p>
                    Yes. The quotation generator allows you to upload your
                    company logo and include it on your professional
                    quotation.
                </p>
            </details>

            <details>
                <summary>Does the quotation generator support multiple currencies?</summary>
                <p>
                    Yes. You can create quotations using multiple currencies,
                    including Kenyan Shilling, US Dollar, Euro, British Pound,
                    Nigerian Naira, South African Rand and other supported
                    currencies.
                </p>
            </details>

            <details>
                <summary>Can I add VAT, taxes and discounts?</summary>
                <p>
                    Yes. You can apply tax or VAT rates, discounts and
                    shipping costs when preparing your quotation.
                </p>
            </details>

            <details>
                <summary>Do I need to create an account?</summary>
                <p>
                    No sign-up is required to start creating a quotation.
                    Enter your business and customer information and begin
                    preparing your quotation immediately.
                </p>
            </details>

        </div>

    </div>
</section>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        {
            "@type": "Question",
            "name": "What is a quotation generator?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "A quotation generator is an online tool that helps businesses create professional price quotations for customers by adding products or services, prices, quantities, taxes, discounts and business information."
            }
        },
        {
            "@type": "Question",
            "name": "Is the Veen Africa quotation generator free?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "Yes. The Veen Africa quotation generator can be used to create professional quotations without paying to generate the document."
            }
        },
        {
            "@type": "Question",
            "name": "Can I download my quotation as a PDF?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "Yes. Generated quotations can be downloaded as professional PDF documents."
            }
        },
        {
            "@type": "Question",
            "name": "Can I add my company logo?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "Yes. You can upload your company logo and include it on your quotation."
            }
        },
        {
            "@type": "Question",
            "name": "Does the quotation generator support multiple currencies?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "Yes. The quotation generator supports multiple currencies including KES, USD, EUR, GBP, NGN, ZAR, UGX, TZS and GHS."
            }
        },
        {
            "@type": "Question",
            "name": "Can I add VAT, taxes and discounts?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "Yes. You can add tax or VAT rates, discounts and shipping costs to your quotation."
            }
        },
        {
            "@type": "Question",
            "name": "Do I need to create an account?",
            "acceptedAnswer": {
                "@type": "Answer",
                "text": "No. You can start creating a quotation without signing up for an account."
            }
        }
    ]
}
</script>

<?php include 'inc/footer.php'; ?>

<script>
// ─── API CONFIG ───
const API_URL = 'api/quotation/create-quotation.php';
let itemCounter = 1;
window.quotationCompleted = false;

// ─── TOAST FUNCTIONS ───
function showToast(message, type = 'success', title = '', duration = 4000) {
    // Central modern system (assets/js/modern-alerts.js): keep generator feedback
    // non-blocking (auto-save etc.) as a small modern toast; falls back to the
    // local toast UI below if the central system did not load.
    if (window.__vcShowToast) {
        return window.__vcShowToast(message, type, title, Math.min(duration || 2500, 2500));
    }
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    const titles = { success: 'Success!', error: 'Error!', warning: 'Warning!', info: 'Information' };
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    const finalTitle = title || titles[type] || 'Notification';
    const icon = icons[type] || '✓';
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${icon}</div>
        <div class="toast-content">
            <div class="toast-title">${finalTitle}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.closest('.toast').remove()">×</button>
        <div class="toast-progress"><div class="toast-progress-bar"></div></div>
    `;
    container.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('hide');
            setTimeout(() => { if (toast.parentNode) toast.remove(); }, 300);
        }
    }, duration);
}

function toastSuccess(message, title = '') { showToast(message, 'success', title); }
function toastError(message, title = '') { showToast(message, 'error', title); }
function toastWarning(message, title = '') { showToast(message, 'warning', title); }
function toastInfo(message, title = '') { showToast(message, 'info', title); }

// ─── SUBMIT QUOTATION ───
async function submitQuotation() {
    const form = document.getElementById('quotationForm');
    const loading = document.getElementById('loadingOverlay');

    const companyName = document.getElementById('companyName').value.trim();
    const clientName = document.getElementById('clientName').value.trim();

    if (!companyName) {
        toastError('Company name is required');
        document.getElementById('companyName').focus();
        return;
    }
    if (!clientName) {
        toastError('Client name is required');
        document.getElementById('clientName').focus();
        return;
    }

    // Check items
    const itemDescs = document.querySelectorAll('.item-desc');
    let hasItem = false;
    itemDescs.forEach(input => { if (input.value.trim()) hasItem = true; });
    if (!hasItem) {
        toastError('Please add at least one quotation item');
        itemDescs[0].focus();
        return;
    }

    loading.classList.add('active');
    const formData = new FormData(form);

    try {
        const response = await fetch(API_URL, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();

        if (result.success) {
            window.quotationCompleted = true;
            
            // Track completion
            fetch('api/analytics/track.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    session_id: '<?php echo session_id(); ?>',
                    action: 'completed_quotation',
                    quotation_id: result.quotation_id
                })
            }).catch(()=>{});
            
            // Clear draft
            localStorage.removeItem('quotationDraft');
            localStorage.removeItem('quotationDraftTime');
            
            window.location.href = 'quotation-thanks/' + result.quotation_id;
        } else {
            toastError(result.message || 'Failed to generate quotation');
            loading.classList.remove('active');
        }
    } catch (error) {
        console.error('Submit error:', error);
        toastError('Network error. Please check your connection and try again.');
        loading.classList.remove('active');
    }
}

// ─── ITEM ROWS ───
function addItemRow() {
    const container = document.getElementById('itemsContainer');
    const rows = container.querySelectorAll('.item-row');
    const newIndex = rows.length + 1;
    
    const rowHTML = `
        <div class="item-row" data-item-index="${newIndex}">
            <div class="item-row-header">
                <span class="item-row-number">Item #${newIndex}</span>
                <button type="button" class="btn-icon-remove" onclick="removeItemRow(this)" title="Remove item">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
            <div class="item-row-body">
                <div class="item-field-group">
                    <label>Description <span class="required">*</span></label>
                    <input type="text" name="item_description[]" placeholder="e.g. Website Design" class="item-desc" required>
                </div>
                <div class="item-field-group">
                    <label>Details</label>
                    <input type="text" name="item_details[]" placeholder="e.g. Full responsive website" class="item-detail">
                </div>
                <div class="item-row-grid">
                    <div class="item-field-group">
                        <label>Qty</label>
                        <input type="number" name="item_quantity[]" value="1" min="1" step="1" class="item-qty" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Price</label>
                        <input type="number" name="item_price[]" placeholder="0.00" min="0" step="0.01" class="item-price" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Tax %</label>
                        <input type="number" name="item_tax_rate[]" placeholder="0" min="0" max="100" step="0.01" class="item-tax" onchange="calculateRow(this)">
                    </div>
                    <div class="item-field-group">
                        <label>Discount</label>
                        <input type="number" name="item_discount[]" placeholder="0" min="0" step="0.01" class="item-disc" onchange="calculateRow(this)">
                    </div>
                </div>
                <div class="item-total-display">
                    <span>Line Total:</span>
                    <strong class="item-total">0.00</strong>
                </div>
            </div>
        </div>
    `;
    
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = rowHTML.trim();
    const newRow = tempDiv.firstChild;
    container.appendChild(newRow);
    
    attachAutoSaveListeners(newRow);
    
    setTimeout(() => {
        newRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const firstInput = newRow.querySelector('.item-desc');
        if (firstInput) firstInput.focus();
    }, 100);
    
    calculateTotals();
}

function removeItemRow(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('.item-row').remove();
        document.querySelectorAll('.item-row').forEach((row, index) => {
            const numSpan = row.querySelector('.item-row-number');
            if (numSpan) numSpan.textContent = 'Item #' + (index + 1);
        });
        calculateTotals();
        autoSaveDraft();
    } else {
        const row = btn.closest('.item-row');
        row.querySelectorAll('input').forEach(input => {
            if (input.type === 'number') {
                input.value = input.classList.contains('item-qty') ? '1' : '0';
            } else {
                input.value = '';
            }
        });
        const totalSpan = row.querySelector('.item-total');
        if (totalSpan) totalSpan.textContent = '0.00';
        calculateTotals();
        autoSaveDraft();
        toastInfo('Keep at least one item row');
    }
}

function calculateRow(input) {
    const row = input.closest('.item-row');
    const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
    const price = parseFloat(row.querySelector('.item-price').value) || 0;
    const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
    const discount = parseFloat(row.querySelector('.item-disc').value) || 0;

    const subtotal = qty * price;
    const tax = subtotal * (taxRate / 100);
    const total = subtotal + tax - discount;

    const totalSpan = row.querySelector('.item-total');
    if (totalSpan) totalSpan.textContent = total.toFixed(2);
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    let totalTax = 0;
    let totalDiscount = 0;

    document.querySelectorAll('.item-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
        const discount = parseFloat(row.querySelector('.item-disc').value) || 0;

        const lineSubtotal = qty * price;
        const lineTax = lineSubtotal * (taxRate / 100);
        const lineTotal = lineSubtotal + lineTax - discount;

        subtotal += lineSubtotal;
        totalTax += lineTax;
        totalDiscount += discount;

        const totalSpan = row.querySelector('.item-total');
        if (totalSpan) totalSpan.textContent = lineTotal.toFixed(2);
    });

    const discountType = document.getElementById('discountType').value;
    const discountValue = parseFloat(document.getElementById('discountValue').value) || 0;
    const globalDiscount = discountType === 'percentage' ? (subtotal * discountValue / 100) : discountValue;
    const shippingCost = parseFloat(document.getElementById('shippingCost').value) || 0;

    const total = subtotal + totalTax - globalDiscount - totalDiscount + shippingCost;
}

// ─── LOGO UPLOAD ───
document.getElementById('companyLogo')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logoPreviewImg').src = e.target.result;
            document.getElementById('logoPreview').style.display = 'block';
            document.getElementById('logoUploadInner').style.display = 'none';
            
            let hiddenInput = document.querySelector('input[name="company_logo_base64"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'company_logo_base64';
                document.getElementById('quotationForm').appendChild(hiddenInput);
            }
            hiddenInput.value = e.target.result;
            autoSaveDraft();
        };
        reader.readAsDataURL(file);
    }
});

function removeLogo() {
    document.getElementById('companyLogo').value = '';
    document.getElementById('logoPreview').style.display = 'none';
    document.getElementById('logoUploadInner').style.display = 'block';
    const hiddenInput = document.querySelector('input[name="company_logo_base64"]');
    if (hiddenInput) hiddenInput.value = '';
    autoSaveDraft();
}

// ─── AUTO-SAVE DRAFT ───
let autoSaveTimeout;
function autoSaveDraft() {
    clearTimeout(autoSaveTimeout);
    autoSaveTimeout = setTimeout(() => {
        performSaveDraft(false);
    }, 800);
}

function performSaveDraft(showToastNotification = true) {
    const form = document.getElementById('quotationForm');
    const formData = new FormData(form);
    const draft = {};
    
    formData.forEach((value, key) => {
        if (key === 'company_logo' && value instanceof File && value.size > 0) {
            return;
        }
        
        if (draft[key]) {
            if (Array.isArray(draft[key])) {
                draft[key].push(value);
            } else {
                draft[key] = [draft[key], value];
            }
        } else {
            draft[key] = value;
        }
    });
    
    const base64Logo = document.querySelector('input[name="company_logo_base64"]');
    if (base64Logo && base64Logo.value) {
        draft['company_logo_base64'] = base64Logo.value;
    }
    
    localStorage.setItem('quotationDraft', JSON.stringify(draft));
    localStorage.setItem('quotationDraftTime', new Date().toISOString());
    
    if (showToastNotification) {
        toastSuccess('Draft auto-saved', '✓ Auto-Saved');
    }
}

function attachAutoSaveListeners(container = document) {
    const inputs = container.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        if (input.type === 'file') return;
        input.removeEventListener('keyup', autoSaveDraft);
        input.removeEventListener('change', autoSaveDraft);
        input.addEventListener('keyup', autoSaveDraft);
        input.addEventListener('change', autoSaveDraft);
    });
}

function loadDraft() {
    const savedDraft = localStorage.getItem('quotationDraft');
    if (!savedDraft) {
        toastWarning('No saved draft found.', 'No Draft');
        return false;
    }
    
    try {
        const draft = JSON.parse(savedDraft);
        
        for (const [key, value] of Object.entries(draft)) {
            if (key === 'company_logo_base64') {
                displaySavedLogo(value);
                continue;
            }
            if (key === 'company_logo') continue;
            
            if (Array.isArray(value)) {
                if (key === 'item_description[]') {
                    const container = document.getElementById('itemsContainer');
                    const existingRows = container.querySelectorAll('.item-row');
                    
                    if (existingRows.length > 1) {
                        for (let i = 1; i < existingRows.length; i++) {
                            existingRows[i].remove();
                        }
                    }
                    
                    const maxLength = Math.max(
                        value.length,
                        draft['item_details[]']?.length || 0,
                        draft['item_quantity[]']?.length || 0,
                        draft['item_price[]']?.length || 0,
                        draft['item_tax_rate[]']?.length || 0,
                        draft['item_discount[]']?.length || 0
                    );
                    
                    for (let i = 0; i < maxLength; i++) {
                        if (i > 0) {
                            addItemRow();
                        }
                        
                        const rows = document.querySelectorAll('.item-row');
                        const currentRow = rows[i];
                        
                        if (currentRow) {
                            const descInput = currentRow.querySelector('input[name="item_description[]"]');
                            const detailsInput = currentRow.querySelector('input[name="item_details[]"]');
                            const qtyInput = currentRow.querySelector('input[name="item_quantity[]"]');
                            const priceInput = currentRow.querySelector('input[name="item_price[]"]');
                            const taxInput = currentRow.querySelector('input[name="item_tax_rate[]"]');
                            const discInput = currentRow.querySelector('input[name="item_discount[]"]');
                            
                            if (descInput && value[i]) descInput.value = value[i];
                            if (detailsInput && draft['item_details[]']?.[i]) detailsInput.value = draft['item_details[]'][i];
                            if (qtyInput && draft['item_quantity[]']?.[i]) qtyInput.value = draft['item_quantity[]'][i];
                            if (priceInput && draft['item_price[]']?.[i]) priceInput.value = draft['item_price[]'][i];
                            if (taxInput && draft['item_tax_rate[]']?.[i]) taxInput.value = draft['item_tax_rate[]'][i];
                            if (discInput && draft['item_discount[]']?.[i]) discInput.value = draft['item_discount[]'][i];
                            
                            if (qtyInput) calculateRow(qtyInput);
                        }
                    }
                }
                continue;
            }
            
            const element = document.querySelector(`[name="${key}"]`);
            if (element) {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    element.checked = value === 'on' || value === true;
                } else {
                    element.value = value;
                }
            }
        }
        
        calculateTotals();
        attachAutoSaveListeners();
        toastSuccess('Draft loaded successfully!', 'Draft Loaded ✓');
        return true;
        
    } catch (error) {
        console.error('Error loading draft:', error);
        toastError('Failed to load draft.', 'Load Failed');
        return false;
    }
}

function displaySavedLogo(base64Data) {
    const preview = document.getElementById('logoPreview');
    const previewImg = document.getElementById('logoPreviewImg');
    const uploadInner = document.getElementById('logoUploadInner');
    
    if (preview && previewImg && base64Data) {
        previewImg.src = base64Data;
        uploadInner.style.display = 'none';
        preview.style.display = 'block';
        
        let hiddenInput = document.querySelector('input[name="company_logo_base64"]');
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'company_logo_base64';
            document.getElementById('quotationForm').appendChild(hiddenInput);
        }
        hiddenInput.value = base64Data;
    }
}

function clearDraft() {
    const doClear = () => {
        localStorage.removeItem('quotationDraft');
        localStorage.removeItem('quotationDraftTime');
        toastSuccess('Draft cleared!', 'Draft Cleared ✓');
        resetForm();
    };
    if (window.AppConfirm) {
        window.AppConfirm('Are you sure you want to clear the saved draft?').then(function (ok) { if (ok) doClear(); });
    } else if (window.__vcNativeConfirm && window.__vcNativeConfirm('Are you sure you want to clear the saved draft?')) {
        doClear();
    }
}

function checkForDraft() {
    const draft = localStorage.getItem('quotationDraft');
    if (draft) {
        loadDraft();
        attachAutoSaveListeners();
    } else {
        attachAutoSaveListeners();
    }
}

function resetForm() {
    const doReset = () => {
        localStorage.removeItem('quotationDraft');
        localStorage.removeItem('quotationDraftTime');
        document.getElementById('quotationForm').reset();
        removeLogo();

        const container = document.getElementById('itemsContainer');
        const rows = container.querySelectorAll('.item-row');
        rows.forEach((row, index) => {
            if (index === 0) {
                row.querySelectorAll('input').forEach(input => {
                    if (input.type === 'number') {
                        input.value = input.classList.contains('item-qty') ? '1' : '0';
                    } else {
                        input.value = '';
                    }
                });
                const totalSpan = row.querySelector('.item-total');
                if (totalSpan) totalSpan.textContent = '0.00';
            } else {
                row.remove();
            }
        });

        calculateTotals();
        document.getElementById('alertContainer').style.display = 'none';
        toastSuccess('Form reset and draft cleared!', 'Reset Complete');
    };
    if (window.AppConfirm) {
        window.AppConfirm('Are you sure you want to reset the form? All data will be cleared.').then(function (ok) { if (ok) doReset(); });
    } else if (window.__vcNativeConfirm && window.__vcNativeConfirm('Are you sure you want to reset the form? All data will be cleared.')) {
        doReset();
    }
}

function printQuotation() {
    const preview = document.querySelector('.quotation-preview-card');
    if (!preview) return;
    const clone = preview.cloneNode(true);
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html><head><title>Quotation</title>
        <style>
            body { font-family: Inter, sans-serif; margin: 0; padding: 40px; background: #1A1A2E; color: #E8E8F0; }
            .quotation-preview-card { max-width: 800px; margin: 0 auto; background: #1A1A2E; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px; }
            ${document.querySelector('style').textContent}
        </style></head><body>
        <div class="quotation-preview-card">${clone.innerHTML}</div>
        </body></html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function copyQuotationLink(id) {
    const url = window.location.origin + window.location.pathname.replace('quotation.php', '') + 'quotation.php?view=' + id;
    navigator.clipboard.writeText(url).then(() => {
        toastSuccess('Quotation link copied to clipboard!');
    }).catch(() => {
        prompt('Copy this link:', url);
    });
}

function closeModal() {
    document.getElementById('viewModal')?.classList.remove('active');
    const url = new URL(window.location);
    url.searchParams.delete('view');
    window.history.replaceState({}, '', url);
}

// ─── ANALYTICS CAPTURE ───
function initAnalyticsCapture() {
    const emailFields = ['companyEmail', 'clientEmail'];
    const phoneFields = ['companyPhone', 'clientPhone'];
    let emailCaptured = false;
    let phoneCaptured = false;
    
    emailFields.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keyup', debounce(function() {
            if (this.value.includes('@') && !emailCaptured) {
                emailCaptured = true;
                fetch('api/analytics/update-contact.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        session_id: '<?php echo session_id(); ?>',
                        email: this.value.trim()
                    })
                }).catch(()=>{});
            }
        }, 1000));
    });
    
    phoneFields.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('keyup', debounce(function() {
            if (this.value.length > 7 && !phoneCaptured) {
                phoneCaptured = true;
                fetch('api/analytics/update-contact.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        session_id: '<?php echo session_id(); ?>',
                        phone: this.value.trim()
                    })
                }).catch(()=>{});
            }
        }, 1000));
    });
}

function debounce(func, wait) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

// ─── ABANDONED TRACKING ───
window.addEventListener('beforeunload', function(e) {
    if (!window.quotationCompleted && localStorage.getItem('quotationDraft')) {
        navigator.sendBeacon('api/analytics/abandoned.php', JSON.stringify({
            session_id: '<?php echo session_id(); ?>'
        }));
    }
});

// ─── INTERSECTION OBSERVER ───
const scrollObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) entry.target.classList.add('visible');
    });
}, { threshold: 0.1 });

document.querySelectorAll('.animate-on-scroll').forEach(el => scrollObserver.observe(el));

// ─── TEMPLATE SELECTOR ───
document.querySelectorAll('.template-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.template-card').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        this.querySelector('input[type="radio"]').checked = true;
        autoSaveDraft();
    });
});

// ─── INIT ───
document.addEventListener('DOMContentLoaded', function() {
    window.addItemRow = addItemRow;
    window.removeItemRow = removeItemRow;
    window.calculateRow = calculateRow;
    window.calculateTotals = calculateTotals;
    window.submitQuotation = submitQuotation;
    window.loadDraft = loadDraft;
    window.clearDraft = clearDraft;
    window.resetForm = resetForm;
    window.printQuotation = printQuotation;
    window.copyQuotationLink = copyQuotationLink;
    window.closeModal = closeModal;
    window.removeLogo = removeLogo;
    
    calculateTotals();
    initAnalyticsCapture();
    
    setTimeout(() => {
        checkForDraft();
    }, 600);

    const companyName = document.getElementById('companyName');
    if (companyName && !companyName.value.trim()) {
        //companyName.focus();
    }
});
</script>

</body>
</html>