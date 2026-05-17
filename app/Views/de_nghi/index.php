<?php
$isThuKy   = Auth::hasRole(['thu_ky','admin']);
$activeTab = $_GET['tab'] ?? 'danh_sach';   // danh_sach | kiem_duyet
$pageTitle  = 'Đề Nghị Mua Hàng';
$breadcrumb = [['title' => 'Đề Nghị Mua Hàng', 'url' => '#', 'active' => true]];
include __DIR__ . '/../layouts/header.php';
?>

<style>
/* Search bar theo kiểu mới - hàng ngang gọn */
.filter-bar {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 16px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}
.filter-bar .filter-label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .5px;
    min-width: 80px;
}
.filter-bar select.form-control,
.filter-bar input.form-control {
    height: 36px;
    font-size: 13px;
    border-radius: 6px;
    border-color: #e2e8f0;
}
.filter-bar .btn { height: 36px; font-size: 13px; white-space: nowrap; }
.filter-bar .date-range {
    display: flex; align-items: center; gap: 4px;
}
.filter-bar .date-range input { min-width: 130px; }
.filter-bar .date-sep { color: #94a3b8; font-size: 13px; }
.filter-group { display: flex; flex-direction: column; gap: 2px; }
.filter-group .filter-label { margin-bottom: 0; }

/* Tab styles */
.dn-tabs { display: flex; border-bottom: 2px solid #e2e8f0; margin-bottom: 16px; gap: 0; }
.dn-tab {
    padding: 10px 20px;
    font-size: 13px; font-weight: 600;
    color: #64748b; cursor: pointer;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    text-decoration: none !important;
    display: flex; align-items: center; gap: 6px;
    transition: color .15s, border-color .15s;
}
.dn-tab:hover { color: #2e7d32; }
.dn-tab.active { color: #2e7d32; border-bottom-color: #2e7d32; }
.dn-tab .tab-badge {
    background: #e8f5e9; color: #2e7d32;
    font-size: 11px; border-radius: 10px; padding: 1px 7px;
}
.dn-tab.active .tab-badge { background: #2e7d32; color: #fff; }

/* Kiểm duyệt card */
.kd-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 12px;
    overflow: hidden;
}
.kd-card-header {
    background: linear-gradient(90deg,#1b5e20,#2e7d32);
    color: #fff;
    padding: 10px 16px;
    display: flex; align-items: center; justify-content: space-between;
    cursor: pointer;
}
.kd-card-body { padding: 16px; }
.status-steps {
    display: flex; align-items: center; flex-wrap: wrap; gap: 4px;
    margin-bottom: 12px;
}
.st-step {
    padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;
    background: #f1f5f9; color: #94a3b8;
}
.st-step.done { background: #e8f5e9; color: #2e7d32; }
.st-step.active { background: #2e7d32; color: #fff; }
.st-arrow { color: #cbd5e1; font-size: 10px; }
.file-upload-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 6px; font-size: 12px;
    border: 1px dashed #94a3b8; color: #64748b; cursor: pointer;
    background: #f8fafc; transition: all .15s;
}
.file-upload-btn:hover { border-color: #2e7d32; color: #2e7d32; background: #f0fbf0; }
.file-upload-btn.has-file { border-color: #2e7d32; color: #2e7d32; background: #e8f5e9; border-style: solid; }
</style>

<div class="page-header">
    <h2><i class="fas fa-file-alt"></i> Đề Nghị Mua Hàng</h2>
    <div style="display:flex;gap:8px;">
        <?php if (Auth::canWrite('de_nghi')): ?>
        <a href="<?= BASE_URL ?>/pages/de_nghi_form.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tạo Đề Nghị Mới
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isThuKy): ?>
<!-- Tabs cho Thư ký -->
<div class="dn-tabs">
    <a href="?tab=danh_sach" class="dn-tab <?= $activeTab === 'danh_sach' ? 'active' : '' ?>">
        <i class="fas fa-list-alt"></i> Danh Sách Đề Nghị
        <span class="tab-badge"><?= count($list) ?></span>
    </a>
    <a href="?tab=kiem_duyet" class="dn-tab <?= $activeTab === 'kiem_duyet' ? 'active' : '' ?>">
        <i class="fas fa-check-circle"></i> Kiểm Tra & Phê Duyệt
        <?php
        $pending = array_filter($list, fn($x) => in_array($x['TrangThai'], ['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt']));
        ?>
        <span class="tab-badge"><?= count($pending) ?></span>
    </a>
</div>
<?php endif; ?>

<!-- =================== FILTER BAR =================== -->
<form method="GET" id="filterForm">
    <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
    <div class="filter-bar">
        <div class="filter-group">
            <span class="filter-label">Trạng thái</span>
            <select name="status" class="form-control" style="min-width:160px;">
                <option value="">Tất cả trạng thái</option>
                <?php foreach (['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
                <option value="<?= h($s) ?>" <?= ($filters['status'] === $s) ? 'selected' : '' ?>><?= h($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">Dự án</span>
            <select name="du_an" class="form-control" style="min-width:180px;">
                <option value="">Tất cả dự án</option>
                <?php foreach ($duanList as $d): ?>
                <option value="<?= h($d['MaDuAn']) ?>" <?= ($filters['du_an'] === $d['MaDuAn']) ? 'selected' : '' ?>>
                    <?= h(mb_substr($d['TenDuAn'], 0, 35)) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">Khoảng thời gian</span>
            <div class="date-range">
                <input type="date" name="tu_ngay" class="form-control"
                    value="<?= h($filters['tu_ngay'] ?? '') ?>" title="Từ ngày">
                <span class="date-sep">→</span>
                <input type="date" name="den_ngay" class="form-control"
                    value="<?= h($filters['den_ngay'] ?? '') ?>" title="Đến ngày">
            </div>
        </div>
        <div class="filter-group">
            <span class="filter-label">&nbsp;</span>
            <div style="display:flex;gap:6px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Áp dụng
                </button>
                <a href="<?= BASE_URL ?>/pages/de_nghi.php?tab=<?= h($activeTab) ?>&<?= http_build_query(array_merge($_GET, ['export'=>'excel'])) ?>"
                   class="btn btn-success" title="Xuất Excel">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </a>
                <?php if ($filters['search'] || $filters['status'] || $filters['du_an'] || !empty($filters['tu_ngay'])): ?>
                <a href="<?= BASE_URL ?>/pages/de_nghi.php?tab=<?= h($activeTab) ?>" class="btn btn-outline-secondary" title="Xóa bộ lọc">
                    Xóa bộ lọc
                </a>
                <?php endif; ?>
            </div>
        </div>
        <!-- Search text - ẩn bên trong, vẫn giữ để backward compat -->
        <input type="hidden" name="search" value="<?= h($filters['search']) ?>">
    </div>
</form>

<?php if ($activeTab !== 'kiem_duyet' || !$isThuKy): ?>
<!-- =================== TAB: DANH SÁCH =================== -->
<div class="card">
    <div class="card-header">
        <i class="fas fa-list"></i> Danh Sách Đề Nghị
        <span class="badge badge-primary ml-1"><?= count($list) ?> đề nghị</span>
        <?php if (!Auth::canWrite('de_nghi')): ?>
        <span class="badge badge-light ml-2" style="font-size:10px;border:1px solid #dee2e6;"><i class="fas fa-eye mr-1"></i>Chế độ xem</span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($list)): ?>
        <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <h5>Chưa có đề nghị nào</h5>
            <?php if (Auth::canWrite('de_nghi')): ?>
            <p><a href="<?= BASE_URL ?>/pages/de_nghi_form.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tạo đề nghị mới</a></p>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblDeNghi">
                <thead>
                    <tr>
                        <th>Số ĐN</th>
                        <th>Tên Đề Nghị</th>
                        <th>Dự Án</th>
                        <th>Kỹ Sư</th>
                        <th>Ngày Tạo</th>
                        <th>Ngày Cần</th>
                        <th>Vật Tư</th>
                        <th>Trạng Thái</th>
                        <th style="width:90px;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $dn): ?>
                <tr>
                    <td><code style="color:#2e7d32;font-weight:600;"><?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?></code></td>
                    <td><strong><?= h($dn['TenDeNghi']) ?></strong></td>
                    <td><small><?= h($dn['TenDuAn'] ?? '—') ?></small></td>
                    <td><?= h($dn['TenKySu'] ?? '—') ?></td>
                    <td><?= formatDate($dn['NgayTao']) ?></td>
                    <td>
                        <?php if ($dn['NgayCan']): ?>
                            <?= formatDate($dn['NgayCan']) ?>
                            <?php if (isOverdue($dn['NgayCan']) && !in_array($dn['TrangThai'], ['Đã duyệt'])): ?>
                            <i class="fas fa-exclamation-triangle text-danger ml-1" title="Quá hạn"></i>
                            <?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><span class="badge badge-secondary"><?= (int)$dn['SoVatTu'] ?> loại</span></td>
                    <td><?= statusBadge($dn['TrangThai']) ?></td>
                    <td>
                        <div style="display:flex; gap:4px;">
                            <a href="<?= BASE_URL ?>/pages/de_nghi_detail.php?id=<?= h($dn['MaDeNghi']) ?>"
                               class="btn btn-sm btn-outline-info action-btn" title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if (Auth::canWrite('de_nghi') && in_array($dn['TrangThai'], ['Mới tạo','Từ chối'])): ?>
                            <a href="<?= BASE_URL ?>/pages/de_nghi_form.php?id=<?= h($dn['MaDeNghi']) ?>"
                               class="btn btn-sm btn-outline-primary action-btn" title="Chỉnh sửa">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::canWrite('de_nghi') && $dn['TrangThai'] === 'Mới tạo'): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger action-btn btn-delete" 
                                    data-id="<?= h($dn['MaDeNghi']) ?>" 
                                    data-name="<?= h($dn['TenDeNghi']) ?>" title="Xóa">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                            <?php if ($isThuKy): ?>
                            <a href="?tab=kiem_duyet&highlight=<?= h($dn['MaDeNghi']) ?>" class="btn btn-sm btn-outline-warning action-btn" title="Xét duyệt">
                                <i class="fas fa-check"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- =================== TAB: KIỂM DUYỆT (Thư ký) =================== -->

<!-- Mini stats -->
<div class="row mb-3">
    <?php
    $kdStats = [
        ['l'=>'Mới Tạo',      'v'=>0,'c'=>'#78909c','f'=>'Mới tạo'],
        ['l'=>'Chờ Kiểm Tra', 'v'=>0,'c'=>'#f57c00','f'=>'Chờ kiểm tra'],
        ['l'=>'Đang Kiểm Tra','v'=>0,'c'=>'#0277bd','f'=>'Đang kiểm tra'],
        ['l'=>'Chờ Duyệt',    'v'=>0,'c'=>'#7b1fa2','f'=>'Chờ duyệt'],
        ['l'=>'Đã Duyệt',     'v'=>0,'c'=>'#2e7d32','f'=>'Đã duyệt'],
    ];
    foreach ($list as $dn) {
        foreach ($kdStats as &$st) {
            if ($dn['TrangThai'] === $st['f']) { $st['v']++; break; }
        } unset($st);
    }
    ?>
    <?php foreach ($kdStats as $st): ?>
    <div class="col mb-2" style="min-width:120px;">
        <a href="?tab=kiem_duyet&status=<?= urlencode($st['f']) ?>" style="text-decoration:none;">
        <div class="card text-center" style="border-top:3px solid <?= $st['c'] ?>;cursor:pointer;padding:8px 4px;">
            <div style="font-size:22px;font-weight:800;color:<?= $st['c'] ?>;"><?= $st['v'] ?></div>
            <div style="font-size:10px;color:#888;"><?= $st['l'] ?></div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<?php
$kdList = $list; // đã filtered từ controller
if (!empty($_GET['status'])) {
    $kdList = array_filter($list, fn($x) => $x['TrangThai'] === $_GET['status']);
}
?>
<?php if (empty($kdList)): ?>
<div class="empty-state">
    <i class="fas fa-check-double" style="color:#16a34a;"></i>
    <h5 class="text-success">Không có đề nghị cần xử lý</h5>
</div>
<?php else: ?>
<?php foreach ($kdList as $dn): ?>
<div class="kd-card" id="kd_<?= h($dn['MaDeNghi']) ?>">
    <div class="kd-card-header" onclick="toggleKD('<?= h($dn['MaDeNghi']) ?>')">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <code style="background:rgba(255,255,255,0.15);padding:2px 8px;border-radius:4px;font-size:12px;">
                <?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?>
            </code>
            <strong style="font-size:14px;"><?= h($dn['TenDeNghi']) ?></strong>
            <span style="font-size:11px;opacity:.75;"><?= h($dn['TenDuAn'] ?? '') ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <?= statusBadge($dn['TrangThai']) ?>
            <i class="fas fa-chevron-down kd-arrow" id="arrow_<?= h($dn['MaDeNghi']) ?>"></i>
        </div>
    </div>

    <div class="kd-card-body" id="body_<?= h($dn['MaDeNghi']) ?>" style="display:none;">
        <!-- Timeline -->
        <div class="status-steps">
            <?php
            $steps = ['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt'];
            $icons = ['fa-file-alt','fa-paper-plane','fa-search','fa-hourglass-half','fa-check-circle'];
            $curIdx = array_search($dn['TrangThai'], $steps);
            foreach ($steps as $i => $stp):
                $cls = $i < $curIdx ? 'done' : ($i === $curIdx ? 'active' : '');
            ?>
            <?php if ($i > 0): ?><span class="st-arrow"><i class="fas fa-chevron-right"></i></span><?php endif; ?>
            <span class="st-step <?= $cls ?>"><i class="fas <?= $icons[$i] ?> mr-1" style="font-size:9px;"></i><?= $stp ?></span>
            <?php endforeach; ?>
            <?php if ($dn['TrangThai'] === 'Từ chối'): ?>
            <span class="st-arrow"><i class="fas fa-chevron-right"></i></span>
            <span class="st-step" style="background:#fee2e2;color:#b91c1c;"><i class="fas fa-times mr-1" style="font-size:9px;"></i>Từ chối</span>
            <?php endif; ?>
        </div>

        <!-- Thông tin -->
        <div class="row mb-3" style="font-size:13px;">
            <div class="col-md-3"><strong>Kỹ sư:</strong> <?= h($dn['TenKySu'] ?? '—') ?></div>
            <div class="col-md-3"><strong>Ngày tạo:</strong> <?= formatDate($dn['NgayTao']) ?></div>
            <div class="col-md-3"><strong>Ngày cần:</strong> <?= formatDate($dn['NgayCan']) ?></div>
            <div class="col-md-3"><strong>Vật tư:</strong> <?= (int)$dn['SoVatTu'] ?> loại</div>
        </div>

        <!-- Action buttons với upload file -->
        <div class="d-flex flex-wrap" style="gap:8px;align-items:flex-end;">
            <?php
            $statusActions = [
                'Mới tạo'      => ['next' => 'Chờ kiểm tra',  'btn' => 'btn-warning',  'icon' => 'fa-paper-plane', 'label' => 'Chuyển Chờ KT',   'fileLabel' => 'File tiếp nhận', 'req' => false],
                'Chờ kiểm tra' => ['next' => 'Đang kiểm tra', 'btn' => 'btn-info',     'icon' => 'fa-search',      'label' => 'Bắt Đầu Kiểm Tra','fileLabel' => 'File kiểm tra', 'req' => false],
                'Đang kiểm tra'=> ['next' => 'Chờ duyệt',     'btn' => 'btn-primary',  'icon' => 'fa-paper-plane', 'label' => 'Trình Duyệt',      'fileLabel' => 'Biên bản KT', 'req' => false],
                'Chờ duyệt'    => ['next' => 'Đã duyệt',      'btn' => 'btn-success',  'icon' => 'fa-check-circle','label' => 'Phê Duyệt',        'fileLabel' => 'Quyết định PD', 'req' => true],
            ];
            $act = $statusActions[$dn['TrangThai']] ?? null;
            ?>
            <?php if ($act): ?>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status"
                  enctype="multipart/form-data" style="margin:0;" class="form-status-change"
                  id="form_status_<?= h($dn['MaDeNghi']) ?>">
                <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                <input type="hidden" name="status" value="<?= h($act['next']) ?>">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <label class="file-upload-btn mb-0" id="fileLabel_<?= h($dn['MaDeNghi']) ?>" title="<?= $act['fileLabel'] ?><?= $act['req'] ? ' (bắt buộc)' : ' (tùy chọn)' ?>">
                        <i class="fas fa-paperclip"></i>
                        <span id="fileLabelTxt_<?= h($dn['MaDeNghi']) ?>"><?= $act['fileLabel'] ?><?= $act['req'] ? ' *' : '' ?></span>
                        <input type="file" name="file_kiem_duyet" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                            style="display:none;" <?= $act['req'] ? 'required' : '' ?>
                            onchange="updateFileLabel('<?= h($dn['MaDeNghi']) ?>', this)">
                    </label>
                    <button type="submit" class="btn btn-sm <?= $act['btn'] ?>">
                        <i class="fas <?= $act['icon'] ?> mr-1"></i><?= $act['label'] ?>
                    </button>
                </div>
            </form>
            <?php endif; ?>

            <?php if (!in_array($dn['TrangThai'], ['Đã duyệt','Từ chối'])): ?>
            <button type="button" class="btn btn-sm btn-outline-danger btn-reject"
                data-id="<?= h($dn['MaDeNghi']) ?>" data-name="<?= h($dn['TenDeNghi']) ?>">
                <i class="fas fa-times-circle mr-1"></i> Từ Chối
            </button>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/pages/de_nghi_detail.php?id=<?= h($dn['MaDeNghi']) ?>"
               class="btn btn-sm btn-outline-info">
                <i class="fas fa-eye mr-1"></i> Chi Tiết
            </a>
            <a href="<?= BASE_URL ?>/pages/print_de_nghi.php?id=<?= h($dn['MaDeNghi']) ?>"
               target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-print mr-1"></i> In
            </a>
        </div>

        <!-- Ghi chú nếu có -->
        <?php if (!empty($dn['GhiChu'])): ?>
        <div class="alert alert-light mt-3 mb-0 py-2" style="font-size:12px;border-left:3px solid #2e7d32;">
            <i class="fas fa-info-circle mr-1 text-success"></i> <?= h($dn['GhiChu']) ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- Modal Từ chối -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:370px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#c62828;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-times-circle mr-2"></i>Từ Chối Đề Nghị</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status">
                <input type="hidden" name="id" id="rejectId">
                <input type="hidden" name="status" value="Từ chối">
                <div class="modal-body">
                    <p class="mb-2">Đề nghị: <strong id="rejectName"></strong></p>
                    <div class="form-group mb-0">
                        <label>Lý do từ chối <span class="text-danger">*</span></label>
                        <textarea name="ghi_chu" class="form-control" rows="3" placeholder="Nhập lý do từ chối..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-times-circle mr-1"></i> Xác Nhận Từ Chối</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php endif; // end kiem_duyet tab ?>
<?php endif; // end tab condition ?>

<!-- Hidden form for De Nghi deletion -->
<form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=delete" id="formDeleteDN" style="display:none;">
    <input type="hidden" name="id" id="deleteId">
</form>

<?php
$highlightId = $_GET['highlight'] ?? '';
$extraJS = <<<'JS'
<script>
function toggleKD(id) {
    var body  = document.getElementById("body_" + id);
    var arrow = document.getElementById("arrow_" + id);
    if (body.style.display === "none") {
        body.style.display = "block";
        arrow.style.transform = "rotate(180deg)";
    } else {
        body.style.display = "none";
        arrow.style.transform = "";
    }
}

function updateFileLabel(id, input) {
    var label = document.getElementById("fileLabel_" + id);
    var txt   = document.getElementById("fileLabelTxt_" + id);
    if (input.files && input.files[0]) {
        txt.textContent = input.files[0].name;
        label.classList.add("has-file");
    }
}

// Auto-open highlighted card
JS;

if ($highlightId) {
    $extraJS .= 'toggleKD("' . addslashes($highlightId) . '");';
}

$extraJS .= <<<'JS'

// Reject modal
document.querySelectorAll(".btn-reject").forEach(function(btn) {
    btn.addEventListener("click", function() {
        document.getElementById("rejectId").value   = this.dataset.id;
        document.getElementById("rejectName").textContent = this.dataset.name;
        $("#rejectModal").modal("show");
    });
});

// Delete - SweetAlert2
document.querySelectorAll(".btn-delete").forEach(function(btn) {
    btn.addEventListener("click", function() {
        var id   = this.dataset.id;
        var name = this.dataset.name;
        showConfirmDialog({
            title: 'Xác nhận xóa',
            html: 'Bạn có chắc chắn muốn xóa đề nghị<br><strong>' + name + '</strong>?<br><small class="text-muted">Hành động này sẽ xóa toàn bộ vật tư và file đính kèm liên quan.</small>',
            icon: 'warning',
            confirmButtonText: '<i class="fas fa-trash mr-1"></i> Xóa',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy',
            customClass: { popup: 'swal-smi-modal' }
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('deleteId').value = id;
                document.getElementById('formDeleteDN').submit();
            }
        });
    });
});

// DataTable for list tab
if (document.getElementById("tblDeNghi")) {
    $(document).ready(function() {
        $("#tblDeNghi").DataTable({
            pageLength: 10,
            searching: false,
            language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
            order: [[4,"desc"]]
        });
    });
}
</script>
JS;
include __DIR__ . "/../layouts/footer.php";
?>
