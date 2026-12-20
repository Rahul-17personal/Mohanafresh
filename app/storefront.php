<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/** Read a public website setting. Private settings are never exposed to the storefront. */
function site_setting(string $key, string $default = ''): string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = database_connection()->prepare('SELECT setting_value FROM website_settings WHERE setting_key = :setting_key AND is_public = 1 LIMIT 1');
    $stmt->execute(['setting_key' => $key]);
    $value = $stmt->fetchColumn();
    $cache[$key] = $value === false || $value === null ? $default : (string) $value;
    return $cache[$key];
}

function site_url(string $path = ''): string
{
    $base = rtrim((string) env_value('APP_URL', 'https://mohanafresh.com'), '/');
    $path = '/' . ltrim($path, '/');
    return $base . ($path === '/' ? '/' : $path);
}

function site_asset(string $path): string
{
    return site_url('assets/' . ltrim($path, '/'));
}

function public_product_select(): string
{
    return "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS image_path,
        (SELECT MIN(CASE WHEN pv.sale_price IS NOT NULL THEN pv.sale_price ELSE pv.regular_price END) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS starting_price,
        (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1 AND pv.stock_quantity > 0) AS stocked_variants,
        (SELECT pv.id FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1 AND pv.stock_quantity > 0 ORDER BY COALESCE(pv.sale_price, pv.regular_price) ASC, pv.net_quantity ASC, pv.id ASC LIMIT 1) AS quick_add_variant_id,
        (SELECT pv.variant_name FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1 AND pv.stock_quantity > 0 ORDER BY COALESCE(pv.sale_price, pv.regular_price) ASC, pv.net_quantity ASC, pv.id ASC LIMIT 1) AS quick_add_variant_name,
        (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS variant_count
        FROM products p LEFT JOIN categories c ON c.id = p.category_id";
}

function public_product_card_data(int $limit = 8, bool $featuredOnly = false): array
{
    $limit = max(1, min(24, $limit));
    $sql = public_product_select() . ' WHERE p.is_active = 1';
    if ($featuredOnly) {
        $sql .= ' AND p.is_featured = 1';
    }
    $sql .= ' ORDER BY p.is_featured DESC, p.updated_at DESC, p.name ASC LIMIT ' . $limit;
    return database_connection()->query($sql)->fetchAll();
}

function public_categories(int $limit = 8): array
{
    $limit = max(1, min(20, $limit));
    $sql = "SELECT c.*,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count,
                COALESCE(NULLIF(c.image_path, ''), (
                    SELECT pi.image_path
                    FROM products p
                    INNER JOIN product_images pi ON pi.product_id = p.id
                    WHERE p.category_id = c.id AND p.is_active = 1
                    ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                    LIMIT 1
                )) AS category_image_path
            FROM categories c WHERE c.is_active = 1
            ORDER BY c.sort_order ASC, c.name ASC LIMIT {$limit}";
    return database_connection()->query($sql)->fetchAll();
}

function public_products(array $filters = []): array
{
    $pdo = database_connection();
    $where = ['p.is_active = 1'];
    $params = [];
    $query = trim((string) ($filters['q'] ?? ''));
    if ($query !== '') {
        $where[] = '(p.name LIKE :q_name OR p.short_description LIKE :q_desc OR p.description LIKE :q_full)';
        $needle = '%' . mb_substr_safe($query, 0, 80) . '%';
        $params['q_name'] = $needle;
        $params['q_desc'] = $needle;
        $params['q_full'] = $needle;
    }
    $category = trim((string) ($filters['category'] ?? ''));
    if ($category !== '') {
        $where[] = 'c.slug = :category_slug';
        $params['category_slug'] = $category;
    }
    $availability = trim((string) ($filters['availability'] ?? ''));
    if (in_array($availability, ['available', 'out_of_stock', 'coming_soon'], true)) {
        $where[] = 'p.availability_status = :availability';
        $params['availability'] = $availability;
    }
    $min = filter_var($filters['min'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($min !== false && $min !== null && $min >= 0) {
        $where[] = "(SELECT MIN(CASE WHEN pv.sale_price IS NOT NULL THEN pv.sale_price ELSE pv.regular_price END) FROM product_variants pv WHERE pv.product_id=p.id AND pv.is_active=1) >= :min_price";
        $params['min_price'] = $min;
    }
    $max = filter_var($filters['max'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($max !== false && $max !== null && $max >= 0) {
        $where[] = "(SELECT MIN(CASE WHEN pv.sale_price IS NOT NULL THEN pv.sale_price ELSE pv.regular_price END) FROM product_variants pv WHERE pv.product_id=p.id AND pv.is_active=1) <= :max_price";
        $params['max_price'] = $max;
    }
    $whereSql = implode(' AND ', $where);
    $count = $pdo->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $sort = (string) ($filters['sort'] ?? 'featured');
    $orderBy = match ($sort) {
        'price-low' => 'starting_price ASC, p.name ASC',
        'price-high' => 'starting_price DESC, p.name ASC',
        'name' => 'p.name ASC',
        'newest' => 'p.created_at DESC',
        default => 'p.is_featured DESC, p.updated_at DESC, p.name ASC',
    };
    $page = max(1, (int) ($filters['page'] ?? 1));
    $perPage = 12;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $sql = public_product_select() . ' WHERE ' . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function mb_substr_safe(string $value, int $start, int $length): string
{
    return function_exists('mb_substr') ? mb_substr($value, $start, $length, 'UTF-8') : substr($value, $start, $length);
}

function public_product_by_slug(string $slug): ?array
{
    $pdo = database_connection();
    $stmt = $pdo->prepare(public_product_select() . ' WHERE p.slug = :slug AND p.is_active = 1 LIMIT 1');
    $stmt->execute(['slug' => $slug]);
    $product = $stmt->fetch();
    if (!$product) {
        $redirect = $pdo->prepare('SELECT p.slug FROM product_slug_redirects r JOIN products p ON p.id=r.product_id WHERE r.old_slug=:slug AND p.is_active=1 LIMIT 1');
        $redirect->execute(['slug' => $slug]);
        $newSlug = $redirect->fetchColumn();
        if (is_string($newSlug) && $newSlug !== '') {
            header('Location: ' . site_url('products/' . rawurlencode($newSlug)), true, 301);
            exit;
        }
        return null;
    }
    $images = $pdo->prepare('SELECT image_path, alt_text, is_primary, sort_order FROM product_images WHERE product_id=:product_id ORDER BY is_primary DESC, sort_order ASC, id ASC');
    $images->execute(['product_id' => (int) $product['id']]);
    $product['images'] = $images->fetchAll();
    $variants = $pdo->prepare('SELECT id, variant_name, net_quantity, quantity_unit, sku, mrp, regular_price, sale_price, stock_quantity, low_stock_threshold FROM product_variants WHERE product_id=:product_id AND is_active=1 ORDER BY net_quantity ASC, variant_name ASC');
    $variants->execute(['product_id' => (int) $product['id']]);
    $product['variants'] = $variants->fetchAll();
    return $product;
}

function public_page_by_slug(string $slug): ?array
{
    $stmt = database_connection()->prepare('SELECT * FROM page_content WHERE slug=:slug AND is_published=1 LIMIT 1');
    $stmt->execute(['slug' => $slug]);
    $page = $stmt->fetch();
    return $page ?: null;
}

function public_faqs(): array
{
    return database_connection()->query('SELECT question, answer FROM faqs WHERE is_active=1 ORDER BY sort_order ASC, id ASC')->fetchAll();
}

function display_price(?array $product): string
{
    if (!$product || $product['starting_price'] === null) {
        return 'Price on enquiry';
    }
    return money_inr($product['starting_price']);
}

function product_availability_label(array $product): string
{
    $status = (string) ($product['availability_status'] ?? 'out_of_stock');
    if ($status === 'coming_soon') return 'Coming soon';
    if ($status === 'out_of_stock' || (int) ($product['stocked_variants'] ?? 0) < 1) return 'Out of stock';
    return 'Available';
}

function public_product_image(array $product): string
{
    $fallback = '/assets/images/placeholders/mustard-oil.svg';
    $path = trim((string) ($product['image_path'] ?? ''));
    if ($path === '' || !str_starts_with($path, '/')) return $fallback;
    return $path;
}

function render_product_card(array $product): void
{
    $slug = (string) $product['slug'];
    $availability = product_availability_label($product);
    $image = public_product_image($product);
    $isAvailable = $availability === 'Available';
    $quickAddVariantId = (int) ($product['quick_add_variant_id'] ?? 0);
    $quickAddVariantName = trim((string) ($product['quick_add_variant_name'] ?? ''));
    $canQuickAdd = $isAvailable && $quickAddVariantId > 0;
    $productUrl = site_url('products/' . rawurlencode($slug));
    $productName = (string) ($product['name'] ?? 'MohanaFresh product');
    $productDescription = (string) ($product['short_description'] ?: 'Explore product details and available pack sizes.');
    $productCategory = (string) ($product['category_name'] ?: 'MohanaFresh');
    $productPrice = display_price($product);
    ?>
    <article class="product-card mf-product-card" data-reveal>
      <div class="mf-product-image-shell">
        <a class="product-card-image" href="<?= e($productUrl) ?>" aria-label="View <?= e($productName) ?>">
          <img src="<?= e($image) ?>" alt="<?= e($productName) ?>" loading="lazy" decoding="async">
          <?php if ((int) ($product['is_featured'] ?? 0) === 1): ?><span class="product-ribbon">MohanaFresh pick</span><?php endif; ?>
          <?php if (!$isAvailable): ?><span class="availability-pill availability-<?= e(str_replace(' ', '-', strtolower($availability))) ?>"><?= e($availability) ?></span><?php endif; ?>
        </a>
        <button class="mf-favourite-button" type="button" data-wishlist-toggle data-slug="<?= e($slug) ?>" data-name="<?= e($productName) ?>" data-image="<?= e($image) ?>" data-price="<?= e($productPrice) ?>" data-url="<?= e($productUrl) ?>" aria-label="Save <?= e($productName) ?> to favourites" aria-pressed="false"><span aria-hidden="true">♡</span></button>
        <button class="mf-quickview-button" type="button" data-quickview-open data-name="<?= e($productName) ?>" data-image="<?= e($image) ?>" data-category="<?= e($productCategory) ?>" data-description="<?= e($productDescription) ?>" data-price="<?= e($productPrice) ?>" data-availability="<?= e($availability) ?>" data-url="<?= e($productUrl) ?>">Quick view <span aria-hidden="true">↗</span></button>
      </div>
      <div class="product-card-copy">
        <div class="product-category"><?= e($productCategory) ?></div>
        <h3><a href="<?= e($productUrl) ?>"><?= e($productName) ?></a></h3>
        <p><?= e($productDescription) ?></p>
        <div class="product-card-bottom"><strong><?= e($productPrice) ?></strong><span class="product-availability-text <?= $isAvailable ? 'is-available' : 'is-unavailable' ?>"><i aria-hidden="true"></i><?= e($availability) ?></span></div>
        <?php if ($canQuickAdd): ?>
          <form class="mf-add-to-cart-form" action="<?= e(site_url('cart-action.php')) ?>" method="post">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="cart_action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="variant_id" value="<?= $quickAddVariantId ?>">
            <input type="hidden" name="quantity" value="1">
            <button class="product-card-action mf-add-to-cart-button" type="submit" name="add_to_cart" value="1" aria-label="Add <?= e($productName) ?> (<?= e($quickAddVariantName !== '' ? $quickAddVariantName : 'selected pack') ?>) to cart">
              <span>Add to Cart</span><span class="mf-add-to-cart-icon" aria-hidden="true">+</span>
            </button>
            <?php if ($quickAddVariantName !== ''): ?><small class="mf-add-to-cart-variant">Quick add: <?= e($quickAddVariantName) ?></small><?php endif; ?>
          </form>
        <?php else: ?>
          <a class="product-card-action mf-product-unavailable-action" href="<?= e($productUrl) ?>">
            <span><?= $isAvailable ? 'Choose a pack' : e($availability) ?></span><span aria-hidden="true">↗</span>
          </a>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
