<?php
/**
 * DeNghiModel - Model quản lý Đề Nghị Mua Hàng
 */
class DeNghiModel extends Model {

    public function getList(array $filters = [], ?string $maNVKySu = null): array {
        $where  = 'WHERE 1=1';
        $params = [];

        // Kỹ sư chỉ thấy đề nghị của mình
        if ($maNVKySu) {
            $where .= ' AND dn.MaNhanVien = ?';
            $params[] = $maNVKySu;
        }
        if (!empty($filters['search'])) {
            $where .= ' AND (dn.TenDeNghi LIKE ? OR dn.MaDeNghi LIKE ? OR dn.SoDeNghi LIKE ?)';
            $s = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$s, $s, $s]);
        }
        if (!empty($filters['status'])) {
            $where .= ' AND dn.TrangThai = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['du_an'])) {
            $where .= ' AND dn.MaDuAn = ?';
            $params[] = $filters['du_an'];
        }
        if (!empty($filters['tu_ngay'])) {
            $where .= ' AND dn.NgayTao >= ?';
            $params[] = $filters['tu_ngay'] . ' 00:00:00';
        }
        if (!empty($filters['den_ngay'])) {
            $where .= ' AND dn.NgayTao <= ?';
            $params[] = $filters['den_ngay'] . ' 23:59:59';
        }

        return $this->db->fetchAll("
            SELECT dn.*,
                   nv.TenNhanVien as TenKySu,
                   da.TenDuAn,
                   da.MaNhanVienTao as MaNVTaoDuAn,
                   (SELECT COUNT(*) FROM DeNghi_VatTu WHERE MaDeNghi = dn.MaDeNghi) as SoVatTu
            FROM DeNghi dn
            LEFT JOIN NhanVien nv ON dn.MaNhanVien = nv.MaNhanVien
            LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
            $where
            ORDER BY dn.NgayTao DESC
        ", $params);
    }

    public function findById(string $id): array|false {
        return $this->db->fetchOne("
            SELECT dn.*,
                   nv.TenNhanVien as TenKySu,
                   nv2.TenNhanVien as TenNVPhuTrach,
                   da.TenDuAn, da.MaNhanVienTao as MaNVTaoDuAn,
                   da.DiaDiem
            FROM DeNghi dn
            LEFT JOIN NhanVien nv  ON dn.MaNhanVien    = nv.MaNhanVien
            LEFT JOIN NhanVien nv2 ON dn.MaNVPhuTrach  = nv2.MaNhanVien
            LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
            WHERE dn.MaDeNghi = ?
        ", [$id]);
    }

    public function getVatTu(string $maDeNghi): array {
        return $this->db->fetchAll("
            SELECT dvt.*, vt.TenVatTu
            FROM DeNghi_VatTu dvt
            LEFT JOIN VatTu vt ON dvt.MaVatTu = vt.MaVatTu
            WHERE dvt.MaDeNghi = ?
            ORDER BY dvt.ID
        ", [$maDeNghi]);
    }

    public function getTaiLieu(string $maDeNghi): array {
        return $this->db->fetchAll(
            "SELECT * FROM TaiLieu WHERE LoaiLienKet='de_nghi' AND MaLienKet=? ORDER BY NgayUpload DESC",
            [$maDeNghi]
        );
    }

    public function taiLieuExists(string $maDeNghi, string $tenFile, string $loaiLienKet = 'de_nghi'): bool {
        return (bool) $this->db->fetchOne(
            "SELECT MaTaiLieu FROM TaiLieu WHERE LoaiLienKet=? AND MaLienKet=? AND TenFile=? LIMIT 1",
            [$loaiLienKet, $maDeNghi, $tenFile]
        );
    }

    public function create(array $data): string {
        $maDeNghi = $this->generateCode();
        $soDeNghi = $this->generateSoDeNghi();

        $this->db->execute("
            INSERT INTO DeNghi (MaDeNghi, TenDeNghi, SoDeNghi, MaDuAn, MaNhanVien, MaNVPhuTrach, NgayCan, LoaiDeNghi, MoTa, GhiChu, TrangThai)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Mới tạo')
        ", [
            $maDeNghi,
            $data['TenDeNghi'],
            $soDeNghi,
            $data['MaDuAn'],
            $data['MaNhanVien'],
            $data['MaNVPhuTrach'] ?: null,
            $data['NgayCan'] ?: null,
            $data['LoaiDeNghi'] ?? null,
            $data['MoTa'] ?? null,
            $data['GhiChu'] ?? null,
        ]);
        return $maDeNghi;
    }

    public function update(string $id, array $data): void {
        $this->db->execute("
            UPDATE DeNghi
            SET TenDeNghi=?, MaDuAn=?, MaNhanVien=?, MaNVPhuTrach=?, NgayCan=?, LoaiDeNghi=?, MoTa=?, GhiChu=?, TrangThai='Mới tạo'
            WHERE MaDeNghi=?
        ", [
            $data['TenDeNghi'],
            $data['MaDuAn'],
            $data['MaNhanVien'],
            $data['MaNVPhuTrach'] ?: null,
            $data['NgayCan'] ?: null,
            $data['LoaiDeNghi'] ?? null,
            $data['MoTa'] ?? null,
            $data['GhiChu'] ?? null,
            $id,
        ]);
    }

    public function updateStatus(string $id, string $trangThai, ?string $ghiChu = null): void {
        $this->db->execute(
            "UPDATE DeNghi SET TrangThai=?, GhiChu=COALESCE(?, GhiChu) WHERE MaDeNghi=?",
            [$trangThai, $ghiChu, $id]
        );
    }

    public function saveVatTu(string $maDeNghi, array $vatTuList): void {
        $this->db->execute("DELETE FROM DeNghi_VatTu WHERE MaDeNghi=?", [$maDeNghi]);
        foreach ($vatTuList as $vt) {
            if (empty($vt['MaVatTu'])) continue;
            $this->db->execute("
                INSERT INTO DeNghi_VatTu (MaDeNghi, MaVatTu, SoLuong, DonViTinh, ThongSoKyThuat, XuatXu, Hang, GhiChu, NgayCan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $maDeNghi,
                $vt['MaVatTu'],
                (int)($vt['SoLuong'] ?? 1),
                $vt['DonViTinh'] ?? null,
                $vt['ThongSoKyThuat'] ?? null,
                $vt['XuatXu'] ?? null,
                $vt['Hang'] ?? null,
                $vt['GhiChu'] ?? null,
                $vt['NgayCan'] ?: null,
            ]);
        }
    }

    /**
     * Upload file tài liệu đính kèm (Yêu cầu 8)
     */
    public function saveTaiLieu(string $maDeNghi, array $files, string $maNhanVien): array {
        $uploaded = [];
        $allowedExt = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','zip'];

        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) continue;
            if ($files['size'][$i] > 10 * 1024 * 1024) continue; // max 10MB

            $newName = 'de_nghi_' . $maDeNghi . '_' . time() . '_' . $i . '.' . $ext;
            $dest    = UPLOAD_PATH . $newName;

            if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                $this->db->execute("
                    INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
                    VALUES ('Đề Nghị', ?, ?, 'de_nghi', ?, ?)
                ", [$name, 'uploads/' . $newName, $maDeNghi, $maNhanVien]);
                $uploaded[] = $name;
            }
        }
        return $uploaded;
    }

    public function delete(string $id): void {
        $taiLieu = $this->getTaiLieu($id);
        foreach ($taiLieu as $tl) {
            $this->deleteTaiLieu($tl['MaTaiLieu'], $id);
        }
        $this->db->execute("DELETE FROM DeNghi_VatTu WHERE MaDeNghi=?", [$id]);
        $this->db->execute("DELETE FROM DeNghi WHERE MaDeNghi=?", [$id]);
    }

    public function deleteTaiLieu(int $fileId, string $maDeNghi): bool {
        $f = $this->db->fetchOne("SELECT * FROM TaiLieu WHERE MaTaiLieu=? AND MaLienKet=?", [$fileId, $maDeNghi]);
        if (!$f) return false;
        $fullPath = ROOT_PATH . '/' . $f['DuongDanFile'];
        if (file_exists($fullPath)) @unlink($fullPath);
        $this->db->execute("DELETE FROM TaiLieu WHERE MaTaiLieu=?", [$fileId]);
        return true;
    }

    private function generateCode(): string {
        $last = $this->db->fetchOne("SELECT MaDeNghi FROM DeNghi ORDER BY MaDeNghi DESC LIMIT 1");
        if ($last) {
            preg_match('/(\d+)$/', $last['MaDeNghi'], $m);
            $num = isset($m[1]) ? (int)$m[1] + 1 : 1;
        } else {
            $num = 1;
        }
        return 'DN' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    private function generateSoDeNghi(): string {
        $year = date('Y');
        $last = $this->db->fetchOne(
            "SELECT SoDeNghi FROM DeNghi WHERE SoDeNghi LIKE ? ORDER BY SoDeNghi DESC LIMIT 1",
            ["DN-{$year}-%"]
        );
        if ($last) {
            preg_match('/(\d+)$/', $last['SoDeNghi'], $m);
            $num = isset($m[1]) ? (int)$m[1] + 1 : 1;
        } else {
            $num = 1;
        }
        return "DN-{$year}-" . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
}
