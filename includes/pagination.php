<?php
/**
 * Pagination include.
 * Usage: bz_pagination($currentPage, $totalPages, $baseUrl)
 * $baseUrl e.g. 'product.php?id=1&'
 */

function bz_pagination(int $current, int $total, string $baseUrl): string
{
    if ($total <= 1) {
        return '';
    }

    $window = 2; // pages around current
    $pages = [];
    for ($p = 1; $p <= $total; $p++) {
        if ($p === 1 || $p === $total || abs($p - $current) <= $window) {
            $pages[] = $p;
        } elseif (end($pages) !== '...') {
            $pages[] = '...';
        }
    }

    $sep = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    // Support a {page} placeholder placed in catalogPageUrl()
    $pageUrl = function (int $n) use ($baseUrl, $sep) {
        if (strpos($baseUrl, '{page}') !== false) {
            return str_replace('{page}', $n, $baseUrl);
        }
        return $baseUrl . $sep . 'page=' . $n;
    };

    $out = '<nav class="pagination" role="navigation" aria-label="Pagination">';

    if ($current > 1) {
        $out .= '<a href="' . e($pageUrl($current - 1)) . '" aria-label="Previous page">&laquo;</a>';
    } else {
        $out .= '<span class="muted" aria-hidden="true">&laquo;</span>';
    }

    foreach ($pages as $p) {
        if ($p === '...') {
            $out .= '<span class="page-dots" aria-hidden="true">&hellip;</span>';
        } elseif ($p === $current) {
            $out .= '<span class="current" aria-current="page">' . $p . '</span>';
        } else {
            $out .= '<a href="' . e($pageUrl($p)) . '">' . $p . '</a>';
        }
    }

    if ($current < $total) {
        $out .= '<a href="' . e($pageUrl($current + 1)) . '" aria-label="Next page">&raquo;</a>';
    } else {
        $out .= '<span class="muted" aria-hidden="true">&raquo;</span>';
    }

    $out .= '</nav>';
    return $out;
}