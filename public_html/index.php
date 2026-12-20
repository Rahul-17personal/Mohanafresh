<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/storefront.php';
require_once dirname(__DIR__) . '/app/storefront_view.php';

$categories = public_categories(6);
$featured = public_product_card_data(8, true);
$products = $featured ?: public_product_card_data(8, false);
$heroHeading = site_setting('hero_heading', 'Bring a little more goodness to your everyday.');
$heroText = site_setting('hero_subheading', 'Explore pantry favourites and everyday essentials from the MohanaFresh catalogue. Find the details you need to choose what works for your home.');
$ctaLabel = site_setting('hero_cta_label', 'Explore the collection');
$heroImage = site_setting('hero_image', '/assets/images/placeholders/mustard-oil.svg');
$heroImageUrl = str_starts_with($heroImage, 'http') ? $heroImage : site_url(ltrim($heroImage, '/'));
$heroProduct = $products[0] ?? null;
$heroProductImage = $heroProduct ? public_product_image($heroProduct) : $heroImageUrl;
$heroProductUrl = $heroProduct ? site_url('products/' . rawurlencode((string) $heroProduct['slug'])) : site_url('products/');
$storyImage = !empty($categories[0]['image_path']) ? (string) $categories[0]['image_path'] : '/assets/images/placeholders/yellow-mustard-oil.svg';
$newsletterFlash = $_SESSION['public_flash'] ?? null;
unset($_SESSION['public_flash']);

public_header('MohanaFresh | Thoughtful pantry favourites', $heroText, site_url('/'), $heroProductImage);
?>

<div class="mf-scroll-progress" data-scroll-progress aria-hidden="true"><span></span></div>
<section class="mf-hero" aria-labelledby="mf-hero-title">
  <div class="mf-hero-glow mf-hero-glow-one" aria-hidden="true"></div>
  <div class="mf-hero-glow mf-hero-glow-two" aria-hidden="true"></div>
  <div class="container mf-hero-grid">
    <div class="mf-hero-copy" data-reveal>
      <div class="mf-kicker"><span></span> THE MOHANAFRESH PANTRY <span class="mf-kicker-dot">✦</span></div>
      <h1 id="mf-hero-title"><?= e($heroHeading) ?></h1>
      <p><?= e($heroText) ?></p>
      <div class="mf-hero-actions">
        <a class="mf-button mf-button-gold" href="<?= e(site_url('products/')) ?>"><?= e($ctaLabel) ?> <span aria-hidden="true">↗</span></a>
        <a class="mf-text-link" href="<?= e(site_url('about-us')) ?>">The MohanaFresh story <span aria-hidden="true">⟶</span></a>
      </div>
      <div class="mf-hero-tags"><span>Pantry essentials</span><i></i><span>Oils & spices</span><i></i><span>Everyday favourites</span></div>
    </div>
    <div class="mf-hero-stage" data-reveal>
      <div class="mf-stage-ring mf-stage-ring-one" aria-hidden="true"></div>
      <div class="mf-stage-ring mf-stage-ring-two" aria-hidden="true"></div>
      <div class="mf-stage-surface">
        <div class="mf-stage-topline"><span>THE EVERYDAY EDIT</span><span>MF / 01</span></div>
        <a class="mf-stage-product" href="<?= e($heroProductUrl) ?>" aria-label="Explore <?= e($heroProduct['name'] ?? 'the MohanaFresh collection') ?>">
          <img src="<?= e($heroProductImage) ?>" alt="<?= e($heroProduct['name'] ?? 'MohanaFresh pantry collection') ?>" fetchpriority="high">
        </a>
        <div class="mf-stage-orbit-label"><span class="mf-sparkle">✳</span><span>Made for<br><strong>your everyday.</strong></span></div>
        <div class="mf-stage-bottomline"><span>MOHANAFRESH</span><span>DISCOVER SOMETHING GOOD ↗</span></div>
      </div>
      <?php if ($heroProduct): ?>
      <a class="mf-hero-product-chip" href="<?= e($heroProductUrl) ?>">
        <span class="mf-chip-label">A PLACE TO START</span>
        <strong><?= e($heroProduct['name']) ?></strong>
        <span><?= e(display_price($heroProduct)) ?> <b aria-hidden="true">↗</b></span>
      </a>
      <?php else: ?>
      <div class="mf-hero-product-chip"><span class="mf-chip-label">A PLACE TO START</span><strong>Explore the pantry</strong><span>Discover the range <b aria-hidden="true">↗</b></span></div>
      <?php endif; ?>
    </div>
  </div>
  <a class="mf-scroll-cue" href="#mf-shop" aria-label="Scroll to shop"><span></span> SCROLL TO DISCOVER</a>
