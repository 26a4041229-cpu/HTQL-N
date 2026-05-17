<?php
/**
 * Bootstrap - Khởi động ứng dụng, autoload, constants
 */

// Tự động detect BASE_URL theo server đang chạy
$_scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_script   = $_SERVER['SCRIPT_NAME'] ?? '';          // vd: /Project_PHP.../pages/don_hang.php
// Lấy subfolder tính đến thư mục gốc project (sumitech_output)
$_base     = '';
if (preg_match('#^(.*sumitech_output)#i', $_script, $m)) {
    $_base = rtrim($m[1], '/');
} else {
    // Fallback: lùi 1 cấp từ thư mục hiện tại (config/ → root)
    $_base = rtrim(dirname(dirname($_script)), '/');
}
define('BASE_URL', $_scheme . '://' . $_host . $_base);
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',        // ← Quan trọng: cho phép mọi path đọc được cookie
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Autoloader đơn giản
spl_autoload_register(function (string $class) {
    $dirs = [
        ROOT_PATH . '/core/',
        ROOT_PATH . '/app/Models/',
        ROOT_PATH . '/app/Controllers/',
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load helpers
require_once ROOT_PATH . '/core/Helpers.php';
