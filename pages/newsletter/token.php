<?php
/**
 * JSON endpoint used by the newsletter pop-up to get a CSRF token just before it is shown.
 */

use App\Security\Csrf;
use App\Security\RateLimiter;

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    if (RateLimiter::tooMany('newsletter-token', 30, 900)) {
        http_response_code(429);
        echo json_encode(['ok' => false]);
        return;
    }

    echo json_encode(['ok' => true, 'token' => Csrf::token()]);
} catch (Throwable $exception) {
    error_log('Newsletter token error: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false]);
}