<?php
require_once __DIR__ . '/../../config/bootstrap.php';

$controller = new NotificationController();
$action     = $_REQUEST['action'] ?? 'get';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->markRead();
} else {
    $controller->getUnread();
}
