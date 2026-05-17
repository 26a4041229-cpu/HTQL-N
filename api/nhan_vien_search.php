<?php
/**
 * API: Tìm kiếm nhân viên theo keyword
 * Trả về JSON: [{MaNhanVien, TenNhanVien, ChucVu, TenPhongBan}]
 */
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Trả JSON lỗi thay vì redirect khi chưa đăng nhập (AJAX-safe)
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$keyword = trim($_GET['q'] ?? '');
$role = trim($_GET['role'] ?? '');

// Cần ít nhất 1 ký tự
if ($keyword === '') {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance();
$k  = '%' . $keyword . '%';

$sql = "
    SELECT nv.MaNhanVien, nv.TenNhanVien, nv.ChucVu, pb.TenPhongBan
    FROM NhanVien nv
    LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
    WHERE nv.TrangThai = 1
      AND (nv.TenNhanVien LIKE ? OR nv.MaNhanVien LIKE ? OR pb.TenPhongBan LIKE ?)
";
$params = [$k, $k, $k];

if ($role !== '') {
    $sql .= " AND nv.VaiTro = ?";
    $params[] = $role;
}

$sql .= " ORDER BY nv.TenNhanVien LIMIT 20";

$rows = $db->fetchAll($sql, $params) ?: [];

echo json_encode($rows, JSON_UNESCAPED_UNICODE);
