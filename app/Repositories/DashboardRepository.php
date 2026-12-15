<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Read-only figures for the admin overview.
 */
final class DashboardRepository
{
    /** @return array<string, int> */
    public function stats(): array
    {
        $row = Database::connection()->query(
            "SELECT
                (SELECT COUNT(*) FROM portfolio_projects) AS portfolio_total,
                (SELECT COUNT(*) FROM portfolio_projects WHERE is_published = 1) AS portfolio_published,
                (SELECT COUNT(*) FROM blog_posts
                    WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()) AS posts_published,
                (SELECT COUNT(*) FROM blog_posts WHERE status = 'draft') AS posts_draft,
                (SELECT COUNT(*) FROM inquiries) AS inquiries_total,
                (SELECT COUNT(*) FROM inquiries WHERE is_read = 0) AS inquiries_unread,
                (SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active') AS subscribers_active,
                (SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'pending') AS subscribers_pending"
        )->fetch();

        return array_map('intval', (array) $row);
    }

    /** @return array<int, array<string, mixed>> */
    public function recentInquiries(int $limit): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, full_name, service, is_read, created_at
             FROM inquiries
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentSubscribers(int $limit): array
    {
        $statement = Database::connection()->prepare(
            'SELECT email, status, created_at
             FROM newsletter_subscribers
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}