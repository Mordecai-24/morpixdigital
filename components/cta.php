<?php
/**
 * Shared call-to-action band.
 * Optional: set $ctaHeading, $ctaText and $ctaLink before including this file.
 */
$ctaHeading = $ctaHeading ?? 'Ready to Start Your Website Project?';
$ctaText    = $ctaText ?? 'Tell us about your business and what you need, and we will get back to you to discuss your project.';
$ctaLink    = $ctaLink ?? url('/contact');
?>
<section class="section section--dark">
    <div class="site-container max-w-3xl text-center">
        <h2 class="heading heading--section"><?= e($ctaHeading) ?></h2>
        <p class="text mt-4"><?= e($ctaText) ?></p>
        <div class="mt-8 flex flex-col items-center gap-5">
            <a href="<?= e($ctaLink) ?>" class="btn btn--primary">Get a Quote</a>
            <a href="<?= e(whatsapp_url((string) config('contact.whatsapp_message'))) ?>"
               class="link"
               target="_blank" rel="noopener noreferrer">
                Or chat with us on WhatsApp: <?= e((string) config('contact.phone_display')) ?>
            </a>
        </div>
    </div>
</section>