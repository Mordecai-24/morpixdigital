<?php
/**
 * Portfolio page: all published projects.
 */

use App\Repositories\PortfolioRepository;

$seo = [
    'title'       => 'Website Design Portfolio | Morpix Digital',
    'description' => 'Browse websites designed and built by Morpix Digital for businesses and organizations in Kenya.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Portfolio'],
];

try {
    $projects = (new PortfolioRepository())->published();
} catch (Throwable $exception) {
    // If the database is unavailable the page still loads, with an empty list.
    error_log('Portfolio query failed: ' . $exception->getMessage());
    $projects = [];
}

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page">Our Portfolio</h1>
        <p class="text mt-5">
            A selection of websites we have designed and built for businesses and organizations.
            Open any project to see the live website.
        </p>
    </div>
</section>

<!-- Projects -->
<section class="section pt-0">
    <div class="site-container">
        <?php if ($projects === []): ?>
            <p class="text border-y border-line py-10">
                Our projects will appear here soon. In the meantime, you are welcome to
                <a href="<?= e(url('/contact')) ?>" class="font-medium text-ink underline hover:text-brand-text">get in touch</a>
                to discuss your own website.
            </p>
        <?php else: ?>
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($projects as $project): ?>
                    <?php require ROOT_PATH . '/components/project-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
$ctaHeading = 'Want a Website Like These?';
$ctaText    = 'Tell us about your business and the website you have in mind, and we will get back to you.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>