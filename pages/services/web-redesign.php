<?php
/**
 * Service page: Website Redesign.
 */

$seo = [
    'title'       => 'Website Redesign Services | Morpix Digital',
    'description' => 'Modernize an outdated website with better design, mobile responsiveness, navigation and loading performance. Request a redesign quote from Morpix Digital.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Services', 'path' => '/services'],
    ['label' => 'Website Redesign'],
];

$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'Service',
    'name'        => 'Website Redesign',
    'serviceType' => 'Website redesign',
    'description' => $seo['description'],
    'url'         => canonical_url(),
    'provider'    => [
        '@type' => 'Organization',
        'name'  => config('site.name'),
        'url'   => canonical_url('/'),
    ],
]];

$currentServicePath = '/services/web-redesign';
$ctaLink = url('/contact') . '?service=web-redesign';

$signs = [
    'The design looks outdated',
    'The website is difficult to use on a phone',
    'Visitors struggle to find the information they need',
    'Pages take a long time to load',
    'The website no longer reflects your business or brand',
];

$improvements = [
    [
        'title' => 'Modernizing outdated designs',
        'text'  => 'A cleaner, more current look that reflects your business and builds trust with visitors.',
    ],
    [
        'title' => 'Mobile responsiveness',
        'text'  => 'Layouts that adapt properly to phones, tablets and computers.',
    ],
    [
        'title' => 'User experience',
        'text'  => 'Clearer pages and calls to action that make it easier for visitors to do what they came to do.',
    ],
    [
        'title' => 'Structure and navigation',
        'text'  => 'A logical page structure and menu, so visitors can find information quickly.',
    ],
    [
        'title' => 'Loading performance',
        'text'  => 'Optimized images and cleaner code so your pages load faster where possible.',
    ],
    [
        'title' => 'On-page SEO, where appropriate',
        'text'  => 'Better page titles, descriptions and headings. Search rankings depend on many factors and cannot be guaranteed.',
    ],
];

$steps = [
    [
        'title' => 'Review',
        'text'  => 'We look at your current website and talk to you about what is and is not working.',
    ],
    [
        'title' => 'Agree',
        'text'  => 'We agree with you what to keep, what to change and what to rebuild.',
    ],
    [
        'title' => 'Redesign and launch',
        'text'  => 'We carry out the redesign, test the result and launch the improved website.',
    ],
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <p class="font-heading text-sm font-semibold text-brand-text">Our Services</p>
        <h1 class="heading heading--page mt-3">Website Redesign Services</h1>
        <p class="text mt-5">
            If your website looks outdated, is hard to use on a phone or no longer represents your business well,
            a redesign can bring it up to date. We review your current website and improve how it looks, works and performs.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e($ctaLink) ?>" class="btn btn--primary">Request a Redesign Quote</a>
            <a href="<?= e(url('/portfolio')) ?>" class="btn btn--secondary">View Our Work</a>
        </div>
    </div>
</section>

<!-- Signs -->
<section class="section">
    <div class="site-container grid gap-10 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-5">
            <h2 class="heading heading--section">Signs Your Website May Need a Redesign</h2>
        </div>
        <div class="lg:col-span-7">
            <?php $listItems = $signs; $listColumns = 1; require ROOT_PATH . '/components/bullet-list.php'; ?>
        </div>
    </div>
</section>

<!-- What we improve -->
<section class="section section--tint">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">What We Improve</h2>
            <p class="text mt-4">
                The exact work depends on your website. These are the areas we most often look at.
            </p>
        </div>
        <div class="mt-12">
            <?php $listItems = $improvements; $listColumns = 2; require ROOT_PATH . '/components/bullet-list.php'; ?>
        </div>
    </div>
</section>

<!-- How it works -->
<section class="section">
    <div class="site-container">
        <h2 class="heading heading--section">How a Redesign Works</h2>

        <ol class="mt-10 grid gap-10 md:grid-cols-3">
            <?php foreach ($steps as $index => $step): ?>
                <li class="border-t border-line pt-6">
                    <p class="font-heading text-sm font-semibold text-brand-text"><?= e(sprintf('%02d', $index + 1)) ?></p>
                    <h3 class="heading heading--card mt-2"><?= e($step['title']) ?></h3>
                    <p class="text text--small mt-3"><?= e($step['text']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php require ROOT_PATH . '/components/related-services.php'; ?>

<?php
$ctaHeading = 'Talk to Us About Your Website Redesign';
$ctaText    = 'Share your current website and what you would like to improve, and we will get back to you.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>