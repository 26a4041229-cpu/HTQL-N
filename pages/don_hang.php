<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();
$user = Auth::user();
$db   = Database::getInstance();

// ── Cập nhật đơn hàng ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    Auth::requireRole(['mua_hang','admin']);
    $id = trim($_POST['MaDonHang'] ?? '');
    $tenDonHang = trim($_POST['TenDonHang'] ?? '');
    $maNhaCungCap = trim($_POST['MaNhaCungCap'] ?? '') ?: null;
    $ngayDat = $_POST['NgayDatHang'] ?? null;
    $ngayGiao = $_POST['NgayGiaoHang'] ?? null;
    $trangThai = $_POST['TrangThai'] ?? 'Mới';
    $ghiChu = trim($_POST['GhiChu'] ?? '');

    if ($id && $tenDonHang) {
        $db->execute(
            "UPDATE DonHang 
             SET TenDonHang = ?, MaNhaCungCap = ?, NgayDatHang = ?, NgayGiaoHang = ?, TrangThai = ?, GhiChu = ?
             WHERE MaDonHang = ?",
            [$tenDonHang, $maNhaCungCap, $ngayDat, $ngayGiao, $trangThai, $ghiChu, $id]
        );

        // Upload nhiều file
        if (!empty($_FILES['TaiLieu']['name'][0])) {
            $uploadDir = UPLOAD_PATH . 'donhang/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $files = $_FILES['TaiLieu'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $filename = time() . '_' . $i . '_' . basename($files['name'][$i]);
                    if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $filename)) {
                        $db->query("
                            INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
                            VALUES ('Đơn hàng', ?, ?, 'don_hang', ?, ?)
                        ", [$files['name'][$i], 'uploads/donhang/' . $filename, $id, $user['MaNhanVien'] ?? null]);
                    }
                }
            }
        }
        Session::setFlash('success', 'Đã cập nhật đơn hàng thành công!');
    } else {
        Session::setFlash('danger', 'Tên đơn hàng không được để trống!');
    }
    header('Location: ' . BASE_URL . '/pages/don_hang.php');
    exit;
}

// ── Tạo đơn hàng từ đề nghị đã duyệt ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'create_from_dn') {
    Auth::requireRole(['mua_hang','admin']);
    $maDeNghi   = trim($_POST['MaDeNghi']       ?? '');
    $tenDonHang = trim($_POST['TenDonHang']      ?? '');
    $ngayDat    = $_POST['NgayDatHang']          ?? date('Y-m-d');
    $ngayGiao   = $_POST['NgayGiaoHang']          ?? null;
    $ghiChu     = trim($_POST['GhiChu']          ?? '');

    if ($maDeNghi && $tenDonHang) {
        $maNCC     = trim($_POST['MaNhaCungCap'] ?? '') ?: null;
        $maDonHang = 'DH' . date('ymd') . strtoupper(substr(uniqid(), -4));
        $db->execute(
            "INSERT INTO DonHang (MaDonHang, TenDonHang, MaDeNghi, MaNhaCungCap, MaNhanVien,
             NgayDatHang, NgayGiaoHang, GhiChu, TrangThai, NgayTao)
             VALUES (?,?,?,?,?,?,?,?,'Mới',NOW())",
            [$maDonHang, $tenDonHang, $maDeNghi, $maNCC, $user['MaNhanVien'],
             $ngayDat, $ngayGiao ?: null, $ghiChu]
        );

        // Upload nhiều file
        if (!empty($_FILES['TaiLieu']['name'][0])) {
            $uploadDir = UPLOAD_PATH . 'donhang/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $files = $_FILES['TaiLieu'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $filename = time() . '_' . $i . '_' . basename($files['name'][$i]);
                    if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $filename)) {
                        $db->query("
                            INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
                            VALUES ('Đơn hàng', ?, ?, 'don_hang', ?, ?)
                        ", [$files['name'][$i], 'uploads/donhang/' . $filename, $maDonHang, $user['MaNhanVien'] ?? null]);
                    }
                }
            }
        }
        Session::setFlash('success', 'Đã tạo đơn hàng <strong>' . h($maDonHang) . '</strong> thành công!');
    } else {
        Session::setFlash('danger', 'Thiếu thông tin để tạo đơn hàng!');
    }
    header('Location: ' . BASE_URL . '/pages/don_hang.php');
    exit;
}

