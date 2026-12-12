<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Basic protective HTTP headers sent with every response.
 * Content-Security-Policy and HSTS are added later, once all external resources
 * are known and HTTPS is confirmed on the live domain.
 */
final class SecurityHeaders
{
    public static function send(): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }
}