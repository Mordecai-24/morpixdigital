<?php
/**
 * One portfolio project card.
 * Set $project (a row from portfolio_projects) before including.
 * Optional: $projectFallbackUrl, used for the button when the project has no website link.
 */
$projectUrl = (string) ($project['website_url'] ?? '');

// Only real web links are allowed (blocks things like "javascript:" values).
$isExternal = str_starts_with($projectUrl, 'http://') || str_starts_with($projectUrl, 'https://');
$buttonUrl  = $isExternal ? $projectUrl : ($projectFallbackUrl ?? '');
?>
<article>
    <img src="<?= e(\App\Repositories\PortfolioRepository::imageUrl($project['image_path'] ?? null)) ?>"
         alt="Preview of the <?= e($project['title']) ?> website"
         width="1200" height="900"
         loading="lazy"
         class="aspect-[4/3] w-full border border-line object-cover">
    <h3 class="heading heading--card mt-5"><?= e($project['title']) ?></h3>
    <p class="text mt-2"><?= e($project['description']) ?></p>

    <?php if ($buttonUrl !== ''): ?>
        <a href="<?= e($buttonUrl) ?>"
           class="btn btn--secondary btn--small mt-5"
           <?= $isExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= e($projectButtonLabel ?? 'View Website') ?><span class="sr-only">: <?= e($project['title']) ?></span>
        </a>
    <?php endif; ?>
</article>