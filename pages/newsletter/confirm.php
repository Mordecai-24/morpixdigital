<?php
/**
 * Newsletter confirmation page (opened from the link in the confirmation email).
 */

use App\Controllers\NewsletterController;
use App\Security\Csrf;

$token = (string) ($params['token'] ?? '');
$page  = (new NewsletterController())->handleConfirm($token);

$csrfToken = Csrf::token();

$seo = [
    'title'       => 'Confirm Your Subscription | Morpix Digital',
    'description' => 'Confirm your Morpix Digital newsletter subscription.',
    'robots'      => 'noindex, nofollow',
];

require ROOT_PATH . '/components/header.php';
?>

<section class="py-12 lg:py-20">
    <div class="site-container max-w-xl">

        <?php if ($page['state'] === 'ready'): ?>
            <h1 class="heading heading--page">Confirm your subscription</h1>
            <p class="text mt-5">
                Press the button below to subscribe <strong><?= e($page['email']) ?></strong> to the
                <?= e((string) config('site.name')) ?> newsletter.
            </p>
            <form method="post" action="<?= e(url('/newsletter/confirm/' . $token)) ?>" data-submit-once class="mt-8">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn--primary" data-loading-text="Confirming...">Confirm subscription</button>
            </form>
            <script src="<?= e(asset('js/form.js')) ?>" defer></script>

        <?php elseif ($page['state'] === 'confirmed'): ?>
            <h1 class="heading heading--page">Subscription confirmed</h1>
            <p class="text mt-5">
                Thank you. You are now subscribed to the <?= e((string) config('site.name')) ?> newsletter.
                Every newsletter includes a link to unsubscribe whenever you wish.
            </p>
            <a href="<?= e(url('/')) ?>" class="btn btn--secondary mt-8">Back to Homepage</a>
            <script src="<?= e(asset('js/newsletter-subscribed.js')) ?>" defer></script>

        <?php elseif ($page['state'] === 'invalid'): ?>
            <h1 class="heading heading--page">This link is no longer valid</h1>
            <p class="text mt-5">
                The confirmation link may have expired or already been used. You can subscribe again to receive a new one.
            </p>
            <a href="<?= e(url('/newsletter')) ?>" class="btn btn--primary mt-8">Subscribe again</a>

        <?php else: ?>
            <h1 class="heading heading--page">Something went wrong</h1>
            <p class="text mt-5">
                We could not confirm your subscription. Please open the link in your email again, or try subscribing again.
            </p>
            <a href="<?= e(url('/newsletter')) ?>" class="btn btn--primary mt-8">Subscribe again</a>
        <?php endif; ?>

    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>