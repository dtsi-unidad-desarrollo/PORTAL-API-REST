<?php

declare(strict_types=1);

namespace App\Dependencies\Infrastructure\Repositories;

use App\Dependencies\Domain\Entities\Dependency;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use Override;
use PDO;
use PDOException;

final class PostgresDependencyRepository extends AbstractPostgresRepository implements DependencyRepositoryInterface
{
    private const string SELECT_COLUMNS = '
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
    ';

    #[Override]
    public function findById(string $id): ?Dependency
    {
        $sql = sprintf('SELECT %s FROM dependencies WHERE id = :id LIMIT 1', self::SELECT_COLUMNS);

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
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

    #[Override]
    public function findAllActive(?bool $isMain = null): array
    {
        $conditions = ['is_active = TRUE'];
        if ($isMain !== null) {
            $conditions[] = 'is_main = :is_main';
        }

        $whereClause = implode(' AND ', $conditions);
        $sql = sprintf(
            'SELECT %s FROM dependencies WHERE %s ORDER BY is_main DESC, name ASC',
            self::SELECT_COLUMNS,
            $whereClause,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        if ($isMain !== null) {
            $statement->bindValue('is_main', $isMain, PDO::PARAM_BOOL);
        }
        $statement->execute();

        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): Dependency => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function create(
        string $slug,
        string $name,
        ?string $acronym,
        ?string $description,
        bool $isMain,
        bool $isActive,
        array $theme,
        array $contactInfo,
    ): Dependency {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO dependencies (
                    slug,
                    name,
                    acronym,
                    description,
                    is_main,
                    is_active,
                    theme,
                    contact_info
                )
                VALUES (
                    :slug,
                    :name,
                    :acronym,
                    :description,
                    :is_main,
                    :is_active,
                    CAST(:theme AS jsonb),
                    CAST(:contact_info AS jsonb)
                )
                RETURNING %s
            SQL,
            self::SELECT_COLUMNS,
        );

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('slug', $slug, PDO::PARAM_STR);
            $statement->bindValue('name', $name, PDO::PARAM_STR);
            $statement->bindValue('acronym', $acronym, $acronym === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('is_main', $isMain, PDO::PARAM_BOOL);
            $statement->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
            $statement->bindValue('theme', $this->encodeJsonObject($theme), PDO::PARAM_STR);
            $statement->bindValue('contact_info', $this->encodeJsonObject($contactInfo), PDO::PARAM_STR);
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('Dependency slug or main portal constraint already exists.');
            }
            throw $exception;
        }

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->hydrate($row);
    }

    #[Override]
    public function update(
        string $id,
        ?string $slug,
        ?string $name,
        bool $updateAcronym,
        ?string $acronym,
        bool $updateDescription,
        ?string $description,
        ?bool $isMain,
        ?bool $isActive,
        ?array $theme,
        ?array $contactInfo,
    ): ?Dependency {
        $sets = [];
        $bindings = [];

        if ($slug !== null) {
            $sets[] = 'slug = :slug';
            $bindings['slug'] = [$slug, PDO::PARAM_STR];
        }

        if ($name !== null) {
            $sets[] = 'name = :name';
            $bindings['name'] = [$name, PDO::PARAM_STR];
        }

        if ($updateAcronym) {
            $sets[] = 'acronym = :acronym';
            $bindings['acronym'] = [$acronym, $acronym === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($updateDescription) {
            $sets[] = 'description = :description';
            $bindings['description'] = [$description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($isMain !== null) {
            $sets[] = 'is_main = :is_main';
            $bindings['is_main'] = [$isMain, PDO::PARAM_BOOL];
        }

        if ($isActive !== null) {
            $sets[] = 'is_active = :is_active';
            $bindings['is_active'] = [$isActive, PDO::PARAM_BOOL];
        }

        if ($theme !== null) {
            $sets[] = 'theme = CAST(:theme AS jsonb)';
            $bindings['theme'] = [$this->encodeJsonObject($theme), PDO::PARAM_STR];
        }

        if ($contactInfo !== null) {
            $sets[] = 'contact_info = CAST(:contact_info AS jsonb)';
            $bindings['contact_info'] = [$this->encodeJsonObject($contactInfo), PDO::PARAM_STR];
        }

        if ($sets === []) {
            return $this->findById($id);
        }

        $sql = sprintf(
            'UPDATE dependencies SET %s WHERE id = :id RETURNING %s',
            implode(', ', $sets),
            self::SELECT_COLUMNS,
        );

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('id', $id, PDO::PARAM_STR);
            foreach ($bindings as $param => [$value, $type]) {
                $statement->bindValue($param, $value, $type);
            }
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('Dependency slug or main portal constraint already exists.');
            }
            throw $exception;
        }

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id): bool
    {
        $statement = $this->connection->getPdo()->prepare('DELETE FROM dependencies WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function findOneBySlug(string $slug, bool $onlyActive): ?Dependency
    {
        $activeFilter = $onlyActive ? 'AND is_active = TRUE' : '';
        $sql = sprintf(
            'SELECT %s FROM dependencies WHERE slug = :slug %s LIMIT 1',
            self::SELECT_COLUMNS,
            $activeFilter,
        );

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
            acronym: $this->toNullableString($row['acronym'] ?? null),
            description: $this->toNullableString($row['description'] ?? null),
            isMain: $this->toBool($row['is_main']),
            isActive: $this->toBool($row['is_active']),
            theme: $this->decodeJsonObject($row['theme'] ?? '{}'),
            contactInfo: $this->decodeJsonObject($row['contact_info'] ?? '{}'),
            createdAt: $this->toDateTime($row['created_at']),
            updatedAt: $this->toDateTime($row['updated_at']),
        );
    }
}
