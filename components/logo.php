<?php
/**
 * Logo, or the site name as text if the logo file is missing.
 * Set $logoClass before including this file to change its size.
 */
$logoFile  = (string) config('site.logo');
$logoPath  = PUBLIC_PATH . '/assets/' . $logoFile;
$logoClass = $logoClass ?? 'h-10 w-auto';
?>
<?php if (is_file($logoPath)): ?>
    <?php
    $logoSize = @getimagesize($logoPath);
    $logoDimensions = $logoSize ? ' width="' . (int) $logoSize[0] . '" height="' . (int) $logoSize[1] . '"' : '';
    ?>
    <img src="<?= e(asset($logoFile)) ?>" alt="<?= e((string) config('site.name')) ?>" class="<?= e($logoClass) ?>"<?= $logoDimensions ?>>
<?php else: ?>
    <span class="font-heading text-xl font-semibold text-ink"><?= e((string) config('site.name')) ?></span>
<?php endif; ?>