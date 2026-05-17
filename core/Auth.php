<?php
/**
 * Auth - Authentication helper (static utility)
 */
class Auth {

    public static function check(): bool {
        return isset($_SESSION['user']) && !empty($_SESSION['user']['MaNhanVien']);
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?string {
        return $_SESSION['user']['MaNhanVien'] ?? null;
    }

    public static function role(): ?string {
        return $_SESSION['user']['VaiTro'] ?? null;
    }

    public static function hasRole(array|string $roles): bool {
        $user = self::user();
        if (!$user) return false;
        if ($user['VaiTro'] === 'admin') return true;
        if (is_string($roles)) $roles = [$roles];
        return in_array($user['VaiTro'], $roles);
    }

    /**
     * Kiểm tra quyền ghi (tạo/sửa/xóa) cho từng module
     * Ngoài vai trò chính ra, các vai trò khác chỉ được xem (read-only)
     *
     * Module permissions:
     *   du_an      → kinh_doanh (chính), ky_su (tạo/sửa)
     *   de_nghi    → ky_su (chính)
     *   phe_duyet  → thu_ky (chính)
     *   mua_hang   → mua_hang (chính)
     *   nha_cc_vat_tu → mua_hang (chính)
     */
    public static function canWrite(string $module): bool {
        $user = self::user();
        if (!$user) return false;
        if ($user['VaiTro'] === 'admin') return true;

        $map = [
            'du_an'         => ['kinh_doanh'],   // ky_su chỉ xem, không tạo/sửa
            'de_nghi'       => ['ky_su'],
            'phe_duyet'     => ['thu_ky'],
            'mua_hang'      => ['mua_hang'],
            'nha_cc_vat_tu' => ['mua_hang'],
            'don_hang'      => ['mua_hang'],
        ];

        return in_array($user['VaiTro'], $map[$module] ?? []);
    }

    /** Sidebar: hiển thị menu theo vai trò chính */
    public static function showMenu(string $section): bool {
        $user = self::user();
        if (!$user) return false;
        if ($user['VaiTro'] === 'admin') return true;

        // Mỗi section luôn visible với role chính + readonly với role khác
        // Chỉ ẩn section hoàn toàn nếu không liên quan
        $hidden = [
            // section => roles bị ẩn hoàn toàn
            'thu_ky'       => ['kinh_doanh','ky_su','mua_hang'],
            // nha_cung_cap: ALL roles see menu; only mua_hang can write (controlled by canWrite)
        ];

        return !in_array($user['VaiTro'], $hidden[$section] ?? []);
    }

    public static function requireLogin(): void {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }

    public static function requireRole(array|string $roles): void {
        self::requireLogin();
        if (!self::hasRole($roles)) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }

    public static function login(array $userData): void {
        $_SESSION['user'] = $userData;
    }

    public static function logout(): void {
        unset($_SESSION['user']);
        session_destroy();
    }
}
