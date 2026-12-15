<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Database queries for administrator accounts.
 */
final class AdminRepository
{
    private const COLUMNS = 'id, email, name, password_hash, is_active, last_login_at';

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM admins WHERE email = :email LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM admins WHERE id = :id LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function create(string $email, string $name, string $passwordHash): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO admins (email, name, password_hash) VALUES (:email, :name, :password_hash)'
        );
        $statement->execute([':email' => $email, ':name' => $name, ':password_hash' => $passwordHash]);

        return (int) $pdo->lastInsertId();
    }

    public function touchLogin(int $id): void
    {
        $statement = Database::connection()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
        $statement->execute([':id' => $id]);
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $statement = Database::connection()->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
        $statement->execute([':hash' => $passwordHash, ':id' => $id]);
    }
}