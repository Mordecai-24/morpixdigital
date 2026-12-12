<?php
/**
 * Service page: Website Maintenance.
 */

$seo = [
    'title'       => 'Website Maintenance Services | Morpix Digital',
    'description' => 'Website maintenance including updates, security maintenance, backups, bug fixes and support. Ask Morpix Digital about keeping your website running well.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Services', 'path' => '/services'],
    ['label' => 'Website Maintenance'],
];

$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'Service',
    'name'        => 'Website Maintenance',
    'serviceType' => 'Website maintenance',
    'description' => $seo['description'],
    'url'         => canonical_url(),
    'provider'    => [
        '@type' => 'Organization',
        'name'  => config('site.name'),
        'url'   => canonical_url('/'),
    ],
]];

$currentServicePath = '/services/website-maintenance';
$ctaLink = url('/contact') . '?service=website-maintenance';

$maintenanceItems = [
    [
        'title' => 'Website updates',
        'text'  => 'Content and page updates, and keeping your website up to date.',
    ],
    [
        'title' => 'Security maintenance',
        'text'  => 'Regular security checks and updates to help protect your website.',
    ],
    [
        'title' => 'Backups',
        'text'  => 'Regular backups of your website, so you have a copy to restore from if something goes wrong.',
    ],
    [
        'title' => 'Bug fixes',
        'text'  => 'Finding and fixing errors and problems that appear on your website.',
    ],
    [
        'title' => 'Performance monitoring',
        'text'  => 'Keeping an eye on how quickly your website loads and how well it is running.',
    ],
    [
        'title' => 'General website support',
        'text'  => 'Someone to ask when you have a question or need help with your website.',
    ],
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <p class="font-heading text-sm font-semibold text-brand-text">Our Services</p>
        <h1 class="heading heading--page mt-3">Website Maintenance Services</h1>
        <p class="text mt-5">
            A website needs regular care after it goes live. Our maintenance service helps keep your website
            up to date and running smoothly, so you can focus on your business.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e($ctaLink) ?>" class="btn btn--primary">Ask About Maintenance</a>
        </div>
    </div>
</section>

<!-- Why it matters -->
<section class="section">
    <div class="site-container grid gap-10 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-5">
            <h2 class="heading heading--section">Why Maintenance Matters</h2>
        </div>
        <div class="lg:col-span-7">
            <p class="text">
                A website that is left alone can slowly become out of date, slower to load or more exposed to
                problems. Regular care helps keep it working properly for your visitors and looking after your
                business.
            </p>
            <p class="text">
                The exact scope of maintenance is agreed with you based on your website and your needs.
            </p>
        </div>
    </div>
</section>

<!-- What maintenance covers -->
<section class="section section--tint">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">What Website Maintenance Covers</h2>
            <p class="text mt-4">
                Depending on your website, our maintenance service can include the following.
            </p>
        </div>
        <div class="mt-12">
            <?php $listItems = $maintenanceItems; $listColumns = 2; require ROOT_PATH . '/components/bullet-list.php'; ?>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/components/related-services.php'; ?>

<?php
$ctaHeading = 'Ask About Website Maintenance';
$ctaText    = 'Tell us about your website and we will discuss what support it needs.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>