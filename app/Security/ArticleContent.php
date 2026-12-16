<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Prepares article text for storage and display.
 * 1. Plain text separated by blank lines becomes paragraphs.
 * 2. The result is cleaned by the allowlist sanitizer (no scripts, no unsafe links).
 */
final class ArticleContent
{
    /** Chunks that already start with one of these tags are left alone. */
    private const BLOCK_START = '~^<(?:p|h[1-6]|ul|ol|li|blockquote|pre|figure|figcaption|hr|div|table)\b~i';

    public static function prepare(string $raw): string
    {
        $raw = trim(str_replace(["\r\n", "\r"], "\n", $raw));

        if ($raw === '') {
            return '';
        }

        $html = [];

        foreach (preg_split('/\n{2,}/', $raw) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            $html[] = preg_match(self::BLOCK_START, $chunk) === 1
                ? $chunk
                : '<p>' . nl2br($chunk, false) . '</p>';
        }

        return HtmlSanitizer::clean(implode("\n\n", $html));
    }
}