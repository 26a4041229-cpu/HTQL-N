<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Trả JSON lỗi thay vì redirect khi chưa đăng nhập (AJAX-safe)
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) { echo json_encode([]); exit; }
$db = Database::getInstance();
$k = '%' . $q . '%';
$list = $db->fetchAll(
    "SELECT MaChuDauTu, TenChuDauTu, DienThoai, Email, DiaChi FROM ChuDauTu WHERE TenChuDauTu LIKE ? OR MaChuDauTu LIKE ? ORDER BY TenChuDauTu LIMIT 15",
    [$k, $k]
) ?: [];
echo json_encode($list, JSON_UNESCAPED_UNICODE);
