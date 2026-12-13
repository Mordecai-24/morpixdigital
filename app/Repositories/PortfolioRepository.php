<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Database queries for portfolio projects (public site).
 * The admin dashboard will add its own methods here later.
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
        if ($imagePath === null || $imagePath === '') {
            return asset('images/placeholder.svg');
        }

        return base_path() . '/uploads/' . ltrim($imagePath, '/');
    }
}