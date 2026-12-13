<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Database queries for contact form inquiries.
 * The admin dashboard will add listing and status methods here later.
 */
final class InquiryRepository
{
    public function create(string $fullName, string $email, ?string $phone, string $service, string $message, string $ipHash): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO inquiries (full_name, email, phone, service, message, ip_hash)
             VALUES (:full_name, :email, :phone, :service, :message, :ip_hash)'
        );
        $statement->execute([
            ':full_name' => $fullName,
            ':email'     => $email,
            ':phone'     => $phone,
            ':service'   => $service,
            ':message'   => $message,
            ':ip_hash'   => $ipHash,
        ]);

        return (int) $pdo->lastInsertId();
    }
}