<?php

declare(strict_types=1);

namespace App\Downloads\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Downloads\Application\DTOs\CreateDownloadRequestDTO;
use App\Downloads\Application\DTOs\DownloadResponseDTO;
use App\Downloads\Domain\Repositories\DownloadRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class CreateDownload
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private DownloadRepositoryInterface $downloadRepository,
    ) {
    }

    public function execute(CreateDownloadRequestDTO $request, AuthenticatedUserDTO $actor): DownloadResponseDTO
    {
        $dependency = $this->dependencyRepository->findBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage downloads for this dependency.');
        }

        $created = $this->downloadRepository->create(
            dependencyId: $dependency->id,
            title: $request->title,
            description: $request->description,
            fileUrl: $request->file_url,
            fileFormat: $request->file_format,
            fileSizeBytes: $request->file_size_bytes,
            sortOrder: $request->sort_order,
            isActive: $request->is_active,
        );

        return DownloadResponseDTO::fromEntity($created);
    }
}
