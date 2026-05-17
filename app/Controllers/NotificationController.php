<?php
/**
 * NotificationController - API endpoint cho chuông thông báo
 * Yêu cầu 3
 */
class NotificationController extends Controller {

    private NotificationModel $model;

    public function __construct() {
        $this->model = new NotificationModel();
    }

    /** GET /api/notifications.php – lấy thông báo (AJAX) */
    public function getUnread(): void {
        $this->requireLogin();
        $user = Auth::user();
        $items = $this->model->getUnread($user['MaNhanVien']);
        $count = $this->model->countUnread($user['MaNhanVien']);
        $this->json(['count' => $count, 'items' => $items]);
    }

    /** POST /api/notifications.php?action=mark_read */
    public function markRead(): void {
        $this->requireLogin();
        $user = Auth::user();
        $id   = (int)$this->post('id');
        if ($id) {
            $this->model->markRead($id, $user['MaNhanVien']);
        } else {
            $this->model->markAllRead($user['MaNhanVien']);
        }
        $this->json(['success' => true]);
    }

    /** GET /pages/notifications.php – trang tất cả thông báo */
    public function allPage(): void {
        $this->requireLogin();
        $user  = Auth::user();
        $items = $this->model->getAll($user['MaNhanVien'], 50);
        $this->model->markAllRead($user['MaNhanVien']);
        $flash = Session::getFlash();
        $this->view('shared/notifications', compact('items', 'user', 'flash'));
    }
}
