<?php
include_once("inc/navigation.php");
require_once __DIR__ . '/inc/cache.php';
global $pdo;

$tenantId = $_SESSION['tenant_id'] ?? null;
$userId   = $_SESSION['uid'] ?? null;

if (!$tenantId) {
    die('<h3>Unauthorized access</h3>');
}

$productSlug = $_GET['params'][0] ?? null;
if (!$productSlug) {
    die('<h3>Product not specified</h3>');
}

/* ---------------------------------------------------------
   Predis read-through cache
   --------------------------------------------------------- */
$redis   = cache_client();
$version = 1;
if ($redis) {
    try { $version = (int)($redis->get("tenant:{$tenantId}:products:version") ?: 1); }
    catch (Exception $e) { $version = 1; }
}
$cacheKey = "tenant:{$tenantId}:product:slug:{$productSlug}:v{$version}";
$product  = null;

if ($redis) {
    try {
        $cached = $redis->get($cacheKey);
        if ($cached) $product = json_decode($cached, true);
    } catch (Exception $e) {}
}

if (!$product) {
    $sql = "
        SELECT
            p.*,
            c.name AS category_name,
            s.name AS subcategory_name,
            b.name AS brand_name,
            u.name AS creator_name
        FROM products p
        LEFT JOIN categories c    ON p.category_id    = c.id
        LEFT JOIN subcategories s ON p.subcategory_id = s.id
        LEFT JOIN brands b        ON p.brand_id       = b.id
        LEFT JOIN users u         ON p.created_by     = u.id
        WHERE p.tenant_id = :tenant_id AND p.slug = :slug
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':tenant_id' => $tenantId, ':slug' => $productSlug]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product && $redis) {
        try { $redis->setex($cacheKey, 600, json_encode($product)); }
        catch (Exception $e) {}
    }
}

if (!$product) {
    die('<h3>Product not found</h3>');
}

