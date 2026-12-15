<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Env;
use App\Repositories\AdminRepository;
use RuntimeException;

/**
 * Administrator authentication and session checks.
 */
final class Auth
{
    private const IDLE_TIMEOUT_SECONDS = 1800;   // signed out after 30 minutes without activity
    private const MAX_LIFETIME_SECONDS = 28800;  // and after 8 hours in total

    /** @var array<string, mixed>|null */
    private static ?array $admin = null;

    /** Headers for every admin response: never cached, never indexed, never shown in a frame. */
    public static function sendAdminHeaders(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Frame-Options: DENY');
    }

    /** Is a valid administrator signed in? Refreshes the inactivity timer when they are. */
    public static function check(): bool
    {
        Session::start();

        $adminId = Session::get('admin_id');

        if (!is_int($adminId)) {
            return false;
        }

        $now = time();

        if ($now - (int) Session::get('admin_last_activity', 0) > self::IDLE_TIMEOUT_SECONDS
            || $now - (int) Session::get('admin_login_at', 0) > self::MAX_LIFETIME_SECONDS) {
            self::forget('Your session expired. Please sign in again.');

            return false;
        }

        // Re-read the account on every request, so deactivating it or changing its password takes effect at once.
        $admin = (new AdminRepository())->findById($adminId);

        if ($admin === null
            || (int) $admin['is_active'] !== 1
            || !hash_equals(self::stamp((string) $admin['password_hash']), (string) Session::get('admin_stamp', ''))) {
            self::forget('Please sign in again.');

            return false;
        }

        Session::set('admin_last_activity', $now);
        self::$admin = $admin;

        return true;
    }

    /**
     * Gate for protected pages: returns the signed-in administrator, or redirects to the login page and stops.
     *
     * @return array<string, mixed>
     */
    public static function requireLogin(): array
    {
        if (!self::check()) {
            header('Location: ' . url('/admin/login'), true, 303);
            exit;
        }

        return (array) self::user();
    }

    /** The signed-in administrator (without the password hash), or null. @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$admin === null) {
            return null;
        }

        $admin = self::$admin;
        unset($admin['password_hash']);

        return $admin;
    }

    /** @param array<string, mixed> $admin */
    public static function login(array $admin): void
    {
        // A new session ID at sign-in prevents session fixation.
        Session::regenerate();
        Csrf::refresh();
        Session::forget('admin_notice');

        Session::set('admin_id', (int) $admin['id']);
        Session::set('admin_stamp', self::stamp((string) $admin['password_hash']));
        Session::set('admin_login_at', time());
        Session::set('admin_last_activity', time());

        (new AdminRepository())->touchLogin((int) $admin['id']);
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$admin = null;

        // A fresh session just to show the "signed out" message on the login page.
        Session::start();
        Session::set('admin_notice', 'You have been signed out.');
    }

    private static function forget(string $notice): void
    {
        Session::forget('admin_id');
        Session::forget('admin_stamp');
        Session::forget('admin_login_at');
        Session::forget('admin_last_activity');
        Session::set('admin_notice', $notice);
        self::$admin = null;
    }

    /** A keyed fingerprint of the password hash: when the password changes, old sessions stop working. */
    private static function stamp(string $passwordHash): string
    {
        $key = (string) Env::get('APP_KEY', '');

        if ($key === '') {
            throw new RuntimeException('APP_KEY is not set in .env');
        }

        return hash_hmac('sha256', $passwordHash, $key);
    }
}