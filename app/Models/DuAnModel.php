<?php
/**
 * DuAnModel - Model quản lý Dự Án
 */
class DuAnModel extends Model {

    public function getList(array $filters = []): array {
        $where  = 'WHERE 1=1';
        $params = [];

        if (!empty($filters['search'])) {
            $where .= " AND (da.TenDuAn LIKE ? OR da.MaDuAn LIKE ? OR cdt.TenChuDauTu LIKE ?)";
            $s = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$s, $s, $s]);
        }
        if (!empty($filters['status'])) {
            $where .= ' AND da.TrangThai = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['time_range'])) {
            switch ($filters['time_range']) {
                case 'this_month':
                    $where .= ' AND YEAR(da.NgayTao) = YEAR(CURDATE()) AND MONTH(da.NgayTao) = MONTH(CURDATE())';
                    break;
                case 'last_month':
                    $where .= ' AND da.NgayTao >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, \'%Y-%m-01\') AND da.NgayTao < DATE_FORMAT(CURDATE(), \'%Y-%m-01\')';
                    break;
                case 'this_quarter':
                    $where .= ' AND YEAR(da.NgayTao) = YEAR(CURDATE()) AND QUARTER(da.NgayTao) = QUARTER(CURDATE())';
                    break;
                case 'this_year':
                    $where .= ' AND YEAR(da.NgayTao) = YEAR(CURDATE())';
                    break;
                case 'custom':
                    if (!empty($filters['tu_ngay'])) {
                        $where .= ' AND da.NgayTao >= ?';
                        $params[] = $filters['tu_ngay'] . ' 00:00:00';
                    }
                    if (!empty($filters['den_ngay'])) {
                        $where .= ' AND da.NgayTao <= ?';
                        $params[] = $filters['den_ngay'] . ' 23:59:59';
                    }
                    break;
            }
        }
        if (!empty($filters['cdt'])) {
            $where .= ' AND da.MaChuDauTu = ?';
            $params[] = $filters['cdt'];
        }


        return $this->db->fetchAll("
            SELECT da.*, cdt.TenChuDauTu,
                   nv.TenNhanVien as TenNVTao,
                   nvpt.TenNhanVien as TenNVPhuTrach,
                   (SELECT COUNT(*) FROM DeNghi WHERE MaDuAn = da.MaDuAn) as SoDeNghi
            FROM DuAn da
            LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
            LEFT JOIN NhanVien nv ON da.MaNhanVienTao = nv.MaNhanVien
            LEFT JOIN NhanVien_DuAn nda ON nda.MaDuAn = da.MaDuAn AND nda.VaiTro = 'Phụ Trách'
            LEFT JOIN NhanVien nvpt ON nda.MaNhanVien = nvpt.MaNhanVien
            $where
            ORDER BY da.NgayTao DESC
        ", $params);
    }

    public function findById(string $id): array|false {
        return $this->db->fetchOne("
            SELECT da.*, cdt.TenChuDauTu,
                   nv.TenNhanVien as TenNVTao,
                   nvpt.MaNhanVien as MaNVPhuTrach,
                   nvpt.TenNhanVien as TenNVPhuTrach,
                   pb.TenPhongBan as PhongBanPhuTrach
            FROM DuAn da
            LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
            LEFT JOIN NhanVien nv ON da.MaNhanVienTao = nv.MaNhanVien
            LEFT JOIN NhanVien_DuAn nda ON nda.MaDuAn = da.MaDuAn AND nda.VaiTro = 'Phụ Trách'
            LEFT JOIN NhanVien nvpt ON nda.MaNhanVien = nvpt.MaNhanVien
            LEFT JOIN PhongBan pb ON nvpt.MaPhongBan = pb.MaPhongBan
            WHERE da.MaDuAn = ?
        ", [$id]);
    }

    public function create(array $data): string {
        $maDuAn = $this->generateCode();
        $this->db->execute("
            INSERT INTO DuAn (MaDuAn, TenDuAn, LoaiDuAn, QuyMo, DiaDiem, NgayBatDau, NgayBanGiao, TrangThai, MoTa, SoTienDauTu, NgayDauTu, MaChuDauTu, MaNhanVienTao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $maDuAn,
            $data['TenDuAn'],
            $data['LoaiDuAn'] ?? null,
            $data['QuyMo'] ?? null,
            $data['DiaDiem'] ?? null,
            $data['NgayBatDau'] ?: null,
            $data['NgayBanGiao'] ?: null,
            $data['TrangThai'] ?? 'Mới tạo',
            $data['MoTa'] ?? null,
            $data['SoTienDauTu'] ?: null,
            $data['NgayDauTu'] ?: null,
            $data['MaChuDauTu'] ?: null,
            $data['MaNhanVienTao'],
        ]);
        return $maDuAn;
    }

    public function update(string $id, array $data): void {
        $this->db->execute("
            UPDATE DuAn SET TenDuAn=?, LoaiDuAn=?, QuyMo=?, DiaDiem=?, NgayBatDau=?, NgayBanGiao=?, TrangThai=?, MoTa=?, SoTienDauTu=?, NgayDauTu=?, MaChuDauTu=?
            WHERE MaDuAn=?
        ", [
            $data['TenDuAn'],
            $data['LoaiDuAn'] ?? null,
            $data['QuyMo'] ?? null,
            $data['DiaDiem'] ?? null,
            $data['NgayBatDau'] ?: null,
            $data['NgayBanGiao'] ?: null,
            $data['TrangThai'],
            $data['MoTa'] ?? null,
            $data['SoTienDauTu'] ?: null,
            $data['NgayDauTu'] ?: null,
            $data['MaChuDauTu'] ?: null,
            $id,
        ]);
    }

    /**
     * Kiểm tra điều kiện xóa và xóa dự án
     * Yêu cầu 1 & 2: Logic xóa với popup chuyên nghiệp, không dùng confirm() mặc định
     */
    public function delete(string $id): array {
        $da = $this->findById($id);
        if (!$da) {
            return ['success' => false, 'code' => 'not_found', 'message' => 'Không tìm thấy dự án!'];
        }

        // Kiểm tra trạng thái và số đề nghị
        $soDeNghi = (int)($this->db->fetchOne(
            "SELECT COUNT(*) as c FROM DeNghi WHERE MaDuAn = ?", [$id]
        )['c'] ?? 0);

        if ($da['TrangThai'] !== 'Mới tạo' || $soDeNghi > 0) {
            return [
                'success'   => false,
                'code'      => 'block_delete',
                'message'   => 'Không thể xóa dự án <strong>"' . h($da['TenDuAn']) . '"</strong>.',
                'detail'    => 'Chỉ có thể xóa dự án khi trạng thái là <strong>Mới tạo</strong> và <strong>không có đề nghị nào</strong> được tạo cho dự án này.',
                'canDelete' => false,
            ];
        }

        // Xóa các bảng liên quan
        $this->db->execute("DELETE FROM NhanVien_DuAn WHERE MaDuAn=?", [$id]);
        $this->db->execute("DELETE FROM TaiLieu WHERE LoaiLienKet='duan' AND MaLienKet=?", [$id]);
        $this->db->execute("DELETE FROM DuAn WHERE MaDuAn=?", [$id]);

        return ['success' => true, 'message' => 'Đã xóa dự án "' . $da['TenDuAn'] . '" thành công!'];
    }

    public function setPhuTrach(string $maDuAn, string $maNhanVien): void {
        $this->db->execute("DELETE FROM NhanVien_DuAn WHERE MaDuAn=? AND VaiTro='Phụ Trách'", [$maDuAn]);
        if ($maNhanVien) {
            $this->db->execute(
                "INSERT INTO NhanVien_DuAn (MaNhanVien,MaDuAn,NgayThamGia,VaiTro) VALUES(?,?,CURDATE(),'Phụ Trách')",
                [$maNhanVien, $maDuAn]
            );
        }
    }

    public function hasDeNghi(string $maDuAn): bool {
        $r = $this->db->fetchOne("SELECT COUNT(*) as c FROM DeNghi WHERE MaDuAn=?", [$maDuAn]);
        return (int)($r['c'] ?? 0) > 0;
    }

    private function generateCode(): string {
        $last = $this->db->fetchOne("SELECT MaDuAn FROM DuAn ORDER BY MaDuAn DESC LIMIT 1");
        if ($last) {
            preg_match('/(\d+)$/', $last['MaDuAn'], $m);
            $num = isset($m[1]) ? (int)$m[1] + 1 : 1;
        } else {
            $num = 1;
        }
        return 'DA' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
}
