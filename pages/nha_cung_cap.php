<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();
$user     = Auth::user();
$db       = Database::getInstance();
$canWrite = Auth::canWrite('nha_cc_vat_tu');

// ============================================================
//  POST: Thêm / Sửa / Xóa  (chỉ canWrite)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$canWrite) {
    Session::setFlash('danger', '⛔ Bạn không có quyền thực hiện thao tác này!');
    header('Location: ' . BASE_URL . '/pages/nha_cung_cap.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canWrite) {
    $action = $_POST['action'] ?? 'save';

    // ---- XÓA NCC ----
    if ($action === 'delete') {
        $delId = trim($_POST['del_id'] ?? '');
        if ($delId) {
            $hasRelated = 0;
            foreach (['DonDatHang','LichSuMuaHang','BaoGia','NhaCungCapVatTu'] as $tbl) {
                try { $r = $db->fetchOne("SELECT COUNT(*) AS c FROM $tbl WHERE MaNhaCungCap=?",[$delId]); $hasRelated += ($r['c']??0); } catch(\Throwable $e){}
            }
            if ($hasRelated > 0) {
                Session::setFlash('danger','⛔ Không thể xóa nhà cung cấp do có dữ liệu liên quan!');
            } else {
                $db->query("DELETE FROM NhaCungCap WHERE MaNhaCungCap=?",[$delId]);
                Session::setFlash('success','✅ Xóa nhà cung cấp thành công!');
            }
        }
        header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;
    }

    // ---- THÊM / SỬA ----
    $id    = trim($_POST['MaNhaCungCap']??'');
    $ten   = trim($_POST['TenNhaCungCap']??'');
    $dt    = trim($_POST['DienThoai']??'');
    $email = trim($_POST['Email']??'');

    if (!$ten) {
        Session::setFlash('danger','⚠️ Dữ liệu không hợp lệ, vui lòng nhập lại (Thiếu tên nhà cung cấp).');
        header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;
    }
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Session::setFlash('danger','⚠️ Dữ liệu không hợp lệ, vui lòng nhập lại (Email sai định dạng).');
        header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;
    }
    if ($dt && !preg_match('/^[\d\s\+\-\(\)]{7,20}$/',$dt)) {
        Session::setFlash('danger','⚠️ Dữ liệu không hợp lệ, vui lòng nhập lại (Số điện thoại sai định dạng).');
        header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;
    }

    $data = [
        'TenNhaCungCap' => $ten,
        'LoaiNCC'       => trim($_POST['LoaiNCC']??''),
        'NguoiLienHe'   => trim($_POST['NguoiLienHe']??''),
        'DienThoai'     => $dt,
        'Email'         => $email,
        'DiaChi'        => trim($_POST['DiaChi']??''),
        'TrangThai'     => trim($_POST['TrangThai']??'Hoạt động'),
    ];

    if ($id) {
        // Sửa: kiểm tra trùng với NCC khác
        if ($dt) { $dup=$db->fetchOne("SELECT MaNhaCungCap FROM NhaCungCap WHERE DienThoai=? AND MaNhaCungCap!=?",[$dt,$id]); if($dup){Session::setFlash('danger','⚠️ Thông tin nhà cung cấp bị trùng (Số điện thoại đã tồn tại).'); header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;} }
        if ($email){ $dup=$db->fetchOne("SELECT MaNhaCungCap FROM NhaCungCap WHERE Email=? AND MaNhaCungCap!=?",[$email,$id]); if($dup){Session::setFlash('danger','⚠️ Thông tin nhà cung cấp bị trùng (Email đã tồn tại).'); header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;} }
        $sets = implode(', ', array_map(fn($k)=>"$k=?", array_keys($data)));
        $vals = array_values($data); $vals[] = $id;
        $db->query("UPDATE NhaCungCap SET $sets WHERE MaNhaCungCap=?",$vals);
        Session::setFlash('success','✅ Cập nhật nhà cung cấp thành công!');
    } else {
        // Thêm: kiểm tra trùng
        if ($dt) { $dup=$db->fetchOne("SELECT MaNhaCungCap FROM NhaCungCap WHERE DienThoai=?",[$dt]); if($dup){Session::setFlash('danger','⚠️ Nhà cung cấp đã tồn tại (Số điện thoại đã được sử dụng).'); header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;} }
        if ($email){ $dup=$db->fetchOne("SELECT MaNhaCungCap FROM NhaCungCap WHERE Email=?",[$email]); if($dup){Session::setFlash('danger','⚠️ Nhà cung cấp đã tồn tại (Email đã được sử dụng).'); header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;} }
        // Sinh mã theo tên
        $words = preg_split('/\s+/', mb_strtoupper($ten));
        $prefix = 'NCC';
        foreach ($words as $w) { $prefix .= mb_substr($w,0,1); if(mb_strlen($prefix)>=6)break; }
        $prefix = mb_substr($prefix,0,6);
        $exist  = $db->fetchOne("SELECT COUNT(*) AS cnt FROM NhaCungCap WHERE MaNhaCungCap LIKE ?",[$prefix.'%']);
        $seq = ($exist['cnt']??0)+1;
        $newId = $prefix.str_pad($seq,2,'0',STR_PAD_LEFT);
        while($db->fetchOne("SELECT MaNhaCungCap FROM NhaCungCap WHERE MaNhaCungCap=?",[$newId])){ $seq++; $newId=$prefix.str_pad($seq,2,'0',STR_PAD_LEFT); }
        $data['MaNhaCungCap'] = $newId;
        $cols = implode(', ', array_keys($data));
        $phs  = implode(', ', array_fill(0,count($data),'?'));
        $db->query("INSERT INTO NhaCungCap ($cols) VALUES ($phs)", array_values($data));
        Session::setFlash('success',"✅ Thêm nhà cung cấp thành công! (Mã: $newId)");
    }
    header('Location: '.BASE_URL.'/pages/nha_cung_cap.php'); exit;
}

