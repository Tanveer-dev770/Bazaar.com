<?php
/**
 * Category card include.
 */

function bazaar_category_card(array $c): string
{
    $link  = url('category.php?id=' . (int)$c['id']);
    $img   = categoryImage($c);
    $count = (int)($c['prod_count'] ?? 0);

    $out = '<a class="category-card" href="' . e($link) . '">';
    $out .= '<img src="' . e($img) . '" alt="' . e($c['name']) . '" loading="lazy" width="120" height="120">';
    $out .= '<span class="cat-name">' . e($c['name']) . '</span>';
    if ($count > 0) {
        $out .= '<span class="cat-count">' . (int)$count . ' items</span>';
    }
    $out .= '</a>';
    return $out;
}

function bazaar_category_grid(array $categories, string $class = 'category-grid'): string
{
    if (empty($categories)) {
        return '<p class="text-center muted">No categories found.</p>';
    }
    $out = '<div class="' . e($class) . '">';
    foreach ($categories as $c) {
        $out .= bazaar_category_card($c);
    }
    $out .= '</div>';
    return $out;
}