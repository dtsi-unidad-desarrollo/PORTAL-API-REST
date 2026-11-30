<?php

declare(strict_types=1);

namespace App\Downloads\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Downloads\Application\DTOs\DownloadResponseDTO;
use App\Downloads\Application\DTOs\ListDownloadsRequestDTO;
use App\Downloads\Domain\Entities\Download;
use App\Downloads\Domain\Repositories\DownloadRepositoryInterface;
use App\Shared\Domain\Exceptions\EntityNotFoundException;

final readonly class ListDownloads
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private DownloadRepositoryInterface $downloadRepository,
    ) {
    }

    /**
     * @return list<DownloadResponseDTO>
     */
    public function execute(ListDownloadsRequestDTO $request): array
    {
        $dependency = $this->dependencyRepository->findActiveBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        $downloads = $this->downloadRepository->findActiveByDependencyId(
            $dependency->id,
            $request->file_format,
        );

        return array_map(
            static fn (Download $download): DownloadResponseDTO => DownloadResponseDTO::fromEntity($download),
            $downloads,
        );
    }
}