// ============================================================
//  AJAX: Xem chi tiết
// ============================================================
if (!empty($_GET['ajax_detail'])) {
    $detId = trim($_GET['ajax_detail']);
    $ncc   = $db->fetchOne("SELECT * FROM NhaCungCap WHERE MaNhaCungCap=?",[$detId]);
    if (!$ncc) { echo json_encode(['error'=>'Không tìm thấy']); exit; }
    $orders = [];
    try { $orders = $db->fetchAll("SELECT MaDonHang,NgayDat,TongTien,TrangThai FROM DonDatHang WHERE MaNhaCungCap=? ORDER BY NgayDat DESC LIMIT 10",[$detId]) ?: []; } catch(\Throwable $e){}
    $history = [];
    try { $history = $db->fetchAll("SELECT * FROM LichSuMuaHang WHERE MaNhaCungCap=? ORDER BY NgayMua DESC LIMIT 20",[$detId]) ?: []; } catch(\Throwable $e){}
    echo json_encode(['ncc'=>$ncc,'orders'=>$orders,'history'=>$history]);
    exit;
}

// ============================================================
//  GET: Danh sách
// ============================================================
$search  = trim($_GET['search']??'');
$tieuChi = $_GET['tieu_chi']??'all';
$loai    = $_GET['loai']??'';
$where   = 'WHERE 1=1'; $params = [];
if ($search) {
    if ($tieuChi==='ten')      { $where.=' AND TenNhaCungCap LIKE ?'; $params[]="%$search%"; }
    elseif ($tieuChi==='ma')   { $where.=' AND MaNhaCungCap LIKE ?';  $params[]="%$search%"; }
    elseif ($tieuChi==='dt')   { $where.=' AND DienThoai LIKE ?';     $params[]="%$search%"; }
    else { $where.=' AND (TenNhaCungCap LIKE ? OR MaNhaCungCap LIKE ? OR DienThoai LIKE ? OR Email LIKE ? OR NguoiLienHe LIKE ?)'; $params=array_fill(0,5,"%$search%"); }
}
if ($loai){ $where.=' AND LoaiNCC=?'; $params[]=$loai; }

