<?php
declare(strict_types=1);

namespace App\Security;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitizer for blog article content.
 * Keeps basic formatting and removes everything else (scripts, iframes, event handlers,
 * "javascript:" links, unknown attributes).
 */
final class HtmlSanitizer
{
    /** Allowed tags and, for each, the attributes that may stay. */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'strong' => [], 'em' => [], 'b' => [], 'i' => [],
        'blockquote' => [], 'code' => [], 'pre' => [],
        'figure' => [], 'figcaption' => [],
        'a'   => ['href', 'title'],
        'img' => ['src', 'alt', 'width', 'height'],
    ];

    /** Headings we do not allow are turned into allowed ones (the page already has its own h1). */
    private const RENAME = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4'];

    /** Elements removed together with everything inside them. */
    private const REMOVE_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea',
        'select', 'svg', 'math', 'link', 'meta', 'noscript', 'template', 'frame', 'frameset',
    ];

    public static function clean(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementsByTagName('div')->item(0);

        if ($root === null) {
            return '';
        }

        self::cleanChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        // Work on a copy of the child list, because we change the tree while looping.
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue; // plain text stays
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::REMOVE_WITH_CONTENT, true)) {
                $parent->removeChild($child);
                continue;
            }

            if (isset(self::RENAME[$tag])) {
                $replacement = $child->ownerDocument->createElement(self::RENAME[$tag]);

                while ($child->firstChild !== null) {
                    $replacement->appendChild($child->firstChild);
                }

                $parent->replaceChild($replacement, $child);
                $child = $replacement;
                $tag   = self::RENAME[$tag];
            }

            if (!isset(self::ALLOWED[$tag])) {
                self::unwrap($parent, $child);
                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);

            // A link without a safe address, or an image without one, is not useful.
            if ($tag === 'a' && !$child->hasAttribute('href')) {
                self::unwrap($parent, $child);
                continue;
            }

            if ($tag === 'img' && !$child->hasAttribute('src')) {
                $parent->removeChild($child);
                continue;
            }

            self::cleanChildren($child);
        }
    }

    /** Remove the tag but keep its (cleaned) content in its place. */
    private static function unwrap(DOMNode $parent, DOMElement $element): void
    {
        self::cleanChildren($element);

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    /** @param array<int, string> $allowed */
    private static function cleanAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);

            if (!in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);
                continue;
            }

            if ($name === 'href' && !self::isSafeUrl($attribute->value, true)) {
                $element->removeAttribute('href');
            } elseif ($name === 'src' && !self::isSafeUrl($attribute->value, false)) {
                $element->removeAttribute('src');
            } elseif (($name === 'width' || $name === 'height') && preg_match('/^\d{1,4}$/', $attribute->value) !== 1) {
                $element->removeAttribute($name);
            }
        }

        $tag = strtolower($element->tagName);

        if ($tag === 'a' && $element->hasAttribute('href')) {
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        if ($tag === 'img') {
            $element->setAttribute('loading', 'lazy');

            if (!$element->hasAttribute('alt')) {
                $element->setAttribute('alt', '');
            }
        }
    }

    /** Only http(s) links, site-relative paths, #anchors, and (for links) mailto: and tel:. */
    private static function isSafeUrl(string $url, bool $isLink): bool
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > 2000) {
            return false;
        }

        // Browsers ignore tabs, newlines and spaces inside a scheme ("java\tscript:"), so remove them before checking.
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', $url));

        if (str_starts_with($normalized, '//') || str_starts_with($normalized, '/\\')) {
            return false; // protocol-relative addresses can point to another site
        }

        if (str_starts_with($normalized, '/')) {
            return true;
        }

        if ($isLink && str_starts_with($normalized, '#')) {
            return true;
        }

        if (str_starts_with($normalized, 'https://') || str_starts_with($normalized, 'http://')) {
            return filter_var($url, FILTER_VALIDATE_URL) !== false;
        }

        return $isLink && (str_starts_with($normalized, 'mailto:') || str_starts_with($normalized, 'tel:'));
    }
}