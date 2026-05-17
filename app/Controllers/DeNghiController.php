<?php
/**
 * DeNghiController
 * Yêu cầu 3: Thông báo khi thêm/sửa/đổi trạng thái đề nghị
 * Yêu cầu 7: Tìm kiếm nhân viên dropdown
 * Yêu cầu 8: Upload file đính kèm
 */
class DeNghiController extends Controller {

    private DeNghiModel $model;
    private NotificationModel $notifModel;
    private NhanVienModel $nvModel;

    public function __construct() {
        $this->model      = new DeNghiModel();
        $this->notifModel = new NotificationModel();
        $this->nvModel    = new NhanVienModel();
    }

    /** GET /pages/de_nghi.php */
    public function index(): void {
        $this->requireLogin();

        $user    = Auth::user();
        $filters = [
            'search'   => trim($_GET['search'] ?? ''),
            'status'   => $_GET['status'] ?? '',
            'du_an'    => $_GET['du_an'] ?? '',
            'tu_ngay'  => $_GET['tu_ngay'] ?? '',
            'den_ngay' => $_GET['den_ngay'] ?? '',
        ];

        // Kỹ sư chỉ thấy đề nghị của mình
        $maNVKySu = ($user['VaiTro'] === 'ky_su') ? $user['MaNhanVien'] : null;
        $list     = $this->model->getList($filters, $maNVKySu);
        $duanList = Database::getInstance()->fetchAll("SELECT MaDuAn, TenDuAn FROM DuAn ORDER BY TenDuAn");
        $flash    = Session::getFlash();

        // Export Excel
        if (!empty($_GET['export']) && $_GET['export'] === 'excel') {
            $this->exportExcelDeNghi($list);
            return;
        }

        $this->view('de_nghi/index', compact('list', 'filters', 'duanList', 'flash', 'user'));
    }

    /** Export Excel đề nghị */
    private function exportExcelDeNghi(array $list): void {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="DeNghi_' . date('Ymd_His') . '.xls"');
        echo "\xEF\xBB\xBF";
        echo "<table border='1'><tr style='background:#1b5e20;color:#fff;font-weight:bold;'>
            <th>Số ĐN</th><th>Tên Đề Nghị</th><th>Dự Án</th><th>Kỹ Sư</th>
            <th>Ngày Tạo</th><th>Ngày Cần</th><th>Vật Tư</th><th>Trạng Thái</th></tr>\n";
        foreach ($list as $dn) {
            echo "<tr>"
               . "<td>" . htmlspecialchars($dn['SoDeNghi'] ?? $dn['MaDeNghi']) . "</td>"
               . "<td>" . htmlspecialchars($dn['TenDeNghi']) . "</td>"
               . "<td>" . htmlspecialchars($dn['TenDuAn'] ?? '') . "</td>"
               . "<td>" . htmlspecialchars($dn['TenKySu'] ?? '') . "</td>"
               . "<td>" . htmlspecialchars($dn['NgayTao'] ?? '') . "</td>"
               . "<td>" . htmlspecialchars($dn['NgayCan'] ?? '') . "</td>"
               . "<td>" . (int)($dn['SoVatTu'] ?? 0) . "</td>"
               . "<td>" . htmlspecialchars($dn['TrangThai']) . "</td>"
               . "</tr>\n";
        }
        echo "</table>";
        exit;
    }

