<?php

declare(strict_types=1);

namespace App\Dependencies\Application\UseCases;

use App\Dependencies\Application\DTOs\DependencyResponseDTO;
use App\Dependencies\Application\DTOs\GetDependencyBySlugRequestDTO;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Domain\Exceptions\EntityNotFoundException;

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
