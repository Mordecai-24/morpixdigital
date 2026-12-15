<?php
/**
 * Newsletter unsubscribe page (opened from the link at the bottom of every newsletter).
 */

use App\Controllers\NewsletterController;
use App\Security\Csrf;

$token = (string) ($params['token'] ?? '');
$page  = (new NewsletterController())->handleUnsubscribe($token);

$csrfToken = Csrf::token();

$seo = [
    'title'       => 'Unsubscribe | Morpix Digital',
    'description' => 'Unsubscribe from the Morpix Digital newsletter.',
    'robots'      => 'noindex, nofollow',
];

require ROOT_PATH . '/components/header.php';
?>

<section class="py-12 lg:py-20">
    <div class="site-container max-w-xl">

        <?php if ($page['state'] === 'ready'): ?>
            <h1 class="heading heading--page">Unsubscribe</h1>
            <p class="text mt-5">
                Press the button below to stop sending the <?= e((string) config('site.name')) ?> newsletter to
                <strong><?= e($page['email']) ?></strong>.
            </p>
            <form method="post" action="<?= e(url('/newsletter/unsubscribe/' . $token)) ?>" data-submit-once class="mt-8">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn--primary" data-loading-text="Unsubscribing...">Unsubscribe</button>
            </form>
            <script src="<?= e(asset('js/form.js')) ?>" defer></script>

        <?php elseif ($page['state'] === 'unsubscribed'): ?>
            <h1 class="heading heading--page">You have been unsubscribed</h1>
            <p class="text mt-5">
                You will no longer receive the <?= e((string) config('site.name')) ?> newsletter.
                If this was a mistake, you can subscribe again at any time.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= e(url('/')) ?>" class="btn btn--secondary">Back to Homepage</a>
                <a href="<?= e(url('/newsletter')) ?>" class="btn btn--secondary">Subscribe again</a>
            </div>

        <?php else: ?>
            <h1 class="heading heading--page">This link is not valid</h1>
            <p class="text mt-5">
                We could not find a subscription for this link. If you would like to be removed from our list,
                please email <a href="mailto:<?= e((string) config('contact.email')) ?>" class="underline hover:text-brand-text"><?= e((string) config('contact.email')) ?></a>
                and we will do it for you.
            </p>
        <?php endif; ?>

    </div>
</section>

<?php require ROOT_PATH . '/components/footer.php'; ?>