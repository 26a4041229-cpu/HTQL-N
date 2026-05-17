<?php
require_once __DIR__ . '/config/bootstrap.php';

if (!Auth::check()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$user = Auth::user();
$db   = Database::getInstance();

// Thống kê tổng quan
$stats = [
    'du_an'         => (int)($db->fetchOne("SELECT COUNT(*) c FROM DuAn")['c'] ?? 0),
    'dang_tk'       => (int)($db->fetchOne("SELECT COUNT(*) c FROM DuAn WHERE TrangThai='Đang triển khai'")['c'] ?? 0),
    'de_nghi'       => (int)($db->fetchOne("SELECT COUNT(*) c FROM DeNghi")['c'] ?? 0),
    'cho_duyet'     => (int)($db->fetchOne("SELECT COUNT(*) c FROM DeNghi WHERE TrangThai IN ('Chờ kiểm tra','Chờ duyệt')")['c'] ?? 0),
    'da_duyet'      => (int)($db->fetchOne("SELECT COUNT(*) c FROM DeNghi WHERE TrangThai='Đã duyệt'")['c'] ?? 0),
    'qua_han'       => (int)($db->fetchOne("SELECT COUNT(*) c FROM DeNghi WHERE NgayCan < CURDATE() AND TrangThai NOT IN ('Đã duyệt','Từ chối')")['c'] ?? 0),
];

// Đề nghị gần đây
$recentDeNghi = $db->fetchAll("
    SELECT dn.*, nv.TenNhanVien as TenKySu, da.TenDuAn
    FROM DeNghi dn
    LEFT JOIN NhanVien nv ON dn.MaNhanVien = nv.MaNhanVien
    LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
    ORDER BY dn.NgayTao DESC LIMIT 5
");

// Dự án gần đây
$recentDuAn = $db->fetchAll("
    SELECT da.*, cdt.TenChuDauTu
    FROM DuAn da
    LEFT JOIN ChuDauTu cdt ON da.MaChuDauTu = cdt.MaChuDauTu
    ORDER BY da.NgayTao DESC LIMIT 5
");

$notifModel = new NotificationModel();
$unreadCount = $notifModel->countUnread($user['MaNhanVien']);

$pageTitle  = 'Bảng Điều Khiển';
$breadcrumb = [['title' => 'Dashboard', 'url' => '#', 'active' => true]];

include __DIR__ . '/app/Views/layouts/header.php';
?>

<div class="page-header">
    <h2>
        <i class="fas fa-tachometer-alt"></i> Bảng Điều Khiển
        <small class="text-muted" style="font-size:14px;font-weight:400;">
            — Xin chào, <strong><?= h($user['TenNhanVien']) ?></strong>!
        </small>
    </h2>
    <span class="text-muted small"><?= date('l, d/m/Y') ?></span>
</div>

<!-- Stat cards -->
<div class="row mb-4">
    <?php
    $cards = [
        ['label'=>'Tổng Dự Án',     'val'=>$stats['du_an'],     'sub'=>$stats['dang_tk'].' đang triển khai',  'color'=>'#2e7d32','icon'=>'fa-project-diagram', 'link'=>'pages/du_an.php'],
        ['label'=>'Tổng Đề Nghị',   'val'=>$stats['de_nghi'],   'sub'=>$stats['cho_duyet'].' chờ xử lý',      'color'=>'#0277bd','icon'=>'fa-file-alt',         'link'=>'pages/de_nghi.php'],
        ['label'=>'Đã Duyệt',       'val'=>$stats['da_duyet'],  'sub'=>'đề nghị được duyệt',                  'color'=>'#2e7d32','icon'=>'fa-check-circle',     'link'=>'pages/de_nghi.php?status=Đã+duyệt'],
        ['label'=>'Quá Hạn',        'val'=>$stats['qua_han'],   'sub'=>'đề nghị cần xử lý gấp',              'color'=>'#dc2626','icon'=>'fa-exclamation-circle','link'=>'pages/de_nghi.php'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-md-3 mb-3">
        <a href="<?= BASE_URL ?>/<?= $c['link'] ?>" style="text-decoration:none;">
        <div class="card h-100" style="border-left:4px solid <?= $c['color'] ?>;transition:transform 0.15s,box-shadow 0.15s;"
             onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div style="font-size:28px;font-weight:800;color:<?= $c['color'] ?>;"><?= $c['val'] ?></div>
                        <div style="font-size:13px;font-weight:600;color:#374151;"><?= $c['label'] ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;"><?= $c['sub'] ?></div>
                    </div>
                    <div style="width:40px;height:40px;background:<?= $c['color'] ?>18;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas <?= $c['icon'] ?>" style="color:<?= $c['color'] ?>;font-size:16px;"></i>
                    </div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <!-- Đề nghị gần đây -->
    <div class="col-lg-7 mb-3">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-file-alt mr-1"></i> Đề Nghị Gần Đây
                <a href="<?= BASE_URL ?>/pages/de_nghi.php" class="btn btn-sm btn-outline-primary ml-auto">
                    Xem tất cả
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentDeNghi)): ?>
                <div class="empty-state py-4"><i class="fas fa-file-alt"></i><p>Chưa có đề nghị nào</p></div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:13px;">
                        <thead><tr><th>Số ĐN</th><th>Tên Đề Nghị</th><th>Kỹ Sư</th><th>Trạng Thái</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentDeNghi as $dn): ?>
                        <tr>
                            <td><code style="color:#2e7d32;font-size:11px;"><?= h($dn['SoDeNghi'] ?? $dn['MaDeNghi']) ?></code></td>
                            <td>
                                <a href="<?= BASE_URL ?>/pages/de_nghi_detail.php?id=<?= h($dn['MaDeNghi']) ?>" style="color:#2e7d32;font-weight:500;">
                                    <?= h(mb_substr($dn['TenDeNghi'],0,35)) ?>
                                </a>
                                <br><small class="text-muted"><?= h($dn['TenDuAn'] ?? '') ?></small>
                            </td>
                            <td><?= h($dn['TenKySu'] ?? '—') ?></td>
                            <td><?= statusBadge($dn['TrangThai']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Dự án + Links nhanh -->
    <div class="col-lg-5 mb-3">
        <div class="card mb-3">
            <div class="card-header">
                <i class="fas fa-project-diagram mr-1"></i> Dự Án Gần Đây
                <a href="<?= BASE_URL ?>/pages/du_an.php" class="btn btn-sm btn-outline-primary ml-auto">Xem tất cả</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($recentDuAn)): ?>
                <div class="empty-state py-3"><p class="mb-0">Chưa có dự án</p></div>
                <?php else: ?>
                <?php foreach ($recentDuAn as $da): ?>
                <a href="<?= BASE_URL ?>/pages/du_an.php" class="list-group-item list-group-item-action py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div style="font-size:13px;font-weight:600;"><?= h(mb_substr($da['TenDuAn'],0,30)) ?></div>
                            <div style="font-size:11px;color:#94a3b8;"><?= h($da['TenChuDauTu'] ?? '') ?></div>
                        </div>
                        <?= statusBadge($da['TrangThai']) ?>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick links -->
        <div class="card">
            <div class="card-header"><i class="fas fa-bolt mr-1"></i> Thao Tác Nhanh</div>
            <div class="card-body">
                <div class="row" style="gap:0;">
                    <?php
                    $links = [
                        ['icon'=>'fa-plus','label'=>'Tạo Dự Án',      'url'=>'pages/du_an_form.php',    'color'=>'#2e7d32', 'roles'=>['admin','kinh_doanh']],
                        ['icon'=>'fa-file-medical','label'=>'Tạo Đề Nghị',  'url'=>'pages/de_nghi_form.php',  'color'=>'#0277bd', 'roles'=>['admin','ky_su']],
                        ['icon'=>'fa-list-alt','label'=>'DS Đề Nghị TK','url'=>'pages/danh_sach_de_nghi_tk.php','color'=>'#2e7d32','roles'=>['admin','thu_ky']],
                    ];
                    foreach ($links as $l):
                        if (!Auth::hasRole($l['roles'])) continue;
                    ?>
                    <div class="col-6 mb-2">
                        <a href="<?= BASE_URL ?>/<?= $l['url'] ?>"
                           class="btn btn-block text-left py-2"
                           style="background:<?= $l['color'] ?>12;border:1px solid <?= $l['color'] ?>30;color:<?= $l['color'] ?>;font-size:12px;font-weight:600;border-radius:8px;">
                            <i class="fas <?= $l['icon'] ?> mr-1"></i> <?= $l['label'] ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/app/Views/layouts/footer.php'; ?>
