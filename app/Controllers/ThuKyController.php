<?php
/**
 * ThuKyController - Quản lý các trang Thư Ký
 * Yêu cầu 5: Danh sách đề nghị + Xuất Excel
 * Yêu cầu 9: Trang Kiểm Tra & Phê Duyệt
 */
class ThuKyController extends Controller {

    private DeNghiModel $deNghiModel;
    private NotificationModel $notifModel;

    public function __construct() {
        $this->deNghiModel = new DeNghiModel();
        $this->notifModel  = new NotificationModel();
    }

    /** GET /pages/danh_sach_de_nghi_tk.php */
    public function danhSachDeNghi(): void {
        $this->requireRole(['admin','thu_ky']);

        $filters = [
            'search'    => trim($_GET['search']    ?? ''),
            'status'    => $_GET['filter_status']  ?? '',
            'du_an'     => $_GET['du_an']          ?? '',
            'ky_su'     => $_GET['ky_su']          ?? '',
            'from_date' => $_GET['from_date']      ?? '',
            'to_date'   => $_GET['to_date']        ?? '',
        ];

        $list     = $this->getListWithExtras($filters);
        $duanList = Database::getInstance()->fetchAll("SELECT MaDuAn, TenDuAn FROM DuAn ORDER BY TenDuAn");
        $kysuList = Database::getInstance()->fetchAll(
            "SELECT MaNhanVien, TenNhanVien FROM NhanVien WHERE VaiTro IN ('ky_su','admin') AND TrangThai=1 ORDER BY TenNhanVien"
        );
        $user     = Auth::user();
        $flash    = Session::getFlash();

        // Yêu cầu 5: Xuất Excel
        if (!empty($_GET['export']) && $_GET['export'] === 'excel') {
            $this->exportExcel($list, $filters);
            return;
        }

        $this->view('thu_ky/danh_sach_de_nghi', compact('list','filters','duanList','kysuList','user','flash'));
    }

    /** GET /pages/thu_ky_duyet.php - Yêu cầu 9 */
    public function kiemTraDuyet(): void {
        $this->requireRole(['admin','thu_ky']);

        $activeFilter = $_GET['filter_status'] ?? 'Chờ kiểm tra';
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $activeFilter,
            'du_an'  => $_GET['du_an'] ?? '',
        ];

        $list     = $this->getListWithExtras($filters);
        $duanList = Database::getInstance()->fetchAll("SELECT MaDuAn, TenDuAn FROM DuAn ORDER BY TenDuAn");
        $user     = Auth::user();
        $flash    = Session::getFlash();

        // Thống kê theo trạng thái
        $allList = $this->getListWithExtras([]);
        $stats = [
            'cho_kiem_tra'  => count(array_filter($allList, fn($r) => $r['TrangThai'] === 'Chờ kiểm tra')),
            'dang_kiem_tra' => count(array_filter($allList, fn($r) => $r['TrangThai'] === 'Đang kiểm tra')),
            'cho_duyet'     => count(array_filter($allList, fn($r) => $r['TrangThai'] === 'Chờ duyệt')),
            'da_duyet'      => count(array_filter($allList, fn($r) => $r['TrangThai'] === 'Đã duyệt')),
            'tu_choi'       => count(array_filter($allList, fn($r) => $r['TrangThai'] === 'Từ chối')),
        ];

