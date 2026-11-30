<?php

declare(strict_types=1);

namespace App\Categories\Infrastructure\Repositories;

use App\Categories\Domain\Entities\Category;
use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use Override;
use PDO;
use PDOException;

final class PostgresCategoryRepository extends AbstractPostgresRepository implements CategoryRepositoryInterface
{
    #[Override]
    public function findAll(): array
    {
        $statement = $this->connection->getPdo()->prepare('SELECT id, name, slug FROM categories ORDER BY name ASC');
        $statement->execute();
        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): Category => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function findById(string $id): ?Category
    {
        $statement = $this->connection->getPdo()->prepare('SELECT id, name, slug FROM categories WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findBySlug(string $slug): ?Category
    {
        $statement = $this->connection->getPdo()->prepare('SELECT id, name, slug FROM categories WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function create(string $name, string $slug): Category
    {
        $sql = 'INSERT INTO categories (name, slug) VALUES (:name, :slug) RETURNING id, name, slug';

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->execute([
                'name' => $name,
                'slug' => $slug,
            ]);
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('Category name or slug already exists.');
            }
            throw $exception;
        }

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->hydrate($row);
    }

    #[Override]
    public function update(string $id, ?string $name, ?string $slug): ?Category
    {
        $sets = [];
        $bindings = [];

        if ($name !== null) {
            $sets[] = 'name = :name';
            $bindings['name'] = [$name, PDO::PARAM_STR];
        }

        if ($slug !== null) {
            $sets[] = 'slug = :slug';
            $bindings['slug'] = [$slug, PDO::PARAM_STR];
        }

        if ($sets === []) {
            return $this->findById($id);
        }

        $sql = sprintf('UPDATE categories SET %s WHERE id = :id RETURNING id, name, slug', implode(', ', $sets));

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('id', $id, PDO::PARAM_STR);
            foreach ($bindings as $param => [$value, $type]) {
                $statement->bindValue($param, $value, $type);
            }
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('Category name or slug already exists.');
            }
            throw $exception;
        }

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id): bool
    {
        try {
            $statement = $this->connection->getPdo()->prepare('DELETE FROM categories WHERE id = :id');
            $statement->execute(['id' => $id]);

            return $statement->rowCount() > 0;
        } catch (PDOException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw new ConflictException('Category cannot be deleted because it is referenced by news articles.');
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Category
    {
        return new Category(
            id: (string) $row['id'],
            name: (string) $row['name'],
            slug: (string) $row['slug'],
        );
    }
}
