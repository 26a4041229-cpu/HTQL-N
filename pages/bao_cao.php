<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();
$user = Auth::user();
$db   = Database::getInstance();

// ============================================================
// PARAMS
// ============================================================
$action     = $_GET['action']     ?? '';
$loaiBaoCao = $_GET['loai']       ?? '';
$tuNgay     = $_GET['tu_ngay']    ?? '';
$denNgay    = $_GET['den_ngay']   ?? '';
$maDuAn     = $_GET['ma_du_an']   ?? '';
$trangThai  = $_GET['trang_thai'] ?? '';
$maNCC      = $_GET['ma_ncc']     ?? '';
$maVatTu    = $_GET['ma_vat_tu']  ?? '';
$xemBC      = isset($_GET['xem']) && $_GET['xem'] === '1';
$xuatFile   = $action === 'export';

// ============================================================
// DANH MỤC
// ============================================================
$loaiBaoCaoList = [
    'du_an'        => ['label'=>'Báo cáo Dự Án',            'icon'=>'fa-project-diagram','color'=>'#0277bd'],
    'de_nghi'      => ['label'=>'Báo cáo Đề Nghị Mua Hàng', 'icon'=>'fa-file-alt',       'color'=>'#2e7d32'],
    'vat_tu'       => ['label'=>'Báo cáo Vật Tư',           'icon'=>'fa-boxes',          'color'=>'#6a1b9a'],
    'don_hang'     => ['label'=>'Báo cáo Đơn Hàng',         'icon'=>'fa-shopping-cart',  'color'=>'#e65100'],
    'nha_cung_cap' => ['label'=>'Báo cáo Nhà Cung Cấp',     'icon'=>'fa-truck',          'color'=>'#00695c'],
];
$loaiThongKeList = [
    'tk_de_nghi'  => ['label'=>'Thống kê Đề Nghị',    'icon'=>'fa-chart-bar',  'color'=>'#1565c0'],
    'tk_vat_tu'   => ['label'=>'Thống kê Vật Tư',      'icon'=>'fa-chart-pie',  'color'=>'#4a148c'],
    'tk_don_hang' => ['label'=>'Thống kê Đơn Hàng',    'icon'=>'fa-chart-line', 'color'=>'#bf360c'],
    'tk_nha_cc'   => ['label'=>'Thống kê Nhà Cung Cấp','icon'=>'fa-chart-area', 'color'=>'#004d40'],
    'tk_du_an'    => ['label'=>'Thống kê Dự Án',        'icon'=>'fa-chart-bar',  'color'=>'#1b5e20'],
];
$tatCaLoai  = array_merge($loaiBaoCaoList, $loaiThongKeList);
$isThongKe  = str_starts_with($loaiBaoCao, 'tk_');

$statusColors = [
    'Mới tạo'=>'secondary','Chờ kiểm tra'=>'warning','Chờ duyệt'=>'info',
    'Đang kiểm tra'=>'info','Đã duyệt'=>'success','Từ chối'=>'danger',
    'Đang triển khai'=>'primary','Hoàn thành'=>'success','Tạm dừng'=>'warning','Hủy'=>'danger',
    'Mới'=>'secondary','Đã đặt'=>'primary','Đang giao'=>'info','Đã nhận'=>'success',
    'Hoạt động'=>'success',
];

// ============================================================
// VALIDATE
// ============================================================
$errors = [];
function validateCriteria($loai, $tuNgay, $denNgay, &$errors) {
    if (!$loai) { $errors[] = 'Vui lòng chọn loại báo cáo'; }
    if ($tuNgay && !strtotime($tuNgay))  { $errors[] = 'Ngày bắt đầu sai định dạng'; }
    if ($denNgay && !strtotime($denNgay)){ $errors[] = 'Ngày kết thúc sai định dạng'; }
    if ($tuNgay && $denNgay && $tuNgay > $denNgay) { $errors[] = 'Ngày bắt đầu không được lớn hơn ngày kết thúc'; }
    return empty($errors);
}

// ============================================================
// TRUY XUẤT DỮ LIỆU
// ============================================================
$danhSachBaoCao = [];
$colDefs        = [];
$reportTitle    = '';
$sql            = '';
$params         = [];

function buildDateWhere($field, $tuNgay, $denNgay, &$params) {
    $c = '';
    if ($tuNgay)  { $c .= " AND DATE($field) >= ?"; $params[] = $tuNgay; }
    if ($denNgay) { $c .= " AND DATE($field) <= ?"; $params[] = $denNgay; }
    return $c;
}

