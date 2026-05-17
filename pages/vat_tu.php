<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();
$user     = Auth::user();
$db       = Database::getInstance();
$canWrite = Auth::canWrite('nha_cc_vat_tu');

// ── POST: Thêm / Sửa / Xóa ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canWrite) {
        Session::setFlash('danger', 'Bạn không có quyền thực hiện thao tác này!');
        header('Location: ' . BASE_URL . '/pages/vat_tu.php'); exit;
    }
    $act = $_POST['action'] ?? 'save';

    if ($act === 'delete') {
        $delId = trim($_POST['del_id'] ?? '');
        if ($delId) {
            $used = $db->fetchOne("SELECT COUNT(*) AS c FROM DeNghi_VatTu WHERE MaVatTu=?", [$delId]);
            if (($used['c'] ?? 0) > 0) {
                Session::setFlash('danger', 'Không thể xóa vật tư đang được sử dụng trong đề nghị!');
            } else {
                $db->query("DELETE FROM VatTu WHERE MaVatTu=?", [$delId]);
                Session::setFlash('success', 'Đã xóa vật tư thành công!');
            }
        }
        header('Location: ' . BASE_URL . '/pages/vat_tu.php'); exit;
    }

    // Thêm / Sửa
    $id    = trim($_POST['MaVatTu']    ?? '');
    $ten   = trim($_POST['TenVatTu']   ?? '');
    $dvt   = trim($_POST['DonViTinh']  ?? '');
    $nhom  = trim($_POST['NhomVatTu']  ?? '');
    $mota  = trim($_POST['MoTa']       ?? '');

    $taiLieu = null; // Cũ, bỏ
    if (!$ten) {
        Session::setFlash('danger', 'Vui lòng nhập tên vật tư!');
        header('Location: ' . BASE_URL . '/pages/vat_tu.php'); exit;
    }

    $saveId = $id;
    if ($id) {
        $db->query("UPDATE VatTu SET TenVatTu=?, DonViTinh=?, NhomVatTu=?, MoTa=? WHERE MaVatTu=?",
                   [$ten, $dvt ?: null, $nhom ?: null, $mota ?: null, $id]);
        Session::setFlash('success', 'Đã cập nhật vật tư <strong>' . h($ten) . '</strong> thành công!');
    } else {
        // Sinh mã tự động
        $prefix = 'VT';
        $last   = $db->fetchOne("SELECT MaVatTu FROM VatTu WHERE MaVatTu LIKE 'VT%' ORDER BY MaVatTu DESC LIMIT 1");
        $num    = 1;
        if ($last) { $num = intval(preg_replace('/\D/','',$last['MaVatTu'])) + 1; }
        $newId  = $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
        $dup    = $db->fetchOne("SELECT TenVatTu FROM VatTu WHERE TenVatTu=?", [$ten]);
        if ($dup) {
            Session::setFlash('danger', 'Vật tư <strong>' . h($ten) . '</strong> đã tồn tại!');
            header('Location: ' . BASE_URL . '/pages/vat_tu.php'); exit;
        }
        $db->query("INSERT INTO VatTu (MaVatTu, TenVatTu, DonViTinh, NhomVatTu, MoTa) VALUES (?,?,?,?,?)",
                   [$newId, $ten, $dvt ?: null, $nhom ?: null, $mota ?: null]);
        $saveId = $newId;
        Session::setFlash('success', 'Đã thêm vật tư <strong>' . h($ten) . '</strong> thành công! (Mã: ' . $newId . ')');
    }

    // Xử lý upload NHIỀU file
    if (!empty($_FILES['TaiLieu']['name'][0])) {
        $uploadDir = UPLOAD_PATH . 'vattu/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $files = $_FILES['TaiLieu'];
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $filename = time() . '_' . $i . '_' . basename($files['name'][$i]);
                if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $filename)) {
                    $db->query("
                        INSERT INTO TaiLieu (LoaiTaiLieu, TenFile, DuongDanFile, LoaiLienKet, MaLienKet, MaNhanVien)
                        VALUES ('Vật tư', ?, ?, 'vat_tu', ?, ?)
                    ", [$files['name'][$i], 'uploads/vattu/' . $filename, $saveId, $user['MaNhanVien'] ?? null]);
                }
            }
        }
    }
    header('Location: ' . BASE_URL . '/pages/vat_tu.php'); exit;
}