</section>

<section class="mf-marquee" aria-label="Explore MohanaFresh"><div class="mf-marquee-track"><span>GOODNESS FOR EVERYDAY</span><b>✳</b><span>OILS</span><b>✳</b><span>SPICES</span><b>✳</b><span>PANTRY FAVOURITES</span><b>✳</b><span>GOODNESS FOR EVERYDAY</span><b>✳</b><span>OILS</span><b>✳</b><span>SPICES</span><b>✳</b><span>PANTRY FAVOURITES</span><b>✳</b></div></section>

<section class="mf-benefits" aria-label="Shopping highlights">
  <div class="container mf-benefit-grid">
    <div><span class="mf-benefit-icon">⌕</span><span><strong>Discover with ease</strong><small>Explore the range by category</small></span></div>
    <div><span class="mf-benefit-icon">▤</span><span><strong>Details that help</strong><small>Review pack sizes and availability</small></span></div>
    <div><span class="mf-benefit-icon">♡</span><span><strong>A team to help</strong><small>Reach out with product questions</small></span></div>
  </div>
</section>

<section class="section mf-section mf-categories" id="mf-shop">
  <div class="container">
    <div class="mf-section-heading" data-reveal>
      <div><div class="mf-section-kicker">A GOOD PLACE TO BEGIN</div><h2>Shop the way<br><em>you cook.</em></h2><p>From everyday staples to pantry favourites, explore the categories that make up our range.</p></div>
      <a class="mf-underlined-link" href="<?= e(site_url('products/')) ?>">Explore all products <span>↗</span></a>
    </div>
    <div class="mf-category-grid">
      <?php if ($categories): foreach ($categories as $index => $category):
        $catImage = trim((string) ($category['image_path'] ?? ''));
        if ($catImage === '') { $catImage = $index % 2 === 0 ? '/assets/images/placeholders/oils-category.svg' : '/assets/images/placeholders/spices-category.svg'; }
      ?>
        <a class="mf-category-card mf-category-card-<?= (int) $index + 1 ?>" href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>" data-reveal>
          <span class="mf-category-number">0<?= (int) $index + 1 ?></span>
          <span class="mf-category-image"><img src="<?= e($catImage) ?>" alt="" loading="lazy" decoding="async"></span>
          <span class="mf-category-copy"><strong><?= e($category['name']) ?></strong><small><?= e($category['description'] ?: 'Explore the collection') ?></small><b>Explore category <i>↗</i></b></span>
          <span class="mf-category-wash" aria-hidden="true"></span>
        </a>
      <?php endforeach; else: ?>
        <div class="empty-products"><div class="empty-mark">✦</div><h3>Collections are coming together</h3><p>Product categories will appear here as they are added to the catalogue.</p></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="mf-products-section" id="mf-favourites">
  <div class="container mf-products-container">
    <div class="mf-section-heading mf-products-heading" data-reveal>
      <div><div class="mf-section-kicker">PICKED FROM OUR CATALOGUE</div><h2>Little things.<br><em>Big favourites.</em></h2><p>Take a closer look at products currently available in the MohanaFresh catalogue.</p></div>
      <div class="mf-rail-controls"><a class="mf-underlined-link" href="<?= e(site_url('products/')) ?>">Shop all products <span>↗</span></a><button type="button" data-rail-prev="home-products" aria-label="Scroll products left">←</button><button type="button" data-rail-next="home-products" aria-label="Scroll products right">→</button></div>
    </div>
    <div class="mf-product-viewport" data-product-rail="home-products">
      <div class="product-grid home-product-grid mf-product-rail">
        <?php if ($products): foreach ($products as $product) { render_product_card($product); } else: ?>
          <div class="empty-products"><div class="empty-mark">✦</div><h3>Our product range is taking shape</h3><p>Products will appear here once they are approved and published in the catalogue.</p><a class="button-primary" href="<?= e(site_url('contact-us')) ?>">Contact MohanaFresh <span>→</span></a></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="mf-products-foot"><span>CURATED FROM THE MOHANAFRESH CATALOGUE</span><a href="<?= e(site_url('products/')) ?>">Find your next favourite <b>↗</b></a></div>
  </div>