if ($xemBC && $loaiBaoCao) {
    if (validateCriteria($loaiBaoCao, $tuNgay, $denNgay, $errors)) {
        switch ($loaiBaoCao) {

            case 'du_an':
                $reportTitle = 'Báo Cáo Dự Án';
                $sql = "SELECT da.MaDuAn, da.TenDuAn, da.LoaiDuAn, da.QuyMo, da.DiaDiem,
                               da.TrangThai, da.NgayBatDau, da.NgayBanGiao,
                               cdt.TenChuDauTu,
                               COUNT(DISTINCT dn.MaDeNghi) AS SoDeNghi,
                               SUM(CASE WHEN dn.TrangThai='Đã duyệt' THEN 1 ELSE 0 END) AS DaDuyet
                        FROM DuAn da
                        LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
                        LEFT JOIN DeNghi dn ON da.MaDuAn = dn.MaDuAn
                        WHERE 1=1";
                if ($trangThai) { $sql .= " AND da.TrangThai=?"; $params[]=$trangThai; }
                if ($maDuAn)    { $sql .= " AND da.MaDuAn=?";    $params[]=$maDuAn; }
                $sql .= buildDateWhere('da.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY da.MaDuAn ORDER BY da.NgayTao DESC";
                $colDefs = [
                    ['key'=>'MaDuAn',     'label'=>'Mã DA'],
                    ['key'=>'TenDuAn',    'label'=>'Tên Dự Án'],
                    ['key'=>'LoaiDuAn',   'label'=>'Loại'],
                    ['key'=>'TrangThai',  'label'=>'Trạng Thái','badge'=>true],
                    ['key'=>'TenChuDauTu','label'=>'Chủ Đầu Tư'],
                    ['key'=>'NgayBatDau', 'label'=>'Ngày BD'],
                    ['key'=>'NgayBanGiao','label'=>'Ngày BG'],
                    ['key'=>'SoDeNghi',   'label'=>'Tổng ĐN'],
                    ['key'=>'DaDuyet',    'label'=>'Đã Duyệt'],
                ];
                break;

            case 'de_nghi':
                $reportTitle = 'Báo Cáo Đề Nghị Mua Hàng';
                $sql = "SELECT dn.SoDeNghi, dn.TenDeNghi,
                               da.TenDuAn, nv.TenNhanVien AS NguoiTao,
                               dn.LoaiDeNghi, dn.TrangThai, dn.NgayCan,
                               DATE_FORMAT(dn.NgayTao,'%d/%m/%Y') AS NgayTao
                        FROM DeNghi dn
                        LEFT JOIN DuAn da ON dn.MaDuAn=da.MaDuAn
                        LEFT JOIN NhanVien nv ON dn.MaNhanVien=nv.MaNhanVien
                        WHERE 1=1";
                if ($maDuAn)    { $sql .= " AND dn.MaDuAn=?";    $params[]=$maDuAn; }
                if ($trangThai) { $sql .= " AND dn.TrangThai=?";  $params[]=$trangThai; }
                $sql .= buildDateWhere('dn.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " ORDER BY dn.NgayTao DESC";
                $colDefs = [
                    ['key'=>'SoDeNghi',   'label'=>'Số ĐN'],
                    ['key'=>'TenDeNghi',  'label'=>'Tên Đề Nghị'],
                    ['key'=>'TenDuAn',    'label'=>'Dự Án'],
                    ['key'=>'NguoiTao',   'label'=>'Người Tạo'],
                    ['key'=>'LoaiDeNghi', 'label'=>'Loại'],
                    ['key'=>'TrangThai',  'label'=>'Trạng Thái','badge'=>true],
                    ['key'=>'NgayCan',    'label'=>'Ngày Cần'],
                    ['key'=>'NgayTao',    'label'=>'Ngày Tạo'],
                ];
                break;

            case 'vat_tu':
                $reportTitle = 'Báo Cáo Vật Tư';
                $sql = "SELECT vt.MaVatTu, vt.TenVatTu, vt.DonViTinh, vt.NhomVatTu,
                               COUNT(DISTINCT dv.MaDeNghi) AS SoDeNghi,
                               COALESCE(SUM(dv.SoLuong),0) AS TongSoLuong
                        FROM VatTu vt
                        LEFT JOIN DeNghi_VatTu dv ON vt.MaVatTu=dv.MaVatTu
                        LEFT JOIN DeNghi dn ON dv.MaDeNghi=dn.MaDeNghi
                        WHERE 1=1";
                if ($maVatTu) { $sql .= " AND vt.MaVatTu=?"; $params[]=$maVatTu; }
                if ($maDuAn)  { $sql .= " AND dn.MaDuAn=?";  $params[]=$maDuAn; }
                $sql .= buildDateWhere('dn.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY vt.MaVatTu ORDER BY TongSoLuong DESC";
                $colDefs = [
                    ['key'=>'MaVatTu',     'label'=>'Mã VT'],
                    ['key'=>'TenVatTu',    'label'=>'Tên Vật Tư'],
                    ['key'=>'NhomVatTu',   'label'=>'Nhóm'],
                    ['key'=>'DonViTinh',   'label'=>'ĐVT'],
                    ['key'=>'SoDeNghi',    'label'=>'Số ĐN Dùng'],
                    ['key'=>'TongSoLuong', 'label'=>'Tổng SL'],
                ];
                break;

            case 'don_hang':
                $reportTitle = 'Báo Cáo Đơn Hàng';
                $sql = "SELECT dh.MaDonHang, dh.TenDonHang,
                               ncc.TenNhaCungCap, dn.SoDeNghi AS SoDeNghiLK,
                               dh.TongGiaTri, dh.NgayDatHang, dh.NgayGiaoHang,
                               dh.TrangThai, nv.TenNhanVien AS NguoiTao
                        FROM DonHang dh
                        LEFT JOIN NhaCungCap ncc ON dh.MaNhaCungCap=ncc.MaNhaCungCap
                        LEFT JOIN DeNghi dn ON dh.MaDeNghi=dn.MaDeNghi
                        LEFT JOIN NhanVien nv ON dh.MaNhanVien=nv.MaNhanVien
                        WHERE 1=1";
                if ($maNCC)    { $sql .= " AND dh.MaNhaCungCap=?"; $params[]=$maNCC; }
                if ($trangThai){ $sql .= " AND dh.TrangThai=?";    $params[]=$trangThai; }
                $sql .= buildDateWhere('dh.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " ORDER BY dh.NgayTao DESC";
                $colDefs = [
                    ['key'=>'MaDonHang',    'label'=>'Mã ĐH'],
                    ['key'=>'TenDonHang',   'label'=>'Tên Đơn Hàng'],
                    ['key'=>'TenNhaCungCap','label'=>'Nhà Cung Cấp'],
                    ['key'=>'SoDeNghiLK',  'label'=>'ĐN Liên Kết'],
                    ['key'=>'TongGiaTri',   'label'=>'Tổng Giá Trị','currency'=>true],
                    ['key'=>'NgayDatHang',  'label'=>'Ngày Đặt'],
                    ['key'=>'NgayGiaoHang', 'label'=>'Ngày Giao'],
                    ['key'=>'TrangThai',    'label'=>'Trạng Thái','badge'=>true],
                    ['key'=>'NguoiTao',     'label'=>'Người Tạo'],
                ];
                break;

            case 'nha_cung_cap':
                $reportTitle = 'Báo Cáo Nhà Cung Cấp';
                $sql = "SELECT ncc.MaNhaCungCap, ncc.TenNhaCungCap, ncc.LoaiNCC,
                               ncc.NguoiLienHe, ncc.DienThoai, ncc.Email, ncc.TrangThai,
                               COUNT(DISTINCT dh.MaDonHang) AS SoDonHang,
                               COALESCE(SUM(dh.TongGiaTri),0) AS TongGiaTri
                        FROM NhaCungCap ncc
                        LEFT JOIN DonHang dh ON ncc.MaNhaCungCap=dh.MaNhaCungCap
                        WHERE 1=1";
                if ($maNCC)    { $sql .= " AND ncc.MaNhaCungCap=?"; $params[]=$maNCC; }
                if ($trangThai){ $sql .= " AND ncc.TrangThai=?";    $params[]=$trangThai; }
                $sql .= buildDateWhere('dh.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY ncc.MaNhaCungCap ORDER BY TongGiaTri DESC";
                $colDefs = [
                    ['key'=>'MaNhaCungCap',  'label'=>'Mã NCC'],
                    ['key'=>'TenNhaCungCap', 'label'=>'Tên Nhà Cung Cấp'],
                    ['key'=>'LoaiNCC',       'label'=>'Loại'],
                    ['key'=>'NguoiLienHe',   'label'=>'Người LH'],
                    ['key'=>'DienThoai',     'label'=>'Điện Thoại'],
                    ['key'=>'TrangThai',     'label'=>'Trạng Thái','badge'=>true],
                    ['key'=>'SoDonHang',     'label'=>'Số ĐH'],
                    ['key'=>'TongGiaTri',    'label'=>'Tổng Giá Trị','currency'=>true],
                ];
                break;

            // ---- THỐNG KÊ ----
            case 'tk_de_nghi':
                $reportTitle = 'Thống Kê Đề Nghị Mua Hàng';
                $sql = "SELECT DATE_FORMAT(dn.NgayTao,'%m/%Y') AS Thang,
                               COUNT(*) AS TongSo,
                               SUM(CASE WHEN TrangThai='Đã duyệt' THEN 1 ELSE 0 END) AS DaDuyet,
                               SUM(CASE WHEN TrangThai='Từ chối'  THEN 1 ELSE 0 END) AS TuChoi,
                               SUM(CASE WHEN TrangThai IN('Chờ kiểm tra','Chờ duyệt') THEN 1 ELSE 0 END) AS DangXuLy
                        FROM DeNghi dn WHERE 1=1";
                if ($maDuAn){ $sql .= " AND dn.MaDuAn=?"; $params[]=$maDuAn; }
                $sql .= buildDateWhere('dn.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY DATE_FORMAT(dn.NgayTao,'%Y-%m') ORDER BY DATE_FORMAT(dn.NgayTao,'%Y-%m')";
                $colDefs = [
                    ['key'=>'Thang',    'label'=>'Tháng'],
                    ['key'=>'TongSo',   'label'=>'Tổng ĐN'],
                    ['key'=>'DaDuyet',  'label'=>'Đã Duyệt'],
                    ['key'=>'TuChoi',   'label'=>'Từ Chối'],
                    ['key'=>'DangXuLy','label'=>'Đang Xử Lý'],
                ];
                break;

            case 'tk_vat_tu':
                $reportTitle = 'Thống Kê Vật Tư';
                $sql = "SELECT COALESCE(vt.NhomVatTu,'Chưa phân loại') AS Nhom,
                               COUNT(DISTINCT vt.MaVatTu) AS SoLoai,
                               COUNT(DISTINCT dv.MaDeNghi) AS SoDeNghi,
                               COALESCE(SUM(dv.SoLuong),0) AS TongSoLuong
                        FROM VatTu vt
                        LEFT JOIN DeNghi_VatTu dv ON vt.MaVatTu=dv.MaVatTu
                        LEFT JOIN DeNghi dn ON dv.MaDeNghi=dn.MaDeNghi
                        WHERE 1=1";
                $sql .= buildDateWhere('dn.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY vt.NhomVatTu ORDER BY TongSoLuong DESC";
                $colDefs = [
                    ['key'=>'Nhom',      'label'=>'Nhóm Vật Tư'],
                    ['key'=>'SoLoai',    'label'=>'Số Loại VT'],
                    ['key'=>'SoDeNghi',  'label'=>'Số Đề Nghị'],
                    ['key'=>'TongSoLuong','label'=>'Tổng Số Lượng'],
                ];
                break;

            case 'tk_don_hang':
                $reportTitle = 'Thống Kê Đơn Hàng';
                $sql = "SELECT dh.TrangThai,
                               COUNT(*) AS SoDonHang,
                               COALESCE(SUM(dh.TongGiaTri),0) AS TongGiaTri,
                               COALESCE(AVG(dh.TongGiaTri),0) AS TrungBinhGiaTri
                        FROM DonHang dh WHERE 1=1";
                if ($maNCC){ $sql .= " AND dh.MaNhaCungCap=?"; $params[]=$maNCC; }
                $sql .= buildDateWhere('dh.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY dh.TrangThai ORDER BY SoDonHang DESC";
                $colDefs = [
                    ['key'=>'TrangThai',      'label'=>'Trạng Thái','badge'=>true],
                    ['key'=>'SoDonHang',       'label'=>'Số Đơn Hàng'],
                    ['key'=>'TongGiaTri',       'label'=>'Tổng Giá Trị','currency'=>true],
                    ['key'=>'TrungBinhGiaTri',  'label'=>'TB Giá Trị','currency'=>true],
                ];
                break;

            case 'tk_nha_cc':
                $reportTitle = 'Thống Kê Nhà Cung Cấp';
                $sql = "SELECT ncc.TenNhaCungCap, ncc.LoaiNCC,
                               COUNT(DISTINCT dh.MaDonHang) AS SoDonHang,
                               COALESCE(SUM(dh.TongGiaTri),0) AS TongGiaTri,
                               COUNT(DISTINCT dn.MaDeNghi) AS SoDeNghi
                        FROM NhaCungCap ncc
                        LEFT JOIN DonHang dh ON ncc.MaNhaCungCap=dh.MaNhaCungCap
                        LEFT JOIN DeNghi dn  ON dh.MaDeNghi=dn.MaDeNghi
                        WHERE 1=1";
                $sql .= buildDateWhere('dh.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY ncc.MaNhaCungCap ORDER BY TongGiaTri DESC";
                $colDefs = [
                    ['key'=>'TenNhaCungCap','label'=>'Nhà Cung Cấp'],
                    ['key'=>'LoaiNCC',      'label'=>'Loại'],
                    ['key'=>'SoDonHang',    'label'=>'Số Đơn Hàng'],
                    ['key'=>'TongGiaTri',   'label'=>'Tổng Giá Trị','currency'=>true],
                    ['key'=>'SoDeNghi',     'label'=>'Số Đề Nghị'],
                ];
                break;

            case 'tk_du_an':
                $reportTitle = 'Thống Kê Dự Án';
                $sql = "SELECT da.TrangThai AS TrangThaiDA,
                               COUNT(DISTINCT da.MaDuAn) AS SoDuAn,
                               COUNT(DISTINCT dn.MaDeNghi) AS SoDeNghi,
                               SUM(CASE WHEN dn.TrangThai='Đã duyệt' THEN 1 ELSE 0 END) AS DaDuyet,
                               COALESCE(SUM(da.SoTienDauTu),0) AS TongDauTu
                        FROM DuAn da
                        LEFT JOIN DeNghi dn ON da.MaDuAn=dn.MaDuAn
                        WHERE 1=1";
                if ($trangThai){ $sql .= " AND da.TrangThai=?"; $params[]=$trangThai; }
                $sql .= buildDateWhere('da.NgayTao',$tuNgay,$denNgay,$params);
                $sql .= " GROUP BY da.TrangThai ORDER BY SoDuAn DESC";
                $colDefs = [
                    ['key'=>'TrangThaiDA','label'=>'Trạng Thái DA','badge'=>true],
                    ['key'=>'SoDuAn',    'label'=>'Số Dự Án'],
                    ['key'=>'SoDeNghi',  'label'=>'Số Đề Nghị'],
                    ['key'=>'DaDuyet',   'label'=>'ĐN Đã Duyệt'],
                    ['key'=>'TongDauTu', 'label'=>'Tổng Đầu Tư','currency'=>true],
                ];
                break;
        }

        if ($sql) {
            try {
                $danhSachBaoCao = $db->fetchAll($sql, $params) ?: [];
            } catch (Exception $e) {
                $errors[] = 'Lỗi truy xuất dữ liệu: ' . $e->getMessage();
            }
        }
    }
}

// ============================================================
// XUẤT FILE — phải chạy trước khi output HTML
// ============================================================
if ($xuatFile && $loaiBaoCao && empty($errors)) {
    $format   = $_GET['format'] ?? 'excel';
    $filename = 'baocao_' . $loaiBaoCao . '_' . date('Ymd_His');

    if ($format === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
        header('Pragma: no-cache');
        echo "\xEF\xBB\xBF";
        echo "<table border='1'>\n<tr style='background:#1b5e20;color:#fff;'>";
        foreach ($colDefs as $col) echo "<th>" . htmlspecialchars($col['label']) . "</th>";
        echo "</tr>\n";
        foreach ($danhSachBaoCao as $row) {
            echo "<tr>";
            foreach ($colDefs as $col) {
                $val = $row[$col['key']] ?? '';
                if (!empty($col['currency'])) $val = number_format((float)$val, 0, ',', '.');
                echo "<td>" . htmlspecialchars((string)$val) . "</td>";
            }
            echo "</tr>\n";
        }
        echo "</table>";
        exit;
    }

    if ($format === 'pdf') {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">';
        echo '<title>' . htmlspecialchars($reportTitle) . '</title>';
        echo '<style>
            body{font-family:Arial,sans-serif;font-size:11px;margin:16px;}
            h2{color:#1b5e20;border-bottom:2px solid #2e7d32;padding-bottom:6px;font-size:15px;}
            .meta{color:#666;font-size:10px;margin-bottom:12px;}
            table{width:100%;border-collapse:collapse;}
            th{background:#1b5e20;color:#fff;padding:6px 8px;text-align:left;font-size:10px;text-transform:uppercase;}
            td{padding:5px 8px;border-bottom:1px solid #eee;font-size:11px;}
            tr:nth-child(even) td{background:#f9f9f9;}
            @media print{@page{margin:1cm;size:A4 landscape;}}
        </style></head><body>';
        echo '<h2>' . htmlspecialchars($reportTitle) . '</h2>';
        echo '<div class="meta">Ngày xuất: ' . date('d/m/Y H:i');
        if ($tuNgay||$denNgay) echo ' &nbsp;|&nbsp; Từ ' . ($tuNgay?:'...') . ' đến ' . ($denNgay?:'...');
        echo ' &nbsp;|&nbsp; Tổng: ' . count($danhSachBaoCao) . ' bản ghi</div>';
        echo '<table><thead><tr>';
        echo '<th>#</th>';
        foreach ($colDefs as $col) echo '<th>' . htmlspecialchars($col['label']) . '</th>';
        echo '</tr></thead><tbody>';
        foreach ($danhSachBaoCao as $i => $row) {
            echo '<tr><td>' . ($i+1) . '</td>';
            foreach ($colDefs as $col) {
                $val = $row[$col['key']] ?? '';
                if (!empty($col['currency'])) $val = number_format((float)$val,0,',','.') . ' đ';
                echo '<td>' . htmlspecialchars((string)$val) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '<script>window.onload=function(){window.print();}</script>';
        echo '</body></html>';
        exit;
    }
}

// ============================================================
// DỮ LIỆU PHỤ CHO FORM
// ============================================================
$listDuAn  = $db->fetchAll("SELECT MaDuAn, TenDuAn FROM DuAn ORDER BY TenDuAn") ?: [];
$listNCC   = $db->fetchAll("SELECT MaNhaCungCap, TenNhaCungCap FROM NhaCungCap ORDER BY TenNhaCungCap") ?: [];
$listVatTu = $db->fetchAll("SELECT MaVatTu, TenVatTu FROM VatTu ORDER BY TenVatTu") ?: [];
$trangThaiDeNghi = ['Mới tạo','Chờ kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'];
$trangThaiDuAn   = ['Đang triển khai','Tạm dừng','Hoàn thành','Hủy'];
$trangThaiDH     = ['Mới','Đã đặt','Đang giao','Đã nhận','Hủy'];

$baseParams = http_build_query(array_filter([
    'xem'=>'1','loai'=>$loaiBaoCao,'tu_ngay'=>$tuNgay,'den_ngay'=>$denNgay,
    'ma_du_an'=>$maDuAn,'trang_thai'=>$trangThai,'ma_ncc'=>$maNCC,'ma_vat_tu'=>$maVatTu,
]));

$pageTitle  = 'Báo Cáo & Thống Kê';
$breadcrumb = [['title'=>'Báo Cáo & Thống Kê','url'=>'#','active'=>true]];
include __DIR__ . '/../app/Views/layouts/header.php';
?>

<style>
.bc-wrap{font-family:'Inter',sans-serif;}
.bc-page-header{display:flex;align-items:center;justify-content:space-between;padding-bottom:16px;border-bottom:2px solid #e8f5e9;margin-bottom:24px;}
.bc-page-header h2{font-size:20px;font-weight:800;color:#1b5e20;margin:0;}
.bc-step{margin-bottom:24px;}
.bc-step-title{font-size:12px;font-weight:700;color:#666;text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;display:flex;align-items:center;gap:8px;}
.bc-step-num{width:22px;height:22px;border-radius:50%;background:#2e7d32;color:#fff;font-size:11px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;}
/* Type selector */
.type-section{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.06);padding:18px;margin-bottom:20px;}
.type-section .group-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#aaa;margin-bottom:10px;display:flex;align-items:center;gap:6px;}
.type-section .group-lbl::after{content:'';flex:1;height:1px;background:#f0f0f0;}
.type-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:8px;}
@media(max-width:900px){.type-grid{grid-template-columns:repeat(3,1fr);}}
@media(max-width:560px){.type-grid{grid-template-columns:repeat(2,1fr);}}
.type-card{border:2px solid #eee;border-radius:10px;padding:12px 8px;text-align:center;cursor:pointer;transition:all .18s;background:#fff;text-decoration:none;display:block;}
.type-card:hover{border-color:var(--tc);transform:translateY(-2px);text-decoration:none;}
.type-card.active{border-color:var(--tc);background:color-mix(in srgb,var(--tc) 8%,transparent);}
.tc-icon{width:38px;height:38px;border-radius:9px;margin:0 auto 7px;background:color-mix(in srgb,var(--tc) 15%,transparent);display:flex;align-items:center;justify-content:center;}
.tc-icon i{font-size:15px;color:var(--tc);}
.tc-lbl{font-size:11px;font-weight:700;color:#333;line-height:1.3;}
/* Criteria form */
.bc-criteria{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.06);padding:20px;margin-bottom:20px;}
.bc-criteria .form-label{font-size:12px;font-weight:600;color:#555;margin-bottom:3px;}
.bc-criteria .form-control,.bc-criteria .custom-select{font-size:13px;border-radius:8px;border-color:#ddd;}
.bc-criteria .form-control:focus,.bc-criteria .custom-select:focus{border-color:#2e7d32;box-shadow:0 0 0 3px rgba(46,125,50,.12);}
.btn-xem{background:linear-gradient(135deg,#2e7d32,#43a047);border:none;color:#fff;font-weight:700;font-size:13px;padding:9px 24px;border-radius:8px;transition:all .18s;}
.btn-xem:hover{background:linear-gradient(135deg,#1b5e20,#2e7d32);transform:translateY(-1px);color:#fff;}
/* Result */
.bc-result{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.06);overflow:hidden;}
.bc-rh{padding:13px 18px;border-bottom:1px solid #f0f4f0;display:flex;align-items:center;justify-content:space-between;background:linear-gradient(90deg,#f0fbf0,#fff);}
.bc-rh-title{font-size:14px;font-weight:800;color:#1b5e20;}
.bc-rh-meta{font-size:11px;color:#888;margin-top:2px;}
.bc-table{width:100%;border-collapse:collapse;font-size:13px;}
.bc-table th{background:#f0fbf0;color:#2e7d32;font-weight:700;padding:9px 13px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.4px;border-bottom:2px solid #ddf0dd;white-space:nowrap;}
.bc-table td{padding:9px 13px;border-bottom:1px solid #f5f5f5;vertical-align:middle;}
.bc-table tr:last-child td{border-bottom:none;}
.bc-table tr:hover td{background:#f9fef9;}
.export-bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px 18px;border-top:1px solid #f0f0f0;background:#fafafa;}
.export-bar .ex-lbl{font-size:12px;font-weight:600;color:#555;}
</style>

<div class="bc-wrap">

<div class="bc-page-header">
    <h2><i class="fas fa-chart-bar" style="color:#2e7d32;margin-right:10px;"></i>Báo Cáo & Thống Kê</h2>
    <span style="font-size:12px;color:#888;"><i class="fas fa-calendar-alt mr-1"></i><?= date('d/m/Y H:i') ?></span>
</div>

<!-- ====================================================
     BƯỚC 1 – CHỌN LOẠI
     ==================================================== -->
<div class="bc-step">
    <div class="bc-step-title"><span class="bc-step-num">1</span> Chọn loại báo cáo / thống kê</div>
    <div class="type-section">
        <div class="group-lbl">Báo Cáo</div>
        <div class="type-grid">
            <?php foreach ($loaiBaoCaoList as $key => $info): ?>
            <a href="?loai=<?= $key ?>" class="type-card <?= $loaiBaoCao===$key?'active':'' ?>" style="--tc:<?= $info['color'] ?>">
                <div class="tc-icon"><i class="fas <?= $info['icon'] ?>"></i></div>
                <div class="tc-lbl"><?= h($info['label']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="group-lbl" style="margin-top:14px;">Thống Kê</div>
        <div class="type-grid">
            <?php foreach ($loaiThongKeList as $key => $info): ?>
            <a href="?loai=<?= $key ?>" class="type-card <?= $loaiBaoCao===$key?'active':'' ?>" style="--tc:<?= $info['color'] ?>">
                <div class="tc-icon"><i class="fas <?= $info['icon'] ?>"></i></div>
                <div class="tc-lbl"><?= h($info['label']) ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if ($loaiBaoCao && isset($tatCaLoai[$loaiBaoCao])): ?>
<?php $curInfo = $tatCaLoai[$loaiBaoCao]; ?>

<!-- ====================================================
     BƯỚC 2 – TIÊU CHÍ
     ==================================================== -->
<div class="bc-step">
    <div class="bc-step-title">
        <span class="bc-step-num">2</span>
        Nhập tiêu chí &nbsp;—&nbsp;
        <span style="color:<?= $curInfo['color'] ?>;font-weight:800;"><?= h($curInfo['label']) ?></span>
    </div>

    <?php if (!empty($errors) && $xemBC): ?>
    <div class="alert alert-danger rounded-lg mb-3" style="font-size:13px;">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <strong>Tiêu chí không hợp lệ, vui lòng nhập lại:</strong>
        <ul class="mb-0 mt-1 pl-4"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <div class="bc-criteria">
        <form method="GET" action="">
            <input type="hidden" name="loai" value="<?= h($loaiBaoCao) ?>">
            <input type="hidden" name="xem"  value="1">
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Từ ngày</label>
                    <input type="date" name="tu_ngay" class="form-control" value="<?= h($tuNgay) ?>">
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Đến ngày</label>
                    <input type="date" name="den_ngay" class="form-control" value="<?= h($denNgay) ?>">
                </div>
                <?php if (in_array($loaiBaoCao,['du_an','de_nghi','vat_tu','tk_de_nghi','tk_du_an'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Dự án</label>
                    <select name="ma_du_an" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach($listDuAn as $da): ?>
                        <option value="<?= h($da['MaDuAn']) ?>" <?= $maDuAn===$da['MaDuAn']?'selected':'' ?>><?= h($da['TenDuAn']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (in_array($loaiBaoCao,['du_an','tk_du_an'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Trạng thái dự án</label>
                    <select name="trang_thai" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach($trangThaiDuAn as $st): ?>
                        <option <?= $trangThai===$st?'selected':'' ?>><?= h($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php elseif (in_array($loaiBaoCao,['de_nghi'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Trạng thái đề nghị</label>
                    <select name="trang_thai" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach(array_merge($trangThaiDeNghi,['Đang kiểm tra']) as $st): ?>
                        <option <?= $trangThai===$st?'selected':'' ?>><?= h($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php elseif ($loaiBaoCao==='nha_cung_cap'): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Trạng thái NCC</label>
                    <select name="trang_thai" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <option <?= $trangThai==='Hoạt động'?'selected':'' ?>>Hoạt động</option>
                        <option <?= $trangThai==='Ngừng hợp tác'?'selected':'' ?>>Ngừng hợp tác</option>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (in_array($loaiBaoCao,['don_hang','tk_don_hang'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Trạng thái đơn hàng</label>
                    <select name="trang_thai" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach($trangThaiDH as $st): ?>
                        <option <?= $trangThai===$st?'selected':'' ?>><?= h($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (in_array($loaiBaoCao,['don_hang','nha_cung_cap','tk_don_hang','tk_nha_cc'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Nhà cung cấp</label>
                    <select name="ma_ncc" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach($listNCC as $n): ?>
                        <option value="<?= h($n['MaNhaCungCap']) ?>" <?= $maNCC===$n['MaNhaCungCap']?'selected':'' ?>><?= h($n['TenNhaCungCap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (in_array($loaiBaoCao,['vat_tu','tk_vat_tu'])): ?>
                <div class="col-md-3 col-6 mb-3">
                    <label class="form-label">Vật tư</label>
                    <select name="ma_vat_tu" class="custom-select">
                        <option value="">— Tất cả —</option>
                        <?php foreach($listVatTu as $v): ?>
                        <option value="<?= h($v['MaVatTu']) ?>" <?= $maVatTu===$v['MaVatTu']?'selected':'' ?>><?= h($v['TenVatTu']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
                <button type="submit" class="btn btn-xem">
                    <i class="fas fa-search mr-2"></i>Xem <?= $isThongKe?'Thống Kê':'Báo Cáo' ?>
                </button>
                <a href="?loai=<?= h($loaiBaoCao) ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-redo mr-1"></i>Làm mới
                </a>
            </div>
        </form>
    </div>
</div>

<?php if ($xemBC && empty($errors)): ?>

<!-- ====================================================
     BƯỚC 3 – KẾT QUẢ
     ==================================================== -->
<div class="bc-step">
    <div class="bc-step-title"><span class="bc-step-num">3</span> Kết quả <?= $isThongKe?'thống kê':'báo cáo' ?></div>

    <?php if (empty($danhSachBaoCao)): ?>
    <div class="alert alert-warning rounded-lg" style="font-size:13px;">
        <i class="fas fa-info-circle mr-2"></i>
        <strong>Không có dữ liệu <?= $isThongKe?'thống kê':'báo cáo' ?></strong> phù hợp với tiêu chí đã nhập.
        Vui lòng thay đổi tiêu chí và thử lại.
    </div>

    <?php else: ?>
    <div class="bc-result">
        <!-- header -->
        <div class="bc-rh">
            <div>
                <div class="bc-rh-title">
                    <i class="fas <?= $curInfo['icon'] ?>" style="color:<?= $curInfo['color'] ?>;margin-right:7px;"></i>
                    <?= h($reportTitle) ?>
                </div>
                <div class="bc-rh-meta">
                    <?= count($danhSachBaoCao) ?> bản ghi
                    <?php if($tuNgay||$denNgay): ?>
                     &nbsp;|&nbsp; Từ <?= $tuNgay?date('d/m/Y',strtotime($tuNgay)):'...' ?> đến <?= $denNgay?date('d/m/Y',strtotime($denNgay)):'...' ?>
                    <?php endif; ?>
                     &nbsp;|&nbsp; <?= date('d/m/Y H:i') ?>
                </div>
            </div>
            <span class="badge badge-success" style="font-size:12px;padding:6px 12px;border-radius:20px;">
                <?= count($danhSachBaoCao) ?> kết quả
            </span>
        </div>

        <!-- bảng -->
        <div style="overflow-x:auto;">
            <table class="bc-table">
                <thead>
                    <tr>
                        <th style="width:36px;">#</th>
                        <?php foreach($colDefs as $col): ?><th><?= h($col['label']) ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($danhSachBaoCao as $idx => $row): ?>
                    <tr>
                        <td style="color:#bbb;font-size:11px;"><?= $idx+1 ?></td>
                        <?php foreach($colDefs as $col):
                            $val = $row[$col['key']] ?? '';
                            $sc  = $statusColors[$val] ?? 'secondary';
                        ?>
                        <td>
                            <?php if(!empty($col['badge'])): ?>
                                <span class="badge badge-<?= $sc ?>" style="font-size:11px;padding:3px 8px;"><?= h((string)$val) ?></span>
                            <?php elseif(!empty($col['currency'])): ?>
                                <span style="font-weight:600;color:#1b5e20;"><?= number_format((float)$val,0,',','.') ?>&nbsp;đ</span>
                            <?php else: ?>
                                <?= h((string)$val) ?>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>


        <!-- BIỂU ĐỒ – chỉ hiển thị cho loại thống kê -->
        <?php if ($isThongKe && !empty($danhSachBaoCao)): ?>
        <?php
        $chartLabels = []; $chartMain = []; $chartSub = []; $chartSub2 = [];
        $chartMainLabel = 'Tổng'; $chartSubLabel = ''; $chartSub2Label = '';
        $showSubSeries = false; $showSub2Series = false;
        $chartColors = ['#2e7d32','#1565c0','#f57c00','#6a1b9a','#004d40','#c62828','#00838f','#558b2f','#37474f','#bf360c'];

        switch ($loaiBaoCao) {
            case 'tk_de_nghi':
                foreach ($danhSachBaoCao as $r) {
                    $chartLabels[] = $r['Thang'];
                    $chartMain[]   = (int)$r['TongSo'];
                    $chartSub[]    = (int)$r['DaDuyet'];
                    $chartSub2[]   = (int)$r['TuChoi'];
                }
                $chartMainLabel = 'Tổng ĐN'; $chartSubLabel = 'Đã Duyệt'; $chartSub2Label = 'Từ Chối';
                $showSubSeries = true; $showSub2Series = true;
                break;
            case 'tk_vat_tu':
                foreach ($danhSachBaoCao as $r) { $chartLabels[]=$r['Nhom']; $chartMain[]=(int)$r['SoDeNghi']; }
                $chartMainLabel = 'Số Đề Nghị';
                break;
            case 'tk_don_hang':
                foreach ($danhSachBaoCao as $r) { $chartLabels[]=$r['TrangThai']; $chartMain[]=(int)$r['SoDonHang']; }
                $chartMainLabel = 'Số Đơn Hàng';
                break;
            case 'tk_nha_cc':
                foreach ($danhSachBaoCao as $r) { $chartLabels[]=$r['TenNhaCungCap']; $chartMain[]=(int)$r['SoDonHang']; }
                $chartMainLabel = 'Số Đơn Hàng';
                break;
            case 'tk_du_an':
                foreach ($danhSachBaoCao as $r) { $chartLabels[]=$r['TrangThaiDA']; $chartMain[]=(int)$r['SoDuAn']; }
                $chartMainLabel = 'Số Dự Án';
                break;
        }
        $total = array_sum($chartMain) ?: 1;
        $jsLabels   = json_encode($chartLabels, JSON_UNESCAPED_UNICODE);
        $jsMain     = json_encode($chartMain);
        $jsSub      = json_encode($chartSub);
        $jsSub2     = json_encode($chartSub2);
        $jsColors   = json_encode(array_slice($chartColors,0,count($chartMain)));
        $jsMainLbl  = json_encode($chartMainLabel, JSON_UNESCAPED_UNICODE);
        $jsSubLbl   = json_encode($chartSubLabel,  JSON_UNESCAPED_UNICODE);
        $jsSub2Lbl  = json_encode($chartSub2Label, JSON_UNESCAPED_UNICODE);
        $jsShowSub  = $showSubSeries  ? 'true' : 'false';
        $jsShowSub2 = $showSub2Series ? 'true' : 'false';
        $topVal = $chartMain ? max($chartMain) : 1;
        ?>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

        <div style="padding:20px;border-top:2px solid #f0f8f0;">
            <!-- Tiêu đề khu biểu đồ -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
                <div style="font-size:14px;font-weight:800;color:#1b5e20;display:flex;align-items:center;gap:8px;">
                    <div style="width:4px;height:20px;background:linear-gradient(180deg,#2e7d32,#66bb6a);border-radius:2px;"></div>
                    Phân Tích Biểu Đồ
                </div>
                <div style="display:flex;gap:8px;">
                    <button onclick="switchChart('bar')" id="btnBar"
                        style="padding:5px 14px;border-radius:20px;border:2px solid #2e7d32;background:#2e7d32;color:#fff;font-size:12px;font-weight:700;cursor:pointer;transition:all.15s;">
                        <i class="fas fa-chart-bar mr-1"></i>Cột
                    </button>
                    <button onclick="switchChart('line')" id="btnLine"
                        style="padding:5px 14px;border-radius:20px;border:2px solid #2e7d32;background:#fff;color:#2e7d32;font-size:12px;font-weight:700;cursor:pointer;transition:all.15s;">
                        <i class="fas fa-chart-line mr-1"></i>Đường
                    </button>
                    <button onclick="switchChart('doughnut')" id="btnDoughnut"
                        style="padding:5px 14px;border-radius:20px;border:2px solid #2e7d32;background:#fff;color:#2e7d32;font-size:12px;font-weight:700;cursor:pointer;transition:all.15s;">
                        <i class="fas fa-chart-pie mr-1"></i>Tròn
                    </button>
                </div>
            </div>

            <!-- KPI summary strip -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:20px;">
                <?php
                $kpiColors = ['#2e7d32','#1565c0','#f57c00','#6a1b9a','#004d40','#c62828','#00838f','#558b2f'];
                foreach ($danhSachBaoCao as $ki => $row):
                    $lbl = $chartLabels[$ki] ?? '';
                    $val = $chartMain[$ki] ?? 0;
                    $pct = round($val / $total * 100);
                    $col = $kpiColors[$ki % count($kpiColors)];
                ?>
                <div style="background:#fff;border-radius:10px;padding:12px 14px;border-left:3px solid <?= $col ?>;box-shadow:0 1px 6px rgba(0,0,0,.06);">
                    <div style="font-size:11px;color:#888;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= h($lbl) ?>"><?= h(mb_substr($lbl,0,18)) ?></div>
                    <div style="font-size:22px;font-weight:800;color:<?= $col ?>;line-height:1.2;"><?= number_format($val) ?></div>
                    <div style="height:3px;background:#f0f0f0;border-radius:2px;margin-top:6px;">
                        <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:2px;transition:width .6s;"></div>
                    </div>
                    <div style="font-size:10px;color:#aaa;margin-top:3px;"><?= $pct ?>% tổng</div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Charts grid -->
            <div>
                <!-- Main chart -->
                <div style="background:#fafffe;border-radius:12px;padding:20px;border:1px solid #e8f5e9;position:relative;">
                    <canvas id="chartMain" style="max-height:350px;"></canvas>
                </div>
            </div>
        </div>

        <script>
        (function(){
            var labels  = <?= $jsLabels ?>;
            var main    = <?= $jsMain ?>;
            var sub     = <?= $jsSub ?>;
            var sub2    = <?= $jsSub2 ?>;
            var colors  = <?= $jsColors ?>;
            var showSub  = <?= $jsShowSub ?>;
            var showSub2 = <?= $jsShowSub2 ?>;
            var mainLbl  = <?= $jsMainLbl ?>;
            var subLbl   = <?= $jsSubLbl ?>;
            var sub2Lbl  = <?= $jsSub2Lbl ?>;

            var colorsAlpha = colors.map(function(c){ return c + '33'; });
            var GREEN = '#2e7d32', BLUE = '#1565c0', RED = '#c62828';

            var currentType = 'bar';
            var mainChart;

            function buildDatasets(type) {
                if (type === 'doughnut') {
                    return [{
                        data: main, backgroundColor: colors,
                        borderColor: '#fff', borderWidth: 3, hoverOffset: 8,
                    }];
                }
                var ds = [{
                    label: mainLbl, data: main,
                    backgroundColor: type === 'bar' ? (showSub ? GREEN : colors) : 'transparent',
                    borderColor: type === 'bar' ? (showSub ? GREEN : colors) : GREEN,
                    borderWidth: 2, borderRadius: type === 'bar' ? 6 : 0,
                    fill: type === 'line', tension: 0.4, pointRadius: 4, pointBackgroundColor: GREEN,
                }];
                if (showSub) ds.push({
                    label: subLbl, data: sub,
                    backgroundColor: type === 'bar' ? BLUE : 'transparent',
                    borderColor: BLUE, borderWidth: 2, borderRadius: type === 'bar' ? 6 : 0,
                    fill: false, tension: 0.4, pointRadius: 3, pointBackgroundColor: BLUE,
                });
                if (showSub2) ds.push({
                    label: sub2Lbl, data: sub2,
                    backgroundColor: type === 'bar' ? RED : 'transparent',
                    borderColor: RED, borderWidth: 2, borderRadius: type === 'bar' ? 6 : 0,
                    fill: false, tension: 0.4, pointRadius: 3, pointBackgroundColor: RED,
                });
                return ds;
            }

            function buildOptions(type) {
                var isDoughnut = type === 'doughnut';
                return {
                    responsive: true, maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: isDoughnut || showSub,
                            position: isDoughnut ? 'right' : 'top',
                            labels: { font: { size: 11 }, padding: 10 }
                        },
                        tooltip: {
                            callbacks: isDoughnut ? {
                                label: function(ctx) {
                                    var t = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
                                    var p = t>0?Math.round(ctx.parsed/t*100):0;
                                    return ' '+ctx.label+': '+ctx.parsed+' ('+p+'%)';
                                }
                            } : {}
                        }
                    },
                    scales: isDoughnut ? {} : {
                        y: { beginAtZero:true, ticks:{precision:0}, grid:{color:'#f0f0f0'} },
                        x: { grid:{display:false} }
                    },
                    animation: { duration: 600 }
                };
            }

            function createMain(type) {
                var ctx = document.getElementById('chartMain').getContext('2d');
                if (mainChart) mainChart.destroy();
                mainChart = new Chart(ctx, {
                    type: type === 'line' ? 'line' : (type === 'doughnut' ? 'doughnut' : 'bar'),
                    data: { labels: labels, datasets: buildDatasets(type) },
                    options: buildOptions(type)
                });
            }

            window.switchChart = function(type) {
                currentType = type;
                createMain(type);
                ['btnBar','btnLine','btnDoughnut'].forEach(function(id){
                    var el = document.getElementById(id);
                    if (!el) return;
                    var t = id.replace('btn','').toLowerCase();
                    var active = t === type;
                    el.style.background = active ? '#2e7d32' : '#fff';
                    el.style.color      = active ? '#fff' : '#2e7d32';
                });
            };

            // Init main chart
            createMain('bar');

        })();
        </script>
        <?php endif; // isThongKe ?>

        <!-- BƯỚC 4 – XUẤT FILE -->
        <div class="export-bar">
            <span class="ex-lbl"><i class="fas fa-download mr-1"></i>Xuất file <?= $isThongKe ? 'thống kê' : 'báo cáo' ?>:</span>
            <a href="?<?= $baseParams ?>&action=export&format=excel" class="btn btn-sm btn-success">
                <i class="fas fa-file-excel mr-1"></i>Xuất Excel
            </a>
            <a href="?<?= $baseParams ?>&action=export&format=pdf" class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf mr-1"></i>Xuất PDF
            </a>
            <span style="font-size:11px;color:#bbb;margin-left:4px;">
                <i class="fas fa-info-circle mr-1"></i>PDF sẽ mở hộp thoại in — chọn "Save as PDF"
            </span>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php endif; // xemBC ?>
<?php endif; // loaiBaoCao isset ?>

</div><!-- /.bc-wrap -->

<?php include __DIR__ . '/../app/Views/layouts/footer.php'; ?>
