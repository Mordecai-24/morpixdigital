<?php
/**
 * Blog listing page. Also serves /blog/category/{slug}.
 */

use App\Repositories\BlogRepository;

$perPage      = 9;
$categorySlug = isset($params['slug']) ? (string) $params['slug'] : null;
$category     = null;
$categories   = [];
$posts        = [];
$totalPages   = 1;
$currentPage  = 1;

try {
    $repository = new BlogRepository();
    $categories = $repository->categoriesWithPosts();

    if ($categorySlug !== null) {
        $category = $repository->categoryBySlug($categorySlug);

        if ($category === null) {
            http_response_code(404);
            require ROOT_PATH . '/pages/404.php';
            return;
        }
    }

    $categoryId = $category !== null ? (int) $category['id'] : null;
    $totalPages = max(1, (int) ceil($repository->countPublished($categoryId) / $perPage));

    $requestedPage = $_GET['page'] ?? '1';
    $currentPage   = is_string($requestedPage) && ctype_digit($requestedPage) ? max(1, (int) $requestedPage) : 1;

    if ($currentPage > $totalPages) {
        http_response_code(404);
        require ROOT_PATH . '/pages/404.php';
        return;
    }

    $posts = $repository->published($categoryId, $perPage, ($currentPage - 1) * $perPage);
} catch (Throwable $exception) {
    // If the database is unavailable the page still loads, with an empty list.
    error_log('Blog listing query failed: ' . $exception->getMessage());
    $posts = [];
}

// ---------------------------------------------------------------------------
// SEO: each page of results has its own canonical URL.
// ---------------------------------------------------------------------------
$paginationBase = $category !== null ? '/blog/category/' . $category['slug'] : '/blog';
$pageSuffix     = $currentPage > 1 ? ' (Page ' . $currentPage . ')' : '';

$seo = [
    'title'       => ($category !== null
        ? $category['name'] . ' Articles | Morpix Digital Blog'
        : 'Website Tips and Insights | Morpix Digital Blog') . $pageSuffix,
    'description' => $category !== null
        ? 'Articles in the ' . $category['name'] . ' category from the Morpix Digital blog.'
        : 'Practical articles about websites, web design and building an online presence for your business, from Morpix Digital.',
    'canonical'   => canonical_url($paginationBase) . ($currentPage > 1 ? '?page=' . $currentPage : ''),
];

$breadcrumbs = [['label' => 'Home', 'path' => '/']];

if ($category !== null) {
    $breadcrumbs[] = ['label' => 'Blog', 'path' => '/blog'];
    $breadcrumbs[] = ['label' => $category['name']];
} else {
    $breadcrumbs[] = ['label' => 'Blog'];
}

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page"><?= $category !== null ? e($category['name']) : 'Blog' ?></h1>
        <p class="text mt-5">
            <?= $category !== null
                ? 'Articles in this category from Morpix Digital.'
                : 'Practical articles about websites, web design and building an online presence for your business.' ?>
        </p>
    </div>
</section>

<!-- Categories -->
<?php if ($categories !== []): ?>
    <nav class="site-container" aria-label="Blog categories">
        <ul class="flex flex-wrap gap-x-6 gap-y-2 border-b border-line pb-4">
            <li>
                <a href="<?= e(url('/blog')) ?>"
                   class="link <?= $category === null ? 'border-b-2 border-brand' : '' ?>"
                   <?= $category === null ? 'aria-current="page"' : '' ?>>All</a>
            </li>
            <?php foreach ($categories as $item): ?>
                <?php $isCurrent = $category !== null && (int) $category['id'] === (int) $item['id']; ?>
                <li>
                    <a href="<?= e(url('/blog/category/' . $item['slug'])) ?>"
                       class="link <?= $isCurrent ? 'border-b-2 border-brand' : '' ?>"
                       <?= $isCurrent ? 'aria-current="page"' : '' ?>><?= e($item['name']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Articles -->
<section class="section">
    <div class="site-container">
        <?php if ($posts === []): ?>
            <p class="text border-y border-line py-10">
                Articles will appear here soon. In the meantime, you are welcome to
                <a href="<?= e(url('/contact')) ?>" class="font-medium text-ink underline hover:text-brand-text">get in touch</a>
                with any questions about your website.
            </p>
        <?php else: ?>
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($posts as $post): ?>
                    <?php require ROOT_PATH . '/components/blog-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php require ROOT_PATH . '/components/pagination.php'; ?>
        <?php endif; ?>
    </div>
</section>

<?php
$ctaHeading = 'Need a Website for Your Business?';
$ctaText    = 'Tell us about your business and what you need, and we will get back to you.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>