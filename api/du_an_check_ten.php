<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();

$ten = trim($_GET['ten'] ?? '');
$id  = trim($_GET['id']  ?? ''); // bỏ qua nếu đang edit

$result = ['exists' => false];

if (!empty($ten)) {
    $sql    = "SELECT COUNT(*) as cnt FROM DuAn WHERE TenDuAn = ?";
    $params = [$ten];
    if (!empty($id)) {
        $sql   .= " AND MaDuAn != ?";
        $params[] = $id;
    }
    $row = Database::getInstance()->fetchOne($sql, $params);
    $result['exists'] = ($row['cnt'] ?? 0) > 0;
}

header('Content-Type: application/json');
echo json_encode($result);
