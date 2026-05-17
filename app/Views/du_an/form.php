<?php
$isEdit    = !empty($id) && !empty($da);
$pageTitle = $isEdit ? 'Sửa Dự Án' : 'Tạo Dự Án Mới';
$breadcrumb = [
    ['title' => 'Dự Án', 'url' => BASE_URL . '/pages/du_an.php', 'active' => false],
    ['title' => $pageTitle, 'url' => '#', 'active' => true],
];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-project-diagram"></i> <?= h($pageTitle) ?></h2>
    <a href="<?= BASE_URL ?>/pages/du_an.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Quay Lại
    </a>
</div>

<form method="POST" action="<?= BASE_URL ?>/pages/du_an_form.php" enctype="multipart/form-data" id="formDuAn" novalidate>
    <input type="hidden" name="id" value="<?= h($id) ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-info-circle mr-2"></i>Thông Tin Dự Án</div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-12">
                            <label class="required">Tên Dự Án</label>
                            <input type="text" name="TenDuAn" id="tenDuAnInput" class="form-control"
                                value="<?= h($da['TenDuAn'] ?? '') ?>"
                                placeholder="Tên dự án..." required autocomplete="off">
                            <div id="tenDuAnFeedback" class="invalid-feedback" style="display:none;font-size:12px;"></div>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Loại Dự Án</label>
                            <select name="LoaiDuAn" class="form-control">
                                <option value="">-- Chọn loại dự án --</option>
                                <?php
                                $loaiDuAnList = ['Cơ điện','Nội thất','PCCC','Điện nhẹ','Điện nặng','Điều hòa','Hạ tầng','Dân dụng','Công nghiệp','Khác'];
                                $currentLoai = $da['LoaiDuAn'] ?? '';
                                foreach ($loaiDuAnList as $l):
                                    $selected = ($currentLoai === $l) ? 'selected' : '';
                                ?>
                                <option value="<?= h($l) ?>" <?= $selected ?>><?= h($l) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Quy Mô</label>
                            <select name="QuyMo" class="form-control">
                                <option value="">-- Chọn quy mô --</option>
                                <?php
                                $quyMoList = ['Nhỏ (< 1 tỷ)','Vừa (1-5 tỷ)','Lớn (5-20 tỷ)','Rất lớn (> 20 tỷ)'];
                                $currentQuyMo = $da['QuyMo'] ?? '';
                                foreach ($quyMoList as $q):
                                    $selected = ($currentQuyMo === $q) ? 'selected' : '';
                                ?>
                                <option value="<?= h($q) ?>" <?= $selected ?>><?= h($q) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-12">
                            <label>Địa Điểm</label>
                            <input type="text" name="DiaDiem" class="form-control"
                                value="<?= h($da['DiaDiem'] ?? '') ?>"
                                placeholder="Địa điểm thi công...">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Bắt Đầu</label>
                            <input type="date" name="NgayBatDau" id="ngayBatDau" class="form-control"
                                value="<?= h($da['NgayBatDau'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Bàn Giao</label>
                            <input type="date" name="NgayBanGiao" id="ngayBanGiao" class="form-control"
                                value="<?= h($da['NgayBanGiao'] ?? '') ?>">
                            <div id="ngayFeedback" class="text-danger" style="display:none;font-size:12px;margin-top:4px;"></div>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Chủ Đầu Tư</label>
                            <div class="cdt-search-wrapper">
                                <input type="text" id="cdtSearchInput" class="form-control"
                                    placeholder="Gõ tên chủ đầu tư để tìm..."
                                    value="<?= h($da['TenChuDauTu'] ?? '') ?>"
                                    autocomplete="off">
                                <input type="hidden" name="MaChuDauTu" id="cdtHidden"
                                    value="<?= h($da['MaChuDauTu'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Trạng Thái</label>
                            <?php if ($isEdit): ?>
                            <select name="TrangThai" class="form-control">
                                <?php foreach (['Mới tạo','Đang triển khai','Hoàn thành','Tạm dừng','Hủy'] as $s): ?>
                                <option value="<?= h($s) ?>" <?= ($da['TrangThai'] ?? 'Mới tạo') === $s ? 'selected' : '' ?>>
                                    <?= h($s) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php else: ?>
                            <input type="text" class="form-control" value="Mới tạo" readonly
                                style="background:#f8f9fa;color:#2e7d32;font-weight:600;cursor:not-allowed;">
                            <input type="hidden" name="TrangThai" value="Mới tạo">
                            <small class="text-muted"><i class="fas fa-info-circle"></i> Trạng thái mặc định khi tạo mới</small>
                            <?php endif; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Số Tiền Đầu Tư (VNĐ)</label>
                            <input type="number" name="SoTienDauTu" class="form-control"
                                value="<?= h($da['SoTienDauTu'] ?? '') ?>"
                                placeholder="0">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Ngày Đầu Tư</label>
                            <input type="date" name="NgayDauTu" class="form-control"
                                value="<?= h($da['NgayDauTu'] ?? '') ?>">
                        </div>
                        <div class="form-group col-12">
                            <label>Mô Tả</label>
                            <textarea name="MoTa" class="form-control" rows="3"><?= h($da['MoTa'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- File đính kèm -->
            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-paperclip mr-2"></i>File Đính Kèm</div>
                <div class="card-body">
                    <div class="file-upload-area" id="dropZone">
                        <i class="fas fa-cloud-upload-alt d-block mb-2" style="font-size:32px;color:#93c5fd;"></i>
                        <p class="mb-1">Kéo thả hoặc <label for="fileInput" class="text-primary mb-0" style="cursor:pointer;text-decoration:underline;">chọn file</label></p>
                        <p class="text-muted small mb-0">PDF, Word, Excel, Ảnh - Tối đa 10MB</p>
                        <input type="file" name="files[]" id="fileInput" multiple
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip"
                            style="display:none;">
                    </div>
                    <div class="file-list mt-2" id="fileListDisplay"></div>
                    
                    <?php if (!empty($taiLieu)): ?>
                    <div class="existing-files mt-3 pt-2 border-top">
                        <label class="text-muted small font-weight-bold mb-2">FILE ĐÃ TẢI LÊN:</label>
                        <div id="existingFileList">
                            <?php foreach ($taiLieu as $tl): 
                                $ext = strtolower(pathinfo($tl['TenFile'], PATHINFO_EXTENSION));
                                $icon = 'fa-file-alt';
                                if (in_array($ext, ['jpg','jpeg','png'])) $icon = 'fa-file-image';
                                elseif (in_array($ext, ['pdf'])) $icon = 'fa-file-pdf';
                                elseif (in_array($ext, ['xls','xlsx'])) $icon = 'fa-file-excel';
                                elseif (in_array($ext, ['doc','docx'])) $icon = 'fa-file-word';
                            ?>
                            <div class="file-item d-flex align-items-center justify-content-between p-2 mb-1" 
                                 style="background:#f8f9fa;border-radius:6px;border:1px solid #e9ecef;"
                                 id="tl-<?= $tl['MaTaiLieu'] ?>">
                                <div class="text-truncate mr-2">
                                    <i class="fas <?= $icon ?> mr-2 text-primary"></i>
                                    <a href="<?= BASE_URL ?>/<?= $tl['DuongDanFile'] ?>" target="_blank" class="text-dark"><?= h($tl['TenFile']) ?></a>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger border-0 btn-del-tl" 
                                        data-id="<?= $tl['MaTaiLieu'] ?>" title="Xóa file">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Cột phải -->
        <div class="col-lg-4">
            <div class="card mb-3 position-sticky" style="top:70px;">
                <div class="card-header"><i class="fas fa-user-tie mr-2"></i>Nhân Viên Phụ Trách</div>
                <div class="card-body">
                    <div class="nv-search-wrapper mb-3">
                        <label>Nhân Viên</label>
                        <input type="text" id="nvDuAnSearch" class="form-control"
                            placeholder="Nhập mã NV hoặc tên để tìm kiếm..."
                            value="<?= h(isset($da['MaNVPhuTrach']) && $da['MaNVPhuTrach'] ? $da['MaNVPhuTrach'].' - '.($da['TenNVPhuTrach']??'').(!empty($da['PhongBanPhuTrach']) ? ' - '.$da['PhongBanPhuTrach'] : '') : '') ?>"
                            autocomplete="off">
                        <input type="hidden" name="MaNVPhuTrach" id="nvDuAnHidden"
                            value="<?= h($da['MaNVPhuTrach'] ?? '') ?>">
                        <!-- Dropdown được tạo động bởi JS và gắn vào body -->
                    </div>
                    <div id="selectedNVCard" class="<?= empty($da['MaNVPhuTrach']) ? 'd-none' : '' ?>">
                        <div class="d-flex align-items-center p-2"
                             style="background:#f0fbf0;border-radius:6px;border:1px solid #a5d6a7;">
                            <div style="width:36px;height:36px;background:#2e7d32;border-radius:50%;
                                        display:flex;align-items:center;justify-content:center;
                                        color:#fff;font-weight:700;font-size:14px;flex-shrink:0;">
                                <?= mb_substr(h($da['TenNVPhuTrach'] ?? 'N'), 0, 1) ?>
                            </div>
                            <div class="ml-2">
                                <div id="selectedNVName" class="font-weight-bold" style="font-size:13px;">
                                    <?= h($da['TenNVPhuTrach'] ?? '') ?>
                                </div>
                                <div id="selectedNVSub" class="text-muted" style="font-size:11px;">
                                    <?= h(($da['MaNVPhuTrach'] ?? '')) ?><?= !empty($da['PhongBanPhuTrach']) ? ' — '.$da['PhongBanPhuTrach'] : '' ?>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-link ml-auto p-0 text-muted" id="clearNV" title="Bỏ chọn">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" id="btnSubmitDuAn" class="btn btn-primary btn-block">
                        <i class="fas fa-save mr-1"></i>
                        <?= $isEdit ? 'Lưu Thay Đổi' : 'Tạo Dự Án' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/pages/du_an.php" class="btn btn-outline-secondary btn-block mt-2">
                        <i class="fas fa-times mr-1"></i> Hủy
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal Thêm Chủ Đầu Tư Mới -->
<div class="modal fade" id="modalAddCdt" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-plus-circle mr-2"></i>Thêm Chủ Đầu Tư Mới</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form id="formAddCdt">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="required">Tên Chủ Đầu Tư</label>
                        <input type="text" name="TenChuDauTu" id="newCdtName" class="form-control" placeholder="VD: Tập đoàn ABC..." required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Người Liên Hệ</label>
                            <input type="text" name="NguoiLienHe" class="form-control" placeholder="Họ tên người liên hệ">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Số Điện Thoại</label>
                            <input type="text" name="DienThoai" class="form-control" placeholder="0912 345 678">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="Email" class="form-control" placeholder="contact@company.com">
                    </div>
                    <div class="form-group">
                        <label>Địa Chỉ</label>
                        <input type="text" name="DiaChi" class="form-control" placeholder="Địa chỉ công ty...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu Chủ Đầu Tư</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var BASE_URL = '<?= BASE_URL ?>';
var IS_EDIT  = <?= $isEdit ? 'true' : 'false' ?>;
var CURRENT_TEN_DU_AN = '<?= addslashes($da['TenDuAn'] ?? '') ?>';

// =============================================
// 1. Check trùng tên dự án (real-time)
// =============================================
(function() {
    var input    = document.getElementById('tenDuAnInput');
    var feedback = document.getElementById('tenDuAnFeedback');
    var timer;

    input.addEventListener('input', function() {
        clearTimeout(timer);
        var val = this.value.trim();
        feedback.style.display = 'none';
        input.classList.remove('is-invalid','is-valid');

        if (val.length < 2) return;
        // Nếu đang edit và tên không đổi thì bỏ qua
        if (IS_EDIT && val === CURRENT_TEN_DU_AN) return;

        timer = setTimeout(function() {
            fetch(BASE_URL + '/api/du_an_check_ten.php?ten=' + encodeURIComponent(val))
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.exists) {
                    input.classList.add('is-invalid');
                    feedback.textContent = '⚠ Tên dự án "' + val + '" đã tồn tại trong hệ thống!';
                    feedback.style.display = 'block';
                    feedback.style.color   = '#dc3545';
                } else {
                    input.classList.add('is-valid');
                }
            });
        }, 400);
    });
})();

