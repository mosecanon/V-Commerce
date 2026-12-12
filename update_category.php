<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL); 

require 'inc/dbconn.php';
require __DIR__ . '/vendor/autoload.php'; // Predis

use Predis\Client;

header('Content-Type: application/json');

// ---- Cache setup (graceful fallback if Redis is down) --------------------
$redis = null;
try {
    $redis = new Client(['scheme' => 'tcp', 'host' => '127.0.0.1', 'port' => 6379]);
    $redis->ping();
} catch (Exception $e) {
    $redis = null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

$tenant_id = $_SESSION['tenant_id'] ?? 0;
$id        = (int)($_POST['id'] ?? 0);
$name      = trim($_POST['name'] ?? '');
$slug      = trim($_POST['slug'] ?? '');
$status    = isset($_POST['status']) ? 1 : 0;

if (!$tenant_id || !$id || $name === '') {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
    exit;
}

// ---- Slug generation (fallback if JS didn't fill it) ---------------------
function make_slug(string $text): string {
    $slug = strtolower(trim($text));
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

$slug = $slug !== '' ? make_slug($slug) : make_slug($name);

if ($slug === '') {
    echo json_encode(["success" => false, "message" => "Slug could not be generated"]);
    exit;
}

try {
    // ---- Verify the row belongs to this tenant ---------------------------
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenant_id]);
    if (!$stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Category not found"]);
        exit;
    }

    // ---- Duplicate name check (excluding self) ---------------------------
    $stmt = $pdo->prepare(
        "SELECT id FROM categories WHERE tenant_id = ? AND name = ? AND id != ?"
    );
    $stmt->execute([$tenant_id, $name, $id]);
    if ($stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Category name already exists."]);
        exit;
    }

    // ---- Duplicate slug check (excluding self) ---------------------------
    $stmt = $pdo->prepare(
        "SELECT id FROM categories WHERE tenant_id = ? AND slug = ? AND id != ?"
    );
    $stmt->execute([$tenant_id, $slug, $id]);
    if ($stmt->fetch()) {
        // Auto-suffix: my-slug -> my-slug-2, my-slug-3, ...
        $base = $slug;
        $i    = 2;
        do {
            $slug = $base . '-' . $i;
            $stmt = $pdo->prepare(
                "SELECT id FROM categories WHERE tenant_id = ? AND slug = ? AND id != ?"
            );
            $stmt->execute([$tenant_id, $slug, $id]);
            $i++;
        } while ($stmt->fetch() && $i < 100);
    }

    // ---- Update ----------------------------------------------------------
    $stmt = $pdo->prepare(
        "UPDATE categories
            SET name = ?, slug = ?, status = ?
          WHERE id = ? AND tenant_id = ?"
    );
    $stmt->execute([$name, $slug, $status, $id, $tenant_id]);

    // ---- Invalidate list cache (only if a row was actually changed) ------
    if ($redis && $stmt->rowCount() > 0) {
        try {
            $redis->incr("tenant:{$tenant_id}:categories:version");
        } catch (Exception $e) {
            // ignore cache errors
        }
    }

    echo json_encode([
        "success" => true,
        "id"      => $id,
        "name"    => $name,
        "slug"    => $slug,
        "status"  => $status,
    ]);

} catch (PDOException $e) {
    // 23000 = integrity constraint violation (duplicate key at DB level)
    if ($e->getCode() === '23000') {
        echo json_encode([
            "success" => false,
            "message" => "A category with this name or slug already exists.",
        ]);
    } else {
        error_log("update_category failed: " . $e->getMessage());
        echo json_encode([
            "success" => false,
            "message" => "Could not update category. Please try again.",
        ]);
    }
}