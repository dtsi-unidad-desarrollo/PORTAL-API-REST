<?php

declare(strict_types=1);

namespace App\Sections\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Sections\Domain\Repositories\SectionRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class DeleteSection
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {
    }

    public function execute(string $dependencySlug, string $sectionSlug, AuthenticatedUserDTO $actor): void
    {
        $dependency = $this->dependencyRepository->findBySlug($dependencySlug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $dependencySlug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage sections for this dependency.');
        }

        $existing = $this->sectionRepository->findByDependencyIdAndSlug($dependency->id, $sectionSlug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Section', $sectionSlug);
        }

        $this->sectionRepository->delete($existing->id);
    }
}
