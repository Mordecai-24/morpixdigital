<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Database queries for managing contact form inquiries in the admin area.
 * New inquiries are created by InquiryRepository (the public contact form).
 */
final class InquiryAdminRepository
{
    public function unreadCount(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM inquiries WHERE is_read = 0')->fetchColumn();
    }

    /** @return array{total: int, unread: int, new: int, in_progress: int, closed: int} */
    public function counts(): array
    {
        $row = Database::connection()->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(is_read = 0), 0) AS unread,
                COALESCE(SUM(status = 'new'), 0) AS new_count,
                COALESCE(SUM(status = 'in_progress'), 0) AS in_progress,
                COALESCE(SUM(status = 'closed'), 0) AS closed
             FROM inquiries"
        )->fetch();

        return [
            'total'       => (int) $row['total'],
            'unread'      => (int) $row['unread'],
            'new'         => (int) $row['new_count'],
            'in_progress' => (int) $row['in_progress'],
            'closed'      => (int) $row['closed'],
        ];
    }

    /** How many inquiries match the filter and search. $filter: all, unread, new, in_progress, closed. */
    public function count(string $filter, string $search): int
    {
        [$where, $bindings] = $this->where($filter, $search);

        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM inquiries ' . $where);
        $this->bind($statement, $bindings);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * One page of inquiries, newest first, with a short preview of each message.
     *
     * @return array<int, array<string, mixed>>
     */
    public function list(string $filter, string $search, int $limit, int $offset): array
    {
        [$where, $bindings] = $this->where($filter, $search);

        $statement = Database::connection()->prepare(
            'SELECT id, full_name, email, phone, service, LEFT(message, 140) AS preview, status, is_read, created_at
             FROM inquiries ' . $where . '
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $bindings);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, full_name, email, phone, service, message, status, is_read, created_at, updated_at
             FROM inquiries
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function setRead(int $id, bool $read): void
    {
        $statement = Database::connection()->prepare('UPDATE inquiries SET is_read = :value WHERE id = :id');
        $statement->execute([':value' => $read ? 1 : 0, ':id' => $id]);
    }

    /** $status must be one of: new, in_progress, closed (the controller checks this). */
    public function setStatus(int $id, string $status): void
    {
        $statement = Database::connection()->prepare('UPDATE inquiries SET status = :status WHERE id = :id');
        $statement->execute([':status' => $status, ':id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM inquiries WHERE id = :id');
        $statement->execute([':id' => $id]);
    }

    /**
     * Builds the WHERE part for a filter and search. Only fixed text goes into the SQL; every value is a parameter.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function where(string $filter, string $search): array
    {
        $clauses  = [];
        $bindings = [];

        switch ($filter) {
            case 'unread':
                $clauses[] = 'is_read = 0';
                break;

            case 'new':
            case 'in_progress':
            case 'closed':
                $clauses[]          = 'status = :status';
                $bindings[':status'] = $filter;
                break;
        }

        if ($search !== '') {
            // Treat % and _ typed by the user as ordinary characters.
            $like      = '%' . addcslashes($search, '%_\\') . '%';
            $clauses[] = '(full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3 OR service LIKE :q4)';

            foreach ([':q1', ':q2', ':q3', ':q4'] as $name) {
                $bindings[$name] = $like;
            }
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $bindings];
    }

    /** @param array<string, string> $bindings */
    private function bind(\PDOStatement $statement, array $bindings): void
    {
        foreach ($bindings as $name => $value) {
            $statement->bindValue($name, $value);
        }
    }
}