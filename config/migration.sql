-- ============================================================
-- Sumitech PRM - Database Migration (thêm vào schema hiện có)
-- ============================================================

-- Bảng Thông Báo (Yêu cầu 3)
CREATE TABLE IF NOT EXISTS `ThongBao` (
    `ID`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `TieuDe`           VARCHAR(255)  NOT NULL,
    `NoiDung`          TEXT          NOT NULL,
    `LoaiThongBao`     ENUM('du_an','de_nghi','don_hang','he_thong') DEFAULT 'he_thong',
    `MaNhanVienNhan`   VARCHAR(20)   NOT NULL,
    `MaNhanVienGui`    VARCHAR(20)   NULL,
    `MaLienKet`        VARCHAR(50)   NULL COMMENT 'MaDuAn hoặc MaDeNghi liên quan',
    `LoaiLienKet`      ENUM('du_an','de_nghi','don_hang') NULL,
    `DaDoc`            TINYINT(1)    NOT NULL DEFAULT 0,
    `NgayTao`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_nguoi_nhan` (`MaNhanVienNhan`),
    INDEX `idx_da_doc`     (`DaDoc`),
    INDEX `idx_ngay_tao`   (`NgayTao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Tài Liệu / File đính kèm (Yêu cầu 8)
CREATE TABLE IF NOT EXISTS `TaiLieu` (
    `MaTaiLieu`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `LoaiTaiLieu`  VARCHAR(50)  NULL COMMENT 'Dự Án / Đề Nghị / Đơn Hàng',
    `TenFile`      VARCHAR(255) NOT NULL,
    `DuongDanFile` VARCHAR(500) NOT NULL,
    `LoaiLienKet`  VARCHAR(30)  NULL COMMENT 'duan / de_nghi / don_hang',
    `MaLienKet`    VARCHAR(50)  NULL,
    `MaNhanVien`   VARCHAR(20)  NULL,
    `NgayUpload`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lien_ket` (`LoaiLienKet`, `MaLienKet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm cột SoDeNghi vào DeNghi nếu chưa có
ALTER TABLE `DeNghi`
    ADD COLUMN IF NOT EXISTS `SoDeNghi` VARCHAR(30) NULL AFTER `MaDeNghi`,
    ADD COLUMN IF NOT EXISTS `LoaiDeNghi` VARCHAR(50) NULL AFTER `MaNhanVien`,
    ADD COLUMN IF NOT EXISTS `MoTa` TEXT NULL;

-- Bảng liên kết NhanVien - DuAn (nếu chưa có)
CREATE TABLE IF NOT EXISTS `NhanVien_DuAn` (
    `ID`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `MaNhanVien`   VARCHAR(20) NOT NULL,
    `MaDuAn`       VARCHAR(20) NOT NULL,
    `VaiTro`       VARCHAR(50) NULL DEFAULT 'Phụ Trách',
    `NgayThamGia`  DATE        NULL,
    UNIQUE KEY `uq_nv_da` (`MaNhanVien`, `MaDuAn`),
    INDEX `idx_da`  (`MaDuAn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm cột MaNhanVienTao vào DuAn nếu chưa có
ALTER TABLE `DuAn`
    ADD COLUMN IF NOT EXISTS `MaNhanVienTao` VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS `NgayTao`       DATETIME    NULL DEFAULT CURRENT_TIMESTAMP;

-- Thêm cột LoaiNCC và TrangThai vào NhaCungCap (nếu chưa có)
ALTER TABLE `NhaCungCap`
    ADD COLUMN IF NOT EXISTS `LoaiNCC`   VARCHAR(50)  NULL AFTER `TenNhaCungCap`,
    ADD COLUMN IF NOT EXISTS `TrangThai` VARCHAR(30)  NOT NULL DEFAULT 'Hoạt động' AFTER `GhiChu`;

-- Thêm cột MaNVPhuTrach vào DeNghi (Nhân viên phụ trách do kỹ sư chọn)
ALTER TABLE `DeNghi`
    ADD COLUMN IF NOT EXISTS `MaNVPhuTrach` VARCHAR(20) NULL AFTER `MaNhanVien`;

