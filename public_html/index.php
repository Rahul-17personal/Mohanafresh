<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/storefront.php';
require_once dirname(__DIR__) . '/app/storefront_view.php';

$categories = public_categories(10);
$products = public_product_card_data(8, false);
$heroProducts = array_slice($products, 0, 4);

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

$heroTitle = site_setting('hero_heading', 'The good stuff your kitchen runs on.');
$heroCopy = site_setting('hero_subheading', 'Oils, spices, staples and kitchen favourites — picked for the everyday magic that happens at home.');
$newsletterFlash = $_SESSION['public_flash'] ?? null;
unset($_SESSION['public_flash']);

public_header('MohanaFresh | Everyday pantry essentials', $heroCopy, site_url('/'));
?>

<section class="mf-home-hero">
  <div class="mf-home-hero-inner">
    <div class="mf-home-hero-copy">
      <div class="mf-home-kicker"><span></span> THE EVERYDAY PANTRY, REIMAGINED</div>
      <h1><?= e($heroTitle) ?></h1>
      <p><?= e($heroCopy) ?></p>
      <div class="mf-home-hero-actions">
        <a class="mf-home-primary" href="<?= e(site_url('products/')) ?>">Explore the collection <span aria-hidden="true">↗</span></a>
        <?php if ($comboCategory): ?><a class="mf-home-secondary" href="<?= e(site_url('products/?category=' . rawurlencode((string) $comboCategory['slug']))) ?>">Discover combo packs</a><?php endif; ?>
      </div>
      <div class="mf-home-hero-foot">
        <span><b>01</b> Everyday essentials</span>
        <i></i>
        <span><b>02</b> Pantry favourites</span>
      </div>
    </div>

    <div class="mf-home-hero-visual" aria-label="A selection of MohanaFresh products">
      <div class="mf-home-visual-orbit mf-orbit-one"></div>
      <div class="mf-home-visual-orbit mf-orbit-two"></div>
      <div class="mf-home-visual-stamp"><span>MOHANA</span><strong>FRESH</strong><small>GOOD FOOD STARTS HERE</small></div>
      <?php if (!empty($heroProducts[0])): $heroProduct = $heroProducts[0]; ?>
        <a class="mf-hero-product mf-hero-product-main" href="<?= e(site_url('products/' . rawurlencode((string) $heroProduct['slug']))) ?>">
          <span class="mf-hero-product-image"><img src="<?= e(public_product_image($heroProduct)) ?>" alt="<?= e((string) $heroProduct['name']) ?>" fetchpriority="high"></span>
          <span class="mf-hero-product-meta"><small><?= e((string) ($heroProduct['category_name'] ?: 'PANTRY FAVOURITE')) ?></small><strong><?= e((string) $heroProduct['name']) ?></strong><b><?= e(display_price($heroProduct)) ?></b></span>
        </a>
      <?php endif; ?>
      <?php if (!empty($heroProducts[1])): $heroProduct = $heroProducts[1]; ?>
        <a class="mf-hero-product mf-hero-product-float mf-hero-product-two" href="<?= e(site_url('products/' . rawurlencode((string) $heroProduct['slug']))) ?>">
          <img src="<?= e(public_product_image($heroProduct)) ?>" alt="<?= e((string) $heroProduct['name']) ?>" loading="lazy">
          <span><strong><?= e((string) $heroProduct['name']) ?></strong><small><?= e(display_price($heroProduct)) ?></small></span>
        </a>
      <?php endif; ?>
      <?php if (!empty($heroProducts[2])): $heroProduct = $heroProducts[2]; ?>
        <a class="mf-hero-product mf-hero-product-float mf-hero-product-three" href="<?= e(site_url('products/' . rawurlencode((string) $heroProduct['slug']))) ?>">
          <img src="<?= e(public_product_image($heroProduct)) ?>" alt="<?= e((string) $heroProduct['name']) ?>" loading="lazy">
          <span><strong><?= e((string) $heroProduct['name']) ?></strong><small><?= e(display_price($heroProduct)) ?></small></span>
        </a>
      <?php endif; ?>
      <div class="mf-hero-roundel"><span>YOUR</span><strong>PANTRY</strong><span>YOUR WAY</span></div>
    </div>
  </div>
  <div class="mf-home-hero-bottom"><span>CURATED FOR EVERYDAY COOKING</span><span>SCROLL TO EXPLORE <b>↓</b></span></div>