// ── Export Excel ──
if (!empty($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="DonHang_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF";
    echo "<table border='1'><tr style='background:#1b5e20;color:#fff;font-weight:bold;'>
        <th>Mã ĐH</th><th>Tên Đơn Hàng</th><th>Đề Nghị</th><th>NV Mua Hàng</th>
        <th>Ngày Đặt</th><th>Ngày Giao DK</th><th>Trạng Thái</th></tr>\n";
    $expSearch  = trim($_GET['search'] ?? '');
    $expStatus  = $_GET['status'] ?? '';
    $expWhere   = 'WHERE 1=1'; $expParams = [];
    if ($expSearch) { $expWhere .= ' AND (dh.MaDonHang LIKE ? OR dh.TenDonHang LIKE ?)'; $expParams[] = "%$expSearch%"; $expParams[] = "%$expSearch%"; }
    if ($expStatus) { $expWhere .= ' AND dh.TrangThai=?'; $expParams[] = $expStatus; }
    $expList = $db->fetchAll("SELECT dh.*, dn.TenDeNghi, nv.TenNhanVien FROM DonHang dh
        LEFT JOIN DeNghi dn ON dh.MaDeNghi=dn.MaDeNghi
        LEFT JOIN NhanVien nv ON dh.MaNhanVien=nv.MaNhanVien
        $expWhere ORDER BY dh.NgayTao DESC", $expParams) ?: [];
    foreach ($expList as $r) {
        echo "<tr><td>" . htmlspecialchars($r['MaDonHang']) . "</td>"
           . "<td>" . htmlspecialchars($r['TenDonHang']) . "</td>"
           . "<td>" . htmlspecialchars($r['TenDeNghi'] ?? '') . "</td>"
           . "<td>" . htmlspecialchars($r['TenNhanVien'] ?? '') . "</td>"
           . "<td>" . htmlspecialchars($r['NgayDatHang'] ?? '') . "</td>"
           . "<td>" . htmlspecialchars($r['NgayGiaoHang'] ?? '') . "</td>"
           . "<td>" . htmlspecialchars($r['TrangThai'] ?? '') . "</td></tr>\n";
    }
    echo "</table>"; exit;
}

$search   = trim($_GET['search'] ?? '');
$status   = $_GET['status'] ?? '';
$de_nghi  = $_GET['de_nghi'] ?? '';

$where  = 'WHERE 1=1';
$params = [];
if ($search)   { $where .= ' AND (dh.MaDonHang LIKE ? OR dh.TenDonHang LIKE ? OR dn.TenDeNghi LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status)   { $where .= ' AND dh.TrangThai = ?'; $params[] = $status; }
if ($de_nghi)  { $where .= ' AND dh.MaDeNghi = ?'; $params[] = $de_nghi; }

$list = $db->fetchAll("SELECT dh.*, dn.TenDeNghi, nv.TenNhanVien FROM DonHang dh LEFT JOIN DeNghi dn ON dh.MaDeNghi=dn.MaDeNghi LEFT JOIN NhanVien nv ON dh.MaNhanVien=nv.MaNhanVien $where ORDER BY dh.NgayTao DESC", $params) ?: [];

$taiLieuList = $db->fetchAll("SELECT * FROM TaiLieu WHERE LoaiLienKet='don_hang'") ?: [];
$tlMap = [];
foreach ($taiLieuList as $tl) {
    $tlMap[$tl['MaLienKet']][] = $tl;
}
foreach ($list as &$dh) {
    $dh['TaiLieuList'] = $tlMap[$dh['MaDonHang']] ?? [];
    $dh['TaiLieuJson'] = json_encode($dh['TaiLieuList']);
}
unset($dh);

$statuses = $db->fetchAll("SELECT DISTINCT TrangThai FROM DonHang WHERE TrangThai IS NOT NULL ORDER BY TrangThai") ?: [];
$total = count($list);

$listNCC = $db->fetchAll("SELECT MaNhaCungCap, TenNhaCungCap FROM NhaCungCap WHERE TrangThai='Hoạt động' ORDER BY TenNhaCungCap") ?: [];
$pageTitle  = 'Đơn Hàng';
$breadcrumb = [['title' => 'Đơn Hàng', 'url' => '#', 'active' => true]];
$flash      = Session::getFlash();
include __DIR__ . '/../app/Views/layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-shopping-cart"></i> Quản Lý Đơn Hàng</h2>
    <?php if (Auth::canWrite('don_hang')): ?>
    <button class="btn btn-success" id="btnTaoTuDeNghi" type="button">
        <i class="fas fa-file-import mr-1"></i> Tạo từ ĐN đã duyệt
    </button>
    <?php endif; ?>
</div>

<style>
.filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.filter-bar .filter-group{display:flex;flex-direction:column;gap:2px;}
.filter-bar .filter-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
.filter-bar select.form-control,.filter-bar input.form-control{height:36px;font-size:13px;border-radius:6px;border-color:#e2e8f0;}
.filter-bar .btn{height:36px;font-size:13px;white-space:nowrap;}
</style>

<form method="GET">
<div class="filter-bar">
    <div class="filter-group">
        <span class="filter-label">Trạng thái</span>
        <select name="status" class="form-control" style="min-width:165px;">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statuses as $st): ?>
            <option value="<?= h($st['TrangThai']) ?>" <?= $status === $st['TrangThai'] ? 'selected' : '' ?>>
                <?= h($st['TrangThai']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <span class="filter-label">Tìm kiếm</span>
        <input type="text" name="search" class="form-control" style="min-width:220px;"
            placeholder="Mã đơn, tên đơn hàng, đề nghị..."
            value="<?= h($search) ?>">
    </div>
    <div class="filter-group">
        <span class="filter-label">&nbsp;</span>
        <div style="display:flex;gap:6px;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Áp dụng
            </button>
            <a href="<?= BASE_URL ?>/pages/don_hang.php?export=excel&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"
               class="btn btn-success" title="Xuất Excel">
                <i class="fas fa-file-excel"></i> Xuất Excel
            </a>
            <?php if ($search || $status): ?>
            <a href="<?= BASE_URL ?>/pages/don_hang.php" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</form>

<div class="card">
    <div class="card-header">
        <i class="fas fa-shopping-cart"></i> Danh Sách Đơn Hàng
        <span class="badge badge-primary ml-1"><?= $total ?></span>
        <?php if (!Auth::canWrite('don_hang')): ?>
        <span class="badge badge-light ml-2" style="font-size:10px;border:1px solid #dee2e6;"><i class="fas fa-eye mr-1"></i>Chế độ xem</span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($list)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h5>Chưa có đơn hàng nào</h5>
            <p>Đơn hàng sẽ được tạo sau khi đề nghị mua hàng được phê duyệt.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblDonHang">
                <thead>
                    <tr>
                        <th>Mã ĐH</th>
                        <th>Tên Đơn Hàng</th>
                        <th>Đề Nghị Liên Quan</th>
                        <th>Người Phụ Trách</th>
                        <th>Ngày Tạo</th>
                        <th>Trạng Thái</th>
                        <th style="width:120px;text-align:center;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $dh): ?>
                <tr>
                    <td><code style="color:#2e7d32;font-weight:600;"><?= h($dh['MaDonHang']) ?></code></td>
                    <td><strong><?= h($dh['TenDonHang'] ?? '—') ?></strong></td>
                    <td>
                        <?php if ($dh['TenDeNghi']): ?>
                        <span class="badge badge-info" style="font-size:11px;"><?= h($dh['TenDeNghi']) ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= h($dh['TenNhanVien'] ?? '—') ?></td>
                    <td><?= h($dh['NgayTao'] ?? '—') ?></td>
                    <td><?= statusBadge($dh['TrangThai'] ?? 'Mới') ?></td>
                    <td style="text-align:center;">
                        <button class="btn btn-sm btn-outline-success btn-view-dh" title="Xem chi tiết" data-id="<?= h($dh['MaDonHang']) ?>"><i class="fas fa-eye"></i></button>
                        <?php if (Auth::canWrite('don_hang')): ?>
                        <button class="btn btn-sm btn-outline-success btn-edit-dh ml-1" title="Sửa"
                            data-id="<?= h($dh['MaDonHang']) ?>"
                            data-ten="<?= h($dh['TenDonHang']) ?>"
                            data-tt="<?= h($dh['TrangThai']) ?>"
                            data-ncc="<?= h($dh['MaNhaCungCap']) ?>"
                            data-dat="<?= h($dh['NgayDatHang']) ?>"
                            data-giao="<?= h($dh['NgayGiaoHang']) ?>"
                            data-ghi="<?= h($dh['GhiChu']) ?>"
                            data-tailieu='<?= htmlspecialchars($dh['TaiLieuJson'], ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-delete-dh ml-1" data-id="<?= h($dh['MaDonHang']) ?>" title="Xóa"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ══ Modal: Chọn đề nghị đã duyệt ══ -->
<div class="modal fade" id="modalChonDeNghi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(90deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-file-import mr-2"></i>Chọn Đề Nghị Đã Duyệt</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body" style="padding:16px;">
                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text" style="background:#e8f5e9;color:#2e7d32;border-right:0;">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                    <input type="text" id="dnSearchInput" class="form-control"
                        placeholder="Tìm theo tên đề nghị, mã, dự án...">
                </div>
                <div id="dnDuyetList" style="max-height:360px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;">
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-spinner fa-spin fa-2x d-block mb-2"></i>Đang tải...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ Modal: Form tạo đơn hàng ══ -->
<div class="modal fade" id="modalFormDonHang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(90deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-shopping-cart mr-2"></i>Tạo Đơn Hàng Mới</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/don_hang.php?action=create_from_dn" enctype="multipart/form-data">
                <input type="hidden" name="MaDeNghi" id="dhMaDeNghi">
                <div class="modal-body">
                    <!-- Info banner đề nghị được chọn -->
                    <div id="dhDeNghiInfo" class="alert py-2 mb-3"
                         style="background:#e8f5e9;border:1px solid #a5d6a7;border-radius:8px;font-size:13px;display:none;">
                        <i class="fas fa-link mr-1" style="color:#2e7d32;"></i>
                        <span id="dhDeNghiInfoText"></span>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-12">
                            <label><strong>Tên Đơn Hàng</strong> <span class="text-danger">*</span></label>
                            <input type="text" name="TenDonHang" id="dhTenDonHang" class="form-control" required
                                placeholder="Nhập tên đơn hàng...">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Đặt Hàng</label>
                            <input type="date" name="NgayDatHang" class="form-control"
                                value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Giao Hàng Dự Kiến</label>
                            <input type="date" name="NgayGiaoHang" class="form-control">
                        </div>
                        <div class="form-group col-12">
                            <label>Nhà Cung Cấp</label>
                            <select name="MaNhaCungCap" class="form-control custom-select">
                                <option value="">— Chọn sau —</option>
                                <?php foreach($listNCC as $n): ?>
                                <option value="<?= h($n['MaNhaCungCap']) ?>"><?= h($n['TenNhaCungCap']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-12">
                            <label>Ghi Chú</label>
                            <textarea name="GhiChu" class="form-control" rows="2"
                                placeholder="Ghi chú thêm cho đơn hàng..."></textarea>
                        </div>
                        <div class="form-group col-12 mb-0">
                            <label class="font-weight-bold" style="color: #1b5e20;"><i class="fas fa-paperclip"></i> File Đính Kèm</label>
                            <div class="upload-zone text-center p-4 mt-2" id="uploadZoneAdd" style="border: 2px dashed #a5d6a7; border-radius: 8px; background: #fcfcfc; cursor: pointer; transition: all 0.3s;" onclick="if(event.target.tagName !== 'BUTTON') document.getElementById('dhTaiLieuAdd').click();">
                                <input type="file" name="TaiLieu[]" id="dhTaiLieuAdd" class="d-none" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" onchange="addFilesAdd(this.files)">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-2" style="color: #90caf9;"></i>
                                <div style="font-size: 15px; color: #333;">Kéo thả hoặc <span style="color: #2e7d32; text-decoration: underline;">chọn file</span></div>
                                <div style="font-size: 13px; color: #999; margin-top: 5px;">PDF, Word, Excel, Ảnh, ZIP - Tối đa 10MB</div>
                            </div>
                            <div id="newFileListAdd" class="file-list mt-2"></div>
                        </div>
                    </div>

                    <!-- Vật tư từ đề nghị -->
                    <div id="dhVatTuSection" style="display:none;">
                        <hr style="margin:12px 0;">
                        <h6 style="color:#1b5e20;font-weight:700;margin-bottom:8px;">
                            <i class="fas fa-boxes mr-1"></i> Vật Tư Trong Đề Nghị
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                                <thead style="background:#f0fbf0;">
                                    <tr>
                                        <th>#</th><th>Tên Vật Tư</th><th>ĐVT</th>
                                        <th>Số Lượng</th><th>Ghi Chú</th>
                                    </tr>
                                </thead>
                                <tbody id="dhVatTuBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fas fa-save mr-1"></i> Tạo Đơn Hàng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Xem Chi Tiết Đơn Hàng (tất cả role) -->
<div class="modal fade" id="modalDetailDonHang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-info-circle mr-2"></i>Chi Tiết Đơn Hàng</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body" id="detailBodyDH">
                <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>
            </div>
            <div class="modal-footer">
                <?php if (Auth::canWrite('don_hang')): ?>
                <button type="button" class="btn btn-success" id="btnDetailEditDH" style="display:none;"><i class="fas fa-edit mr-1"></i>Sửa Đơn Hàng</button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<?php if (Auth::canWrite('don_hang')): ?>
<!-- Modal Sửa Đơn Hàng -->
<div class="modal fade" id="modalEditDonHang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(90deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Cập Nhật Đơn Hàng</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/don_hang.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="MaDonHang" id="editMaDonHang">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label><strong>Tên Đơn Hàng</strong> <span class="text-danger">*</span></label>
                            <input type="text" name="TenDonHang" id="editTenDonHang" class="form-control" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Trạng Thái</label>
                            <select name="TrangThai" id="editTrangThai" class="form-control">
                                <?php foreach($statuses as $st): ?>
                                <option value="<?= h($st['TrangThai']) ?>"><?= h($st['TrangThai']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-12">
                            <label>Nhà Cung Cấp</label>
                            <select name="MaNhaCungCap" id="editMaNhaCungCap" class="form-control custom-select">
                                <option value="">— Chưa chọn —</option>
                                <?php foreach($listNCC as $n): ?>
                                <option value="<?= h($n['MaNhaCungCap']) ?>"><?= h($n['TenNhaCungCap']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Đặt Hàng</label>
                            <input type="date" name="NgayDatHang" id="editNgayDatHang" class="form-control">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Giao Hàng Dự Kiến</label>
                            <input type="date" name="NgayGiaoHang" id="editNgayGiaoHang" class="form-control">
                        </div>
                        <div class="form-group col-12">
                            <label>Ghi Chú</label>
                            <textarea name="GhiChu" id="editGhiChu" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group col-12 mb-0">
                            <label class="font-weight-bold" style="color: #1b5e20;"><i class="fas fa-paperclip"></i> File Đính Kèm</label>
                            <div id="dhTaiLieuCurrentEdit" class="file-list mb-2"></div>
                            <div class="upload-zone text-center p-4 mt-2" id="uploadZoneEdit" style="border: 2px dashed #a5d6a7; border-radius: 8px; background: #fcfcfc; cursor: pointer; transition: all 0.3s;" onclick="if(event.target.tagName !== 'BUTTON') document.getElementById('dhTaiLieuEdit').click();">
                                <input type="file" name="TaiLieu[]" id="dhTaiLieuEdit" class="d-none" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" onchange="addFilesEdit(this.files)">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-2" style="color: #90caf9;"></i>
                                <div style="font-size: 15px; color: #333;">Kéo thả hoặc <span style="color: #2e7d32; text-decoration: underline;">chọn file</span></div>
                                <div style="font-size: 13px; color: #999; margin-top: 5px;">PDF, Word, Excel, Ảnh, ZIP - Tối đa 10MB</div>
                            </div>
                            <div id="newFileListEdit" class="file-list mt-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fas fa-save mr-1"></i> Lưu Thay Đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
// ── Dùng heredoc để tránh lỗi escape nháy đơn trong JS ──
$baseUrl = BASE_URL;
$todayDate = date('Y-m-d');
$canWriteDonHang = Auth::canWrite('don_hang') ? 'true' : 'false';
$extraJS = <<<JSBLOCK
<script>
// BASE_URL đã được khai báo trong footer.php

$(document).ready(function() {

// ── Mở modal chọn đề nghị ──
$(document).on("click", "#btnTaoTuDeNghi", function() {
    loadDeNghiList("");
    $("#modalChonDeNghi").modal("show");
});

// ── Tìm kiếm real-time ──
var _searchTimer;
$(document).on("input", "#dnSearchInput", function() {
    clearTimeout(_searchTimer);
    var q = $(this).val();
    _searchTimer = setTimeout(function(){ loadDeNghiList(q); }, 300);
});

// ── Load danh sách ĐN đã duyệt ──
function loadDeNghiList(q) {
    var box = document.getElementById("dnDuyetList");
    box.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin fa-2x d-block mb-2"></i>Đang tải...</div>';

    fetch(BASE_URL + "/api/de_nghi_da_duyet.php?q=" + encodeURIComponent(q || ""), {
        credentials: 'include',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text().then(function(text) {
            try {
                return JSON.parse(text);
            } catch(e) {
                console.error('JSON parse error. Response:', text);
                throw new Error('Invalid JSON response from API');
            }
        });
    })
    .then(function(data) {
        if (!data || data.length === 0) {
            box.innerHTML = '<div class="text-center py-5"><i class="fas fa-check-double fa-3x d-block mb-2" style="color:#bbf7d0;"></i><div class="text-muted">Không có đề nghị đã duyệt chưa có đơn hàng</div></div>';
            return;
        }

        box.innerHTML = data.map(function(dn, i) {
            var bgRow = i % 2 === 0 ? '#fff' : '#f9fafb';
            return '<div class="dn-item"'
                + ' data-id="' + dn.MaDeNghi + '"'
                + ' data-ten="' + encodeURIComponent(dn.TenDeNghi) + '"'
                + ' data-duan="' + encodeURIComponent(dn.TenDuAn || '') + '"'
                + ' data-soluong="' + dn.SoVatTu + '"'
                + ' style="padding:12px 14px;border-bottom:1px solid #f1f5f9;cursor:pointer;'
                + 'background:' + bgRow + ';transition:background .12s;'
                + 'display:flex;align-items:center;gap:12px;"'
                + ' onmouseenter="this.style.background=&#39;#f0fbf0&#39;"'
                + ' onmouseleave="this.style.background=&#39;' + bgRow + '&#39;"">'
                + '<i class="fas fa-file-check" style="color:#2e7d32;flex-shrink:0;"></i>'
                + '<div style="flex:1;">'
                + '<div style="font-weight:700;font-size:13px;">' + dn.TenDeNghi + '</div>'
                + '<div style="font-size:11px;color:#888;">' + (dn.TenDuAn || '—') + ' &nbsp;·&nbsp; ' + dn.SoVatTu + ' vật tư</div>'
                + '</div>'
                + '<span style="background:#e8f5e9;color:#2e7d32;font-size:11px;padding:2px 8px;'
                + 'border-radius:10px;white-space:nowrap;font-weight:600;">' + dn.SoDeNghi + '</span>'
                + '</div>';
        }).join("");

        box.querySelectorAll(".dn-item").forEach(function(el) {
            el.addEventListener("click", function() {
                selectDeNghi(
                    this.dataset.id,
                    decodeURIComponent(this.dataset.ten),
                    decodeURIComponent(this.dataset.duan),
                    this.dataset.soluong
                );
            });
        });
    })
    .catch(function(err) {
        console.error('API Error:', err);
        box.innerHTML = '<div class="alert alert-danger m-3" style="font-size:12px;"><strong>❌ Lỗi:</strong> ' + err.message + '<br><small>Kiểm tra Console (F12) để xem chi tiết.</small></div>';
    });
}

// ── Chọn một ĐN và mở form tạo ĐH ──
function selectDeNghi(id, ten, tenDuAn, soVatTu) {
    document.getElementById("dhMaDeNghi").value = id;
    document.getElementById("dhTenDonHang").value = "ĐH - " + ten;

    var info = document.getElementById("dhDeNghiInfo");
    document.getElementById("dhDeNghiInfoText").innerHTML =
        'Từ đề nghị: <strong>' + ten + '</strong>'
        + (tenDuAn ? ' &nbsp;|&nbsp; Dự án: <strong>' + tenDuAn + '</strong>' : '')
        + ' &nbsp;|&nbsp; <strong>' + soVatTu + '</strong> vật tư';
    info.style.display = "block";

    // Load vật tư
    fetch(BASE_URL + "/api/de_nghi_vat_tu.php?id=" + encodeURIComponent(id), {
        credentials: 'include',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text().then(function(text) {
            try { return JSON.parse(text); }
            catch(e) { console.error('JSON parse error:', text); throw e; }
        });
    })
    .then(function(vt) {
        var sec  = document.getElementById("dhVatTuSection");
        var body = document.getElementById("dhVatTuBody");
        if (vt && vt.length > 0) {
            body.innerHTML = vt.map(function(v, i) {
                return '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td><strong>' + v.TenVatTu + '</strong></td>'
                    + '<td>' + v.DonViTinh + '</td>'
                    + '<td>' + v.SoLuong + '</td>'
                    + '<td style="color:#888;font-style:italic;">' + (v.GhiChu || '') + '</td>'
                    + '</tr>';
            }).join("");
            sec.style.display = "block";
        } else {
            sec.style.display = "none";
        }
    })
    .catch(function(err) {
        console.error('Load vật tư error:', err);
    });

    if (typeof selectedFilesAdd !== 'undefined') {
        selectedFilesAdd = new DataTransfer();
        document.getElementById('dhTaiLieuAdd').files = selectedFilesAdd.files;
        renderFileListAdd();
    }

    $("#modalChonDeNghi").modal("hide");
    setTimeout(function() { $("#modalFormDonHang").modal("show"); }, 400);
}

// ── Sửa Đơn Hàng ──
$(document).on("click", ".btn-edit-dh", function() {
    var btn = $(this);
    $("#editMaDonHang").val(btn.data("id"));
    $("#editTenDonHang").val(btn.data("ten"));
    $("#editTrangThai").val(btn.data("tt"));
    $("#editMaNhaCungCap").val(btn.data("ncc"));
    $("#editNgayDatHang").val(btn.data("dat"));
    $("#editNgayGiaoHang").val(btn.data("giao"));
    $("#editGhiChu").val(btn.data("ghi"));
    
    if (typeof selectedFilesEdit !== 'undefined') {
        selectedFilesEdit = new DataTransfer();
        document.getElementById('dhTaiLieuEdit').files = selectedFilesEdit.files;
        renderFileListEdit();
    }
    var tlList = btn.data("tailieu");
    if (typeof tlList === 'string') {
        try { tlList = JSON.parse(tlList); } catch(e) { tlList = []; }
    }
    var html = '';
    if (tlList && tlList.length > 0) {
        html += '<div class="text-muted small mb-1 font-weight-bold">File đã đính kèm:</div>';
        tlList.forEach(function(f) {
            html += '<div class="file-item" style="display:flex; justify-content:space-between; align-items:center; background:#f8f9fa; padding:5px 10px; margin-bottom:5px; border-radius:5px; border:1px solid #e9ecef;">';
            html += '<div><i class="fas fa-file-alt file-icon"></i> <a href="'+BASE_URL+'/'+f.DuongDanFile+'" target="_blank">'+f.TenFile+'</a></div>';
            html += '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="deleteExistingFile('+f.MaTaiLieu+', this)"><i class="fas fa-times"></i></button>';
            html += '</div>';
        });
    }
    $("#dhTaiLieuCurrentEdit").html(html);
    
    $("#modalEditDonHang").modal("show");
});

// ── Xem Chi Tiết Đơn Hàng ──
var currentDhId = null;
$(document).on("click", ".btn-view-dh", function() {
    currentDhId = $(this).data("id");
    $("#detailBodyDH").html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải thông tin...</p></div>');
    $("#btnDetailEditDH").hide();
    $("#modalDetailDonHang").modal("show");

    fetch(BASE_URL + "/api/don_hang_detail_ajax.php?id=" + encodeURIComponent(currentDhId))
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                $("#detailBodyDH").html('<div class="alert alert-danger">' + esc(data.error) + '</div>');
                return;
            }
            
            var o = data.order;
            var vts = data.vatTuList || [];
            
            var html = '<div class="row mb-3">'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Mã Đơn Hàng</p><h5 class="text-success mb-3">' + esc(o.MaDonHang) + '</h5></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Tên Đơn Hàng</p><h6 class="mb-3">' + esc(o.TenDonHang) + '</h6></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Đề Nghị Liên Quan</p><p class="mb-3">' + (o.TenDeNghi ? esc(o.TenDeNghi) : '—') + '</p></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Trạng Thái</p><p class="mb-3">' + esc(o.TrangThai) + '</p></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Nhà Cung Cấp</p><p class="mb-3">' + (o.TenNhaCungCap ? esc(o.TenNhaCungCap) : '—') + '</p></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Người Phụ Trách</p><p class="mb-3">' + (o.TenNhanVien ? esc(o.TenNhanVien) : '—') + '</p></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Ngày Đặt Hàng</p><p class="mb-3">' + (o.NgayDatHang ? o.NgayDatHang : '—') + '</p></div>'
                + '<div class="col-md-6"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Ngày Giao Dự Kiến</p><p class="mb-3">' + (o.NgayGiaoHang ? o.NgayGiaoHang : '—') + '</p></div>'
                + '<div class="col-12"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Ghi Chú</p><p class="mb-3">' + (o.GhiChu ? esc(o.GhiChu).replace(/\\n/g, '<br>') : '—') + '</p></div>'
                + '<div class="col-12"><p class="mb-1 text-muted small text-uppercase font-weight-bold">Tài Liệu</p><div class="mb-3">';
            var tls = data.taiLieuList || [];
            if (tls.length > 0) {
                tls.forEach(function(t) {
                    html += '<a href="'+BASE_URL+'/'+t.DuongDanFile+'" target="_blank" class="btn btn-sm btn-outline-info mr-2 mb-2"><i class="fas fa-download mr-1"></i>'+esc(t.TenFile)+'</a>';
                });
            } else {
                html += '—';
            }
            html += '</div></div>'
                + '</div><hr>';

            html += '<h6 class="text-success font-weight-bold mb-2"><i class="fas fa-boxes mr-1"></i> Danh Sách Vật Tư</h6>';
            
            if (vts.length > 0) {
                html += '<div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:13px;">'
                    + '<thead style="background:#f0fbf0;"><tr><th>#</th><th>Tên Vật Tư</th><th>ĐVT</th><th class="text-right">SL</th><th>Ghi Chú</th></tr></thead><tbody>';
                vts.forEach(function(v, i) {
                    html += '<tr><td class="text-center">' + (i + 1) + '</td>'
                        + '<td><strong>' + esc(v.TenVatTuHienThi) + '</strong><br><small class="text-muted">' + esc(v.ThongSoKyThuat || '') + '</small></td>'
                        + '<td>' + esc(v.DVT) + '</td>'
                        + '<td class="text-right text-primary font-weight-bold">' + esc(v.SoLuong) + '</td>'
                        + '<td><span class="text-muted font-italic">' + esc(v.GhiChu || '') + '</span></td></tr>';
                });
                html += '</tbody></table></div>';
            } else {
                html += '<div class="text-center text-muted py-3"><i class="fas fa-box-open fa-2x mb-2 text-light"></i><br>Không có vật tư nào.</div>';
            }

            $("#detailBodyDH").html(html);

            // Hiện nút Sửa nếu có quyền
            if ({$canWriteDonHang}) {
                $("#btnDetailEditDH").show().off("click").on("click", function() {
                    $("#modalDetailDonHang").modal("hide");
                    setTimeout(function() {
                        $(".btn-edit-dh[data-id='" + currentDhId + "']").trigger("click");
                    }, 350);
                });
            }
        })
        .catch(err => {
            $("#detailBodyDH").html('<div class="alert alert-danger"><i class="fas fa-exclamation-triangle mr-2"></i>Lỗi tải dữ liệu.</div>');
        });
});

function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ── DataTable ──
    if ($("#tblDonHang").length) {
        $("#tblDonHang").DataTable({
            pageLength: 15,
            language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
            searching: false,
            order: [[4, "desc"]]
        });
    }

    // Add Form Logic
    var selectedFilesAdd = new DataTransfer();
    var fileInputAdd = document.getElementById('dhTaiLieuAdd');
    var newFileListAdd = document.getElementById('newFileListAdd');

    window.addFilesAdd = function(files) {
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > 10 * 1024 * 1024) { Swal.fire('Lỗi', 'File vượt quá 10MB', 'error'); continue; }
            var isDup = false;
            for (var j = 0; j < selectedFilesAdd.files.length; j++) {
                if (selectedFilesAdd.files[j].name === files[i].name) { isDup = true; break; }
            }
            if (isDup) { Swal.fire('Trùng file!', 'File ' + files[i].name + ' đã tồn tại.', 'warning'); continue; }
            selectedFilesAdd.items.add(files[i]);
        }
        fileInputAdd.files = selectedFilesAdd.files;
        renderFileListAdd();
    };

    window.removeFileAdd = function(idx) {
        var dt = new DataTransfer();
        for (var i = 0; i < selectedFilesAdd.files.length; i++) {
            if (i !== idx) dt.items.add(selectedFilesAdd.files[i]);
        }
        selectedFilesAdd = dt;
        fileInputAdd.files = dt.files;
        renderFileListAdd();
    };

    function renderFileListAdd() {
        newFileListAdd.innerHTML = '';
        for (var i = 0; i < selectedFilesAdd.files.length; i++) {
            var f = selectedFilesAdd.files[i];
            newFileListAdd.innerHTML += '<div class="file-item" style="display:flex; justify-content:space-between; align-items:center; background:#f8f9fa; padding:5px 10px; margin-bottom:5px; border-radius:5px; border:1px solid #e9ecef;">' +
                '<div><i class="fas fa-file-alt file-icon"></i> ' + f.name + '</div>' +
                '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="event.stopPropagation(); removeFileAdd(' + i + ')"><i class="fas fa-times"></i></button></div>';
        }
    }

    // Edit Form Logic
    var selectedFilesEdit = new DataTransfer();
    var fileInputEdit = document.getElementById('dhTaiLieuEdit');
    var newFileListEdit = document.getElementById('newFileListEdit');

    window.addFilesEdit = function(files) {
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > 10 * 1024 * 1024) { Swal.fire('Lỗi', 'File vượt quá 10MB', 'error'); continue; }
            var isDup = false;
            for (var j = 0; j < selectedFilesEdit.files.length; j++) {
                if (selectedFilesEdit.files[j].name === files[i].name) { isDup = true; break; }
            }
            var existing = document.querySelectorAll('#dhTaiLieuCurrentEdit .file-item a');
            for (var k = 0; k < existing.length; k++) {
                if (existing[k].textContent.trim() === files[i].name) { isDup = true; break; }
            }
            if (isDup) { Swal.fire('Trùng file!', 'File ' + files[i].name + ' đã tồn tại.', 'warning'); continue; }
            selectedFilesEdit.items.add(files[i]);
        }
        fileInputEdit.files = selectedFilesEdit.files;
        renderFileListEdit();
    };

    window.removeFileEdit = function(idx) {
        var dt = new DataTransfer();
        for (var i = 0; i < selectedFilesEdit.files.length; i++) {
            if (i !== idx) dt.items.add(selectedFilesEdit.files[i]);
        }
        selectedFilesEdit = dt;
        fileInputEdit.files = dt.files;
        renderFileListEdit();
    };

    function renderFileListEdit() {
        newFileListEdit.innerHTML = '';
        for (var i = 0; i < selectedFilesEdit.files.length; i++) {
            var f = selectedFilesEdit.files[i];
            newFileListEdit.innerHTML += '<div class="file-item" style="display:flex; justify-content:space-between; align-items:center; background:#f8f9fa; padding:5px 10px; margin-bottom:5px; border-radius:5px; border:1px solid #e9ecef;">' +
                '<div><i class="fas fa-file-alt file-icon"></i> ' + f.name + '</div>' +
                '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="event.stopPropagation(); removeFileEdit(' + i + ')"><i class="fas fa-times"></i></button></div>';
        }
    }

    function setupDragAndDrop(suffix, handler) {
        var dropZone = document.getElementById('uploadZone' + suffix);
        if (dropZone) {
            dropZone.addEventListener('dragover', function(e) { e.preventDefault(); e.stopPropagation(); dropZone.style.borderColor = '#2e7d32'; dropZone.style.background = '#f1f8e9'; });
            dropZone.addEventListener('dragleave', function(e) { e.preventDefault(); e.stopPropagation(); dropZone.style.borderColor = '#a5d6a7'; dropZone.style.background = '#fcfcfc'; });
            dropZone.addEventListener('drop', function(e) {
                e.preventDefault(); e.stopPropagation(); dropZone.style.borderColor = '#a5d6a7'; dropZone.style.background = '#fcfcfc';
                if (e.dataTransfer.files && e.dataTransfer.files.length > 0) handler(e.dataTransfer.files);
            });
        }
    }
    setupDragAndDrop('Add', window.addFilesAdd);
    setupDragAndDrop('Edit', window.addFilesEdit);

    window.deleteExistingFile = function(fileId, btn) {
        Swal.fire({
            title: 'Xóa file đính kèm?', text: "Hành động này sẽ xóa file khỏi hệ thống ngay lập tức!", icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Xóa', cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + '/api/tailieu_delete_ajax.php', { id: fileId }, function(res) {
                    if (res.success) { $(btn).closest('.file-item').remove(); } 
                    else { Swal.fire('Lỗi', res.error || 'Có lỗi xảy ra', 'error'); }
                }, 'json');
            }
        });
    };

