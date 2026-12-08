<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'inc/dbconn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = (int)($_SESSION['tenant_id'] ?? 0);
    if (!$tenant_id) {
        echo json_encode(["success" => false, "message" => "Not authenticated or session expired."]);
        exit;
    }

    // Support both standard $_POST and raw JSON payload
    $input = $_POST;
    if (empty($input)) {
        $raw = file_get_contents('php://input');
        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }
    }

    $category_id = intval($input['category_id'] ?? $input['parent_category_id'] ?? $input['modal_category_id'] ?? 0);
    $name = trim($input['name'] ?? $input['subcategory_name'] ?? $input['sub_category_name'] ?? '');
    $description = trim($input['description'] ?? '');
    $status = isset($input['status']) && ($input['status'] == '1' || $input['status'] === true || $input['status'] === 'on' || $input['status'] === 1) ? 1 : 0;

    if (!$category_id || $name === '') {
        echo json_encode([
            "success" => false, 
            "message" => "Category and Subcategory name are required."
        ]);
        exit;
    }

    try {
        // Check if subcategory already exists under this category for this tenant
        $stmt = $pdo->prepare("SELECT id FROM subcategories WHERE tenant_id = ? AND category_id = ? AND name = ?");
        $stmt->execute([$tenant_id, $category_id, $name]);
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "message" => "Subcategory already exists under this category."]);
            exit;
        }

        // Insert
        $stmt = $pdo->prepare("INSERT INTO subcategories (tenant_id, category_id, name, description, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$tenant_id, $category_id, $name, $description, $status]);

        echo json_encode([
            "success" => true,
            "id" => (int)$pdo->lastInsertId(),
            "name" => $name,
            "category_id" => $category_id
        ]);
    } catch (Exception $e) {
        error_log("add_subcategory failed: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid request method."]);
