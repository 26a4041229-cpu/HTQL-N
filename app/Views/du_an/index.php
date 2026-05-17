<?php
$pageTitle  = 'Quản Lý Dự Án';
$breadcrumb = [['title' => 'Dự Án', 'url' => '#', 'active' => true]];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-project-diagram"></i> Danh Sách Dự Án</h2>
    <?php if (Auth::canWrite('du_an')): ?>
    <a href="<?= BASE_URL ?>/pages/du_an_form.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tạo Dự Án Mới
    </a>
    <?php endif; ?>
</div>

<!-- Filter Bar -->
<style>
.filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.filter-bar .filter-group{display:flex;flex-direction:column;gap:2px;}
.filter-bar .filter-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
.filter-bar select.form-control,.filter-bar input.form-control{height:36px;font-size:13px;border-radius:6px;border-color:#e2e8f0;}
.filter-bar .btn{height:36px;font-size:13px;white-space:nowrap;}
.filter-bar .date-range{display:flex;align-items:center;gap:4px;}
.filter-bar .date-range input{min-width:120px;}
.filter-bar .date-sep{color:#94a3b8;}
</style>
<form method="GET" id="duAnFilterForm">
<div class="filter-bar">
    <div class="filter-group">
        <span class="filter-label">Trạng thái DA</span>
        <select name="status" class="form-control" style="min-width:165px;">
            <option value="">Tất cả trạng thái</option>
            <?php foreach (['Mới tạo','Đang triển khai','Hoàn thành','Tạm dừng','Hủy'] as $s): ?>
            <option value="<?= h($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (!empty($cdtList)): ?>
    <div class="filter-group">
        <span class="filter-label">Chủ đầu tư</span>
        <select name="cdt" class="form-control" style="min-width:165px;">
            <option value="">Tất cả chủ đầu tư</option>
            <?php foreach ($cdtList as $c): ?>
            <option value="<?= h($c['MaChuDauTu']) ?>" <?= ($filters['cdt'] ?? '') === $c['MaChuDauTu'] ? 'selected' : '' ?>>
                <?= h(mb_substr($c['TenChuDauTu'], 0, 28)) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div class="filter-group">
        <span class="filter-label">Khoảng thời gian</span>
        <div class="date-range">
            <input type="date" name="tu_ngay" class="form-control" title="Từ ngày"
                value="<?= h($filters['tu_ngay'] ?? '') ?>">
            <span class="date-sep">→</span>
            <input type="date" name="den_ngay" class="form-control" title="Đến ngày"
                value="<?= h($filters['den_ngay'] ?? '') ?>">
        </div>
        <input type="hidden" name="time_range" value="custom">
    </div>
    <div class="filter-group">
        <span class="filter-label">&nbsp;</span>
        <div style="display:flex;gap:6px;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Áp dụng
            </button>
            <a href="<?= BASE_URL ?>/pages/du_an.php?<?= http_build_query(array_merge($_GET, ['export'=>'excel'])) ?>"
               class="btn btn-success" title="Xuất Excel">
                <i class="fas fa-file-excel"></i> Xuất Excel
            </a>
            <?php if ($filters['search'] || $filters['status'] || !empty($filters['tu_ngay']) || !empty($filters['cdt'])): ?>
            <a href="<?= BASE_URL ?>/pages/du_an.php" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
    </div>
    <input type="hidden" name="search" value="<?= h($filters['search']) ?>">
</div>
</form>

<?php
$activeFilters = array_filter([$filters['search'], $filters['status'], $filters['cdt'] ?? '', $filters['tu_ngay'] ?? '']);
if (!empty($activeFilters)):
?>
<div class="search-chips mb-2">
    <?php if ($filters['search']): ?><span class="search-chip active"><i class="fas fa-search"></i> <?= h($filters['search']) ?></span><?php endif; ?>
    <?php if ($filters['status']): ?><span class="search-chip active"><i class="fas fa-tag"></i> <?= h($filters['status']) ?></span><?php endif; ?>
    <?php if (!empty($filters['tu_ngay'])): ?><span class="search-chip active"><i class="fas fa-calendar"></i> <?= h($filters['tu_ngay']) ?><?= !empty($filters['den_ngay']) ? ' → '.h($filters['den_ngay']) : '' ?></span><?php endif; ?>
    <?php if (!empty($filters['cdt'])): ?>
        <?php $tenCDT=''; foreach($cdtList as $c){if($c['MaChuDauTu']===$filters['cdt'])$tenCDT=$c['TenChuDauTu'];} ?>
        <span class="search-chip active"><i class="fas fa-building"></i> <?= h(mb_substr($tenCDT,0,25)) ?></span>
    <?php endif; ?>
    <span class="text-muted" style="font-size:12px;align-self:center;">— <?= count($list) ?> dự án</span>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="fas fa-list"></i> Danh Sách Dự Án
        <span class="badge badge-primary ml-1"><?= count($list) ?> dự án</span>
        <?php if (!Auth::canWrite('du_an')): ?>
        <span class="badge badge-light ml-2" style="font-size:10px;border:1px solid #dee2e6;"><i class="fas fa-eye mr-1"></i>Chế độ xem</span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($list)): ?>
        <div class="empty-state">
            <i class="fas fa-project-diagram"></i>
            <h5>Chưa có dự án nào</h5>
            <p>Hãy tạo dự án đầu tiên!</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblDuAn">
                <thead>
                    <tr>
                        <th>Mã DA</th>
                        <th>Tên Dự Án</th>
                        <th>Chủ Đầu Tư</th>
                        <th>Địa Điểm</th>
                        <th>Bàn Giao</th>
                        <th>Đề Nghị</th>
                        <th>Trạng Thái</th>
                        <th style="width:120px;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $da): ?>
                <tr>
                    <td><code style="color:#2e7d32;font-weight:600;"><?= h($da['MaDuAn']) ?></code></td>
                    <td>
                        <strong><?= h($da['TenDuAn']) ?></strong>
                        <?php if ($da['LoaiDuAn']): ?>
                        <br><small class="text-muted"><?= h($da['LoaiDuAn']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= h($da['TenChuDauTu'] ?? '—') ?></td>
                    <td><?= h($da['DiaDiem'] ?? '—') ?></td>
                    <td><?= formatDate($da['NgayBanGiao']) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/pages/de_nghi.php?du_an=<?= h($da['MaDuAn']) ?>"
                           class="badge badge-info" style="cursor:pointer;">
                            <?= (int)$da['SoDeNghi'] ?> đề nghị
                        </a>
                    </td>
                    <td><?= statusBadge($da['TrangThai']) ?></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-info action-btn btn-view"
                            data-id="<?= h($da['MaDuAn']) ?>" title="Xem chi tiết">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if (Auth::canWrite('du_an')): ?>
                        <a href="<?= BASE_URL ?>/pages/du_an_form.php?id=<?= h($da['MaDuAn']) ?>"
                           class="btn btn-sm btn-outline-primary action-btn" title="Chỉnh sửa">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (Auth::hasRole(['admin','kinh_doanh']) && $da['TrangThai'] === 'Mới tạo' && (int)$da['SoDeNghi'] === 0): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger action-btn btn-delete"
                            data-id="<?= h($da['MaDuAn']) ?>"
                            data-name="<?= h($da['TenDuAn']) ?>"
                            data-status="<?= h($da['TrangThai']) ?>"
                            data-so-de-nghi="<?= (int)$da['SoDeNghi'] ?>"
                            title="Xóa">
                            <i class="fas fa-trash"></i>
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

<!-- =========================================
     Modal Xóa - Yêu cầu 1 & 2
     - Hiển thị popup chuyên nghiệp thay confirm()
     - Nếu đã có đề nghị → chỉ hiện thông báo, KHÔNG có nút Xác nhận xóa
     ========================================= -->
<div class="modal fade" id="modalDelete" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:390px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:10px;overflow:hidden;">
            <div class="modal-header" id="delHeader" style="background:#2e7d32;">
                <h5 class="modal-title" id="delTitle" style="color:#fff;font-size:15px;">
                    <i class="fas fa-trash mr-2"></i> Xóa Dự Án
                </h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body text-center py-4" id="delBody"></div>
            <div class="modal-footer justify-content-center" id="delFooter"></div>
        </div>
    </div>
</div>

<!-- Modal Xem Chi Tiết -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:780px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-project-diagram mr-2"></i> Chi Tiết Dự Án</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>
            </div>
            <div class="modal-footer">
                <a href="#" id="btnEditDetail" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Chỉnh Sửa
                </a>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
var BASE_URL = '<?= BASE_URL ?>';
var canEdit = <?= Auth::canWrite('du_an') ? 'true' : 'false' ?>;

// === Xem chi tiết ===
document.querySelectorAll('.btn-view').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id = this.dataset.id;
        document.getElementById('btnEditDetail').href = BASE_URL + '/pages/du_an_form.php?id=' + id;
        if (!canEdit) document.getElementById('btnEditDetail').style.display = 'none';
        document.getElementById('detailBody').innerHTML =
            '<div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i><p class="mt-2 text-muted">Đang tải...</p></div>';
        $('#modalDetail').modal('show');
        $.get(BASE_URL + '/pages/du_an_detail.php', {id: id}, function(html) {
            document.getElementById('detailBody').innerHTML = html;
        }).fail(function() {
            document.getElementById('detailBody').innerHTML = '<div class="alert alert-danger">Không thể tải chi tiết!</div>';
        });
    });
});

