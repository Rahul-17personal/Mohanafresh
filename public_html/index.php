<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/storefront.php';
require_once dirname(__DIR__) . '/app/storefront_view.php';
require_once dirname(__DIR__) . '/app/blog_content.php';

$categories = public_categories(8);
$products = public_product_card_data(12, false);
$heroProducts = array_slice($products, 0, 3);
$journalPosts = array_slice(mohanafresh_blog_posts(), 0, 3);

$comboCategory = null;
foreach ($categories as $category) {
    if (stripos((string) ($category['name'] ?? ''), 'combo') !== false) {
        $comboCategory = $category;
        break;
    }
}
$comboProducts = $comboCategory
    ? public_products(['category' => (string) $comboCategory['slug']])['items']
    : [];

$categoryShelves = [];
foreach ($categories as $category) {
    if ($comboCategory && (int) $category['id'] === (int) $comboCategory['id']) {
        continue;
    }
    $result = public_products(['category' => (string) $category['slug']]);
    if (!empty($result['items'])) {
        $categoryShelves[] = [
            'category' => $category,
            'products' => array_slice($result['items'], 0, 8),
        ];
    }
    if (count($categoryShelves) >= 4) {
        break;
    }
}

$newsletterFlash = $_SESSION['public_flash'] ?? null;
unset($_SESSION['public_flash']);

public_header(
    'MohanaFresh | Pantry essentials for everyday cooking',
    'Explore MohanaFresh edible oils, spices, pantry staples and combo packs for everyday cooking.',
    site_url('/')
);
?>