</section>

<section class="mf-editorial-section">
  <div class="container mf-editorial-grid">
    <div class="mf-editorial-image" data-reveal>
      <img src="<?= e(str_starts_with($storyImage, 'http') ? $storyImage : site_url(ltrim($storyImage, '/'))) ?>" alt="A selection from the MohanaFresh catalogue" loading="lazy" decoding="async">
      <span class="mf-editorial-sticker"><b>MF</b><small>THE PANTRY<br>COLLECTION</small></span>
    </div>
    <div class="mf-editorial-copy" data-reveal><div class="mf-section-kicker">A LITTLE ABOUT MOHANAFRESH</div><h2>Make room for<br><em>good everyday.</em></h2><p>Discover the range, learn about each product and find the details that matter to your home. MohanaFresh brings its catalogue together in one simple place, with helpful information and a team ready to answer your questions.</p><a class="mf-button mf-button-dark" href="<?= e(site_url('about-us')) ?>">Get to know us <span>↗</span></a><div class="mf-editorial-note"><span>01</span><span>Thoughtfully arranged.<br>Easy to explore.</span></div></div>
  </div>
</section>

<section class="mf-how-section">
  <div class="container">
    <div class="mf-how-heading" data-reveal><div class="mf-section-kicker">A SIMPLE WAY TO SHOP</div><h2>From browsing to<br><em>bringing it home.</em></h2></div>
    <div class="mf-how-grid">
      <article data-reveal><span>01</span><div class="mf-how-icon">⌕</div><h3>Find your favourites</h3><p>Explore categories and search the catalogue for what you need.</p></article>
      <article data-reveal><span>02</span><div class="mf-how-icon">▧</div><h3>Get the details</h3><p>Review product information, pack sizes, prices and availability.</p></article>
      <article data-reveal><span>03</span><div class="mf-how-icon">♡</div><h3>Keep what you love</h3><p>Save products to your favourites and return to them when you like.</p></article>
    </div>
  </div>
</section>

<section class="mf-newsletter-section">
  <div class="container">
    <div class="mf-newsletter-panel" data-reveal>
      <div class="mf-newsletter-ornament" aria-hidden="true">✳</div>
      <div class="mf-newsletter-copy"><div class="mf-section-kicker">A NOTE FROM MOHANAFRESH</div><h2>A little goodness<br>in your inbox.</h2><p>Register your interest to hear about MohanaFresh updates.</p></div>
      <div class="mf-newsletter-form-wrap">
        <form class="mf-newsletter-form" action="<?= e(site_url('newsletter.php')) ?>" method="post">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">
          <label class="sr-only" for="mf-newsletter-email">Your email address</label><input id="mf-newsletter-email" type="email" name="email" placeholder="Your email address" autocomplete="email" required>
          <button type="submit">Keep me updated <span aria-hidden="true">↗</span></button>
        </form>
        <p class="mf-newsletter-note">We’ll only use this address for updates you request.</p>
        <?php if (is_array($newsletterFlash) && !empty($newsletterFlash['success'])): ?><p class="form-message success" role="status"><?= e($newsletterFlash['success']) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php public_footer(); ?>
