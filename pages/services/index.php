<?php
/**
 * Services overview page.
 */

$seo = [
    'title'       => 'Website Services in Kenya | Morpix Digital',
    'description' => 'Website design, redesign and maintenance for businesses and organizations in Kenya. Explore what Morpix Digital offers and request a quote.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Services'],
];

// Longer description and "who it is for" for each service, keyed by service path.
$serviceDetails = [
    '/services/web-design' => [
        'description' => 'We design and build professional, responsive websites tailored to your business, from small business websites to corporate, NGO and institutional websites.',
        'for'         => 'Best for businesses and organizations that need a new website.',
    ],
    '/services/web-redesign' => [
        'description' => 'We improve existing websites with a more modern look, better use on phones, clearer navigation and faster loading.',
        'for'         => 'Best for businesses whose current website looks outdated or is difficult to use.',
    ],
    '/services/website-maintenance' => [
        'description' => 'We help keep your website up to date and running smoothly with updates, security maintenance, backups, bug fixes and support.',
        'for'         => 'Best for businesses that want ongoing support after their website is live.',
    ],
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page">Our Services</h1>
        <p class="text mt-5">
            Morpix Digital offers three website services for businesses and organizations in Kenya.
            Whether you need a new website, an improved one, or ongoing support for a website that is already live,
            we can help.
        </p>
    </div>
</section>

<!-- Services -->
<section class="section pt-0">
    <div class="site-container">
        <div class="divide-y divide-line border-y border-line">
            <?php foreach (config('services') as $service): ?>
                <?php $detail = $serviceDetails[$service['path']] ?? ['description' => $service['summary'], 'for' => '']; ?>
                <article class="grid gap-6 py-10 lg:grid-cols-12 lg:gap-16">
                    <div class="lg:col-span-4">
                        <h2 class="heading heading--section"><?= e($service['name']) ?></h2>
                    </div>
                    <div class="lg:col-span-8">
                        <p class="text"><?= e($detail['description']) ?></p>
                        <?php if ($detail['for'] !== ''): ?>
                            <p class="text text--small"><?= e($detail['for']) ?></p>
                        <?php endif; ?>
                        <a href="<?= e(url($service['path'])) ?>" class="link mt-5">
                            Learn more about <?= e(strtolower($service['name'])) ?> <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
$ctaHeading = 'Not Sure Which Service You Need?';
$ctaText    = 'Tell us about your website and your business, and we will help you decide the best way forward.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>