<?php

declare(strict_types=1);

namespace App\Dependencies\Application\UseCases;

use App\Dependencies\Application\DTOs\DependencyResponseDTO;
use App\Dependencies\Application\DTOs\ListDependenciesRequestDTO;
use App\Dependencies\Domain\Entities\Dependency;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;

final readonly class ListDependencies
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    /**
     * @return list<DependencyResponseDTO>
     */
    public function execute(ListDependenciesRequestDTO $request): array
    {
        $dependencies = $this->dependencyRepository->findAllActive($request->is_main);

        return array_map(
            static fn (Dependency $dependency): DependencyResponseDTO => DependencyResponseDTO::fromEntity($dependency),
            $dependencies,
        );
    }
}
