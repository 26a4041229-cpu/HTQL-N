<?php
require_once __DIR__ . '/../config/bootstrap.php';

$controller = new DeNghiController();
$action     = $_REQUEST['action'] ?? 'index';

// POST actions (update_status, upload...) run for ALL roles including thu_ky
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    match($action) {
        'update_status'    => $controller->updateStatus(),
        'attach_document'  => $controller->attachDocument(),
        'delete_file'      => $controller->deleteFile(),
        'upload_file_ky'   => $controller->uploadFileKy(),
        'delete'           => $controller->delete(),
        default            => $controller->index(),
    };
} else {
    // GET: Role thu_ky dùng giao diện DS Đề Nghị TK
    if (Auth::check() && Auth::hasRole(['thu_ky'])) {
        (new ThuKyController())->danhSachDeNghi();
        exit;
    }
    $controller->index();
}
