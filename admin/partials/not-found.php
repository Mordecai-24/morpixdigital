<?php
/**
 * "Not found" page inside the admin layout.
 */
http_response_code(404);

$adminTitle   = 'Not found';
$adminSection = '';

require ROOT_PATH . '/admin/partials/header.php';
?>
<h1 class="heading heading--page">Not found</h1>
<p class="text mt-3">We could not find what you were looking for.</p>
<a href="<?= e(url('/admin')) ?>" class="btn btn--secondary mt-6">Back to dashboard</a>
<?php require ROOT_PATH . '/admin/partials/footer.php'; ?>