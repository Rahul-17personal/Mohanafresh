<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/storefront.php';
require_once dirname(__DIR__) . '/app/storefront_view.php';

$categories = public_categories(10);
$featuredProducts = public_product_card_data(12, true);
$products = $featuredProducts ?: public_product_card_data(12, false);
$heroAsset = site_asset('images/campaign/mf-pantry-hero.svg');
$heroTitle = site_setting('hero_heading', 'Everyday pantry favourites, all in one place.');
$heroCopy = site_setting('hero_subheading', 'Explore oils, spices and everyday essentials from the MohanaFresh collection.');
$newsletterFlash = $_SESSION['public_flash'] ?? null;
unset($_SESSION['public_flash']);

public_header('MohanaFresh | Shop everyday pantry essentials', $heroCopy, site_url('/'), $heroAsset);
?>

<section class="qc-hero container" aria-labelledby="qc-hero-title">
  <div class="qc-hero-copy">
    <div class="qc-eyebrow"><span></span> THE MOHANAFRESH PANTRY</div>
    <h1 id="qc-hero-title"><?= e($heroTitle) ?></h1>
    <p><?= e($heroCopy) ?></p>
    <a class="qc-primary-button" href="<?= e(site_url('products/')) ?>">Shop all products <span aria-hidden="true">↗</span></a>
    <div class="qc-hero-notes"><span>Oils & everyday staples</span><i></i><span>Spices & pantry favourites</span></div>
  </div>
  <div class="qc-hero-art" aria-hidden="true"><img src="<?= e($heroAsset) ?>" alt="" fetchpriority="high"></div>
  <div class="qc-hero-index">MOHANAFRESH <b>·</b> 01 / PANTRY EDIT</div>
</section>

<section class="qc-promo container" aria-label="Explore MohanaFresh collections">
  <?php
  $promoPalettes = ['qc-promo-green', 'qc-promo-gold', 'qc-promo-coral'];
  $promoKickers = ['FROM THE PANTRY', 'COOK SOMETHING GOOD', 'MAKE IT EVERYDAY'];
  foreach (array_slice($categories, 0, 3) as $index => $category):
    $categoryImage = trim((string) ($category['image_path'] ?? ''));
    if ($categoryImage === '') {
      $categoryImage = $index === 1 ? '/assets/images/placeholders/spices-category.svg' : '/assets/images/placeholders/oils-category.svg';
    }
    $categoryImageUrl = str_starts_with($categoryImage, 'http') ? $categoryImage : site_url(ltrim($categoryImage, '/'));
    $categoryUrl = site_url('products/?category=' . rawurlencode((string) $category['slug']));
  ?>
    <a class="qc-promo-card <?= e($promoPalettes[$index]) ?>" href="<?= e($categoryUrl) ?>" data-reveal>
      <span class="qc-promo-kicker"><?= e($promoKickers[$index]) ?></span>
      <strong><?= e($category['name']) ?></strong>
      <span class="qc-promo-description"><?= e($category['description'] ?: 'Explore the collection') ?></span>
      <span class="qc-promo-action">Explore now <b>↗</b></span>
      <img src="<?= e($categoryImageUrl) ?>" alt="" loading="lazy" decoding="async">
      <span class="qc-promo-orbit" aria-hidden="true"></span>
    </a>
  <?php endforeach; ?>
  <?php if (count($categories) === 0): ?>
    <a class="qc-promo-card qc-promo-green" href="<?= e(site_url('products/')) ?>"><span class="qc-promo-kicker">MOHANAFRESH COLLECTION</span><strong>Explore the pantry</strong><span class="qc-promo-description">Browse everyday essentials and pantry favourites.</span><span class="qc-promo-action">Shop now <b>↗</b></span></a>
    <a class="qc-promo-card qc-promo-gold" href="<?= e(site_url('products/')) ?>"><span class="qc-promo-kicker">FIND YOUR FAVOURITES</span><strong>Made for everyday</strong><span class="qc-promo-description">Discover the MohanaFresh range.</span><span class="qc-promo-action">Browse range <b>↗</b></span></a>
    <a class="qc-promo-card qc-promo-coral" href="<?= e(site_url('contact-us')) ?>"><span class="qc-promo-kicker">NEED A HAND?</span><strong>We're here to help</strong><span class="qc-promo-description">Get in touch with the MohanaFresh team.</span><span class="qc-promo-action">Contact us <b>↗</b></span></a>
  <?php endif; ?>