// ============================================================
// Yêu cầu 1 & 2: Xóa dự án với trung tâm xác nhận theo cùng một format
// ============================================================
document.querySelectorAll('.btn-delete').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id     = this.dataset.id;
        var name   = this.dataset.name;
        var status = this.dataset.status;
        var soDN   = parseInt(this.dataset.soDeNghi) || 0;

        if (soDN > 0) {
            return showMessageDialog('Không thể xóa',
                'Dự án <strong>"' + name + '"</strong> đã có <strong>' + soDN + ' đề nghị</strong>.<br>' +
                '<small class="text-muted">Vui lòng xóa các đề nghị trước khi xóa dự án.</small>',
                'warning');
        }

        showConfirmDialog({
            title: 'Xác nhận xóa dự án',
            html: 'Bạn có chắc chắn muốn xóa dự án <strong>"' + name + '"</strong>?<br><small class="text-muted">Hành động này không thể hoàn tác.</small>',
            icon: 'warning',
            confirmButtonText: '<i class="fas fa-trash mr-1"></i> Xóa',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy'
        }).then(function(result) {
            if (!result.isConfirmed) return;

            var fd = new FormData();
            fd.append('action', 'delete');
            fd.append('id', id);

            fetch(BASE_URL + '/pages/du_an.php', {method:'POST', body: fd})
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    showToast('Xóa dự án thành công.', 'success');
                    location.reload();
                } else {
                    showMessageDialog('Không thể xóa', data.message || 'Xảy ra lỗi khi xóa dự án.', 'error');
                }
            })
            .catch(function() {
                showMessageDialog('Lỗi', 'Không thể kết nối đến máy chủ. Vui lòng thử lại.', 'error');
            });
        });
    });
});
</script>

<?php
$extraJS = '<script>
// Toggle custom date range
document.querySelector("[name=time_range]").addEventListener("change", function() {
    document.getElementById("customDateRange").style.display = this.value === "custom" ? "flex" : "none";
});

$(document).ready(function() {
    $("#tblDuAn").DataTable({
        pageLength: 10,
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
        order: [[4,"desc"]]
    });
});
</script>';
include __DIR__ . '/../layouts/footer.php';
?>