/* Prepare data outside the HTML for readability */
$images = !empty($product['images']) ? array_filter(array_map('trim', explode(',', $product['images']))) : [];
$images = array_values(array_filter($images, function ($img) {
    return file_exists("product_images/" . $img);
}));
$barcodeSrc = 'barcode.php?code=' . urlencode($product['barcode'] ?? $product['sku']);
?>
    <div class="page-wrapper">
        <div class="content">

            <div class="page-header">
                <div class="page-title">
                    <h4>Product Details</h4>
                    <h6><?= htmlspecialchars($product['name']) ?></h6>
                </div>
                <div class="page-btn">
                    <a href="<?= url('products') ?>" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-1"></i> Back to Products
                    </a>
                </div>
            </div>

            <div class="row">

                <!-- ================= LEFT: DETAILS ================= -->
                <div class="col-lg-8 col-sm-12">
                    <div class="card">
                        <div class="card-body">

                            <!-- Barcode row -->
                            <div class="pd-barcode">
                                <div class="pd-barcode-img">
                                    <img id="barcode"
                                         src="<?= $barcodeSrc ?>"
                                         alt="Barcode"
                                         width="200" height="80"
                                         decoding="async"
                                         loading="lazy">
                                </div>
                                <div class="pd-barcode-actions">
                                    <button type="button" class="btn btn-light border" id="printBarcode">
                                        <i class="bi bi-printer"></i> Print Barcode
                                    </button>
                                    <button type="button" class="btn btn-light border" id="downloadBarcode">
                                        <i class="bi bi-download"></i> Download
                                    </button>
                                </div>
                            </div>

                            <!-- Detail list -->
                            <ul class="pd-list">
                                <li><span>Product</span><strong><?= htmlspecialchars($product['name']) ?></strong></li>
                                <li><span>Category</span><strong><?= htmlspecialchars($product['category_name'] ?? 'None') ?></strong></li>
                                <li><span>Sub Category</span><strong><?= htmlspecialchars($product['subcategory_name'] ?? 'None') ?></strong></li>
                                <li><span>Brand</span><strong><?= htmlspecialchars($product['brand_name'] ?? 'None') ?></strong></li>
                                <li><span>Unit</span><strong><?= htmlspecialchars($product['unit']) ?></strong></li>
                                <li><span>SKU</span><strong><?= htmlspecialchars($product['sku']) ?></strong></li>
                                <li><span>Reorder Level</span><strong><?= htmlspecialchars($product['reorder_level']) ?></strong></li>
                                <li><span>Tax</span><strong><?= htmlspecialchars($product['tax_rate']) ?>%</strong></li>
                                <li><span>Discount</span><strong><?= htmlspecialchars($product['discount_value']) ?> (<?= htmlspecialchars($product['discount_type']) ?>)</strong></li>
                                <li><span>Price</span><strong><?= number_format((float)$product['price'], 2) ?></strong></li>
                                <li><span>Status</span>
                                    <strong>
                                        <?php if ($product['status']): ?>
                                            <span class="pd-badge pd-badge-active">Active</span>
                                        <?php else: ?>
                                            <span class="pd-badge pd-badge-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </strong>
                                </li>
                                <li><span>Manufacturer</span><strong><?= htmlspecialchars($product['manufacturer'] ?? 'N/A') ?></strong></li>
                                <li><span>Manufactured Date</span><strong><?= htmlspecialchars($product['manufactured_date'] ?? 'N/A') ?></strong></li>
                                <li><span>Expiry Date</span><strong><?= htmlspecialchars($product['expiry_date'] ?? 'N/A') ?></strong></li>
                            </ul>

                            <!-- Description -->
                            <div class="pd-description">
                                <h5>Description</h5>
                                <p><?= nl2br(htmlspecialchars($product['description'] ?? 'No description available.')) ?></p>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ================= RIGHT: IMAGES ================= -->
                <div class="col-lg-4 col-sm-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="mb-3">Product Images</h5>

                            <?php if (!empty($images)): ?>
                                <!-- Main preview -->
                                <div class="pd-main-image">
                                    <img id="pdMainImage"
                                         src="product_images/<?= htmlspecialchars($images[0]) ?>"
                                         alt="<?= htmlspecialchars($product['name']) ?>"
                                         loading="lazy"
                                         decoding="async">
                                </div>

                                <!-- Thumbnails -->
                                <?php if (count($images) > 1): ?>
                                    <div class="pd-thumbnails">
                                        <?php foreach ($images as $i => $img):
                                            $path = "product_images/" . htmlspecialchars($img);
                                            $size = @filesize($path);
                                            $kb   = $size ? round($size / 1024) . ' KB' : '';
                                        ?>
                                            <button type="button"
                                                    class="pd-thumb <?= $i === 0 ? 'active' : '' ?>"
                                                    data-src="<?= $path ?>">
                                                <img src="<?= $path ?>"
                                                     alt=""
                                                     loading="lazy"
                                                     decoding="async">
                                                <?php if ($kb): ?>
                                                    <small><?= $kb ?></small>
                                                <?php endif; ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <div class="pd-no-image">
                                    <i class="ti ti-photo-off"></i>
                                    <p>No images available for this product.</p>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<!-- /Main Wrapper -->

<?php include_once 'inc/footer.php'; ?>

<style>
/* =========================================================
   Scoped styles for the product-details page only.
   No position: fixed, no overflow: hidden on body, no z-index wars.
   ========================================================= */

.pd-barcode {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
    margin-bottom: 20px;
}
.pd-barcode-img img {
    max-width: 200px;
    height: auto;
    display: block;
}
.pd-barcode-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.pd-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.pd-list li {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 10px 0;
    border-bottom: 1px dashed #eee;
    gap: 20px;
}
.pd-list li:last-child { border-bottom: 0; }
.pd-list span {
    color: #6c757d;
    font-size: 14px;
    flex: 0 0 40%;
}
.pd-list strong {
    color: #212529;
    font-weight: 500;
    font-size: 14px;
    flex: 1;
    text-align: right;
    word-break: break-word;
}

