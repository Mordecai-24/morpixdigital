<?php
/**
 * Admin: publish, unpublish, feature, unfeature or delete one project. POST only.
 */

use App\Controllers\AdminPortfolioController;

$rawId = (string) ($params['id'] ?? '');

if (!ctype_digit($rawId) || (int) $rawId < 1) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

(new AdminPortfolioController())->action((int) $rawId);