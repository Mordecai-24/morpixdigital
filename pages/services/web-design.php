<?php
/**
 * Service page: Website Design.
 */

$seo = [
    'title'       => 'Website Design Services in Kenya | Morpix Digital',
    'description' => 'Professional, responsive website design for businesses and organizations in Kenya. See what we build and request a quote from Morpix Digital.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Services', 'path' => '/services'],
    ['label' => 'Website Design'],
];

$jsonLd = [[
    '@context'    => 'https://schema.org',
    '@type'       => 'Service',
    'name'        => 'Website Design',
    'serviceType' => 'Website design',
    'description' => $seo['description'],
    'url'         => canonical_url(),
    'provider'    => [
        '@type' => 'Organization',
        'name'  => config('site.name'),
        'url'   => canonical_url('/'),
    ],
]];

$currentServicePath = '/services/web-design';
$ctaLink = url('/contact') . '?service=web-design';

$websiteTypes = [
    'Business websites',
    'Corporate websites',
    'Construction websites',
    'Portfolio websites',
    'NGO and organization websites',
    'Educational and institutional websites',
    'Personal and professional websites',
    'Other custom business websites',
];

$projectPages = [
    'Homepage',
    'About Us page',
    'Services page',
    'Portfolio or projects page, where applicable',
    'Contact page',
];

$projectFeatures = [
    'Contact forms',
    'WhatsApp integration',
    'Mobile responsiveness',
    'Basic on-page SEO',
    'Social media integration',
    'Google Maps integration, where required',
    'Security and performance considerations',
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <p class="font-heading text-sm font-semibold text-brand-text">Our Services</p>
        <h1 class="heading heading--page mt-3">Website Design Services in Kenya</h1>
        <p class="text mt-5">
            Your website is often the first place a customer learns about your business. We design and build
            professional, responsive websites that present your business clearly and make it easy for people to
            contact you.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e($ctaLink) ?>" class="btn btn--primary">Request a Quote</a>
            <a href="<?= e(url('/portfolio')) ?>" class="btn btn--secondary">View Our Work</a>
        </div>
    </div>
</section>

<!-- Types of websites -->
<section class="section">
    <div class="site-container grid gap-10 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-5">
            <h2 class="heading heading--section">Websites We Create</h2>
            <p class="text mt-5">
                We build websites for many kinds of businesses and organizations, and each one is designed around
                the people it needs to reach.
            </p>
        </div>
        <div class="lg:col-span-7">
            <?php $listItems = $websiteTypes; $listColumns = 2; require ROOT_PATH . '/components/bullet-list.php'; ?>
        </div>
    </div>
</section>

<!-- What to expect -->
<section class="section section--tint">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">What to Expect in a Website Design Project</h2>
            <p class="text mt-4">
                Every business is different, so we agree the pages and features with you based on your needs and goals.
                The lists below show what a website design project can include. Not every website needs all of them.
            </p>
        </div>

        <div class="mt-12 grid gap-12 md:grid-cols-2 lg:gap-20">
            <div>
                <h3 class="heading heading--card">Pages</h3>
                <div class="mt-5">
                    <?php $listItems = $projectPages; $listColumns = 1; require ROOT_PATH . '/components/bullet-list.php'; ?>
                </div>
            </div>
            <div>
                <h3 class="heading heading--card">Features</h3>
                <div class="mt-5">
                    <?php $listItems = $projectFeatures; $listColumns = 1; require ROOT_PATH . '/components/bullet-list.php'; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/components/related-services.php'; ?>

<?php
$ctaHeading = 'Request a Website Quote';
$ctaText    = 'Tell us about your business and the website you have in mind, and we will get back to you to discuss it.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>