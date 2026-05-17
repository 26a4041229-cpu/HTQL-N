<?php
/**
 * DuAnController - Xử lý các action liên quan đến Dự Án
 * Yêu cầu 1 & 2: Xóa dự án với popup chuyên nghiệp (không dùng confirm mặc định)
 * Yêu cầu 3: Tích hợp thông báo khi tạo/cập nhật dự án
 */
class DuAnController extends Controller {

    private DuAnModel $model;
    private NotificationModel $notifModel;
    private NhanVienModel $nvModel;

    public function __construct() {
        $this->model      = new DuAnModel();
        $this->notifModel = new NotificationModel();
        $this->nvModel    = new NhanVienModel();
    }

    /** Export Excel */
    private function exportExcel(array $list): void {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="DanhSachDuAn_' . date('Ymd_His') . '.xls"');
        header('Cache-Control: max-age=0');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        echo "<table border='1'>\n";
        echo "<tr style='background:#2e7d32;color:#fff;font-weight:bold;'>";
        foreach (['Mã DA','Tên Dự Án','Loại','Quy Mô','Chủ Đầu Tư','Địa Điểm','Ngày Bắt Đầu','Ngày Bàn Giao','Trạng Thái','NV Phụ Trách','Số Đề Nghị'] as $col) {
            echo "<th>$col</th>";
        }
        echo "</tr>\n";
        foreach ($list as $da) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($da['MaDuAn'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['TenDuAn'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['LoaiDuAn'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['QuyMo'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['TenChuDauTu'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['DiaDiem'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['NgayBatDau'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['NgayBanGiao'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['TrangThai'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($da['TenNVPhuTrach'] ?? '') . "</td>";
            echo "<td>" . (int)($da['SoDeNghi'] ?? 0) . "</td>";
            echo "</tr>\n";
        }
        echo "</table>";
        exit;
    }

    /** GET /pages/du_an.php */
    public function index(): void {
        $this->requireRole(['admin','kinh_doanh','ky_su','thu_ky','mua_hang']);

        $filters = [
            'search'     => trim($_GET['search'] ?? ''),
            'status'     => $_GET['status'] ?? '',
            'time_range' => $_GET['time_range'] ?? '',
            'cdt'        => $_GET['cdt'] ?? '',
            'tu_ngay'    => $_GET['tu_ngay'] ?? '',
            'den_ngay'   => $_GET['den_ngay'] ?? '',
        ];

        $list    = $this->model->getList($filters);
        $cdtList = Database::getInstance()->fetchAll("SELECT MaChuDauTu, TenChuDauTu FROM ChuDauTu ORDER BY TenChuDauTu");
        $flash   = Session::getFlash();
        $user    = Auth::user();

        // Export Excel
        if (!empty($_GET['export']) && $_GET['export'] === 'excel') {
            $this->exportExcel($list);
            return;
        }

        $this->view('du_an/index', compact('list', 'filters', 'cdtList', 'flash', 'user'));
    }

    /** POST /pages/du_an.php?action=delete – AJAX JSON (Yêu cầu 1 & 2) */
    public function delete(): void {
        $this->requireRole(['admin','kinh_doanh']);

        $id     = trim($this->post('id'));
        $result = $this->model->delete($id);

        // Yêu cầu 2: nếu có đề nghị, canDelete = false → view ẩn nút xác nhận xóa
        $this->json($result);
    }

    /** POST /pages/du_an_form.php – tạo/sửa */
    public function save(): void {
        if (!Auth::canWrite('du_an')) {
            Session::setFlash('danger', 'Bạn không có quyền thực hiện thao tác này!');
            $this->redirect(BASE_URL . '/pages/du_an.php');
        }

        $id       = trim($this->post('id'));
        $isEdit   = !empty($id);
        $data     = $_POST;
        $user     = Auth::user();
        $data['MaNhanVienTao'] = $user['MaNhanVien'];

        // Validate
        if (empty($data['TenDuAn'])) {
            Session::setFlash('danger', 'Tên dự án không được để trống!');
            $this->redirect(BASE_URL . '/pages/du_an_form.php' . ($isEdit ? "?id={$id}" : ''));
        }

        // Check trùng tên
        $sql    = "SELECT COUNT(*) as cnt FROM DuAn WHERE TenDuAn = ?";
        $params = [$data['TenDuAn']];
        if ($isEdit) { $sql .= " AND MaDuAn != ?"; $params[] = $id; }
        $dup = Database::getInstance()->fetchOne($sql, $params);
        if (($dup['cnt'] ?? 0) > 0) {
            Session::setFlash('danger', 'Tên dự án "' . $data['TenDuAn'] . '" đã tồn tại. Vui lòng chọn tên khác!');
            $this->redirect(BASE_URL . '/pages/du_an_form.php' . ($isEdit ? "?id={$id}" : ''));
        }

        // Validate ngày bắt đầu < ngày bàn giao
        if (!empty($data['NgayBatDau']) && !empty($data['NgayBanGiao'])) {
            if (strtotime($data['NgayBatDau']) >= strtotime($data['NgayBanGiao'])) {
                Session::setFlash('danger', 'Ngày bàn giao phải sau ngày bắt đầu!');
                $this->redirect(BASE_URL . '/pages/du_an_form.php' . ($isEdit ? "?id={$id}" : ''));
            }
        }

        // Khi tạo mới: trạng thái mặc định là "Mới tạo"
        if (!$isEdit) {
            $data['TrangThai'] = 'Mới tạo';
        }

        if ($isEdit) {
            $this->model->update($id, $data);
            $maDuAn = $id;
        } else {
            $maDuAn = $this->model->create($data);
        }

        // Gán nhân viên phụ trách
        $maNVPhuTrach = trim($this->post('MaNVPhuTrach'));
        if ($maNVPhuTrach) {
            $this->model->setPhuTrach($maDuAn, $maNVPhuTrach);

            // Yêu cầu 3: Gửi thông báo cho nhân viên được phân công
            if (!$isEdit) {
                $this->notifModel->notifyDuAnCreated(
                    $maDuAn,
                    $data['TenDuAn'],
                    $user['MaNhanVien'],
                    $user['TenNhanVien'],
                    $maNVPhuTrach
                );
            }
        }

        // Upload file
        if (!empty($_FILES['files']['name'][0])) {
            $allowedExt = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','zip'];
            foreach ($_FILES['files']['name'] as $i => $fname) {
                if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt)) continue;
                $newName = 'duan_' . $maDuAn . '_' . time() . '_' . $i . '.' . $ext;
                if (move_uploaded_file($_FILES['files']['tmp_name'][$i], UPLOAD_PATH . $newName)) {
                    Database::getInstance()->execute("
                        INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
                        VALUES ('Dự Án', ?, ?, 'duan', ?, ?)
                    ", [$fname, 'uploads/' . $newName, $maDuAn, $user['MaNhanVien']]);
                }
            }
        }

        Session::setFlash('success', $isEdit ? 'Đã cập nhật dự án thành công!' : 'Đã tạo dự án mới thành công!');
        $this->redirect(BASE_URL . '/pages/du_an.php');
    }

    /** GET /pages/du_an_form.php */
    public function form(): void {
        if (!Auth::canWrite('du_an')) {
            Session::setFlash('danger', 'Bạn không có quyền tạo/sửa dự án!');
            $this->redirect(BASE_URL . '/pages/du_an.php');
        }

        $id      = trim($this->get('id'));
        $da      = $id ? $this->model->findById($id) : null;
        $taiLieu = [];
        if ($id) {
            $taiLieu = Database::getInstance()->fetchAll(
                "SELECT * FROM TaiLieu WHERE LoaiLienKet='duan' AND MaLienKet=? ORDER BY NgayUpload DESC", [$id]
            );
        }
        // Enrich $da with CDT name for the search input
        if ($da && !empty($da['MaChuDauTu'])) {
            $cdt = Database::getInstance()->fetchOne("SELECT TenChuDauTu FROM ChuDauTu WHERE MaChuDauTu=?", [$da['MaChuDauTu']]);
            if ($cdt) $da['TenChuDauTu'] = $cdt['TenChuDauTu'];
        }
        if (!$da) $da = [];
        $nvList  = $this->nvModel->getAll();
        $cdtList = Database::getInstance()->fetchAll("SELECT * FROM ChuDauTu ORDER BY TenChuDauTu");
        $flash   = Session::getFlash();
        $user    = Auth::user();

        $this->view('du_an/form', compact('da', 'nvList', 'cdtList', 'flash', 'user', 'id', 'taiLieu'));
    }

    /** GET /pages/du_an_detail.php – AJAX */
    public function detail(): void {
        $this->requireLogin();
        $id = $this->get('id');
        $da = $this->model->findById($id);
        if (!$da) {
            echo '<div class="alert alert-danger">Không tìm thấy dự án!</div>';
            return;
        }
        $taiLieu = Database::getInstance()->fetchAll(
            "SELECT * FROM TaiLieu WHERE LoaiLienKet='duan' AND MaLienKet=?", [$id]
        );
        $this->view('du_an/detail', compact('da', 'taiLieu'));
    }
}
