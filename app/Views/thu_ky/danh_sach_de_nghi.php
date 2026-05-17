<?php
$pageTitle  = 'Danh Sách Đề Nghị - Thư Ký';
$breadcrumb = [
    ['title' => 'Thư Ký', 'url' => '#', 'active' => false],
    ['title' => 'Danh Sách Đề Nghị', 'url' => '#', 'active' => true],
];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-list-alt"></i> Danh Sách Đề Nghị Mua Hàng</h2>
    <div class="d-flex gap-2" style="gap:8px;">
        <!-- Yêu cầu 5: Xuất Excel -->
        <a href="<?= BASE_URL ?>/pages/danh_sach_de_nghi_tk.php?export=excel&<?= http_build_query($filters) ?>"
           class="btn btn-export">
            <i class="fas fa-file-excel mr-1"></i> Xuất Excel
        </a>
    </div>
</div>

<!-- Bộ lọc nâng cao cho Thư ký -->
<div class="search-bar">
    <form method="GET" class="d-flex flex-wrap align-items-center w-100" style="gap:8px;">
        <div class="input-group" style="flex:1;min-width:200px;max-width:260px;">
            <div class="input-group-prepend">
                <span class="input-group-text" style="background:#f0fbf0;color:#2e7d32;border-color:#d1d5db;">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            <input type="text" name="search" class="form-control"
                placeholder="Tìm số ĐN, tên, dự án..."
                value="<?= h($filters['search']) ?>">
        </div>
        <select name="du_an" class="form-control" style="flex:1;min-width:160px;max-width:200px;">
            <option value="">-- Tất cả dự án --</option>
            <?php foreach ($duanList as $d): ?>
            <option value="<?= h($d['MaDuAn']) ?>" <?= ($filters['du_an'] === $d['MaDuAn']) ? 'selected' : '' ?>>
                <?= h(mb_substr($d['TenDuAn'],0,30)) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="flex:1;min-width:140px;max-width:175px;">
            <option value="">-- Tất cả trạng thái --</option>
            <?php foreach (['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
            <option value="<?= h($s) ?>" <?= ($filters['status'] === $s) ? 'selected' : '' ?>><?= h($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="ky_su" class="form-control" style="flex:1;min-width:130px;max-width:170px;">
            <option value="">-- Tất cả kỹ sư --</option>
            <?php foreach ($kysuList as $nv): ?>
            <option value="<?= h($nv['MaNhanVien']) ?>" <?= ($filters['ky_su'] === $nv['MaNhanVien']) ? 'selected' : '' ?>>
                <?= h($nv['TenNhanVien']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from_date" class="form-control" style="min-width:135px;max-width:145px;flex-shrink:0;"
            value="<?= h($filters['from_date']) ?>" title="Từ ngày">
        <input type="date" name="to_date" class="form-control" style="min-width:135px;max-width:145px;flex-shrink:0;"
            value="<?= h($filters['to_date']) ?>" title="Đến ngày">
        <button type="submit" class="btn btn-primary" style="flex-shrink:0;"><i class="fas fa-search mr-1"></i> Tìm</button>
        <a href="<?= BASE_URL ?>/pages/danh_sach_de_nghi_tk.php" class="btn btn-outline-secondary" style="flex-shrink:0;">
            <i class="fas fa-times mr-1"></i> Xóa Lọc
        </a>
    </form>
</div>

<!-- Thống kê nhanh -->
<div class="row mb-3">
    <?php
    $statMap = [
        'Tổng' => ['count' => count($list), 'color' => '#2e7d32', 'icon' => 'fa-list'],
        'Chờ kiểm tra' => ['count' => count(array_filter($list, fn($r) => $r['TrangThai'] === 'Chờ kiểm tra')), 'color' => '#d97706', 'icon' => 'fa-clock'],
        'Đang kiểm tra' => ['count' => count(array_filter($list, fn($r) => $r['TrangThai'] === 'Đang kiểm tra')), 'color' => '#0284c7', 'icon' => 'fa-search'],
        'Đã duyệt' => ['count' => count(array_filter($list, fn($r) => $r['TrangThai'] === 'Đã duyệt')), 'color' => '#16a34a', 'icon' => 'fa-check-circle'],
    ];
    foreach ($statMap as $label => $s): ?>
    <div class="col-6 col-md-3 mb-2">
        <div class="card text-center" style="border-left:3px solid <?= $s['color'] ?>;">
            <div class="card-body py-2 px-3">
                <div style="font-size:22px;font-weight:700;color:<?= $s['color'] ?>;"><?= $s['count'] ?></div>
                <div class="text-muted small"><i class="fas <?= $s['icon'] ?> mr-1"></i><?= $label ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-table mr-1"></i> Danh Sách
        <span class="badge badge-primary ml-1"><?= count($list) ?> đề nghị</span>
        <div class="ml-auto d-flex" style="gap:6px;">
            <button class="btn btn-sm btn-outline-secondary" id="btnSelectAll">
                <i class="fas fa-check-square"></i> Chọn tất cả
            </button>
            <!-- Cập nhật trạng thái hàng loạt -->
            <div class="input-group input-group-sm" style="width:auto;">
                <select class="form-control form-control-sm" id="batchStatus" style="min-width:140px;">
                    <option value="">-- Trạng thái --</option>
                    <?php foreach (['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
                    <option value="<?= h($s) ?>"><?= h($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="input-group-append">
                    <button class="btn btn-primary btn-sm" id="btnBatchUpdate">
                        <i class="fas fa-sync-alt"></i> Áp dụng
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($list)): ?>
        <div class="empty-state">
            <i class="fas fa-list-alt"></i>
            <h5>Không có đề nghị nào</h5>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblDeNghiTK">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="checkAll"></th>
                        <th>Số ĐN</th>
                        <th>Tên Đề Nghị</th>
                        <th>Dự Án</th>
                        <th>Kỹ Sư</th>
                        <th>Ngày Tạo</th>
                        <th>Ngày Cần</th>
                        <th>Vật Tư</th>
                        <th>Trạng Thái</th>
                        <th style="width:100px;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $dn): ?>
                <tr>
                    <td><input type="checkbox" class="row-check" value="<?= h($dn['MaDeNghi']) ?>"></td>
                    <td>
                        <code style="color:#2e7d32;font-weight:600;"><?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?></code>
                    </td>
                    <td>
                        <strong><?= h($dn['TenDeNghi']) ?></strong>
                        <?php if (!empty($dn['GhiChu'])): ?>
                        <br><small class="text-muted"><?= h(mb_substr($dn['GhiChu'],0,40)) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><small><?= h($dn['TenDuAn'] ?? '—') ?></small></td>
                    <td><?= h($dn['TenKySu'] ?? '—') ?></td>
                    <td><?= formatDate($dn['NgayTao']) ?></td>
                    <td>
                        <?php if ($dn['NgayCan']): ?>
                        <span class="<?= isOverdue($dn['NgayCan']) ? 'text-danger font-weight-bold' : '' ?>">
                            <?= formatDate($dn['NgayCan']) ?>
                            <?php if (isOverdue($dn['NgayCan'])): ?>
                            <i class="fas fa-exclamation-triangle ml-1" title="Quá hạn"></i>
                            <?php endif; ?>
                        </span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><span class="badge badge-secondary"><?= (int)$dn['SoVatTu'] ?> loại</span></td>
                    <td><?= statusBadge($dn['TrangThai']) ?></td>
                    <td style="white-space:nowrap;">
                        <!-- Xem Chi Tiết -->
                        <a href="<?= BASE_URL ?>/pages/de_nghi_detail.php?id=<?= h($dn['MaDeNghi']) ?>"
                           class="btn btn-sm btn-outline-info action-btn" title="Xem Chi Tiết">
                            <i class="fas fa-eye"></i>
                        </a>
                        <?php if (!empty($dn['taiLieu'])): ?>
                        <!-- Download tài liệu -->
                        <div class="btn-group btn-group-sm" title="Tải tài liệu">
                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                data-toggle="dropdown" title="Download tài liệu">
                                <i class="fas fa-download"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right" style="min-width:200px;">
                                <h6 class="dropdown-header" style="font-size:11px;">Tài liệu đính kèm</h6>
                                <?php foreach ($dn['taiLieu'] as $tl): ?>
                                <a class="dropdown-item" style="font-size:12px;"
                                    href="<?= BASE_URL ?>/uploads/<?= h($tl['DuongDan'] ?? $tl['TenFile'] ?? '') ?>"
                                    target="_blank" download>
                                    <i class="fas fa-file mr-1 text-muted"></i>
                                    <?= h(mb_substr($tl['TenFile'] ?? $tl['DuongDan'] ?? 'File', 0, 30)) ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <button class="btn btn-sm btn-outline-secondary" disabled title="Không có tài liệu">
                            <i class="fas fa-download"></i>
                        </button>
                        <?php endif; ?>
                        <!-- Xử Lý (upload file sau ký) -->
                        <?php if (!in_array($dn['TrangThai'], ['Đã duyệt','Từ chối'])): ?>
                        <button type="button" class="btn btn-sm btn-success btn-xu-ly"
                            data-id="<?= h($dn['MaDeNghi']) ?>"
                            data-name="<?= h($dn['TenDeNghi']) ?>"
                            data-status="<?= h($dn['TrangThai']) ?>"
                            title="Xử Lý">
                            <i class="fas fa-tasks mr-1"></i> Xử lý
                        </button>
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

<!-- Modal Xử Lý (Upload file sau khi ký) -->
<div class="modal fade" id="modalXuLy" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-tasks mr-2"></i>Xử Lý Đề Nghị</h5>
                <button type="button" class="close" data-dismiss="modal"><span style="color:#fff;">&times;</span></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status"
                  enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" id="xuLyDNId">

                    <div class="alert alert-light py-2 mb-3" style="border-left:3px solid #2e7d32;">
                        <small class="text-muted">Đề nghị:</small>
                        <div class="font-weight-bold" id="xuLyDNName"></div>
                    </div>

                    <!-- Trạng thái mới -->
                    <div class="form-group">
                        <label class="font-weight-bold required">Chuyển sang trạng thái</label>
                        <select name="status" class="form-control" id="xuLyStatus">
                            <option value="Chờ kiểm tra">Chờ kiểm tra</option>
                            <option value="Đang kiểm tra">Đang kiểm tra</option>
                            <option value="Chờ duyệt">Chờ duyệt</option>
                            <option value="Đã duyệt">Đã duyệt</option>
                            <option value="Từ chối">Từ chối</option>
                        </select>
                    </div>

                    <!-- Upload file đã ký -->
                    <div class="form-group">
                        <label class="font-weight-bold">
                            <i class="fas fa-upload mr-1 text-success"></i> Upload File Sau Khi Ký
                        </label>
                        <div id="xuLyDropZone"
                             style="border:2px dashed #a5d6a7;border-radius:8px;padding:20px;text-align:center;cursor:pointer;background:#f8fff8;transition:background .2s;"
                             onmouseenter="this.style.background='#e8f5e9'" onmouseleave="this.style.background='#f8fff8'"
                             onclick="document.getElementById('xuLyFileInput').click()">
                            <i class="fas fa-cloud-upload-alt fa-2x text-success mb-2 d-block"></i>
                            <div style="font-size:13px;color:#555;">Kéo thả hoặc <strong class="text-success">click để chọn file</strong></div>
                            <div style="font-size:11px;color:#888;margin-top:4px;">PDF, Word, JPG, PNG — tối đa 10MB</div>
                        </div>
                        <input type="file" id="xuLyFileInput" name="file_kiem_duyet"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" style="display:none;"
                               onchange="xuLyShowFile(this)">
                        <div id="xuLyFileName" class="mt-2" style="display:none;">
                            <span class="badge badge-success" style="font-size:12px;padding:6px 10px;">
                                <i class="fas fa-file-check mr-1"></i>
                                <span id="xuLyFileNameText"></span>
                                <button type="button" onclick="xuLyClearFile()"
                                    style="background:none;border:none;color:#fff;margin-left:6px;cursor:pointer;padding:0;">&times;</button>
                            </span>
                        </div>
                    </div>

                    <!-- Ghi chú -->
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Ghi Chú</label>
                        <textarea name="ghi_chu" class="form-control" rows="2"
                            placeholder="Nhập ghi chú, lý do từ chối (nếu có)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Hủy
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check-circle mr-1"></i> Xác Nhận Xử Lý
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal cập nhật trạng thái -->
<div class="modal fade" id="modalStatus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Cập Nhật Trạng Thái</h5>
                <button type="button" class="close" data-dismiss="modal"><span style="color:#fff;">&times;</span></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status">
                <div class="modal-body">
                    <input type="hidden" name="id" id="statusDNId">
                    <div class="mb-3">
                        <strong id="statusDNName"></strong>
                    </div>
                    <!-- Thanh tiến trình trạng thái -->
                    <div class="status-timeline mb-3">
                        <?php
                        $steps = ['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt'];
                        foreach ($steps as $i => $step): ?>
                        <div class="status-step" id="step_<?= $i ?>">
                            <i class="fas fa-circle" style="font-size:8px;"></i>
                            <?= h($step) ?>
                        </div>
                        <?php if ($i < count($steps)-1): ?>
                        <div class="status-arrow"><i class="fas fa-chevron-right"></i></div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-group">
                        <label class="required">Trạng Thái Mới</label>
                        <select name="status" class="form-control" id="statusSelect">
                            <?php foreach (['Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
                            <option value="<?= h($s) ?>"><?= h($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ghi Chú</label>
                        <textarea name="ghi_chu" class="form-control" rows="2"
                            placeholder="Lý do từ chối, ghi chú xử lý..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Lưu Trạng Thái
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Check all
document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked);
});
document.getElementById('btnSelectAll').addEventListener('click', function() {
    var checks = document.querySelectorAll('.row-check');
    var allChecked = Array.from(checks).every(c => c.checked);
    checks.forEach(c => c.checked = !allChecked);
    document.getElementById('checkAll').checked = !allChecked;
});

// Xu Ly modal
document.querySelectorAll('.btn-xu-ly').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id     = this.dataset.id;
        var name   = this.dataset.name;
        var status = this.dataset.status;
        document.getElementById('xuLyDNId').value       = id;
        document.getElementById('xuLyDNName').textContent = name;
        // Pre-select next logical status
        var statusMap = {
            'Mới tạo':       'Chờ kiểm tra',
            'Chờ kiểm tra':  'Đang kiểm tra',
            'Đang kiểm tra': 'Chờ duyệt',
            'Chờ duyệt':     'Đã duyệt',
        };
        document.getElementById('xuLyStatus').value = statusMap[status] || 'Chờ kiểm tra';
        // Reset file
        xuLyClearFile();
        document.querySelector('#modalXuLy textarea[name=ghi_chu]').value = '';
        $('#modalXuLy').modal('show');
    });
});

// Drag-drop for xu ly
var xuLyDrop = document.getElementById('xuLyDropZone');
if (xuLyDrop) {
    xuLyDrop.addEventListener('dragover', function(e) { e.preventDefault(); this.style.background='#e8f5e9'; });
    xuLyDrop.addEventListener('dragleave', function() { this.style.background='#f8fff8'; });
    xuLyDrop.addEventListener('drop', function(e) {
        e.preventDefault(); this.style.background='#f8fff8';
        var fi = document.getElementById('xuLyFileInput');
        if (e.dataTransfer.files.length) {
            var dt = new DataTransfer();
            dt.items.add(e.dataTransfer.files[0]);
            fi.files = dt.files;
            xuLyShowFile(fi);
        }
    });
}

function xuLyShowFile(input) {
    if (!input.files || !input.files[0]) return;
    var f = input.files[0];
    if (f.size > 10*1024*1024) { showToast('File vượt quá 10MB!', 'error'); xuLyClearFile(); return; }
    document.getElementById('xuLyFileNameText').textContent = f.name;
    document.getElementById('xuLyFileName').style.display = 'block';
    document.getElementById('xuLyDropZone').style.border = '2px solid #2e7d32';
}
function xuLyClearFile() {
    document.getElementById('xuLyFileInput').value = '';
    document.getElementById('xuLyFileName').style.display = 'none';
    document.getElementById('xuLyDropZone').style.border = '2px dashed #a5d6a7';
}

// Quick status modal
document.querySelectorAll('.btn-quick-status').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id     = this.dataset.id;
        var name   = this.dataset.name;
        var status = this.dataset.status;
        document.getElementById('statusDNId').value   = id;
        document.getElementById('statusDNName').textContent = name;
        document.getElementById('statusSelect').value = status;

        // Highlight current step
        var steps = ['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt'];
        steps.forEach(function(s, i) {
            var el = document.getElementById('step_' + i);
            if (!el) return;
            el.classList.remove('active','done');
            var idx = steps.indexOf(status);
            if (i < idx) el.classList.add('done');
            else if (i === idx) el.classList.add('active');
        });

        $('#modalStatus').modal('show');
    });
});

