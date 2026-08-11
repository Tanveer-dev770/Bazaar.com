<?php
/**
 * Shared listing page builder for:
 *   deals.php, flash-sale.php, best-selling.php, new-arrivals.php, recommended.php
 * Each page sets $listingTitle, $listingSubtitle, $listingWhere, $listingOrder, $showCountdown.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product-card.php';
require_once __DIR__ . '/../includes/catalog.php';
require_once __DIR__ . '/../includes/pagination.php';

/**
 * Pulls product rows based on a WHERE fragment ($extraWhere) + order string.
 */
function listingProducts(string $extraWhere = '', string $defaultOrder = 'p.sold_count DESC, p.id DESC', int $perPage = 0): array
{
    $perPage = $perPage ?: PRODUCTS_PER_PAGE;
    $page = max(1, (int)get('page', 1));
    $pdo = getDB();

    // Optional user sort
    $sortKey = get('sort', 'default');
    $orderMap = [
        'default'    => $defaultOrder,
        'price_asc'  => 'sale_price ASC, p.price ASC',
        'price_desc' => 'sale_price DESC, p.price DESC',
        'newest'     => 'p.created_at DESC',
        'rated'      => 'p.rating_avg DESC, p.rating_count DESC',
        'popular'    => 'p.sold_count DESC',
    ];
    $order = $orderMap[$sortKey] ?? $defaultOrder;

    $where = 'p.status = 1' . ($extraWhere !== '' ? ' AND ' . $extraWhere : '');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
    $stmt->execute();
    $total = (int)$stmt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT p.*, pi.image FROM products p
            LEFT JOIN (SELECT product_id, image FROM product_images WHERE is_primary = 1) pi ON pi.product_id = p.id
            WHERE $where ORDER BY $order LIMIT $perPage OFFSET $offset";
    $rows = $pdo->query($sql)->fetchAll();

    return [$rows, $total, $totalPages, $page];
}

/**
 * Renders the full listing page html for these themed pages.
 */
function renderListingPage(string $title, string $subtitle, string $extraWhere, string $order, bool $showCountdown = false, string $heroIcon = 'tag'): void
{
    [$products, $total, $totalPages, $page] = listingProducts($extraWhere, $order);
    $pageTitle = $title;
    $metaDescription = $subtitle;
    $countdown = $showCountdown ? flashSaleEndsAt() : 0;

    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main id="main-content">
      <div class="page-head">
        <div class="container">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo e(url('index.php')); ?>">Home</a>
            <span class="sep">/</span>
            <span aria-current="page"><?php echo e($title); ?></span>
          </nav>
        </div>
      </div>

      <div class="container page-title-bar">
        <h1 style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
          <span data-icon="<?php echo e($heroIcon); ?>" aria-hidden="true" style="color:#ff6b00;"></span>
          <?php echo e($title); ?>
          <?php if ($showCountdown): ?>
          <span data-countdown="<?php echo (int)$countdown; ?>" class="countdown" aria-label="Flash sale countdown">
            <span class="countdown-box"><span class="num cd-days">00</span><span class="lbl">Days</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-hours">00</span><span class="lbl">Hrs</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-mins">00</span><span class="lbl">Min</span></span>
            <span class="countdown-sep">:</span>
            <span class="countdown-box"><span class="num cd-secs">00</span><span class="lbl">Sec</span></span>
          </span>
          <?php endif; ?>
        </h1>
        <p class="muted mb-0"><?php echo e($subtitle); ?></p>
      </div>

      <div class="container" style="margin-top:16px;">
        <div class="toolbar">
          <span class="result-count"><?php echo (int)$total; ?> product<?php echo $total === 1 ? '' : 's'; ?></span>
          <form method="get" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
            <label class="sr-only" for="sortSelect">Sort products</label>
            <select name="sort" id="sortSelect" onchange="this.form.submit()" aria-label="Sort products">
              <?php
              $currentSort = get('sort', 'default');
              $sorts = ['default' => 'Default', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'newest' => 'Newest First', 'rated' => 'Best Rated', 'popular' => 'Most Popular'];
              foreach ($sorts as $k => $label):
                $sel = ($currentSort === $k) ? ' selected' : '';
              ?>
              <option value="<?php echo e($k); ?>"<?php echo $sel; ?>><?php echo e($label); ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn-sm btn-primary">Go</button></noscript>
          </form>
        </div>

        <?php
        if ($products):
            echo bazaar_product_grid($products);
        else:
        ?>
        <div class="cart-empty">
          <span data-icon="<?php echo e($heroIcon); ?>" aria-hidden="true"></span>
          <h3>No products available yet</h3>
          <p class="muted">Check back soon, we are updating this collection.</p>
        </div>
        <?php endif; ?>

        <?php echo $products ? bz_pagination($page, $totalPages, catalogPageUrl('{page}')) : ''; ?>
      </div>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
}