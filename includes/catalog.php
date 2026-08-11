<?php
/**
 * Catalog query helpers shared by category.php, search.php, deals, flash-sale, etc.
 */

/**
 * Builds a WHERE SQL string + params from filter input.
 * $filters: nested GET-style arrays like price ranges, categories, brands, rating.
 */
function catalogBuildWhere(array $filters, string $withIn): array
{
    $where = ['p.status = 1'];
    $params = [];

    if (!empty($withIn)) {
        $where[] = $withIn;
    }

    if (!empty($filters['brands'])) {
        $brands = array_filter(array_map('intval', (array)$filters['brands']));
        if ($brands) {
            $placeholders = implode(',', array_fill(0, count($brands), '?'));
            $where[] = "p.brand_id IN ($placeholders)";
            $params = array_merge($params, $brands);
        }
    }

    if (isset($filters['cats']) && !empty($filters['cats'])) {
        $cats = array_filter(array_map('intval', (array)$filters['cats']));
        if ($cats) {
            $placeholders = implode(',', array_fill(0, count($cats), '?'));
            $where[] = "p.category_id IN ($placeholders)";
            $params = array_merge($params, $cats);
        }
    }

    if (isset($filters['min_price']) && $filters['min_price'] !== '') {
        $min = (float)$filters['min_price'];
        $where[] = 'COALESCE(IFNULL(p.sale_price,0), p.price) >= ?';
        $params[] = $min;
    }
    if (isset($filters['max_price']) && $filters['max_price'] !== '') {
        $max = (float)$filters['max_price'];
        $where[] = 'COALESCE(IFNULL(p.sale_price,0), p.price) <= ?';
        $params[] = $max;
    }

    if (!empty($filters['rating'])) {
        $where[] = 'p.rating_avg >= ?';
        $params[] = (float)$filters['rating'];
    }

    if (!empty($filters['availability']) && $filters['availability'] === 'in_stock') {
        $where[] = 'p.stock > 0';
    }

    if (!empty($filters['discount'])) {
        $where[] = 'p.sale_price IS NOT NULL AND p.sale_price < p.price';
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Map user friendly sort keys to SQL.
 */
function catalogSort(string $key): string
{
    switch ($key) {
        case 'price_asc':   return 'price ASC';
        case 'price_desc':  return 'price DESC';
        case 'name_asc':    return 'p.name ASC';
        case 'newest':      return 'p.created_at DESC';
        case 'rated':       return 'p.rating_avg DESC, p.rating_count DESC';
        case 'popular':     return 'p.sold_count DESC';
        case 'discount':
        default:            return 'sale_price DESC, p.sold_count DESC, p.id DESC';
    }
}

function catalogSortLabel(string $key): string
{
    $map = [
        'discount'   => 'Best Discount',
        'price_asc'  => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name_asc'   => 'Name: A-Z',
        'newest'     => 'Newest First',
        'rated'      => 'Best Rated',
        'popular'    => 'Most Popular',
    ];
    return $map[$key] ?? 'Best Discount';
}

/**
 * Run the catalog query with pagination.
 * Returns [rows, total count].
 */
function catalogQuery(array $whereParams, string $sortSql, array $filters, int $perPage = 0): array
{
    $perPage = $perPage ?: PRODUCTS_PER_PAGE;
    $page = max(1, (int)get('page', 1));

    [$where, $params] = $whereParams;

    $pdo = getDB();
    $countSql = "SELECT COUNT(*) FROM products p WHERE $where";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT p.*, pi.image FROM products p
            LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
            WHERE $where
            ORDER BY $sortSql
            LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return [$rows, $total, $totalPages, $page];
}

/**
 * Strips filter query params, preserving others, for "Clear filters".
 */
function catalogClearUrl(): string
{
    $keep = [];
    foreach ($_GET as $k => $v) {
        if (in_array($k, ['q', 'id'], true)) {
            $keep[$k] = $v;
        }
    }
    $base = $_SERVER['PHP_SELF'];
    $qs = http_build_query($keep);
    return $base . ($qs ? '?' . $qs : '');
}

/**
 * Builds a query string for pagination, swapping the page param while keeping filters/sort.
 * $replacement must be '__PAGE__' -> the pagination helper appends page=N.
 */
function catalogPageUrl(string $replacement): string
{
    $params = $_GET;
    unset($params['page']);
    $params['page'] = $replacement;
    return $_SERVER['PHP_SELF'] . '?' . http_build_query($params);
}

/**
 * Renders the sidebar filter panel (desktop) and the mobile filter drawer.
 */
function renderFilterPanel(bool $isCategory = false, int $currentCategoryId = 0): string
{
    require_once __DIR__ . '/../includes/category-card.php';

    $pdo = getDB();
    $brands = $pdo->query('SELECT id, name FROM brands WHERE status = 1 ORDER BY name')->fetchAll();
    $cats = $pdo->query("SELECT id, name FROM categories WHERE parent_id IS NULL AND status = 1 ORDER BY sort_order, name")->fetchAll();

    $f = $_GET;
    $selectedBrands = isset($f['brands']) ? (array)$f['brands'] : [];
    $selectedCats   = isset($f['cats']) ? (array)$f['cats'] : [];
    $minPrice = isset($f['min_price']) ? $f['min_price'] : '';
    $maxPrice = isset($f['max_price']) ? $f['max_price'] : '';
    $rating = isset($f['rating']) ? $f['rating'] : '';
    $avail = isset($f['availability']) ? $f['availability'] : '';
    $discountOnly = isset($f['discount']);
    $base = $_SERVER['PHP_SELF'];

    // Base params to preserve when a checkbox changes
    $baseParams = ['q' => get('q'), 'id' => get('id')];

    $out = '';

    // Build brand checkbox
    $brandHtml = '';
    foreach ($brands as $b) {
        $checked = in_array((string)$b['id'], $selectedBrands, true) ? 'checked' : '';
        $brandHtml .= '<label><input type="checkbox" name="brands[]" value="' . (int)$b['id'] . '" ' . $checked . '> ' . e($b['name']) . '</label>';
    }
    $catHtml = '';
    foreach ($cats as $c) {
        if ($isCategory && (int)$c['id'] === $currentCategoryId) {
            continue;
        }
        $checked = in_array((string)$c['id'], $selectedCats, true) ? 'checked' : '';
        $catHtml .= '<label><input type="checkbox" name="cats[]" value="' . (int)$c['id'] . '" ' . $checked . '> ' . e($c['name']) . '</label>';
    }

    $buildParams = function ($extra = []) use ($base, $baseParams, $f, $minPrice, $maxPrice, $rating, $avail, $discountOnly, $selectedBrands, $selectedCats) {
        $p = array_merge($baseParams, $extra);
        if ($minPrice !== '') $p['min_price'] = $minPrice;
        if ($maxPrice !== '') $p['max_price'] = $maxPrice;
        if ($rating !== '') $p['rating'] = $rating;
        if ($avail !== '') $p['availability'] = $avail;
        if ($discountOnly) $p['discount'] = 1;
        if ($selectedBrands) $p['brands'] = $selectedBrands;
        if ($selectedCats) $p['cats'] = $selectedCats;
        return $base . ($p ? '?' . http_build_query($p) : '');
    };

    $panelContent = '
    <form method="get" action="' . e($base) . '" class="filters-form">
        ' . ($isCategory ? '<input type="hidden" name="id" value="' . (int)$currentCategoryId . '">' : '')
        . ($baseParams['q'] !== '' ? '<input type="hidden" name="q" value="' . e($baseParams['q']) . '">' : '') . '

        <h3>Filters</h3>

        <div class="filter-group">
            <h4>Brand</h4>
            ' . $brandHtml . '
        </div>

        ' . ($catHtml !== '' ? '<div class="filter-group"><h4>Category</h4>' . $catHtml . '</div>' : '') . '

        <div class="filter-group">
            <h4>Price</h4>
            <div class="filter-price">
                <input type="number" name="min_price" value="' . e($minPrice) . '" placeholder="Min" min="0" aria-label="Minimum price">
                <span>–</span>
                <input type="number" name="max_price" value="' . e($maxPrice) . '" placeholder="Max" min="0" aria-label="Maximum price">
            </div>
        </div>

        <div class="filter-group">
            <h4>Rating</h4>
            <label><input type="radio" name="rating" value="4" ' . ($rating === '4' ? 'checked' : '') . '> 4★ &amp; up</label>
            <label><input type="radio" name="rating" value="3" ' . ($rating === '3' ? 'checked' : '') . '> 3★ &amp; up</label>
        </div>

        <div class="filter-group">
            <h4>Availability</h4>
            <label><input type="checkbox" name="availability" value="in_stock" ' . ($avail === 'in_stock' ? 'checked' : '') . '> In stock only</label>
            <label><input type="checkbox" name="discount" value="1" ' . ($discountOnly ? 'checked' : '') . '> On discount</label>
        </div>

        <div class="filters-actions">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            <a class="btn btn-light btn-sm" href="' . e(catalogClearUrl()) . '">Clear</a>
        </div>
    </form>';

    // Desktop panel
    $out .= '<aside class="filters-panel" aria-label="Filter products">' . $panelContent . '</aside>';

    // Mobile drawer
    $out .= '<div class="filter-drawer-backdrop" id="filterBackdrop"></div>';
    $out .= '<div class="filter-drawer" id="filterDrawer" role="dialog" aria-modal="true" aria-label="Filter products">'
        . '<div class="drawer-head"><h3>Filters</h3><button type="button" class="modal-close" data-filter-close aria-label="Close">&times;</button></div>'
        . $panelContent . '</div>';

    return $out;
}

/**
 * Builds the sort select markup preserving current pagination nothing else.
 */
function renderSortSelect(string $current): string
{
    $options = ['discount', 'price_asc', 'price_desc', 'name_asc', 'newest', 'rated', 'popular'];
    $out = '<label for="sortSelect" class="sr-only">Sort products</label>';
    $out .= '<select name="sort" id="sortSelect" aria-label="Sort products">';
    foreach ($options as $opt) {
        $sel = ($current === $opt) ? ' selected' : '';
        $out .= '<option value="' . $opt . '"' . $sel . '>' . catalogSortLabel($opt) . '</option>';
    }
    $out .= '</select>';
    return $out;
}