<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\DTOs\DependencyResponseDTO;
use App\Application\DTOs\GetDependencyBySlugRequestDTO;
use App\Domain\Exceptions\EntityNotFoundException;
use App\Domain\Repositories\DependencyRepositoryInterface;

final readonly class GetDependencyBySlug
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(GetDependencyBySlugRequestDTO $request): DependencyResponseDTO
    {
        $dependency = $this->dependencyRepository->findActiveBySlug($request->slug);

        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->slug);
        }

        return DependencyResponseDTO::fromEntity($dependency);
    }
}
