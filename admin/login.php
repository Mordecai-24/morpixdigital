<?php
/**
 * Admin sign-in page. The only admin page that does not require being signed in.
 */

use App\Controllers\AdminAuthController;
use App\Security\Csrf;

// Process the form BEFORE any HTML is output (a successful sign-in redirects).
$login     = (new AdminAuthController())->handleLogin();
$csrfToken = Csrf::token();

$adminTitle = 'Sign in';

require ROOT_PATH . '/admin/partials/head.php';
?>
<body class="flex min-h-screen items-center justify-center bg-surface px-4 py-10 font-body text-ink antialiased">

    <main class="w-full max-w-sm">
        <div class="mb-6 flex justify-center">
            <?php $logoClass = 'h-9 w-auto'; require ROOT_PATH . '/components/logo.php'; ?>
        </div>

        <div class="border border-line bg-white p-6 sm:p-8">
            <h1 class="heading heading--card">Admin sign in</h1>

            <?php if ($login['notice'] !== null): ?>
                <div class="alert mt-5" role="status"><?= e($login['notice']) ?></div>
            <?php endif; ?>

            <?php if ($login['error'] !== null): ?>
                <div class="alert alert--error mt-5" role="alert"><?= e($login['error']) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('/admin/login')) ?>" data-submit-once class="mt-6 space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="hp-field" aria-hidden="true">
                    <label for="homepage_url">Leave this field empty</label>
                    <input type="text" id="homepage_url" name="homepage_url" value="" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" id="email" name="email" value="<?= e($login['email']) ?>"
                           class="form-input" maxlength="190" autocomplete="username" autofocus required>
                </div>

                <div>
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password"
                           class="form-input" maxlength="1000" autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn--primary w-full" data-loading-text="Signing in...">Sign in</button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-muted">
            <a href="<?= e(url('/')) ?>" class="hover:text-brand-text">&larr; Back to the website</a>
        </p>
    </main>

    <script src="<?= e(asset('js/form.js')) ?>" defer></script>
</body>
</html>