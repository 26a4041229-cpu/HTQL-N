<?php
require_once __DIR__ . '/../config/bootstrap.php';

$controller = new DuAnController();
$action     = $_REQUEST['action'] ?? 'index';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    match($action) {
        'delete' => $controller->delete(),
        'save'   => $controller->save(),
        default  => $controller->index(),
    };
} else {
    $controller->index();
}