</section>

<div class="mf-home-ribbon" aria-label="MohanaFresh product collections">
  <div class="mf-home-ribbon-track">
    <span>OILS & EVERYDAY ESSENTIALS</span><i>✳</i><span>SPICES WITH CHARACTER</span><i>✳</i><span>PANTRY FAVOURITES</span><i>✳</i><span>CURATED COMBO PACKS</span><i>✳</i>
    <span>OILS & EVERYDAY ESSENTIALS</span><i>✳</i><span>SPICES WITH CHARACTER</span><i>✳</i><span>PANTRY FAVOURITES</span><i>✳</i><span>CURATED COMBO PACKS</span><i>✳</i>
  </div>
</div>

<section class="mf-home-category-section mf-home-container" aria-labelledby="mf-home-category-title">
  <div class="mf-home-section-head">
    <div><span class="mf-home-overline">A LITTLE SOMETHING FOR EVERY DISH</span><h2 id="mf-home-category-title">Shop by category</h2><p>Start with what you need. Find the rest along the way.</p></div>
    <a class="mf-home-text-link" href="<?= e(site_url('products/')) ?>">View all products <span>↗</span></a>
  </div>
  <?php if ($categories): ?>
    <div class="mf-home-category-grid">
      <?php foreach ($categories as $index => $category):
        $categoryImage = trim((string) ($category['category_image_path'] ?? $category['image_path'] ?? ''));
        if ($categoryImage === '') {
            $categoryImage = $index % 2 === 0 ? '/assets/images/placeholders/oils-category.svg' : '/assets/images/placeholders/spices-category.svg';
        }
        $categoryImageUrl = str_starts_with($categoryImage, 'http') ? $categoryImage : site_url(ltrim($categoryImage, '/'));
      ?>
        <a class="mf-home-category-card" href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>">
          <span class="mf-home-category-art"><img src="<?= e($categoryImageUrl) ?>" alt="" loading="lazy" decoding="async"></span>
          <span class="mf-home-category-name"><?= e((string) $category['name']) ?></span>
          <span class="mf-home-category-count"><?= (int) ($category['product_count'] ?? 0) ?> products <b aria-hidden="true">↗</b></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="mf-home-empty">Your product categories will appear here once they are published.</div>
  <?php endif; ?>
</section>

<section class="mf-home-budget-band">
  <div class="mf-home-container">
    <div class="mf-home-section-head mf-budget-head">
      <div><span class="mf-home-overline">A SMARTER WAY TO SHOP</span><h2>Shop by your budget</h2><p>Choose a range and discover products that fit.</p></div>
      <a class="mf-home-text-link" href="<?= e(site_url('products/')) ?>">Browse the catalogue <span>↗</span></a>
    </div>
    <div class="mf-home-budget-grid">
      <a class="mf-home-budget-card mf-budget-a" href="<?= e(site_url('products/?max=100')) ?>"><small>SMALL EVERYDAY PICKS</small><strong>Under ₹100</strong><span>Explore little essentials <b>↗</b></span></a>
      <a class="mf-home-budget-card mf-budget-b" href="<?= e(site_url('products/?min=100&max=250')) ?>"><small>PANTRY FAVOURITES</small><strong>₹100 – ₹250</strong><span>Find your daily picks <b>↗</b></span></a>
      <a class="mf-home-budget-card mf-budget-c" href="<?= e(site_url('products/?min=250&max=500')) ?>"><small>STOCK-UP SELECTION</small><strong>₹250 – ₹500</strong><span>Explore more options <b>↗</b></span></a>
      <a class="mf-home-budget-card mf-budget-d" href="<?= e(site_url('products/?min=500')) ?>"><small>VALUE-SIZE PICKS</small><strong>₹500+</strong><span>Shop the range <b>↗</b></span></a>
    </div>
  </div>
