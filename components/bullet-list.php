<?php
/**
 * Bulleted list with small orange square markers.
 * Set $listItems before including. Each item is either a string,
 * or an array with 'title' and 'text'.
 * Optional: $listColumns = 2 for two columns on wider screens.
 */
$listItems   = $listItems ?? [];
$listColumns = $listColumns ?? 1;
$gridClass   = $listColumns === 2 ? 'sm:grid-cols-2' : '';
?>
<ul class="grid gap-x-10 gap-y-4 <?= e($gridClass) ?>">
    <?php foreach ($listItems as $item): ?>
        <li class="flex gap-3">
            <span class="mt-2.5 h-1.5 w-1.5 shrink-0 bg-brand" aria-hidden="true"></span>
            <?php if (is_array($item)): ?>
                <div>
                    <p class="font-heading text-base font-medium text-ink"><?= e($item['title']) ?></p>
                    <p class="text text--small mt-1"><?= e($item['text']) ?></p>
                </div>
            <?php else: ?>
                <span class="text"><?= e($item) ?></span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>