<?php
/**
 * API: Tìm kiếm dự án theo mã hoặc tên (cho dropdown gợi ý)
 */
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    echo json_encode([]);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$s = '%' . $q . '%';
$rows = Database::getInstance()->fetchAll("
    SELECT da.MaDuAn, da.TenDuAn, da.TrangThai, cdt.TenChuDauTu
    FROM DuAn da
    LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
    WHERE (da.MaDuAn LIKE ? OR da.TenDuAn LIKE ?)
    ORDER BY
        CASE WHEN da.TrangThai = 'Tạm dừng' THEN 1 ELSE 0 END,
        da.TenDuAn
    LIMIT 15
", [$s, $s]);

echo json_encode($rows);
