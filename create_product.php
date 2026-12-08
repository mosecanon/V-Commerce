<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/inc/cache.php';   // for cache_bump()

// Ensure clean JSON output (nothing before the { )
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');

ini_set('display_errors', 0);   // never leak warnings into JSON
error_reporting(E_ALL);         // still log them

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

try {
    $tenant_id = $_SESSION['tenant_id'] ?? null;
    $user_id   = $_SESSION['uid']       ?? null;

    if (!$tenant_id) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
        exit;
    }

    // Check product entitlement limit (Free limit: 50)
    $prodCheck = EntitlementService::canCreateProduct($tenant_id);
    if (!$prodCheck['allowed']) {
        EntitlementService::respondLimitReached($prodCheck);
    }

    // ---- Collect input ------------------------------------------------
    $name              = trim($_POST['name'] ?? '');
    $slug              = trim($_POST['slug'] ?? '');
    $sku               = trim($_POST['sku'] ?? '');
    $barcode           = trim($_POST['barcode'] ?? '');
    $barcode_symb      = trim($_POST['barcode_symbology'] ?? '');
    $category_id       = !empty($_POST['category_id'])    ? (int)$_POST['category_id']    : null;
    $subcategory_id    = !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null;
    $brand_id          = !empty($_POST['brand_id'])       ? (int)$_POST['brand_id']       : null;
    $unit              = trim($_POST['unit'] ?? 'pcs');
    $sales_channel     = trim($_POST['sales_channel'] ?? 'both');
    $description       = trim($_POST['description'] ?? '');
    $cost              = (float)($_POST['cost']    ?? 0);
    $price             = (float)($_POST['price']   ?? 0);
    $quantity          = (int)  ($_POST['quantity'] ?? 0);
    $reorder_level     = (int)  ($_POST['reorder_level'] ?? 0);
    $discount_type     = trim($_POST['discount_type'] ?? 'none');
    $discount_value    = (float)($_POST['discount_value'] ?? 0);
    $tax_type          = trim($_POST['tax_type'] ?? 'exclusive');
    $tax_rate          = (float)($_POST['tax_rate'] ?? 0);
    $warranty          = trim($_POST['warranty'] ?? '');
    $manufacturer      = trim($_POST['manufacturer'] ?? '');
    $manufactured_date = !empty($_POST['manufactured_date']) ? $_POST['manufactured_date'] : null;
    $expiry_date       = !empty($_POST['expiry_date'])       ? $_POST['expiry_date']       : null;
    $supplier_id       = !empty($_POST['supplier_id'])       ? (int)$_POST['supplier_id']   : null;
    $tags              = trim($_POST['tags'] ?? '');
    $weight            = (float)($_POST['weight'] ?? 0);
    $dimensions        = trim($_POST['dimensions'] ?? '');
    $status            = (int)  ($_POST['status']  ?? 1);

    // ---- Basic validation --------------------------------------------
    if ($name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Product name is required.']);
        exit;
    }
    if (empty($category_id)) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a category.']);
        exit;
    }

    // ================================================================
    //  DUPLICATE CHECK — same name in the same category per tenant
    // ================================================================
    $check_dup = $pdo->prepare("
        SELECT id, sku
        FROM products
        WHERE tenant_id = ?
          AND category_id = ?
          AND LOWER(TRIM(name)) = LOWER(TRIM(?))
        LIMIT 1
    ");
    $check_dup->execute([$tenant_id, $category_id, $name]);
    $existing = $check_dup->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        echo json_encode([
            'status'  => 'error',
            'code'    => 'DUPLICATE_PRODUCT',
            'message' => 'A product with this name already exists in the selected category (SKU: ' . $existing['sku'] . ').'
        ]);
        exit;
    }

    // ---- Auto-generate SKU if missing --------------------------------
    if ($sku === '') {
        $sku = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . rand(1000, 9999);
    }

    $check_sku = $pdo->prepare("SELECT COUNT(*) FROM products WHERE sku = ? AND tenant_id = ?");
    $check_sku->execute([$sku, $tenant_id]);
    while ((int)$check_sku->fetchColumn() > 0) {
        $sku = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . rand(1000, 9999);
        $check_sku->execute([$sku, $tenant_id]);
    }

    // ---- Auto-generate slug if missing -------------------------------
    if ($slug === '') {
        $slug = strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', $name));
        $slug = trim(preg_replace('/-+/', '-', $slug), '-');
    }

    $base_slug  = $slug;
    $suffix     = 1;
    $check_slug = $pdo->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND tenant_id = ?");
    $check_slug->execute([$slug, $tenant_id]);
    while ((int)$check_slug->fetchColumn() > 0) {
        $slug = $base_slug . '-' . $suffix;
        $suffix++;
        $check_slug->execute([$slug, $tenant_id]);
    }

    // ---- Barcode uniqueness ------------------------------------------
    if ($barcode !== '') {
        $check_barcode = $pdo->prepare("SELECT COUNT(*) FROM products WHERE barcode = ? AND tenant_id = ?");
        $check_barcode->execute([$barcode, $tenant_id]);
        if ((int)$check_barcode->fetchColumn() > 0) {
            echo json_encode([
                'status'  => 'error',
                'code'    => 'DUPLICATE_BARCODE',
                'message' => 'Barcode already exists! Please regenerate a new barcode.'
            ]);
            exit;
        }
    }

    // ================================================================
    //  Insert product — ALL columns from your schema now populated
    // ================================================================
    $stmt = $pdo->prepare("
        INSERT INTO products (
            tenant_id, category_id, subcategory_id, brand_id,
            sku, name, slug, description,
            unit, price, cost, quantity, reorder_level,
            discount_type, discount_value, tax_type, tax_rate,
            barcode, barcode_symbology, images,
            warranty, manufacturer, manufactured_date, expiry_date,
            supplier_id, tags, weight, dimensions,
            status, created_by, created_at, updated_by, updated_at
        ) VALUES (
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, NOW(), ?, NOW()
        )
    ");

    $stmt->execute([
        // identity / relations
        $tenant_id, $category_id, $subcategory_id, $brand_id,
        // identifiers
        $sku, $name, $slug, $description,
        // pricing & stock
        $unit, $price, $cost, $quantity, $reorder_level,
        // discount / tax
        $discount_type, $discount_value, $tax_type, $tax_rate,
        // barcode
        $barcode, $barcode_symb, null,
        // extra info
        $warranty, $manufacturer, $manufactured_date, $expiry_date,
        $supplier_id, $tags, $weight, $dimensions,
        // meta
        $status, $user_id, $user_id,
    ]);

    $product_id = (int)$pdo->lastInsertId();

    // ================================================================
    //  Stock entry — Always assigned to the Main Branch
    // ================================================================
    if ($quantity > 0 || $price > 0) {
        // 1. Resolve Main Branch location for this tenant
        $main_loc_stmt = $pdo->prepare("
            SELECT id FROM locations 
            WHERE tenant_id = ? 
              AND status = 1 
              AND deleted_at IS NULL
              AND type = 'branch'
              AND (LOWER(TRIM(name)) = 'main branch' OR LOWER(name) LIKE '%main%')
            ORDER BY (LOWER(TRIM(name)) = 'main branch') DESC, id ASC
            LIMIT 1
        ");
        $main_loc_stmt->execute([$tenant_id]);
        $location_id = (int)$main_loc_stmt->fetchColumn();

        if (!$location_id) {
            $alt_stmt = $pdo->prepare("
                SELECT id FROM locations 
                WHERE tenant_id = ? 
                  AND status = 1 
                  AND deleted_at IS NULL
                  AND type = 'branch'
                ORDER BY id ASC 
                LIMIT 1
            ");
            $alt_stmt->execute([$tenant_id]);
            $location_id = (int)$alt_stmt->fetchColumn();
        }

        if (!$location_id) {
            // Auto-create Main Branch in locations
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

            // Check if product_stock row already exists
            $check_stock = $pdo->prepare("SELECT id FROM product_stocks WHERE tenant_id = ? AND product_id = ? AND location_id = ?");
            $check_stock->execute([$tenant_id, $product_id, $location_id]);
            $existing_stock_id = $check_stock->fetchColumn();

            if ($existing_stock_id) {
                $upd_stock = $pdo->prepare("
                    UPDATE product_stocks 
                    SET opening_stock = opening_stock + ?,
                        reorder_level = ?,
                        price = CASE WHEN price = 0 THEN ? ELSE price END,
                        last_cost = ?,
                        updated_by = ?,
                        last_updated = NOW()
                    WHERE id = ?
                ");
                $upd_stock->execute([$quantity, $reorder_level, $price, $cost ?: 0, $user_id, $existing_stock_id]);
            } else {
                $stmt_stock = $pdo->prepare("
                    INSERT INTO product_stocks
                        (tenant_id, product_id, location_id, opening_stock, reorder_level,
                         price, last_cost, created_by, idempotency_key, last_updated)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt_stock->execute([
                    $tenant_id,
                    $product_id,
                    $location_id,
                    $quantity,
                    $reorder_level,
                    $price,
                    $cost ?: 0,
                    $user_id,
                    $idempotency_key
                ]);
            }

            // Record initial movement in stock_movements audit trail
            if ($quantity > 0) {
                try {
                    $ins_mov = $pdo->prepare("
                        INSERT INTO stock_movements
                            (tenant_id, product_id, location_id, movement_type, qty,
                             previous_stock, new_stock, cost_per_unit, reference_type,
                             notes, created_by, created_at)
                        VALUES
                            (?, ?, ?, 'opening', ?, 0, ?, ?, 'initial_product_creation',
                             'Initial quantity on product creation in Main Branch', ?, NOW())
                    ");
                    $ins_mov->execute([
                        $tenant_id,
                        $product_id,
                        $location_id,
                        $quantity,
                        $quantity,
                        $cost ?: 0,
                        $user_id
                    ]);
                } catch (Throwable $e) {
                    error_log("Failed to insert stock_movement on product creation: " . $e->getMessage());
                }
            }

            if (function_exists('cache_bump')) {
                cache_bump('stocks', (int)$tenant_id);
            }
        }
    }

    // ================================================================
    //  Images
    // ================================================================
    if (!empty($_FILES['images']['tmp_name'][0])) {
        if (!is_dir('product_images')) {
            @mkdir('product_images', 0777, true);
        }

        $allowed_ext = ['jpg','jpeg','png','gif','webp'];
        $uploaded_files = [];

        foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
            if (!is_uploaded_file($tmpName)) continue;

            $ext = strtolower(pathinfo($_FILES['images']['name'][$index], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_ext, true)) continue;

            $filename = uniqid('', true) . '.' . $ext;
            if (move_uploaded_file($tmpName, "product_images/$filename")) {
                $uploaded_files[] = $filename;

                $stmt_img = $pdo->prepare("
                    INSERT INTO product_images (product_id, filename, created_at)
                    VALUES (?, ?, NOW())
                ");
                $stmt_img->execute([$product_id, $filename]);
            }
        }

        if (!empty($uploaded_files)) {
            $pdo->prepare("UPDATE products SET images = ? WHERE id = ? AND tenant_id = ?")
                ->execute([implode(',', $uploaded_files), $product_id, $tenant_id]);
        }
    }

    // ================================================================
    //  Invalidate caches (list + per-product detail)
    // ================================================================
    cache_bump('products', (int)$tenant_id);

    echo json_encode([
        'status'     => 'success',
        'product_id' => $product_id,
        'sku'        => $sku,
        'slug'       => $slug
    ]);

} catch (PDOException $e) {
    error_log("add_product PDO error: " . $e->getMessage());

    if ($e->getCode() === '23000') {
        echo json_encode([
            'status'  => 'error',
            'code'    => 'DUPLICATE_PRODUCT',
            'message' => 'A product with this name already exists in the selected category.'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
    }
} catch (Throwable $e) {
    error_log("add_product error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unexpected error. Please try again.']);
}