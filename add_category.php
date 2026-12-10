<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);      
error_reporting(E_ALL);

require_once 'inc/dbconn.php';
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

use Predis\Client;

header('Content-Type: application/json');

// ---- Cache setup -----------------------------------------------------------
try {
    $redis = new Client([
        'scheme' => 'tcp',
        'host'   => '127.0.0.1',
        'port'   => 6379,
    ]);
    $redis->ping();
} catch (Exception $e) {
    $redis = null; // graceful fallback if Redis is down
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
$user_id   = (int)($_SESSION['uid'] ?? $_SESSION['user_id'] ?? 0);
if ($tenant_id <= 0 || $user_id <= 0) {
    echo json_encode(["success" => false, "message" => "Not authenticated"]);
    exit;
}

$name   = trim($_POST['name'] ?? $_POST['category_name'] ?? '');
$slug   = trim($_POST['slug'] ?? '');
$status = isset($_POST['status']) ? 1 : 0;

// ---- Slug generation (server-side fallback if JS didn't fill it) -----------
function make_slug(string $text): string {
    $slug = trim($text);
    $slug = str_replace(' ', '-', $slug);
    $slug = strtolower($slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

if ($slug === '') {
    $slug = make_slug($name);
} else {
    $slug = make_slug($slug);
}

if ($name === '' || $slug === '') {
    echo json_encode(["success" => false, "message" => "Name and slug are required."]);
    exit;
}

try {
    // ---- Name uniqueness check (per tenant) --------------------------------
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE tenant_id = ? AND name = ?");
    $stmt->execute([$tenant_id, $name]);
    if ($stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Category name already exists."]);
        exit;
    }

    // ---- Slug uniqueness check (per tenant) --------------------------------
    // If your DB has UNIQUE(tenant_id, slug), the insert below already protects
    // against this. But a friendly pre-check gives better UX.
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE tenant_id = ? AND slug = ?");
    $stmt->execute([$tenant_id, $slug]);
    if ($stmt->fetch()) {
        // Make it unique by appending -2, -3, ...
        $base = $slug;
        $i = 2;
        do {
            $slug = $base . '-' . $i;
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE tenant_id = ? AND slug = ?");
            $stmt->execute([$tenant_id, $slug]);
            $i++;
        } while ($stmt->fetch() && $i < 100);
    }

    // ---- Insert ------------------------------------------------------------
    $stmt = $pdo->prepare(
        "INSERT INTO categories (tenant_id, name, slug, status, created_by) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$tenant_id, $name, $slug, $status, $user_id]);
    $newId = (int) $pdo->lastInsertId();

    // ---- Invalidate cache --------------------------------------------------
    // Any cached page of the categories list is now stale. Easiest reliable
    // approach: bump a version key. All list reads include this version in
    // their cache key, so bumping it invalidates everything at once.
    if ($redis) {
        try {
            $redis->incr("tenant:{$tenant_id}:categories:version");
        } catch (Exception $e) {
            // ignore cache errors
        }
    }

    echo json_encode([
        "success" => true,
        "id"      => $newId,
        "name"    => $name,
        "slug"    => $slug,
        "status"  => $status,
    ]);

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        echo json_encode([
            "success" => false,
            "message" => "A category with this name or slug already exists."
        ]);
    } else {
        error_log("add_category failed: " . $e->getMessage());
        echo json_encode([
            "success" => false,
            "message" => "Could not create category. Please try again."
        ]);
    }
}