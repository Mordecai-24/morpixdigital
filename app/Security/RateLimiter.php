<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Database;
use App\Core\Env;
use PDO;
use RuntimeException;

/**
 * Database-backed rate limiting.
 *
 * tooMany()                      counts every attempt (contact and newsletter forms).
 * blocked() / fail() / clear()   count failures only, and can be keyed by visitor IP or by an
 *                                account identifier such as an email (admin login).
 */
final class RateLimiter
{
    /** Counts one attempt and tells you whether the visitor is now over the limit. */
    public static function tooMany(string $action, int $maxHits, int $windowSeconds): bool
    {
        return self::increment(ClientIp::hashed($action), $action, $windowSeconds) > $maxHits;
    }

    /**
     * Has this visitor (or account, when $identifier is given) already failed $maxFailures times in the window?
     * Does not count anything itself.
     */
    public static function blocked(string $action, int $maxFailures, int $windowSeconds, ?string $identifier = null): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT hits FROM rate_limits
             WHERE rate_key = :rate_key AND window_start >= (NOW() - INTERVAL :window SECOND)'
        );
        $statement->bindValue(':rate_key', self::key($action, $identifier));
        $statement->bindValue(':window', $windowSeconds, PDO::PARAM_INT);
        $statement->execute();

        $hits = $statement->fetchColumn();

        return $hits !== false && (int) $hits >= $maxFailures;
    }

    /** Record one failure. */
    public static function fail(string $action, int $windowSeconds, ?string $identifier = null): void
    {
        self::increment(self::key($action, $identifier), $action, $windowSeconds);
    }

    /** Forget the failures (after a successful sign-in). */
    public static function clear(string $action, ?string $identifier = null): void
    {
        $statement = Database::connection()->prepare('DELETE FROM rate_limits WHERE rate_key = :rate_key');
        $statement->execute([':rate_key' => self::key($action, $identifier)]);
    }

    private static function increment(string $key, string $action, int $windowSeconds): int
    {
        $pdo = Database::connection();

        // One atomic statement: start a new window if the old one expired, otherwise count up.
        $statement = $pdo->prepare(
            'INSERT INTO rate_limits (rate_key, action, hits, window_start)
             VALUES (:rate_key, :action, 1, NOW())
             ON DUPLICATE KEY UPDATE
                hits = IF(window_start < (NOW() - INTERVAL :window_a SECOND), 1, hits + 1),
                window_start = IF(window_start < (NOW() - INTERVAL :window_b SECOND), NOW(), window_start)'
        );
        $statement->bindValue(':rate_key', $key);
        $statement->bindValue(':action', $action);
        $statement->bindValue(':window_a', $windowSeconds, PDO::PARAM_INT);
        $statement->bindValue(':window_b', $windowSeconds, PDO::PARAM_INT);
        $statement->execute();

        $lookup = $pdo->prepare('SELECT hits FROM rate_limits WHERE rate_key = :rate_key');
        $lookup->execute([':rate_key' => $key]);
        $hits = (int) $lookup->fetchColumn();

        // Occasionally remove old counters so the table stays small.
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM rate_limits WHERE window_start < (NOW() - INTERVAL 1 DAY)');
        }

        return $hits;
    }

    /** The stored key: a keyed hash of the visitor's IP, or of the account identifier. */
    private static function key(string $action, ?string $identifier): string
    {
        if ($identifier === null) {
            return ClientIp::hashed($action);
        }

        $secret = (string) Env::get('APP_KEY', '');

        if ($secret === '') {
            throw new RuntimeException('APP_KEY is not set in .env');
        }

        return hash_hmac('sha256', 'id|' . $action . '|' . strtolower($identifier), $secret);
    }
}