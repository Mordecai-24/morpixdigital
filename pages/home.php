<?php
/**
 * Home page.
 */

// ---------------------------------------------------------------------------
// SEO
// ---------------------------------------------------------------------------
$seo = [
    'title'       => 'Morpix Digital: Web Design Agency in Kenya',
    'description' => 'Kenya-based web design agency. We design, redesign and maintain professional, responsive websites that help businesses build a strong online presence.',
];

// ---------------------------------------------------------------------------
// Structured data (JSON-LD): Organization and WebSite
// Only facts that are visible on the site. No address, ratings or awards are invented.
// ---------------------------------------------------------------------------
$sameAs = array_values(array_filter([
    (string) config('social.facebook'),
    (string) config('social.instagram'),
]));

$organization = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Organization',
    '@id'         => canonical_url('/') . '#organization',
    'name'        => config('site.name'),
    'url'         => canonical_url('/'),
    'logo'        => canonical_url('/assets/' . config('site.logo')),
    'description' => config('site.description'),
    'slogan'      => config('site.tagline'),
    'email'       => config('contact.email'),
    'telephone'   => config('contact.phone_link'),
];

if ($sameAs !== []) {
    $organization['sameAs'] = $sameAs;
}

$website = [
    '@context'  => 'https://schema.org',
    '@type'     => 'WebSite',
    '@id'       => canonical_url('/') . '#website',
    'url'       => canonical_url('/'),
    'name'      => config('site.name'),
    'publisher' => ['@id' => canonical_url('/') . '#organization'],
];

$jsonLd = [$organization, $website];

// ---------------------------------------------------------------------------
// PLACEHOLDER CONTENT
// Featured projects: replaced by a database query in the Portfolio step.
// Testimonials: replace with your genuine Google reviews. Do not invent any.
// ---------------------------------------------------------------------------
$featuredProjects = [
    [
        'title'       => 'Featured Project One',
        'description' => 'Placeholder: a short description of this website and who it was built for.',
        'image'       => 'images/placeholder.svg',
        'url'         => url('/portfolio'),
    ],
    [
        'title'       => 'Featured Project Two',
        'description' => 'Placeholder: a short description of this website and who it was built for.',
        'image'       => 'images/placeholder.svg',
        'url'         => url('/portfolio'),
    ],
    [
        'title'       => 'Featured Project Three',
        'description' => 'Placeholder: a short description of this website and who it was built for.',
        'image'       => 'images/placeholder.svg',
        'url'         => url('/portfolio'),
    ],
];

$testimonials = [
    [
        'quote'  => 'Placeholder: a genuine Google review from one of our clients will appear here.',
        'name'   => 'Reviewer name',
        'source' => 'Google review',
    ],
    [
        'quote'  => 'Placeholder: a genuine Google review from one of our clients will appear here.',
        'name'   => 'Reviewer name',
        'source' => 'Google review',
    ],
    [
        'quote'  => 'Placeholder: a genuine Google review from one of our clients will appear here.',
        'name'   => 'Reviewer name',
        'source' => 'Google review',
    ],
];

require ROOT_PATH . '/components/header.php';
?>

<!-- Hero -->
<section class="py-12 lg:py-20">
    <div class="site-container grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
        <div>
            <p class="font-heading text-sm font-semibold text-brand-text">Web Design Agency in Kenya</p>
            <h1 class="heading heading--page mt-3">Professional Websites That Help Your Business Grow Online</h1>
            <p class="text mt-5 max-w-xl">
                We are a Kenya-based web design agency. We design, redesign and maintain functional,
                responsive websites that help businesses establish a strong online presence.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= e(url('/contact')) ?>" class="btn btn--primary">Get a Quote</a>
                <a href="<?= e(url('/portfolio')) ?>" class="btn btn--secondary">View Our Work</a>
            </div>
        </div>

        <div>
            <img src="<?= e(asset('images/placeholder.svg')) ?>"
                 alt="Placeholder for a Morpix Digital website design preview"
                 width="1200" height="900"
                 class="h-auto w-full border border-line"
                 fetchpriority="high">
        </div>
    </div>
