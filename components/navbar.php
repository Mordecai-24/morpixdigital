<?php
/**
 * Site navigation: desktop menu with Services dropdown, and a mobile menu.
 * Menu items come from config/app.php ('nav').
 */
$navItems = config('nav');
?>
<header class="sticky top-0 z-40 border-b border-line bg-white">
    <div class="site-container flex h-16 items-center justify-between gap-6 lg:h-20">

        <a href="<?= e(url('/')) ?>" class="flex shrink-0 items-center" aria-label="<?= e((string) config('site.name')) ?> home">
            <?php $logoClass = 'h-7 w-auto lg:h-7'; require ROOT_PATH . '/components/logo.php'; ?>
        </a>

        <!-- Desktop navigation -->
        <nav class="hidden lg:block" aria-label="Primary">
            <ul class="flex items-center gap-8">
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $hasChildren = !empty($item['children']);
                    $active = is_active($item['path'], $hasChildren);
                    $linkClass = 'font-heading text-[0.9375rem] font-medium transition-colors '
                        . ($active ? 'text-brand-text' : 'text-ink hover:text-brand-text');
                    ?>
                    <?php if (!$hasChildren): ?>
                        <li>
                            <a href="<?= e(url($item['path'])) ?>" class="<?= $linkClass ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                        </li>
                    <?php else: ?>
                        <li class="group relative">
                            <a href="<?= e(url($item['path'])) ?>" class="inline-flex items-center gap-1 <?= $linkClass ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                                <?= icon('chevron-down', 'h-4 w-4') ?>
                            </a>
                            <div class="invisible absolute left-0 top-full pt-3 opacity-0 transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                                <ul class="w-60 border border-line bg-white py-2 shadow-sm">
                                    <?php foreach ($item['children'] as $child): ?>
                                        <li>
                                            <a href="<?= e(url($child['path'])) ?>" class="block px-4 py-2 text-sm transition-colors hover:bg-brand-tint <?= is_active($child['path']) ? 'text-brand-text' : 'text-ink' ?>"><?= e($child['name']) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="flex items-center gap-3">
            <a href="<?= e(url('/contact')) ?>" class="btn btn--primary btn--small hidden lg:inline-flex">Get a Quote</a>

            <button type="button" class="inline-flex h-10 w-10 items-center justify-center text-ink lg:hidden"
                    aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu" data-menu-toggle>
                <span data-icon-open><?= icon('menu', 'h-6 w-6') ?></span>
                <span data-icon-close class="hidden"><?= icon('close', 'h-6 w-6') ?></span>
            </button>
        </div>
    </div>

    <!-- Mobile navigation -->
    <div id="mobile-menu" class="hidden border-t border-line bg-white lg:hidden">
        <nav class="site-container py-4" aria-label="Mobile">
            <ul>
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $hasChildren = !empty($item['children']);
                    $active = is_active($item['path'], $hasChildren);
                    ?>
                    <li class="border-b border-line last:border-b-0">
                        <a href="<?= e(url($item['path'])) ?>" class="block py-3 font-heading text-base font-medium <?= $active ? 'text-brand-text' : 'text-ink' ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                        <?php if ($hasChildren): ?>
                            <ul class="pb-2 pl-4">
                                <?php foreach ($item['children'] as $child): ?>
                                    <li>
                                        <a href="<?= e(url($child['path'])) ?>" class="block py-2 text-sm <?= is_active($child['path']) ? 'text-brand-text' : 'text-muted' ?>"><?= e($child['name']) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="<?= e(url('/contact')) ?>" class="btn btn--primary mt-4 w-full">Get a Quote</a>
        </nav>
    </div>
</header>