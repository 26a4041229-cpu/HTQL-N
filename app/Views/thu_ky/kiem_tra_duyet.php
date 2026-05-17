<?php
$pageTitle  = 'Kiểm Tra & Phê Duyệt';
$breadcrumb = [
    ['title' => 'Thư Ký', 'url' => '#', 'active' => false],
    ['title' => 'Kiểm Tra & Phê Duyệt', 'url' => '#', 'active' => true],
];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-check-circle"></i> Kiểm Tra & Phê Duyệt Đề Nghị</h2>
    <div style="display:flex;gap:8px;">
        <a href="<?= BASE_URL ?>/pages/danh_sach_de_nghi_tk.php" class="btn btn-outline-primary">
            <i class="fas fa-list-alt mr-1"></i> Danh Sách Đề Nghị
        </a>
        <a href="<?= BASE_URL ?>/pages/danh_sach_de_nghi_tk.php?export=excel&status=Ch%E1%BB%9D+duy%E1%BB%87t" class="btn btn-export">
            <i class="fas fa-file-excel mr-1"></i> Xuất Excel
        </a>
    </div>
</div>

<!-- Thống kê -->
<div class="row mb-3">
    <?php
    $stats = [
        ['label'=>'Chờ Kiểm Tra',   'val'=>$stats['cho_kiem_tra'],  'color'=>'#d97706','icon'=>'fa-clock',         'filter'=>'Chờ kiểm tra'],
        ['label'=>'Đang Kiểm Tra',  'val'=>$stats['dang_kiem_tra'], 'color'=>'#0284c7','icon'=>'fa-search',        'filter'=>'Đang kiểm tra'],
        ['label'=>'Chờ Duyệt',      'val'=>$stats['cho_duyet'],     'color'=>'#7c3aed','icon'=>'fa-hourglass-half','filter'=>'Chờ duyệt'],
        ['label'=>'Đã Duyệt',       'val'=>$stats['da_duyet'],      'color'=>'#16a34a','icon'=>'fa-check-circle',  'filter'=>'Đã duyệt'],
        ['label'=>'Từ Chối',        'val'=>$stats['tu_choi'],       'color'=>'#dc2626','icon'=>'fa-times-circle',  'filter'=>'Từ chối'],
    ];
    foreach ($stats as $st): ?>
    <div class="col-6 col-md mb-2">
        <a href="?filter_status=<?= urlencode($st['filter']) ?>" style="text-decoration:none;">
        <div class="card text-center h-100" style="border-top:3px solid <?= $st['color'] ?>;cursor:pointer;"
             <?= ($activeFilter === $st['filter']) ? 'style="border-top:3px solid '.$st['color'].';background:#f0fbf0;"' : '' ?>>
            <div class="card-body py-2 px-2">
                <div style="font-size:24px;font-weight:800;color:<?= $st['color'] ?>;"><?= $st['val'] ?></div>
                <div class="text-muted" style="font-size:11px;"><i class="fas <?= $st['icon'] ?> mr-1"></i><?= $st['label'] ?></div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- Bộ lọc -->