        $this->view('thu_ky/kiem_tra_duyet', compact('list','filters','duanList','stats','activeFilter','user','flash'));
    }

    /**
     * Lấy danh sách đề nghị kèm vật tư và tài liệu
     */
    private function getListWithExtras(array $filters): array {
        $where  = 'WHERE 1=1';
        $params = [];

        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $where .= " AND (dn.TenDeNghi LIKE ? OR dn.SoDeNghi LIKE ? OR dn.MaDeNghi LIKE ? OR nv.TenNhanVien LIKE ?)";
            $params = array_merge($params, [$s,$s,$s,$s]);
        }
        if (!empty($filters['status'])) {
            $where .= ' AND dn.TrangThai = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['du_an'])) {
            $where .= ' AND dn.MaDuAn = ?';
            $params[] = $filters['du_an'];
        }
        if (!empty($filters['ky_su'])) {
            $where .= ' AND dn.MaNhanVien = ?';
            $params[] = $filters['ky_su'];
        }
        if (!empty($filters['from_date'])) {
            $where .= ' AND DATE(dn.NgayTao) >= ?';
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $where .= ' AND DATE(dn.NgayTao) <= ?';
            $params[] = $filters['to_date'];
        }

        $db   = Database::getInstance();
        $list = $db->fetchAll("
            SELECT dn.*,
                   nv.TenNhanVien as TenKySu,
                   da.TenDuAn, da.MaNhanVienTao as MaNVTaoDuAn,
                   (SELECT COUNT(*) FROM DeNghi_VatTu WHERE MaDeNghi = dn.MaDeNghi) as SoVatTu
            FROM DeNghi dn
            LEFT JOIN NhanVien nv ON dn.MaNhanVien = nv.MaNhanVien
            LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
            $where
            ORDER BY dn.NgayTao DESC
        ", $params);

        // Gắn vật tư + tài liệu vào mỗi đề nghị
        foreach ($list as &$dn) {
            $dn['vattu']    = $db->fetchAll(
                "SELECT dvt.*, vt.TenVatTu FROM DeNghi_VatTu dvt
                 LEFT JOIN VatTu vt ON dvt.MaVatTu = vt.MaVatTu
                 WHERE dvt.MaDeNghi = ?", [$dn['MaDeNghi']]
            );
            $dn['taiLieu']  = $db->fetchAll(
                "SELECT * FROM TaiLieu WHERE LoaiLienKet='de_nghi' AND MaLienKet=?", [$dn['MaDeNghi']]
            );
        }
        unset($dn);
        return $list;
    }

    /**
     * Yêu cầu 5: Xuất Excel danh sách đề nghị (dùng PhpSpreadsheet)
     */
    private function exportExcel(array $list, array $filters): void {
        // Sử dụng PhpSpreadsheet nếu có, fallback sang CSV nếu không có
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $this->exportWithSpreadsheet($list, $filters);
        } else {
            $this->exportCsvFallback($list, $filters);
        }
    }

    private function exportWithSpreadsheet(array $list, array $filters): void {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Danh sách đề nghị');

        // Header styling
        $headerStyle = [
            'font'      => ['bold'=>true,'color'=>['rgb'=>'FFFFFF'],'size'=>11],
            'fill'      => ['fillType'=>\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,'startColor'=>['rgb'=>'1E3A8A']],
            'alignment' => ['horizontal'=>\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders'=>['borderStyle'=>\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,'color'=>['rgb'=>'FFFFFF']]],
        ];

        // Title
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'DANH SÁCH ĐỀ NGHỊ MUA HÀNG - SUMITECH');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold'=>true,'size'=>14,'color'=>['rgb'=>'1E3A8A']],
            'alignment' => ['horizontal'=>\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Ngày xuất: ' . date('d/m/Y H:i') . '   |   Trạng thái: ' . ($filters['status'] ?: 'Tất cả'));
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic'=>true,'size'=>10,'color'=>['rgb'=>'64748B']],
            'alignment' => ['horizontal'=>\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        // Headers
        $headers = ['#','Số ĐN','Tên Đề Nghị','Dự Án','Kỹ Sư','Ngày Tạo','Ngày Cần','Số Vật Tư','Trạng Thái','Ghi Chú'];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);

        // Data rows
        $row = 5;
        foreach ($list as $i => $dn) {
            $sheet->fromArray([
                $i + 1,
                $dn['SoDeNghi'] ?? $dn['MaDeNghi'],
                $dn['TenDeNghi'],
                $dn['TenDuAn'] ?? '—',
                $dn['TenKySu'] ?? '—',
                $dn['NgayTao'] ? date('d/m/Y', strtotime($dn['NgayTao'])) : '—',
                $dn['NgayCan'] ? date('d/m/Y', strtotime($dn['NgayCan'])) : '—',
                $dn['SoVatTu'],
                $dn['TrangThai'],
                $dn['GhiChu'] ?? '',
            ], null, 'A' . $row);

            // Tô màu trạng thái
            $statusColors = [
                'Đã duyệt'       => 'DCFCE7',
                'Từ chối'        => 'FEE2E2',
                'Chờ duyệt'      => 'EDE9FE',
                'Đang kiểm tra'  => 'E0F2FE',
                'Chờ kiểm tra'   => 'FEF3C7',
                'Mới tạo'        => 'F1F5F9',
            ];
            $color = $statusColors[$dn['TrangThai']] ?? 'FFFFFF';
            $sheet->getStyle('I'.$row)->applyFromArray([
                'fill' => ['fillType'=>\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,'startColor'=>['rgb'=>$color]],
                'font' => ['bold'=>true],
            ]);

            // Tô đỏ ngày cần nếu quá hạn
            if ($dn['NgayCan'] && strtotime($dn['NgayCan']) < time() && !in_array($dn['TrangThai'],['Đã duyệt'])) {
                $sheet->getStyle('G'.$row)->applyFromArray([
                    'font' => ['color'=>['rgb'=>'DC2626'],'bold'=>true],
                ]);
            }

            // Zebra stripe
            if ($i % 2 === 1) {
                $sheet->getStyle('A'.$row.':J'.$row)->applyFromArray([
                    'fill' => ['fillType'=>\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,'startColor'=>['rgb'=>'F8FAFC']],
                ]);
            }
            $row++;
        }

        // Auto width
        foreach (range('A','J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Border toàn bảng
        $sheet->getStyle('A4:J'.($row-1))->applyFromArray([
            'borders' => ['allBorders'=>['borderStyle'=>\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,'color'=>['rgb'=>'D1D5DB']]],
        ]);

        // Sheet vật tư chi tiết
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Chi tiết vật tư');
        $vtHeaders = ['Số ĐN','Tên Đề Nghị','Tên Vật Tư','SL','ĐVT','Thông Số KT','Xuất Xứ','Hãng','Ngày Cần VT'];
        $sheet2->fromArray($vtHeaders, null, 'A1');
        $sheet2->getStyle('A1:I1')->applyFromArray($headerStyle);
        $vtRow = 2;
        foreach ($list as $dn) {
            foreach ($dn['vattu'] as $vt) {
                $sheet2->fromArray([
                    $dn['SoDeNghi'] ?? $dn['MaDeNghi'],
                    $dn['TenDeNghi'],
                    $vt['TenVatTu'] ?? $vt['MaVatTu'],
                    $vt['SoLuong'],
                    $vt['DonViTinh'],
                    $vt['ThongSoKyThuat'],
                    $vt['XuatXu'],
                    $vt['Hang'],
                    $vt['NgayCan'] ? date('d/m/Y', strtotime($vt['NgayCan'])) : '',
                ], null, 'A'.$vtRow++);
            }
        }
        foreach (range('A','I') as $col) { $sheet2->getColumnDimension($col)->setAutoSize(true); }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'DanhSach_DeNghi_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /** Fallback: Xuất CSV nếu không có PhpSpreadsheet */
    private function exportCsvFallback(array $list, array $filters): void {
        $filename = 'DanhSach_DeNghi_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel

        $out = fopen('php://output', 'w');
        fputcsv($out, ['#','Số ĐN','Tên Đề Nghị','Dự Án','Kỹ Sư','Ngày Tạo','Ngày Cần','Số VT','Trạng Thái','Ghi Chú']);
        foreach ($list as $i => $dn) {
            fputcsv($out, [
                $i+1,
                $dn['SoDeNghi'] ?? $dn['MaDeNghi'],
                $dn['TenDeNghi'],
                $dn['TenDuAn'] ?? '—',
                $dn['TenKySu'] ?? '—',
                $dn['NgayTao'] ? date('d/m/Y', strtotime($dn['NgayTao'])) : '—',
                $dn['NgayCan'] ? date('d/m/Y', strtotime($dn['NgayCan'])) : '—',
                $dn['SoVatTu'],
                $dn['TrangThai'],
                $dn['GhiChu'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}