    /** GET /pages/de_nghi_form.php */
    public function form(): void {
        if (!Auth::canWrite('de_nghi')) {
            Session::setFlash('danger', 'Bạn không có quyền tạo/sửa đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
        }

        $id      = trim($this->get('id'));
        $dn      = $id ? $this->model->findById($id) : null;
        $vtList  = $id ? $this->model->getVatTu($id) : [];
        $taiLieu = $id ? $this->model->getTaiLieu($id) : [];
        $nvList  = $this->nvModel->getAll();
        $duanList= Database::getInstance()->fetchAll("SELECT MaDuAn, TenDuAn FROM DuAn WHERE TrangThai IN ('Mới tạo', 'Đang triển khai') ORDER BY TenDuAn");
        $allVatTu= Database::getInstance()->fetchAll("SELECT * FROM VatTu ORDER BY TenVatTu");
        $flash   = Session::getFlash();
        $user    = Auth::user();

        $this->view('de_nghi/form', compact('dn','vtList','taiLieu','nvList','duanList','allVatTu','flash','user','id'));
    }

    /** POST /pages/de_nghi_form.php */
    public function save(): void {
        if (!Auth::canWrite('de_nghi')) {
            Session::setFlash('danger', 'Bạn không có quyền thực hiện thao tác này!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
        }

        $id     = trim($this->post('id'));
        $isEdit = !empty($id);
        $data   = $_POST;
        $user   = Auth::user();

        if (empty($data['TenDeNghi']) || empty($data['MaDuAn'])) {
            Session::setFlash('danger', 'Vui lòng điền đầy đủ thông tin bắt buộc!');
            $this->redirect(BASE_URL . '/pages/de_nghi_form.php' . ($isEdit ? "?id={$id}" : ''));
        }

        // Kiểm tra trạng thái dự án - không cho phép tạo đề nghị với dự án Tạm dừng
        if (!$isEdit && !empty($data['MaDuAn'])) {
            $duAn = Database::getInstance()->fetchOne("SELECT TrangThai, TenDuAn FROM DuAn WHERE MaDuAn=?", [$data['MaDuAn']]);
            if ($duAn && $duAn['TrangThai'] === 'Tạm dừng') {
                Session::setFlash('danger', 'Không thể tạo đề nghị cho dự án <strong>"' . h($duAn['TenDuAn']) . '"</strong> đang ở trạng thái <strong>Tạm dừng</strong>!');
                $this->redirect(BASE_URL . '/pages/de_nghi_form.php');
            }
        }

        if ($isEdit) {
            $dnOld = $this->model->findById($id);
            $this->model->update($id, $data);
            $maDeNghi = $id;

            // Yêu cầu 3: Thông báo khi chỉnh sửa
            $this->notifModel->notifyDeNghiUpdated(
                $maDeNghi, $data['TenDeNghi'],
                $user['MaNhanVien'], $user['TenNhanVien'],
                $dnOld['MaNhanVien'], $dnOld['MaNVTaoDuAn'] ?? null
            );
        } else {
            $data['MaNhanVien'] = $user['MaNhanVien'];
            $maDeNghi = $this->model->create($data);

            // Cập nhật trạng thái dự án thành "Đang triển khai" khi có đề nghị mới
            Database::getInstance()->execute("UPDATE DuAn SET TrangThai = 'Đang triển khai' WHERE MaDuAn = ?", [$data['MaDuAn']]);

            // Yêu cầu 3: Thông báo khi tạo đề nghị mới
            $duAn = Database::getInstance()->fetchOne(
                "SELECT TenDuAn, MaNhanVienTao FROM DuAn WHERE MaDuAn=?", [$data['MaDuAn']]
            );
            if ($duAn) {
                $this->notifModel->notifyDeNghiCreated(
                    $maDeNghi, $data['TenDeNghi'],
                    $data['MaDuAn'], $duAn['TenDuAn'],
                    $user['MaNhanVien'], $user['TenNhanVien'],
                    $duAn['MaNhanVienTao']
                );
            }
        }

        // Lưu vật tư
        $vatTuData = [];
        $maVatTuArr   = $_POST['MaVatTu']    ?? [];
        $soLuongArr   = $_POST['SoLuong']    ?? [];
        $dvtArr       = $_POST['DonViTinh']  ?? [];
        $thongSoArr   = $_POST['ThongSoKyThuat'] ?? [];
        $xuatXuArr    = $_POST['XuatXu']     ?? [];
        $hangArr      = $_POST['Hang']       ?? [];
        $ghiChuVTArr  = $_POST['GhiChuVT']   ?? [];
        $ngayCanVTArr = $_POST['NgayCanVT']  ?? [];

        foreach ($maVatTuArr as $i => $maVT) {
            if (!$maVT) continue;
            $vatTuData[] = [
                'MaVatTu'          => $maVT,
                'SoLuong'          => $soLuongArr[$i]  ?? 1,
                'DonViTinh'        => $dvtArr[$i]       ?? null,
                'ThongSoKyThuat'   => $thongSoArr[$i]  ?? null,
                'XuatXu'           => $xuatXuArr[$i]   ?? null,
                'Hang'             => $hangArr[$i]      ?? null,
                'GhiChu'           => $ghiChuVTArr[$i] ?? null,
                'NgayCan'          => $ngayCanVTArr[$i] ?? null,
            ];
        }
        $this->model->saveVatTu($maDeNghi, $vatTuData);

        // Yêu cầu 8: Upload file đính kèm
        if (!empty($_FILES['files']['name'][0])) {
            $this->model->saveTaiLieu($maDeNghi, $_FILES['files'], $user['MaNhanVien']);
        }

        Session::setFlash('success', $isEdit ? 'Đã cập nhật đề nghị thành công!' : 'Đã tạo đề nghị mới thành công!');
        $this->redirect(BASE_URL . '/pages/de_nghi.php');
    }

    /** POST /pages/de_nghi.php?action=update_status – Thư ký cập nhật trạng thái */
    public function updateStatus(): void {
        $this->requireRole(['admin','thu_ky']);

        $id        = trim($this->post('id'));
        $trangThai = trim($this->post('status'));
        $ghiChu    = trim($this->post('ghi_chu', ''));
        $user      = Auth::user();

        $allowed = ['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'];
        if (!in_array($trangThai, $allowed)) {
            Session::setFlash('danger', 'Trạng thái không hợp lệ!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
            return;
        }

        if ($trangThai === 'Đã duyệt' && empty($_FILES['file_kiem_duyet']['name'])) {
            Session::setFlash('danger', 'Bắt buộc phải tải lên file đính kèm khi chuyển sang trạng thái Đã duyệt!');
            $redirectTab = in_array($user['VaiTro'], ['thu_ky','admin']) ? '?tab=kiem_duyet' : '';
            $this->redirect(BASE_URL . '/pages/de_nghi.php' . $redirectTab);
            return;
        }

        $dn = $this->model->findById($id);
        if (!$dn) {
            Session::setFlash('danger', 'Không tìm thấy đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
        }

        $this->model->updateStatus($id, $trangThai, $ghiChu ?: null);

        // Upload file kiểm duyệt nếu có
        if (!empty($_FILES['file_kiem_duyet']['name'])) {
            $uploadDir = __DIR__ . '/../../uploads/kiem_duyet/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext      = pathinfo($_FILES['file_kiem_duyet']['name'], PATHINFO_EXTENSION);
            $fileName = $id . '_' . $trangThai . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['file_kiem_duyet']['tmp_name'], $uploadDir . $fileName);
        }

        // Yêu cầu 3: Thông báo thay đổi trạng thái
        $this->notifModel->notifyDeNghiStatusChanged(
            $id, $dn['TenDeNghi'], $trangThai,
            $user['MaNhanVien'], $user['TenNhanVien'],
            $dn['MaNhanVien'], $dn['MaNVTaoDuAn'] ?? null
        );

        Session::setFlash('success', 'Đã cập nhật trạng thái: <strong>' . h($trangThai) . '</strong>');
        // Thư ký redirect về tab kiem_duyet
        $redirectTab = in_array($user['VaiTro'], ['thu_ky','admin']) ? '?tab=kiem_duyet' : '';
        $this->redirect(BASE_URL . '/pages/de_nghi.php' . $redirectTab);
    }

    /** GET /pages/de_nghi_detail.php – Xem chi tiết */
    public function detail(): void {
        $this->requireLogin();

        $id      = $this->get('id');
        $dn      = $this->model->findById($id);
        if (!$dn) {
            Session::setFlash('danger', 'Không tìm thấy đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
        }
        $vtList  = $this->model->getVatTu($id);
        $taiLieu = $this->model->getTaiLieu($id);
        $user    = Auth::user();
        $flash   = Session::getFlash();
        $db      = Database::getInstance();

        $this->view('de_nghi/detail', compact('dn','vtList','taiLieu','user','flash','db'));
    }

    /** POST /pages/de_nghi.php?action=upload_file_ky - Thư ký upload file đã ký */
    public function uploadFileKy(): void {
        $this->requireRole(['admin','thu_ky']);
        $id = trim($this->post('id'));
        if (empty($id)) {
            Session::setFlash('danger', 'Thiếu mã đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        if (empty($_FILES['file_ky']['name'])) {
            Session::setFlash('danger', 'Vui lòng chọn file để upload!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        $file     = $_FILES['file_ky'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['pdf','doc','docx','jpg','jpeg','png'];
        if (!in_array($ext, $allowed)) {
            Session::setFlash('danger', 'Định dạng file không được hỗ trợ! Chỉ chấp nhận: PDF, Word, ảnh.');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            Session::setFlash('danger', 'File vượt quá giới hạn 10MB!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        $newName = 'signed_' . $id . '_' . date('YmdHis') . '.' . $ext;
        $dest    = __DIR__ . '/../../uploads/' . $newName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Session::setFlash('danger', 'Upload thất bại, vui lòng thử lại!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        $db = Database::getInstance();
        // Lưu vào bảng TaiLieu (dùng chung toàn hệ thống)
        $db->query(
            "INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
             VALUES ('File Ký', ?, ?, 'de_nghi_ky', ?, ?)",
            [$file['name'], 'uploads/' . $newName, $id, Auth::user()['MaNhanVien']]
        );

        // Tự động cập nhật trạng thái → Đã duyệt
        $db->query("UPDATE DeNghi SET TrangThai = 'Đã duyệt' WHERE MaDeNghi = ?", [$id]);

        Session::setFlash('success', 'Upload file đã ký thành công! Trạng thái đã cập nhật thành <strong>Đã duyệt</strong>.');
        $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
    }

    /** POST /pages/de_nghi.php?action=attach_document */
    public function attachDocument(): void {
        $this->requireRole(['admin','thu_ky']);
        $id      = trim($this->post('id'));
        $status  = trim($this->post('status')) ?: null;
        $ghiChu  = trim($this->post('ghi_chu', ''));

        if (empty($id)) {
            Session::setFlash('danger', 'Thiếu mã đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        if (empty($_FILES['file_tai_lieu']['name'])) {
            Session::setFlash('danger', 'Vui lòng chọn tài liệu để đính kèm!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        $file    = $_FILES['file_tai_lieu'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','zip'];
        if (!in_array($ext, $allowed)) {
            Session::setFlash('danger', 'Định dạng file không được hỗ trợ! Chỉ chấp nhận: PDF, Word, Excel, ảnh, ZIP.');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            Session::setFlash('danger', 'File vượt quá giới hạn 10MB!');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        if ($this->model->taiLieuExists($id, $file['name'], 'de_nghi')) {
            Session::setFlash('danger', 'Tài liệu đã tồn tại trong đề nghị. Vui lòng chọn file khác.');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
        }

        $result = $this->model->saveTaiLieu($id, [
            'name'     => [$file['name']],
            'tmp_name' => [$file['tmp_name']],
            'type'     => [$file['type']],
            'error'    => [$file['error']],
            'size'     => [$file['size']],
        ], Auth::user()['MaNhanVien'], 'de_nghi');

        if (!empty($result['duplicates'])) {
            Session::setFlash('danger', 'Tài liệu đã tồn tại và không được lưu lại.');
            $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
            return;
        }

        if ($status !== null) {
            $allowedStatus = ['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'];
            if (!in_array($status, $allowedStatus)) {
                Session::setFlash('danger', 'Trạng thái không hợp lệ!');
                $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
                return;
            }
            $this->model->updateStatus($id, $status, $ghiChu ?: null);
        }

        $message = 'Đã đính kèm tài liệu thành công!';
        if ($status !== null) {
            $message .= ' Trạng thái đề nghị đã được cập nhật thành <strong>' . h($status) . '</strong>.';
        }
        Session::setFlash('success', $message);
        $this->redirect(BASE_URL . '/pages/de_nghi_detail.php?id=' . urlencode($id));
    }

    /** POST /pages/de_nghi.php?action=delete */
    public function delete(): void {
        $this->requireRole(['admin', 'ky_su']);
        
        $id = trim($this->post('id'));
        $dn = $this->model->findById($id);
        
        if (!$dn) {
            Session::setFlash('danger', 'Không tìm thấy đề nghị!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
            return;
        }

        $user = Auth::user();
        if ($user['VaiTro'] === 'ky_su' && $dn['MaNhanVien'] !== $user['MaNhanVien']) {
            Session::setFlash('danger', 'Bạn không có quyền xóa đề nghị của người khác!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
            return;
        }
        
        if ($dn['TrangThai'] !== 'Mới tạo') {
            Session::setFlash('danger', 'Chỉ có thể xóa đề nghị khi ở trạng thái "Mới tạo"!');
            $this->redirect(BASE_URL . '/pages/de_nghi.php');
            return;
        }

        $this->model->delete($id);
        
        Session::setFlash('success', 'Đã xóa đề nghị thành công!');
        $this->redirect(BASE_URL . '/pages/de_nghi.php');
    }

    /** POST /pages/de_nghi.php?action=delete_file */
    public function deleteFile(): void {
        $this->requireRole(['admin','ky_su','thu_ky']);
        $fileId   = (int)$this->post('file_id');
        $maDeNghi = trim($this->post('ma_de_nghi'));
        $this->model->deleteTaiLieu($fileId, $maDeNghi);
        $this->json(['success' => true]);
    }

    /** GET /api/nhan_vien_search.php – Yêu cầu 7: Tìm kiếm nhân viên cho dropdown */
    public function searchNhanVien(): void {
        $this->requireLogin();
        $keyword = trim($this->get('q'));
        $result  = $this->nvModel->search($keyword);
        $this->json($result);
    }
}
