<?php

/**
 * Breadcrumb trail plus BreadcrumbList structured data.
 *
 * Set $breadcrumbs before including this file. The last item is the current page (no path):
 *   $breadcrumbs = [
 *       ['label' => 'Home', 'path' => '/'],
 *       ['label' => 'About'],
 *   ];
 */
$breadcrumbs = $breadcrumbs ?? [];

if (count($breadcrumbs) < 2) {
    return;
}

$schemaItems = [];

foreach ($breadcrumbs as $index => $crumb) {
    $entry = [
        '@type'    => 'ListItem',
        'position' => $index + 1,
        'name'     => $crumb['label'],
    ];

    if (isset($crumb['path'])) {
        $entry['item'] = canonical_url($crumb['path']);
    }

    $schemaItems[] = $entry;
}

$breadcrumbSchema = [
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => $schemaItems,
];

$lastIndex = count($breadcrumbs) - 1;
?>
<nav class="site-container pt-6" aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-2 text-sm text-muted">
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <li class="flex items-center gap-2">
                <?php if ($index < $lastIndex && isset($crumb['path'])): ?>
                    <a href="<?= e(url($crumb['path'])) ?>" class="transition-colors hover:text-brand-text"><?= e($crumb['label']) ?></a>
                    <span aria-hidden="true">/</span>
                <?php else: ?>
                    <span class="text-ink" aria-current="page"><?= e($crumb['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<script type="application/ld+json">
    <?= json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>
</script>