// ── GET: Danh sách ──
$search   = trim($_GET['search'] ?? '');
$nhom     = $_GET['nhom']   ?? '';
$dvt      = $_GET['dvt']    ?? '';

$where  = 'WHERE 1=1';
$params = [];
if ($search) { $where .= ' AND (TenVatTu LIKE ? OR MaVatTu LIKE ? OR MoTa LIKE ?)'; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($nhom)   { $where .= ' AND NhomVatTu=?'; $params[] = $nhom; }
if ($dvt)    { $where .= ' AND DonViTinh=?'; $params[] = $dvt; }

$list     = $db->fetchAll("SELECT * FROM VatTu $where ORDER BY NhomVatTu, TenVatTu", $params) ?: [];
$nhomList = $db->fetchAll("SELECT DISTINCT NhomVatTu FROM VatTu WHERE NhomVatTu IS NOT NULL ORDER BY NhomVatTu") ?: [];
$dvtList  = $db->fetchAll("SELECT DISTINCT DonViTinh  FROM VatTu WHERE DonViTinh  IS NOT NULL ORDER BY DonViTinh")  ?: [];

$taiLieuList = $db->fetchAll("SELECT * FROM TaiLieu WHERE LoaiLienKet='vat_tu'") ?: [];
$tlMap = [];
foreach ($taiLieuList as $tl) {
    $tlMap[$tl['MaLienKet']][] = $tl;
}
foreach ($list as &$vt) {
    $vt['TaiLieuList'] = $tlMap[$vt['MaVatTu']] ?? [];
    $vt['TaiLieuJson'] = json_encode($vt['TaiLieuList']);
}
unset($vt);

$total    = count($list);

$pageTitle  = 'Vật Tư';
$breadcrumb = [['title' => 'Vật Tư', 'url' => '#', 'active' => true]];
$flash      = Session::getFlash();
include __DIR__ . '/../app/Views/layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-boxes"></i> Kho Vật Tư</h2>
    <?php if ($canWrite): ?>
    <button class="btn btn-success" id="btnAddVT">
        <i class="fas fa-plus mr-1"></i> Thêm Vật Tư
    </button>
    <?php endif; ?>
</div>



<!-- Filter -->
<form method="GET">
<div class="filter-bar">
    <div class="filter-group" style="flex:2;min-width:240px;">
        <span class="filter-label">Tìm kiếm</span>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text" style="background:#e8f5e9;color:#2e7d32;border-color:#e2e8f0;">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            <input type="text" name="search" class="form-control"
                placeholder="Tên, mã vật tư..." value="<?= h($search) ?>">
        </div>
    </div>
    <div class="filter-group">
        <span class="filter-label">Nhóm vật tư</span>
        <select name="nhom" class="form-control" style="min-width:160px;">
            <option value="">-- Tất cả nhóm --</option>
            <?php foreach ($nhomList as $n): ?>
            <option value="<?= h($n['NhomVatTu']) ?>" <?= $nhom===$n['NhomVatTu']?'selected':'' ?>><?= h($n['NhomVatTu']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <span class="filter-label">Đơn vị tính</span>
        <select name="dvt" class="form-control" style="min-width:130px;">
            <option value="">-- ĐVT --</option>
            <?php foreach ($dvtList as $d): ?>
            <option value="<?= h($d['DonViTinh']) ?>" <?= $dvt===$d['DonViTinh']?'selected':'' ?>><?= h($d['DonViTinh']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <span class="filter-label">&nbsp;</span>
        <div style="display:flex;gap:6px;">
            <button type="submit" class="btn btn-success"><i class="fas fa-search mr-1"></i>Áp dụng</button>
            <?php if ($search||$nhom||$dvt): ?>
            <a href="<?= BASE_URL ?>/pages/vat_tu.php" class="btn btn-outline-secondary">Xóa lọc</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</form>

<div class="card">
    <div class="card-header">
        <i class="fas fa-boxes"></i> Danh Sách Vật Tư
        <span class="badge badge-success ml-1"><?= $total ?> vật tư</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($list)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-boxes fa-3x mb-3 d-block" style="color:#c8e6c9;"></i>
            <h5>Không tìm thấy vật tư</h5>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblVatTu">
                <thead>
                    <tr>
                        <th>Mã VT</th>
                        <th>Tên Vật Tư</th>
                        <th>Nhóm</th>
                        <th>Đơn Vị Tính</th>
                        <th>Mô Tả</th>
                        <th style="width:<?= $canWrite?'120px':'70px' ?>;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($list as $vt): ?>
                <tr>
                    <td><code style="color:#2e7d32;font-weight:600;"><?= h($vt['MaVatTu']) ?></code></td>
                    <td><strong><?= h($vt['TenVatTu']) ?></strong></td>
                    <td><?= $vt['NhomVatTu'] ? '<span class="badge badge-info">'.h($vt['NhomVatTu']).'</span>' : '—' ?></td>
                    <td><?= h($vt['DonViTinh'] ?? '—') ?></td>
                    <td class="text-muted" style="font-size:12px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                        title="<?= h($vt['MoTa'] ?? '') ?>"><?= h($vt['MoTa'] ?? '—') ?></td>
                    <td>
                        <button class="btn btn-sm btn-outline-success btn-view-vt"
                                title="Xem chi tiết"
                                data-id="<?= h($vt['MaVatTu']) ?>"
                                data-ten="<?= h($vt['TenVatTu']) ?>"
                                data-dvt="<?= h($vt['DonViTinh'] ?? '') ?>"
                                data-nhom="<?= h($vt['NhomVatTu'] ?? '') ?>"
                                data-mota="<?= h($vt['MoTa'] ?? '') ?>"
                                data-tailieu='<?= htmlspecialchars($vt['TaiLieuJson'], ENT_QUOTES, 'UTF-8') ?>'>
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if ($canWrite): ?>
                        <button class="btn btn-sm btn-outline-primary btn-edit-vt"
                                title="Sửa"
                                data-id="<?= h($vt['MaVatTu']) ?>"
                                data-ten="<?= h($vt['TenVatTu']) ?>"
                                data-dvt="<?= h($vt['DonViTinh'] ?? '') ?>"
                                data-nhom="<?= h($vt['NhomVatTu'] ?? '') ?>"
                                data-mota="<?= h($vt['MoTa'] ?? '') ?>"
                                data-tailieu='<?= htmlspecialchars($vt['TaiLieuJson'], ENT_QUOTES, 'UTF-8') ?>'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger btn-delete-vt"
                                title="Xóa"
                                data-id="<?= h($vt['MaVatTu']) ?>"
                                data-ten="<?= h($vt['TenVatTu']) ?>">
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

<!-- Modal Thêm / Sửa -->
<?php if ($canWrite): ?>
<div class="modal fade" id="modalVatTu" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:430px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title" id="vtModalTitle"><i class="fas fa-plus-circle mr-2"></i>Thêm Vật Tư</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/pages/vat_tu.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="MaVatTu" id="vtId">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Tên Vật Tư <span class="text-danger">*</span></label>
                        <input type="text" name="TenVatTu" id="vtTen" class="form-control" required placeholder="Nhập tên vật tư...">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Nhóm Vật Tư</label>
                            <input type="text" name="NhomVatTu" id="vtNhom" class="form-control" list="nhomSuggest" placeholder="VD: Thiết bị điện...">
                            <datalist id="nhomSuggest">
                                <?php foreach ($nhomList as $n): ?>
                                <option value="<?= h($n['NhomVatTu']) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold">Đơn Vị Tính</label>
                            <input type="text" name="DonViTinh" id="vtDvt" class="form-control" list="dvtSuggest" placeholder="VD: Cái, Bộ, m²...">
                            <datalist id="dvtSuggest">
                                <?php foreach ($dvtList as $d): ?>
                                <option value="<?= h($d['DonViTinh']) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Mô Tả</label>
                        <textarea name="MoTa" id="vtMota" class="form-control" rows="2" placeholder="Mô tả, thông số kỹ thuật..."></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold" style="color: #1b5e20;"><i class="fas fa-paperclip"></i> File Đính Kèm</label>
                        <div id="vtTaiLieuCurrent" class="file-list mb-2"></div>
                        <div class="upload-zone text-center p-4 mt-2" id="uploadZone" style="border: 2px dashed #a5d6a7; border-radius: 8px; background: #fcfcfc; cursor: pointer; transition: all 0.3s;" onclick="if(event.target.tagName !== 'BUTTON') document.getElementById('vtTaiLieu').click();">
                            <input type="file" name="TaiLieu[]" id="vtTaiLieu" class="d-none" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" onchange="addFiles(this.files)">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-2" style="color: #90caf9;"></i>
                            <div style="font-size: 15px; color: #333;">Kéo thả hoặc <span style="color: #2e7d32; text-decoration: underline;">chọn file</span></div>
                            <div style="font-size: 13px; color: #999; margin-top: 5px;">PDF, Word, Excel, Ảnh, ZIP - Tối đa 10MB</div>
                        </div>
                        <div id="newFileList" class="file-list mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fas fa-save mr-1"></i> Lưu Vật Tư
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden form for VT deletion -->
<form method="POST" action="<?= BASE_URL ?>/pages/vat_tu.php" id="formDeleteVT" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="del_id" id="vtDeleteId">
</form>
<?php endif; ?>

<!-- Modal Xem chi tiết -->
<div class="modal fade" id="modalDetailVT" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-info-circle mr-2"></i>Chi Tiết Vật Tư</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Mã Vật Tư</div>
                        <code id="dtVtId" style="font-size:14px;color:#2e7d32;font-weight:700;"></code>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Đơn Vị Tính</div>
                        <div id="dtVtDvt" style="font-weight:600;"></div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Tên Vật Tư</div>
                        <div id="dtVtTen" style="font-size:15px;font-weight:700;color:#1b5e20;"></div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Nhóm Vật Tư</div>
                        <div id="dtVtNhom"></div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Mô Tả</div>
                        <div id="dtVtMota" style="font-size:13px;color:#555;"></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Tài Liệu</div>
                        <div id="dtVtTaiLieu" style="font-size:13px;color:#555;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<style>
.filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.filter-bar .filter-group{display:flex;flex-direction:column;gap:2px;}
.filter-bar .filter-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
.filter-bar select.form-control,.filter-bar input.form-control{height:36px;font-size:13px;border-radius:6px;border-color:#e2e8f0;}
.filter-bar .btn{height:36px;font-size:13px;white-space:nowrap;}
</style>

<?php
$baseUrl = BASE_URL;
$extraJS = <<<JSEOF
<script>
$(document).ready(function(){

    // DataTable
    if ($("#tblVatTu").length) {
        $("#tblVatTu").DataTable({
            pageLength: 15,
            language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
            searching: false,
            order: [[2,"asc"],[1,"asc"]]
        });
    }

    // Nút Thêm mới
    $(document).on("click","#btnAddVT",function(){
        $("#vtModalTitle").html('<i class="fas fa-plus-circle mr-2"></i>Thêm Vật Tư');
        $("#vtId").val("");
        $("#vtTen,#vtNhom,#vtDvt,#vtMota").val("");
        $("#vtTaiLieu").val("");
        $("#vtTaiLieuCurrent").html("");
        $("#uploadPlaceholder").show();
        $("#uploadSelected").hide();
        $("#uploadZone").css("border-color", "#a5d6a7").css("background", "#fcfcfc");
        $("#modalVatTu").modal("show");
    });

    // Nút Sửa
    $(document).on("click",".btn-edit-vt",function(){
        var b = $(this);
        $("#vtModalTitle").html('<i class="fas fa-edit mr-2"></i>Sửa Vật Tư');
        $("#vtId").val(b.data("id"));
        $("#vtTen").val(b.data("ten"));
        $("#vtNhom").val(b.data("nhom"));
        $("#vtDvt").val(b.data("dvt"));
        $("#vtMota").val(b.data("mota"));
        $("#vtTaiLieu").val("");
        $("#uploadPlaceholder").show();
        $("#uploadSelected").hide();
        $("#uploadZone").css("border-color", "#a5d6a7").css("background", "#fcfcfc");
        var tl = b.data("tailieu");
        if (tl) {
            $("#vtTaiLieuCurrent").html('File hiện tại: <a href="'+BASE_URL+'/uploads/'+tl+'" target="_blank"><i class="fas fa-paperclip"></i> Xem file</a> (Chọn file mới để thay thế)');
        } else {
            $("#vtTaiLieuCurrent").html("");
        }
        $("#modalVatTu").modal("show");
    });

    // Nút Xóa
    $(document).on("click",".btn-delete-vt",function(){
        var b = $(this);
        var id = b.data("id");
        var ten = b.data("ten");
        Swal.fire({
            title: 'Xác nhận xóa',
            html: 'Bạn có chắc chắn muốn xóa vật tư<br><strong>' + ten + ' (' + id + ')</strong>?<br><small class="text-muted">Hành động này không thể hoàn tác.</small>',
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
        }).then(function(result) {
            if (result.isConfirmed) {
                $("#vtDeleteId").val(id);
                $("#formDeleteVT").submit();
            }
        });
    });

    // Nút Xem chi tiết
    $(document).on("click",".btn-view-vt",function(){
        var b = $(this);
        $("#dtVtId").text(b.data("id"));
        $("#dtVtTen").text(b.data("ten"));
        $("#dtVtDvt").text(b.data("dvt") || "—");
        $("#dtVtNhom").html(b.data("nhom") ? '<span class="badge badge-info">'+b.data("nhom")+'</span>' : '—');
        $("#dtVtMota").text(b.data("mota") || "—");
        $("#dtVtMota").text(b.data("mota") || "—");
        
        var tlList = b.data("tailieu");
        if (typeof tlList === 'string') {
            try { tlList = JSON.parse(tlList); } catch(e) { tlList = []; }
        }
        
        if (tlList && tlList.length > 0) {
            var html = '<div class="file-list">';
            tlList.forEach(function(f) {
                html += '<div class="file-item" style="padding:4px 8px;margin-bottom:4px;border-radius:4px;background:#f8f9fa;">';
                html += '<div><i class="fas fa-file-alt file-icon"></i> <a href="'+BASE_URL+'/'+f.DuongDanFile+'" target="_blank">'+f.TenFile+'</a></div>';
                html += '</div>';
            });
            html += '</div>';
            $("#dtVtTaiLieu").html(html);
        } else {
            $("#dtVtTaiLieu").text("—");
        }
        $("#modalDetailVT").modal("show");
    });

    window.updateFileName = function(input) {}; // Giữ lại hàm rỗng để khỏi lỗi nếu đâu đó gọi nhầm
    var selectedFiles = new DataTransfer();
    var newFileList = document.getElementById('newFileList');
    var fileInput = document.getElementById('vtTaiLieu');

    window.addFiles = function(files) {
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > 10 * 1024 * 1024) {
                Swal.fire({icon:'error', title:'Lỗi', text:'File vượt quá 10MB: ' + files[i].name});
                continue;
            }
            var isDup = false;
            for (var j = 0; j < selectedFiles.files.length; j++) {
                if (selectedFiles.files[j].name === files[i].name) { isDup = true; break; }
            }
            var existing = document.querySelectorAll('#vtTaiLieuCurrent .file-item a');
            for (var k = 0; k < existing.length; k++) {
                if (existing[k].textContent.trim() === files[i].name) { isDup = true; break; }
            }
            if (isDup) {
                Swal.fire({icon:'warning', title:'Trùng file!', text:'File "' + files[i].name + '" đã tồn tại (trùng tên).'});
                continue;
            }
            selectedFiles.items.add(files[i]);
        }
        fileInput.files = selectedFiles.files;
        renderFileList();
    };

    window.removeFile = function(idx) {
        var dt = new DataTransfer();
        for (var i = 0; i < selectedFiles.files.length; i++) {
            if (i !== idx) dt.items.add(selectedFiles.files[i]);
        }
        selectedFiles = dt;
        fileInput.files = dt.files;
        renderFileList();
    };

    function renderFileList() {
        newFileList.innerHTML = '';
        for (var i = 0; i < selectedFiles.files.length; i++) {
            var f = selectedFiles.files[i];
            var div = document.createElement('div');
            div.className = 'file-item';
            div.innerHTML = '<div><i class="fas fa-file-alt file-icon"></i>' + f.name +
                ' <small class="text-muted">(' + (f.size/1024).toFixed(0) + ' KB)</small></div>' +
                '<button type="button" class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation(); window.removeFile(' + i + ')"><i class="fas fa-times"></i></button>';
            newFileList.appendChild(div);
        }
    }

    var dropZone = document.getElementById('uploadZone');
    if (dropZone) {
        dropZone.addEventListener('dragover', function(e) {
            e.preventDefault(); e.stopPropagation();
            dropZone.style.borderColor = '#2e7d32'; dropZone.style.background = '#f1f8e9';
        });
        dropZone.addEventListener('dragleave', function(e) {
            e.preventDefault(); e.stopPropagation();
            dropZone.style.borderColor = '#a5d6a7'; dropZone.style.background = '#fcfcfc';
        });
        dropZone.addEventListener('drop', function(e) {
            e.preventDefault(); e.stopPropagation();
            dropZone.style.borderColor = '#a5d6a7'; dropZone.style.background = '#fcfcfc';
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                window.addFiles(e.dataTransfer.files);
            }
        });
    }

    window.deleteExistingFile = function(fileId, btn) {
        Swal.fire({
            title: 'Xóa file đính kèm?',
            text: "Hành động này sẽ xóa file khỏi hệ thống ngay lập tức!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(BASE_URL + '/api/tailieu_delete_ajax.php', { id: fileId }, function(res) {
                    if (res.success) {
                        $(btn).closest('.file-item').remove();
                    } else {
                        Swal.fire('Lỗi', res.error || 'Có lỗi xảy ra', 'error');
                    }
                }, 'json');
            }
        });
    };

    // Reset modals
    $(document).on("click","#btnAddVT",function(){
        $("#vtModalTitle").html('<i class="fas fa-plus-circle mr-2"></i>Thêm Vật Tư');
        $("#vtId").val("");
        $("#vtTen,#vtNhom,#vtDvt,#vtMota").val("");
        selectedFiles = new DataTransfer(); fileInput.files = selectedFiles.files; renderFileList();
        $("#vtTaiLieuCurrent").html("");
        $("#modalVatTu").modal("show");
    });

    $(document).on("click",".btn-edit-vt",function(){
        var b = $(this);
        $("#vtModalTitle").html('<i class="fas fa-edit mr-2"></i>Sửa Vật Tư');
        $("#vtId").val(b.data("id"));
        $("#vtTen").val(b.data("ten"));
        $("#vtNhom").val(b.data("nhom"));
        $("#vtDvt").val(b.data("dvt"));
        $("#vtMota").val(b.data("mota"));
        
        selectedFiles = new DataTransfer(); fileInput.files = selectedFiles.files; renderFileList();
        
        var tlList = b.data("tailieu");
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
        $("#vtTaiLieuCurrent").html(html);
        $("#modalVatTu").modal("show");
    });

});
</script>
JSEOF;
include __DIR__ . '/../app/Views/layouts/footer.php';
?>