// =============================================
// 2. Validate ngày bắt đầu < ngày bàn giao
// =============================================
(function() {
    var batDau   = document.getElementById('ngayBatDau');
    var banGiao  = document.getElementById('ngayBanGiao');
    var feedback = document.getElementById('ngayFeedback');

    function checkDate() {
        if (batDau.value) {
            banGiao.min = batDau.value;
        } else {
            banGiao.removeAttribute('min');
        }
        
        if (!batDau.value || !banGiao.value) {
            feedback.style.display = 'none';
            banGiao.classList.remove('is-invalid');
            return true;
        }
        if (new Date(batDau.value) >= new Date(banGiao.value)) {
            feedback.textContent = '⚠ Ngày bàn giao phải sau ngày bắt đầu!';
            feedback.style.display = 'block';
            banGiao.classList.add('is-invalid');
            return false;
        }
        feedback.style.display = 'none';
        banGiao.classList.remove('is-invalid');
        banGiao.classList.add('is-valid');
        return true;
    }
    batDau.addEventListener('change', checkDate);
    banGiao.addEventListener('change', checkDate);
    
    // Init on load for Edit mode
    checkDate();
})();

// =============================================
// 3. Form submit validation tổng hợp
// =============================================
document.getElementById('formDuAn').addEventListener('submit', function(e) {
    // Check required fields manually to override default HTML5 validation
    var requiredElements = this.querySelectorAll('[required]');
    for (var i = 0; i < requiredElements.length; i++) {
        var el = requiredElements[i];
        if (!el.value.trim()) {
            e.preventDefault();
            var labelGroup = el.closest('.form-group');
            var label = labelGroup && labelGroup.querySelector('label') ? labelGroup.querySelector('label').textContent.replace('*', '').trim() : 'Trường này';
            Swal.fire({
                icon: 'warning',
                title: 'Thiếu thông tin',
                text: 'Vui lòng nhập: ' + label
            }).then(() => {
                el.focus();
            });
            return false;
        }
    }

    var tenInput = document.getElementById('tenDuAnInput');

    // Check tên trùng
    if (tenInput.classList.contains('is-invalid')) {
        e.preventDefault();
        tenInput.focus();
        showToast('Vui lòng kiểm tra: Tên dự án đã bị trùng!', 'error');
        return false;
    }

    // Check ngày
    var batDau  = document.getElementById('ngayBatDau').value;
    var banGiao = document.getElementById('ngayBanGiao').value;
    if (batDau && banGiao && new Date(batDau) >= new Date(banGiao)) {
        e.preventDefault();
        document.getElementById('ngayFeedback').style.display = 'block';
        document.getElementById('ngayBanGiao').focus();
        showToast('Ngày bàn giao phải sau ngày bắt đầu!', 'error');
        return false;
    }
});

