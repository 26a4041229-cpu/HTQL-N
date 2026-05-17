<?php
/**
 * Controller - Base class for all controllers
 */
abstract class Controller {

    protected function view(string $viewPath, array $data = []): void {
        extract($data);
        $fullPath = __DIR__ . '/../app/Views/' . $viewPath . '.php';
        if (!file_exists($fullPath)) {
            die("View not found: $viewPath");
        }
        require $fullPath;
    }

    protected function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $url): void {
        header('Location: ' . $url);
        exit;
    }

    protected function requireLogin(): void {
        if (!Auth::check()) {
            $this->redirect(BASE_URL . '/login.php');
        }
    }

    protected function requireRole(array|string $roles): void {
        $this->requireLogin();
        if (!Auth::hasRole($roles)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này!'], 403);
            }
            Session::setFlash('danger', 'Bạn không có quyền truy cập trang này!');
            $this->redirect(BASE_URL . '/index.php');
        }
    }

    protected function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function post(string $key, mixed $default = ''): mixed {
        return $_POST[$key] ?? $default;
    }

    protected function get(string $key, mixed $default = ''): mixed {
        return $_GET[$key] ?? $default;
    }

    protected function sanitize(mixed $value): string {
        return htmlspecialchars(trim((string)($value ?? '')), ENT_QUOTES, 'UTF-8');
    }
}
