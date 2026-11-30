<?php

declare(strict_types=1);

namespace App\Categories\Domain\Repositories;

use App\Categories\Domain\Entities\Category;

interface CategoryRepositoryInterface
{
    /**
     * @return list<Category>
     */
    public function findAll(): array;

    public function findById(string $id): ?Category;

    public function findBySlug(string $slug): ?Category;

    public function create(string $name, string $slug): Category;

    public function update(string $id, ?string $name, ?string $slug): ?Category;

    public function delete(string $id): bool;
}
