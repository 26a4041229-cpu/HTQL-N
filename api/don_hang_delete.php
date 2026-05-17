<?php
require_once __DIR__ . '/../config/bootstrap.php';

Auth::requireLogin();
if (!Auth::canWrite('don_hang')) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện chức năng này.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$id = trim($_POST['id'] ?? '');

if (empty($id)) {
    echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy ID đơn hàng.']);
    exit;
}

$db = Database::getInstance();
try {
    $db->beginTransaction();

    // Check if order exists
    $order = $db->fetchOne("SELECT MaDonHang FROM DonHang WHERE MaDonHang = ?", [$id]);
    if (!$order) {
        $db->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Đơn hàng không tồn tại.']);
        exit;
    }

    // Delete the order
    $db->execute("DELETE FROM DonHang WHERE MaDonHang = ?", [$id]);

    $db->commit();
    echo json_encode(['status' => 'success', 'message' => 'Đã xóa đơn hàng thành công.']);
} catch (Exception $e) {
    $db->rollback();
    error_log("Lỗi xóa đơn hàng: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Lỗi máy chủ khi xóa đơn hàng.']);
}
