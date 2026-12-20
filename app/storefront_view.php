<?php
declare(strict_types=1);

require_once __DIR__ . '/customer_auth.php';
require_once __DIR__ . '/cart.php';

function public_header(string $title, string $description = '', string $canonical = '', string $ogImage = '', bool $noIndex = false): void
{
    $brand = site_setting('brand_name', 'MohanaFresh');
    $tagline = site_setting('brand_tagline', 'pure, natural, preservative-free products');
    $title = trim($title) !== '' ? $title : $brand;
    $description = trim($description) !== '' ? $description : $tagline;
    $canonical = $canonical !== '' ? $canonical : site_url(ltrim((string) ($_SERVER['REQUEST_URI'] ?? '/'), '/'));
    $announcement = site_setting('announcement_bar_text', '');
    $announcementActive = site_setting('announcement_bar_active', '0') === '1';
    $headerCategories = public_categories(5);
    $searchSuggestions = public_product_card_data(16, false);
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1d3528">
  <?php if ($noIndex): ?><meta name="robots" content="noindex, nofollow"><?php else: ?><meta name="robots" content="index, follow, max-image-preview:large"><?php endif; ?>
  <meta name="description" content="<?= e(mb_substr_safe($description, 0, 320)) ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:type" content="website"><meta property="og:site_name" content="<?= e($brand) ?>"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e(mb_substr_safe($description, 0, 320)) ?>"><meta property="og:url" content="<?= e($canonical) ?>">
  <?php if ($ogImage !== ''): ?><meta property="og:image" content="<?= e(str_starts_with($ogImage, 'http') ? $ogImage : site_url(ltrim($ogImage, '/'))) ?>"><?php endif; ?>
  <title><?= e($title) ?> | <?= e($brand) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;1,500;1,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(site_asset('css/site.css?v=2')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/home-refresh.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/home-experience.css?v=2')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/account.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/quick-commerce.css?v=2')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-polish.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-premium.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-impact.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-kinetic.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-refined.css?v=4')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/storefront-showcase.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/legal-content.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/blogs.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(site_asset('css/brand-logo.css?v=5')) ?>">
  <script src="<?= e(site_asset('js/site.js?v=1')) ?>" defer></script>
  <script src="<?= e(site_asset('js/home-interactions.js?v=6')) ?>" defer></script>
</head>
<body>
<a class="mf-skip-link" href="#main-content">Skip to main content</a>
<div class="mf-scroll-progress" data-scroll-progress aria-hidden="true"><span></span></div>
<?php if ($announcementActive && $announcement !== ''): ?><div class="announcement-bar"><?= e($announcement) ?></div><?php endif; ?>
<header class="site-header mf-site-header qc-site-header" data-mf-header>
  <div class="container qc-header-main">
    <a class="brand qc-brand mf-brand-lockup" href="<?= e(site_url('/')) ?>" aria-label="MohanaFresh home">
      <span class="mf-brand-emblem" aria-hidden="true"><img class="mf-brand-logo-image" src="<?= e(site_asset('images/brand/mohanafresh-logo.webp')) ?>" alt="" width="64" height="64"></span>
      <span class="mf-brand-copy"><strong><?= e($brand) ?></strong><small>Pantry essentials for everyday cooking</small></span>
    </a>
    <div class="qc-delivery-prompt">
      <span class="qc-delivery-icon" aria-hidden="true">⌖</span>
      <span><small>SHOPPING AT MOHANAFRESH</small><strong>Explore everyday essentials</strong></span>
    </div>
    <form class="header-search qc-header-search" action="<?= e(site_url('products/')) ?>" method="get" role="search" data-mf-live-search>
      <label class="sr-only" for="header-product-search">Search products</label>
      <span aria-hidden="true">⌕</span><input id="header-product-search" type="search" name="q" placeholder="Try haldi, mustard oil, combo packs…" autocomplete="off" data-mf-live-search-input aria-autocomplete="list" aria-controls="mf-live-search-results" aria-expanded="false">
      <button type="submit" aria-label="Search products">Search</button>
      <div class="mf-live-search-panel" id="mf-live-search-results" data-mf-live-search-panel role="listbox" aria-label="Product suggestions" hidden>
        <div class="mf-live-search-heading">POPULAR IN THE PANTRY</div>
        <?php foreach ($searchSuggestions as $suggestion): ?>
          <a class="mf-live-search-item" role="option" href="<?= e(site_url('products/' . rawurlencode((string) $suggestion['slug']))) ?>" data-mf-search-item data-search-text="<?= e(mb_strtolower((string) $suggestion['name'] . ' ' . (string) ($suggestion['category_name'] ?? ''))) ?>">
            <img src="<?= e(public_product_image($suggestion)) ?>" alt="" loading="lazy">
            <span><strong><?= e((string) $suggestion['name']) ?></strong><small><?= e((string) ($suggestion['category_name'] ?: 'MohanaFresh')) ?></small></span>
            <b><?= e(display_price($suggestion)) ?></b>
          </a>
        <?php endforeach; ?>
        <div class="mf-live-search-empty" data-mf-search-empty hidden>No matching product in these quick suggestions.</div>
        <a class="mf-live-search-all" data-mf-search-all href="<?= e(site_url('products/')) ?>">View all products ↗</a>
      </div>
    </form>
    <div class="qc-header-actions">
      <button class="mf-saved-trigger qc-saved-trigger" type="button" data-open-saved aria-label="Open saved products">♡ <span>Saved</span> <b data-saved-count>0</b></button>
      <a class="header-account-link qc-account-link" href="<?= e(customer_current() ? site_url('account/') : site_url('account/login.php')) ?>"><?= customer_current() ? 'My account' : 'Sign in' ?></a>
      <a class="header-cart-link qc-cart-link" href="<?= e(site_url('cart.php')) ?>"><span aria-hidden="true">▢</span> Bag <span class="nav-count"><?= cart_count() ?></span></a>
    </div>
  </div>
  <?php if ($headerCategories): ?>
  <nav class="category-nav qc-category-nav" aria-label="Shop categories">
    <div class="container category-nav-inner">
      <a class="category-nav-all" href="<?= e(site_url('products/')) ?>">All products</a>
      <?php foreach ($headerCategories as $headerCategory): ?>
        <a href="<?= e(site_url('products/?category=' . rawurlencode((string) $headerCategory['slug']))) ?>"><?= e($headerCategory['name']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(site_url('about-us')) ?>">Our story</a>
      <a href="<?= e(site_url('contact-us')) ?>">Contact</a>
      <a href="<?= e(site_url('blogs/')) ?>">Journal</a>
    </div>
  </nav>
  <?php endif; ?>
</header>
<main id="main-content" tabindex="-1">
    <?php
}

function public_footer(): void
{
    $brand = site_setting('brand_name', 'MohanaFresh');
    $tagline = site_setting('brand_tagline', 'pure, natural, preservative-free products');
    $email = site_setting('contact_email', '');
    $phone1 = site_setting('contact_phone_primary', '');
    $phone2 = site_setting('contact_phone_secondary', '');
    $whatsapp = preg_replace('/[^0-9]/', '', site_setting('whatsapp_number', '')) ?? '';
    $fssai = site_setting('fssai_license_number', '');
    $instagram = site_setting('social_instagram', '');
    $facebook = site_setting('social_facebook', '');
    $youtube = site_setting('social_youtube', '');
    $legalEntity = site_setting('legal_entity_name', '');
    $businessAddress = site_setting('registered_business_address', '');
    $grievanceName = site_setting('grievance_officer_name', '');
    $grievanceEmail = site_setting('grievance_officer_email', '');
    $grievancePhone = site_setting('grievance_officer_phone', '');
    ?>
</main>
<footer class="site-footer mf-footer">
  <div class="container footer-grid">
    <div class="footer-brand-col"><a class="footer-brand mf-footer-brand" href="<?= e(site_url('/')) ?>" aria-label="MohanaFresh home"><span class="mf-brand-emblem" aria-hidden="true"><img class="mf-brand-logo-image" src="<?= e(site_asset('images/brand/mohanafresh-logo.webp')) ?>" alt="" width="64" height="64"></span><span class="mf-brand-copy"><strong><?= e($brand) ?></strong><small><?= e($tagline) ?></small></span></a><div class="social-links"><?php if ($instagram !== ''): ?><a href="<?= e($instagram) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">ig</a><?php endif; ?><?php if ($facebook !== ''): ?><a href="<?= e($facebook) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">f</a><?php endif; ?><?php if ($youtube !== ''): ?><a href="<?= e($youtube) ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube">▶</a><?php endif; ?></div></div>
    <div><h4>Explore</h4><a href="<?= e(site_url('products/')) ?>">All products</a><a href="<?= e(site_url('blogs/')) ?>">Journal & recipes</a><a href="<?= e(site_url('about-us')) ?>">Our story</a><a href="<?= e(site_url('contact-us')) ?>">Contact us</a><a href="<?= e(site_url('faq')) ?>">FAQs</a><a href="<?= e(site_url('sitemap.php')) ?>">Sitemap</a></div>
    <div><h4>Information</h4><a href="<?= e(site_url('privacy-policy.php')) ?>">Privacy policy</a><a href="<?= e(site_url('cancellation-policy.php')) ?>">Cancellation policy</a><a href="<?= e(site_url('shipping-policy.php')) ?>">Shipping policy</a><a href="<?= e(site_url('refund-policy.php')) ?>">Refunds & returns</a><a href="<?= e(site_url('terms-of-service.php')) ?>">Terms of service</a></div>
    <div><h4>Get in touch</h4>
      <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
      <?php if ($phone1 !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone1) ?? '') ?>"><?= e($phone1) ?></a><?php endif; ?>
      <?php if ($phone2 !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone2) ?? '') ?>"><?= e($phone2) ?></a><?php endif; ?>
      <?php if ($legalEntity !== ''): ?><span class="footer-legal-detail"><?= e($legalEntity) ?></span><?php endif; ?>
      <?php if ($businessAddress !== ''): ?><span class="footer-legal-detail"><?= nl2br(e($businessAddress)) ?></span><?php endif; ?>
      <?php if ($grievanceName !== ''): ?><span class="footer-legal-detail">Grievance Officer: <?= e($grievanceName) ?></span><?php endif; ?>
      <?php if ($grievanceEmail !== ''): ?><a href="mailto:<?= e($grievanceEmail) ?>">Grievance: <?= e($grievanceEmail) ?></a><?php endif; ?>
      <?php if ($grievancePhone !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $grievancePhone) ?? '') ?>">Grievance: <?= e($grievancePhone) ?></a><?php endif; ?>
      <?php if ($email === '' && $phone1 === '' && $phone2 === '' && $legalEntity === '' && $grievanceEmail === '' && $grievancePhone === ''): ?><span class="footer-muted">Contact details will be added soon.</span><?php endif; ?>
      <?php if ($fssai !== ''): ?><span class="footer-license">FSSAI Lic. No. <?= e($fssai) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> <?= e($brand) ?>. All rights reserved.</span><span>Thoughtful essentials for everyday living.</span></div>
