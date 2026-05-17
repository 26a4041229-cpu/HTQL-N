<?php
require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireLogin();

$id = trim($_GET['id'] ?? '');

if (empty($id)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Không tìm thấy ID đơn hàng.']);
    exit;
}

$db = Database::getInstance();

// Lấy thông tin đơn hàng
$order = $db->fetchOne(
    "SELECT dh.*, dn.TenDeNghi, ncc.TenNhaCungCap, ncc.DienThoai AS NccDienThoai, 
            nv.TenNhanVien, nv.ChucVu AS NvChucVu
     FROM DonHang dh
     LEFT JOIN DeNghi dn ON dh.MaDeNghi = dn.MaDeNghi
     LEFT JOIN NhaCungCap ncc ON dh.MaNhaCungCap = ncc.MaNhaCungCap
     LEFT JOIN NhanVien nv ON dh.MaNhanVien = nv.MaNhanVien
     WHERE dh.MaDonHang = ?",
    [$id]
);

if (!$order) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Đơn hàng không tồn tại.']);
    exit;
}

// Lấy danh sách vật tư từ đề nghị liên quan
$vatTuList = [];
if ($order['MaDeNghi']) {
    $vatTuList = $db->fetchAll(
        "SELECT dv.*, COALESCE(v.TenVatTu, dv.GhiChu, 'Vật tư') AS TenVatTuHienThi,
                COALESCE(dv.DonViTinh, v.DonViTinh, '') AS DVT
         FROM DeNghi_VatTu dv
         LEFT JOIN VatTu v ON dv.MaVatTu = v.MaVatTu
         WHERE dv.MaDeNghi = ?
         ORDER BY dv.ID",
        [$order['MaDeNghi']]
    ) ?: [];
}

$taiLieuList = $db->fetchAll(
    "SELECT * FROM TaiLieu WHERE LoaiLienKet='don_hang' AND MaLienKet=? ORDER BY NgayUpload DESC",
    [$id]
) ?: [];

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'order' => $order,
    'vatTuList' => $vatTuList,
    'taiLieuList' => $taiLieuList
], JSON_UNESCAPED_UNICODE);
