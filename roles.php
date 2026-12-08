<?php
header('Content-Type: application/json');
require 'inc/dbconn.php';

$tenant_id = (int)($_SESSION['tenant_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, name, status, created_at 
                       FROM roles 
                       WHERE tenant_id = :tenant_id
                       ORDER BY name ASC");
$stmt->execute(['tenant_id' => $tenant_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($rows as $row) {
    $statusBadge = $row['status'] === 'active'
        ? '<span class="badge badge-success d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Active</span>'
        : '<span class="badge badge-danger d-inline-flex align-items-center badge-xs"><i class="ti ti-point-filled me-1"></i>Inactive</span>';

    $actions = '
        <div class="action-icon d-inline-flex">
            <a href="'.url('permissions/'.$row['id']).'" class="me-2 d-flex align-items-center p-2 border rounded" title="Manage Permissions"><i class="ti ti-shield"></i></a>
            <a href="#" class="me-2 d-flex align-items-center p-2 border rounded edit-role" data-id="'.$row['id'].'" title="Edit" data-bs-toggle="modal" data-bs-target="#edit-role"><i class="ti ti-edit"></i></a>
            <a href="#" class="d-flex align-items-center p-2 border rounded delete-role" data-id="'.$row['id'].'" title="Delete" data-bs-toggle="modal" data-bs-target="#delete_modal"><i class="ti ti-trash"></i></a>
        </div>
    ';

    $data[] = [
        '<div class="form-check form-check-md"><input class="form-check-input" type="checkbox" value="'.$row['id'].'"></div>',
        htmlspecialchars($row['name']),
        date("d M Y", strtotime($row['created_at'])),
        $statusBadge,
        $actions
    ];
}

echo json_encode(["data" => $data]);
