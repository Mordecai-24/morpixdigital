<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Env;

/**
 * Verifies Cloudflare Turnstile tokens on the server.
 * The site key is public (it goes in the page). The secret key stays in .env.
 */
final class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    // Cloudflare's published dummy secret keys: they accept ANY token, so they must never run in production.
    private const DUMMY_SECRETS = [
        '1x0000000000000000000000000000000AA',
        '2x0000000000000000000000000000000AA',
        '3x0000000000000000000000000000000AA',
    ];

    public static function siteKey(): string
    {
        return (string) Env::get('TURNSTILE_SITE_KEY', '');
    }

    public static function isConfigured(): bool
    {
        return self::siteKey() !== '' && (string) Env::get('TURNSTILE_SECRET_KEY', '') !== '';
    }

    /**
     * @return array{success: bool, message: string}
     */
    public static function verify(mixed $token, string $ip, string $expectedAction): array
    {
        $secret       = (string) Env::get('TURNSTILE_SECRET_KEY', '');
        $isProduction = Env::get('APP_ENV') === 'production';

        if (!self::isConfigured() || ($isProduction && in_array($secret, self::DUMMY_SECRETS, true))) {
            error_log('Turnstile is not configured correctly (missing keys, or dummy keys in production).');

            return self::failure('The security check is not available right now. Please contact us on WhatsApp or by email.');
        }

        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return self::failure('Please complete the security check and try again.');
        }

        $curl = curl_init(self::VERIFY_URL);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $ip]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body  = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        $data = is_string($body) ? json_decode($body, true) : null;

        if (!is_array($data)) {
            error_log('Turnstile verification request failed: ' . ($error !== '' ? $error : 'unreadable response'));

            return self::failure('We could not verify the security check. Please try again in a moment.');
        }

        if (($data['success'] ?? false) !== true) {
            $codes = (array) ($data['error-codes'] ?? []);

            if (in_array('timeout-or-duplicate', $codes, true)) {
                return self::failure('The security check expired or was already used. Please try again.');
            }

            if (in_array('missing-input-secret', $codes, true) || in_array('invalid-input-secret', $codes, true)) {
                error_log('Turnstile secret key was rejected by Cloudflare.');

                return self::failure('The security check is not available right now. Please contact us on WhatsApp or by email.');
            }

            return self::failure('The security check failed. Please try again.');
        }

        // In production also confirm the token was issued for OUR site and for this form.
        if ($isProduction) {
            $host     = (string) parse_url((string) Env::get('APP_URL', ''), PHP_URL_HOST);
            $accepted = [strtolower($host), 'www.' . strtolower($host)];

            if (!in_array(strtolower((string) ($data['hostname'] ?? '')), $accepted, true)
                || ($data['action'] ?? '') !== $expectedAction) {
                error_log('Turnstile hostname or action mismatch.');

                return self::failure('The security check failed. Please try again.');
            }
        }

        return ['success' => true, 'message' => ''];
    }

    /** @return array{success: bool, message: string} */
    private static function failure(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}