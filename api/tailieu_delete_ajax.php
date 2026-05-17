<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/Middleware/Auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    echo json_encode(['error' => 'Bạn chưa đăng nhập']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Phương thức không được hỗ trợ']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['error' => 'Mã tài liệu không hợp lệ']);
    exit;
}

$db = Database::getInstance();
$tl = $db->fetchOne("SELECT * FROM TaiLieu WHERE MaTaiLieu=?", [$id]);
if (!$tl) {
    echo json_encode(['error' => 'Tài liệu không tồn tại']);
    exit;
}

// Xóa file vật lý
$filePath = ROOT_PATH . '/' . $tl['DuongDanFile'];
if (file_exists($filePath)) {
    @unlink($filePath);
}

// Xóa database
$db->execute("DELETE FROM TaiLieu WHERE MaTaiLieu=?", [$id]);

echo json_encode(['success' => true]);
