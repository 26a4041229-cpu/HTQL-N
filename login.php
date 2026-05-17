<?php
require_once __DIR__ . '/config/bootstrap.php';

// Nếu đã đăng nhập rồi thì redirect
if (Auth::check()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['username'] ?? '');
    $matKhau     = trim($_POST['password'] ?? '');

    if (empty($tenDangNhap) || empty($matKhau)) {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!';
    } else {
        $nvModel = new NhanVienModel();
        $user    = $nvModel->findByLogin($tenDangNhap, $matKhau);

        if ($user) {
            Auth::login($user);
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Sumitech PRM</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1b5e20 0%, #2e7d32 50%, #1b5e20 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 900px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0,0,0,0.4);
        }

        /* Panel trái - Brand */
        .login-brand {
            flex: 1;
            background: linear-gradient(160deg, #2e7d32, #2563eb, #1d4ed8);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .login-brand::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .login-brand::after {
            content: '';
            position: absolute;
            bottom: -80px; left: -40px;
            width: 260px; height: 260px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .brand-logo {
            width: 80px; height: 80px;
            background: rgba(255,255,255,0.95);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 24px;
            backdrop-filter: blur(10px);
            padding: 6px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .brand-logo img { width: 100%; height: 100%; object-fit: contain; }
        .brand-title {
            font-size: 28px; font-weight: 800;
            color: #fff; letter-spacing: 1px;
            margin-bottom: 6px;
        }
        .brand-sub {
            font-size: 13px; color: rgba(255,255,255,0.6);
            margin-bottom: 32px;
        }
        .brand-features { list-style: none; padding: 0; margin: 0; }
        .brand-features li {
            display: flex; align-items: center; gap: 10px;
            color: rgba(255,255,255,0.8); font-size: 13px;
            margin-bottom: 14px;
        }
        .brand-features li i {
            width: 28px; height: 28px;
            background: rgba(255,255,255,0.12);
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; flex-shrink: 0;
        }
        .brand-version {
            margin-top: auto;
            font-size: 11px; color: rgba(255,255,255,0.35);
        }

        /* Panel phải - Form */
        .login-form-panel {
            width: 380px;
            background: #fff;
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-form-panel h2 {
            font-size: 22px; font-weight: 700;
            color: #1b5e20; margin-bottom: 6px;
        }
        .login-form-panel p {
            color: #64748b; font-size: 13px; margin-bottom: 28px;
        }

        .form-group label {
            font-size: 12px; font-weight: 600;
            color: #374151; text-transform: uppercase;
            letter-spacing: 0.5px; margin-bottom: 6px;
        }
        .input-group-text {
            background: #f8fafc;
            border-right: none;
            color: #94a3b8;
        }
        .form-control {
            border-left: none;
            font-size: 14px;
            height: 42px;
            border-color: #e2e8f0;
        }
        .form-control:focus {
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }
        .input-group:focus-within .input-group-text {
            border-color: #2e7d32;
        }

        .btn-login {
            height: 46px;
            background: linear-gradient(135deg, #2e7d32, #2563eb);
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.3px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(46,125,50,0.3);
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(46,125,50,0.4);
            background: linear-gradient(135deg, #1a3278, #1d4ed8);
        }
        .btn-login:active { transform: translateY(0); }

        .demo-accounts {
            margin-top: 20px;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .demo-accounts p {
            font-size: 11px; font-weight: 700; color: #94a3b8;
            text-transform: uppercase; letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .demo-item {
            display: flex; justify-content: space-between;
            font-size: 12px; color: #475569;
            padding: 3px 0;
            cursor: pointer;
            border-radius: 4px;
            padding: 4px 6px;
            transition: background 0.1s;
        }
        .demo-item:hover { background: #e2e8f0; }
        .demo-item code { color: #2e7d32; font-size: 11px; }

        .alert-error {
            background: #fef2f2; border: 1px solid #fecaca;
            color: #dc2626; border-radius: 8px;
            padding: 10px 14px; font-size: 13px;
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 20px;
        }

        /* Hiệu ứng loading */
        .btn-login .spinner {
            display: none;
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 640px) {
            .login-brand { display: none; }
            .login-form-panel { width: 100%; border-radius: 16px; }
            .login-wrapper { border-radius: 16px; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <!-- Brand panel -->
    <div class="login-brand">
        <div class="brand-logo"><img src="public/images/logo_smi.png" alt="SMI Logo"></div>
        <div class="brand-title">SUMITECH</div>
        <div class="brand-sub">Hệ Thống Quản Lý Đề Nghị Mua Hàng</div>
        <ul class="brand-features">
            <li><i class="fas fa-project-diagram"></i> Quản lý Dự Án</li>
            <li><i class="fas fa-file-alt"></i> Đề Nghị Mua Hàng</li>
            <li><i class="fas fa-check-circle"></i> Kiểm Tra & Phê Duyệt</li>
            <li><i class="fas fa-bell"></i> Thông Báo Realtime</li>
            <li><i class="fas fa-file-excel"></i> Xuất Excel Báo Cáo</li>
        </ul>
        <div class="brand-version">© 2025 Sumitech — Phiên bản 2.0</div>
    </div>

    <!-- Form panel -->
    <div class="login-form-panel">
        <h2>Chào mừng trở lại 👋</h2>
        <p>Đăng nhập để tiếp tục làm việc</p>

        <?php if ($error): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="form-group">
                <label>Tên Đăng Nhập</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                    </div>
                    <input type="text" name="username" class="form-control"
                        placeholder="Nhập tên đăng nhập..."
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        autofocus required>
                </div>
            </div>

            <div class="form-group">
                <label>Mật Khẩu</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    </div>
                    <input type="password" name="password" id="passwordInput"
                        class="form-control"
                        placeholder="Nhập mật khẩu..."
                        required>
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-secondary" id="togglePwd"
                            style="border-left:none;border-color:#e2e8f0;">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-login btn-block mt-4" id="loginBtn">
                <span class="spinner" id="spinner"></span>
                <i class="fas fa-sign-in-alt mr-2" id="loginIcon"></i>
                Đăng Nhập
            </button>
        </form>

        <!-- Demo accounts -->
        <div class="demo-accounts">
            <p>Tài khoản demo (click để điền)</p>
            <div class="demo-item" onclick="fillLogin('admin','123456')">
                <span>👑 Admin</span>
                <code>admin / 123456</code>
            </div>
            <div class="demo-item" onclick="fillLogin('NV002','123456')">
                <span>💼 Kinh Doanh</span>
                <code>NV002 / 123456</code>
            </div>
            <div class="demo-item" onclick="fillLogin('NV003','123456')">
                <span>🔧 Kỹ Sư</span>
                <code>NV003 / 123456</code>
            </div>
            <div class="demo-item" onclick="fillLogin('NV004','123456')">
                <span>📋 Thư Ký</span>
                <code>NV004 / 123456</code>
            </div>
            <div class="demo-item" onclick="fillLogin('NV005','123456')">
                <span>🛒 Mua Hàng</span>
                <code>NV005 / 123456</code>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle mật khẩu
document.getElementById('togglePwd').addEventListener('click', function() {
    var inp  = document.getElementById('passwordInput');
    var icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'fas fa-eye';
    }
});

// Loading khi submit
document.getElementById('loginForm').addEventListener('submit', function() {
    var btn     = document.getElementById('loginBtn');
    var spinner = document.getElementById('spinner');
    var icon    = document.getElementById('loginIcon');
    btn.disabled = true;
    spinner.style.display = 'inline-block';
    icon.style.display    = 'none';
    btn.innerHTML = '<span style="display:inline-block;width:16px;height:16px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin 0.6s linear infinite;margin-right:8px;vertical-align:middle;"></span> Đang đăng nhập...';
});

// Điền tài khoản demo
function fillLogin(user, pass) {
    document.querySelector('[name="username"]').value = user;
    document.querySelector('[name="password"]').value = pass;
    document.querySelector('[name="username"]').focus();
}
</script>
</body>
</html>
