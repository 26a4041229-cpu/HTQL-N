<?php
/**
 * NhanVienModel
 */
class NhanVienModel extends Model {

    public function getAll(bool $activeOnly = true): array {
        $where = $activeOnly ? 'WHERE nv.TrangThai = 1' : '';
        return $this->db->fetchAll("
            SELECT nv.*, pb.TenPhongBan
            FROM NhanVien nv
            LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
            $where
            ORDER BY nv.TenNhanVien
        ");
    }

    public function findById(string $id): array|false {
        return $this->db->fetchOne("
            SELECT nv.*, pb.TenPhongBan
            FROM NhanVien nv
            LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
            WHERE nv.MaNhanVien = ?
        ", [$id]);
    }

    public function findByLogin(string $tenDangNhap, string $matKhau): array|false {
        // Cho phép đăng nhập bằng MaNhanVien hoặc TenDangNhap cũ
        return $this->db->fetchOne(
            "SELECT nv.*, pb.TenPhongBan FROM NhanVien nv
             LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
             WHERE (nv.MaNhanVien = ? OR nv.TenDangNhap = ?) AND nv.MatKhau = MD5(?) AND nv.TrangThai = 1",
            [$tenDangNhap, $tenDangNhap, $matKhau]
        );
    }

    /** Search nhân viên cho dropdown (Yêu cầu 7) */
    public function search(string $keyword): array {
        $k = '%' . $keyword . '%';
        return $this->db->fetchAll("
            SELECT nv.MaNhanVien, nv.TenNhanVien, nv.ChucVu, pb.TenPhongBan
            FROM NhanVien nv
            LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
            WHERE nv.TrangThai = 1
              AND (nv.TenNhanVien LIKE ? OR nv.MaNhanVien LIKE ? OR pb.TenPhongBan LIKE ?)
            ORDER BY nv.TenNhanVien
            LIMIT 20
        ", [$k, $k, $k]);
    }
}
