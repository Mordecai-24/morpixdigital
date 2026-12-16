<?php
/**
 * Top of every signed-in admin page: <head>, sidebar and header bar.
 * Set $adminTitle and $adminSection (the key of the current menu item) before including.
 * Close the page with admin/partials/footer.php.
 */
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Session;

$adminTitle   = $adminTitle ?? 'Admin';
$adminSection = $adminSection ?? '';
$adminUser    = Auth::user();
$csrfToken    = Csrf::token();

// A one-time message left by the previous request (for example "Project added.").
$adminFlash = Session::pull('admin_flash');

require ROOT_PATH . '/admin/partials/head.php';
?>
<body class="min-h-screen bg-surface font-body text-ink antialiased">
    <a class="skip-link" href="#admin-main">Skip to main content</a>

    <!-- Dims the page while the sidebar is open on small screens -->
    <div data-admin-overlay class="fixed inset-0 z-40 hidden bg-black/50 lg:hidden" aria-hidden="true"></div>

    <?php require ROOT_PATH . '/admin/partials/sidebar.php'; ?>

    <div class="flex min-h-screen flex-col lg:pl-64">

        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" data-admin-menu-toggle
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center text-ink lg:hidden"
                        aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open menu">
                    <?= icon('menu', 'h-6 w-6') ?>
                </button>
                <p class="truncate font-heading text-base font-semibold text-ink"><?= e($adminTitle) ?></p>
            </div>

            <div class="flex shrink-0 items-center gap-3 sm:gap-5">
                <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 text-sm font-medium text-ink hover:text-brand-text"
                   aria-label="View website (opens in a new tab)">
                    <?= icon('external-link', 'h-5 w-5') ?>
                    <span class="hidden sm:inline">View website</span>
                </a>

                <span class="hidden text-sm text-muted md:inline"><?= e((string) ($adminUser['name'] ?? '')) ?></span>

                <form method="post" action="<?= e(url('/admin/logout')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn--secondary btn--small" aria-label="Sign out">
                        <?= icon('log-out', 'h-4 w-4') ?>
                        <span class="hidden sm:inline">Sign out</span>
                    </button>
                </form>
            </div>
        </header>

        <main id="admin-main" class="flex-1 px-4 py-8 lg:px-8 lg:py-10">
            <div class="mx-auto w-full max-w-6xl">

                <?php if (is_array($adminFlash) && isset($adminFlash['text'])): ?>
                    <div class="alert alert--<?= ($adminFlash['type'] ?? '') === 'error' ? 'error' : 'success' ?> mb-6" role="status">
                        <?= e((string) $adminFlash['text']) ?>
                    </div>
                <?php endif; ?>