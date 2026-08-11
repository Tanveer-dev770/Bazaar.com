<?php
/**
 * Banner helpers - pulled from DB.
 */

function bzBanners(string $position): array
{
    static $cache = [];
    if (!isset($cache[$position])) {
        try {
            $now = date('Y-m-d H:i:s');
            $stmt = getDB()->prepare(
                "SELECT * FROM banners
                 WHERE position = ? AND status = 1
                   AND (start_date IS NULL OR start_date <= ?)
                   AND (end_date IS NULL OR end_date >= ?)
                 ORDER BY sort_order ASC, id ASC"
            );
            $stmt->execute([$position, $now, $now]);
            $cache[$position] = $stmt->fetchAll();
        } catch (Throwable $e) {
            $cache[$position] = [];
        }
    }
    return $cache[$position];
}

/**
 * Hero slider markup.
 */
function bzHeroSlider(): string
{
    $banners = bzBanners('hero');
    if (empty($banners)) {
        return '';
    }

    $out = '<section class="hero-section" aria-label="Featured promotions">';
    $out .= '<div class="container">';
    $out .= '<div class="hero-slider" data-slider data-interval="4500">';
    $out .= '<div class="hero-slides" aria-live="off">';

    foreach ($banners as $i => $b) {
        $img   = bannerImage($b);
        $link  = $b['link'] ? url($b['link']) : '#';
        $out  .= '<div class="hero-slide" aria-hidden="' . ($i === 0 ? 'false' : 'true') . '">';
        $out  .= '<img src="' . e($img) . '" alt="' . e($b['title'] ?: 'Promotion') . '" width="1240" height="380" loading="' . ($i === 0 ? 'eager' : 'lazy') . '">';
        $out  .= '<div class="hero-slide-content">';
        if ($b['title']) {
            $out .= '<h2>' . e($b['title']) . '</h2>';
        }
        if ($b['subtitle']) {
            $out .= '<p>' . e($b['subtitle']) . '</p>';
        }
        if ($b['link']) {
            $out .= '<a class="btn hero-btn" href="' . e($link) . '">Shop Now</a>';
        }
        $out .= '</div></div>';
    }

    $out .= '</div>'; // slides
    $out .= '<button type="button" class="hero-arrow prev" aria-label="Previous slide">' . bzIcon('chevronLeft') . '</button>';
    $out .= '<button type="button" class="hero-arrow next" aria-label="Next slide">' . bzIcon('chevronRight') . '</button>';
    $out .= '<div class="hero-dots" role="tablist" aria-label="Slider controls"></div>';
    $out .= '</div></div></section>';
    return $out;
}

/**
 * Promotional strip of small banner cards.
 */
function bzPromoStrip(): string
{
    $banners = bzBanners('promo');
    if (empty($banners)) {
        return '';
    }
    $cards = '';
    foreach (array_slice($banners, 0, 3) as $b) {
        $img  = bannerImage($b);
        $link = $b['link'] ? url($b['link']) : '#';
        $cards .= '<a class="promo-card" href="' . e($link) . '"><img src="' . e($img) . '" alt="' . e($b['title'] ?: 'Promotion') . '" loading="lazy">';
        $cards .= '<div class="promo-overlay"><h3>' . e($b['title']) . '</h3>';
        if ($b['subtitle']) {
            $cards .= '<p>' . e($b['subtitle']) . '</p>';
        }
        $cards .= '</div></a>';
    }
    return '<section class="promo-strip" aria-label="Promotions"><div class="container"><div class="promo-grid">' . $cards . '</div></div></section>';
}

/**
 * A wide deal banner.
 */
function bzDealBanner(): string
{
    $banners = bzBanners('deal');
    if (empty($banners)) {
        return '';
    }
    $b    = $banners[0];
    $img  = bannerImage($b);
    $link = $b['link'] ? url($b['link']) : '#';
    return '<section class="deal-banner" aria-label="Deal of the day"><img src="' . e($img) . '" alt="' . e($b['title'] ?: 'Deal') . '" loading="lazy">'
         . '<div class="deal-content"><h2>' . e($b['title']) . '</h2>'
         . '<p>' . e($b['subtitle']) . '</p>'
         . '<a class="btn hero-btn" href="' . e($link) . '">Shop Deal</a></div></section>';
}