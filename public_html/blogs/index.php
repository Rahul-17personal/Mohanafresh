<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/storefront.php';
require_once dirname(__DIR__, 2) . '/app/storefront_view.php';
require_once dirname(__DIR__, 2) . '/app/blog_content.php';

$allPosts = mohanafresh_blog_posts();
$categories = array_values(array_unique(array_column($allPosts, 'category')));
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$query = trim((string) ($_GET['q'] ?? ''));
$posts = array_values(array_filter($allPosts, static function (array $post) use ($selectedCategory, $query): bool {
    if ($selectedCategory !== '' && $post['category'] !== $selectedCategory) return false;
    if ($query !== '' && stripos($post['title'] . ' ' . $post['excerpt'], $query) === false) return false;
    return true;
}));
$featured = $allPosts[0] ?? null;

public_header('MohanaFresh Journal | Food, Pantry Guides and Recipes', 'Explore practical pantry guides, ingredient explainers and everyday recipes from MohanaFresh.', site_url('blogs/'));
?>
<div class="mf-blog-page">
  <section class="mf-blog-hero">
    <div class="mf-blog-hero-art" aria-hidden="true"><span class="mf-blog-hero-circle"></span><span class="mf-blog-hero-plant">✳</span><span class="mf-blog-hero-spice">✦</span></div>
    <div class="container mf-blog-hero-inner">
      <span class="mf-blog-kicker">THE MOHANAFRESH JOURNAL</span>
      <h1>Know your pantry.<br><em>Love your cooking.</em></h1>
      <p>Useful kitchen notes, ingredient explainers and recipes for the everyday table.</p>
    </div>
  </section>
  <section class="container mf-blog-content">
    <?php if ($featured && $selectedCategory === '' && $query === ''): ?>
      <a class="mf-blog-featured" href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $featured['slug']))) ?>">
        <div class="mf-blog-featured-art"><span>THE PANTRY EDIT</span><b>✳</b><i>MF</i></div>
        <div class="mf-blog-featured-copy"><span class="mf-blog-category"><?= e($featured['category']) ?> · <?= e($featured['read_time']) ?></span><h2><?= e($featured['title']) ?></h2><p><?= e($featured['excerpt']) ?></p><strong>Read the story <span>↗</span></strong></div>
      </a>
    <?php endif; ?>

    <div class="mf-blog-heading-row"><div><span class="mf-blog-kicker">FRESH FROM OUR KITCHEN</span><h2>Stories, guides and recipes</h2><p>Thoughtful reads to help you make the most of your everyday ingredients.</p></div>
      <form class="mf-blog-search" method="get" action="<?= e(site_url('blogs/')) ?>"><label class="sr-only" for="mf-blog-search">Search articles</label><input id="mf-blog-search" name="q" type="search" value="<?= e($query) ?>" placeholder="Search the journal…"><?php if ($selectedCategory !== ''): ?><input type="hidden" name="category" value="<?= e($selectedCategory) ?>"><?php endif; ?><button type="submit">Search</button></form>
    </div>
    <nav class="mf-blog-filters" aria-label="Filter journal articles">
      <a class="<?= $selectedCategory === '' ? 'is-active' : '' ?>" href="<?= e(site_url('blogs/')) ?>">All stories</a>
      <?php foreach ($categories as $category): ?><a class="<?= $selectedCategory === $category ? 'is-active' : '' ?>" href="<?= e(site_url('blogs/?category=' . rawurlencode($category))) ?>"><?= e($category) ?></a><?php endforeach; ?>
    </nav>
    <?php if ($posts): ?>
      <div class="mf-blog-grid">
        <?php foreach ($posts as $index => $post): ?>
          <article class="mf-blog-card">
            <a class="mf-blog-card-art mf-blog-art-<?= (int) ($index % 5) ?>" href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']))) ?>" aria-label="Read <?= e((string) $post['title']) ?>"><span><?= e(strtoupper((string) $post['category'])) ?></span><b aria-hidden="true"><?= ['✳','◈','✦','❋','◇'][$index % 5] ?></b></a>
            <div class="mf-blog-card-copy"><div class="mf-blog-card-meta"><span><?= e($post['category']) ?></span><span><?= e($post['read_time']) ?></span></div><h3><a href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']))) ?>"><?= e($post['title']) ?></a></h3><p><?= e($post['excerpt']) ?></p><a class="mf-blog-read-link" href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']))) ?>">Read article <span>↗</span></a></div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="mf-blog-no-results"><strong>No articles found.</strong><p>Try another search or choose a different journal category.</p><a href="<?= e(site_url('blogs/')) ?>">Show all articles</a></div>
    <?php endif; ?>
    <div class="mf-blog-bottom-cta"><div><span class="mf-blog-kicker">READY TO FILL YOUR PANTRY?</span><h2>Explore the MohanaFresh range.</h2><p>Browse oils, spices, pantry essentials and combo packs.</p></div><a href="<?= e(site_url('products/')) ?>">Shop products <span>↗</span></a></div>
  </section>
</div>
<link rel="stylesheet" href="<?= e(site_asset('css/blogs.css?v=1')) ?>">
<?php public_footer(); ?>