<div class="search-bar">
    <form method="GET">
        <div class="input-group" style="flex:1;min-width:200px;">
            <div class="input-group-prepend">
                <span class="input-group-text" style="background:#f0fbf0;color:#2e7d32;border-color:#d1d5db;">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            <input type="text" name="search" class="form-control"
                placeholder="Tìm số ĐN, tên, kỹ sư..."
                value="<?= h($filters['search'] ?? '') ?>">
        </div>
        <select name="filter_status" class="form-control" style="min-width:160px;">
            <option value="">-- Tất cả trạng thái --</option>
            <?php foreach (['Mới tạo','Chờ kiểm tra','Đang kiểm tra','Chờ duyệt','Đã duyệt','Từ chối'] as $s): ?>
            <option value="<?= h($s) ?>" <?= ($activeFilter === $s) ? 'selected' : '' ?>><?= h($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="du_an" class="form-control" style="min-width:180px;">
            <option value="">-- Tất cả dự án --</option>
            <?php foreach ($duanList as $d): ?>
            <option value="<?= h($d['MaDuAn']) ?>" <?= (($filters['du_an']??'') === $d['MaDuAn']) ? 'selected' : '' ?>>
                <?= h(mb_substr($d['TenDuAn'],0,35)) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Lọc</button>
        <a href="<?= BASE_URL ?>/pages/danh_sach_de_nghi_tk.php?export=excel&<?= http_build_query(array_intersect_key($_GET, array_flip(['search','filter_status','du_an']))) ?>" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Xuất Excel
        </a>
        <a href="<?= BASE_URL ?>/pages/thu_ky_duyet.php" class="btn btn-outline-secondary">
            <i class="fas fa-times"></i> Xóa
        </a>
    </form>
</div>

<!-- Danh sách đề nghị chờ xử lý -->
<?php if (empty($list)): ?>
<div class="empty-state">
    <i class="fas fa-check-double" style="color:#16a34a;"></i>
    <h5 class="text-success">Không có đề nghị cần xử lý</h5>
    <p>Tất cả đề nghị đã được kiểm tra!</p>
</div>
<?php else: ?>

<?php foreach ($list as $dn): ?>
<div class="thu-ky-card" id="card_<?= h($dn['MaDeNghi']) ?>">
    <!-- Card header -->
    <div class="thu-ky-card-header">
        <div>
            <code style="background:rgba(255,255,255,0.15);padding:2px 8px;border-radius:4px;font-size:12px;">
                <?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?>
            </code>
            <strong class="ml-2" style="font-size:14px;"><?= h($dn['TenDeNghi']) ?></strong>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <?= statusBadge($dn['TrangThai']) ?>
            <button class="btn btn-sm btn-light" type="button"
                data-toggle="collapse" data-target="#body_<?= h($dn['MaDeNghi']) ?>">
                <i class="fas fa-chevron-down"></i>
            </button>
        </div>
    </div>

    <!-- Meta info -->
    <div style="padding:10px 16px;background:#f8fafc;border-bottom:1px solid #e2e8f0;">
        <div class="row g-2" style="font-size:12px;color:#475569;">
            <div class="col-auto"><i class="fas fa-project-diagram mr-1 text-primary"></i><strong>Dự án:</strong> <?= h($dn['TenDuAn'] ?? '—') ?></div>
            <div class="col-auto ml-3"><i class="fas fa-user-tie mr-1 text-info"></i><strong>Kỹ sư:</strong> <?= h($dn['TenKySu'] ?? '—') ?></div>
            <div class="col-auto ml-3"><i class="fas fa-calendar mr-1 text-warning"></i><strong>Ngày tạo:</strong> <?= formatDate($dn['NgayTao']) ?></div>
            <?php if ($dn['NgayCan']): ?>
            <div class="col-auto ml-3">
                <i class="fas fa-calendar-times mr-1 <?= isOverdue($dn['NgayCan']) ? 'text-danger' : 'text-muted' ?>"></i>
                <strong>Ngày cần:</strong>
                <span class="<?= isOverdue($dn['NgayCan']) ? 'text-danger font-weight-bold' : '' ?>">
                    <?= formatDate($dn['NgayCan']) ?>
                    <?php if (isOverdue($dn['NgayCan'])): ?>
                    <span class="badge badge-danger ml-1" style="font-size:9px;">Quá hạn</span>
                    <?php endif; ?>
                </span>
            </div>
            <?php endif; ?>
            <div class="col-auto ml-3"><i class="fas fa-boxes mr-1 text-secondary"></i><strong>Vật tư:</strong> <?= (int)$dn['SoVatTu'] ?> loại</div>
        </div>

        <!-- Timeline trạng thái -->
        <div class="status-timeline mt-2">
            <?php
            $steps = [
                ['key'=>'Mới tạo',       'icon'=>'fa-file-alt'],
                ['key'=>'Chờ kiểm tra',  'icon'=>'fa-clock'],
                ['key'=>'Đang kiểm tra', 'icon'=>'fa-search'],
                ['key'=>'Chờ duyệt',     'icon'=>'fa-hourglass-half'],
                ['key'=>'Đã duyệt',      'icon'=>'fa-check-circle'],
            ];
            $currentIdx = array_search($dn['TrangThai'], array_column($steps, 'key'));
            foreach ($steps as $i => $step): ?>
            <div class="status-step <?= ($i < $currentIdx) ? 'done' : (($i == $currentIdx) ? 'active' : '') ?>">
                <i class="fas <?= $step['icon'] ?>" style="font-size:10px;"></i>
                <?= $step['key'] ?>
            </div>
            <?php if ($i < count($steps)-1): ?>
            <div class="status-arrow"><i class="fas fa-chevron-right"></i></div>
            <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($dn['TrangThai'] === 'Từ chối'): ?>
            <div class="status-step ml-2" style="background:#fee2e2;color:#b91c1c;">
                <i class="fas fa-times-circle" style="font-size:10px;"></i> Từ Chối
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collapse: Chi tiết vật tư + file -->
    <div class="collapse show" id="body_<?= h($dn['MaDeNghi']) ?>">
        <div class="p-3">
            <!-- Bảng vật tư -->
            <?php if (!empty($dn['vattu'])): ?>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                    <thead style="background:#f1f5f9;">
                        <tr>
                            <th>#</th>
                            <th>Tên Vật Tư</th>
                            <th>SL</th>
                            <th>ĐVT</th>
                            <th>Thông Số KT</th>
                            <th>Xuất Xứ</th>
                            <th>Hãng</th>
                            <th>Ngày Cần</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($dn['vattu'] as $i => $vt): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= h($vt['TenVatTu'] ?? $vt['MaVatTu']) ?></strong></td>
                        <td><?= h($vt['SoLuong']) ?></td>
                        <td><?= h($vt['DonViTinh']) ?></td>
                        <td><?= h($vt['ThongSoKyThuat']) ?></td>
                        <td><?= h($vt['XuatXu']) ?></td>
                        <td><?= h($vt['Hang']) ?></td>
                        <td><?= formatDate($vt['NgayCan']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- File đính kèm -->
            <?php if (!empty($dn['taiLieu'])): ?>
            <div class="mb-3">
                <div class="text-muted small font-weight-bold mb-1"><i class="fas fa-paperclip mr-1"></i>File đính kèm:</div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <?php foreach ($dn['taiLieu'] as $f): ?>
                    <a href="<?= BASE_URL ?>/<?= h($f['DuongDanFile']) ?>" target="_blank"
                       class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-file mr-1"></i><?= h($f['TenFile']) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Ghi chú -->
            <?php if ($dn['MoTa']): ?>
            <div class="alert alert-light py-2 small mb-3">
                <i class="fas fa-info-circle mr-1 text-info"></i><strong>Mô tả:</strong> <?= h($dn['MoTa']) ?>
            </div>
            <?php endif; ?>

            <!-- Action buttons -->
            <div class="d-flex flex-wrap" style="gap:8px;">
                <?php if ($dn['TrangThai'] === 'Mới tạo'): ?>
                <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status" enctype="multipart/form-data" style="margin:0;" class="form-status-change">
                    <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                    <input type="hidden" name="status" value="Chờ kiểm tra">
                    <div class="d-flex align-items-center gap-2" style="gap:6px;">
                        <label class="btn btn-sm btn-outline-secondary mb-0" title="Upload file kiểm duyệt">
                            <i class="fas fa-paperclip"></i>
                            <input type="file" name="file_kiem_duyet" accept=".pdf,.doc,.docx,.jpg,.png" style="display:none;"
                                onchange="this.closest('.form-status-change').querySelector('.file-name-label').textContent=this.files[0]?this.files[0].name:''">
                        </label>
                        <small class="text-muted file-name-label" style="font-size:10px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Chọn file (Tùy chọn)</small>
                        <button type="submit" class="btn btn-sm btn-warning">
                            <i class="fas fa-paper-plane mr-1"></i> Chuyển Chờ Kiểm Tra
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <?php if ($dn['TrangThai'] === 'Chờ kiểm tra'): ?>
                <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status" enctype="multipart/form-data" style="margin:0;" class="form-status-change">
                    <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                    <input type="hidden" name="status" value="Đang kiểm tra">
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <label class="btn btn-sm btn-outline-secondary mb-0" title="Upload file kiểm tra">
                            <i class="fas fa-paperclip"></i>
                            <input type="file" name="file_kiem_duyet" accept=".pdf,.doc,.docx,.jpg,.png" style="display:none;"
                                onchange="this.closest('.form-status-change').querySelector('.file-name-label').textContent=this.files[0]?this.files[0].name:''">
                        </label>
                        <small class="text-muted file-name-label" style="font-size:10px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Chọn file (Tùy chọn)</small>
                        <button type="submit" class="btn btn-sm btn-info">
                            <i class="fas fa-search mr-1"></i> Bắt Đầu Kiểm Tra
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <?php if ($dn['TrangThai'] === 'Đang kiểm tra'): ?>
                <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status" enctype="multipart/form-data" style="margin:0;" class="form-status-change">
                    <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                    <input type="hidden" name="status" value="Chờ duyệt">
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <label class="btn btn-sm btn-outline-secondary mb-0" title="Upload biên bản kiểm tra">
                            <i class="fas fa-paperclip"></i>
                            <input type="file" name="file_kiem_duyet" accept=".pdf,.doc,.docx,.jpg,.png" style="display:none;"
                                onchange="this.closest('.form-status-change').querySelector('.file-name-label').textContent=this.files[0]?this.files[0].name:''">
                        </label>
                        <small class="text-muted file-name-label" style="font-size:10px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Chọn file (Tùy chọn)</small>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-paper-plane mr-1"></i> Trình Duyệt
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <?php if ($dn['TrangThai'] === 'Chờ duyệt'): ?>
                <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status" enctype="multipart/form-data" style="margin:0;" class="form-status-change">
                    <input type="hidden" name="id" value="<?= h($dn['MaDeNghi']) ?>">
                    <input type="hidden" name="status" value="Đã duyệt">
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <label class="btn btn-sm btn-outline-secondary mb-0" title="Upload quyết định phê duyệt">
                            <i class="fas fa-paperclip"></i>
                            <input type="file" name="file_kiem_duyet" accept=".pdf,.doc,.docx,.jpg,.png" style="display:none;"
                                onchange="this.closest('.form-status-change').querySelector('.file-name-label').textContent=this.files[0]?this.files[0].name:''" required>
                        </label>
                        <small class="text-muted file-name-label" style="font-size:10px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Chọn file *</small>
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="fas fa-check-circle mr-1"></i> Phê Duyệt
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <?php if (!in_array($dn['TrangThai'], ['Đã duyệt','Từ chối'])): ?>
                <button type="button" class="btn btn-sm btn-outline-danger btn-reject"
                    data-id="<?= h($dn['MaDeNghi']) ?>"
                    data-name="<?= h($dn['TenDeNghi']) ?>">
                    <i class="fas fa-times-circle mr-1"></i> Từ Chối
                </button>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/pages/de_nghi_detail.php?id=<?= h($dn['MaDeNghi']) ?>"
                   class="btn btn-sm btn-outline-info">
                    <i class="fas fa-eye mr-1"></i> Xem Chi Tiết
                </a>

                <!-- In đề nghị -->
                <a href="<?= BASE_URL ?>/pages/print_de_nghi.php?id=<?= h($dn['MaDeNghi']) ?>"
                   target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-print mr-1"></i> In
                </a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Modal Từ Chối -->
<div class="modal fade" id="modalReject" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#c62828;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-times-circle mr-2"></i>Từ Chối Đề Nghị</h5>
                <button type="button" class="close" data-dismiss="modal"><span style="color:#fff;">&times;</span></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/de_nghi.php?action=update_status">
                <div class="modal-body">
                    <input type="hidden" name="id" id="rejectId">
                    <input type="hidden" name="status" value="Từ chối">
                    <p>Đề nghị: <strong id="rejectName"></strong></p>
                    <div class="form-group mb-0">
                        <label class="required">Lý Do Từ Chối</label>
                        <textarea name="ghi_chu" class="form-control" rows="3"
                            placeholder="Nhập lý do từ chối..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times-circle mr-1"></i> Xác Nhận Từ Chối
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.btn-reject').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('rejectId').value    = this.dataset.id;
        document.getElementById('rejectName').textContent = this.dataset.name;
        $('#modalReject').modal('show');
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
