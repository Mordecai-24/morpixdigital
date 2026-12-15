<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Database queries for newsletter subscribers.
 * The admin dashboard and campaign sending will add methods here later.
 * All dates use the database clock (NOW()), so expiry checks stay consistent.
 */
final class NewsletterRepository
{
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, email, status,
                    TIMESTAMPDIFF(SECOND, confirmation_sent_at, NOW()) AS seconds_since_confirmation
             FROM newsletter_subscribers
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, email, status FROM newsletter_subscribers WHERE id = :id LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null A pending subscriber whose confirmation token has not expired. */
    public function findPendingByTokenHash(string $tokenHash): ?array
    {
        $statement = Database::connection()->prepare(
            "SELECT id, email
             FROM newsletter_subscribers
             WHERE confirm_token_hash = :hash
               AND status = 'pending'
               AND confirm_token_expires_at > NOW()
             LIMIT 1"
        );
        $statement->execute([':hash' => $tokenHash]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function createPending(string $email, string $tokenHash, string $source, string $ipHash): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            "INSERT INTO newsletter_subscribers
                (email, status, confirm_token_hash, confirm_token_expires_at, confirmation_sent_at, source, signup_ip_hash)
             VALUES
                (:email, 'pending', :hash, DATE_ADD(NOW(), INTERVAL 48 HOUR), NOW(), :source, :ip_hash)"
        );
        $statement->execute([
            ':email'   => $email,
            ':hash'    => $tokenHash,
            ':source'  => $source,
            ':ip_hash' => $ipHash,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** New confirmation token for someone who is pending, or who unsubscribed and wants to rejoin. */
    public function renewPending(int $id, string $tokenHash, string $source, string $ipHash): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'pending',
                 confirm_token_hash = :hash,
                 confirm_token_expires_at = DATE_ADD(NOW(), INTERVAL 48 HOUR),
                 confirmation_sent_at = NOW(),
                 source = :source,
                 signup_ip_hash = :ip_hash
             WHERE id = :id AND status <> 'active'"
        );
        $statement->execute([':hash' => $tokenHash, ':source' => $source, ':ip_hash' => $ipHash, ':id' => $id]);
    }

    /** Lets the visitor try again straight away when the confirmation email could not be sent. */
    public function clearConfirmationSent(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE newsletter_subscribers SET confirmation_sent_at = NULL WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
    }

    public function activate(int $id): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'active',
                 confirmed_at = NOW(),
                 unsubscribed_at = NULL,
                 confirm_token_hash = NULL,
                 confirm_token_expires_at = NULL
             WHERE id = :id AND status = 'pending'"
        );
        $statement->execute([':id' => $id]);
    }

    public function unsubscribe(int $id): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'unsubscribed',
                 unsubscribed_at = NOW(),
                 confirm_token_hash = NULL,
                 confirm_token_expires_at = NULL
             WHERE id = :id AND status <> 'unsubscribed'"
        );
        $statement->execute([':id' => $id]);
    }
}