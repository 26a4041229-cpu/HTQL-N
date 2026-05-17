<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();

$id = trim($_GET['id'] ?? '');
if (empty($id)) {
    header('Content-Type: application/json; charset=utf-8');
    echo '[]';
    exit;
}

$db   = Database::getInstance();
$list = $db->fetchAll(
    "SELECT COALESCE(v.TenVatTu, dv.GhiChu, 'Vật tư') AS TenVatTu,
            COALESCE(dv.DonViTinh, v.DonViTinh, '') AS DonViTinh,
            dv.SoLuong,
            dv.GhiChu,
            dv.ThongSoKyThuat,
            dv.Hang,
            dv.XuatXu
     FROM DeNghi_VatTu dv
     LEFT JOIN VatTu v ON dv.MaVatTu = v.MaVatTu
     WHERE dv.MaDeNghi = ?
     ORDER BY dv.ID",
    [$id]
) ?: [];

header('Content-Type: application/json; charset=utf-8');
echo json_encode($list, JSON_UNESCAPED_UNICODE);