</footer>
<nav class="mf-mobile-dock" aria-label="Mobile shopping navigation">
  <a href="<?= e(site_url('/')) ?>"><span aria-hidden="true">⌂</span><small>Home</small></a>
  <a href="<?= e(site_url('products/')) ?>"><span aria-hidden="true">▦</span><small>Shop</small></a>
  <button type="button" data-open-saved aria-label="Open saved favourites"><span aria-hidden="true">♡</span><small>Saved</small><b data-saved-count>0</b></button>
  <a href="<?= e(site_url('account/')) ?>"><span aria-hidden="true">♙</span><small>Account</small></a>
  <a href="<?= e(site_url('cart.php')) ?>"><span aria-hidden="true">▢</span><small>Bag</small><b class="mf-dock-cart-count"><?= cart_count() ?></b></a>
</nav>
<dialog class="mf-dialog mf-quickview-dialog" data-quickview-dialog aria-labelledby="mf-quickview-title"><button class="mf-dialog-close" type="button" data-dialog-close aria-label="Close quick view">×</button><div class="mf-quickview-layout"><div class="mf-quickview-image"><img src="" alt="" data-quickview-image></div><div class="mf-quickview-copy"><span class="mf-section-kicker" data-quickview-category></span><h2 id="mf-quickview-title" data-quickview-title></h2><p data-quickview-description></p><div class="mf-quickview-price" data-quickview-price></div><span class="mf-quickview-stock" data-quickview-stock></span><a class="mf-button mf-button-dark" href="#" data-quickview-link>View product details <span>↗</span></a></div></div></dialog>
<dialog class="mf-dialog mf-saved-dialog" data-saved-dialog aria-labelledby="mf-saved-title"><div class="mf-saved-header"><div><span class="mf-section-kicker">YOUR PERSONAL SHORTLIST</span><h2 id="mf-saved-title">Saved favourites</h2></div><button class="mf-dialog-close" type="button" data-dialog-close aria-label="Close saved favourites">×</button></div><div class="mf-saved-list" data-saved-list></div><p class="mf-saved-empty" data-saved-empty>You haven’t saved any products yet. Tap the heart on a product to keep it here.</p></dialog>
<div class="mf-toast" role="status" aria-live="polite" data-mf-toast></div>
<button class="mf-back-top" type="button" data-back-top aria-label="Back to top">↑</button>
<?php if ($whatsapp !== ''): ?><a class="whatsapp-float" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat with MohanaFresh on WhatsApp">WA</a><?php endif; ?>
</body>
</html>
    <?php
}

function public_breadcrumbs(array $items): void
{
    ?>
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= e(site_url('/')) ?>">Home</a><?php foreach ($items as $item): ?><span aria-hidden="true">/</span><?php if (!empty($item['url'])): ?><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php else: ?><span aria-current="page"><?= e($item['label']) ?></span><?php endif; ?><?php endforeach; ?></nav>
    <?php
}
