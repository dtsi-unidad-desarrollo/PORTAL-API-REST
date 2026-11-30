<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use PDO;
use PDOException;
use RuntimeException;

final class PostgresConnection
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $database,
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    public function getPdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $this->host,
            $this->port,
            $this->database,
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
        } catch (PDOException $exception) {
            throw new RuntimeException('Unable to establish PostgreSQL database connection.', 0, $exception);
        }

        return $this->pdo;
    }

    public function ping(): bool
    {
        try {
            $statement = $this->getPdo()->query('SELECT 1');

            return $statement !== false && $statement->fetchColumn() !== false;
        } catch (\Throwable) {
            return false;
        }
    }
}
