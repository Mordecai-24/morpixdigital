<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Starts PHP sessions with safe settings and offers small helpers.
 * Sessions are only started when a page needs them (forms, admin).
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

        // Keep our session files in our own private folder instead of a shared system folder.
        $savePath = ROOT_PATH . '/storage/cache/sessions';

        if (!is_dir($savePath)) {
            @mkdir($savePath, 0700, true);
        }

        if (is_dir($savePath) && is_writable($savePath)) {
            session_save_path($savePath);
        }

        ini_set('session.use_strict_mode', '1');   // ignore session IDs we did not create
        ini_set('session.use_only_cookies', '1');  // never accept session IDs from the URL
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', '7200');

        session_name('morpix_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => base_path() !== '' ? base_path() : '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();

        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /** Read a value once, then remove it (used for "message sent" notices). */
    public static function pull(string $key, mixed $default = null): mixed
    {
        self::start();
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /** Issue a new session ID and delete the old one. Call this at sign-in to prevent session fixation. */
    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    /** End the session completely, including the browser's cookie. */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}