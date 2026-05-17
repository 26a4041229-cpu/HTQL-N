<?php
$pageTitle  = 'Thông Báo';
$breadcrumb = [['title' => 'Thông Báo', 'url' => '#', 'active' => true]];
include __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-bell"></i> Tất Cả Thông Báo</h2>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-bell mr-1"></i> Thông Báo
        <span class="badge badge-primary ml-1"><?= count($items) ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($items)): ?>
        <div class="empty-state">
            <i class="fas fa-bell-slash"></i>
            <h5>Không có thông báo</h5>
        </div>
        <?php else: ?>
        <?php foreach ($items as $n): ?>
        <div class="notif-item p-3" style="border-bottom:1px solid #f1f5f9;">
            <div class="notif-icon <?= $n['LoaiThongBao']==='du_an'?'icon-blue':($n['LoaiThongBao']==='de_nghi'?'icon-green':'icon-gray') ?>" style="width:40px;height:40px;font-size:16px;">
                <i class="fas <?= $n['LoaiThongBao']==='du_an'?'fa-project-diagram':($n['LoaiThongBao']==='de_nghi'?'fa-file-alt':'fa-bell') ?>"></i>
            </div>
            <div class="notif-content">
                <div class="notif-title" style="font-size:13px;"><?= h($n['TieuDe']) ?></div>
                <div class="notif-body" style="font-size:12px;"><?= $n['NoiDung'] ?></div>
                <div class="notif-time" style="font-size:11px;">
                    <?= $n['TenNguoiGui'] ? h($n['TenNguoiGui']) . ' — ' : '' ?>
                    <?= formatDateTime($n['NgayTao']) ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
