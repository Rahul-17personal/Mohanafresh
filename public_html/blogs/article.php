<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/storefront.php';
require_once dirname(__DIR__, 2) . '/app/storefront_view.php';
require_once dirname(__DIR__, 2) . '/app/blog_content.php';

$posts = mohanafresh_blog_posts();
$slug = trim((string) ($_GET['slug'] ?? ''));
$post = null;
foreach ($posts as $candidate) {
    if (hash_equals((string) $candidate['slug'], $slug)) {
        $post = $candidate;
        break;
    }
}
if (!$post) {
    http_response_code(404);
    public_header('Article not found | MohanaFresh', 'The journal article could not be found.', site_url('blogs/'));
    echo '<section class="container mf-blog-no-results"><h1>Article not found</h1><p>This journal article may have moved.</p><a href="' . e(site_url('blogs/')) . '">Back to the MohanaFresh Journal</a></section>';
    public_footer();
    exit;
}
$canonical = site_url('blogs/article.php?slug=' . rawurlencode((string) $post['slug']));
public_header($post['title'] . ' | MohanaFresh Journal', $post['excerpt'], $canonical);
$related = array_values(array_filter($posts, static fn(array $item): bool => $item['slug'] !== $post['slug'] && $item['category'] === $post['category']));
$related = array_slice($related ?: array_values(array_filter($posts, static fn(array $item): bool => $item['slug'] !== $post['slug'])), 0, 3);
?>
<div class="mf-blog-article-page">
  <div class="container mf-blog-breadcrumb"><a href="<?= e(site_url('/')) ?>">Home</a><span>/</span><a href="<?= e(site_url('blogs/')) ?>">Journal</a><span>/</span><span><?= e($post['category']) ?></span></div>
  <header class="mf-blog-article-hero">
    <span class="mf-blog-kicker"><?= e(strtoupper((string) $post['category'])) ?> · <?= e($post['read_time']) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <p><?= e($post['excerpt']) ?></p>
    <span class="mf-blog-article-byline">FROM THE MOHANAFRESH JOURNAL</span>
  </header>
  <div class="container mf-blog-article-layout">
    <article class="mf-blog-article-body">
      <?php foreach ($post['sections'] as $section): ?>
        <section><h2><?= e($section['title']) ?></h2>
          <?php foreach (($section['paragraphs'] ?? []) as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
          <?php if (!empty($section['items'])): ?><ul><?php foreach ($section['items'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
      <?php endforeach; ?>
      <div class="mf-blog-editorial-note"><strong>A note from MohanaFresh</strong><p>These articles are for general food and cooking information. Always read product labels, follow safe food-handling practices and seek qualified professional advice for medical or nutrition questions.</p></div>
      <a class="mf-blog-back" href="<?= e(site_url('blogs/')) ?>">← Back to all journal articles</a>
    </article>
    <aside class="mf-blog-article-aside">
      <div class="mf-blog-aside-card"><span class="mf-blog-kicker">EXPLORE MOHANAFRESH</span><h2>Good things for your everyday kitchen.</h2><p>Browse our current catalogue of oils, spices, pantry essentials and combo packs.</p><a href="<?= e(site_url('products/')) ?>">Shop the range ↗</a></div>
      <div class="mf-blog-related"><h3>More to explore</h3><?php foreach ($related as $item): ?><a href="<?= e(site_url('blogs/article.php?slug=' . rawurlencode((string) $item['slug']))) ?>"><small><?= e($item['category']) ?></small><strong><?= e($item['title']) ?></strong><span>Read article ↗</span></a><?php endforeach; ?></div>
    </aside>
  </div>
</div>
<link rel="stylesheet" href="<?= e(site_asset('css/blogs.css?v=1')) ?>">
<?php public_footer(); ?>
