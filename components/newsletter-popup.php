<?php
/**
 * Newsletter pop-up. Included at the bottom of every page by components/footer.php.
 * It stays hidden until public/assets/js/newsletter-popup.js decides to show it.
 */

use App\Security\Turnstile;

// Pages where the pop-up must not appear (they have their own forms or are not for marketing).
foreach (['/contact', '/newsletter', '/privacy', '/terms', '/admin'] as $excludedPath) {
    if (is_active($excludedPath, true)) {
        return;
    }
}

// Not on error pages, and not when the security check is not configured (the form could not be sent).
if (http_response_code() >= 400 || !Turnstile::isConfigured()) {
    return;
}
?>
<div class="newsletter-popup"
     data-newsletter-popup
     data-sitekey="<?= e(Turnstile::siteKey()) ?>"
     data-token-url="<?= e(url('/newsletter/token')) ?>"
     role="region"
     aria-labelledby="newsletter-popup-title"
     hidden>

    <button type="button" class="newsletter-popup__close" data-newsletter-close aria-label="Close newsletter sign-up">
        <?= icon('close', 'h-5 w-5') ?>
    </button>

    <h2 id="newsletter-popup-title" class="heading heading--card pr-8">Get Helpful Website Tips &amp; Updates</h2>
    <p class="text text--small mt-2">
        Occasional emails from <?= e((string) config('site.name')) ?> with practical website tips and news.
    </p>

    <div data-newsletter-message role="status" aria-live="polite"></div>

    <form method="post" action="<?= e(url('/newsletter')) ?>" data-newsletter-form class="mt-4 space-y-3">
        <input type="hidden" name="csrf_token" value="">
        <input type="hidden" name="source" value="popup">

        <div class="hp-field" aria-hidden="true">
            <label for="newsletter-popup-homepage">Leave this field empty</label>
            <input type="text" id="newsletter-popup-homepage" name="homepage_url" value="" tabindex="-1" autocomplete="off">
        </div>

        <div>
            <label for="newsletter-popup-email" class="sr-only">Email address</label>
            <input type="email" id="newsletter-popup-email" name="email" class="form-input"
                   placeholder="Your email address" maxlength="190" autocomplete="email" required>
        </div>

        <div data-newsletter-turnstile></div>

        <button type="submit" class="btn btn--primary w-full">Subscribe</button>
    </form>

    <p class="form-hint" data-newsletter-hint>
        We will email you to confirm. You can unsubscribe at any time. See our
        <a href="<?= e(url('/privacy')) ?>" class="underline hover:text-brand-text">Privacy Policy</a>.
    </p>
</div>
<script src="<?= e(asset('js/newsletter-popup.js')) ?>" defer></script>