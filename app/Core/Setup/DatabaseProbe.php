<?php

declare(strict_types=1);

namespace App\Core\Setup;

use PDO;
use Throwable;

/**
 * Tries a MySQL database with the details typed in the installer: it connects,
 * checks the user may create tables (by making and dropping one), and counts
 * what is already in it. The password is never echoed back.
 */
final class DatabaseProbe
{
    /** @return array{ok: bool, message: string, tables: int} */
    public function check(string $host, int $port, string $database, string $username, string $password): array
    {
        // Tests and one-person set-ups run on SQLite, where there is nothing to connect to.
        if (config('database.connections.control.driver') === 'sqlite') {
            return ['ok' => true, 'message' => 'SQLite needs no connection.', 'tables' => 0];
        }

        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
                $username,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 6],
            );
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $this->explain($e->getMessage(), $database, $username), 'tables' => 0];
        }

        try {
            $pdo->exec('CREATE TABLE dms_install_probe (id INT) ENGINE=InnoDB');
            $pdo->exec('DROP TABLE dms_install_probe');
        } catch (Throwable) {
            return ['ok' => false, 'message' => "The user [{$username}] can open [{$database}] but may not create tables in it. Give it ALL PRIVILEGES on this database.", 'tables' => 0];
        }

        $count = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
        $count->execute([$database]);

        return ['ok' => true, 'message' => 'Connected.', 'tables' => (int) $count->fetchColumn()];
    }

    private function explain(string $error, string $database, string $username): string
    {
        return match (true) {
            str_contains($error, '1044'), str_contains($error, '1045') => "Access denied. Check the user name and password, and that the user [{$username}] is added to the database [{$database}] with ALL PRIVILEGES. In cPanel, MySQL Databases, add the user to the database.",
            str_contains($error, '1049') => "There is no database called [{$database}]. In cPanel, MySQL Databases, create it first (cPanel adds your account name in front, so the full name looks like account_name).",
            str_contains($error, '2002') => 'The database server could not be reached. On most shared hosting the host is "localhost".',
            default => 'The database could not be opened: '.mb_substr($error, 0, 200),
        };
    }
}
