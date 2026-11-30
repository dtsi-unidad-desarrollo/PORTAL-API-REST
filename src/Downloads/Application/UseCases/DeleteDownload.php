<?php

declare(strict_types=1);

namespace App\Downloads\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Downloads\Domain\Repositories\DownloadRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class DeleteDownload
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private DownloadRepositoryInterface $downloadRepository,
    ) {
    }

    public function execute(string $dependencySlug, string $id, AuthenticatedUserDTO $actor): void
    {
        $dependency = $this->dependencyRepository->findBySlug($dependencySlug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $dependencySlug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage downloads for this dependency.');
        }

        $deleted = $this->downloadRepository->delete($id, $dependency->id);
        if (!$deleted) {
            throw EntityNotFoundException::forResource('Download', $id);
        }
    }
}
