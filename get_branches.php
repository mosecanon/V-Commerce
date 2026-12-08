<?php
require_once "inc/dbconn.php"; // your DB connection (PDO or mysqli)

// 1. Get tenant_id from session
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}
$tenant_id = intval($_SESSION['tenant_id']);

// 2. DataTables request variables
$draw   = intval($_POST['draw'] ?? 1);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 25);
$search = trim($_POST['search']['value'] ?? '');
$orderColIndex = intval($_POST['order'][0]['column'] ?? 0);
$orderDir      = ($_POST['order'][0]['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

// Map DataTables column index → DB column
$columns = [
    0 => 'id',
    1 => 'name',
    4 => 'address',
    2 => 'email',
    3 => 'phone',
    5 => 'created_at',
    6 => 'status'
];
$orderColumn = $columns[$orderColIndex] ?? 'id';

// 3. Build WHERE clause
$where = "WHERE tenant_id = :tenant_id";
$params = [":tenant_id" => $tenant_id];

if ($search !== '') {
    $where .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search OR address LIKE :search)";
    $params[":search"] = "%$search%";
}

// 4. Total records (without filter)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM branches WHERE tenant_id = :tenant_id");
$stmt->execute([":tenant_id" => $tenant_id]);
$totalRecords = $stmt->fetchColumn();

// 5. Filtered records
$stmt = $pdo->prepare("SELECT COUNT(*) FROM branches $where");
$stmt->execute($params);
$filteredRecords = $stmt->fetchColumn();

// 6. Fetch paginated rows
$sql = "SELECT id, name, email, phone, address, status, created_at, logo 
        FROM branches 
        $where 
        ORDER BY $orderColumn $orderDir 
        LIMIT :start, :length";
$stmt = $pdo->prepare($sql);

// Bind all params
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(":start", $start, PDO::PARAM_INT);
$stmt->bindValue(":length", $length, PDO::PARAM_INT);

$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 7. Format response for DataTables
$response = [
    "draw" => $draw,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $filteredRecords,
    "data" => $data
];

header('Content-Type: application/json');
echo json_encode($response);