// Batch update
document.getElementById('btnBatchUpdate').addEventListener('click', function() {
    var ids = Array.from(document.querySelectorAll('.row-check:checked')).map(c => c.value);
    var status = document.getElementById('batchStatus').value;
    if (ids.length === 0) { showToast('Vui lòng chọn ít nhất một đề nghị!', 'error'); return; }
    if (!status) { showToast('Vui lòng chọn trạng thái!', 'error'); return; }

    showConfirmDialog({
        title: 'Xác nhận cập nhật',
        html: 'Cập nhật ' + ids.length + ' đề nghị sang trạng thái "' + status + '"?',
        icon: 'warning',
        confirmButtonText: '<i class="fas fa-check mr-1"></i> Cập nhật',
        cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Promise.all(ids.map(function(id) {
            var fd = new FormData();
            fd.append('id', id);
            fd.append('status', status);
            return fetch(BASE_URL + '/pages/de_nghi.php?action=update_status', {method:'POST', body:fd});
        })).then(function() { location.reload(); });
    });
});
</script>

<?php
$extraJS = '<script>
$(document).ready(function() {
    $("#tblDeNghiTK").DataTable({
        pageLength: 15,
        searching: false,
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
        order: [[5,"desc"]]
    });
});
</script>';
include __DIR__ . '/../layouts/footer.php';
?>
