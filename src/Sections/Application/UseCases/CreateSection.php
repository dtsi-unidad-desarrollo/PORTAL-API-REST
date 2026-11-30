<?php

declare(strict_types=1);

namespace App\Sections\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Sections\Application\DTOs\CreateSectionRequestDTO;
use App\Sections\Application\DTOs\SectionResponseDTO;
use App\Sections\Domain\Repositories\SectionRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class CreateSection
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {
    }

    public function execute(CreateSectionRequestDTO $request, AuthenticatedUserDTO $actor): SectionResponseDTO
    {
        $dependency = $this->dependencyRepository->findBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage sections for this dependency.');
        }

        if ($this->sectionRepository->findByDependencyIdAndSlug($dependency->id, $request->slug) !== null) {
            throw new ConflictException(sprintf('Section slug "%s" already exists for dependency "%s".', $request->slug, $dependency->slug));
        }

        $created = $this->sectionRepository->create(
            dependencyId: $dependency->id,
            slug: $request->slug,
            title: $request->title,
            subtitle: $request->subtitle,
            content: $request->content,
            metadata: $request->metadata,
            sortOrder: $request->sort_order,
            isVisible: $request->is_visible,
        );

        return SectionResponseDTO::fromEntity($created);
    }
}
