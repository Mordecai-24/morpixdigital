<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Security\ClientIp;
use App\Security\Csrf;
use App\Security\RateLimiter;
use App\Security\Session;
use App\Security\Turnstile;
use App\Services\NewsletterService;
use Throwable;

/**
 * Handles the newsletter pages: subscribe, confirm and unsubscribe.
 * Call these before any HTML is output (they may redirect).
 */
final class NewsletterController
{
    private const RATE_LIMIT_HITS    = 5;    // attempts allowed...
    private const RATE_LIMIT_SECONDS = 900;  // ...per 15 minutes, per visitor
    private const SOURCES            = ['popup', 'page'];

    /** True when the browser (the pop-up) asked for a JSON answer instead of a page. */
    public static function wantsJson(): bool
    {
        return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    /**
     * Handles a subscription request. Returns null when the page was simply opened (GET).
     *
     * @return array{ok: bool, message: string, status: int}|null
     */
    public function handleSubscribe(): ?array
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return null;
        }

        try {
            return $this->subscribe();
        } catch (Throwable $exception) {
            error_log('Newsletter subscription error: ' . $exception->getMessage());

            return $this->result(false, 'Sorry, we could not process your subscription. Please try again later.', 500);
        }
    }

    /** @return array{ok: bool, message: string, status: int} */
    private function subscribe(): array
    {
        // 1. Honeypot.
        if ($this->post('homepage_url') !== '') {
            error_log('Newsletter form: honeypot field was filled in.');

            return $this->result(false, 'Sorry, we could not process your subscription.', 400);
        }

        // 2. CSRF token.
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            return $this->result(false, 'Your session has expired. Please reload the page and try again.', 403);
        }

        // 3. Rate limit.
        if (RateLimiter::tooMany('newsletter', self::RATE_LIMIT_HITS, self::RATE_LIMIT_SECONDS)) {
            return $this->result(false, 'Too many attempts. Please wait a few minutes and try again.', 429);
        }

        // 4. Validation.
        $email = strtolower($this->post('email'));

        if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->result(false, 'Please enter a valid email address.', 422);
        }

        // 5. Turnstile.
        $verification = Turnstile::verify($_POST['cf-turnstile-response'] ?? null, ClientIp::get(), 'newsletter');

        if (!$verification['success']) {
            return $this->result(false, $verification['message'], 400);
        }

        // 6. Start the double opt-in.
        $source  = in_array($this->post('source'), self::SOURCES, true) ? $this->post('source') : 'website';
        $outcome = (new NewsletterService())->requestSubscription($email, $source, ClientIp::hashed('newsletter'));

        if ($outcome === 'failed') {
            return $this->result(false, 'We could not send the confirmation email right now. Please try again later.', 503);
        }

        // The same answer for new, pending and already-subscribed addresses, so the form cannot be used to check who is subscribed.
        return $this->result(true, 'Thank you! Please check your email to confirm your subscription. If you do not see it, check your spam folder.', 200);
    }

    /**
     * Confirmation page logic.
     *
     * @return array{state: string, email: string} state is ready, confirmed, invalid or error
     */
    public function handleConfirm(string $token): array
    {
        Session::start();

        // Shown once, right after the visitor pressed the confirm button.
        if (Session::pull('newsletter_confirmed') === true) {
            return ['state' => 'confirmed', 'email' => ''];
        }

        try {
            $service    = new NewsletterService();
            $subscriber = $service->findPendingByToken($token);

            if ($subscriber === null) {
                return ['state' => 'invalid', 'email' => ''];
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                    return ['state' => 'error', 'email' => ''];
                }

                $service->confirm((int) $subscriber['id']);
                Csrf::refresh();
                Session::set('newsletter_confirmed', true);
                header('Location: ' . url('/newsletter/confirm/' . $token), true, 303);
                exit;
            }

            return ['state' => 'ready', 'email' => $this->maskEmail((string) $subscriber['email'])];
        } catch (Throwable $exception) {
            error_log('Newsletter confirmation error: ' . $exception->getMessage());

            return ['state' => 'error', 'email' => ''];
        }
    }

    /**
     * Unsubscribe page logic.
     *
     * @return array{state: string, email: string} state is ready, unsubscribed, invalid or error
     */
    public function handleUnsubscribe(string $token): array
    {
        Session::start();

        if (Session::pull('newsletter_unsubscribed') === true) {
            return ['state' => 'unsubscribed', 'email' => ''];
        }

        try {
            $service    = new NewsletterService();
            $subscriber = $service->findByUnsubscribeToken($token);

            if ($subscriber === null) {
                return ['state' => 'invalid', 'email' => ''];
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                    return ['state' => 'error', 'email' => ''];
                }

                $service->unsubscribe((int) $subscriber['id']);
                Csrf::refresh();
                Session::set('newsletter_unsubscribed', true);
                header('Location: ' . url('/newsletter/unsubscribe/' . $token), true, 303);
                exit;
            }

            return [
                'state' => $subscriber['status'] === 'unsubscribed' ? 'unsubscribed' : 'ready',
                'email' => $this->maskEmail((string) $subscriber['email']),
            ];
        } catch (Throwable $exception) {
            error_log('Newsletter unsubscribe error: ' . $exception->getMessage());

            return ['state' => 'error', 'email' => ''];
        }
    }

    /** "john@example.com" becomes "j***@example.com", so a link shared by accident does not expose the address. */
    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1) . '***@' . $domain;
    }

    /** @return array{ok: bool, message: string, status: int} */
    private function result(bool $ok, string $message, int $status): array
    {
        return ['ok' => $ok, 'message' => $message, 'status' => $status];
    }

    private function post(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim(str_replace("\0", '', $value)) : '';
    }
}