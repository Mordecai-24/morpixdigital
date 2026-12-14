<?php
/**
 * Title block, draft notice and table of contents for the Terms and Privacy pages.
 *
 * Set these before including:
 *   $legalTitle    page heading
 *   $legalIntro    one sentence under the heading
 *   $sections      array of section id => section title (used for the contents list)
 *   $isDraft       true while the text has not been reviewed
 *   $legalUpdated  optional "last updated" date text
 */
$legalUpdated = $legalUpdated ?? null;

// Highlighted marker for anything the business owner must confirm before publishing.
$confirm = static fn (string $note): string =>
    '<span class="bg-brand-tint px-1 text-ink">[Confirm: ' . e($note) . ']</span>';
?>
<section class="py-10 lg:py-14">
    <div class="site-container max-w-3xl">
        <h1 class="heading heading--page"><?= e($legalTitle) ?></h1>
        <p class="text mt-5"><?= e($legalIntro) ?></p>
        <p class="text text--small mt-3">
            Last updated:
            <?= $legalUpdated !== null ? e($legalUpdated) : $confirm('add the date when this page is final') ?>
        </p>

        <?php if ($isDraft): ?>
            <div class="alert alert--error mt-8" role="note">
                <p class="font-heading font-semibold text-ink">Draft: not final legal text</p>
                <p class="mt-1">
                    This page contains placeholder wording. The business owner must review and confirm it, ideally with
                    a qualified legal professional, before it is published. Search for &ldquo;[Confirm&rdquo; to find every item to check.
                </p>
            </div>
        <?php endif; ?>

        <nav class="mt-8 border-y border-line py-6" aria-label="Contents">
            <p class="font-heading text-sm font-semibold text-ink">On this page</p>
            <ol class="mt-3 grid list-decimal gap-x-8 gap-y-2 pl-5 text-sm sm:grid-cols-2">
                <?php foreach ($sections as $id => $title): ?>
                    <li><a href="#<?= e($id) ?>" class="text-muted hover:text-brand-text"><?= e($title) ?></a></li>
                <?php endforeach; ?>
            </ol>
        </nav>
    </div>
</section>