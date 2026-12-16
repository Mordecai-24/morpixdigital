<?php
/**
 * Admin: mark read or unread, change status, or delete one inquiry. POST only.
 */

use App\Controllers\AdminInquiryController;

$rawId = (string) ($params['id'] ?? '');

if (!ctype_digit($rawId) || (int) $rawId < 1) {
    require ROOT_PATH . '/admin/partials/not-found.php';
    return;
}

(new AdminInquiryController())->action((int) $rawId);