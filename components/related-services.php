<?php
/**
 * Links to the other services. Set $currentServicePath (e.g. '/services/web-design')
 * before including so the current service is left out.
 */
$currentServicePath = $currentServicePath ?? '';
?>
<section class="section section--tint">
    <div class="site-container">
        <h2 class="heading heading--section">Other Services</h2>

        <div class="mt-10 grid gap-10 md:grid-cols-2">
            <?php foreach (config('services') as $service): ?>
                <?php if ($service['path'] === $currentServicePath) { continue; } ?>
                <article class="border-t-2 border-brand pt-6">
                    <h3 class="heading heading--card"><?= e($service['name']) ?></h3>
                    <p class="text mt-3"><?= e($service['summary']) ?></p>
                    <a href="<?= e(url($service['path'])) ?>" class="link mt-5">
                        Learn more<span class="sr-only"> about <?= e($service['name']) ?></span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>