</section>

<!-- About -->
<section class="section">
    <div class="site-container grid gap-8 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-5">
            <h2 class="heading heading--section">A Web Design Agency Built Around Your Business</h2>
        </div>
        <div class="lg:col-span-7">
            <p class="text">
                Morpix Digital is a Kenya-based web design agency. We help small businesses, established
                companies, organizations, professionals and entrepreneurs establish a strong online
                presence through professional, functional and responsive websites.
            </p>
            <p class="text">
                We take care of the design, development and delivery, so you can focus on running your business.
            </p>
            <a href="<?= e(url('/about')) ?>" class="link mt-6">Learn more about us <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>

<!-- Services -->
<section class="section section--tint">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">Our Services</h2>
            <p class="text mt-4">
                From a new website to ongoing support, we help you build and look after your online presence.
            </p>
        </div>

        <div class="mt-12 grid gap-10 md:grid-cols-3">
            <?php foreach (config('services') as $service): ?>
                <article class="border-t-2 border-brand pt-6">
                    <h3 class="heading heading--card"><?= e($service['name']) ?></h3>
                    <p class="text mt-3"><?= e($service['summary']) ?></p>
                    <a href="<?= e(url($service['path'])) ?>" class="link mt-5">
                        Learn more<span class="sr-only"> about <?= e($service['name']) ?></span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured portfolio -->
<section class="section">
    <div class="site-container">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="heading heading--section">Featured Projects</h2>
                <p class="text mt-4">A selection of websites we have designed and built for our clients.</p>
            </div>
            <a href="<?= e(url('/portfolio')) ?>" class="link">View all projects <span aria-hidden="true">&rarr;</span></a>
        </div>

        <div class="mt-12 grid gap-10 md:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($featuredProjects as $project): ?>
                <?php $isExternal = str_starts_with($project['url'], 'http'); ?>
                <article>
                    <img src="<?= e(asset($project['image'])) ?>"
                         alt="Preview of the <?= e($project['title']) ?> website"
                         width="1200" height="900"
                         loading="lazy"
                         class="aspect-[4/3] w-full border border-line object-cover">
                    <h3 class="heading heading--card mt-5"><?= e($project['title']) ?></h3>
                    <p class="text mt-2"><?= e($project['description']) ?></p>
                    <a href="<?= e($project['url']) ?>"
                       class="btn btn--secondary btn--small mt-5"
                       <?= $isExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                        View Project<span class="sr-only">: <?= e($project['title']) ?></span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="section section--tint">
    <div class="site-container">
        <div class="max-w-2xl">
            <h2 class="heading heading--section">What Our Clients Say</h2>
        </div>

        <div class="mt-12 grid gap-10 md:grid-cols-3">
            <?php foreach ($testimonials as $testimonial): ?>
                <blockquote class="border-l-2 border-brand pl-5">
                    <p class="text">&ldquo;<?= e($testimonial['quote']) ?>&rdquo;</p>
                    <footer class="mt-4">
                        <p class="font-heading text-sm font-medium text-ink"><?= e($testimonial['name']) ?></p>
                        <p class="text text--small"><?= e($testimonial['source']) ?></p>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Call to action -->
<section class="section section--dark">
    <div class="site-container max-w-3xl text-center">
        <h2 class="heading heading--section">Ready to Start Your Website Project?</h2>
        <p class="text mt-4">
            Tell us about your business and what you need, and we will get back to you to discuss your project.
        </p>
        <div class="mt-8 flex flex-col items-center gap-5">
            <a href="<?= e(url('/contact')) ?>" class="btn btn--primary">Get a Quote</a>
            <a href="<?= e(whatsapp_url((string) config('contact.whatsapp_message'))) ?>"
               class="link"
               target="_blank" rel="noopener noreferrer">
                Or chat with us on WhatsApp: <?= e((string) config('contact.phone_display')) ?>
            </a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>