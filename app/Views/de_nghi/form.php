<?php
$isEdit    = !empty($id) && !empty($dn);
$pageTitle = $isEdit ? 'Sửa Đề Nghị' : 'Tạo Đề Nghị Mới';
$breadcrumb = [
    ['title' => 'Đề Nghị', 'url' => BASE_URL . '/pages/de_nghi.php', 'active' => false],
    ['title' => $pageTitle, 'url' => '#', 'active' => true],
];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-file-alt"></i> <?= h($pageTitle) ?></h2>
    <a href="<?= BASE_URL ?>/pages/de_nghi.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Quay Lại
    </a>
</div>

<form method="POST" action="<?= BASE_URL ?>/pages/de_nghi_form.php" enctype="multipart/form-data" id="formDeNghi">
    <input type="hidden" name="id" value="<?= h($id) ?>">

    <div class="row">
        <!-- Cột trái -->
        <div class="col-lg-8">
            <!-- Thông tin cơ bản -->
            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-info-circle mr-2"></i>Thông Tin Cơ Bản</div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-12">
                            <label class="required">Tên Đề Nghị</label>
                            <input type="text" name="TenDeNghi" class="form-control"
                                placeholder="Ví dụ: Đề nghị vật tư hệ thống điện - DA Samsung lần 1"
                                value="<?= h($dn['TenDeNghi'] ?? '') ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="required">Dự Án</label>
                            <div class="duan-search-wrapper">
                                <input type="text" id="duAnSearchInput" class="form-control"
                                    placeholder="Gõ mã hoặc tên dự án..."
                                    value="<?= h(!empty($dn['MaDuAn']) ? ($dn['MaDuAn'] . ' — ' . ($dn['TenDuAn'] ?? '')) : '') ?>"
                                    autocomplete="off">
                                <input type="hidden" name="MaDuAn" id="duAnHidden"
                                    value="<?= h($dn['MaDuAn'] ?? '') ?>">
                            </div>
                            <div id="selectedDuAnCard" class="mt-1 <?= empty($dn['MaDuAn']) ? 'd-none' : '' ?>">
                                <small class="text-success font-weight-bold">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    <span id="selectedDuAnName"><?= h($dn['TenDuAn'] ?? '') ?></span>
                                </small>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Loại Đề Nghị</label>
                            <select name="LoaiDeNghi" class="form-control">
                                <option value="">-- Chọn loại --</option>
                                <?php foreach (['Vật tư','Thiết bị','Dịch vụ','Khác'] as $l): ?>
                                <option value="<?= h($l) ?>" <?= ($dn['LoaiDeNghi'] ?? '') === $l ? 'selected' : '' ?>>
                                    <?= h($l) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Cần</label>
                            <input type="date" name="NgayCan" class="form-control"
                                value="<?= h($dn['NgayCan'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <!-- Yêu cầu mới: Nhân Viên Đề Nghị - tự động fill -->
                            <label>Nhân Viên Đề Nghị</label>
                            <input type="text" class="form-control" readonly
                                value="<?= h($user['MaNhanVien'] . ' — ' . $user['TenNhanVien']) ?>"
                                style="background:#f8f9fa;cursor:not-allowed;">
                            <input type="hidden" name="MaNhanVien" value="<?= h($dn['MaNhanVien'] ?? $user['MaNhanVien']) ?>">
                            <small class="text-muted"><i class="fas fa-lock fa-xs"></i> Tự động điền theo tài khoản</small>
                        </div>
                        <div class="form-group col-md-6">
                            <!-- Nhân Viên Phụ Trách - tìm kiếm dropdown portal -->
                            <label>Nhân Viên Phụ Trách</label>
                            <div class="nv-search-wrapper">
                                <input type="text" id="nvPhuTrachInput" class="form-control"
                                    placeholder="Nhập mã NV, tên hoặc phòng ban..."
                                    value="<?= h(!empty($dn['MaNVPhuTrach']) ? ($dn['MaNVPhuTrach'] . ' - ' . ($dn['TenNVPhuTrach'] ?? '')) . (!empty($dn['PhongBanPhuTrach']) ? ' - '.$dn['PhongBanPhuTrach'] : '') : '') ?>"
                                    autocomplete="off">
                                <input type="hidden" name="MaNVPhuTrach" id="nvPhuTrachHidden"
                                    value="<?= h($dn['MaNVPhuTrach'] ?? '') ?>">
                                <!-- Dropdown portal gắn vào body -->
                            </div>
                            <!-- Card hiển thị NV đã chọn -->
                            <div id="selectedNVPhuTrachCard" class="mt-2 <?= empty($dn['MaNVPhuTrach']) ? 'd-none' : '' ?>">
                                <div class="d-flex align-items-center p-2"
                                     style="background:#f0fbf0;border-radius:6px;border:1px solid #a5d6a7;">
                                    <div style="width:32px;height:32px;background:#2e7d32;border-radius:50%;
                                                display:flex;align-items:center;justify-content:center;
                                                color:#fff;font-weight:700;font-size:13px;flex-shrink:0;">
                                        <?= mb_substr(h($dn['TenNVPhuTrach'] ?? 'N'), 0, 1) ?>
                                    </div>
                                    <div class="ml-2">
                                        <div id="selectedNVPhuTrachName" class="font-weight-bold" style="font-size:13px;">
                                            <?= h($dn['TenNVPhuTrach'] ?? '') ?>
                                        </div>
                                        <div id="selectedNVPhuTrachSub" class="text-muted" style="font-size:11px;">
                                            <?= h($dn['MaNVPhuTrach'] ?? '') ?><?= !empty($dn['PhongBanPhuTrach']) ? ' — '.$dn['PhongBanPhuTrach'] : '' ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link ml-auto p-0 text-muted" id="clearNVPhuTrach" title="Bỏ chọn">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-12">
                            <label>Mô Tả / Ghi Chú</label>
                            <textarea name="MoTa" class="form-control" rows="3"
                                placeholder="Mô tả nhu cầu, yêu cầu kỹ thuật..."><?= h($dn['MoTa'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group col-12">
                            <label>Ghi Chú Nội Bộ</label>
                            <textarea name="GhiChu" class="form-control" rows="2"
                                placeholder="Ghi chú nội bộ (ưu tiên, lưu ý...)..."><?= h($dn['GhiChu'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Danh sách vật tư -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-boxes mr-2"></i>Danh Sách Vật Tư
                    <button type="button" class="btn btn-sm btn-outline-primary ml-auto" id="btnAddVT">
                        <i class="fas fa-plus"></i> Thêm Vật Tư
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" id="tblVatTu">
                            <thead>
                                <tr>
                                    <th style="width:200px;">Vật Tư</th>
                                    <th style="width:70px;">SL</th>
                                    <th style="width:80px;">ĐVT</th>
                                    <th>Thông Số KT</th>
                                    <th style="width:90px;">Xuất Xứ</th>
                                    <th style="width:90px;">Hãng</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="vtBody">
                            <?php if (!empty($vtList)): ?>
                            <?php foreach ($vtList as $vt): ?>
                            <tr class="vt-row">
                                <td>
                                    <select name="MaVatTu[]" class="form-control form-control-sm vattu-select" required>
                                        <option value="">-- Chọn --</option>
                                        <?php foreach ($allVatTu as $av): ?>
                                        <option value="<?= h($av['MaVatTu']) ?>"
                                            data-dvt="<?= h($av['DonViTinh']) ?>"
                                            <?= $vt['MaVatTu'] === $av['MaVatTu'] ? 'selected' : '' ?>>
                                            <?= h($av['TenVatTu']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="SoLuong[]" class="form-control form-control-sm" min="1" value="<?= h($vt['SoLuong']) ?>" required></td>
                                <td><input type="text" name="DonViTinh[]" class="form-control form-control-sm" value="<?= h($vt['DonViTinh']) ?>"></td>
                                <td><input type="text" name="ThongSoKyThuat[]" class="form-control form-control-sm" value="<?= h($vt['ThongSoKyThuat']) ?>"></td>
                                <td><input type="text" name="XuatXu[]" class="form-control form-control-sm" value="<?= h($vt['XuatXu']) ?>"></td>
                                <td><input type="text" name="Hang[]" class="form-control form-control-sm" value="<?= h($vt['Hang']) ?>"></td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-vt"><i class="fas fa-times"></i></button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="vtEmpty" class="text-center p-3 text-muted <?= !empty($vtList) ? 'd-none' : '' ?>">
                        <i class="fas fa-boxes mr-2"></i>Chưa có vật tư. Nhấn <strong>"Thêm Vật Tư"</strong> để thêm.
                    </div>
                </div>
            </div>

            <!-- Yêu cầu 8: Upload file đính kèm -->
            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-paperclip mr-2"></i>File Đính Kèm</div>
                <div class="card-body">
                    <?php if (!empty($taiLieu)): ?>
                    <div class="file-list mb-3">
                        <div class="text-muted small mb-2 font-weight-bold">File đã đính kèm:</div>
                        <?php foreach ($taiLieu as $f): ?>
                        <div class="file-item">
                            <div>
                                <i class="fas fa-file-alt file-icon"></i>
                                <a href="<?= BASE_URL ?>/<?= h($f['DuongDanFile']) ?>" target="_blank">
                                    <?= h($f['TenFile']) ?>
                                </a>
                                <small class="text-muted ml-2"><?= formatDateTime($f['NgayUpload']) ?></small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-del-file"
                                data-id="<?= $f['MaTaiLieu'] ?>" title="Xóa file">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Drop zone upload -->
                    <div class="file-upload-area" id="dropZone">
                        <i class="fas fa-cloud-upload-alt d-block mb-2" style="font-size:32px;color:#93c5fd;"></i>
                        <p class="mb-1 font-weight-500">Kéo thả file hoặc <label for="fileInput" class="text-primary mb-0" style="cursor:pointer;text-decoration:underline;">chọn file</label></p>
                        <p class="text-muted small mb-0">PDF, Word, Excel, Ảnh, ZIP - Tối đa 10MB mỗi file</p>
                        <input type="file" name="files[]" id="fileInput" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" style="display:none;">
                    </div>
                    <div class="file-list mt-2" id="newFileList"></div>
                </div>
            </div>
        </div>

        <!-- Cột phải: Tóm tắt -->
        <div class="col-lg-4">
            <div class="card mb-3 position-sticky" style="top:70px;">
                <div class="card-header"><i class="fas fa-info-circle mr-2"></i>Tóm Tắt</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Trạng thái:</span>
                        <span><?= statusBadge($dn['TrangThai'] ?? 'Mới tạo') ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Số vật tư:</span>
                        <span class="font-weight-bold" id="summaryVTCount"><?= count($vtList) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted small">Người tạo:</span>
                        <span class="font-weight-bold small"><?= h($user['TenNhanVien']) ?></span>
                    </div>
                    <hr>
                    <button type="submit" class="btn btn-primary btn-block" id="btnSubmit">
                        <i class="fas fa-save mr-1"></i>
                        <?= $isEdit ? 'Lưu Thay Đổi' : 'Tạo Đề Nghị' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/pages/de_nghi.php" class="btn btn-outline-secondary btn-block mt-2">
                        <i class="fas fa-times mr-1"></i> Hủy
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Template row vật tư -->
<template id="vtRowTemplate">
    <tr class="vt-row">
        <td>
            <select name="MaVatTu[]" class="form-control form-control-sm vattu-select" required>
                <option value="">-- Chọn vật tư --</option>
                <?php foreach ($allVatTu as $av): ?>
                <option value="<?= h($av['MaVatTu']) ?>" data-dvt="<?= h($av['DonViTinh']) ?>"><?= h($av['TenVatTu']) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="SoLuong[]" class="form-control form-control-sm" min="1" value="1" required></td>
        <td><input type="text" name="DonViTinh[]" class="form-control form-control-sm" placeholder="Cái, m, bộ..."></td>
        <td><input type="text" name="ThongSoKyThuat[]" class="form-control form-control-sm" placeholder="Thông số..."></td>
        <td><input type="text" name="XuatXu[]" class="form-control form-control-sm" placeholder="VN, JP..."></td>
        <td><input type="text" name="Hang[]" class="form-control form-control-sm" placeholder="Hãng SX..."></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-vt"><i class="fas fa-times"></i></button></td>
    </tr>
</template>

<script>
var BASE_URL = '<?= BASE_URL ?>';

// ============================================================
// Dự Án: tìm kiếm dropdown portal
// ============================================================
(function() {
    var input  = document.getElementById('duAnSearchInput');
    var hidden = document.getElementById('duAnHidden');
    var card   = document.getElementById('selectedDuAnCard');
    var nameEl = document.getElementById('selectedDuAnName');
    var timer;

    var box = document.createElement('div');
    box.id = 'duAnSuggestionsPortal';
    box.style.cssText = [
        'position:fixed',
        'background:#fff',
        'border:1px solid #a5d6a7',
        'border-radius:8px',
        'box-shadow:0 8px 24px rgba(46,125,50,0.16)',
        'z-index:99999',
        'display:none',
        'max-height:320px',
        'overflow-y:auto',
        'min-width:280px',
    ].join(';');
    document.body.appendChild(box);

    function positionBox() {
        var rect = input.getBoundingClientRect();
        box.style.top   = (rect.bottom + 2) + 'px';
        box.style.left  = rect.left + 'px';
        box.style.width = rect.width + 'px';
    }

    input.addEventListener('input', function() {
        clearTimeout(timer);
        var q = this.value.trim();
        // Nếu xóa hết text thì clear hidden value
        if (q.length < 1) {
            hidden.value = '';
            card.classList.add('d-none');
            box.style.display = 'none';
            return;
        }
        timer = setTimeout(function() {
            fetch(BASE_URL + '/api/du_an_search.php?q=' + encodeURIComponent(q), {
                credentials: 'include',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                positionBox();
                box.innerHTML = '';
                if (!data || data.length === 0) {
                    box.innerHTML = '<div style="padding:10px 14px;color:#888;font-style:italic;font-size:13px;"><i class="fas fa-search mr-2"></i>Không tìm thấy dự án phù hợp</div>';
                } else {
                    data.forEach(function(da) {
                        var d = document.createElement('div');
                        d.style.cssText = 'padding:10px 14px;cursor:pointer;border-bottom:1px solid #f0f7f0;transition:background .1s;';
                        var badgeColor = da.TrangThai === 'Tạm dừng' ? '#dc3545' : (da.TrangThai === 'Mới tạo' ? '#0dcaf0' : '#2e7d32');
                        d.innerHTML = '<div style="font-size:13px;font-weight:600;color:#1b5e20;">'
                            + '<code style="font-size:10px;background:#e8f5e9;color:#2e7d32;padding:2px 6px;border-radius:4px;margin-right:6px;">' + da.MaDuAn + '</code>'
                            + da.TenDuAn
                            + '</div>'
                            + '<div style="font-size:11px;color:#6b7280;margin-top:3px;">'
                            + '<span style="background:' + badgeColor + ';color:#fff;padding:1px 7px;border-radius:10px;font-size:10px;">' + da.TrangThai + '</span>'
                            + (da.TenChuDauTu ? ' &nbsp;·&nbsp; <i class="fas fa-building" style="font-size:9px;"></i> ' + da.TenChuDauTu : '')
                            + '</div>';
                        d.addEventListener('mouseenter', function() { this.style.background = '#f0fbf0'; });
                        d.addEventListener('mouseleave', function() { this.style.background = ''; });
                        d.addEventListener('click', function() {
                            if (da.TrangThai === 'Tạm dừng') {
                                Swal.fire({ icon: 'warning', title: 'Không thể chọn', text: 'Dự án "' + da.TenDuAn + '" đang ở trạng thái Tạm dừng. Không thể tạo đề nghị cho dự án này.' });
                                box.style.display = 'none';
                                return;
                            }
                            input.value  = da.MaDuAn + ' — ' + da.TenDuAn;
                            hidden.value = da.MaDuAn;
                            nameEl.textContent = da.TenDuAn;
                            card.classList.remove('d-none');
                            box.style.display = 'none';
                        });
                        box.appendChild(d);
                    });
                }
                box.style.display = 'block';
            })
            .catch(function() {
                positionBox();
                box.innerHTML = '<div style="padding:10px 14px;color:#b91c1c;font-size:12px;"><i class="fas fa-exclamation-circle mr-1"></i>Lỗi kết nối</div>';
                box.style.display = 'block';
            });
        }, 250);
    });

    document.addEventListener('click', function(e) {
        if (e.target !== input && !box.contains(e.target)) box.style.display = 'none';
    });
    window.addEventListener('scroll', function() { if (box.style.display !== 'none') positionBox(); }, true);
    window.addEventListener('resize', function() { if (box.style.display !== 'none') positionBox(); });
})();

// ============================================================
// Nhân Viên Phụ Trách: tìm kiếm dropdown portal (Mã NV - Tên - Phòng ban)
// ============================================================
(function() {
    var input  = document.getElementById('nvPhuTrachInput');

    var hidden = document.getElementById('nvPhuTrachHidden');
    var card   = document.getElementById('selectedNVPhuTrachCard');
    var nameEl = document.getElementById('selectedNVPhuTrachName');
    var subEl  = document.getElementById('selectedNVPhuTrachSub');
    var timer;

    // Tạo dropdown portal gắn vào body tránh bị clip
    var box = document.createElement('div');
    box.id = 'nvPhuTrachSuggestionsPortal';
    box.style.cssText = [
        'position:fixed',
        'background:#fff',
        'border:1px solid #a5d6a7',
        'border-radius:8px',
        'box-shadow:0 8px 24px rgba(46,125,50,0.16)',
        'z-index:99999',
        'display:none',
        'max-height:300px',
        'overflow-y:auto',
        'min-width:280px',
    ].join(';');
    document.body.appendChild(box);

    function positionBox() {
        var rect = input.getBoundingClientRect();
        box.style.top  = (rect.bottom + 2) + 'px';
        box.style.left = rect.left + 'px';
        box.style.width = rect.width + 'px';
    }

    input.addEventListener('input', function() {
        clearTimeout(timer);
        var q = this.value.trim();
        if (q.length < 1) { box.style.display = 'none'; return; }
        timer = setTimeout(function() {
           fetch(BASE_URL + '/api/nhan_vien_search.php?role=mua_hang&q=' + encodeURIComponent(q), {
    credentials: 'include',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function(data) {
                positionBox();
                if (!data || data.length === 0) {
                    box.innerHTML = '<div style="padding:12px 14px;color:#888;font-style:italic;font-size:13px;">'
                        + '<i class="fas fa-search mr-2"></i>Không tìm thấy nhân viên phù hợp</div>';
                } else {
                    box.innerHTML = data.map(function(nv) {
                        var pb = nv.TenPhongBan || '';
                        var cv = nv.ChucVu      || '';
                        return '<div class="nv-suggestion-item-dn" data-ma="' + nv.MaNhanVien + '" '
                            + 'data-ten="' + nv.TenNhanVien.replace(/"/g,'&quot;') + '" data-pb="' + pb.replace(/"/g,'&quot;') + '" '
                            + 'style="padding:9px 14px;cursor:pointer;border-bottom:1px solid #f0f7f0;transition:background .1s;"'
                            + ' onmouseenter="this.style.background=\'#f0fbf0\'" onmouseleave="this.style.background=\'\'">'
                            + '<div style="font-size:13px;font-weight:600;color:#1b5e20;">'
                            +   '<code style="font-size:10px;background:#e8f5e9;color:#2e7d32;padding:2px 7px;border-radius:4px;margin-right:7px;font-weight:700;font-family:monospace;">'
                            +     nv.MaNhanVien
                            +   '</code>'
                            +   nv.TenNhanVien
                            + '</div>'
                            + '<div style="font-size:11px;color:#6b7280;margin-top:3px;">'
                            +   (cv ? '<i class="fas fa-briefcase" style="font-size:9px;margin-right:4px;"></i>' + cv : '')
                            +   (cv && pb ? ' &nbsp;·&nbsp; ' : '')
                            +   (pb ? '<i class="fas fa-building" style="font-size:9px;margin-right:4px;"></i>' + pb : '')
                            + '</div>'
                            + '</div>';
                    }).join('');

                    box.querySelectorAll('.nv-suggestion-item-dn').forEach(function(item) {
                        item.addEventListener('click', function() {
                            var ma  = this.dataset.ma;
                            var ten = this.dataset.ten;
                            var pb  = this.dataset.pb;
                            input.value  = ma + ' - ' + ten + (pb ? ' - ' + pb : '');
                            hidden.value = ma;
                            box.style.display = 'none';
                            nameEl.textContent = ten;
                            subEl.textContent  = ma + (pb ? ' — ' + pb : '');
                            card.classList.remove('d-none');
                            var avatar = card.querySelector('div[style*="border-radius:50%"]');
                            if (avatar) avatar.textContent = ten.charAt(0).toUpperCase();
                        });
                    });
                }
                box.style.display = 'block';
            })
            .catch(function(err) {
                positionBox();
                box.innerHTML = '<div style="padding:12px 14px;color:#b91c1c;font-size:12px;">'
                    + '<i class="fas fa-exclamation-circle mr-1"></i>Lỗi tải danh sách nhân viên</div>';
                box.style.display = 'block';
            });
        }, 250);
    });

    document.getElementById('clearNVPhuTrach').addEventListener('click', function() {
        input.value = ''; hidden.value = '';
        card.classList.add('d-none');
        box.style.display = 'none';
    });

    document.addEventListener('click', function(e) {
        if (e.target !== input && !box.contains(e.target)) {
            box.style.display = 'none';
        }
    });

    window.addEventListener('scroll', function() {
        if (box.style.display !== 'none') positionBox();
    }, true);
    window.addEventListener('resize', function() {
        if (box.style.display !== 'none') positionBox();
    });
})();

// ============================================================
// Vật tư: thêm / xóa dòng
// ============================================================
function updateVTCount() {
    var count = document.querySelectorAll('#vtBody .vt-row').length;
    document.getElementById('summaryVTCount').textContent = count;
    document.getElementById('vtEmpty').classList.toggle('d-none', count > 0);
}

document.getElementById('btnAddVT').addEventListener('click', function() {
    var tmpl = document.getElementById('vtRowTemplate').content.cloneNode(true);
    document.getElementById('vtBody').appendChild(tmpl);
    bindVatTuEvents();
    updateVTCount();
});

function bindVatTuEvents() {
    document.querySelectorAll('.vattu-select').forEach(function(sel) {
        if (sel._bound) return;
        sel._bound = true;
        sel.addEventListener('change', function() {
            var dvt = this.options[this.selectedIndex].dataset.dvt;
            var row = this.closest('tr');
            if (dvt) row.querySelector('[name="DonViTinh[]"]').value = dvt;
        });
    });
    document.querySelectorAll('.btn-remove-vt').forEach(function(btn) {
        if (btn._bound) return;
        btn._bound = true;
        btn.addEventListener('click', function() {
            this.closest('.vt-row').remove();
            updateVTCount();
        });
    });
}
bindVatTuEvents();
updateVTCount();

// ============================================================
// Yêu cầu 8: Upload file với drag & drop
// ============================================================
var dropZone = document.getElementById('dropZone');
var fileInput = document.getElementById('fileInput');
var newFileList = document.getElementById('newFileList');
var selectedFiles = new DataTransfer();

dropZone.addEventListener('click', function(e) {
    if (e.target.tagName !== 'LABEL') fileInput.click();
});
dropZone.addEventListener('dragover', function(e) {
    e.preventDefault(); this.classList.add('dragover');
});
dropZone.addEventListener('dragleave', function() { this.classList.remove('dragover'); });
dropZone.addEventListener('drop', function(e) {
    e.preventDefault(); this.classList.remove('dragover');
    addFiles(e.dataTransfer.files);
});
fileInput.addEventListener('change', function() { addFiles(this.files); });

function addFiles(files) {
    for (var i = 0; i < files.length; i++) {
        if (files[i].size > 10 * 1024 * 1024) {
            showToast('File "' + files[i].name + '" vượt quá 10MB!', 'error'); continue;
        }

        var isDup = false;
        // Kiểm tra trùng trong danh sách đang chọn
        for (var j = 0; j < selectedFiles.files.length; j++) {
            if (selectedFiles.files[j].name === files[i].name) { isDup = true; break; }
        }
        // Kiểm tra trùng với file đã có trên server (nếu có)
        var existing = document.querySelectorAll('.file-item a');
        for (var k = 0; k < existing.length; k++) {
            if (existing[k].textContent.trim() === files[i].name) { isDup = true; break; }
        }
        if (isDup) {
            Swal.fire({
                icon: 'warning',
                title: 'Trùng file!',
                text: 'File "' + files[i].name + '" đã tồn tại (trùng tên). Vui lòng chọn file khác.'
            });
            continue;
        }

        selectedFiles.items.add(files[i]);
    }
    fileInput.files = selectedFiles.files;
    renderFileList();
}

function renderFileList() {
    newFileList.innerHTML = '';
    for (var i = 0; i < selectedFiles.files.length; i++) {
        var f = selectedFiles.files[i];
        var div = document.createElement('div');
        div.className = 'file-item';
        div.innerHTML = '<div><i class="fas fa-file-alt file-icon"></i>' + f.name +
            ' <small class="text-muted">(' + (f.size/1024).toFixed(0) + ' KB)</small></div>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFile(' + i + ')"><i class="fas fa-times"></i></button>';
        newFileList.appendChild(div);
    }
}

function removeFile(idx) {
    var dt = new DataTransfer();
    for (var i = 0; i < selectedFiles.files.length; i++) {
        if (i !== idx) dt.items.add(selectedFiles.files[i]);
    }
    selectedFiles = dt;
    fileInput.files = dt.files;
    renderFileList();
}

// Xóa file đã đính kèm
document.querySelectorAll('.btn-del-file').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var fileId = this.dataset.id;
        var self = this;
        showConfirmDialog({
            title: 'Xác nhận xóa file',
            html: 'Bạn có chắc chắn muốn xóa file này?',
            icon: 'warning',
            confirmButtonText: '<i class="fas fa-trash mr-1"></i> Xóa',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Hủy'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            fetch(BASE_URL + '/pages/de_nghi.php?action=delete_file', {
                method: 'POST',
                body: new URLSearchParams({file_id: fileId, ma_de_nghi: '<?= h($id) ?>'})
            }).then(r => r.json()).then(function(res) {
                if (res.success) self.closest('.file-item').remove();
            });
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
