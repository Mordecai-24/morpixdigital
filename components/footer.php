<?php

/**
 * Bottom of every public page: closes <main>, then the footer, WhatsApp button and scripts.
 */
$footerLink = 'text-sm text-muted transition-colors hover:text-brand-text';
?>
</main>

<footer class="border-t border-line bg-surface">
    <div class="site-container py-14">

        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">

            <!-- Column 1: Brand -->
            <div>
                <a href="<?= e(url('/')) ?>" class="inline-block" aria-label="<?= e((string) config('site.name')) ?> home">
                    <?php $logoClass = 'h-7 w-auto lg:h-7';
                    require ROOT_PATH . '/components/logo.php'; ?>
                </a>
                <p class="text text--small mt-4 max-w-xs"><?= e((string) config('site.description')) ?></p>
                <p class="mt-4 font-heading text-sm font-medium text-ink"><?= e((string) config('site.tagline')) ?></p>
            </div>

            <!-- Column 2: Quick links -->
            <div>
                <h2 class="heading heading--footer">Quick Links</h2>
                <ul class="mt-4 space-y-3">
                    <?php foreach (config('nav') as $item): ?>
                        <li><a href="<?= e(url($item['path'])) ?>" class="<?= $footerLink ?>"><?= e($item['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Column 3: Services -->
            <div>
                <h2 class="heading heading--footer">Our Services</h2>
                <ul class="mt-4 space-y-3">
                    <?php foreach (config('services') as $service): ?>
                        <li><a href="<?= e(url($service['path'])) ?>" class="<?= $footerLink ?>"><?= e($service['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Column 4: Contact -->
            <div>
                <h2 class="heading heading--footer">Contact</h2>
                <ul class="mt-4 space-y-3">
                    <li><a href="tel:<?= e((string) config('contact.phone_link')) ?>" class="<?= $footerLink ?>"><?= e((string) config('contact.phone_display')) ?></a></li>
                    <li><a href="mailto:<?= e((string) config('contact.email')) ?>" class="<?= $footerLink ?>"><?= e((string) config('contact.email')) ?></a></li>
                    <li>
                        <a href="<?= e(whatsapp_url()) ?>" class="inline-flex items-center gap-2 <?= $footerLink ?>" target="_blank" rel="noopener noreferrer">
                            <?= icon('whatsapp', 'h-4 w-4') ?> WhatsApp
                        </a>
                    </li>
                    <li>
                        <a href="<?= e(social_url('facebook')) ?>" class="inline-flex items-center gap-2 <?= $footerLink ?>" target="_blank" rel="noopener noreferrer">
                            <?= icon('facebook', 'h-4 w-4') ?> Facebook
                        </a>
                    </li>
                    <li>
                        <a href="<?= e(social_url('instagram')) ?>" class="inline-flex items-center gap-2 <?= $footerLink ?>" target="_blank" rel="noopener noreferrer">
                            <?= icon('instagram', 'h-4 w-4') ?> Instagram
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Second row -->
        <div class="mt-12 flex flex-col gap-4 border-t border-line pt-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; <?= e(date('Y')) ?> <?= e((string) config('site.name')) ?>. All rights reserved.</p>
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                <li><a href="<?= e(url('/privacy')) ?>" class="hover:text-brand-text">Privacy Policy</a></li>
                <li><a href="<?= e(url('/terms')) ?>" class="hover:text-brand-text">Terms and Conditions</a></li>
                <li><a href="<?= e(url('/admin/login')) ?>" class="text-xs hover:text-brand-text">Admin Login</a></li>
            </ul>
        </div>
    </div>
</footer>

<?php require ROOT_PATH . '/components/newsletter-popup.php'; ?>
<?php require ROOT_PATH . '/components/whatsapp-button.php'; ?>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>

</html>