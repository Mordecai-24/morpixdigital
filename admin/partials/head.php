<?php
/**
 * Admin <head>. Set $adminTitle before including.
 */
$adminTitle = $adminTitle ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> | Admin | <?= e((string) config('site.name')) ?></title>
    <?php require ROOT_PATH . '/components/head-assets.php'; ?>
</head>