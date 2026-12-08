<?php
require 'inc/dbconn.php';
require_once __DIR__ . '/api/auth/permission_helper.php';
header('Content-Type: application/json');

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$response = ['status' => 'error', 'message' => 'Unknown error'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    $name       = trim($_POST['name'] ?? '');
    $roleId     = (int)($_POST['role_id'] ?? 0);
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirmPwd = $_POST['confirm_password'] ?? '';
    $status     = isset($_POST['status']) ? 1 : 0;
    $tenantId   = $_SESSION['tenant_id'] ?? 0;

    if (empty($tenantId)) {
        throw new Exception("Missing tenant session");
    }

    if ($password !== $confirmPwd) {
        throw new Exception("Passwords do not match");
    }

    if (empty($name) || empty($roleId) || empty($email) || empty($phone) || empty($password)) {
        throw new Exception("All fields are required");
    }

    // Check user limit against subscription plan
    $subStmt = $pdo->prepare("
        SELECT pt.max_users, pt.tier_name, s.status AS sub_status 
        FROM subscriptions s
        JOIN pricing_tiers pt ON s.plan_id = pt.tier_id
        WHERE s.tenant_id = ?
        ORDER BY s.id DESC LIMIT 1
    ");
    $subStmt->execute([$tenantId]);
    $planInfo = $subStmt->fetch(PDO::FETCH_ASSOC);

    $maxUsers = $planInfo ? (int)$planInfo['max_users'] : 1;
    $planName = $planInfo ? $planInfo['tier_name'] : 'Basic';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND (deleted_at IS NULL)");
    $countStmt->execute([$tenantId]);
    $currentUserCount = (int)$countStmt->fetchColumn();

    if ($currentUserCount >= $maxUsers) {
        throw new Exception("User limit reached ({$currentUserCount}/{$maxUsers} user account(s)). Your current '{$planName}' plan allows a maximum of {$maxUsers} user(s). Please upgrade your subscription plan to add more team members.");
    }

    // Check duplicate email within this company
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND tenant_id = ? AND (deleted_at IS NULL)");
    $stmt->execute([$email, $tenantId]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception("A user with this email already exists in your company.");
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("
        INSERT INTO users (name, role, email, phone, password, status, tenant_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $ok = $stmt->execute([$name, $roleId, $email, $phone, $hash, $status, $tenantId]);

    if (!$ok) {
        throw new Exception("Database insert failed: " . implode(" | ", $stmt->errorInfo()));
    }

    $response = ['status' => 'success', 'message' => 'User created successfully'];

} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);