if (!empty($_GET['export'])&&$_GET['export']==='excel') {
    $expList = $db->fetchAll("SELECT * FROM NhaCungCap $where ORDER BY TenNhaCungCap",$params)?:[];
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="NhaCungCap_'.date('Ymd_His').'.xls"');
    echo "\xEF\xBB\xBF<table border='1'><tr style='background:#1b5e20;color:#fff;font-weight:bold;'><th>Mã NCC</th><th>Tên Nhà Cung Cấp</th><th>Loại</th><th>Người Liên Hệ</th><th>Điện Thoại</th><th>Email</th><th>Địa Chỉ</th><th>Trạng Thái</th></tr>\n";
    foreach ($expList as $r) echo "<tr><td>".htmlspecialchars($r['MaNhaCungCap']??'')."</td><td>".htmlspecialchars($r['TenNhaCungCap']??'')."</td><td>".htmlspecialchars($r['LoaiNCC']??'')."</td><td>".htmlspecialchars($r['NguoiLienHe']??'')."</td><td>".htmlspecialchars($r['DienThoai']??'')."</td><td>".htmlspecialchars($r['Email']??'')."</td><td>".htmlspecialchars($r['DiaChi']??'')."</td><td>".htmlspecialchars($r['TrangThai']??'')."</td></tr>\n";
    echo "</table>"; exit;
}

$list     = $db->fetchAll("SELECT * FROM NhaCungCap $where ORDER BY TenNhaCungCap",$params)?:[];
$loaiList = $db->fetchAll("SELECT DISTINCT LoaiNCC FROM NhaCungCap WHERE LoaiNCC IS NOT NULL ORDER BY LoaiNCC")?:[];
$total    = count($list);

