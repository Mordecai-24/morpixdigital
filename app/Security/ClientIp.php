<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Env;
use RuntimeException;

/**
 * Finds the visitor's IP address without trusting headers that anyone can fake.
 *
 * REMOTE_ADDR is the real connecting address. Only when that address belongs to a proxy we trust
 * (Cloudflare, listed in TRUSTED_PROXY_CIDRS) do we believe the CF-Connecting-IP header.
 */
final class ClientIp
{
    public static function get(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        $trusted = array_filter(array_map('trim', explode(',', (string) Env::get('TRUSTED_PROXY_CIDRS', ''))));

        if ($trusted !== [] && self::isInRanges($remote, $trusted)) {
            $forwarded = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');

            if (filter_var($forwarded, FILTER_VALIDATE_IP) !== false) {
                return $forwarded;
            }
        }

        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '0.0.0.0';
    }

    /** A keyed hash of the IP for storage and rate limiting, so raw addresses are not kept. */
    public static function hashed(string $context = ''): string
    {
        $key = (string) Env::get('APP_KEY', '');

        if ($key === '') {
            throw new RuntimeException('APP_KEY is not set in .env');
        }

        return hash_hmac('sha256', $context . '|' . self::get(), $key);
    }

    /** @param array<int, string> $ranges */
    private static function isInRanges(string $ip, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if (self::matches($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    private static function matches(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);

        $ipBinary     = @inet_pton($ip);
        $subnetBinary = @inet_pton((string) $subnet);

        if ($ipBinary === false || $subnetBinary === false || strlen($ipBinary) !== strlen($subnetBinary)) {
            return false;
        }

        $maxBits = strlen($ipBinary) * 8;
        $bits    = $bits === null ? $maxBits : (int) $bits;

        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remainder = $bits % 8;

        if ($fullBytes > 0 && substr($ipBinary, 0, $fullBytes) !== substr($subnetBinary, 0, $fullBytes)) {
            return false;
        }

        if ($remainder === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainder)) & 0xFF;

        return (ord($ipBinary[$fullBytes]) & $mask) === (ord($subnetBinary[$fullBytes]) & $mask);
    }
}