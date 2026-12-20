<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/storefront.php';
require_once dirname(__DIR__) . '/app/storefront_view.php';
require_once dirname(__DIR__) . '/app/blog_content.php';

$categories = public_categories(20);
$productResult = public_products(['page' => 1, 'sort' => 'name']);
$products = $productResult['items'];
for ($page = 2; $page <= (int) $productResult['pages']; $page++) {
    $next = public_products(['page' => $page, 'sort' => 'name']);
    $products = array_merge($products, $next['items']);
}
$blogPosts = mohanafresh_blog_posts();

public_header('Sitemap | MohanaFresh', 'Find MohanaFresh pages, product collections, products and journal articles.', site_url('sitemap.php'));
?>
<div class="mf-sitemap-page">
  <section class="mf-sitemap-hero"><div class="container"><span class="mf-legal-eyebrow">FIND YOUR WAY AROUND</span><h1>MohanaFresh Sitemap</h1><p>Explore our information pages, product collections, catalogue and journal.</p></div></section>
  <div class="container mf-sitemap-grid">
    <section class="mf-sitemap-group"><h2>Information</h2><ul>
      <li><a href="<?= e(site_url('about-us')) ?>">Our story</a></li>
      <li><a href="<?= e(site_url('contact-us')) ?>">Contact us</a></li>
      <li><a href="<?= e(site_url('faq')) ?>">FAQs</a></li>
      <li><a href="<?= e(site_url('privacy-policy.php')) ?>">Privacy Policy</a></li>
      <li><a href="<?= e(site_url('cancellation-policy.php')) ?>">Cancellation Policy</a></li>
      <li><a href="<?= e(site_url('shipping-policy.php')) ?>">Shipping Policy</a></li>
      <li><a href="<?= e(site_url('refund-policy.php')) ?>">Refund and Returns Policy</a></li>
      <li><a href="<?= e(site_url('terms-of-service.php')) ?>">Terms of Service</a></li>
      <li><a href="<?= e(site_url('blogs/')) ?>">MohanaFresh Journal</a></li>
    </ul></section>
    <section class="mf-sitemap-group"><h2>Collections</h2><ul>
      <li><a href="<?= e(site_url('products/')) ?>">All products</a></li>
      <?php foreach ($categories as $category): ?>
        <li><a href="<?= e(site_url('products/?category=' . rawurlencode((string) $category['slug']))) ?>"><?= e((string) $category['name']) ?></a> <small>(<?= (int) $category['product_count'] ?>)</small></li>
      <?php endforeach; ?>
    </ul></section>
    <section class="mf-sitemap-group mf-sitemap-products"><h2>Products <span><?= count($products) ?> listed</span></h2>
      <?php if ($products): ?><ul>
        <?php foreach ($products as $product): ?><li><a href="<?= e(site_url('products/' . rawurlencode((string) $product['slug']))) ?>"><?= e((string) $product['name']) ?></a></li><?php endforeach; ?>
      </ul><?php else: ?><p>Published products will appear here.</p><?php endif; ?>
    </section>
    <section class="mf-sitemap-group mf-sitemap-blog"><h2>Journal articles</h2><ul>
      <?php foreach ($blogPosts as $post): ?><li><a href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']))) ?>"><?= e((string) $post['title']) ?></a></li><?php endforeach; ?>
    </ul></section>
  </div>
</div>
<link rel="stylesheet" href="<?= e(site_asset('css/legal-content.css?v=1')) ?>">
<?php public_footer(); ?>