// =============================================
// 4. NV Search Dropdown (Mã NV - Tên - Phòng ban)
// =============================================
(function() {
    var input  = document.getElementById('nvDuAnSearch');
    var hidden = document.getElementById('nvDuAnHidden');
    var card   = document.getElementById('selectedNVCard');
    var nameEl = document.getElementById('selectedNVName');
    var subEl  = document.getElementById('selectedNVSub');
    var timer;

    // Tạo dropdown NGOÀI card sticky để tránh bị clip bởi stacking context
    var box = document.createElement('div');
    box.id = 'nvDuAnSuggestions';
    box.className = 'nv-suggestions-portal';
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

    // Cập nhật vị trí dropdown theo input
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
            fetch(BASE_URL + '/api/nhan_vien_search.php?q=' + encodeURIComponent(q), {
    credentials: 'include',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                positionBox();
                if (!data || data.length === 0) {
                    box.innerHTML = '<div style="padding:12px 14px;color:#888;font-style:italic;font-size:13px;">'
                        + '<i class="fas fa-search mr-2"></i>Không tìm thấy nhân viên phù hợp</div>';
                } else {
                    box.innerHTML = data.map(function(nv) {
                        var pb = nv.TenPhongBan || '';
                        var cv = nv.ChucVu      || '';
                        return '<div class="nv-suggestion-item" data-ma="' + nv.MaNhanVien + '" '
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

                    box.querySelectorAll('.nv-suggestion-item').forEach(function(item) {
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
                console.error('NV search error:', err);
            });
        }, 250);
    });

    document.getElementById('clearNV').addEventListener('click', function() {
        input.value = ''; hidden.value = '';
        card.classList.add('d-none');
        box.style.display = 'none';
    });

    // Đóng khi click ngoài
    document.addEventListener('click', function(e) {
        if (e.target !== input && !box.contains(e.target)) {
            box.style.display = 'none';
        }
    });

    // Cập nhật vị trí khi scroll/resize
    window.addEventListener('scroll', function() {
        if (box.style.display !== 'none') positionBox();
    }, true);
    window.addEventListener('resize', function() {
        if (box.style.display !== 'none') positionBox();
    });
})();

// =============================================
// 5. File upload drag-drop
// =============================================
(function() {
    var dropZone    = document.getElementById('dropZone');
    var fileInput   = document.getElementById('fileInput');
    var fileDisplay = document.getElementById('fileListDisplay');
    var dt = new DataTransfer();

    dropZone.addEventListener('click', function(e) { if (e.target.tagName !== 'LABEL') fileInput.click(); });
    dropZone.addEventListener('dragover', function(e) { e.preventDefault(); this.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', function() { this.classList.remove('dragover'); });
    dropZone.addEventListener('drop', function(e) {
        e.preventDefault(); this.classList.remove('dragover');
        addFiles(e.dataTransfer.files);
    });
    fileInput.addEventListener('change', function() { addFiles(this.files); });

    function addFiles(files) {
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > 10*1024*1024) { showToast('File vượt quá 10MB: ' + files[i].name, 'error'); continue; }

            var isDup = false;
            // Kiểm tra trùng trong danh sách đang chọn
            for (var j = 0; j < dt.files.length; j++) {
                if (dt.files[j].name === files[i].name) { isDup = true; break; }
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

            dt.items.add(files[i]);
        }
        fileInput.files = dt.files;
        render();
    }
    function render() {
        fileDisplay.innerHTML = '';
        for (var i = 0; i < dt.files.length; i++) {
            var f = dt.files[i];
            var d = document.createElement('div');
            d.className = 'file-item';
            d.innerHTML = '<div><i class="fas fa-file-alt file-icon"></i>' + f.name +
                ' <small class="text-muted">('+ (f.size/1024).toFixed(0)+' KB)</small></div>' +
                '<button type="button" class="btn btn-sm btn-outline-danger" data-idx="'+i+'"><i class="fas fa-times"></i></button>';
            fileDisplay.appendChild(d);
        }
        fileDisplay.querySelectorAll('button[data-idx]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var idx = parseInt(this.dataset.idx);
                var dt2 = new DataTransfer();
                for (var j = 0; j < dt.files.length; j++) { if (j !== idx) dt2.items.add(dt.files[j]); }
                dt = dt2; fileInput.files = dt.files; render();
            });
        });
    }

    // Xóa file cũ (existing files)
    document.querySelectorAll('.btn-del-tl').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.dataset.id;
            var item = document.getElementById('tl-' + id);
            
            Swal.fire({
                title: 'Xác nhận xóa?',
                text: "File sẽ bị xóa vĩnh viễn khỏi hệ thống!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Xóa ngay',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    var fd = new FormData();
                    fd.append('id', id);
                    fetch(BASE_URL + '/api/tailieu_delete_ajax.php', {
                        method: 'POST',
                        body: fd
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            item.remove();
                            showToast('Đã xóa file!', 'success');
                        } else {
                            showToast(res.error || 'Lỗi khi xóa file', 'error');
                        }
                    });
                }
            });
        });
    });
})();

