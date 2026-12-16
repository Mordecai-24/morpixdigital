<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Database queries for portfolio projects (public site and admin).
 */
final class PortfolioRepository
{
    // A fixed list written by us, never built from user input.
    private const COLUMNS = 'id, title, description, image_path, website_url, is_featured, sort_order';

    /**
     * Published projects marked as featured (shown on the homepage).
     *
     * @return array<int, array<string, mixed>>
     */
    public function featured(int $limit = 3): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM portfolio_projects
             WHERE is_published = 1 AND is_featured = 1
             ORDER BY sort_order ASC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * All published projects (shown on the portfolio page).
     *
     * @return array<int, array<string, mixed>>
     */
    public function published(): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM portfolio_projects
             WHERE is_published = 1
             ORDER BY sort_order ASC, id DESC'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    /** Public URL of a project image, or the placeholder when no image has been uploaded. */
    public static function imageUrl(?string $imagePath): string
    {
        return upload_url($imagePath);
    }

    // ------------------------------------------------------------------
    // Admin
    // ------------------------------------------------------------------

    /**
     * Every project, published or not.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT id, title, description, image_path, website_url, is_featured, is_published, sort_order, updated_at
             FROM portfolio_projects
             ORDER BY sort_order ASC, id DESC'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, title, description, image_path, website_url, is_featured, is_published, sort_order
             FROM portfolio_projects
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO portfolio_projects
                (title, description, image_path, website_url, is_featured, is_published, sort_order)
             VALUES
                (:title, :description, :image_path, :website_url, :is_featured, :is_published, :sort_order)'
        );
        $statement->execute($this->bindings($data));

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE portfolio_projects
             SET title = :title,
                 description = :description,
                 image_path = :image_path,
                 website_url = :website_url,
                 is_featured = :is_featured,
                 is_published = :is_published,
                 sort_order = :sort_order
             WHERE id = :id'
        );
        $statement->execute($this->bindings($data) + [':id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM portfolio_projects WHERE id = :id');
        $statement->execute([':id' => $id]);
    }

    public function setPublished(int $id, bool $published): void
    {
        $statement = Database::connection()->prepare('UPDATE portfolio_projects SET is_published = :value WHERE id = :id');
        $statement->execute([':value' => $published ? 1 : 0, ':id' => $id]);
    }

    public function setFeatured(int $id, bool $featured): void
    {
        $statement = Database::connection()->prepare('UPDATE portfolio_projects SET is_featured = :value WHERE id = :id');
        $statement->execute([':value' => $featured ? 1 : 0, ':id' => $id]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function bindings(array $data): array
    {
        return [
            ':title'        => $data['title'],
            ':description'  => $data['description'],
            ':image_path'   => $data['image_path'],
            ':website_url'  => ($data['website_url'] ?? '') !== '' ? $data['website_url'] : null,
            ':is_featured'  => (int) $data['is_featured'],
            ':is_published' => (int) $data['is_published'],
            ':sort_order'   => (int) $data['sort_order'],
        ];
    }
}