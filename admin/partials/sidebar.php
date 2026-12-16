<?php
/**
 * Admin sidebar: menu, link to the public website, and sign-out.
 * Expects $adminSection, $adminUser and $csrfToken from admin/partials/header.php.
 *
 * To add a new section: set 'ready' => true once its page exists.
 * Items that are not ready show as "Soon" and are not links.
 */
use App\Repositories\InquiryAdminRepository;

$adminNavItems = [
    'dashboard'   => ['label' => 'Dashboard',   'path' => '/admin',             'icon' => 'grid',      'ready' => true],
    'portfolio'   => ['label' => 'Portfolio',   'path' => '/admin/portfolio',   'icon' => 'briefcase', 'ready' => true],
    'blog'        => ['label' => 'Blog',        'path' => '/admin/blog',        'icon' => 'file-text', 'ready' => true],
    'inquiries'   => ['label' => 'Inquiries',   'path' => '/admin/inquiries',   'icon' => 'mail',      'ready' => true],
    'subscribers' => ['label' => 'Subscribers', 'path' => '/admin/subscribers', 'icon' => 'users',     'ready' => false],
    'newsletters' => ['label' => 'Newsletters', 'path' => '/admin/newsletters', 'icon' => 'send',      'ready' => false],
];

// Number of unread inquiries, shown as a badge. A database problem must never break the menu.
$unreadInquiries = 0;

try {
    $unreadInquiries = (new InquiryAdminRepository())->unreadCount();
} catch (Throwable) {
    $unreadInquiries = 0;
}

$sidebarLink = 'flex items-center gap-3 border-l-2 px-3 py-2.5 text-sm font-medium transition-colors';
?>
<aside id="admin-sidebar" data-admin-sidebar
       class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0">

    <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-5">
        <a href="<?= e(url('/admin')) ?>" class="flex items-center" aria-label="Admin dashboard">
            <?php $logoClass = 'h-7 w-auto'; require ROOT_PATH . '/components/logo.php'; ?>
        </a>
        <button type="button" data-admin-menu-close
                class="inline-flex h-10 w-10 items-center justify-center text-ink lg:hidden"
                aria-label="Close menu">
            <?= icon('close', 'h-5 w-5') ?>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Admin">
        <ul class="space-y-1">
            <?php foreach ($adminNavItems as $key => $item): ?>
                <li>
                    <?php if ($item['ready']): ?>
                        <?php $isCurrent = $adminSection === $key; ?>
                        <a href="<?= e(url($item['path'])) ?>"
                           class="<?= $sidebarLink ?> <?= $isCurrent ? 'border-brand bg-brand-tint text-ink' : 'border-transparent text-muted hover:bg-surface hover:text-ink' ?>"
                           <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                            <?= icon($item['icon'], 'h-5 w-5') ?>
                            <?= e($item['label']) ?>
                            <?php if ($key === 'inquiries' && $unreadInquiries > 0): ?>
                                <span class="ml-auto bg-brand px-1.5 py-0.5 text-xs font-semibold text-ink">
                                    <?= e((string) $unreadInquiries) ?><span class="sr-only"> unread</span>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php else: ?>
                        <span class="<?= $sidebarLink ?> cursor-not-allowed border-transparent text-neutral-400" aria-disabled="true">
                            <?= icon($item['icon'], 'h-5 w-5') ?>
                            <?= e($item['label']) ?>
                            <span class="ml-auto text-xs font-normal">Soon</span>
                        </span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="shrink-0 border-t border-line p-3">
        <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener"
           class="<?= $sidebarLink ?> border-transparent text-muted hover:bg-surface hover:text-ink">
            <?= icon('external-link', 'h-5 w-5') ?>
            View website<span class="sr-only"> (opens in a new tab)</span>
        </a>

        <div class="mt-3 border-t border-line px-3 pt-4">
            <p class="truncate font-heading text-sm font-medium text-ink"><?= e((string) ($adminUser['name'] ?? '')) ?></p>
            <p class="truncate text-xs text-muted"><?= e((string) ($adminUser['email'] ?? '')) ?></p>

            <form method="post" action="<?= e(url('/admin/logout')) ?>" class="mt-3">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn--secondary btn--small w-full">
                    <?= icon('log-out', 'h-4 w-4') ?> Sign out
                </button>
            </form>
        </div>
    </div>
</aside>