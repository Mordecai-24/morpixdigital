<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Database queries for the public blog.
 * The admin dashboard will add its own methods here later.
 */
final class BlogRepository
{
    // Fixed fragments written by us, never built from user input.
    private const LISTING_COLUMNS = 'p.id, p.title, p.slug, p.excerpt, p.featured_image, p.featured_image_alt,
        p.published_at, p.author_name, c.name AS category_name, c.slug AS category_slug';

    private const VISIBLE = "p.status = 'published' AND p.published_at IS NOT NULL AND p.published_at <= NOW()";

    /**
     * Categories that have at least one visible article.
     *
     * @return array<int, array<string, mixed>>
     */
    public function categoriesWithPosts(): array
    {
        $statement = Database::connection()->query(
            "SELECT c.id, c.name, c.slug, COUNT(p.id) AS post_count
             FROM blog_categories c
             LEFT JOIN blog_posts p ON p.category_id = c.id AND " . self::VISIBLE . "
             GROUP BY c.id, c.name, c.slug
             HAVING post_count > 0
             ORDER BY c.name ASC"
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function categoryBySlug(string $slug): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, name, slug FROM blog_categories WHERE slug = :slug LIMIT 1'
        );
        $statement->execute([':slug' => $slug]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function countPublished(?int $categoryId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM blog_posts p WHERE ' . self::VISIBLE;

        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = :category_id';
        }

        $statement = Database::connection()->prepare($sql);

        if ($categoryId !== null) {
            $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * One page of visible articles, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function published(?int $categoryId, int $limit, int $offset): array
    {
        $sql = 'SELECT ' . self::LISTING_COLUMNS . '
                FROM blog_posts p
                JOIN blog_categories c ON c.id = p.category_id
                WHERE ' . self::VISIBLE;

        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = :category_id';
        }

        $sql .= ' ORDER BY p.published_at DESC, p.id DESC LIMIT :limit OFFSET :offset';

        $statement = Database::connection()->prepare($sql);

        if ($categoryId !== null) {
            $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * A single visible article with its full content and SEO fields.
     *
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::LISTING_COLUMNS . ',
                    p.category_id, p.content, p.seo_title, p.meta_description, p.canonical_url, p.updated_at
             FROM blog_posts p
             JOIN blog_categories c ON c.id = p.category_id
             WHERE p.slug = :slug AND ' . self::VISIBLE . '
             LIMIT 1'
        );
        $statement->execute([':slug' => $slug]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Other visible articles: same category first, then the newest of the rest.
     *
     * @return array<int, array<string, mixed>>
     */
    public function related(int $postId, int $categoryId, int $limit = 3): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ' . self::LISTING_COLUMNS . '
             FROM blog_posts p
             JOIN blog_categories c ON c.id = p.category_id
             WHERE ' . self::VISIBLE . ' AND p.id <> :post_id
             ORDER BY (p.category_id = :category_id) DESC, p.published_at DESC
             LIMIT :limit'
        );
        $statement->bindValue(':post_id', $postId, PDO::PARAM_INT);
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}