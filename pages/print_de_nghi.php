<?php
require_once __DIR__ . '/../config/bootstrap.php';
Auth::requireLogin();

$id  = trim($_GET['id'] ?? '');
$db  = Database::getInstance();
$dn  = $db->fetchOne(
    "SELECT dn.*, da.TenDuAn, nv.TenNhanVien as TenKySu, pb.TenPhongBan
     FROM DeNghi dn
     LEFT JOIN DuAn da ON dn.MaDuAn = da.MaDuAn
     LEFT JOIN NhanVien nv ON dn.MaNhanVien = nv.MaNhanVien
     LEFT JOIN PhongBan pb ON nv.MaPhongBan = pb.MaPhongBan
     WHERE dn.MaDeNghi = ?", [$id]
);
if (!$dn) die('<div style="font-family:sans-serif;padding:40px;color:#c62828;">Không tìm thấy đề nghị!</div>');

$vatTu = $db->fetchAll("SELECT * FROM DeNghi_VatTu WHERE MaDeNghi = ? ORDER BY SoThuTu, TenVatTu", [$id]) ?: [];
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>In Đề Nghị - <?= htmlspecialchars($dn['SoDeNghi'] ?? $id) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Times New Roman', serif; font-size: 13px; background: #fff; color: #111; padding: 30px 40px; }
.company-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 2px solid #1b5e20; }
.company-name { font-weight: bold; font-size: 15px; color: #1b5e20; }
.company-sub { font-size: 11px; color: #555; margin-top: 3px; }
.doc-title { text-align: center; margin: 18px 0 16px; }
.doc-title h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
.doc-title .doc-no { font-size: 13px; color: #555; margin-top: 4px; }
.info-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
.info-table td { padding: 5px 10px; font-size: 13px; border: 1px solid #ddd; }
.info-table .lbl { background: #f0fbf0; font-weight: bold; width: 28%; color: #1b5e20; }
.vt-table { width: 100%; border-collapse: collapse; margin-top: 14px; }
.vt-table th { background: #1b5e20; color: #fff; padding: 8px 10px; text-align: left; font-size: 12px; border: 1px solid #1b5e20; }
.vt-table td { padding: 7px 10px; border: 1px solid #ddd; font-size: 12px; vertical-align: middle; }
.vt-table tr:nth-child(even) td { background: #f9fafb; }
.status-pill { display: inline-block; padding: 2px 10px; border-radius: 10px; font-weight: bold; font-size: 11px; }
.status-approved { background: #dcfce7; color: #16a34a; }
.status-pending  { background: #fef3c7; color: #b45309; }
.signatures { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0; margin-top: 50px; }
.sig-col { text-align: center; padding: 0 10px; }
.sig-col .sig-title { font-weight: bold; font-size: 13px; margin-bottom: 4px; }
.sig-col .sig-note { font-size: 11px; color: #888; font-style: italic; margin-bottom: 60px; }
.sig-col .sig-line { border-top: 1px dashed #aaa; margin-top: 6px; padding-top: 6px; font-size: 12px; min-height: 20px; }
.footer-note { margin-top: 24px; font-size: 11px; color: #888; border-top: 1px solid #eee; padding-top: 8px; text-align: center; }
.print-btn { position: fixed; bottom: 20px; right: 20px; display: flex; gap: 8px; }
.print-btn button { padding: 9px 18px; font-size: 13px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
.btn-print { background: #1b5e20; color: #fff; }
.btn-close  { background: #e5e7eb; color: #333; }
@media print {
    .print-btn { display: none !important; }
    body { padding: 10mm 14mm; }
}
</style>
</head>
<body>

<div class="company-header">
    <div>
        <div class="company-name">CÔNG TY TNHH SUMITECH</div>
        <div class="company-sub">Địa chỉ: 123 Đường Công Nghiệp, TP.HCM</div>
        <div class="company-sub">Tel: (028) 1234 5678 | Email: info@sumitech.vn</div>
    </div>
    <div style="text-align:right;">
        <div style="font-size:11px;color:#888;">Ngày in: <?= date('d/m/Y H:i') ?></div>
        <div style="font-size:11px;color:#888;">Người in: <?= htmlspecialchars(Auth::user()['TenNhanVien'] ?? '') ?></div>
    </div>
</div>

<div class="doc-title">
    <h1>Phiếu Đề Nghị Mua Hàng</h1>
    <div class="doc-no">Số: <?= htmlspecialchars($dn['SoDeNghi'] ?? $id) ?></div>
</div>

<table class="info-table">
    <tr>
        <td class="lbl">Tên Đề Nghị</td>
        <td><?= htmlspecialchars($dn['TenDeNghi']) ?></td>
        <td class="lbl">Dự Án</td>
        <td><?= htmlspecialchars($dn['TenDuAn'] ?? '—') ?></td>
    </tr>
    <tr>
        <td class="lbl">Kỹ Sư Đề Xuất</td>
        <td><?= htmlspecialchars($dn['TenKySu'] ?? '—') ?> <?= !empty($dn['TenPhongBan']) ? '(' . htmlspecialchars($dn['TenPhongBan']) . ')' : '' ?></td>
        <td class="lbl">Ngày Lập</td>
        <td><?= date('d/m/Y', strtotime($dn['NgayTao'])) ?></td>
    </tr>
    <tr>
        <td class="lbl">Ngày Cần Hàng</td>
        <td><?= $dn['NgayCan'] ? date('d/m/Y', strtotime($dn['NgayCan'])) : '—' ?></td>
        <td class="lbl">Trạng Thái</td>
        <td>
            <span class="status-pill <?= $dn['TrangThai'] === 'Đã duyệt' ? 'status-approved' : 'status-pending' ?>">
                <?= htmlspecialchars($dn['TrangThai']) ?>
            </span>
        </td>
    </tr>
    <?php if (!empty($dn['GhiChu'])): ?>
    <tr>
        <td class="lbl">Ghi Chú</td>
        <td colspan="3"><?= htmlspecialchars($dn['GhiChu']) ?></td>
    </tr>
    <?php endif; ?>
</table>

<table class="vt-table">
    <thead>
        <tr>
            <th style="width:40px;text-align:center;">#</th>
            <th>Tên Vật Tư / Thiết Bị</th>
            <th style="width:70px;">ĐVT</th>
            <th style="width:80px;text-align:center;">Số Lượng</th>
            <th style="width:120px;">Thông Số KT</th>
            <th style="width:80px;">Xuất Xứ</th>
            <th>Ghi Chú</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($vatTu)): ?>
        <tr><td colspan="7" style="text-align:center;color:#888;padding:16px;">Chưa có vật tư</td></tr>
        <?php else: ?>
        <?php foreach ($vatTu as $i => $vt): ?>
        <tr>
            <td style="text-align:center;"><?= $i + 1 ?></td>
            <td><strong><?= htmlspecialchars($vt['TenVatTu']) ?></strong></td>
            <td><?= htmlspecialchars($vt['DonViTinh'] ?? '') ?></td>
            <td style="text-align:center;"><?= htmlspecialchars($vt['SoLuong']) ?></td>
            <td style="font-size:11px;"><?= htmlspecialchars($vt['ThongSoKyThuat'] ?? '') ?></td>
            <td><?= htmlspecialchars($vt['XuatXu'] ?? '') ?></td>
            <td style="font-size:11px;color:#666;font-style:italic;"><?= htmlspecialchars($vt['GhiChu'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f0fbf0;font-weight:bold;">
            <td colspan="3" style="text-align:right;border-top:2px solid #1b5e20;">Tổng cộng:</td>
            <td style="text-align:center;border-top:2px solid #1b5e20;"><?= count($vatTu) ?> loại</td>
            <td colspan="3" style="border-top:2px solid #1b5e20;"></td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="signatures">
    <div class="sig-col">
        <div class="sig-title">Kỹ Sư Đề Xuất</div>
        <div class="sig-note">(Ký và ghi rõ họ tên)</div>
        <div class="sig-line"><?= htmlspecialchars($dn['TenKySu'] ?? '') ?></div>
    </div>
    <div class="sig-col">
        <div class="sig-title">Thư Ký Kiểm Tra</div>
        <div class="sig-note">(Ký và ghi rõ họ tên)</div>
        <div class="sig-line">&nbsp;</div>
    </div>
    <div class="sig-col">
        <div class="sig-title">Người Phê Duyệt</div>
        <div class="sig-note">(Ký và ghi rõ họ tên)</div>
        <div class="sig-line">&nbsp;</div>
    </div>
</div>

<div class="footer-note">
    Tài liệu nội bộ — SUMITECH &nbsp;|&nbsp; In lúc <?= date('H:i d/m/Y') ?> &nbsp;|&nbsp; <?= htmlspecialchars($dn['SoDeNghi'] ?? $id) ?>
</div>

<div class="print-btn">
    <button class="btn-print" onclick="window.print()">🖨 In phiếu</button>
    <button class="btn-close" onclick="window.close()">✕ Đóng</button>
</div>

</body>
</html>
