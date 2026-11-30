<?php

declare(strict_types=1);

namespace App\Downloads\Domain\Repositories;

use App\Downloads\Domain\Entities\Download;

interface DownloadRepositoryInterface
{
    /**
     * @return list<Download>
     */
    public function findActiveByDependencyId(string $dependencyId, ?string $fileFormat = null): array;

    public function findByIdAndDependencyId(string $id, string $dependencyId): ?Download;

    public function create(
        string $dependencyId,
        string $title,
        ?string $description,
        string $fileUrl,
        string $fileFormat,
        int $fileSizeBytes,
        int $sortOrder,
        bool $isActive,
    ): Download;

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
    ): ?Download;

    public function delete(string $id, string $dependencyId): bool;
}
