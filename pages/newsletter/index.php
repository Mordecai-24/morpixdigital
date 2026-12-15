<?php
/**
 * Newsletter signup page. Also the endpoint the pop-up submits to.
 */

use App\Controllers\NewsletterController;
use App\Core\Env;
use App\Security\Csrf;
use App\Security\Turnstile;

$result = (new NewsletterController())->handleSubscribe();

// The pop-up asks for JSON: answer with JSON and stop.
if ($result !== null && NewsletterController::wantsJson()) {
    http_response_code($result['status']);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $result['ok'], 'message' => $result['message']], JSON_UNESCAPED_UNICODE);
    return;
}

$csrfToken = Csrf::token();

if ($result !== null && !$result['ok']) {
    http_response_code($result['status']);
}

$seo = [
    'title'       => 'Newsletter | Morpix Digital',
    'description' => 'Subscribe to the Morpix Digital newsletter for helpful website tips and updates.',
    'robots'      => 'noindex, follow',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Newsletter'],
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
?>

<section class="py-10 lg:py-14">
    <div class="site-container max-w-xl">
        <h1 class="heading heading--page">Get Helpful Website Tips &amp; Updates</h1>
        <p class="text mt-5">
            Subscribe to receive occasional emails from Morpix Digital with practical website tips and news.
            We will email you a link to confirm your subscription, and you can unsubscribe at any time.
        </p>

        <?php if ($result !== null && $result['ok']): ?>
            <div class="alert alert--success mt-8" role="status"><?= e($result['message']) ?></div>
        <?php else: ?>

            <?php if ($result !== null): ?>
                <div class="alert alert--error mt-8" role="alert"><?= e($result['message']) ?></div>
            <?php endif; ?>

            <?php if (!Turnstile::isConfigured() && Env::isDebug()): ?>
                <div class="alert alert--error mt-8" role="alert">
                    Developer note: Turnstile keys are missing in .env, so the form cannot be sent.
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/newsletter')) ?>" data-submit-once class="mt-8 space-y-6">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="source" value="page">

                <div class="hp-field" aria-hidden="true">
                    <label for="homepage_url">Leave this field empty</label>
                    <input type="text" id="homepage_url" name="homepage_url" value="" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="email" class="form-label">Email address <span aria-hidden="true">*</span></label>
                    <input type="email" id="email" name="email" class="form-input" maxlength="190" autocomplete="email" required>
                </div>

                <div class="cf-turnstile" data-sitekey="<?= e(Turnstile::siteKey()) ?>" data-action="newsletter"></div>

                <div>
                    <button type="submit" class="btn btn--primary" data-loading-text="Subscribing...">Subscribe</button>
                    <p class="form-hint mt-3">
                        We will email you to confirm. Read how we handle your information in our
                        <a href="<?= e(url('/privacy')) ?>" class="underline hover:text-brand-text">Privacy Policy</a>.
                    </p>
                </div>
            </form>

            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <script src="<?= e(asset('js/form.js')) ?>" defer></script>
        <?php endif; ?>
    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>