</section>

<section class="mf-home-products mf-home-container" aria-labelledby="mf-home-products-title">
  <div class="mf-home-section-head">
    <div><span class="mf-home-overline">EXPLORE THE MOHANAFRESH RANGE</span><h2 id="mf-home-products-title">Pantry favourites</h2><p>Discover products for everyday meals and special recipes.</p></div>
    <a class="mf-home-text-link" href="<?= e(site_url('products/')) ?>">Shop all products <span>↗</span></a>
  </div>
  <?php if ($products): ?>
    <div class="mf-home-product-grid">
      <?php foreach (array_slice($products, 0, 8) as $product) { render_product_card($product); } ?>
    </div>
  <?php else: ?>
    <div class="mf-home-empty"><strong>The collection is being prepared.</strong><span>Published products will appear here automatically.</span><a href="<?= e(site_url('contact-us')) ?>">Contact MohanaFresh ↗</a></div>
  <?php endif; ?>
</section>

<?php if ($comboProducts): ?>
<section class="mf-home-combo">
  <div class="mf-home-container mf-home-combo-inner">
    <div class="mf-home-combo-copy"><span class="mf-home-overline">A LITTLE MORE TOGETHER</span><h2>Make everyday cooking easier with combo packs.</h2><p>Explore curated combinations from the MohanaFresh catalogue.</p><a class="mf-home-primary" href="<?= e(site_url('products/?category=' . rawurlencode((string) $comboCategory['slug']))) ?>">Explore combo packs <span>↗</span></a></div>
    <div class="mf-home-combo-products">
      <?php foreach (array_slice($comboProducts, 0, 3) as $product): ?>
        <a class="mf-home-combo-product" href="<?= e(site_url('products/' . rawurlencode((string) $product['slug']))) ?>">
          <img src="<?= e(public_product_image($product)) ?>" alt="<?= e((string) $product['name']) ?>" loading="lazy">
          <span><strong><?= e((string) $product['name']) ?></strong><small><?= e(display_price($product)) ?></small></span>
          <b aria-hidden="true">↗</b>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="mf-home-value mf-home-container" aria-label="Shopping made easier">
  <div class="mf-home-value-item"><span>⌕</span><div><strong>Find it faster</strong><small>Search and browse by category.</small></div></div>
  <div class="mf-home-value-item"><span>▧</span><div><strong>Choose your pack</strong><small>Check available sizes on each product.</small></div></div>
  <div class="mf-home-value-item"><span>♡</span><div><strong>Save for later</strong><small>Keep your favourite products close.</small></div></div>
</section>

<section class="mf-home-story mf-home-container">
  <div class="mf-home-story-mark" aria-hidden="true"><span>M</span><i></i><b></b></div>
  <div class="mf-home-story-copy"><span class="mf-home-overline">WELCOME TO MOHANAFRESH</span><h2>Your kitchen has a story. Let’s stock it well.</h2><p>Explore oils, spices, staples and thoughtfully put-together combinations for your everyday pantry.</p><a class="mf-home-text-link" href="<?= e(site_url('about-us')) ?>">Get to know us <span>↗</span></a></div>
</section>

<section class="mf-home-newsletter mf-home-container">
  <div><span class="mf-home-overline">NOTES FROM OUR PANTRY</span><h2>A little MohanaFresh in your inbox.</h2><p>Register your interest to hear about new products and updates.</p></div>
  <div>
    <form class="mf-home-newsletter-form" action="<?= e(site_url('newsletter.php')) ?>" method="post">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label class="sr-only" for="mf-home-newsletter-email">Your email address</label>
      <input id="mf-home-newsletter-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required>
      <button type="submit">Keep me posted <span>↗</span></button>
    </form>
    <?php if (is_array($newsletterFlash) && !empty($newsletterFlash['success'])): ?><p class="form-message success" role="status"><?= e($newsletterFlash['success']) ?></p><?php endif; ?>
  </div>
</section>

<?php public_footer(); ?>
