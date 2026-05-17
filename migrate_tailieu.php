<?php
require_once __DIR__ . '/config/bootstrap.php';
$db = Database::getInstance();

echo "Bắt đầu chuyển đổi dữ liệu TaiLieu...\n";

// 1. Chuyển đổi Vật Tư
$vatTuList = $db->fetchAll("SELECT MaVatTu, TaiLieu FROM VatTu WHERE TaiLieu IS NOT NULL AND TaiLieu != ''");
$countVatTu = 0;
foreach ($vatTuList as $vt) {
    $ma = $vt['MaVatTu'];
    $path = $vt['TaiLieu'];
    
    // Tên file gốc (lấy phần sau dấu _)
    $fileName = basename($path);
    if (strpos($fileName, '_') !== false) {
        $fileName = substr($fileName, strpos($fileName, '_') + 1);
    }
    
    // Kiểm tra xem đã migrate chưa
    $exists = $db->fetchOne("SELECT 1 FROM TaiLieu WHERE LoaiLienKet='vat_tu' AND MaLienKet=? AND DuongDanFile=?", [$ma, 'uploads/' . $path]);
    if (!$exists) {
        $db->execute("
            INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
            VALUES ('Vật tư', ?, ?, 'vat_tu', ?, NULL)
        ", [$fileName, 'uploads/' . $path, $ma]);
        $countVatTu++;
    }
}
echo "Đã chuyển đổi $countVatTu file của Vật Tư.\n";

// 2. Chuyển đổi Đơn Hàng
$donHangList = $db->fetchAll("SELECT MaDonHang, TaiLieu FROM DonHang WHERE TaiLieu IS NOT NULL AND TaiLieu != ''");
$countDonHang = 0;
foreach ($donHangList as $dh) {
    $ma = $dh['MaDonHang'];
    $path = $dh['TaiLieu'];
    
    $fileName = basename($path);
    if (strpos($fileName, '_') !== false) {
        $fileName = substr($fileName, strpos($fileName, '_') + 1);
    }
    
    $exists = $db->fetchOne("SELECT 1 FROM TaiLieu WHERE LoaiLienKet='don_hang' AND MaLienKet=? AND DuongDanFile=?", [$ma, 'uploads/' . $path]);
    if (!$exists) {
        $db->execute("
            INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
            VALUES ('Đơn hàng', ?, ?, 'don_hang', ?, NULL)
        ", [$fileName, 'uploads/' . $path, $ma]);
        $countDonHang++;
    }
}
echo "Đã chuyển đổi $countDonHang file của Đơn Hàng.\n";

echo "Hoàn tất migration!\n";
