<?php
/**
 * One blog article card. Set $post (a row from BlogRepository) before including.
 */
$postUrl      = url('/blog/' . $post['slug']);
$categoryUrl  = url('/blog/category/' . $post['category_slug']);
$hasImage     = !empty($post['featured_image']);
$imageAlt     = $hasImage ? (string) ($post['featured_image_alt'] ?: $post['title']) : '';
$publishedAt  = strtotime((string) $post['published_at']);
?>
<article>
    <a href="<?= e($postUrl) ?>" class="block" tabindex="-1" aria-hidden="true">
        <img src="<?= e(upload_url($post['featured_image'] ?? null)) ?>"
             alt="<?= e($imageAlt) ?>"
             width="1200" height="675"
             loading="lazy"
             class="aspect-[16/9] w-full border border-line object-cover">
    </a>

    <p class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
        <a href="<?= e($categoryUrl) ?>" class="font-heading font-semibold text-brand-text hover:underline"><?= e($post['category_name']) ?></a>
        <time datetime="<?= e(date('Y-m-d', $publishedAt)) ?>"><?= e(date('j F Y', $publishedAt)) ?></time>
    </p>

    <h3 class="heading heading--card mt-2">
        <a href="<?= e($postUrl) ?>" class="hover:text-brand-text"><?= e($post['title']) ?></a>
    </h3>
    <p class="text text--small mt-2"><?= e($post['excerpt']) ?></p>

    <a href="<?= e($postUrl) ?>" class="btn btn--secondary btn--small mt-5">
        Read Article<span class="sr-only">: <?= e($post['title']) ?></span>
    </a>
</article>