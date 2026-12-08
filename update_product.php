<?php
ob_start();
require_once __DIR__ . '/inc/dbconn.php';
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/cache.php';  

header('Content-Type: application/json');

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    if (!isset($_SESSION['tenant_id'], $_SESSION['uid'])) {
        throw new Exception("Unauthorized: session tenant_id or uid missing. Please log in again.");
    }

    $tenant_id   = (int)$_SESSION['tenant_id'];
    $user_id     = (int)$_SESSION['uid'];
    $product_id  = isset($_POST['product_id']) && is_numeric($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($product_id <= 0) {
        throw new Exception("Product ID is missing or invalid.");
    }

    // Collect and sanitize all inputs
    $name              = trim($_POST['name'] ?? '');
    $slug              = trim($_POST['slug'] ?? '');
    $sku               = trim($_POST['sku'] ?? '');
    $barcode           = trim($_POST['barcode'] ?? '');
    $category_id       = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $subcategory_id    = !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null;
    $brand_id          = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null;
    $supplier_id       = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $unit              = !empty($_POST['unit']) ? trim($_POST['unit']) : 'pcs';
    $cost              = (float)($_POST['cost'] ?? 0);
    $price             = (float)($_POST['price'] ?? 0);
    $reorder_level     = (int)($_POST['reorder_level'] ?? 0);
    $discount_type     = !empty($_POST['discount_type']) ? trim($_POST['discount_type']) : 'none';
    $discount_value    = (float)($_POST['discount_value'] ?? 0);
    $tax_type          = !empty($_POST['tax_type']) ? trim($_POST['tax_type']) : 'exclusive';
    $tax_rate          = (float)($_POST['tax_rate'] ?? 0);
    $manufacturer      = trim($_POST['manufacturer'] ?? '');
    $warranty          = trim($_POST['warranty'] ?? '');
    $manufactured_date = (!empty($_POST['manufactured_date']) && $_POST['manufactured_date'] !== '0000-00-00') ? $_POST['manufactured_date'] : null;
    $expiry_date       = (!empty($_POST['expiry_date']) && $_POST['expiry_date'] !== '0000-00-00') ? $_POST['expiry_date'] : null;
    $weight            = (float)($_POST['weight'] ?? 0);
    $dimensions        = trim($_POST['dimensions'] ?? '');
    $tags              = trim($_POST['tags'] ?? '');
    $quantity          = (isset($_POST['quantity']) && $_POST['quantity'] !== '') ? (float)$_POST['quantity'] : null;
    $description       = trim($_POST['description'] ?? '');
    $status            = $_POST['status'] ?? 1;

    // Validate minimum required fields
    if (empty($name)) {
        throw new Exception("Product name is required.");
    }

    // Auto-generate slug if empty
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
    }

    // Check for unique slug
    if (!empty($slug)) {
        $check_slug = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug=? AND tenant_id=? AND id<>?");
        $check_slug->execute([$slug, $tenant_id, $product_id]);
        if ($check_slug->fetchColumn() > 0) {
            $slug .= "-" . rand(100, 999);
        }
    }

    // Ensure SKU is unique if provided
    if (!empty($sku)) {
        $check_sku = $pdo->prepare("SELECT COUNT(*) FROM products WHERE sku=? AND tenant_id=? AND id<>?");
        $check_sku->execute([$sku, $tenant_id, $product_id]);
        if ($check_sku->fetchColumn() > 0) {
            $sku .= "-" . rand(100, 999);
        }
    }

    // Handle barcode uniqueness
    $barcode_message = '';
    if (!empty($barcode)) {
        $check_bar = $pdo->prepare("SELECT COUNT(*) FROM products WHERE barcode=? AND tenant_id=? AND id<>?");
        $check_bar->execute([$barcode, $tenant_id, $product_id]);
        if ($check_bar->fetchColumn() > 0) {
            $old_barcode = $barcode;
            $barcode = strtoupper(substr($name, 0, 4)) . '-' . strtoupper(bin2hex(random_bytes(3)));
            $barcode_message = "Existing barcode '{$old_barcode}' was duplicate. Generated new barcode '{$barcode}'.";
        }
    }

    // Update main product data
    $sql = "UPDATE products SET 
        name=?, slug=?, sku=?, barcode=?, category_id=?, subcategory_id=?, brand_id=?, supplier_id=?, 
        unit=?, cost=?, price=?, quantity = COALESCE(?, quantity), reorder_level=?, discount_type=?, discount_value=?, 
        tax_type=?, tax_rate=?, manufacturer=?, warranty=?, manufactured_date=?, expiry_date=?, 
        weight=?, dimensions=?, tags=?, description=?, status=?, updated_by=?, updated_at=NOW()
        WHERE id=? AND tenant_id=?";
        
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $name, $slug, $sku, $barcode, $category_id, $subcategory_id, $brand_id, $supplier_id,
        $unit, $cost, $price, $quantity, $reorder_level, $discount_type, $discount_value,
        $tax_type, $tax_rate, $manufacturer, $warranty, $manufactured_date, $expiry_date,
        $weight, $dimensions, $tags, $description, $status, $user_id, $product_id, $tenant_id
    ]);

    // Update product stock (in product_stocks table)
    try {
        $check_stock = $pdo->prepare("SELECT id FROM product_stocks WHERE product_id=? AND tenant_id=?");
        $check_stock->execute([$product_id, $tenant_id]);
        $stock_exists = $check_stock->fetch(PDO::FETCH_ASSOC);

        if ($stock_exists) {
            if ($quantity !== null) {
                $update_stock = $pdo->prepare("
                    UPDATE product_stocks 
                    SET opening_stock = ?, 
                        reorder_level = ?,
                        last_cost = ?,
                        price = ?,
                        last_updated = NOW()
                    WHERE product_id = ? AND tenant_id = ?
                ");
                $update_stock->execute([
                    $quantity,
                    $reorder_level,
                    $cost,
                    $price,
                    $product_id,
                    $tenant_id
                ]);
            } else {
                $update_stock = $pdo->prepare("
                    UPDATE product_stocks 
                    SET reorder_level = ?,
                        last_cost = ?,
                        price = ?,
                        last_updated = NOW()
                    WHERE product_id = ? AND tenant_id = ?
                ");
                $update_stock->execute([
                    $reorder_level,
                    $cost,
                    $price,
                    $product_id,
                    $tenant_id
                ]);
            }
        } else {
            // Find or create default branch location
            $main_loc_stmt = $pdo->prepare("
                SELECT id FROM locations 
                WHERE tenant_id = ? 
                  AND status = 1 
                  AND deleted_at IS NULL
                  AND type = 'branch'
                ORDER BY (LOWER(TRIM(name)) = 'main branch') DESC, id ASC
                LIMIT 1
            ");
            $main_loc_stmt->execute([$tenant_id]);
            $location_id = (int)$main_loc_stmt->fetchColumn();

            if (!$location_id) {
                $main_code = 'MAIN-' . strtoupper(substr(md5($tenant_id . microtime()), 0, 6));
                $create_loc = $pdo->prepare("
                    INSERT INTO locations (tenant_id, name, code, type, status, created_at)
                    VALUES (?, 'Main Branch', ?, 'branch', 1, NOW())
                ");
                $create_loc->execute([$tenant_id, $main_code]);
                $location_id = (int)$pdo->lastInsertId();
            }

            if ($location_id) {
                $idempotency_key = bin2hex(random_bytes(8));
                $insert_stock = $pdo->prepare("
                    INSERT INTO product_stocks 
                        (tenant_id, product_id, location_id, opening_stock, reorder_level, price, last_cost, created_by, idempotency_key, last_updated)
                    VALUES 
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $insert_stock->execute([
                    $tenant_id,
                    $product_id,
                    $location_id,
                    $quantity !== null ? $quantity : 0,
                    $reorder_level,
                    $price,
                    $cost,
                    $user_id,
                    $idempotency_key
                ]);
            }
        }
    } catch (Exception $e) {
        error_log("Stock update non-fatal error: " . $e->getMessage());
    }

    // Handle image uploads if present
    if (isset($_FILES['images']) && !empty($_FILES['images']['tmp_name'][0])) {
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
            if (is_uploaded_file($tmpName)) {
                $origExt = strtolower(pathinfo($_FILES['images']['name'][$index], PATHINFO_EXTENSION));
                if (!in_array($origExt, $allowedExts, true)) {
                    continue;
                }

                // Verify genuine image MIME type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $tmpName);
                finfo_close($finfo);

                if (!in_array($mimeType, $allowedMimes, true)) {
                    continue;
                }

                $filename = uniqid("img_", true) . '.' . $origExt;
                if (!is_dir("product_images")) {
                    @mkdir("product_images", 0755, true);
                }

                if (move_uploaded_file($tmpName, "product_images/$filename")) {
                    $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, filename, created_at) VALUES (?, ?, NOW())");
                    $stmt_img->execute([$product_id, $filename]);
                }
            }
        }
    }

    $message = $barcode_message ?: "Product updated successfully.";
    if (function_exists('cache_bump')) {
        cache_bump('products', $tenant_id);
    }
    
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'status' => 'success',
        'message' => $message,
        'redirect' => url('products')
    ]);
    exit;

} catch (Exception $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    exit;
}