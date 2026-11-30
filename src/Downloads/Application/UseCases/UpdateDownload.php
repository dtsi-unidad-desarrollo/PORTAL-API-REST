<?php

declare(strict_types=1);

namespace App\Downloads\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Downloads\Application\DTOs\DownloadResponseDTO;
use App\Downloads\Application\DTOs\UpdateDownloadRequestDTO;
use App\Downloads\Domain\Repositories\DownloadRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class UpdateDownload
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private DownloadRepositoryInterface $downloadRepository,
    ) {
    }

    public function execute(UpdateDownloadRequestDTO $request, AuthenticatedUserDTO $actor): DownloadResponseDTO
    {
        $dependency = $this->dependencyRepository->findBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage downloads for this dependency.');
        }

        $updated = $this->downloadRepository->update(
            id: $request->id,
            dependencyId: $dependency->id,
            title: $request->title,
            updateDescription: $request->update_description,
            description: $request->description,
            fileUrl: $request->file_url,
            fileFormat: $request->file_format,
            fileSizeBytes: $request->file_size_bytes,
            sortOrder: $request->sort_order,
            isActive: $request->is_active,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('Download', $request->id);
        }

        return DownloadResponseDTO::fromEntity($updated);
    }
}
