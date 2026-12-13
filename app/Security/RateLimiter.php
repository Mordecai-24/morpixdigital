<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Database;
use PDO;

/**
 * Database-backed rate limiting: at most $maxHits attempts per visitor per time window.
 */
final class RateLimiter
{
    /**
     * Counts one attempt and tells you whether the visitor is now over the limit.
     */
    public static function tooMany(string $action, int $maxHits, int $windowSeconds): bool
    {
        $pdo = Database::connection();
        $key = ClientIp::hashed($action);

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

        return $hits > $maxHits;
    }
}