.pd-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}
.pd-badge-active   { background: #e7f6ed; color: #198754; }
.pd-badge-inactive { background: #fdecea; color: #dc3545; }

.pd-description {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}
.pd-description h5 {
    font-size: 16px;
    margin-bottom: 10px;
    color: #212529;
}
.pd-description p {
    color: #495057;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
    white-space: pre-wrap;
}

/* Images column */
.pd-main-image {
    width: 100%;
    border: 1px solid #eee;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 15px;
    background: #f8f9fa;
}
.pd-main-image img {
    width: 100%;
    height: auto;
    display: block;
    object-fit: contain;
    max-height: 380px;
}

.pd-thumbnails {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
    gap: 10px;
}
.pd-thumb {
    border: 2px solid #eee;
    border-radius: 6px;
    padding: 3px;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.2s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    overflow: hidden;
}
.pd-thumb:hover      { border-color: #adb5bd; }
.pd-thumb.active     { border-color: #0d6efd; }
.pd-thumb img {
    width: 100%;
    height: 60px;
    object-fit: cover;
    border-radius: 4px;
    display: block;
}
.pd-thumb small {
    font-size: 10px;
    color: #6c757d;
}

.pd-no-image {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}
.pd-no-image i {
    font-size: 3rem;
    display: block;
    margin-bottom: 10px;
    opacity: 0.5;
}
.pd-no-image p {
    margin: 0;
    font-size: 14px;
}

/* Mobile tweaks */
@media (max-width: 575px) {
    .pd-list li { flex-direction: column; gap: 4px; }
    .pd-list span,
    .pd-list strong { flex: 0 0 auto; text-align: left; }
    .pd-barcode { flex-direction: column; align-items: flex-start; }
}
</style>

<script>
/* =========================================================
   Minimal, scoped interactions. No external libraries.
   ========================================================= */
(function () {
    'use strict';

    /* ---------- Barcode: print ---------- */
    var printBtn = document.getElementById('printBarcode');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            var img = document.getElementById('barcode');
            if (!img) return;
            var w = window.open('', '_blank');
            w.document.write('<img src="' + img.src + '" style="max-width:100%">');
            w.document.close();
            w.print();
        });
    }

    /* ---------- Barcode: download ---------- */
    var dlBtn = document.getElementById('downloadBarcode');
    if (dlBtn) {
        dlBtn.addEventListener('click', function () {
            var img = document.getElementById('barcode');
            if (!img) return;
            var link = document.createElement('a');
            link.href = img.src;
            link.download = 'barcode_' + Date.now() + '.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }

    /* ---------- Image gallery: thumbnail click swaps main image ---------- */
    var mainImg = document.getElementById('pdMainImage');
    var thumbs  = document.querySelectorAll('.pd-thumb');

    if (mainImg && thumbs.length) {
        thumbs.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var src = this.getAttribute('data-src');
                if (!src) return;
                mainImg.src = src;

                thumbs.forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
            });
        });
    }

    /* ---------- Safety net: undo any inherited scroll lock ----------
       If any other script (theme footer, bootstrap modal from a previous
       page, sidebar toggle, etc.) left the body locked, this clears it. */
    function unlockScroll() {
        var body = document.body;
        var html = document.documentElement;

        var modalOpen     = document.querySelector('.modal.show');
        var offcanvasOpen = document.querySelector('.offcanvas.show');

        if (!modalOpen) {
            body.classList.remove('modal-open');
            document.querySelectorAll('.modal-backdrop').forEach(function (el) {
                el.remove();
            });
        }
        if (!offcanvasOpen) {
            body.classList.remove('offcanvas-open');
            body.classList.remove('sidebar-enable');
            document.querySelectorAll('.offcanvas-backdrop').forEach(function (el) {
                el.remove();
            });
        }
        if (!modalOpen && !offcanvasOpen) {
            if (body.style.overflow === 'hidden') body.style.overflow = '';
            if (html.style.overflow === 'hidden') html.style.overflow = '';
            if (body.style.position === 'fixed') body.style.position = '';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', unlockScroll);
    } else {
        unlockScroll();
    }
    window.addEventListener('load', unlockScroll);
    setTimeout(unlockScroll, 300);
    setTimeout(unlockScroll, 1000);

})();
</script>