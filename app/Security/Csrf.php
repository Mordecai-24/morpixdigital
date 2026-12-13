<?php
declare(strict_types=1);

namespace App\Security;

/**
 * CSRF protection: a secret token stored in the visitor's session must come back with every form.
 * Call Csrf::token() BEFORE any HTML is output so the session cookie can be sent.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public static function verify(mixed $submitted): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        return is_string($submitted)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
    }

    /** Call after a successful submission so the next form gets a fresh token. */
    public static function refresh(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}