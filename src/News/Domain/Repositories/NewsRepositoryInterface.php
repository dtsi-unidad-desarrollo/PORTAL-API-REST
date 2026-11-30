<?php

declare(strict_types=1);

namespace App\News\Domain\Repositories;

use App\News\Domain\Entities\News;
use App\News\Domain\Entities\NewsFilter;
use DateTimeImmutable;

interface NewsRepositoryInterface
{
    public function findPublishedBySlug(string $slug): ?News;

    public function findBySlug(string $slug): ?News;

    public function findById(string $id): ?News;

    /**
     * @return array{items: list<News>, total: int}
     */
    public function findPublishedPaginated(NewsFilter $filter): array;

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
    ): News;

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
    ): ?News;

    public function delete(string $id): bool;
}
