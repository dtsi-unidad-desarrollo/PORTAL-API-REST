<?php

declare(strict_types=1);

namespace App\Sections\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Sections\Application\DTOs\GetDependencySectionsRequestDTO;
use App\Sections\Application\DTOs\SectionResponseDTO;
use App\Sections\Domain\Entities\Section;
use App\Sections\Domain\Repositories\SectionRepositoryInterface;
use App\Shared\Domain\Exceptions\EntityNotFoundException;

final readonly class GetDependencySections
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {
    }

    /**
     * @return list<SectionResponseDTO>
     */
    public function execute(GetDependencySectionsRequestDTO $request): array
    {
        $dependency = $this->dependencyRepository->findActiveBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        $sections = $this->sectionRepository->findVisibleByDependencyId($dependency->id);

        return array_map(
            static fn (Section $section): SectionResponseDTO => SectionResponseDTO::fromEntity($section),
            $sections,
        );
    }
}
