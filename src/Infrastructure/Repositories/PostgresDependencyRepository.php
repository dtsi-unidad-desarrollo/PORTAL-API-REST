<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Dependency;
use App\Domain\Repositories\DependencyRepositoryInterface;
use App\Infrastructure\Persistence\PostgresConnection;
use DateTimeImmutable;
use Override;

final class PostgresDependencyRepository implements DependencyRepositoryInterface
{
    public function __construct(
        private readonly PostgresConnection $connection,
    ) {
    }

    #[Override]
    public function findActiveBySlug(string $slug): ?Dependency
    {
        return $this->findOneBySlug($slug, onlyActive: true);
    }

    #[Override]
    public function findBySlug(string $slug): ?Dependency
    {
        return $this->findOneBySlug($slug, onlyActive: false);
    }

    private function findOneBySlug(string $slug, bool $onlyActive): ?Dependency
    {
        $activeFilter = $onlyActive ? 'AND is_active = TRUE' : '';
        $sql = <<<SQL
            SELECT
                id,
                slug,
                name,
                acronym,
                description,
                is_main,
                is_active,
                theme,
                contact_info,
                created_at,
                updated_at
            FROM dependencies
            WHERE slug = :slug
              {$activeFilter}
            LIMIT 1
        SQL;

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Dependency
    {
        return new Dependency(
            id: (string) $row['id'],
            slug: (string) $row['slug'],
            name: (string) $row['name'],
            acronym: isset($row['acronym']) ? (string) $row['acronym'] : null,
            description: isset($row['description']) ? (string) $row['description'] : null,
            isMain: $this->toBool($row['is_main']),
            isActive: $this->toBool($row['is_active']),
            theme: $this->decodeJsonObject($row['theme'] ?? '{}'),
            contactInfo: $this->decodeJsonObject($row['contact_info'] ?? '{}'),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
