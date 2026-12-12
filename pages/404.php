<?php
$seo = [
    'title'       => 'Page Not Found | Morpix Digital',
    'description' => 'The page you are looking for could not be found.',
    'robots'      => 'noindex, follow',
];

require ROOT_PATH . '/components/header.php';
?>

<section class="section">
    <div class="site-container max-w-2xl">
        <p class="font-heading text-sm font-semibold text-brand-text">Error 404</p>
        <h1 class="heading heading--page mt-2">Page not found</h1>
        <p class="text mt-4">
            The page you are looking for may have been moved, renamed or may no longer exist.
            Please check the address, or return to the homepage.
        </p>
        <div class="mt-8">
            <a href="<?= e(url('/')) ?>" class="btn btn--primary">Back to Homepage</a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>