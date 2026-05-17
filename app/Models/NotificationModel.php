<?php
/**
 * NotificationModel - Quản lý thông báo hệ thống
 * Giải quyết yêu cầu số 3
 */
class NotificationModel extends Model {

    /**
     * Tạo thông báo mới
     */
    public function create(array $data): bool {
        $this->db->execute(
            "INSERT INTO ThongBao (TieuDe, NoiDung, LoaiThongBao, MaNhanVienNhan, MaNhanVienGui, MaLienKet, LoaiLienKet)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $data['tieu_de'],
                $data['noi_dung'],
                $data['loai'] ?? 'he_thong',
                $data['nguoi_nhan'],
                $data['nguoi_gui'] ?? null,
                $data['ma_lien_ket'] ?? null,
                $data['loai_lien_ket'] ?? null,
            ]
        );
        return true;
    }

    /**
     * Lấy thông báo chưa đọc của user
     */
    public function getUnread(string $maNhanVien): array {
        return $this->db->fetchAll(
            "SELECT tb.*, nv.TenNhanVien as TenNguoiGui
             FROM ThongBao tb
             LEFT JOIN NhanVien nv ON tb.MaNhanVienGui = nv.MaNhanVien
             WHERE tb.MaNhanVienNhan = ? AND tb.DaDoc = 0
             ORDER BY tb.NgayTao DESC
             LIMIT 20",
            [$maNhanVien]
        );
    }

    /**
     * Đếm số thông báo chưa đọc
     */
    public function countUnread(string $maNhanVien): int {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) as c FROM ThongBao WHERE MaNhanVienNhan = ? AND DaDoc = 0",
            [$maNhanVien]
        );
        return (int)($row['c'] ?? 0);
    }

    /**
     * Lấy tất cả thông báo (phân trang)
     */
    public function getAll(string $maNhanVien, int $limit = 30): array {
        return $this->db->fetchAll(
            "SELECT tb.*, nv.TenNhanVien as TenNguoiGui
             FROM ThongBao tb
             LEFT JOIN NhanVien nv ON tb.MaNhanVienGui = nv.MaNhanVien
             WHERE tb.MaNhanVienNhan = ?
             ORDER BY tb.NgayTao DESC
             LIMIT ?",
            [$maNhanVien, $limit]
        );
    }

    /**
     * Đánh dấu đã đọc
     */
    public function markRead(int $id, string $maNhanVien): void {
        $this->db->execute(
            "UPDATE ThongBao SET DaDoc = 1 WHERE ID = ? AND MaNhanVienNhan = ?",
            [$id, $maNhanVien]
        );
    }

    /**
     * Đánh dấu tất cả đã đọc
     */
    public function markAllRead(string $maNhanVien): void {
        $this->db->execute(
            "UPDATE ThongBao SET DaDoc = 1 WHERE MaNhanVienNhan = ?",
            [$maNhanVien]
        );
    }

    // =========================================================
    // CÁC HÀM GỬI THÔNG BÁO THEO TỪNG SỰ KIỆN (Yêu cầu 3)
    // =========================================================

    /**
     * Khi tạo dự án: gửi thông báo cho NV phụ trách
     */
    public function notifyDuAnCreated(string $maDuAn, string $tenDuAn, string $maNVTao, string $tenNVTao, string $maNVPhuTrach): void {
        if ($maNVPhuTrach === $maNVTao) return; // không gửi cho chính mình
        $this->create([
            'tieu_de'      => "📋 Bạn được phân công phụ trách dự án mới",
            'noi_dung'     => "Dự án <strong>{$tenDuAn}</strong> ({$maDuAn}) vừa được tạo bởi <strong>{$tenNVTao}</strong>. Bạn được chỉ định là nhân viên phụ trách.",
            'loai'         => 'du_an',
            'nguoi_nhan'   => $maNVPhuTrach,
            'nguoi_gui'    => $maNVTao,
            'ma_lien_ket'  => $maDuAn,
            'loai_lien_ket'=> 'du_an',
        ]);
    }

    /**
     * Khi kỹ sư thêm đề nghị vào dự án: gửi thông báo cho người tạo dự án
     */
    public function notifyDeNghiCreated(string $maDeNghi, string $tenDeNghi, string $maDuAn, string $tenDuAn, string $maNVKySu, string $tenNVKySu, string $maNVTaoDuAn): void {
        if ($maNVKySu === $maNVTaoDuAn) return;
        $this->create([
            'tieu_de'      => "🆕 Đề nghị mua hàng mới trong dự án của bạn",
            'noi_dung'     => "<strong>{$tenNVKySu}</strong> vừa tạo đề nghị <strong>{$tenDeNghi}</strong> cho dự án <strong>{$tenDuAn}</strong>.",
            'loai'         => 'de_nghi',
            'nguoi_nhan'   => $maNVTaoDuAn,
            'nguoi_gui'    => $maNVKySu,
            'ma_lien_ket'  => $maDeNghi,
            'loai_lien_ket'=> 'de_nghi',
        ]);
    }

    /**
     * Khi đề nghị thay đổi trạng thái: thông báo cho người tạo đề nghị và người tạo dự án
     */
    public function notifyDeNghiStatusChanged(string $maDeNghi, string $tenDeNghi, string $trangThaiMoi, string $maNVThayDoi, string $tenNVThayDoi, string $maNVDeNghi, ?string $maNVTaoDuAn): void {
        $msg = "<strong>{$tenNVThayDoi}</strong> đã cập nhật trạng thái đề nghị <strong>{$tenDeNghi}</strong> thành <strong>{$trangThaiMoi}</strong>.";
        // Gửi cho người tạo đề nghị
        if ($maNVThayDoi !== $maNVDeNghi) {
            $this->create([
                'tieu_de'      => "🔄 Đề nghị của bạn đã được cập nhật: {$trangThaiMoi}",
                'noi_dung'     => $msg,
                'loai'         => 'de_nghi',
                'nguoi_nhan'   => $maNVDeNghi,
                'nguoi_gui'    => $maNVThayDoi,
                'ma_lien_ket'  => $maDeNghi,
                'loai_lien_ket'=> 'de_nghi',
            ]);
        }
        // Gửi cho người tạo dự án (nếu khác)
        if ($maNVTaoDuAn && $maNVTaoDuAn !== $maNVThayDoi && $maNVTaoDuAn !== $maNVDeNghi) {
            $this->create([
                'tieu_de'      => "🔄 Cập nhật đề nghị trong dự án của bạn",
                'noi_dung'     => $msg,
                'loai'         => 'de_nghi',
                'nguoi_nhan'   => $maNVTaoDuAn,
                'nguoi_gui'    => $maNVThayDoi,
                'ma_lien_ket'  => $maDeNghi,
                'loai_lien_ket'=> 'de_nghi',
            ]);
        }
    }

    /**
     * Khi đề nghị được chỉnh sửa
     */
    public function notifyDeNghiUpdated(string $maDeNghi, string $tenDeNghi, string $maNVSua, string $tenNVSua, string $maNVDeNghi, ?string $maNVTaoDuAn): void {
        $msg = "<strong>{$tenNVSua}</strong> vừa chỉnh sửa đề nghị <strong>{$tenDeNghi}</strong>.";
        if ($maNVSua !== $maNVDeNghi) {
            $this->create([
                'tieu_de'      => "✏️ Đề nghị của bạn vừa được chỉnh sửa",
                'noi_dung'     => $msg,
                'loai'         => 'de_nghi',
                'nguoi_nhan'   => $maNVDeNghi,
                'nguoi_gui'    => $maNVSua,
                'ma_lien_ket'  => $maDeNghi,
                'loai_lien_ket'=> 'de_nghi',
            ]);
        }
        if ($maNVTaoDuAn && $maNVTaoDuAn !== $maNVSua && $maNVTaoDuAn !== $maNVDeNghi) {
            $this->create([
                'tieu_de'      => "✏️ Đề nghị trong dự án của bạn vừa được chỉnh sửa",
                'noi_dung'     => $msg,
                'loai'         => 'de_nghi',
                'nguoi_nhan'   => $maNVTaoDuAn,
                'nguoi_gui'    => $maNVSua,
                'ma_lien_ket'  => $maDeNghi,
                'loai_lien_ket'=> 'de_nghi',
            ]);
        }
    }
}
