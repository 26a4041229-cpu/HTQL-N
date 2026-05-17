<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (!Auth::check()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q  = trim($_GET['q'] ?? '');
$db = Database::getInstance();

$sql = "SELECT dn.MaDeNghi, dn.TenDeNghi, dn.SoDeNghi,
               da.TenDuAn, dn.NgayTao,
               COUNT(vt.MaVatTu) as SoVatTu
        FROM DeNghi dn
        LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
        LEFT JOIN DeNghi_VatTu vt ON dn.MaDeNghi = vt.MaDeNghi
        WHERE dn.TrangThai = 'Đã duyệt'
          AND NOT EXISTS (
              SELECT 1 FROM DonHang dh WHERE dh.MaDeNghi = dn.MaDeNghi
          )";

$params = [];
if (!empty($q)) {
    $sql .= " AND (dn.TenDeNghi LIKE ? OR dn.SoDeNghi LIKE ? OR da.TenDuAn LIKE ?)";
    $params = ["%$q%", "%$q%", "%$q%"];
}

$sql .= " GROUP BY dn.MaDeNghi, dn.TenDeNghi, dn.SoDeNghi, da.TenDuAn, dn.NgayTao
          ORDER BY dn.NgayTao DESC
          LIMIT 60";

try {
    $list = $db->fetchAll($sql, $params) ?: [];
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($list, JSON_UNESCAPED_UNICODE);
