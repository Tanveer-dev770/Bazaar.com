<?php
/**
 * Admin-specific helpers.
 */

function adminPagination(int $current, int $totalPages, array $baseParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $out = '<nav class="pagination">';
    if ($current > 1) {
        $out .= '<a href="?' . e(http_build_query(array_merge($baseParams, ['page' => $current - 1]))) . '">&laquo;</a>';
    }
    for ($p = 1; $p <= $totalPages; $p++) {
        if ($totalPages > 9) {
            if ($p === 1 || $p === $totalPages || ($p >= $current - 2 && $p <= $current + 2)) {
                $cls = $p === $current ? ' class="current"' : '';
                $out .= '<a href="?' . e(http_build_query(array_merge($baseParams, ['page' => $p]))) . '"' . $cls . '>' . $p . '</a>';
            } elseif ($p === $current - 3 || $p === $current + 3) {
                $out .= '<span class="dots">&hellip;</span>';
            }
        } else {
            $cls = $p === $current ? ' class="current"' : '';
            $out .= '<a href="?' . e(http_build_query(array_merge($baseParams, ['page' => $p]))) . '"' . $cls . '>' . $p . '</a>';
        }
    }
    if ($current < $totalPages) {
        $out .= '<a href="?' . e(http_build_query(array_merge($baseParams, ['page' => $current + 1]))) . '">&raquo;</a>';
    }
    return $out . '</nav>';
}

function adminStatusBadge(string $value): string
{
    return '<span class="pill ' . e($value) . '">' . ucfirst(str_replace('_', ' ', $value)) . '</span>';
}

function adminFormatDate(?string $value): string
{
    return $value ? date('M d, Y H:i', strtotime($value)) : '-';
}

function adminOrderStatusOptions(string $selected = ''): string
{
    $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
    $out = '';
    foreach ($statuses as $s) {
        $sel = $s === $selected ? ' selected' : '';
        $out .= '<option value="' . $s . '"' . $sel . '>' . ucfirst($s) . '</option>';
    }
    return $out;
}