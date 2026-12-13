<?php
declare(strict_types=1);

namespace App\Security;

/**
 * URL filtering. Links are allowed (clients often share their existing website),
 * but we limit how many and reject suspicious ones.
 */
final class SpamFilter
{
    private const SHORTENERS = [
        'bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'is.gd', 'cutt.ly',
        'rebrand.ly', 'ow.ly', 'buff.ly', 'shorturl.at', 'tiny.cc',
    ];

    /**
     * Links starting with http://, https:// or www. (a bare "example.com" is not counted).
     *
     * @return array<int, string>
     */
    public static function extractLinks(string $text): array
    {
        preg_match_all('~(?:https?://|www\.)[^\s<>"\']+~i', $text, $matches);

        return $matches[0];
    }

    public static function countLinks(string $text): int
    {
        return count(self::extractLinks($text));
    }

    /** True for dangerous schemes, numeric-IP links, malformed hosts and link shorteners. */
    public static function hasSuspiciousLink(string $text): bool
    {
        if (preg_match('~\b(?:javascript|data|vbscript):~i', $text) === 1) {
            return true;
        }

        foreach (self::extractLinks($text) as $link) {
            $candidate = stripos($link, 'www.') === 0 ? 'http://' . $link : $link;
            $host      = parse_url($candidate, PHP_URL_HOST);

            if (!is_string($host) || $host === '') {
                return true;
            }

            $host = strtolower(rtrim($host, '.'));

            if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
                return true;
            }

            if (!str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                return true;
            }

            $host = (string) preg_replace('/^www\./', '', $host);

            if (in_array($host, self::SHORTENERS, true)) {
                return true;
            }
        }

        return false;
    }
}