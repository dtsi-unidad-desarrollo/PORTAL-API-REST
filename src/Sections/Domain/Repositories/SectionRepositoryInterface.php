<?php

declare(strict_types=1);

namespace App\Sections\Domain\Repositories;

use App\Sections\Domain\Entities\Section;

interface SectionRepositoryInterface
{
    /**
     * @return list<Section>
     */
    public function findVisibleByDependencyId(string $dependencyId): array;

    public function findByDependencyIdAndSlug(string $dependencyId, string $slug): ?Section;

    /**
     * @param array<string, mixed> $metadata
     */
    public function create(
        string $dependencyId,
        string $slug,
        string $title,
        ?string $subtitle,
        string $content,
        array $metadata,
        int $sortOrder,
        bool $isVisible,
    ): Section;

    /**
     * @param array<string, mixed>|null $metadata
     */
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
    ): ?Section;

    public function delete(string $id): bool;
}
