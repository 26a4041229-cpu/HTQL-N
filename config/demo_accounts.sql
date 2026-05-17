-- ============================================================
-- Thêm tài khoản demo (chạy sau migration.sql)
-- Mật khẩu mặc định: 123456 (MD5)
-- ============================================================

-- Thêm cột VaiTro, TenDangNhap, MatKhau, TrangThai nếu chưa có
ALTER TABLE `NhanVien`
    ADD COLUMN IF NOT EXISTS `TenDangNhap` VARCHAR(50)  NULL,
    ADD COLUMN IF NOT EXISTS `MatKhau`     VARCHAR(100) NULL COMMENT 'MD5',
    ADD COLUMN IF NOT EXISTS `VaiTro`      ENUM('admin','kinh_doanh','ky_su','thu_ky','mua_hang') DEFAULT 'ky_su',
    ADD COLUMN IF NOT EXISTS `TrangThai`   TINYINT(1)   NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `ChucVu`      VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS `MaPhongBan`  VARCHAR(20)  NULL;

-- Thêm bảng PhongBan nếu chưa có
CREATE TABLE IF NOT EXISTS `PhongBan` (
    `MaPhongBan`  VARCHAR(20)  PRIMARY KEY,
    `TenPhongBan` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `PhongBan` VALUES
('PB001','Kinh Doanh'),
('PB002','Kỹ Thuật'),
('PB003','Hành Chính'),
('PB004','Mua Hàng');

-- Tài khoản demo (mật khẩu: 123456 → MD5 = e10adc3949ba59abbe56e057f20f883e)
-- Đăng nhập bằng MaNhanVien (VD: NV001, NV002...) hoặc TenDangNhap cũ
INSERT INTO `NhanVien` (MaNhanVien, TenNhanVien, TenDangNhap, MatKhau, VaiTro, ChucVu, MaPhongBan, TrangThai) VALUES
('NV001', 'Nguyễn Văn Admin',   'admin',      MD5('123456'), 'admin',      'Quản Trị Viên',       'PB001', 1),
('NV002', 'Trần Thị Kinh Doanh','kinhdoanh',  MD5('123456'), 'kinh_doanh','Nhân Viên Kinh Doanh','PB001', 1),
('NV003', 'Lê Văn Kỹ Sư',       'kysu',       MD5('123456'), 'ky_su',     'Kỹ Sư',               'PB002', 1),
('NV004', 'Phạm Thị Thư Ký',    'thucky',     MD5('123456'), 'thu_ky',    'Thư Ký',              'PB003', 1),
('NV005', 'Hoàng Văn Mua Hàng', 'muahang',    MD5('123456'), 'mua_hang',  'Nhân Viên Mua Hàng',  'PB004', 1),
-- Thêm Trần Thị Bình (xuất hiện trong demo data)
('NV006', 'Trần Thị Bình',      'tranbinhks', MD5('123456'), 'ky_su',     'Kỹ Sư',               'PB002', 1)
ON DUPLICATE KEY UPDATE TenDangNhap=VALUES(TenDangNhap), MatKhau=VALUES(MatKhau), VaiTro=VALUES(VaiTro);
