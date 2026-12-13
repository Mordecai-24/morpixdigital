<?php
/**
 * Single blog article.
 */

use App\Core\Env;
use App\Repositories\BlogRepository;
use App\Security\HtmlSanitizer;

$slug = (string) ($params['slug'] ?? '');

try {
    $repository = new BlogRepository();
    $post       = $repository->findBySlug($slug);
    $related    = $post !== null ? $repository->related((int) $post['id'], (int) $post['category_id'], 3) : [];
} catch (Throwable $exception) {
    // A temporary database problem must not look like a deleted page to search engines.
    error_log('Blog article query failed: ' . $exception->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    echo 'This page is temporarily unavailable. Please try again in a few minutes.';
    return;
}

if ($post === null) {
    http_response_code(404);
    require ROOT_PATH . '/pages/404.php';
    return;
}

// Article HTML is cleaned again on output, as a second layer of protection.
$articleHtml = HtmlSanitizer::clean((string) $post['content']);

// ---------------------------------------------------------------------------
// SEO
// ---------------------------------------------------------------------------
$pageUrl   = canonical_url('/blog/' . $post['slug']);
$custom    = (string) ($post['canonical_url'] ?? '');
$canonical = (filter_var($custom, FILTER_VALIDATE_URL) !== false && preg_match('~^https?://~i', $custom) === 1)
    ? $custom
    : $pageUrl;

$description = trim((string) ($post['meta_description'] ?? '')) !== ''
    ? (string) $post['meta_description']
    : (string) $post['excerpt'];

$hasImage   = !empty($post['featured_image']);
$imageUrl   = $hasImage
    ? rtrim((string) Env::get('APP_URL', ''), '/') . '/uploads/' . ltrim((string) $post['featured_image'], '/')
    : '';

$seo = [
    'title'       => trim((string) ($post['seo_title'] ?? '')) !== ''
        ? (string) $post['seo_title']
        : $post['title'] . ' | ' . config('site.name'),
    'description' => $description,
    'canonical'   => $canonical,
    'og_type'     => 'article',
];

if ($hasImage) {
    $seo['og_image_url'] = $imageUrl;
}

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Blog', 'path' => '/blog'],
    ['label' => $post['category_name'], 'path' => '/blog/category/' . $post['category_slug']],
    ['label' => $post['title']],
];

// ---------------------------------------------------------------------------
// Structured data: Article
// ---------------------------------------------------------------------------
$publishedAt = strtotime((string) $post['published_at']);
$authorName  = (string) $post['author_name'];

$articleSchema = [
    '@context'         => 'https://schema.org',
    '@type'            => 'Article',
    'headline'         => mb_substr((string) $post['title'], 0, 110),
    'description'      => $description,
    'datePublished'    => date('c', $publishedAt),
    'dateModified'     => date('c', strtotime((string) $post['updated_at'])),
    'author'           => [
        '@type' => $authorName === config('site.name') ? 'Organization' : 'Person',
        'name'  => $authorName,
    ],
    'publisher'        => [
        '@type' => 'Organization',
        'name'  => config('site.name'),
        'logo'  => [
            '@type' => 'ImageObject',
            'url'   => canonical_url('/assets/' . config('site.logo')),
        ],
    ],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
];

if ($hasImage) {
    $articleSchema['image'] = [$imageUrl];
}

$jsonLd = [$articleSchema];

// ---------------------------------------------------------------------------
// Social sharing links
// ---------------------------------------------------------------------------
$encodedUrl   = rawurlencode($canonical);
$encodedTitle = rawurlencode((string) $post['title']);

$shareLinks = [
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $encodedUrl,
    'X'        => 'https://x.com/intent/post?url=' . $encodedUrl . '&text=' . $encodedTitle,
    'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encodedUrl,
    'WhatsApp' => 'https://wa.me/?text=' . rawurlencode($post['title'] . ' ' . $canonical),
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<article class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">

        <header>
            <a href="<?= e(url('/blog/category/' . $post['category_slug'])) ?>" class="font-heading text-sm font-semibold text-brand-text hover:underline">
                <?= e($post['category_name']) ?>
            </a>
            <h1 class="heading heading--page mt-3"><?= e($post['title']) ?></h1>
            <p class="mt-4 text-sm text-muted">
                By <?= e($authorName) ?> &middot;
                <time datetime="<?= e(date('Y-m-d', $publishedAt)) ?>"><?= e(date('j F Y', $publishedAt)) ?></time>
            </p>
        </header>

        <?php if ($hasImage): ?>
            <img src="<?= e(upload_url($post['featured_image'])) ?>"
                 alt="<?= e((string) ($post['featured_image_alt'] ?: $post['title'])) ?>"
                 width="1200" height="675"
                 class="mt-8 aspect-[16/9] w-full border border-line object-cover"
                 fetchpriority="high">
        <?php endif; ?>

        <div class="article-body mt-8">
            <?= $articleHtml ?>
        </div>

        <!-- Sharing -->
        <aside class="mt-12 border-t border-line pt-6" aria-label="Share this article">
            <p class="font-heading text-sm font-semibold text-ink">Share this article</p>
            <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                <?php foreach ($shareLinks as $label => $shareUrl): ?>
                    <li>
                        <a href="<?= e($shareUrl) ?>" class="link" target="_blank" rel="noopener noreferrer"
                           aria-label="Share on <?= e($label) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>
    </div>
</article>

<!-- Related articles -->
<?php if ($related !== []): ?>
    <section class="section section--tint">
        <div class="site-container">
            <h2 class="heading heading--section">Related Articles</h2>
            <div class="mt-10 grid gap-10 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($related as $post): ?>
                    <?php require ROOT_PATH . '/components/blog-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
$ctaHeading = 'Need Help With Your Website?';
$ctaText    = 'Tell us about your business and what you need, and we will get back to you.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>