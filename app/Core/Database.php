<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * One shared PDO database connection, configured from the .env file.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                Env::get('DB_HOST', '127.0.0.1'),
                Env::get('DB_PORT', '3306'),
                Env::get('DB_NAME', '')
            );

            try {
                self::$connection = new PDO($dsn, (string) Env::get('DB_USER', ''), (string) Env::get('DB_PASS', ''), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
                ]);

                // Use Nairobi time for NOW() and date columns, whatever the server's own time zone is.
                self::$connection->exec("SET time_zone = '+03:00'");
            } catch (PDOException $exception) {
                // Rethrow without the original exception: its stack trace can contain
                // the database username and password, and we log exceptions.
                throw new RuntimeException('Database connection failed: ' . $exception->getMessage());
            }
        }

        return self::$connection;
    }
}