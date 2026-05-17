<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Sumitech') ?> - Sumitech PRM</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // SMI Global SweetAlert2 defaults
    const Swal = window.Swal.mixin({
        customClass: {
            confirmButton: 'btn btn-danger px-4 mr-2',
            cancelButton: 'btn btn-secondary px-4'
        },
        buttonsStyling: true
    });
    window.SwalSMI = Swal;
    </script>
</head>
<body>
<div class="wrapper">
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <img src="<?= BASE_URL ?>/public/images/logo_smi.png" alt="SMI Logo" style="width:48px;height:48px;object-fit:contain;border-radius:6px;">
            </div>
            <div>
                <div class="brand-name">SUMITECH</div>
                <div class="brand-sub">SAFETY · MASTER · INNOVATION</div>
            </div>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar"><?= mb_substr(h($user['TenNhanVien'] ?? 'U'), 0, 1) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($user['TenNhanVien'] ?? '') ?></div>
                <div class="user-role"><?= h(ucfirst(str_replace('_',' ',$user['VaiTro'] ?? ''))) ?></div>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="menu-label">TỔNG QUAN</div>
            <a href="<?= BASE_URL ?>/index.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Bảng điều khiển
            </a>

            <div class="menu-label">QUẢN LÝ</div>
            <a href="<?= BASE_URL ?>/pages/du_an.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'du_an.php') ? 'active' : '' ?>">
                <i class="fas fa-project-diagram"></i> Dự Án
                <?php if (!Auth::canWrite('du_an')): ?><small class="text-muted ml-1" style="font-size:9px;">(xem)</small><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/de_nghi.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'de_nghi.php') ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i> Đề Nghị Mua Hàng
                <?php if (!Auth::canWrite('de_nghi')): ?><small class="text-muted ml-1" style="font-size:9px;">(xem)</small><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/vat_tu.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'vat_tu.php') ? 'active' : '' ?>">
                <i class="fas fa-boxes"></i> Vật Tư
                <?php if (!Auth::canWrite('nha_cc_vat_tu')): ?><small class="text-muted ml-1" style="font-size:9px;">(xem)</small><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/nha_cung_cap.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'nha_cung_cap.php') ? 'active' : '' ?>">
                <i class="fas fa-truck"></i> Nhà Cung Cấp
                <?php if (!Auth::canWrite('nha_cc_vat_tu')): ?>
                <small class="text-muted ml-1" style="font-size:9px;">(xem)</small>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/don_hang.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'don_hang.php') ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i> Đơn Hàng
                <?php if (!Auth::canWrite('don_hang')): ?><small class="text-muted ml-1" style="font-size:9px;">(xem)</small><?php endif; ?>
            </a>

            <div class="menu-label">BÁO CÁO</div>
            <a href="<?= BASE_URL ?>/pages/bao_cao.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'bao_cao.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Báo Cáo & Thống Kê
            </a>

            <?php if (Auth::hasRole(['admin'])): ?>
            <div class="menu-label">QUẢN TRỊ</div>
            <a href="<?= BASE_URL ?>/pages/quan_ly_user.php" class="menu-item <?= (basename($_SERVER['PHP_SELF']) === 'quan_ly_user.php') ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i> Quản Lý User
            </a>
            <?php endif; ?>
        </div>

        <div class="sidebar-footer">
            <a href="#" class="menu-item logout-confirm-btn" style="color:rgba(255,120,120,0.85);">
                <i class="fas fa-sign-out-alt"></i> Đăng Xuất
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="btn btn-sm btn-link" id="sidebarToggle">
                    <i class="fas fa-bars fa-lg text-muted"></i>
                </button>
                <nav class="breadcrumb mb-0 bg-transparent p-0">
                    <a class="breadcrumb-item" href="<?= BASE_URL ?>/index.php">Trang chủ</a>
                    <?php if (!empty($breadcrumb)): ?>
                        <?php foreach ($breadcrumb as $bc): ?>
                        <span class="breadcrumb-item <?= $bc['active'] ? 'active' : '' ?>">
                            <?= h($bc['title']) ?>
                        </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </nav>
            </div>
            <div class="topbar-right">
                <span class="topbar-time" id="topbarTime"></span>

                <div class="notif-bell dropdown">
                    <button class="btn btn-link notif-btn" id="notifDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-bell"></i>
                        <span class="notif-badge" id="notifCount" style="display:none">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right notif-dropdown" id="notifMenu">
                        <div class="notif-header">
                            <span class="font-weight-bold">Thông báo</span>
                            <button class="btn btn-link btn-sm p-0 text-muted" id="markAllReadBtn">Đánh dấu tất cả đã đọc</button>
                        </div>
                        <div class="notif-list" id="notifList">
                            <div class="text-center p-3 text-muted"><i class="fas fa-spinner fa-spin"></i></div>
                        </div>
                        <div class="notif-footer">
                            <a href="<?= BASE_URL ?>/pages/notifications.php">Xem tất cả thông báo</a>
                        </div>
                    </div>
                </div>

                <div class="topbar-user">
                    <div class="topbar-avatar"><?= mb_substr(h($user['TenNhanVien'] ?? 'U'), 0, 1) ?></div>
                    <span><?= h($user['TenNhanVien'] ?? '') ?></span>
                </div>
                <a href="#" class="btn btn-sm btn-outline-danger ml-2 logout-confirm-btn">
                    <i class="fas fa-sign-out-alt"></i> Đăng Xuất
                </a>
            </div>
        </div>

        <!-- Logout Confirmation Modal -->
        <div class="modal fade" id="modalLogoutConfirm" tabindex="-1" role="dialog" aria-labelledby="logoutModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width:360px;" role="document">
                <div class="modal-content" style="border-radius:8px;border:none;box-shadow:0 4px 16px rgba(0,0,0,.12);">
                    <div class="modal-header" style="background:linear-gradient(135deg,#c62828,#e53935);color:#fff;border-radius:8px 8px 0 0;border:none;padding:8px 14px;">
                        <h5 class="modal-title" id="logoutModalLabel"><i class="fas fa-sign-out-alt mr-2"></i>Xác nhận đăng xuất</h5>
                        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;">&times;</button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <div style="font-size:36px;color:#e53935;margin-bottom:8px;"><i class="fas fa-door-open"></i></div>
                        <p style="font-size:13px;font-weight:500;color:#333;margin-bottom:4px;">Bạn có chắc chắn muốn đăng xuất?</p>
                        <p style="font-size:11px;color:#6c757d;">Phiên làm việc của bạn sẽ kết thúc và bạn sẽ được chuyển về trang đăng nhập.</p>
                    </div>
                    <div class="modal-footer justify-content-center" style="border:none;padding-bottom:20px;">
                        <button type="button" class="btn btn-outline-secondary px-4" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Hủy</button>
                        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger px-4"><i class="fas fa-sign-out-alt mr-1"></i>Đăng Xuất</a>
                    </div>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.logout-confirm-btn').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    $('#modalLogoutConfirm').modal('show');
                });
            });
        });
        </script>

        <!-- Page Content -->
        <div class="page-wrapper">
            <?php if (!empty($flash)): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var type = '<?= h($flash['type']) ?>';
                if (type === 'danger') type = 'error';
                var title = 'Thông báo';
                if (type === 'success') title = 'Thành công';
                else if (type === 'error') title = 'Lỗi';
                else if (type === 'warning') title = 'Cảnh báo';
                Swal.fire({
                    icon: type,
                    title: title,
                    html: '<?= addslashes($flash['message']) ?>',
                    imageUrl: '<?= BASE_URL ?>/public/images/logo_smi.png',
                    imageWidth: 40,
                    imageHeight: 40,
                    imageAlt: 'SMI Logo',
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true,
                    position: 'top-end',
                    toast: true,
                    customClass: { popup: 'swal-smi-toast' }
                });
            });
            </script>
            <?php endif; ?>