$pageTitle  = 'Nhà Cung Cấp';
$breadcrumb = [['title'=>'Nhà Cung Cấp','url'=>'#','active'=>true]];
$flash      = Session::getFlash();
include __DIR__ . '/../app/Views/layouts/header.php';
?>
<style>
.filter-bar{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.filter-bar .filter-group{display:flex;flex-direction:column;gap:2px;}
.filter-bar .filter-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
.filter-bar select.form-control,.filter-bar input.form-control{height:36px;font-size:13px;border-radius:6px;border-color:#e2e8f0;}
.filter-bar .btn{height:36px;font-size:13px;white-space:nowrap;}
.ncc-detail-label{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px;}
.ncc-detail-val{font-size:14px;color:#1e293b;margin-bottom:14px;}
.ncc-detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 24px;}
.history-empty{text-align:center;padding:24px;color:#94a3b8;font-size:13px;}
</style>

<div class="page-header">
    <h2><i class="fas fa-truck"></i> Quản Lý Nhà Cung Cấp</h2>
    <div class="d-flex align-items-center" style="gap:8px;">
        <?php if ($canWrite): ?>
        <button class="btn btn-success" id="btnAddNCC" type="button">
            <i class="fas fa-plus mr-1"></i> Thêm Nhà Cung Cấp
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Filter / Tìm kiếm -->
<form method="GET">
<div class="filter-bar">
    <div class="filter-group">
        <span class="filter-label">Tiêu chí</span>
        <select name="tieu_chi" class="form-control" style="min-width:160px;">
            <option value="all" <?=$tieuChi==='all'?'selected':''?>>Tất cả</option>
            <option value="ten" <?=$tieuChi==='ten'?'selected':''?>>Tên nhà cung cấp</option>
            <option value="ma"  <?=$tieuChi==='ma' ?'selected':''?>>Mã nhà cung cấp</option>
            <option value="dt"  <?=$tieuChi==='dt' ?'selected':''?>>Số điện thoại</option>
        </select>
    </div>
    <div class="filter-group">
        <span class="filter-label">Từ khóa tìm kiếm</span>
        <input type="text" name="search" class="form-control" style="min-width:240px;"
            placeholder="Nhập từ khóa..." value="<?=h($search)?>">
    </div>
    <div class="filter-group">
        <span class="filter-label">Loại NCC</span>
        <select name="loai" class="form-control" style="min-width:150px;">
            <option value="">Tất cả loại</option>
            <?php foreach($loaiList as $l): ?>
            <option value="<?=h($l['LoaiNCC'])?>" <?=$loai===$l['LoaiNCC']?'selected':''?>><?=h($l['LoaiNCC'])?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <span class="filter-label">&nbsp;</span>
        <div style="display:flex;gap:6px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tìm kiếm</button>
            <a href="<?=BASE_URL?>/pages/nha_cung_cap.php?export=excel&search=<?=urlencode($search)?>&tieu_chi=<?=urlencode($tieuChi)?>&loai=<?=urlencode($loai)?>" class="btn btn-success" title="Xuất Excel"><i class="fas fa-file-excel"></i> Xuất Excel</a>
            <?php if($search||$loai): ?><a href="<?=BASE_URL?>/pages/nha_cung_cap.php" class="btn btn-outline-secondary">Xóa bộ lọc</a><?php endif; ?>
        </div>
    </div>
</div>
</form>

<?php if($search||$loai): ?>
<div class="search-chips mb-2">
    <?php if($search): ?><span class="search-chip active"><i class="fas fa-search"></i> <?=h($search)?></span><?php endif; ?>
    <?php if($loai): ?><span class="search-chip active"><i class="fas fa-tag"></i> <?=h($loai)?></span><?php endif; ?>
    <span class="text-muted" style="font-size:12px;align-self:center;">— <?=$total?> kết quả</span>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="fas fa-truck"></i> Danh Sách Nhà Cung Cấp
        <span class="badge badge-primary ml-1"><?=$total?></span>
    </div>
    <div class="card-body p-0">
        <?php if(empty($list)): ?>
        <div class="empty-state">
            <i class="fas fa-truck"></i>
            <h5><?=($search||$loai)?'Không tìm thấy nhà cung cấp':'Chưa có nhà cung cấp nào'?></h5>
            <p><?=($search||$loai)?'Không tìm thấy nhà cung cấp phù hợp, vui lòng thử lại.':'Dữ liệu nhà cung cấp sẽ hiển thị tại đây.'?></p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblNCC">
                <thead><tr>
                    <th>Mã NCC</th><th>Tên Nhà Cung Cấp</th>
                    <th>Người Liên Hệ</th><th>Điện Thoại</th><th>Email</th><th>Trạng Thái</th>
                    <th style="width:<?=$canWrite?'120px':'70px'?>;">Thao Tác</th>
                </tr></thead>
                <tbody>
                <?php foreach($list as $ncc): ?>
                <tr>
                    <td><code style="color:#2e7d32;font-weight:600;"><?=h($ncc['MaNhaCungCap'])?></code></td>
                    <td>
                        <strong><?=h($ncc['TenNhaCungCap'])?></strong>
                        <?php if(!empty($ncc['LoaiNCC'])): ?><br><span class="badge badge-secondary" style="font-size:10px;"><?=h($ncc['LoaiNCC'])?></span><?php endif; ?>
                    </td>
                    <td><?=h($ncc['NguoiLienHe']??'—')?></td>
                    <td><?=h($ncc['DienThoai']??'—')?></td>
                    <td><?=h($ncc['Email']??'—')?></td>
                    <td>
                        <?php if(($ncc['TrangThai']??'')==='Hoạt động'): ?>
                        <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?><span class="badge badge-secondary"><?=h($ncc['TrangThai']??'—')?></span><?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-success btn-view-ncc" title="Xem chi tiết" data-id="<?=h($ncc['MaNhaCungCap'])?>"><i class="fas fa-eye"></i></button>
                        <?php if($canWrite): ?>
                        <button class="btn btn-sm btn-outline-primary btn-edit-ncc" title="Sửa"
                            data-id="<?=h($ncc['MaNhaCungCap'])?>" data-ten="<?=h($ncc['TenNhaCungCap'])?>"
                            data-loai="<?=h($ncc['LoaiNCC']??'')?>" data-nguoi="<?=h($ncc['NguoiLienHe']??'')?>"
                            data-dt="<?=h($ncc['DienThoai']??'')?>" data-email="<?=h($ncc['Email']??'')?>"
                            data-dia="<?=h($ncc['DiaChi']??'')?>" data-tt="<?=h($ncc['TrangThai']??'Hoạt động')?>">
                            <i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-delete-ncc" title="Xóa"
                            data-id="<?=h($ncc['MaNhaCungCap'])?>" data-ten="<?=h($ncc['TenNhaCungCap'])?>">
                            <i class="fas fa-trash"></i></button>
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

<!-- Modal Thêm / Sửa (canWrite only) -->
<?php if($canWrite): ?>
<div class="modal fade" id="modalNCC" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:470px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2e7d32;color:#fff;">
                <h5 class="modal-title" id="modalNCCTitle"><i class="fas fa-truck mr-2"></i>Thêm Nhà Cung Cấp</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <form id="formNCC" method="POST" action="<?=BASE_URL?>/pages/nha_cung_cap.php">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="MaNhaCungCap" id="nccId">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-12">
                            <label>Tên Nhà Cung Cấp <span class="text-danger">*</span></label>
                            <input type="text" name="TenNhaCungCap" id="nccTen" class="form-control" required placeholder="Tên nhà cung cấp...">
                            <small class="form-text text-muted" id="nccMaPreview"></small>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Loại NCC</label>
                            <select name="LoaiNCC" id="nccLoai" class="form-control">
                                <option value="">-- Chọn loại --</option>
                                <?php foreach(['Nhà sản xuất','Nhà phân phối','Đại lý','Nhập khẩu','Khác'] as $l): ?>
                                <option value="<?=h($l)?>"><?=h($l)?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Trạng Thái</label>
                            <select name="TrangThai" id="nccTT" class="form-control">
                                <option value="Hoạt động">Hoạt động</option>
                                <option value="Ngừng hợp tác">Ngừng hợp tác</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Người Liên Hệ</label>
                            <input type="text" name="NguoiLienHe" id="nccNguoi" class="form-control" placeholder="Họ tên người liên hệ">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Số Điện Thoại</label>
                            <input type="text" name="DienThoai" id="nccDT" class="form-control" placeholder="0912 345 678">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Email</label>
                            <input type="email" name="Email" id="nccEmail" class="form-control" placeholder="contact@company.com">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Địa Chỉ</label>
                            <input type="text" name="DiaChi" id="nccDia" class="form-control" placeholder="Địa chỉ...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden form for NCC deletion -->
<form method="POST" action="<?=BASE_URL?>/pages/nha_cung_cap.php" id="formDeleteNCC" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="del_id" id="deleteNccId">
</form>
<?php endif; ?>

<!-- Modal Xem Chi Tiết (tất cả role) -->
<div class="modal fade" id="modalDetailNCC" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1b5e20,#2e7d32);color:#fff;">
                <h5 class="modal-title"><i class="fas fa-info-circle mr-2"></i>Chi Tiết Nhà Cung Cấp</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>
            </div>
            <div class="modal-footer">
                <?php if($canWrite): ?>
                <button type="button" class="btn btn-primary" id="btnDetailEdit" style="display:none;"><i class="fas fa-edit mr-1"></i>Sửa</button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<?php
$cw      = $canWrite ? 'true' : 'false';
$baseUrl = BASE_URL;
$extraJS = <<<JS
<script>
$(document).ready(function(){

    // =============================================
    // DataTable — init sau khi DOM sẵn sàng
    // =============================================
    $("#tblNCC").DataTable({
        pageLength: 15,
        searching: false,
        order: [[1,"asc"]],
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" }
    });

    // =============================================
    // Helper escape HTML
    // =============================================
    function esc(s){
        if(s===null||s===undefined) return '—';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // =============================================
    // Validate form NCC — hiện thông báo ngay trong modal
    // =============================================
    function showModalAlert(msg, type) {
        type = type || "danger";
        $("#nccModalAlert").remove();
        var alert = $('<div id="nccModalAlert" class="alert alert-'+type+' alert-dismissible py-2 px-3 mb-3" style="font-size:13px;">'
            +'<i class="fas fa-'+(type==="danger"?"exclamation-triangle":"check-circle")+' mr-2"></i>'+msg
            +'<button type="button" class="close py-1" data-dismiss="alert"><span>&times;</span></button></div>');
        $("#formNCC .modal-body").prepend(alert);
        alert[0].scrollIntoView({behavior:"smooth",block:"nearest"});
    }

    function validateNCC() {
        var errors = [];
        var ten   = $.trim($("#nccTen").val());
        var nguoi = $.trim($("#nccNguoi").val());
        var dt    = $.trim($("#nccDT").val());
        var email = $.trim($("#nccEmail").val());
        var dia   = $.trim($("#nccDia").val());
        var loai  = $("#nccLoai").val();

        if (!ten)   errors.push("Tên nhà cung cấp");
        if (!loai)  errors.push("Loại NCC");
        if (!nguoi) errors.push("Người liên hệ");
        if (!dt)    errors.push("Số điện thoại");
        if (!email) errors.push("Email");
        if (!dia)   errors.push("Địa chỉ");

        if (errors.length > 0) {
            showModalAlert("Vui lòng nhập đầy đủ: <strong>" + errors.join(", ") + "</strong>");
            // highlight trường thiếu
            $("#nccTen").toggleClass("is-invalid", !ten);
            $("#nccLoai").toggleClass("is-invalid", !loai);
            $("#nccNguoi").toggleClass("is-invalid", !nguoi);
            $("#nccDT").toggleClass("is-invalid", !dt);
            $("#nccEmail").toggleClass("is-invalid", !email);
            $("#nccDia").toggleClass("is-invalid", !dia);
            return false;
        }
        // Validate email format
        var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRe.test(email)) {
            showModalAlert("Email không đúng định dạng (vd: contact@company.com)");
            $("#nccEmail").addClass("is-invalid");
            return false;
        }
        // Validate phone format
        var dtRe = /^[\d\s\+\-\(\)]{7,20}$/;
        if (!dtRe.test(dt)) {
            showModalAlert("Số điện thoại không hợp lệ (chỉ chứa số, dấu +, -, khoảng trắng)");
            $("#nccDT").addClass("is-invalid");
            return false;
        }
        return true;
    }

    // Xóa highlight khi user nhập lại
    $(document).on("input change","#nccTen,#nccLoai,#nccNguoi,#nccDT,#nccEmail,#nccDia,#nccTT",function(){
        $(this).removeClass("is-invalid");
    });

    // Submit form với validation
    $(document).on("submit","#formNCC",function(e){
        if (!validateNCC()) {
            e.preventDefault();
            return false;
        }
    });

    // Nút Thêm mới
    $(document).on("click","#btnAddNCC",function(){
        $("#modalNCCTitle").html('<i class="fas fa-plus-circle mr-2"></i>Thêm Nhà Cung Cấp');
        $("#formNCC")[0].reset();
        $("#nccId").val("");
        $("#nccMaPreview").text("");
        $("#nccModalAlert").remove();
        $(".is-invalid").removeClass("is-invalid");
        $("#modalNCC").modal("show");
    });

    // Preview mã NCC theo tên (chỉ khi thêm mới)
    $(document).on("input","#nccTen",function(){
        if($("#nccId").val()) { $("#nccMaPreview").text(""); return; }
        var words=$(this).val().trim().toUpperCase().split(/\s+/);
        var p="NCC";
        for(var i=0;i<words.length;i++){ p+=words[i].charAt(0); if(p.length>=6) break; }
        p=p.substring(0,6);
        $("#nccMaPreview").text(p ? "Mã dự kiến: "+p+"01, "+p+"02, ..." : "");
    });

    // =============================================
    // Nút Sửa — dùng event delegation để hoạt động với DataTable pagination
    // =============================================
    $(document).on("click",".btn-edit-ncc",function(e){
        e.stopPropagation();
        var btn=$(this);
        $("#modalNCCTitle").html("<i class='fas fa-edit mr-2'></i>Sửa Nhà Cung Cấp");
        $("#nccId").val(btn.data("id"));
        $("#nccTen").val(btn.data("ten"));
        $("#nccLoai").val(btn.data("loai"));
        $("#nccNguoi").val(btn.data("nguoi"));
        $("#nccDT").val(btn.data("dt"));
        $("#nccEmail").val(btn.data("email"));
        $("#nccDia").val(btn.data("dia"));
        $("#nccTT").val(btn.data("tt"));
        $("#nccMaPreview").text("Mã NCC: "+btn.data("id"));
        $("#nccModalAlert").remove();
        $(".is-invalid").removeClass("is-invalid");
        $("#modalNCC").modal("show");
    });

    // =============================================
    // Nút Xóa — SweetAlert2 confirmation
    // =============================================
    $(document).on("click",".btn-delete-ncc",function(e){
        e.stopPropagation();
        var btn=$(this);
        var id = btn.data("id");
        var ten = btn.data("ten");
        Swal.fire({
            title: 'Xác nhận xóa',
            html: 'Bạn có chắc chắn muốn xóa nhà cung cấp<br><strong>' + ten + ' (' + id + ')</strong>?<br><small class="text-muted">Hành động này không thể hoàn tác.</small>',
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
                $("#deleteNccId").val(id);
                $("#formDeleteNCC").submit();
            }
        });
    });

    // =============================================
    // Nút Xem chi tiết — event delegation
    // =============================================
    var currentId=null;
    $(document).on("click",".btn-view-ncc",function(){
        currentId=$(this).data("id");
        $("#detailBody").html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Đang tải thông tin...</p></div>');
        $("#btnDetailEdit").hide();
        $("#modalDetailNCC").modal("show");

        fetch("{$baseUrl}/pages/nha_cung_cap.php?ajax_detail="+encodeURIComponent(currentId))
            .then(function(r){ return r.json(); })
            .then(function(data){
                if(data.error){
                    $("#detailBody").html('<div class="alert alert-danger">'+esc(data.error)+'</div>');
                    return;
                }
                var n=data.ncc;
                var ttB=(n.TrangThai==='Hoạt động')
                    ?'<span class="badge badge-success">Hoạt động</span>'
                    :'<span class="badge badge-secondary">'+(n.TrangThai||'—')+'</span>';

                var html='<div class="ncc-detail-grid">'
                    +'<div><div class="ncc-detail-label">Mã NCC</div><div class="ncc-detail-val"><code style="color:#2e7d32;font-weight:700;font-size:15px;">'+esc(n.MaNhaCungCap)+'</code></div></div>'
                    +'<div><div class="ncc-detail-label">Tên Nhà Cung Cấp</div><div class="ncc-detail-val"><strong>'+esc(n.TenNhaCungCap)+'</strong></div></div>'
                    +'<div><div class="ncc-detail-label">Loại NCC</div><div class="ncc-detail-val">'+(n.LoaiNCC?'<span class="badge badge-info">'+esc(n.LoaiNCC)+'</span>':'—')+'</div></div>'
                    +'<div><div class="ncc-detail-label">Trạng Thái</div><div class="ncc-detail-val">'+ttB+'</div></div>'
                    +'<div><div class="ncc-detail-label">Người Liên Hệ</div><div class="ncc-detail-val">'+esc(n.NguoiLienHe||'—')+'</div></div>'
                    +'<div><div class="ncc-detail-label">Số Điện Thoại</div><div class="ncc-detail-val">'+esc(n.DienThoai||'—')+'</div></div>'
                    +'<div><div class="ncc-detail-label">Email</div><div class="ncc-detail-val">'+esc(n.Email||'—')+'</div></div>'
                    +'<div><div class="ncc-detail-label">Địa Chỉ</div><div class="ncc-detail-val">'+esc(n.DiaChi||'—')+'</div></div>'
                    +'</div><hr>'
                    +'<strong><i class="fas fa-history mr-1 text-primary"></i>Lịch Sử Mua Hàng</strong>';

                if(data.orders && data.orders.length>0){
                    html+='<div class="table-responsive mt-2"><table class="table table-sm table-bordered mb-0">'
                         +'<thead><tr style="background:#e3f2fd;"><th>Mã Đơn Hàng</th><th>Ngày Đặt</th><th>Tổng Tiền</th><th>Trạng Thái</th></tr></thead><tbody>';
                    data.orders.forEach(function(o){
                        html+='<tr><td><code>'+esc(o.MaDonHang||'—')+'</code></td>'
                             +'<td>'+esc(o.NgayDat||'—')+'</td>'
                             +'<td>'+(o.TongTien?Number(o.TongTien).toLocaleString('vi-VN')+' đ':'—')+'</td>'
                             +'<td>'+esc(o.TrangThai||'—')+'</td></tr>';
                    });
                    html+='</tbody></table></div>';
                } else {
                    html+='<div class="history-empty"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Không có lịch sử mua hàng</div>';
                }

                $("#detailBody").html(html);

                // Hiện nút Sửa nếu có quyền
                if({$cw}){
                    $("#btnDetailEdit").show().off("click").on("click",function(){
                        $("#modalDetailNCC").modal("hide");
                        setTimeout(function(){
                            $(".btn-edit-ncc[data-id='"+currentId+"']").trigger("click");
                        },350);
                    });
                }
            })
            .catch(function(){
                $("#detailBody").html('<div class="alert alert-danger"><i class="fas fa-exclamation-triangle mr-2"></i>Không thể tải dữ liệu. Vui lòng thử lại.</div>');
            });
    });

});
</script>
JS;
include __DIR__ . '/../app/Views/layouts/footer.php';
?>
