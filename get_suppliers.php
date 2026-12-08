<?php
while (ob_get_level()) ob_end_clean();
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/inc/dbconn.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tenant_id = $_SESSION['tenant_id'] ?? null;
if (!$tenant_id) {
    echo json_encode(["success" => false, "message" => "Not authenticated", "data" => []]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Quick add or single fetch
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([$id, $tenant_id]);
        $supplier = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($supplier) {
            echo json_encode(['success' => true, 'data' => $supplier]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Supplier not found']);
        }
        exit;
    }

    $name = trim($_POST['name'] ?? $_POST['supplier_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? 'Kenya');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    if (empty($name)) {
        echo json_encode(["success" => false, "message" => "Supplier name is required."]);
        exit;
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
        exit;
    }

    try {
        // Check duplicate name or email for this tenant
        if (!empty($email)) {
            $chk = $pdo->prepare("SELECT id FROM suppliers WHERE email = ? AND tenant_id = ? LIMIT 1");
            $chk->execute([$email, $tenant_id]);
            if ($chk->fetch()) {
                echo json_encode(["success" => false, "message" => "A supplier with this email already exists."]);
                exit;
            }
        }

        $ins = $pdo->prepare("
            INSERT INTO suppliers (tenant_id, name, email, phone, address, city, country, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([$tenant_id, $name, $email ?: null, $phone ?: null, $address ?: null, $city ?: null, $country, $status]);
        $newId = (int)$pdo->lastInsertId();

        echo json_encode([
            "success" => true,
            "message" => "Supplier added successfully",
            "id"      => $newId,
            "name"    => $name
        ]);
        exit;
    } catch (PDOException $e) {
        error_log("Failed to insert supplier: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Could not add supplier. Please try again."]);
        exit;
    }
}

// GET request: fetch all suppliers for this tenant
try {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, city FROM suppliers WHERE tenant_id = ? ORDER BY name ASC");
    $stmt->execute([$tenant_id]);
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data"    => $suppliers ?: []
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to load suppliers",
        "data"    => []
    ]);
}
