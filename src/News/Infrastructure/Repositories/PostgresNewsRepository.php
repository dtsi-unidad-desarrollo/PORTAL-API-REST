<?php

declare(strict_types=1);

namespace App\News\Infrastructure\Repositories;

use App\News\Domain\Entities\News;
use App\News\Domain\Entities\NewsFilter;
use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use DateTimeImmutable;
use DateTimeInterface;
use Override;
use PDO;
use PDOException;
use PDOStatement;

final class PostgresNewsRepository extends AbstractPostgresRepository implements NewsRepositoryInterface
{
    #[Override]
    public function findPublishedBySlug(string $slug): ?News
    {
        $selectFrom = $this->baseSelectFromSql();
        $sql = <<<SQL
            {$selectFrom}
            WHERE n.slug = :slug
              AND n.is_published = TRUE
              AND (n.published_at IS NULL OR n.published_at <= NOW())
              AND (d.id IS NULL OR d.is_active = TRUE)
            LIMIT 1
        SQL;

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('slug', $slug, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findBySlug(string $slug): ?News
    {
        $selectFrom = $this->baseSelectFromSql();
        $sql = <<<SQL
            {$selectFrom}
            WHERE n.slug = :slug
            LIMIT 1
        SQL;

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('slug', $slug, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findById(string $id): ?News
    {
        $selectFrom = $this->baseSelectFromSql();
        $sql = <<<SQL
            {$selectFrom}
            WHERE n.id = :id
            LIMIT 1
        SQL;

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('id', $id, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findPublishedPaginated(NewsFilter $filter): array
    {
        $whereClause = $this->buildWhereClause($filter);

        $countSql = <<<SQL
            SELECT COUNT(*)
            FROM news n
            INNER JOIN categories c ON c.id = n.category_id
            LEFT JOIN dependencies d ON d.id = n.dependency_id
            WHERE {$whereClause}
        SQL;

        $pdo = $this->connection->getPdo();
        $countStmt = $pdo->prepare($countSql);
        $this->bindFilterParams($countStmt, $filter);
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
            ];
        }

        $offset = ($filter->page - 1) * $filter->perPage;
        $selectFrom = $this->baseSelectFromSql();
        $listSql = <<<SQL
            {$selectFrom}
            WHERE {$whereClause}
            ORDER BY n.is_alert DESC, n.is_featured DESC, n.published_at DESC NULLS LAST, n.created_at DESC
            LIMIT :limit OFFSET :offset
        SQL;

        $listStmt = $pdo->prepare($listSql);
        $this->bindFilterParams($listStmt, $filter);
        $listStmt->bindValue('limit', $filter->perPage, PDO::PARAM_INT);
        $listStmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        $rows = $listStmt->fetchAll();

        return [
            'items' => array_map(
                fn (array $row): News => $this->hydrate($row),
                $rows,
            ),
            'total' => $total,
        ];
    }

    #[Override]
    public function create(
        ?string $dependencyId,
        string $categoryId,
        string $title,
        string $slug,
        ?string $summary,
        string $content,
        ?string $imageUrl,
        bool $isAlert,
        bool $isFeatured,
        bool $isPublished,
        ?DateTimeImmutable $publishedAt,
    ): News {
        $sql = <<<'SQL'
            INSERT INTO news (
                dependency_id,
                category_id,
                title,
                slug,
                summary,
                content,
                image_url,
                is_alert,
                is_featured,
                is_published,
                published_at
            )
            VALUES (
                :dependency_id,
                :category_id,
                :title,
                :slug,
                :summary,
                :content,
                :image_url,
                :is_alert,
                :is_featured,
                :is_published,
                :published_at
            )
            RETURNING id
        SQL;

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('dependency_id', $dependencyId, $dependencyId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('category_id', $categoryId, PDO::PARAM_STR);
            $statement->bindValue('title', $title, PDO::PARAM_STR);
            $statement->bindValue('slug', $slug, PDO::PARAM_STR);
            $statement->bindValue('summary', $summary, $summary === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('content', $content, PDO::PARAM_STR);
            $statement->bindValue('image_url', $imageUrl, $imageUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('is_alert', $isAlert, PDO::PARAM_BOOL);
            $statement->bindValue('is_featured', $isFeatured, PDO::PARAM_BOOL);
            $statement->bindValue('is_published', $isPublished, PDO::PARAM_BOOL);
            $statement->bindValue(
                'published_at',
                $publishedAt?->format(DateTimeInterface::ATOM),
                $publishedAt === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
            );
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException(sprintf('News slug "%s" already exists.', $slug));
            }
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainValidationException('Validation failed.', ['reference' => 'Referenced dependency_id or category_id does not exist.']);
            }
            throw $exception;
        }

        $insertedId = (string) $statement->fetchColumn();
        $created = $this->findById($insertedId);
        if ($created === null) {
            throw new \RuntimeException('Created news article could not be reloaded.');
        }

        return $created;
    }

    #[Override]
    public function update(
        string $id,
        bool $updateDependencyId,
        ?string $dependencyId,
        ?string $categoryId,
        ?string $title,
        ?string $slug,
        bool $updateSummary,
        ?string $summary,
        ?string $content,
        bool $updateImageUrl,
        ?string $imageUrl,
        ?bool $isAlert,
        ?bool $isFeatured,
        ?bool $isPublished,
        bool $updatePublishedAt,
        ?DateTimeImmutable $publishedAt,
    ): ?News {
        $sets = [];
        $bindings = [];

        if ($updateDependencyId) {
            $sets[] = 'dependency_id = :dependency_id';
            $bindings['dependency_id'] = [$dependencyId, $dependencyId === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($categoryId !== null) {
            $sets[] = 'category_id = :category_id';
            $bindings['category_id'] = [$categoryId, PDO::PARAM_STR];
        }

        if ($title !== null) {
            $sets[] = 'title = :title';
            $bindings['title'] = [$title, PDO::PARAM_STR];
        }

        if ($slug !== null) {
            $sets[] = 'slug = :slug';
            $bindings['slug'] = [$slug, PDO::PARAM_STR];
        }

        if ($updateSummary) {
            $sets[] = 'summary = :summary';
            $bindings['summary'] = [$summary, $summary === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($content !== null) {
            $sets[] = 'content = :content';
            $bindings['content'] = [$content, PDO::PARAM_STR];
        }

        if ($updateImageUrl) {
            $sets[] = 'image_url = :image_url';
            $bindings['image_url'] = [$imageUrl, $imageUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($isAlert !== null) {
            $sets[] = 'is_alert = :is_alert';
            $bindings['is_alert'] = [$isAlert, PDO::PARAM_BOOL];
        }

        if ($isFeatured !== null) {
            $sets[] = 'is_featured = :is_featured';
            $bindings['is_featured'] = [$isFeatured, PDO::PARAM_BOOL];
        }

        if ($isPublished !== null) {
            $sets[] = 'is_published = :is_published';
            $bindings['is_published'] = [$isPublished, PDO::PARAM_BOOL];
        }

        if ($updatePublishedAt) {
            $sets[] = 'published_at = :published_at';
            $bindings['published_at'] = [
                $publishedAt?->format(DateTimeInterface::ATOM),
                $publishedAt === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
            ];
        }

        if ($sets === []) {
            return $this->findById($id);
        }

        $sql = sprintf('UPDATE news SET %s WHERE id = :id', implode(', ', $sets));

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('id', $id, PDO::PARAM_STR);
            foreach ($bindings as $param => [$value, $type]) {
                $statement->bindValue($param, $value, $type);
            }
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('News slug already exists.');
            }
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainValidationException('Validation failed.', ['reference' => 'Referenced dependency_id or category_id does not exist.']);
            }
            throw $exception;
        }

        if ($statement->rowCount() === 0) {
            return null;
        }

        return $this->findById($id);
    }

    #[Override]
    public function delete(string $id): bool
    {
        $statement = $this->connection->getPdo()->prepare('DELETE FROM news WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function baseSelectFromSql(): string
    {
        return <<<'SQL'
            SELECT
                n.id,
                n.dependency_id,
                n.category_id,
                n.title,
                n.slug,
                n.summary,
                n.content,
                n.image_url,
                n.is_alert,
                n.is_featured,
                n.is_published,
                n.published_at,
                n.created_at,
                n.updated_at,
                c.name AS category_name,
                c.slug AS category_slug,
                d.slug AS dependency_slug,
                d.name AS dependency_name,
                d.acronym AS dependency_acronym
            FROM news n
            INNER JOIN categories c ON c.id = n.category_id
            LEFT JOIN dependencies d ON d.id = n.dependency_id
        SQL;
    }

    private function buildWhereClause(NewsFilter $filter): string
    {
        $conditions = [
            'n.is_published = TRUE',
            '(n.published_at IS NULL OR n.published_at <= NOW())',
            '(d.id IS NULL OR d.is_active = TRUE)',
        ];

        if ($filter->dependencySlug !== null) {
            $conditions[] = 'd.slug = :dependency_slug';
        }

        if ($filter->categorySlug !== null) {
            $conditions[] = 'c.slug = :category_slug';
        }

        if ($filter->isAlert !== null) {
            $conditions[] = 'n.is_alert = :is_alert';
        }

        if ($filter->isFeatured !== null) {
            $conditions[] = 'n.is_featured = :is_featured';
        }

        if ($filter->globalOnly === true) {
            $conditions[] = 'n.dependency_id IS NULL';
        } elseif ($filter->globalOnly === false) {
            $conditions[] = 'n.dependency_id IS NOT NULL';
        }

        if ($filter->search !== null) {
            $conditions[] = "(n.title ILIKE :search ESCAPE '\\' OR COALESCE(n.summary, '') ILIKE :search ESCAPE '\\')";
        }

        return implode(' AND ', $conditions);
    }

    private function bindFilterParams(PDOStatement $statement, NewsFilter $filter): void
    {
        if ($filter->dependencySlug !== null) {
            $statement->bindValue('dependency_slug', $filter->dependencySlug, PDO::PARAM_STR);
        }

        if ($filter->categorySlug !== null) {
            $statement->bindValue('category_slug', $filter->categorySlug, PDO::PARAM_STR);
        }

        if ($filter->isAlert !== null) {
            $statement->bindValue('is_alert', $filter->isAlert, PDO::PARAM_BOOL);
        }

        if ($filter->isFeatured !== null) {
            $statement->bindValue('is_featured', $filter->isFeatured, PDO::PARAM_BOOL);
        }

        if ($filter->search !== null) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filter->search);
            $statement->bindValue('search', '%' . $escaped . '%', PDO::PARAM_STR);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): News
    {
        return new News(
            id: (string) $row['id'],
            dependencyId: $this->toNullableString($row['dependency_id'] ?? null),
            categoryId: (string) $row['category_id'],
            title: (string) $row['title'],
            slug: (string) $row['slug'],
            summary: $this->toNullableString($row['summary'] ?? null),
            content: (string) $row['content'],
            imageUrl: $this->toNullableString($row['image_url'] ?? null),
            isAlert: $this->toBool($row['is_alert']),
            isFeatured: $this->toBool($row['is_featured']),
            isPublished: $this->toBool($row['is_published']),
            publishedAt: $this->toNullableDateTime($row['published_at'] ?? null),
            createdAt: $this->toDateTime($row['created_at']),
            updatedAt: $this->toDateTime($row['updated_at']),
            categoryName: (string) $row['category_name'],
            categorySlug: (string) $row['category_slug'],
            dependencySlug: $this->toNullableString($row['dependency_slug'] ?? null),
            dependencyName: $this->toNullableString($row['dependency_name'] ?? null),
            dependencyAcronym: $this->toNullableString($row['dependency_acronym'] ?? null),
        );
    }
}
