<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AdminRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\RateLimiter;
use App\Security\Session;
use Throwable;

/**
 * Handles admin sign-in and sign-out. Call these before any HTML is output.
 */
final class AdminAuthController
{
    private const IP_MAX_FAILURES      = 10;   // failed attempts per visitor...
    private const ACCOUNT_MAX_FAILURES = 8;    // ...and per account...
    private const WINDOW_SECONDS       = 900;  // ...in 15 minutes

    private const INVALID_LOGIN = 'Incorrect email or password.';

    /**
     * @return array{error: ?string, email: string, notice: ?string}
     */
    public function handleLogin(): array
    {
        Session::start();

        if (Auth::check()) {
            $this->redirect('/admin');
        }

        $notice = Session::pull('admin_notice');
        $state  = ['error' => null, 'email' => '', 'notice' => is_string($notice) ? $notice : null];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $state;
        }

        try {
            return $this->attempt($state);
        } catch (Throwable $exception) {
            error_log('Admin sign-in error: ' . $exception->getMessage());
            $state['error'] = 'Something went wrong. Please try again.';

            return $state;
        }
    }

    public function handleLogout(): void
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && Csrf::verify($_POST['csrf_token'] ?? null)) {
            Auth::logout();
            $this->redirect('/admin/login');
        }

        $this->redirect('/admin');
    }

    /**
     * @param array{error: ?string, email: string, notice: ?string} $state
     * @return array{error: ?string, email: string, notice: ?string}
     */
    private function attempt(array $state): array
    {
        $email    = strtolower($this->text('email'));
        $password = $this->rawText('password');

        $state['email']  = $email;
        $state['notice'] = null;

        // 1. Honeypot.
        if ($this->text('homepage_url') !== '') {
            error_log('Admin sign-in: honeypot field was filled in.');
            $state['error'] = self::INVALID_LOGIN;

            return $state;
        }

        // 2. CSRF token.
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $state['error'] = 'Your session has expired. Please try again.';

            return $state;
        }

        // 3. Too many recent failures from this visitor or for this account?
        $validEmail = $email !== '' && mb_strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $identifier = $validEmail ? $email : null;

        if (RateLimiter::blocked('login', self::IP_MAX_FAILURES, self::WINDOW_SECONDS)
            || ($identifier !== null && RateLimiter::blocked('login', self::ACCOUNT_MAX_FAILURES, self::WINDOW_SECONDS, $identifier))) {
            http_response_code(429);
            $state['error'] = 'Too many failed sign-in attempts. Please wait 15 minutes and try again.';

            return $state;
        }

        // 4. Check the credentials.
        $repository = new AdminRepository();
        $admin      = $validEmail ? $repository->findByEmail($email) : null;
        $passwordOk = false;

        if ($admin !== null && (int) $admin['is_active'] === 1 && $password !== '' && strlen($password) <= 1000) {
            $passwordOk = password_verify($password, (string) $admin['password_hash']);
        } else {
            // No such account: do the same amount of work, so response time does not reveal which emails exist.
            password_hash($password !== '' && strlen($password) <= 1000 ? $password : 'x', PASSWORD_DEFAULT);
        }

        if (!$passwordOk) {
            RateLimiter::fail('login', self::WINDOW_SECONDS);

            if ($identifier !== null) {
                RateLimiter::fail('login', self::WINDOW_SECONDS, $identifier);
            }

            $state['error'] = self::INVALID_LOGIN;

            return $state;
        }

        // 5. Success: tidy up and sign in.
        if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
            $repository->updatePasswordHash((int) $admin['id'], password_hash($password, PASSWORD_DEFAULT));
            $admin = $repository->findById((int) $admin['id']) ?? $admin;
        }

        RateLimiter::clear('login');
        RateLimiter::clear('login', $email);

        Auth::login($admin);
        $this->redirect('/admin');
    }

    private function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }

    /** A trimmed text value (arrays and other tampering become ""). */
    private function text(string $key): string
    {
        return trim($this->rawText($key));
    }

    /** A text value exactly as typed. Passwords must not be trimmed. */
    private function rawText(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? str_replace("\0", '', $value) : '';
    }
}