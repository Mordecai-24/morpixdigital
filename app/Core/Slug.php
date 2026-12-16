<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Builds URL-friendly "slugs" from text.
 */
final class Slug
{
    /** "Hello, World!" becomes "hello-world". Returns "" when nothing usable is left. */
    public static function make(string $text, int $maxLength = 100): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

            if (is_string($converted)) {
                $text = $converted;
            }
        }

        $text = trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');

        return trim(substr($text, 0, $maxLength), '-');
    }
}