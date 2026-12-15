<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Repositories\NewsletterRepository;
use RuntimeException;

/**
 * Newsletter subscription logic: double opt-in, tokens and unsubscribe links.
 */
final class NewsletterService
{
    private const CONFIRM_COOLDOWN_SECONDS = 900; // one confirmation email per address per 15 minutes

    private NewsletterRepository $subscribers;

    public function __construct()
    {
        $this->subscribers = new NewsletterRepository();
    }

    /**
     * Start (or restart) a subscription by emailing a confirmation link.
     *
     * @return string 'sent', 'skipped' (already active, or asked too recently) or 'failed' (email could not be sent)
     */
    public function requestSubscription(string $email, string $source, string $ipHash): string
    {
        $subscriber = $this->subscribers->findByEmail($email);

        if ($subscriber !== null && $subscriber['status'] === 'active') {
            return 'skipped';
        }

        if ($subscriber !== null
            && $subscriber['status'] === 'pending'
            && $subscriber['seconds_since_confirmation'] !== null
            && (int) $subscriber['seconds_since_confirmation'] < self::CONFIRM_COOLDOWN_SECONDS) {
            return 'skipped';
        }

        // The token is emailed to the visitor; only its hash is stored.
        $token = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $token);

        if ($subscriber === null) {
            $id = $this->subscribers->createPending($email, $hash, $source, $ipHash);
        } else {
            $id = (int) $subscriber['id'];
            $this->subscribers->renewPending($id, $hash, $source, $ipHash);
        }

        $sent = (new MailService())->sendTemplate(
            $email,
            'Please confirm your subscription to ' . config('site.name'),
            'newsletter-confirm',
            [
                'site_name'   => (string) config('site.name'),
                'confirm_url' => canonical_url('/newsletter/confirm/' . $token),
            ],
            'newsletter_confirmation'
        );

        if (!$sent) {
            $this->subscribers->clearConfirmationSent($id);

            return 'failed';
        }

        return 'sent';
    }

    /** @return array<string, mixed>|null */
    public function findPendingByToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        return $this->subscribers->findPendingByTokenHash(hash('sha256', $token));
    }

    public function confirm(int $id): void
    {
        $this->subscribers->activate($id);
    }

    /** @return array<string, mixed>|null */
    public function findByUnsubscribeToken(string $token): ?array
    {
        if (preg_match('/^(\d{1,10})-([a-f0-9]{40})$/', $token, $parts) !== 1) {
            return null;
        }

        $subscriber = $this->subscribers->findById((int) $parts[1]);

        if ($subscriber === null) {
            return null;
        }

        $expected = substr(self::signature((int) $subscriber['id'], (string) $subscriber['email']), 0, 40);

        return hash_equals($expected, $parts[2]) ? $subscriber : null;
    }

    public function unsubscribe(int $id): void
    {
        $this->subscribers->unsubscribe($id);
    }

    /** The token placed in unsubscribe links: "{id}-{signature}". Valid until APP_KEY changes. */
    public static function unsubscribeToken(int $id, string $email): string
    {
        return $id . '-' . substr(self::signature($id, $email), 0, 40);
    }

    /** Full unsubscribe link for use in newsletter emails. */
    public static function unsubscribeUrl(int $id, string $email): string
    {
        return canonical_url('/newsletter/unsubscribe/' . self::unsubscribeToken($id, $email));
    }

    private static function signature(int $id, string $email): string
    {
        $key = (string) Env::get('APP_KEY', '');

        if ($key === '') {
            throw new RuntimeException('APP_KEY is not set in .env');
        }

        return hash_hmac('sha256', 'unsubscribe|' . $id . '|' . strtolower($email), $key);
    }
}