<div class="mf-home-redesign">
  <div class="mf-showcase-announcement">
    <div class="mf-showcase-container">
      <span>THE MOHANAFRESH PANTRY EDIT</span>
      <span>Everyday favourites, all in one place <b aria-hidden="true">✳</b></span>
      <a href="<?= e(site_url('products/')) ?>">Explore the range <span aria-hidden="true">↗</span></a>
    </div>
  </div>

  <section class="mf-showcase-hero" aria-labelledby="mf-showcase-title">
    <div class="mf-showcase-container mf-showcase-hero-grid">
      <div class="mf-showcase-hero-copy">
        <span class="mf-showcase-eyebrow"><i></i> A PANTRY THAT FEELS LIKE HOME</span>
        <h1 id="mf-showcase-title">Make room for <em>the good stuff.</em></h1>
        <p>From everyday cooking oils to spices and pantry favourites, find the little essentials that bring your kitchen together.</p>
        <div class="mf-showcase-hero-actions">
          <a class="mf-showcase-primary" href="<?= e(site_url('products/')) ?>">Shop all products <span aria-hidden="true">↗</span></a>
          <?php if ($comboCategory): ?>
            <a class="mf-showcase-text-link" href="<?= e(site_url('products/?category=' . rawurlencode((string) $comboCategory['slug']))) ?>">Discover combo packs <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
        <div class="mf-showcase-hero-note">
          <span class="mf-showcase-note-icon" aria-hidden="true">✳</span>
          <span><strong>Your everyday pantry, made easy</strong><small>Browse, choose your pack and add it to your bag.</small></span>
        </div>
      </div>

      <div class="mf-showcase-hero-art" aria-label="Featured MohanaFresh products">
        <div class="mf-showcase-art-sun" aria-hidden="true"></div>
        <div class="mf-showcase-art-ring mf-showcase-art-ring-one" aria-hidden="true"></div>
        <div class="mf-showcase-art-ring mf-showcase-art-ring-two" aria-hidden="true"></div>
        <?php if ($heroProducts): ?>
          <?php foreach ($heroProducts as $index => $product): ?>
            <a class="mf-showcase-product-shot mf-showcase-product-shot-<?= (int) $index ?>" href="<?= e(site_url('products/' . rawurlencode((string) $product['slug']))) ?>">
              <span class="mf-showcase-shot-image"><img src="<?= e(public_product_image($product)) ?>" alt="<?= e((string) $product['name']) ?>"<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>></span>
              <span class="mf-showcase-shot-meta"><small><?= e((string) ($product['category_name'] ?: 'PANTRY FAVOURITE')) ?></small><strong><?= e((string) $product['name']) ?></strong><b><?= e(display_price($product)) ?></b></span>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="mf-showcase-art-empty"><strong>MohanaFresh</strong><span>Your pantry edit starts here.</span></div>
        <?php endif; ?>
        <div class="mf-showcase-art-stamp"><span>MADE FOR</span><strong>YOUR<br>KITCHEN</strong><i>✳</i></div>
        <span class="mf-showcase-art-caption">GOOD FOOD STARTS WITH THE EVERYDAY.</span>
      </div>
    </div>
  </section>

  <div class="mf-showcase-marquee" aria-label="Shop MohanaFresh collections">
    <div class="mf-showcase-marquee-track" aria-hidden="true">
      <?php for ($repeat = 0; $repeat < 2; $repeat++): ?>
        <span>EDIBLE OILS</span><i>✳</i><span>SPICES & SEASONINGS</span><i>✳</i><span>PANTRY STAPLES</span><i>✳</i><span>COMBO PACKS</span><i>✳</i><span>EVERYDAY FAVOURITES</span><i>✳</i>
      <?php endfor; ?>
    </div>
  </div>

  <section class="mf-showcase-section mf-showcase-collections" aria-labelledby="mf-collections-title">
    <div class="mf-showcase-container">
      <div class="mf-showcase-section-head">
        <div><span class="mf-showcase-overline">FIND YOUR EVERYDAY FAVOURITES</span><h2 id="mf-collections-title">Shop by collection</h2><p>A good place to start, whatever is on the menu.</p></div>
        <a class="mf-showcase-all-link" href="<?= e(site_url('products/')) ?>">View all products <span aria-hidden="true">↗</span></a>
      </div>
      <?php if ($categories): ?>
        <div class="mf-showcase-collection-grid">
          <?php foreach (array_slice($categories, 0, 6) as $index => $category):
            $categoryImage = trim((string) ($category['category_image_path'] ?? $category['image_path'] ?? ''));
            if ($categoryImage === '') {
                $categoryImage = $index % 2 === 0 ? '/assets/images/placeholders/oils-category.svg' : '/assets/images/placeholders/spices-category.svg';
            }
            $categoryImageUrl = str_starts_with($categoryImage, 'http') ? $categoryImage : site_url(ltrim($categoryImage, '/'));
          ?>
            <a class="mf-showcase-collection-card mf-showcase-collection-card-<?= (int) ($index % 4) ?>" href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>">
              <span class="mf-showcase-collection-art"><img src="<?= e($categoryImageUrl) ?>" alt="" loading="lazy" decoding="async"></span>
              <span class="mf-showcase-collection-copy"><strong><?= e((string) $category['name']) ?></strong><small><?= (int) ($category['product_count'] ?? 0) ?> products</small></span>
              <span class="mf-showcase-collection-arrow" aria-hidden="true">↗</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="mf-showcase-empty">Your product collections will appear here once published.</div>
      <?php endif; ?>
    </div>
  </section>

  <section class="mf-showcase-section mf-showcase-featured" aria-labelledby="mf-featured-title">
    <div class="mf-showcase-container">
      <div class="mf-showcase-section-head">
        <div><span class="mf-showcase-overline">A FEW GOOD THINGS TO GET YOU STARTED</span><h2 id="mf-featured-title">Pantry favourites</h2><p>Explore popular picks from the MohanaFresh catalogue.</p></div>
        <div class="mf-showcase-shelf-actions">
          <a class="mf-showcase-all-link" href="<?= e(site_url('products/')) ?>">Shop the range <span aria-hidden="true">↗</span></a>
          <button type="button" data-rail-prev="featured" aria-label="Scroll featured products left">‹</button>
          <button type="button" data-rail-next="featured" aria-label="Scroll featured products right">›</button>
        </div>
      </div>
      <?php if ($products): ?>
        <div class="mf-showcase-product-window" data-product-rail="featured">
          <div class="mf-product-rail mf-showcase-product-rail">
            <?php foreach (array_slice($products, 0, 8) as $product) { render_product_card($product); } ?>
          </div>
        </div>
      <?php else: ?>
        <div class="mf-showcase-empty"><strong>The collection is taking shape.</strong><span>Published products will show up here automatically.</span></div>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($comboCategory && $comboProducts): $comboFeature = $comboProducts[0]; ?>
    <section class="mf-showcase-combo-feature">
      <div class="mf-showcase-container mf-showcase-combo-grid">
        <div class="mf-showcase-combo-art">
          <span class="mf-showcase-combo-orbit" aria-hidden="true"></span>
          <img src="<?= e(public_product_image($comboFeature)) ?>" alt="<?= e((string) $comboFeature['name']) ?>" loading="lazy">
          <span class="mf-showcase-combo-tag">THE PANTRY<br>PAIRING EDIT</span>
        </div>
        <div class="mf-showcase-combo-copy">
          <span class="mf-showcase-overline">A LITTLE MORE TOGETHER</span>
          <h2>Good things go well together.</h2>
          <p>Explore MohanaFresh combo packs and discover convenient combinations for your everyday kitchen.</p>
          <div class="mf-showcase-combo-pick"><span><small>IN THE SPOTLIGHT</small><strong><?= e((string) $comboFeature['name']) ?></strong><b><?= e(display_price($comboFeature)) ?></b></span><a href="<?= e(site_url('products/' . rawurlencode((string) $comboFeature['slug']))) ?>" aria-label="Explore <?= e((string) $comboFeature['name']) ?>">↗</a></div>
          <a class="mf-showcase-primary mf-showcase-primary-light" href="<?= e(site_url('products/?category=' . rawurlencode((string) $comboCategory['slug']))) ?>">Explore combo packs <span aria-hidden="true">↗</span></a>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php foreach ($categoryShelves as $shelfIndex => $shelf):
    $category = $shelf['category'];
    $shelfKey = 'collection-' . (int) $category['id'];
  ?>
    <section class="mf-showcase-section mf-showcase-category-shelf" aria-labelledby="<?= e($shelfKey) ?>-title">
      <div class="mf-showcase-container">
        <div class="mf-showcase-section-head">
          <div><span class="mf-showcase-overline">EXPLORE THE PANTRY</span><h2 id="<?= e($shelfKey) ?>-title"><?= e((string) $category['name']) ?></h2><p><?= e((string) ($category['description'] ?: 'Everyday picks from this collection.')) ?></p></div>
          <div class="mf-showcase-shelf-actions">
            <a class="mf-showcase-all-link" href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>">See collection <span aria-hidden="true">↗</span></a>
            <button type="button" data-rail-prev="<?= e($shelfKey) ?>" aria-label="Scroll <?= e((string) $category['name']) ?> left">‹</button>
            <button type="button" data-rail-next="<?= e($shelfKey) ?>" aria-label="Scroll <?= e((string) $category['name']) ?> right">›</button>
          </div>
        </div>
        <div class="mf-showcase-product-window" data-product-rail="<?= e($shelfKey) ?>">
          <div class="mf-product-rail mf-showcase-product-rail">
            <?php foreach ($shelf['products'] as $product) { render_product_card($product); } ?>
          </div>
        </div>
      </div>
    </section>
  <?php endforeach; ?>

  <section class="mf-showcase-values">
    <div class="mf-showcase-container">
      <div class="mf-showcase-section-head">
        <div><span class="mf-showcase-overline">A BETTER WAY TO FILL THE PANTRY</span><h2>Everything you need, made easy to find.</h2></div>
      </div>
      <div class="mf-showcase-value-grid">
        <article><span class="mf-showcase-value-icon">⌕</span><div><strong>Easy to explore</strong><p>Browse by collection and find what fits your kitchen.</p></div></article>
        <article><span class="mf-showcase-value-icon">▤</span><div><strong>Clear product details</strong><p>See pack sizes, pricing and availability before you choose.</p></div></article>
        <article><span class="mf-showcase-value-icon">♡</span><div><strong>Keep your favourites</strong><p>Save products to come back to whenever you need them.</p></div></article>
      </div>
    </div>
  </section>

  <section class="mf-showcase-story">
    <div class="mf-showcase-container mf-showcase-story-grid">
      <div class="mf-showcase-story-art">
        <?php if ($heroProducts): ?>
          <img src="<?= e(public_product_image($heroProducts[0])) ?>" alt="<?= e((string) $heroProducts[0]['name']) ?>" loading="lazy">
        <?php endif; ?>
        <span aria-hidden="true">M</span>
      </div>
      <div class="mf-showcase-story-copy">
        <span class="mf-showcase-overline">A WARM HELLO FROM MOHANAFRESH</span>
        <h2>For the everyday meals, and all the moments around them.</h2>
        <p>Our pantry brings together edible oils, spices, staples and combo packs in one place — so it feels a little easier to find what your kitchen needs.</p>
        <a class="mf-showcase-text-link" href="<?= e(site_url('about-us')) ?>">Get to know MohanaFresh <span aria-hidden="true">↗</span></a>
      </div>
    </div>
  </section>

  <section class="mf-home-journal">
    <div class="mf-showcase-container">
      <div class="mf-home-journal-head">
        <div><span class="mf-showcase-overline">NOTES FROM OUR KITCHEN</span><h2>From the MohanaFresh Journal</h2><p>Ingredient guides, pantry tips and simple ideas for the everyday table.</p></div>
        <a class="mf-home-journal-link" href="<?= e(site_url('blogs/')) ?>">Explore all stories ↗</a>
      </div>
      <div class="mf-home-journal-grid">
        <?php foreach ($journalPosts as $post): ?>
          <a class="mf-home-journal-card" href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']))) ?>">
            <small><?= e((string) $post['category']) ?> · <?= e((string) $post['read_time']) ?></small>
            <strong><?= e((string) $post['title']) ?></strong>
            <p><?= e((string) $post['excerpt']) ?></p>
            <span>Read article ↗</span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="mf-showcase-newsletter">
    <div class="mf-showcase-container mf-showcase-newsletter-grid">
      <div><span class="mf-showcase-overline">NOTES FROM OUR PANTRY</span><h2>A little MohanaFresh in your inbox.</h2><p>Register your interest to hear about new products and updates.</p></div>
      <div>
        <form class="mf-showcase-newsletter-form" action="<?= e(site_url('newsletter.php')) ?>" method="post">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
          <label class="sr-only" for="mf-showcase-newsletter-email">Your email address</label>
          <input id="mf-showcase-newsletter-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required>
          <button type="submit">Keep me posted <span aria-hidden="true">↗</span></button>
        </form>
        <p class="mf-showcase-newsletter-note">We’ll only use this address for updates you request.</p>
        <?php if (is_array($newsletterFlash) && !empty($newsletterFlash['success'])): ?><p class="form-message success" role="status"><?= e($newsletterFlash['success']) ?></p><?php endif; ?>
      </div>
    </div>
  </section>
</div>

<?php public_footer(); ?>
