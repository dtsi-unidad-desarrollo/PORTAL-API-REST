<?php

declare(strict_types=1);

namespace App\Sections\Infrastructure\Repositories;

use App\Sections\Domain\Entities\Section;
use App\Sections\Domain\Repositories\SectionRepositoryInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use Override;
use PDO;
use PDOException;

final class PostgresSectionRepository extends AbstractPostgresRepository implements SectionRepositoryInterface
{
    private const string SELECT_COLUMNS = '
        id,
        dependency_id,
        slug,
        title,
        subtitle,
        content,
        metadata,
        sort_order,
        is_visible,
        created_at,
        updated_at
    ';

    #[Override]
    public function findVisibleByDependencyId(string $dependencyId): array
    {
        $sql = sprintf(
            'SELECT %s FROM sections WHERE dependency_id = :dependency_id AND is_visible = TRUE ORDER BY sort_order ASC, created_at ASC',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['dependency_id' => $dependencyId]);
        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): Section => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function findByDependencyIdAndSlug(string $dependencyId, string $slug): ?Section
    {
        $sql = sprintf(
            'SELECT %s FROM sections WHERE dependency_id = :dependency_id AND slug = :slug LIMIT 1',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute([
            'dependency_id' => $dependencyId,
            'slug' => $slug,
        ]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function create(
        string $dependencyId,
        string $slug,
        string $title,
        ?string $subtitle,
        string $content,
        array $metadata,
        int $sortOrder,
        bool $isVisible,
    ): Section {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO sections (
                    dependency_id,
                    slug,
                    title,
                    subtitle,
                    content,
                    metadata,
                    sort_order,
                    is_visible
                )
                VALUES (
                    :dependency_id,
                    :slug,
                    :title,
                    :subtitle,
                    :content,
                    CAST(:metadata AS jsonb),
                    :sort_order,
                    :is_visible
                )
                RETURNING %s
            SQL,
            self::SELECT_COLUMNS,
        );

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
            $statement->bindValue('slug', $slug, PDO::PARAM_STR);
            $statement->bindValue('title', $title, PDO::PARAM_STR);
            $statement->bindValue('subtitle', $subtitle, $subtitle === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('content', $content, PDO::PARAM_STR);
            $statement->bindValue('metadata', $this->encodeJsonObject($metadata), PDO::PARAM_STR);
            $statement->bindValue('sort_order', $sortOrder, PDO::PARAM_INT);
            $statement->bindValue('is_visible', $isVisible, PDO::PARAM_BOOL);
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('Section slug already exists for this dependency.');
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
        ?string $title,
        bool $updateSubtitle,
        ?string $subtitle,
        ?string $content,
        ?array $metadata,
        ?int $sortOrder,
        ?bool $isVisible,
    ): ?Section {
        $sets = [];
        $bindings = [];

        if ($slug !== null) {
            $sets[] = 'slug = :slug';
            $bindings['slug'] = [$slug, PDO::PARAM_STR];
        }

        if ($title !== null) {
            $sets[] = 'title = :title';
            $bindings['title'] = [$title, PDO::PARAM_STR];
        }

        if ($updateSubtitle) {
            $sets[] = 'subtitle = :subtitle';
            $bindings['subtitle'] = [$subtitle, $subtitle === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($content !== null) {
            $sets[] = 'content = :content';
            $bindings['content'] = [$content, PDO::PARAM_STR];
        }

        if ($metadata !== null) {
            $sets[] = 'metadata = CAST(:metadata AS jsonb)';
            $bindings['metadata'] = [$this->encodeJsonObject($metadata), PDO::PARAM_STR];
        }

        if ($sortOrder !== null) {
            $sets[] = 'sort_order = :sort_order';
            $bindings['sort_order'] = [$sortOrder, PDO::PARAM_INT];
        }

        if ($isVisible !== null) {
            $sets[] = 'is_visible = :is_visible';
            $bindings['is_visible'] = [$isVisible, PDO::PARAM_BOOL];
        }

        if ($sets === []) {
            $stmt = $this->connection->getPdo()->prepare(sprintf('SELECT %s FROM sections WHERE id = :id LIMIT 1', self::SELECT_COLUMNS));
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return is_array($row) ? $this->hydrate($row) : null;
        }

        $sql = sprintf(
            'UPDATE sections SET %s WHERE id = :id RETURNING %s',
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
                throw new ConflictException('Section slug already exists for this dependency.');
            }
            throw $exception;
        }

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id): bool
    {
        $statement = $this->connection->getPdo()->prepare('DELETE FROM sections WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Section
    {
        return new Section(
            id: (string) $row['id'],
            dependencyId: (string) $row['dependency_id'],
            slug: (string) $row['slug'],
            title: (string) $row['title'],
            subtitle: $this->toNullableString($row['subtitle'] ?? null),
            content: (string) $row['content'],
            metadata: $this->decodeJsonObject($row['metadata'] ?? '{}'),
            sortOrder: (int) $row['sort_order'],
            isVisible: $this->toBool($row['is_visible']),
            createdAt: $this->toDateTime($row['created_at']),
            updatedAt: $this->toDateTime($row['updated_at']),
        );
    }
}
