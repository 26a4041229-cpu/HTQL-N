<?php
/**
 * Helpers - Global utility functions
 */

function h(mixed $value): string {
    return htmlspecialchars(trim((string)($value ?? '')), ENT_QUOTES, 'UTF-8');
}

function formatDate(?string $date): string {
    if (!$date) return '—';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime(?string $dt): string {
    if (!$dt) return '—';
    return date('d/m/Y H:i', strtotime($dt));
}

function formatMoney(?float $amount): string {
    if ($amount === null) return '—';
    return number_format($amount, 0, ',', '.') . ' đ';
}

function statusBadge(string $status): string {
    $map = [
        'Mới tạo'        => ['label' => 'Mới tạo',        'class' => 'badge-info'],
        'Chờ kiểm tra'   => ['label' => 'Chờ kiểm tra',   'class' => 'badge-warning'],
        'Đang kiểm tra'  => ['label' => 'Đang kiểm tra',  'class' => 'badge-info'],
        'Chờ duyệt'      => ['label' => 'Chờ duyệt',      'class' => 'badge-primary'],
        'Đã duyệt'       => ['label' => 'Đã duyệt',       'class' => 'badge-success'],
        'Từ chối'        => ['label' => 'Từ chối',         'class' => 'badge-danger'],
        'Đang triển khai'=> ['label' => 'Đang triển khai', 'class' => 'badge-primary'],
        'Hoàn thành'     => ['label' => 'Hoàn thành',      'class' => 'badge-success'],
        'Tạm dừng'       => ['label' => 'Tạm dừng',        'class' => 'badge-warning'],
        'Hủy'            => ['label' => 'Hủy',              'class' => 'badge-danger'],
    ];
    $info = $map[$status] ?? ['label' => $status, 'class' => 'badge-secondary'];
    return '<span class="badge ' . $info['class'] . '">' . h($info['label']) . '</span>';
}

function isOverdue(?string $date): bool {
    if (!$date) return false;
    return strtotime($date) < time();
}

function dateDiff(?string $date): string {
    if (!$date) return '';
    $diff = (strtotime($date) - time()) / 86400;
    if ($diff < 0) return '<span class="text-danger">Quá hạn ' . abs((int)$diff) . ' ngày</span>';
    if ($diff < 7) return '<span class="text-warning">Còn ' . (int)$diff . ' ngày</span>';
    return '<span class="text-muted">Còn ' . (int)$diff . ' ngày</span>';
}
