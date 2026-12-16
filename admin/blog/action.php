<?php
/**
 * Admin: publish, unpublish or delete one article. POST only.
 */

use App\Controllers\AdminBlogController;

$rawId = (string) ($params['id'] ?? '');

if (!ctype_digit($rawId) || (int) $rawId < 1) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

(new AdminBlogController())->action((int) $rawId);