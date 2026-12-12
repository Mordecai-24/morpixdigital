<?php
$seo = [
    'title'       => 'Morpix Digital: Web Design Agency in Kenya',
    'description' => 'Morpix Digital is a Kenya-based web design agency. We design, redesign and maintain professional, responsive websites for businesses and organizations.',
];

require ROOT_PATH . '/components/header.php';
?>

<section class="section">
    <div class="site-container">
        <h1 class="heading heading--page">Foundation check</h1>
        <p class="text mt-4 max-w-xl">
            This is a temporary page. If you can see the header, footer, WhatsApp button and these buttons,
            the shared layout is working.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e(url('/contact')) ?>" class="btn btn--primary">Get a Quote</a>
            <a href="<?= e(url('/portfolio')) ?>" class="btn btn--secondary">View Our Work</a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>