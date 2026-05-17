<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireRole(['admin']);
$user = Auth::user();
$db   = Database::getInstance();
$list = $db->fetchAll("SELECT nv.*, pb.TenPhongBan FROM NhanVien nv LEFT JOIN PhongBan pb ON nv.MaPhongBan=pb.MaPhongBan ORDER BY nv.VaiTro, nv.TenNhanVien");
$pageTitle = 'Quản Lý User';
$breadcrumb = [['title'=>'Quản Lý User','url'=>'#','active'=>true]];
include __DIR__ . '/../app/Views/layouts/header.php';
?>
<div class="page-header"><h2><i class="fas fa-users-cog"></i> Quản Lý Người Dùng</h2></div>
<div class="card">
    <div class="card-header"><i class="fas fa-users"></i> Danh Sách Người Dùng <span class="badge badge-primary ml-1"><?= count($list) ?></span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Mã NV</th><th>Họ Tên</th><th>Tên Đăng Nhập</th><th>Vai Trò</th><th>Phòng Ban</th><th>Trạng Thái</th></tr></thead>
                <tbody>
                <?php foreach ($list as $nv): ?>
                <tr>
                    <td><code><?= h($nv['MaNhanVien']) ?></code></td>
                    <td><strong><?= h($nv['TenNhanVien']) ?></strong><br><small class="text-muted"><?= h($nv['ChucVu'] ?? '') ?></small></td>
                    <td><?= h($nv['TenDangNhap'] ?? '—') ?></td>
                    <td><?php $r=$nv['VaiTro'];$rc=['admin'=>'danger','kinh_doanh'=>'info','ky_su'=>'primary','thu_ky'=>'warning','mua_hang'=>'secondary']; ?><span class="badge badge-<?= $rc[$r]??'secondary' ?>"><?= h($r) ?></span></td>
                    <td><?= h($nv['TenPhongBan'] ?? '—') ?></td>
                    <td><?= $nv['TrangThai']?'<span class="badge badge-success">Hoạt động</span>':'<span class="badge badge-secondary">Khóa</span>' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../app/Views/layouts/footer.php'; ?>
