<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();

$id = trim($_GET['id'] ?? '');
if (!$id) { echo '<div class="alert alert-danger">Không tìm thấy dự án!</div>'; exit; }

$db = Database::getInstance();
$da = $db->fetchOne("
    SELECT da.*, cdt.TenChuDauTu, cdt.DienThoai as CDT_DT, cdt.Email as CDT_Email,
           nv.TenNhanVien as TenNVTao
    FROM DuAn da
    LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
    LEFT JOIN NhanVien nv ON da.MaNhanVienTao = nv.MaNhanVien
    WHERE da.MaDuAn = ?
", [$id]);
if (!$da) { echo '<div class="alert alert-danger">Không tìm thấy dự án!</div>'; exit; }

// Lấy danh sách nhân viên phụ trách
$nvList = $db->fetchAll("
    SELECT nv.MaNhanVien, nv.TenNhanVien, nv.ChucVu, pb.TenPhongBan, nvda.VaiTro
    FROM NhanVien_DuAn nvda
    JOIN NhanVien nv ON nvda.MaNhanVien = nv.MaNhanVien
    LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
    WHERE nvda.MaDuAn = ?
", [$id]);

// Đề nghị gần đây của dự án
$deNghiList = $db->fetchAll("
    SELECT dn.*, nv.TenNhanVien as TenKySu
    FROM DeNghi dn
    LEFT JOIN NhanVien nv ON dn.MaNhanVien = nv.MaNhanVien
    WHERE dn.MaDuAn = ?
    ORDER BY dn.NgayTao DESC LIMIT 10
", [$id]);
?>
<div class="row">
    <div class="col-md-7">
        <h6 class="font-weight-bold text-success mb-3"><i class="fas fa-info-circle mr-2"></i>Thông Tin Dự Án</h6>
        <table class="table table-sm table-bordered mb-3" style="font-size:13px;">
            <tr><th style="width:38%;background:#f8fdf8;" class="text-success">Mã Dự Án</th><td><code class="text-success"><?= h($da['MaDuAn']) ?></code></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Tên Dự Án</th><td><strong><?= h($da['TenDuAn']) ?></strong></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Loại Dự Án</th><td><?= h($da['LoaiDuAn'] ?? '—') ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Quy Mô</th><td><?= h($da['QuyMo'] ?? '—') ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Địa Điểm</th><td><?= h($da['DiaDiem'] ?? '—') ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Ngày Bắt Đầu</th><td><?= formatDate($da['NgayBatDau']) ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Ngày Bàn Giao</th><td><?= formatDate($da['NgayBanGiao']) ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Trạng Thái</th><td><?= statusBadge($da['TrangThai']) ?></td></tr>
            <tr><th style="background:#f8fdf8;" class="text-success">Vốn Đầu Tư</th><td><?= $da['SoTienDauTu'] ? number_format($da['SoTienDauTu'],0,',','.') . ' VNĐ' : '—' ?></td></tr>
        </table>
        <?php if ($da['MoTa']): ?>
        <div class="alert alert-light py-2" style="font-size:12px;border-color:#c8ddc8;"><i class="fas fa-info-circle mr-1 text-success"></i> <?= nl2br(h($da['MoTa'])) ?></div>
        <?php endif; ?>
    </div>
    <div class="col-md-5">
        <!-- Chủ đầu tư -->
        <div class="card mb-3" style="border-color:#c8ddc8;">
            <div class="card-header" style="background:#f8fdf8;"><i class="fas fa-building mr-2 text-success"></i>Chủ Đầu Tư</div>
            <div class="card-body py-2" style="font-size:13px;">
                <?php if ($da['TenChuDauTu']): ?>
                <div class="font-weight-bold mb-1"><?= h($da['TenChuDauTu']) ?></div>
                <?php if ($da['CDT_DT']): ?><div class="text-muted"><i class="fas fa-phone mr-1"></i><?= h($da['CDT_DT']) ?></div><?php endif; ?>
                <?php if ($da['CDT_Email']): ?><div class="text-muted"><i class="fas fa-envelope mr-1"></i><?= h($da['CDT_Email']) ?></div><?php endif; ?>
                <?php else: ?><span class="text-muted">Chưa chỉ định</span><?php endif; ?>
            </div>
        </div>
        <!-- Nhân viên phụ trách -->
        <div class="card mb-3" style="border-color:#c8ddc8;">
            <div class="card-header" style="background:#f8fdf8;"><i class="fas fa-user-tie mr-2 text-success"></i>Nhân Viên Phụ Trách</div>
            <div class="card-body py-2">
                <?php if (empty($nvList)): ?><span class="text-muted" style="font-size:12px;">Chưa phân công</span>
                <?php else: foreach ($nvList as $nv): ?>
                <div class="d-flex align-items-center mb-2" style="gap:8px;">
                    <div style="width:30px;height:30px;background:#2e7d32;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:12px;flex-shrink:0;"><?= mb_substr(h($nv['TenNhanVien']),0,1) ?></div>
                    <div><div style="font-size:12px;font-weight:600;"><?= h($nv['TenNhanVien']) ?></div><div style="font-size:11px;color:#888;"><?= h($nv['ChucVu']??'') ?> — <?= h($nv['TenPhongBan']??'') ?></div></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
        <!-- Tài liệu đính kèm -->
        <div class="card mb-3" style="border-color:#c8ddc8;">
            <div class="card-header" style="background:#f8fdf8;"><i class="fas fa-paperclip mr-2 text-success"></i>Tài Liệu Đính Kèm</div>
            <div class="card-body py-2">
                <?php
                $taiLieu = $db->fetchAll("SELECT * FROM TaiLieu WHERE LoaiLienKet='duan' AND MaLienKet=? ORDER BY NgayUpload DESC", [$id]);
                if (empty($taiLieu)): ?><span class="text-muted" style="font-size:12px;">Không có file đính kèm</span>
                <?php else: foreach ($taiLieu as $tl): 
                    $ext = strtolower(pathinfo($tl['TenFile'], PATHINFO_EXTENSION));
                    $icon = 'fa-file-alt';
                    if (in_array($ext, ['jpg','jpeg','png'])) $icon = 'fa-file-image';
                    elseif (in_array($ext, ['pdf'])) $icon = 'fa-file-pdf';
                    elseif (in_array($ext, ['xls','xlsx'])) $icon = 'fa-file-excel';
                ?>
                <div class="d-flex align-items-center mb-2" style="gap:8px;font-size:13px;">
                    <i class="fas <?= $icon ?> text-primary" style="width:16px;"></i>
                    <a href="<?= BASE_URL ?>/<?= $tl['DuongDanFile'] ?>" target="_blank" class="text-dark text-truncate" title="<?= h($tl['TenFile']) ?>">
                        <?= h($tl['TenFile']) ?>
                    </a>
                    <a href="<?= BASE_URL ?>/<?= $tl['DuongDanFile'] ?>" download="<?= h($tl['TenFile']) ?>" class="ml-auto text-muted" title="Tải về">
                        <i class="fas fa-download"></i>
                    </a>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($deNghiList)): ?>
<hr>
<h6 class="font-weight-bold text-success mb-2"><i class="fas fa-file-alt mr-2"></i>Đề Nghị Mua Hàng (<?= count($deNghiList) ?>)</h6>
<div class="table-responsive">
    <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
        <thead style="background:#f8fdf8;"><tr><th>Số ĐN</th><th>Tên Đề Nghị</th><th>Kỹ Sư</th><th>Ngày Cần</th><th>Trạng Thái</th></tr></thead>
        <tbody>
        <?php foreach ($deNghiList as $dn): ?>
        <tr>
            <td><code class="text-success"><?= h($dn['SoDeNghi']??$dn['MaDeNghi']) ?></code></td>
            <td><?= h(mb_substr($dn['TenDeNghi'],0,50)) ?></td>
            <td><?= h($dn['TenKySu']??'—') ?></td>
            <td class="<?= isOverdue($dn['NgayCan'])&&!in_array($dn['TrangThai'],['Đã duyệt','Từ chối'])?'text-danger font-weight-bold':'' ?>"><?= formatDate($dn['NgayCan']) ?></td>
            <td><?= statusBadge($dn['TrangThai']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
