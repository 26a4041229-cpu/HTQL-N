<?php
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$ten  = trim($_POST['TenChuDauTu'] ?? '');
$lien = trim($_POST['NguoiLienHe'] ?? '');
$dt   = trim($_POST['DienThoai'] ?? '');
$em   = trim($_POST['Email'] ?? '');
$dia  = trim($_POST['DiaChi'] ?? '');
if (!$ten) { echo json_encode(['success'=>false,'message'=>'Tên chủ đầu tư không được trống']); exit; }
$db = Database::getInstance();
// Generate ID
$last = $db->fetchOne("SELECT MaChuDauTu FROM ChuDauTu ORDER BY MaChuDauTu DESC LIMIT 1");
$nextNum = 1;
if ($last) { preg_match('/\d+/', $last['MaChuDauTu'], $m); $nextNum = (int)($m[0]??0) + 1; }
$newId = 'CDT' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
$db->execute("INSERT INTO ChuDauTu (MaChuDauTu,TenChuDauTu,NguoiLienHe,DienThoai,Email,DiaChi) VALUES (?,?,?,?,?,?)",
    [$newId, $ten, $lien, $dt, $em, $dia]);
echo json_encode(['success'=>true,'MaChuDauTu'=>$newId,'TenChuDauTu'=>$ten,'DienThoai'=>$dt,'Email'=>$em], JSON_UNESCAPED_UNICODE);
