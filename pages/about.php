<?php
/**
 * About Us page.
 */

$seo = [
    'title'       => 'About Morpix Digital | Web Design Agency in Kenya',
    'description' => 'Learn about Morpix Digital, a Kenya-based web design agency, how we approach website projects, and our mission to help businesses succeed online.',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'About'],
];

// PLACEHOLDER: replace with your real name and the photo path once you have the photograph.
$founder = [
    'name'  => 'Your Name',
    'role'  => 'Founder and Lead Developer',
    'photo' => 'images/placeholder.svg',
];

// Who each service is for (shown under "What We Do"), keyed by service path.
$serviceFit = [
    '/services/web-design'          => 'For businesses and organizations that need a new website.',
    '/services/web-redesign'        => 'For businesses whose current website looks outdated or is hard to use.',
    '/services/website-maintenance' => 'For businesses that want their website kept updated, secure and supported after launch.',
];

$approachSteps = [
    [
        'title' => 'Understand your business',
        'text'  => 'We start by learning about your business, your customers and what you want your website to achieve.',
    ],
    [
        'title' => 'Plan and design',
        'text'  => 'We plan the structure and design of your website around your goals, your brand and your audience.',
    ],
    [
        'title' => 'Build and test',
        'text'  => 'We develop your website to be responsive, functional and secure, and we test it before it goes live.',
    ],
    [
        'title' => 'Launch and support',
        'text'  => 'We deliver your finished website and can continue to support it through our maintenance service.',
    ],
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<!-- Introduction -->
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page">About Morpix Digital</h1>
        <p class="text mt-5">
            Morpix Digital is a Kenya-based web design agency. We help businesses, organizations and
            professionals build a strong online presence with websites that are professional,
            functional and easy to use.
        </p>
    </div>
</section>

<!-- Our Story -->
<section class="section pt-0">
    <div class="site-container grid items-start gap-10 lg:grid-cols-12 lg:gap-16">

        <figure class="order-2 lg:order-1 lg:col-span-5">
            <img src="<?= e(asset($founder['photo'])) ?>"
                 alt="Placeholder for the professional photograph of the founder of Morpix Digital"
                 width="1200" height="900"
                 loading="lazy"
                 class="aspect-[4/5] w-full max-w-md border border-line object-cover">
            <figcaption class="mt-4">
                <p class="font-heading text-base font-medium text-ink"><?= e($founder['name']) ?></p>
                <p class="text text--small"><?= e($founder['role']) ?></p>
            </figcaption>
        </figure>

        <div class="order-1 lg:order-2 lg:col-span-7">
            <h2 class="heading heading--section">Our Story</h2>
            <p class="text mt-5">
                Morpix Digital was started with a simple belief: every business deserves a website that
                looks professional, works properly on every device and is easy for customers to use.
            </p>
            <p class="text">
                Today we design, redesign and maintain websites for businesses and organizations in Kenya,
                and we approach every project with the same goal: to build something our clients can be
                proud of and rely on.
            </p>
            <!-- PLACEHOLDER: replace this paragraph with how Morpix Digital began (when it started, what led to it). -->
            <p class="text">
                Placeholder: add a short note here about how Morpix Digital began, such as when it started
                and what led you to build websites for businesses.
            </p>
        </div>
    </div>
</section>

<!-- What We Do -->
<section class="section section--tint">
    <div class="site-container grid gap-10 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-5">
            <h2 class="heading heading--section">What We Do</h2>
            <p class="text mt-5">
                We design new websites, redesign existing ones and maintain websites after launch. Every
                project is tailored to the needs of the business behind it.
            </p>
            <a href="<?= e(url('/services')) ?>" class="link mt-6">See all our services <span aria-hidden="true">&rarr;</span></a>
        </div>

        <ul class="divide-y divide-line border-y border-line lg:col-span-7">
            <?php foreach (config('services') as $service): ?>
                <li class="py-5">
                    <a href="<?= e(url($service['path'])) ?>" class="link"><?= e($service['name']) ?> <span aria-hidden="true">&rarr;</span></a>
                    <p class="text text--small mt-1"><?= e($serviceFit[$service['path']] ?? $service['summary']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- Our Approach -->
<section class="section">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">Our Approach</h2>
            <p class="text mt-4">
                Every website project follows a clear process, from understanding your requirements to delivery.
            </p>
        </div>

        <ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($approachSteps as $index => $step): ?>
                <li class="border-t border-line pt-6">
                    <p class="font-heading text-sm font-semibold text-brand-text"><?= e(sprintf('%02d', $index + 1)) ?></p>
                    <h3 class="heading heading--card mt-2"><?= e($step['title']) ?></h3>
                    <p class="text text--small mt-3"><?= e($step['text']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- Mission and Vision -->
<section class="section section--tint">
    <div class="site-container grid gap-12 md:grid-cols-2 lg:gap-20">
        <div class="border-t-2 border-brand pt-6">
            <h2 class="heading heading--section">Our Mission</h2>
            <p class="text mt-4">
                Our mission is to help businesses establish a strong online presence through functional,
                professional websites that are easy to use and built to serve their customers.
            </p>
        </div>
        <div class="border-t-2 border-brand pt-6">
            <h2 class="heading heading--section">Our Vision</h2>
            <p class="text mt-4">
                Our vision is to be a trusted web design partner for businesses and organizations in Kenya,
                known for quality work, clear communication and dependable support. &ldquo;<?= e(rtrim((string) config('site.tagline'), '.')) ?>&rdquo;
                is not just our tagline, it is the standard we work to.
            </p>
        </div>
    </div>
</section>

<?php
$ctaHeading = 'Discuss Your Website Project With Us';
$ctaText    = 'Whether you need a new website, a redesign or ongoing support, tell us about your business and we will get back to you.';
require ROOT_PATH . '/components/cta.php';
?>

<?php require ROOT_PATH . '/components/footer.php'; ?>