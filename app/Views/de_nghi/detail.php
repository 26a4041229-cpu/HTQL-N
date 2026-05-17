<?php
$pageTitle  = 'Chi Tiết Đề Nghị';
$breadcrumb = [
    ['title' => 'Đề Nghị', 'url' => BASE_URL . '/pages/de_nghi.php', 'active' => false],
    ['title' => h($dn['SoDeNghi'] ?? $dn['MaDeNghi']), 'url' => '#', 'active' => true],
];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-file-alt"></i> <?= h($dn['TenDeNghi']) ?></h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if (Auth::hasRole(['admin','ky_su']) && in_array($dn['TrangThai'],['Mới tạo'])): ?>
        <a href="<?= BASE_URL ?>/pages/de_nghi_form.php?id=<?= h($dn['MaDeNghi']) ?>"
           class="btn btn-sm btn-outline-primary">
            <i class="fas fa-edit"></i> Chỉnh Sửa
        </a>
        <button type="button" class="btn btn-sm btn-outline-danger btn-delete"
                data-id="<?= h($dn['MaDeNghi']) ?>"
                data-name="<?= h($dn['TenDeNghi']) ?>">
            <i class="fas fa-trash"></i> Xóa
        </button>
        <?php endif; ?>
        <?php if (Auth::user()['VaiTro'] !== 'ky_su'): ?>
        <a href="<?= BASE_URL ?>/pages/print_de_nghi.php?id=<?= h($dn['MaDeNghi']) ?>"
           target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-print"></i> In
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/pages/de_nghi.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Quay Lại
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Thông tin chính -->
        <h6 class="font-weight-bold text-success mb-3"><i class="fas fa-info-circle mr-2"></i>Thông Tin Đề Nghị</h6>
        <table class="table table-sm table-bordered mb-3" style="font-size:13px;">
            <tr>
                <th style="width:30%;background:#f8fdf8;" class="text-success">Số Đề Nghị</th>
                <td><code class="text-success font-weight-bold" style="font-size:14px;"><?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?></code></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Tên Đề Nghị</th>
                <td><strong><?= h($dn['TenDeNghi']) ?></strong></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Dự Án</th>
                <td><i class="fas fa-project-diagram mr-1 text-muted"></i> <?= h($dn['TenDuAn'] ?? '—') ?></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Kỹ Sư Đề Nghị</th>
                <td><i class="fas fa-user-edit mr-1 text-muted"></i> <?= h($dn['TenKySu'] ?? '—') ?></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Loại Đề Nghị</th>
                <td><?= h($dn['LoaiDeNghi'] ?? '—') ?></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Ngày Tạo</th>
                <td><?= formatDateTime($dn['NgayTao']) ?></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Trạng Thái</th>
                <td><?= statusBadge($dn['TrangThai']) ?></td>
            </tr>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Ngày Cần Hàng</th>
                <td class="<?= isOverdue($dn['NgayCan']) ? 'text-danger font-weight-bold' : '' ?>">
                    <i class="fas fa-calendar-alt mr-1"></i>
                    <?= $dn['NgayCan'] ? formatDate($dn['NgayCan']) : '—' ?>
                    <?php if (isOverdue($dn['NgayCan'])): ?>
                    <span class="badge badge-danger ml-1">Quá hạn</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php if ($dn['MoTa']): ?>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Mô Tả / Lý Do</th>
                <td><?= nl2br(h($dn['MoTa'])) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($dn['GhiChu']): ?>
            <tr>
                <th style="background:#f8fdf8;" class="text-success">Ghi Chú Hệ Thống</th>
                <td><span class="text-muted italic"><?= nl2br(h($dn['GhiChu'])) ?></span></td>
            </tr>
            <?php endif; ?>
        </table>

        <!-- Danh sách vật tư -->
        <div class="card mb-3" style="border-color:#c8ddc8;">
            <div class="card-header" style="background:#f8fdf8; color:#2e7d32; font-weight:bold;">
                <i class="fas fa-boxes mr-2"></i>Danh Sách Vật Tư Đề Nghị
                <span class="badge badge-success ml-1"><?= count($vtList) ?> loại</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($vtList)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                    <p class="mb-0">Chưa có vật tư nào trong đề nghị này</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size:12px;">
                        <thead style="background:#f1f8f1; color:#2e7d32;">
                            <tr>
                                <th class="text-center" style="width:40px;">#</th>
                                <th>Tên Vật Tư / Quy Cách</th>
                                <th class="text-center">SL</th>
                                <th>ĐVT</th>
                                <th>Thông Số KT</th>
                                <th>Xuất Xứ</th>
                                <th>Hãng</th>
                                <th>Ngày Cần</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($vtList as $i => $vt): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $i+1 ?></td>
                            <td><strong><?= h($vt['TenVatTu'] ?? $vt['MaVatTu']) ?></strong></td>
                            <td class="text-center font-weight-bold text-primary"><?= h($vt['SoLuong']) ?></td>
                            <td><?= h($vt['DonViTinh']) ?></td>
                            <td><small><?= h($vt['ThongSoKyThuat']) ?></small></td>
                            <td><?= h($vt['XuatXu']) ?></td>
                            <td><?= h($vt['Hang']) ?></td>
                            <td><?= formatDate($vt['NgayCan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- File đính kèm -->
        <div class="card mb-3" style="border-color:#c8ddc8;">
            <div class="card-header" style="background:#f8fdf8; color:#2e7d32; font-weight:bold;">
                <i class="fas fa-paperclip mr-2"></i>File Đính Kèm / Tài Liệu
            </div>
            <div class="card-body py-2">
                <?php if (empty($taiLieu)): ?>
                <span class="text-muted small italic">Không có tài liệu đính kèm</span>
                <?php else: ?>
                <div class="row">
                    <?php foreach ($taiLieu as $f): 
                        $ext = strtolower(pathinfo($f['TenFile'], PATHINFO_EXTENSION));
                        $icon = 'fa-file-alt';
                        if (in_array($ext, ['jpg','jpeg','png'])) $icon = 'fa-file-image';
                        elseif ($ext === 'pdf') $icon = 'fa-file-pdf';
                        elseif (in_array($ext, ['xls','xlsx'])) $icon = 'fa-file-excel';
                    ?>
                    <div class="col-md-6 mb-2">
                        <div class="d-flex align-items-center p-2 border rounded" style="background:#fafafa;">
                            <i class="fas <?= $icon ?> text-primary mr-2" style="font-size:1.2rem;"></i>
                            <div class="text-truncate mr-auto">
                                <a href="<?= BASE_URL ?>/<?= h($f['DuongDanFile']) ?>" target="_blank" class="text-dark small font-weight-bold" title="<?= h($f['TenFile']) ?>">
                                    <?= h($f['TenFile']) ?>
                                </a>
                            </div>
                            <a href="<?= BASE_URL ?>/<?= h($f['DuongDanFile']) ?>" download="<?= h($f['TenFile']) ?>" class="text-muted ml-2" title="Tải về">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar actions -->
    <div class="col-lg-4">
        <div class="card position-sticky" style="top:70px;">
            <div class="card-header"><i class="fas fa-cog mr-2"></i>Hành Động</div>
            <div class="card-body">
                <?= statusBadge($dn['TrangThai']) ?>

                <?php if (Auth::hasRole(['admin','thu_ky']) && !in_array($dn['TrangThai'],['Đã duyệt','Từ chối'])): ?>
                <hr>
                <p class="text-muted small mb-2">Cập nhật trạng thái:</p>
                <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status">
                    <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                    <div class="form-group">
                        <select name="status" class="form-control form-control-sm">
                            <?php foreach (['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
                            <option value="<?= h($s) ?>" <?= $dn['TrangThai']===$s?'selected':'' ?>><?= h($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <textarea name="ghi_chu" class="form-control form-control-sm" rows="2"
                            placeholder="Ghi chú..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-sm">
                        <i class="fas fa-save mr-1"></i> Lưu Trạng Thái
                    </button>
                </form>
                <?php endif; ?>

                <?php if (Auth::hasRole(['admin','thu_ky']) && !in_array($dn['TrangThai'],['Đã duyệt','Từ chối'])): ?>
                <hr>
                <div class="card mb-3">
                    <div class="card-header"><i class="fas fa-paperclip mr-2"></i>Đính kèm tài liệu đề nghị</div>
                    <div class="card-body">
                        <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=attach_document" enctype="multipart/form-data" id="formAttachDocument">
                            <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                            <div class="form-group">
                                <label class="font-weight-bold">Chọn tài liệu</label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="fileTaiLieuInput" name="file_tai_lieu"
                                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" required>
                                    <label class="custom-file-label" for="fileTaiLieuInput" style="font-size:12px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                                        Chọn file đề nghị...
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold">Cập nhật trạng thái</label>
                                <select name="status" class="form-control form-control-sm">
                                    <option value="">Giữ nguyên trạng thái hiện tại</option>
                                    <?php foreach (['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
                                    <option value="<?= h($s) ?>" <?= $dn['TrangThai'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold">Ghi chú</label>
                                <textarea name="ghi_chu" class="form-control form-control-sm" rows="2" placeholder="Ghi chú cập nhật nếu cần..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-block btn-sm">
                                <i class="fas fa-cloud-upload-alt mr-1"></i> Đính kèm và cập nhật trạng thái
                            </button>
                            <p class="text-muted mt-2 mb-0" style="font-size:11px;"><i class="fas fa-info-circle"></i> Hệ thống sẽ kiểm tra trùng lặp tên file trước khi lưu.</p>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (Auth::hasRole(['admin'])): ?>
                <hr>
                <!-- In đề nghị -->
                <a href="<?= BASE_URL ?>/pages/print_de_nghi.php?id=<?= h($dn['MaDeNghi']) ?>"
                   target="_blank" class="btn btn-outline-secondary btn-block btn-sm mb-2">
                    <i class="fas fa-print mr-1"></i> In Đề Nghị
                </a>

                <!-- Upload file đã ký -->
                <div style="background:#f0fbf0;border:1px solid #a5d6a7;border-radius:8px;padding:12px;">
                    <p class="font-weight-bold mb-2" style="font-size:13px;color:#2e7d32;">
                        <i class="fas fa-file-signature mr-1"></i> Upload File Đã Ký
                    </p>
                    <?php
                    // Kiểm tra đã có file ký chưa (LoaiLienKet = 'de_nghi_ky')
                    $fileKy = $db->fetchOne(
                        "SELECT * FROM TaiLieu WHERE LoaiLienKet = 'de_nghi_ky' AND MaLienKet = ? ORDER BY NgayUpload DESC LIMIT 1",
                        [$dn['MaDeNghi']]
                    );
                    ?>
                    <?php if ($fileKy): ?>
                    <div class="alert alert-success py-2 px-3 mb-2" style="font-size:12px;">
                        <i class="fas fa-check-circle mr-1"></i>
                        Đã có file ký:
                        <a href="<?= BASE_URL ?>/<?= h($fileKy['DuongDanFile']) ?>"
                           target="_blank" class="text-success font-weight-bold">
                            <?= h($fileKy['TenFile']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=upload_file_ky"
                          enctype="multipart/form-data" id="formUploadKy">
                        <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                        <div class="custom-file mb-2">
                            <input type="file" class="custom-file-input" id="fileKyInput" name="file_ky"
                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                            <label class="custom-file-label" for="fileKyInput" style="font-size:12px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                                Chọn file đã ký...
                            </label>
                        </div>
                        <button type="submit" class="btn btn-success btn-block btn-sm" id="btnUploadKy">
                            <i class="fas fa-upload mr-1"></i> Upload & Cập Nhật Trạng Thái
                        </button>
                    </form>
                    <p class="text-muted mt-1 mb-0" style="font-size:11px;">
                        <i class="fas fa-info-circle"></i> Sau khi upload, trạng thái tự cập nhật thành <strong>Đã duyệt</strong>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xóa Đề Nghị -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:340px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#dc3545;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle mr-2"></i>Xác Nhận Xóa</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=delete">
                <input type="hidden" name="id" id="deleteId">
                <div class="modal-body text-center py-4">
                    <i class="fas fa-trash-alt text-danger mb-3" style="font-size:3rem;"></i>
                    <p class="mb-1">Bạn có chắc chắn muốn xóa đề nghị:</p>
                    <strong id="deleteName" class="text-danger" style="font-size:16px;"></strong>
                    <p class="text-muted mt-2 small">Hành động này không thể hoàn tác và sẽ xóa tất cả vật tư, file đính kèm liên quan.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary px-4" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger px-4"><i class="fas fa-trash mr-1"></i> Xóa Đề Nghị</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Custom file label update
var fileKyInput = document.getElementById('fileKyInput');
if (fileKyInput) {
    fileKyInput.addEventListener('change', function() {
        var label = this.nextElementSibling;
        if (this.files.length > 0) {
            label.textContent = this.files[0].name;
        }
    });
}

// Upload form submit with loading state
var formUploadKy = document.getElementById('formUploadKy');
if (formUploadKy) {
    formUploadKy.addEventListener('submit', function() {
        var btn = document.getElementById('btnUploadKy');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Đang upload...';
    });
}

var formAttachDocument = document.getElementById('formAttachDocument');
if (formAttachDocument) {
    formAttachDocument.addEventListener('submit', function() {
        var btn = this.querySelector('button[type=submit]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Đang xử lý...';
    });
}

var fileTaiLieuInput = document.getElementById('fileTaiLieuInput');
if (fileTaiLieuInput) {
    fileTaiLieuInput.addEventListener('change', function() {
        var label = this.nextElementSibling;
        if (this.files.length > 0) {
            label.textContent = this.files[0].name;
        }
    });
}

// Delete modal
document.querySelectorAll(".btn-delete").forEach(function(btn) {
    btn.addEventListener("click", function() {
        var id   = this.dataset.id;
        var name = this.dataset.name;

        showConfirmDialog({
            title: 'Xác nhận xóa đề nghị',
            html: 'Bạn có chắc chắn muốn xóa đề nghị <strong>"' + name + '"</strong>?<br><small class="text-muted">Hành động này sẽ xóa tất cả vật tư và file đính kèm liên quan.</small>',
            icon: 'warning',
            confirmButtonText: '<i class="fas fa-trash mr-1"></i> Xóa đề nghị',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = id;
                document.getElementById('formDeleteDN').submit();
            }
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
