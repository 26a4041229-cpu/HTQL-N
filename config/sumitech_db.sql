-- ============================================================
--  SUMITECH PRM - Database Schema + Demo Data
--  Tạo database mới và chạy file này là xong!
--  Mật khẩu demo mặc định: 123456
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sumitech_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sumitech_db`;

-- ============================================================
-- 1. PHÒNG BAN
-- ============================================================
CREATE TABLE IF NOT EXISTS `PhongBan` (
    `MaPhongBan`  VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenPhongBan` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `PhongBan` VALUES
('PB001', 'Kinh Doanh'),
('PB002', 'Kỹ Thuật'),
('PB003', 'Hành Chính'),
('PB004', 'Mua Hàng');

-- ============================================================
-- 2. NHÂN VIÊN
-- ============================================================
CREATE TABLE IF NOT EXISTS `NhanVien` (
    `MaNhanVien`  VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenNhanVien` VARCHAR(100) NOT NULL,
    `TenDangNhap` VARCHAR(50)  NULL UNIQUE,
    `MatKhau`     VARCHAR(100) NULL COMMENT 'MD5',
    `VaiTro`      ENUM('admin','kinh_doanh','ky_su','thu_ky','mua_hang') NOT NULL DEFAULT 'ky_su',
    `ChucVu`      VARCHAR(100) NULL,
    `MaPhongBan`  VARCHAR(20)  NULL,
    `TrangThai`   TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX `idx_tendangnhap` (`TenDangNhap`),
    CONSTRAINT `fk_nv_phongban` FOREIGN KEY (`MaPhongBan`) REFERENCES `PhongBan`(`MaPhongBan`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `NhanVien` (MaNhanVien, TenNhanVien, TenDangNhap, MatKhau, VaiTro, ChucVu, MaPhongBan, TrangThai) VALUES
('NV001', 'Nguyễn Văn Admin',    'admin',      MD5('123456'), 'admin',      'Quản Trị Viên',        'PB001', 1),
('NV002', 'Trần Thị Kinh Doanh', 'kinhdoanh',  MD5('123456'), 'kinh_doanh','Nhân Viên Kinh Doanh', 'PB001', 1),
('NV003', 'Lê Văn Kỹ Sư',        'kysu',       MD5('123456'), 'ky_su',     'Kỹ Sư',                'PB002', 1),
('NV004', 'Phạm Thị Thư Ký',     'thucky',     MD5('123456'), 'thu_ky',    'Thư Ký',               'PB003', 1),
('NV005', 'Hoàng Văn Mua Hàng',  'muahang',    MD5('123456'), 'mua_hang',  'Nhân Viên Mua Hàng',   'PB004', 1),
('NV006', 'Trần Thị Bình',       'tranbinhks', MD5('123456'), 'ky_su',     'Kỹ Sư',                'PB002', 1)
ON DUPLICATE KEY UPDATE TenDangNhap=VALUES(TenDangNhap), MatKhau=VALUES(MatKhau), VaiTro=VALUES(VaiTro);

-- ============================================================
-- 3. CHỦ ĐẦU TƯ
-- ============================================================
CREATE TABLE IF NOT EXISTS `ChuDauTu` (
    `MaChuDauTu`  VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenChuDauTu` VARCHAR(200) NOT NULL,
    `NguoiLienHe` VARCHAR(100) NULL,
    `DiaChi`      VARCHAR(300) NULL,
    `DienThoai`   VARCHAR(20)  NULL,
    `Email`       VARCHAR(100) NULL,
    `GhiChu`      TEXT         NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ChuDauTu` (MaChuDauTu, TenChuDauTu, DiaChi, DienThoai, Email) VALUES
('CDT001', 'Tập đoàn Vingroup',        '458 Minh Khai, Hà Nội',      '024 3974 9999', 'contact@vingroup.net'),
('CDT002', 'Công ty CP Hòa Phát',      '209 Trung Kính, Hà Nội',     '024 3562 5658', 'info@hoaphat.com.vn'),
('CDT003', 'Tổng Công ty VINACONEX',   '34 Láng Hạ, Hà Nội',         '024 3562 1012', 'vinaconex@vinaconex.com.vn'),
('CDT004', 'Công ty TNHH Samsung Vina','Khu CN Samsung, Thái Nguyên', '0208 3789 789', 'info@samsung.com.vn');

-- ============================================================
-- 4. DỰ ÁN
-- ============================================================
CREATE TABLE IF NOT EXISTS `DuAn` (
    `MaDuAn`        VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenDuAn`       VARCHAR(200) NOT NULL,
    `LoaiDuAn`      VARCHAR(100) NULL,
    `QuyMo`         VARCHAR(100) NULL,
    `DiaDiem`       VARCHAR(300) NULL,
    `NgayBatDau`    DATE         NULL,
    `NgayBanGiao`   DATE         NULL,
    `TrangThai`     ENUM('Mới tạo','Đang triển khai','Tạm dừng','Hoàn thành','Hủy') NOT NULL DEFAULT 'Mới tạo',
    `MoTa`          TEXT         NULL,
    `SoTienDauTu`   DECIMAL(18,2) NULL,
    `NgayDauTu`     DATE         NULL,
    `MaChuDauTu`    VARCHAR(20)  NULL,
    `MaNhanVienTao` VARCHAR(20)  NULL,
    `NgayTao`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_trangthai` (`TrangThai`),
    CONSTRAINT `fk_da_chudautu`  FOREIGN KEY (`MaChuDauTu`)    REFERENCES `ChuDauTu`(`MaChuDauTu`)  ON DELETE SET NULL,
    CONSTRAINT `fk_da_nhanvien`  FOREIGN KEY (`MaNhanVienTao`) REFERENCES `NhanVien`(`MaNhanVien`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `DuAn` (MaDuAn, TenDuAn, LoaiDuAn, QuyMo, DiaDiem, NgayBatDau, NgayBanGiao, TrangThai, MoTa, SoTienDauTu, MaChuDauTu, MaNhanVienTao) VALUES
('DA001', 'Nhà máy điện mặt trời Ninh Thuận', 'Năng lượng tái tạo', 'Lớn', 'Ninh Thuận', '2025-01-15', '2026-06-30', 'Đang triển khai', 'Dự án lắp đặt hệ thống điện mặt trời 50MW', 250000000000.00, 'CDT001', 'NV002'),
('DA002', 'Hệ thống xử lý nước thải KCN Bình Dương', 'Môi trường', 'Vừa', 'Bình Dương', '2025-03-01', '2025-12-31', 'Đang triển khai', 'Xây dựng hệ thống xử lý nước thải công suất 5000m3/ngày', 85000000000.00, 'CDT002', 'NV002'),
('DA003', 'Nhà xưởng sản xuất điện tử Thái Nguyên', 'Xây dựng công nghiệp', 'Lớn', 'Thái Nguyên', '2024-06-01', '2025-03-31', 'Hoàn thành', 'Xây dựng nhà xưởng diện tích 20.000m2', 180000000000.00, 'CDT004', 'NV001'),
('DA004', 'Cầu vượt nút giao Nguyễn Chí Thanh', 'Giao thông', 'Lớn', 'Hà Nội', '2025-05-01', '2026-12-31', 'Đang triển khai', 'Thi công cầu vượt 4 làn xe, dài 320m', 320000000000.00, 'CDT003', 'NV002');

-- ============================================================
-- 5. NHÂN VIÊN - DỰ ÁN (phân công)
-- ============================================================
CREATE TABLE IF NOT EXISTS `NhanVien_DuAn` (
    `ID`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `MaNhanVien`   VARCHAR(20) NOT NULL,
    `MaDuAn`       VARCHAR(20) NOT NULL,
    `VaiTro`       VARCHAR(50) NULL DEFAULT 'Phụ Trách',
    `NgayThamGia`  DATE        NULL,
    UNIQUE KEY `uq_nv_da` (`MaNhanVien`, `MaDuAn`),
    INDEX `idx_da` (`MaDuAn`),
    CONSTRAINT `fk_nvda_nv` FOREIGN KEY (`MaNhanVien`) REFERENCES `NhanVien`(`MaNhanVien`) ON DELETE CASCADE,
    CONSTRAINT `fk_nvda_da` FOREIGN KEY (`MaDuAn`)    REFERENCES `DuAn`(`MaDuAn`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `NhanVien_DuAn` (MaNhanVien, MaDuAn, VaiTro, NgayThamGia) VALUES
('NV003', 'DA001', 'Phụ Trách', '2025-01-15'),
('NV006', 'DA002', 'Phụ Trách', '2025-03-01'),
('NV003', 'DA004', 'Phụ Trách', '2025-05-01');

-- ============================================================
-- 6. VẬT TƯ
-- ============================================================
CREATE TABLE IF NOT EXISTS `VatTu` (
    `MaVatTu`     VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenVatTu`    VARCHAR(200) NOT NULL,
    `DonViTinh`   VARCHAR(50)  NULL,
    `MoTa`        TEXT         NULL,
    `NhomVatTu`   VARCHAR(100) NULL,
    `TaiLieu`     VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `VatTu` (MaVatTu, TenVatTu, DonViTinh, NhomVatTu) VALUES
('VT001', 'Tấm pin mặt trời 400W Mono', 'Tấm',   'Điện mặt trời'),
('VT002', 'Inverter 50kW 3 pha',         'Cái',   'Điện mặt trời'),
('VT003', 'Khung nhôm giá đỡ pin',       'Bộ',    'Điện mặt trời'),
('VT004', 'Cáp điện 1x50mm2 CU/XLPE',   'Mét',   'Vật tư điện'),
('VT005', 'Máy bơm nước thải 15kW',      'Cái',   'Thiết bị xử lý nước'),
('VT006', 'Bể phản ứng sinh học MBBR',   'Bộ',    'Thiết bị xử lý nước'),
('VT007', 'Thép hình H300x300',           'Tấn',   'Vật tư xây dựng'),
('VT008', 'Bê tông thương phẩm B30',      'm3',    'Vật tư xây dựng'),
('VT009', 'Máy biến áp 1000kVA',          'Cái',   'Vật tư điện'),
('VT010', 'Tủ điện MCC 400A',             'Tủ',    'Vật tư điện');

-- ============================================================
-- 7. ĐỀ NGHỊ MUA HÀNG
-- ============================================================
CREATE TABLE IF NOT EXISTS `DeNghi` (
    `MaDeNghi`      VARCHAR(20)  NOT NULL PRIMARY KEY,
    `SoDeNghi`      VARCHAR(30)  NULL UNIQUE,
    `TenDeNghi`     VARCHAR(200) NOT NULL,
    `MaDuAn`        VARCHAR(20)  NULL,
    `MaNhanVien`    VARCHAR(20)  NULL,
    `MaNVPhuTrach`  VARCHAR(20)  NULL COMMENT 'Nhân viên phụ trách (do kỹ sư chọn)',
    `NgayCan`       DATE         NULL,
    `LoaiDeNghi`    VARCHAR(50)  NULL,
    `MoTa`          TEXT         NULL,
    `GhiChu`        TEXT         NULL,
    `TrangThai`     ENUM('Mới tạo','Chờ kiểm tra','Chờ duyệt','Đã duyệt','Từ chối') NOT NULL DEFAULT 'Mới tạo',
    `NgayTao`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_trangthai` (`TrangThai`),
    INDEX `idx_ngay_tao`  (`NgayTao`),
    CONSTRAINT `fk_dn_duan`        FOREIGN KEY (`MaDuAn`)       REFERENCES `DuAn`(`MaDuAn`)         ON DELETE SET NULL,
    CONSTRAINT `fk_dn_nhanvien`    FOREIGN KEY (`MaNhanVien`)   REFERENCES `NhanVien`(`MaNhanVien`) ON DELETE SET NULL,
    CONSTRAINT `fk_dn_phu_trach`   FOREIGN KEY (`MaNVPhuTrach`) REFERENCES `NhanVien`(`MaNhanVien`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `DeNghi` (MaDeNghi, SoDeNghi, TenDeNghi, MaDuAn, MaNhanVien, NgayCan, LoaiDeNghi, MoTa, TrangThai, NgayTao) VALUES
('DN001', 'DN-2026-001', 'Mua tấm pin mặt trời đợt 1',    'DA001', 'NV003', '2026-06-15', 'Thiết bị',     'Mua 500 tấm pin cho giai đoạn 1',     'Đã duyệt',      '2026-01-10 09:00:00'),
('DN002', 'DN-2026-002', 'Mua inverter và tủ điện',        'DA001', 'NV003', '2026-06-20', 'Thiết bị',     'Mua 10 inverter 50kW và tủ MCC',      'Chờ duyệt',     '2026-01-20 10:30:00'),
('DN003', 'DN-2026-003', 'Vật tư xây dựng nhà trạm điện', 'DA001', 'NV003', '2026-05-30', 'Vật tư XD',    'Thép, bê tông cho nhà trạm biến áp',  'Chờ kiểm tra',  '2026-02-05 08:00:00'),
('DN004', 'DN-2026-004', 'Máy bơm và thiết bị xử lý nước','DA002', 'NV006', '2026-07-01', 'Thiết bị',     'Bơm nước thải và bể MBBR',            'Mới tạo',       '2026-03-01 14:00:00'),
('DN005', 'DN-2026-005', 'Cáp điện dự án cầu vượt',       'DA004', 'NV003', '2026-08-15', 'Vật tư điện',  'Cáp điện chiếu sáng và tín hiệu',     'Mới tạo',       '2026-04-10 09:00:00');

-- ============================================================
-- 8. ĐỀ NGHỊ - VẬT TƯ (chi tiết từng vật tư trong đề nghị)
-- ============================================================
CREATE TABLE IF NOT EXISTS `DeNghi_VatTu` (
    `ID`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `MaDeNghi`         VARCHAR(20)  NOT NULL,
    `MaVatTu`          VARCHAR(20)  NULL,
    `SoLuong`          INT          NOT NULL DEFAULT 1,
    `DonViTinh`        VARCHAR(50)  NULL,
    `ThongSoKyThuat`   TEXT         NULL,
    `XuatXu`           VARCHAR(100) NULL,
    `Hang`             VARCHAR(100) NULL,
    `GhiChu`           TEXT         NULL,
    `NgayCan`          DATE         NULL,
    INDEX `idx_denghi` (`MaDeNghi`),
    CONSTRAINT `fk_dvt_denghi` FOREIGN KEY (`MaDeNghi`) REFERENCES `DeNghi`(`MaDeNghi`) ON DELETE CASCADE,
    CONSTRAINT `fk_dvt_vattu`  FOREIGN KEY (`MaVatTu`)  REFERENCES `VatTu`(`MaVatTu`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `DeNghi_VatTu` (MaDeNghi, MaVatTu, SoLuong, DonViTinh, ThongSoKyThuat, XuatXu, Hang, NgayCan) VALUES
('DN001', 'VT001', 500, 'Tấm',  '400W, Mono PERC, hiệu suất 21.5%', 'Trung Quốc', 'Jinko Solar',   '2026-06-15'),
('DN001', 'VT003', 250, 'Bộ',   'Khung nhôm anodized, tải gió 1.5kPa', 'Việt Nam', 'Đại Phát',    '2026-06-15'),
('DN002', 'VT002',  10, 'Cái',  '50kW, 3 pha 380V, IP65, MPPT',      'Đức',        'SMA',           '2026-06-20'),
('DN002', 'VT010',   5, 'Tủ',   'Tủ MCC 400A, 12 ngăn, IP54',        'Việt Nam',   'Schneider',     '2026-06-20'),
('DN003', 'VT007',  15, 'Tấn',  'Thép hình H300x300 SS400',           'Việt Nam',   'Hòa Phát',      '2026-05-30'),
('DN003', 'VT008', 120, 'm3',   'Bê tông B30, độ sụt 12-16cm',        'Việt Nam',   'VICEM',         '2026-05-30'),
('DN004', 'VT005',   4, 'Cái',  'Bơm chìm 15kW, Q=500m3/h, H=20m',  'Nhật Bản',   'Tsurumi',       '2026-07-01'),
('DN004', 'VT006',   2, 'Bộ',   'Bể MBBR V=500m3, media fill 60%',   'Đức',        'Veolia',        '2026-07-01'),
('DN005', 'VT004', 800, 'Mét',  'Cáp 1x50mm2 CU/XLPE/PVC 0.6/1kV',  'Việt Nam',   'CADIVI',        '2026-08-15');

-- ============================================================
-- 9. THÔNG BÁO
-- ============================================================
CREATE TABLE IF NOT EXISTS `ThongBao` (
    `ID`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `TieuDe`           VARCHAR(255)  NOT NULL,
    `NoiDung`          TEXT          NOT NULL,
    `LoaiThongBao`     ENUM('du_an','de_nghi','don_hang','he_thong') DEFAULT 'he_thong',
    `MaNhanVienNhan`   VARCHAR(20)   NOT NULL,
    `MaNhanVienGui`    VARCHAR(20)   NULL,
    `MaLienKet`        VARCHAR(50)   NULL,
    `LoaiLienKet`      ENUM('du_an','de_nghi','don_hang') NULL,
    `DaDoc`            TINYINT(1)    NOT NULL DEFAULT 0,
    `NgayTao`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_nguoi_nhan` (`MaNhanVienNhan`),
    INDEX `idx_da_doc`     (`DaDoc`),
    INDEX `idx_ngay_tao`   (`NgayTao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ThongBao` (TieuDe, NoiDung, LoaiThongBao, MaNhanVienNhan, MaNhanVienGui, MaLienKet, LoaiLienKet, DaDoc) VALUES
('Đề nghị DN-2026-001 đã được duyệt', 'Đề nghị "Mua tấm pin mặt trời đợt 1" đã được phê duyệt.', 'de_nghi', 'NV003', 'NV004', 'DN001', 'de_nghi', 1),
('Đề nghị DN-2026-002 chờ phê duyệt', 'Đề nghị "Mua inverter và tủ điện" đã qua kiểm tra, chờ duyệt.', 'de_nghi', 'NV003', 'NV004', 'DN002', 'de_nghi', 0),
('Có đề nghị mới cần kiểm tra',        'Kỹ sư Lê Văn Kỹ Sư vừa gửi đề nghị "Vật tư xây dựng nhà trạm điện".', 'de_nghi', 'NV004', 'NV003', 'DN003', 'de_nghi', 0);

-- ============================================================
-- 10. TÀI LIỆU / FILE ĐÍNH KÈM
-- ============================================================
CREATE TABLE IF NOT EXISTS `TaiLieu` (
    `MaTaiLieu`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `LoaiTaiLieu`  VARCHAR(50)  NULL,
    `TenFile`      VARCHAR(255) NOT NULL,
    `DuongDanFile` VARCHAR(500) NOT NULL,
    `LoaiLienKet`  VARCHAR(30)  NULL,
    `MaLienKet`    VARCHAR(50)  NULL,
    `MaNhanVien`   VARCHAR(20)  NULL,
    `NgayUpload`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lien_ket` (`LoaiLienKet`, `MaLienKet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- HOÀN TẤT
-- ============================================================
-- Tài khoản đăng nhập demo:
--   admin      / 123456  → Quản trị viên
--   kinhdoanh  / 123456  → Kinh doanh
--   kysu       / 123456  → Kỹ sư (xem DA001, DA004)
--   thucky     / 123456  → Thư ký (kiểm tra & duyệt đề nghị)
--   muahang    / 123456  → Mua hàng
--   tranbinhks / 123456  → Kỹ sư (xem DA002)

-- ============================================================
-- 11. NHÀ CUNG CẤP (thêm mới)
-- ============================================================
CREATE TABLE IF NOT EXISTS `NhaCungCap` (
    `MaNhaCungCap`  VARCHAR(20)  NOT NULL PRIMARY KEY,
    `TenNhaCungCap` VARCHAR(200) NOT NULL,
    `LoaiNCC`       VARCHAR(50)  NULL,
    `NguoiLienHe`   VARCHAR(100) NULL,
    `DienThoai`     VARCHAR(20)  NULL,
    `Email`         VARCHAR(100) NULL,
    `DiaChi`        VARCHAR(300) NULL,
    `MaSoThue`      VARCHAR(20)  NULL,
    `GhiChu`        TEXT         NULL,
    `TrangThai`     VARCHAR(30)  NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `NhaCungCap` (MaNhaCungCap, TenNhaCungCap, NguoiLienHe, DienThoai, Email) VALUES
('NCC001', 'Jinko Solar Vietnam',    'Nguyễn Văn A',   '028 3812 1234', 'sales@jinkosolar.vn'),
('NCC002', 'SMA Vietnam',            'Trần Thị B',     '028 3812 5678', 'contact@sma.vn'),
('NCC003', 'Hòa Phát Steel',         'Lê Văn C',       '024 3562 7890', 'steel@hoaphat.com.vn'),
('NCC004', 'CADIVI Cable',           'Phạm Thị D',     '028 3811 2345', 'info@cadivi.vn');

-- ============================================================
-- 12. ĐƠN HÀNG (thêm mới)  
-- ============================================================
CREATE TABLE IF NOT EXISTS `DonHang` (
    `MaDonHang`     VARCHAR(20)   NOT NULL PRIMARY KEY,
    `TenDonHang`    VARCHAR(200)  NOT NULL,
    `MaDeNghi`      VARCHAR(20)   NULL,
    `MaNhaCungCap`  VARCHAR(20)   NULL,
    `MaNhanVien`    VARCHAR(20)   NULL,
    `TongGiaTri`    DECIMAL(18,2) NULL,
    `NgayDatHang`   DATE          NULL,
    `NgayGiaoHang`  DATE          NULL,
    `TrangThai`     ENUM('Mới','Đã đặt','Đang giao','Đã nhận','Hủy') NOT NULL DEFAULT 'Mới',
    `GhiChu`        TEXT          NULL,
    `NgayTao`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_dh_denghi`    FOREIGN KEY (`MaDeNghi`)    REFERENCES `DeNghi`(`MaDeNghi`)       ON DELETE SET NULL,
    CONSTRAINT `fk_dh_ncc`       FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap`(`MaNhaCungCap`) ON DELETE SET NULL,
    CONSTRAINT `fk_dh_nhanvien`  FOREIGN KEY (`MaNhanVien`)  REFERENCES `NhanVien`(`MaNhanVien`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