// ── Xóa đơn hàng ──
$(document).on("click", ".btn-delete-dh", function() {
    var id = $(this).data("id");
    Swal.fire({
        title: 'Xác nhận xóa',
        html: "Hành động này sẽ xóa đơn hàng <strong>" + id + "</strong> và không thể hoàn tác!",
        icon: 'warning',
        imageUrl: BASE_URL + '/public/images/logo_smi.png',
        imageWidth: 40,
        imageHeight: 40,
        imageAlt: 'SMI Logo',
        showCancelButton: true,
        confirmButtonColor: '#c62828',
        cancelButtonColor: '#546e7a',
        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Xóa',
        cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy',
        reverseButtons: true,
        focusCancel: true
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: BASE_URL + '/api/don_hang_delete.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Đã xóa!',
                            html: res.message,
                            imageUrl: BASE_URL + '/public/images/logo_smi.png',
                            imageWidth: 40,
                            imageHeight: 40,
                            imageAlt: 'SMI Logo',
                            timer: 2000,
                            timerProgressBar: true,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi!',
                            html: res.message || 'Không thể xóa đơn hàng.',
                            imageUrl: BASE_URL + '/public/images/logo_smi.png',
                            imageWidth: 40,
                            imageHeight: 40,
                            imageAlt: 'SMI Logo'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi!',
                        html: 'Đã xảy ra lỗi khi kết nối với máy chủ.',
                        imageUrl: BASE_URL + '/public/images/logo_smi.png',
                        imageWidth: 40,
                        imageHeight: 40,
                        imageAlt: 'SMI Logo'
                    });
                }
            });
        }
    });
});

}); // end document.ready
</script>
JSBLOCK;

include __DIR__ . '/../app/Views/layouts/footer.php';
?>