</section>

<section class="qc-category-section container" id="qc-categories">
  <div class="qc-section-heading" data-reveal>
    <div><span class="qc-section-kicker">BROWSE THE RANGE</span><h2>Shop by category</h2></div>
    <a href="<?= e(site_url('products/')) ?>" class="qc-view-all">View all <span>↗</span></a>
  </div>
  <?php if ($categories): ?>
    <div class="qc-category-rail">
      <?php foreach ($categories as $index => $category):
        $categoryImage = trim((string) ($category['image_path'] ?? ''));
        if ($categoryImage === '') {
          $categoryImage = $index % 2 === 0 ? '/assets/images/placeholders/oils-category.svg' : '/assets/images/placeholders/spices-category.svg';
        }
        $categoryImageUrl = str_starts_with($categoryImage, 'http') ? $categoryImage : site_url(ltrim($categoryImage, '/'));
      ?>
        <a class="qc-category-item" href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>" data-reveal>
          <span class="qc-category-image"><img src="<?= e($categoryImageUrl) ?>" alt="" loading="lazy" decoding="async"></span>
          <strong><?= e($category['name']) ?></strong>
          <small><?= (int) ($category['product_count'] ?? 0) ?> products</small>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="qc-empty-state">Product categories will appear here once they are published in the catalogue.</div>
  <?php endif; ?>
</section>

<section class="qc-products-section">
  <div class="container">
    <div class="qc-section-heading" data-reveal>
      <div><span class="qc-section-kicker">SELECTED FOR YOUR PANTRY</span><h2>Popular right now</h2><p>Browse products currently listed in the MohanaFresh catalogue.</p></div>
      <div class="qc-shelf-controls"><a href="<?= e(site_url('products/')) ?>" class="qc-view-all">Shop all <span>↗</span></a><button type="button" data-rail-prev="qc-popular" aria-label="Scroll products left">‹</button><button type="button" data-rail-next="qc-popular" aria-label="Scroll products right">›</button></div>
    </div>
    <?php if ($products): ?>
      <div class="qc-product-window" data-product-rail="qc-popular">
        <div class="qc-product-rail mf-product-rail"><?php foreach ($products as $product) { render_product_card($product); } ?></div>
      </div>
    <?php else: ?>
      <div class="qc-empty-state"><strong>The product shelf is being stocked.</strong><span>Published products will appear here automatically.</span><a href="<?= e(site_url('contact-us')) ?>">Contact MohanaFresh ↗</a></div>
    <?php endif; ?>
  </div>
</section>

<section class="qc-service-strip container">
  <div><span class="qc-service-icon">⌕</span><span><strong>Easy to explore</strong><small>Find products by category or search</small></span></div>
  <div><span class="qc-service-icon">▣</span><span><strong>Helpful product details</strong><small>Check pack information and availability</small></span></div>
  <div><span class="qc-service-icon">♡</span><span><strong>Keep your favourites</strong><small>Save products to revisit later</small></span></div>
</section>

<section class="qc-bottom-banner container">
  <div><span class="qc-section-kicker">THE MOHANAFRESH STORY</span><h2>A thoughtful little place<br>for everyday essentials.</h2><p>Get to know the range and the people behind MohanaFresh.</p><a class="qc-primary-button qc-button-light" href="<?= e(site_url('about-us')) ?>">Our story <span>↗</span></a></div>
  <div class="qc-bottom-decoration" aria-hidden="true"><span>MF</span><i></i><b></b></div>
</section>

<section class="qc-newsletter container">
  <div><span class="qc-section-kicker">STAY IN THE LOOP</span><h2>Good things, in your inbox.</h2><p>Register your interest to hear about MohanaFresh updates.</p></div>
  <div>
    <form class="qc-newsletter-form" action="<?= e(site_url('newsletter.php')) ?>" method="post">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label class="sr-only" for="qc-newsletter-email">Your email address</label>
      <input id="qc-newsletter-email" type="email" name="email" placeholder="Enter your email address" autocomplete="email" required>
      <button type="submit">Sign me up <span>↗</span></button>
    </form>
    <?php if (is_array($newsletterFlash) && !empty($newsletterFlash['success'])): ?><p class="form-message success" role="status"><?= e($newsletterFlash['success']) ?></p><?php endif; ?>
  </div>
</section>

<?php public_footer(); ?>