// =============================================
// 6. CDT Search Dropdown (portal - tránh bị clip bởi sticky card)
// =============================================
(function() {
    var input  = document.getElementById('cdtSearchInput');
    var hidden = document.getElementById('cdtHidden');
    if (!input) return;
    var timer;

    // Tạo portal box gắn vào body giống NV dropdown
    var box = document.createElement('div');
    box.id = 'cdtSuggestionsPortal';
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
        'min-width:260px',
    ].join(';');
    document.body.appendChild(box);

    function positionBox() {
        var rect = input.getBoundingClientRect();
        box.style.top   = (rect.bottom + 2) + 'px';
        box.style.left  = rect.left + 'px';
        box.style.width = rect.width + 'px';
    }

    function renderAddBtn(q) {
        var addBtn = document.createElement('div');
        addBtn.style.cssText = 'padding:10px 14px;cursor:pointer;color:#2e7d32;font-weight:600;font-size:13px;display:flex;align-items:center;gap:6px;border-top:1px dashed #c8ddc8;background:#f8fdf8;';
        addBtn.innerHTML = '<i class="fas fa-plus-circle"></i> Thêm chủ đầu tư: <strong>' + q + '</strong>';
        addBtn.addEventListener('mouseenter', function() { this.style.background = '#e8f5e9'; });
        addBtn.addEventListener('mouseleave', function() { this.style.background = '#f8fdf8'; });
        addBtn.addEventListener('click', function() {
            document.getElementById('newCdtName').value = q;
            box.style.display = 'none';
            $('#modalAddCdt').modal('show');
        });
        return addBtn;
    }

    input.addEventListener('input', function() {
        clearTimeout(timer);
        var q = this.value.trim();
        if (q.length < 1) { box.style.display = 'none'; return; }
        timer = setTimeout(function() {
            fetch(BASE_URL + '/api/chu_dau_tu_search.php?q=' + encodeURIComponent(q), {
    credentials: 'include',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                positionBox();
                box.innerHTML = '';
                if (!data || data.error) {
                    var err = document.createElement('div');
                    err.style.cssText = 'padding:10px 14px;color:#b91c1c;font-size:12px;';
                    err.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i>Lỗi tải dữ liệu';
                    box.appendChild(err);
                } else if (data.length === 0) {
                    var empty = document.createElement('div');
                    empty.style.cssText = 'padding:10px 14px;color:#888;font-style:italic;font-size:13px;';
                    empty.innerHTML = '<i class="fas fa-search mr-2"></i>Không tìm thấy chủ đầu tư phù hợp';
                    box.appendChild(empty);
                } else {
                    data.forEach(function(c) {
                        var d = document.createElement('div');
                        d.style.cssText = 'padding:10px 14px;cursor:pointer;border-bottom:1px solid #f0f7f0;transition:background .1s;';
                        d.innerHTML = '<div style="font-size:13px;font-weight:600;color:#1b5e20;">' + c.TenChuDauTu + '</div>'
                            + '<div style="font-size:11px;color:#6b7280;margin-top:2px;">'
                            + (c.DienThoai ? '<i class="fas fa-phone" style="font-size:9px;margin-right:4px;"></i>' + c.DienThoai : '')
                            + (c.DienThoai && c.Email ? ' &nbsp;·&nbsp; ' : '')
                            + (c.Email ? '<i class="fas fa-envelope" style="font-size:9px;margin-right:4px;"></i>' + c.Email : '')
                            + '</div>';
                        d.addEventListener('mouseenter', function() { this.style.background = '#f0fbf0'; });
                        d.addEventListener('mouseleave', function() { this.style.background = ''; });
                        d.addEventListener('click', function() {
                            input.value  = c.TenChuDauTu;
                            hidden.value = c.MaChuDauTu;
                            box.style.display = 'none';
                        });
                        box.appendChild(d);
                    });
                }
                box.appendChild(renderAddBtn(q));
                box.style.display = 'block';
            })
            .catch(function() {
                positionBox();
                box.innerHTML = '';
                var err = document.createElement('div');
                err.style.cssText = 'padding:10px 14px;color:#b91c1c;font-size:12px;';
                err.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i>Lỗi kết nối';
                box.appendChild(err);
                box.appendChild(renderAddBtn(q));
                box.style.display = 'block';
            });
        }, 250);
    });

    // Đóng khi click ngoài
    document.addEventListener('click', function(e) {
        if (e.target !== input && !box.contains(e.target)) box.style.display = 'none';
    });

    // Cập nhật vị trí khi scroll/resize
    window.addEventListener('scroll', function() {
        if (box.style.display !== 'none') positionBox();
    }, true);
    window.addEventListener('resize', function() {
        if (box.style.display !== 'none') positionBox();
    });

    document.getElementById('formAddCdt').addEventListener('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
fetch(BASE_URL + '/api/chu_dau_tu_create.php', {
    method: 'POST',
    credentials: 'include',
    body: fd
})
        .then(function(res) {
            if (res.success) {
                input.value  = res.TenChuDauTu;
                hidden.value = res.MaChuDauTu;
                $('#modalAddCdt').modal('hide');
                document.getElementById('formAddCdt').reset();
            } else {
                showToast(res.message || 'Lỗi khi thêm chủ đầu tư!', 'error');
            }
        });
    });
})();
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
