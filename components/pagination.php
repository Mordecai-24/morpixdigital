<?php
/**
 * Previous / next navigation.
 * Set $currentPage, $totalPages and $paginationBase (e.g. '/blog') before including.
 */
if ($totalPages <= 1) {
    return;
}

$pageLink = static fn (int $page): string => url($paginationBase) . ($page > 1 ? '?page=' . $page : '');
?>
<nav class="mt-14 flex items-center justify-between gap-4 border-t border-line pt-6" aria-label="Pagination">
    <div class="w-32">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e($pageLink($currentPage - 1)) ?>" class="link" rel="prev"><span aria-hidden="true">&larr;</span> Previous</a>
        <?php endif; ?>
    </div>

    <p class="text text--small">Page <?= e((string) $currentPage) ?> of <?= e((string) $totalPages) ?></p>

    <div class="w-32 text-right">
        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e($pageLink($currentPage + 1)) ?>" class="link" rel="next">Next <span aria-hidden="true">&rarr;</span></a>
        <?php endif; ?>
    </div>
</nav>