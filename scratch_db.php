<?php
require_once __DIR__ . '/config/bootstrap.php';
$db = Database::getInstance();
$db->query("ALTER TABLE DonHang ADD COLUMN TaiLieu VARCHAR(255) NULL");
echo "Column added successfully.";
