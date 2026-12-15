<?php
/**
 * Bottom of every signed-in admin page. Closes the elements opened in admin/partials/header.php.
 */
?>
            </div>
        </main>

        <footer class="border-t border-line bg-white px-4 py-5 text-sm text-muted lg:px-8">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; <?= e(date('Y')) ?> <?= e((string) config('site.name')) ?> &middot; Admin</p>
                <p>
                    Signed in as <?= e((string) ($adminUser['email'] ?? '')) ?>.
                    You are signed out automatically after 30 minutes of inactivity.
                </p>
                <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-medium text-ink hover:text-brand-text">
                    <?= icon('external-link', 'h-4 w-4') ?> View website<span class="sr-only"> (opens in a new tab)</span>
                </a>
            </div>
        </footer>
    </div>

    <script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>