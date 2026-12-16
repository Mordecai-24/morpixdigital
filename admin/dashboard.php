<?php

/**
 * Admin dashboard overview. Reached only by signed-in administrators (the Router enforces this).
 */

use App\Repositories\DashboardRepository;
use App\Security\Auth;

$admin = Auth::user();

try {
    $dashboard         = new DashboardRepository();
    $stats             = $dashboard->stats();
    $recentInquiries   = $dashboard->recentInquiries(5);
    $recentSubscribers = $dashboard->recentSubscribers(5);
} catch (Throwable $exception) {
    error_log('Admin dashboard query failed: ' . $exception->getMessage());
    $stats             = null;
    $recentInquiries   = [];
    $recentSubscribers = [];
}

$adminTitle   = 'Dashboard';
$adminSection = 'dashboard';

require ROOT_PATH . '/admin/partials/header.php';
?>

<h1 class="heading heading--page">Dashboard</h1>
<p class="text mt-2">Welcome back, <?= e((string) ($admin['name'] ?? '')) ?>.</p>

<?php if ($stats === null): ?>
    <div class="alert alert--error mt-8" role="alert">The figures could not be loaded. Check the error log and try again.</div>
<?php else: ?>

    <?php
    $statBlocks = [
        ['label' => 'Portfolio projects', 'value' => $stats['portfolio_total'],   'note' => $stats['portfolio_published'] . ' published'],
        ['label' => 'Published blog posts', 'value' => $stats['posts_published'], 'note' => $stats['posts_draft'] . ' drafts'],
        ['label' => 'Inquiries',           'value' => $stats['inquiries_total'],  'note' => $stats['inquiries_unread'] . ' new / unread'],
        ['label' => 'Newsletter subscribers', 'value' => $stats['subscribers_active'], 'note' => $stats['subscribers_pending'] . ' awaiting confirmation'],
    ];
    ?>

    <dl class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($statBlocks as $block): ?>
            <div class="border border-line border-t-2 border-t-brand bg-white p-5">
                <dt class="text-sm text-muted"><?= e($block['label']) ?></dt>
                <dd class="mt-2 font-heading text-3xl font-semibold text-ink"><?= e((string) $block['value']) ?></dd>
                <dd class="mt-1 text-sm text-muted"><?= e($block['note']) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

<?php endif; ?>

<div class="mt-10 grid gap-8 lg:grid-cols-2">

    <section aria-labelledby="recent-inquiries">
        <h2 id="recent-inquiries" class="heading heading--card">Latest inquiries</h2>
        <?php if ($recentInquiries === []): ?>
            <p class="text text--small mt-4">No inquiries yet.</p>
        <?php else: ?>
            <ul class="mt-4 divide-y divide-line border-y border-line bg-white">
                <?php foreach ($recentInquiries as $inquiry): ?>
                    <li class="flex items-start justify-between gap-4 px-4 py-3">
                        <div>
                            <a href="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'])) ?>"
                                class="font-heading text-sm font-medium text-ink hover:text-brand-text"><?= e($inquiry['full_name']) ?></a>
                            <p class="text text--small"><?= e($inquiry['service']) ?></p>
                        </div>
                        <div class="text-right text-sm text-muted">
                            <?php if ((int) $inquiry['is_read'] === 0): ?>
                                <span class="mb-1 inline-block bg-brand px-2 py-0.5 text-xs font-semibold text-ink">New</span><br>
                            <?php endif; ?>
                            <?= e(date('j M Y, H:i', strtotime((string) $inquiry['created_at']))) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section aria-labelledby="recent-subscribers">
        <h2 id="recent-subscribers" class="heading heading--card">Latest newsletter sign-ups</h2>
        <?php if ($recentSubscribers === []): ?>
            <p class="text text--small mt-4">No sign-ups yet.</p>
        <?php else: ?>
            <ul class="mt-4 divide-y divide-line border-y border-line bg-white">
                <?php foreach ($recentSubscribers as $subscriber): ?>
                    <li class="flex items-start justify-between gap-4 px-4 py-3">
                        <div>
                            <p class="break-all font-heading text-sm font-medium text-ink"><?= e($subscriber['email']) ?></p>
                            <p class="text text--small"><?= e(ucfirst((string) $subscriber['status'])) ?></p>
                        </div>
                        <div class="text-right text-sm text-muted">
                            <?= e(date('j M Y, H:i', strtotime((string) $subscriber['created_at']))) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>