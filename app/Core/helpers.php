<?php

declare(strict_types=1);

use App\Core\Env;

/**
 * Small helper functions available everywhere.
 */

/** Escape text for safe output inside HTML. Use this on every dynamic value. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Read a value from config/app.php using dot notation, e.g. config('contact.email'). */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $config = require ROOT_PATH . '/config/app.php';
    }

    $value = $config;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/**
 * The folder the site runs from.
 * Locally: "/morpixdigital/public". On the live domain: "" (empty).
 */
function base_path(): string
{
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

    return ($directory === '/' || $directory === '.') ? '' : rtrim($directory, '/');
}

/** Build a link to a page: url('/about'). Works locally and live. */
function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Build a link to a file in public/assets, with a version number so browsers reload edited files. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = PUBLIC_PATH . '/assets/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';

    return base_path() . '/assets/' . $path . $version;
}

/** The requested path without the base folder, exactly as typed (may end with a slash). */
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rawurldecode($path);
    $base = base_path();

    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    return '/' . ltrim($path, '/');
}

/** The requested path with any trailing slash removed ("/" stays "/"). */
function current_path(): string
{
    $path = request_path();

    return $path === '/' ? '/' : rtrim($path, '/');
}

/**
 * Is this menu item the current page?
 * Pass $includeChildren = true for sections like /services so that /services/web-design also counts.
 */
function is_active(string $path, bool $includeChildren = false): bool
{
    $current = current_path();

    if ($path === '/') {
        return $current === '/';
    }

    if ($includeChildren) {
        return $current === $path || str_starts_with($current, $path . '/');
    }

    return $current === $path;
}

/** Full canonical URL for a page, built from APP_URL in .env. */
function canonical_url(?string $path = null): string
{
    $path ??= current_path();

    return rtrim((string) Env::get('APP_URL', ''), '/') . ($path === '/' ? '/' : $path);
}

/** WhatsApp chat link, with an optional pre-filled message. */
function whatsapp_url(?string $message = null): string
{
    $link = 'https://wa.me/' . config('contact.whatsapp_number');

    if ($message !== null && $message !== '') {
        $link .= '?text=' . rawurlencode($message);
    }

    return $link;
}

/** Social profile URL from config, or "#" while it is still a placeholder. */
function social_url(string $network): string
{
    $link = (string) config('social.' . $network, '');

    return $link !== '' ? $link : '#';
}

/**
 * Inline SVG icon. Returns trusted markup, so echo it directly: <?= icon('facebook') ?>
 * To use another icon set later, replace the shapes in this list.
 */
function icon(string $name, string $class = 'h-5 w-5'): string
{
    $shapes = [
        'facebook'     => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram'    => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
        'whatsapp'     => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        'menu'         => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'close'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'chevron-down' => '<polyline points="6 9 12 15 18 9"/>',
        'grid'          => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'briefcase'     => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'file-text'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'mail'          => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'users'         => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'send'          => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'external-link' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'log-out'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    ];

    if (!isset($shapes[$name])) {
        return '';
    }

    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $shapes[$name] . '</svg>';
}


/** Public URL of an uploaded file (inside public/uploads), or the gray placeholder when there is none. */
function upload_url(?string $path): string
{
    if ($path === null || $path === '') {
        return asset('images/placeholder.svg');
    }

    return base_path() . '/uploads/' . ltrim($path, '/');
}
