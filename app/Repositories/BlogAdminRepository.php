<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Database queries for managing blog articles and categories in the admin area.
 * The public site uses BlogRepository.
 */
final class BlogAdminRepository
{
    // ------------------------------------------------------------------
    // Articles
    // ------------------------------------------------------------------

    /** @return array{total: int, live: int, scheduled: int, draft: int} */
    public function counts(): array
    {
        $row = Database::connection()->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()), 0) AS live,
                COALESCE(SUM(status = 'published' AND published_at > NOW()), 0) AS scheduled,
                COALESCE(SUM(status = 'draft'), 0) AS draft
             FROM blog_posts"
        )->fetch();

        return array_map('intval', (array) $row);
    }

    /**
     * Articles for the list page. $filter is one of: all, published, scheduled, draft.
     *
     * @return array<int, array<string, mixed>>
     */
    public function posts(string $filter): array
    {
        // Chosen from a fixed list, never built from user input.
        $where = match ($filter) {
            'published' => "p.status = 'published' AND p.published_at IS NOT NULL AND p.published_at <= NOW()",
            'scheduled' => "p.status = 'published' AND p.published_at > NOW()",
            'draft'     => "p.status = 'draft'",
            default     => '1 = 1',
        };

        $statement = Database::connection()->query(
            'SELECT p.id, p.title, p.slug, p.status, p.published_at, p.updated_at, p.featured_image,
                    c.name AS category_name
             FROM blog_posts p
             JOIN blog_categories c ON c.id = p.category_id
             WHERE ' . $where . '
             ORDER BY COALESCE(p.published_at, p.updated_at) DESC, p.id DESC
             LIMIT 300'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, category_id, title, slug, excerpt, content, featured_image, featured_image_alt,
                    author_name, status, published_at, seo_title, meta_description, canonical_url
             FROM blog_posts
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $statement = Database::connection()->prepare('SELECT COUNT(*) FROM blog_posts WHERE slug = :slug');
            $statement->execute([':slug' => $slug]);
        } else {
            $statement = Database::connection()->prepare('SELECT COUNT(*) FROM blog_posts WHERE slug = :slug AND id <> :id');
            $statement->execute([':slug' => $slug, ':id' => $exceptId]);
        }

        return (int) $statement->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO blog_posts
                (category_id, title, slug, excerpt, content, featured_image, featured_image_alt,
                 author_name, status, published_at, seo_title, meta_description, canonical_url)
             VALUES
                (:category_id, :title, :slug, :excerpt, :content, :featured_image, :featured_image_alt,
                 :author_name, :status, :published_at, :seo_title, :meta_description, :canonical_url)'
        );
        $statement->execute($this->bindings($data));

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE blog_posts
             SET category_id = :category_id,
                 title = :title,
                 slug = :slug,
                 excerpt = :excerpt,
                 content = :content,
                 featured_image = :featured_image,
                 featured_image_alt = :featured_image_alt,
                 author_name = :author_name,
                 status = :status,
                 published_at = :published_at,
                 seo_title = :seo_title,
                 meta_description = :meta_description,
                 canonical_url = :canonical_url
             WHERE id = :id'
        );
        $statement->execute($this->bindings($data) + [':id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM blog_posts WHERE id = :id');
        $statement->execute([':id' => $id]);
    }

    /** Publish (keeping an existing date, or using now) or move back to draft. */
    public function setStatus(int $id, string $status): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE blog_posts
             SET status = :status,
                 published_at = IF(:is_published = 1, COALESCE(published_at, NOW()), published_at)
             WHERE id = :id"
        );
        $statement->execute([
            ':status'       => $status,
            ':is_published' => $status === 'published' ? 1 : 0,
            ':id'           => $id,
        ]);
    }

    // ------------------------------------------------------------------
    // Categories
    // ------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> Every category with its number of articles. */
    public function categories(): array
    {
        $statement = Database::connection()->query(
            'SELECT c.id, c.name, c.slug, COUNT(p.id) AS post_count
             FROM blog_categories c
             LEFT JOIN blog_posts p ON p.category_id = c.id
             GROUP BY c.id, c.name, c.slug
             ORDER BY c.name ASC'
        );

        return $statement->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function categoryOptions(): array
    {
        return Database::connection()->query('SELECT id, name FROM blog_categories ORDER BY name ASC')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findCategory(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.id, c.name, c.slug, (SELECT COUNT(*) FROM blog_posts p WHERE p.category_id = c.id) AS post_count
             FROM blog_categories c
             WHERE c.id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function categoryNameExists(string $name, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $statement = Database::connection()->prepare('SELECT COUNT(*) FROM blog_categories WHERE name = :name');
            $statement->execute([':name' => $name]);
        } else {
            $statement = Database::connection()->prepare('SELECT COUNT(*) FROM blog_categories WHERE name = :name AND id <> :id');
            $statement->execute([':name' => $name, ':id' => $exceptId]);
        }

        return (int) $statement->fetchColumn() > 0;
    }

    public function categorySlugExists(string $slug): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM blog_categories WHERE slug = :slug');
        $statement->execute([':slug' => $slug]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function createCategory(string $name, string $slug): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare('INSERT INTO blog_categories (name, slug) VALUES (:name, :slug)');
        $statement->execute([':name' => $name, ':slug' => $slug]);

        return (int) $pdo->lastInsertId();
    }

    /** Only the name changes. The slug stays the same so existing category links keep working. */
    public function renameCategory(int $id, string $name): void
    {
        $statement = Database::connection()->prepare('UPDATE blog_categories SET name = :name WHERE id = :id');
        $statement->execute([':name' => $name, ':id' => $id]);
    }

    public function deleteCategory(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM blog_categories WHERE id = :id');
        $statement->execute([':id' => $id]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function bindings(array $data): array
    {
        $nullable = static fn (mixed $value): mixed => ($value === null || $value === '') ? null : $value;

        return [
            ':category_id'        => (int) $data['category_id'],
            ':title'              => $data['title'],
            ':slug'               => $data['slug'],
            ':excerpt'            => $data['excerpt'],
            ':content'            => $data['content'],
            ':featured_image'     => $nullable($data['featured_image']),
            ':featured_image_alt' => $nullable($data['featured_image_alt']),
            ':author_name'        => $data['author_name'],
            ':status'             => $data['status'],
            ':published_at'       => $nullable($data['published_at']),
            ':seo_title'          => $nullable($data['seo_title']),
            ':meta_description'   => $nullable($data['meta_description']),
            ':canonical_url'      => $nullable($data['canonical_url']),
        ];
    }
}