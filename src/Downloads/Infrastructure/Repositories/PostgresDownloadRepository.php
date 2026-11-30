<?php

declare(strict_types=1);

namespace App\Downloads\Infrastructure\Repositories;

use App\Downloads\Domain\Entities\Download;
use App\Downloads\Domain\Repositories\DownloadRepositoryInterface;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use Override;
use PDO;

final class PostgresDownloadRepository extends AbstractPostgresRepository implements DownloadRepositoryInterface
{
    private const string SELECT_COLUMNS = '
        id,
        dependency_id,
        title,
        description,
        file_url,
        file_format,
        file_size_bytes,
        sort_order,
        is_active,
        created_at
    ';

    #[Override]
    public function findActiveByDependencyId(string $dependencyId, ?string $fileFormat = null): array
    {
        $conditions = [
            'dependency_id = :dependency_id',
            'is_active = TRUE',
        ];
        if ($fileFormat !== null) {
            $conditions[] = 'LOWER(file_format) = LOWER(:file_format)';
        }

        $whereClause = implode(' AND ', $conditions);
        $sql = sprintf(
            'SELECT %s FROM downloads WHERE %s ORDER BY sort_order ASC, created_at DESC',
            self::SELECT_COLUMNS,
            $whereClause,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        if ($fileFormat !== null) {
            $statement->bindValue('file_format', $fileFormat, PDO::PARAM_STR);
        }
        $statement->execute();

        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): Download => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function findByIdAndDependencyId(string $id, string $dependencyId): ?Download
    {
        $sql = sprintf(
            'SELECT %s FROM downloads WHERE id = :id AND dependency_id = :dependency_id LIMIT 1',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'dependency_id' => $dependencyId,
        ]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function create(
        string $dependencyId,
        string $title,
        ?string $description,
        string $fileUrl,
        string $fileFormat,
        int $fileSizeBytes,
        int $sortOrder,
        bool $isActive,
    ): Download {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO downloads (
                    dependency_id,
                    title,
                    description,
                    file_url,
                    file_format,
                    file_size_bytes,
                    sort_order,
                    is_active
                )
                VALUES (
                    :dependency_id,
                    :title,
                    :description,
                    :file_url,
                    :file_format,
                    :file_size_bytes,
                    :sort_order,
                    :is_active
                )
                RETURNING %s
            SQL,
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        $statement->bindValue('title', $title, PDO::PARAM_STR);
        $statement->bindValue('description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue('file_url', $fileUrl, PDO::PARAM_STR);
        $statement->bindValue('file_format', $fileFormat, PDO::PARAM_STR);
        $statement->bindValue('file_size_bytes', $fileSizeBytes, PDO::PARAM_INT);
        $statement->bindValue('sort_order', $sortOrder, PDO::PARAM_INT);
        $statement->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
        $statement->execute();

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->hydrate($row);
    }

    #[Override]
    public function update(
        string $id,
        string $dependencyId,
        ?string $title,
        bool $updateDescription,
        ?string $description,
        ?string $fileUrl,
        ?string $fileFormat,
        ?int $fileSizeBytes,
        ?int $sortOrder,
        ?bool $isActive,
    ): ?Download {
        $sets = [];
        $bindings = [];

        if ($title !== null) {
            $sets[] = 'title = :title';
            $bindings['title'] = [$title, PDO::PARAM_STR];
        }

        if ($updateDescription) {
            $sets[] = 'description = :description';
            $bindings['description'] = [$description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($fileUrl !== null) {
            $sets[] = 'file_url = :file_url';
            $bindings['file_url'] = [$fileUrl, PDO::PARAM_STR];
        }

        if ($fileFormat !== null) {
            $sets[] = 'file_format = :file_format';
            $bindings['file_format'] = [$fileFormat, PDO::PARAM_STR];
        }

        if ($fileSizeBytes !== null) {
            $sets[] = 'file_size_bytes = :file_size_bytes';
            $bindings['file_size_bytes'] = [$fileSizeBytes, PDO::PARAM_INT];
        }

        if ($sortOrder !== null) {
            $sets[] = 'sort_order = :sort_order';
            $bindings['sort_order'] = [$sortOrder, PDO::PARAM_INT];
        }

        if ($isActive !== null) {
            $sets[] = 'is_active = :is_active';
            $bindings['is_active'] = [$isActive, PDO::PARAM_BOOL];
        }

        if ($sets === []) {
            return $this->findByIdAndDependencyId($id, $dependencyId);
        }

        $sql = sprintf(
            'UPDATE downloads SET %s WHERE id = :id AND dependency_id = :dependency_id RETURNING %s',
            implode(', ', $sets),
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('id', $id, PDO::PARAM_STR);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        foreach ($bindings as $param => [$value, $type]) {
            $statement->bindValue($param, $value, $type);
        }
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id, string $dependencyId): bool
    {
        $statement = $this->connection->getPdo()->prepare(
            'DELETE FROM downloads WHERE id = :id AND dependency_id = :dependency_id',
        );
        $statement->execute([
            'id' => $id,
            'dependency_id' => $dependencyId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Download
    {
        return new Download(
            id: (string) $row['id'],
            dependencyId: (string) $row['dependency_id'],
            title: (string) $row['title'],
            description: $this->toNullableString($row['description'] ?? null),
            fileUrl: (string) $row['file_url'],
            fileFormat: (string) $row['file_format'],
            fileSizeBytes: (int) $row['file_size_bytes'],
            sortOrder: (int) $row['sort_order'],
            isActive: $this->toBool($row['is_active']),
            createdAt: $this->toDateTime($row['created_at']),
        );
    }
}
