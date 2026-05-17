<?php
require_once __DIR__ . '/config/bootstrap.php';
$db = Database::getInstance();
$columns = $db->fetchAll("DESCRIBE TaiLieu");
print_r($columns);
