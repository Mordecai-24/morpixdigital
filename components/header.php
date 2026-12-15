<?php

/**
 * Top of every public page.
 * Pages set $seo (and optionally $jsonLd) BEFORE including this file.
 */
$seo = $seo ?? [];
$jsonLd = $jsonLd ?? [];

$siteName    = (string) config('site.name');
$title       = $seo['title'] ?? $siteName;
$description = $seo['description'] ?? (string) config('site.description');
$robots      = $seo['robots'] ?? 'index, follow';
$canonical   = $seo['canonical'] ?? canonical_url();
$ogType      = $seo['og_type'] ?? 'website';
$ogImagePath = $seo['og_image'] ?? 'images/og-default.jpg';
$ogImage     = $seo['og_image_url'] ?? (is_file(PUBLIC_PATH . '/assets/' . $ogImagePath)
    ? rtrim((string) \App\Core\Env::get('APP_URL', ''), '/') . '/assets/' . $ogImagePath
    : '');
$showCanonical = !str_contains($robots, 'noindex');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <?php if ($showCanonical): ?>
        <link rel="canonical" href="<?= e($canonical) ?>">
    <?php endif; ?>

    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:title" content="<?= e($seo['og_title'] ?? $title) ?>">
    <meta property="og:description" content="<?= e($seo['og_description'] ?? $description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <?php if ($ogImage !== ''): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
        <meta name="twitter:card" content="summary_large_image">
    <?php else: ?>
        <meta name="twitter:card" content="summary">
    <?php endif; ?>

    <?php if (is_file(PUBLIC_PATH . '/assets/images/favicon.png')): ?>
        <link rel="icon" type="image/png" href="<?= e(asset('images/favicon.png')) ?>">
    <?php endif; ?>

    <?php require ROOT_PATH . '/components/head-assets.php'; ?>

    <?php foreach ($jsonLd as $schema): ?>
        <script type="application/ld+json">
            <?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>
        </script>
    <?php endforeach; ?>
</head>

<body class="flex min-h-screen flex-col bg-white font-body text-ink antialiased">
    <a class="skip-link" href="#main">Skip to main content</a>

    <?php require ROOT_PATH . '/components/navbar.php'; ?>

    <main id="main" class="flex-1">