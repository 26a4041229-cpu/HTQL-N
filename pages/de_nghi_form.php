<?php
require_once __DIR__ . '/../config/bootstrap.php';

$controller = new DeNghiController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->save();
} else {
    $controller->form();
}
