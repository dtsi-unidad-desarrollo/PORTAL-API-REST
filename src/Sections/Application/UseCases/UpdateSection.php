<?php

declare(strict_types=1);

namespace App\Sections\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Sections\Application\DTOs\SectionResponseDTO;
use App\Sections\Application\DTOs\UpdateSectionRequestDTO;
use App\Sections\Domain\Repositories\SectionRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class UpdateSection
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {
    }

    public function execute(UpdateSectionRequestDTO $request, AuthenticatedUserDTO $actor): SectionResponseDTO
    {
        $dependency = $this->dependencyRepository->findBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage sections for this dependency.');
        }

        $existing = $this->sectionRepository->findByDependencyIdAndSlug($dependency->id, $request->target_section_slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Section', $request->target_section_slug);
        }

        if ($request->slug !== null && $request->slug !== $existing->slug) {
            $duplicate = $this->sectionRepository->findByDependencyIdAndSlug($dependency->id, $request->slug);
            if ($duplicate !== null && $duplicate->id !== $existing->id) {
                throw new ConflictException(sprintf('Section slug "%s" already exists for this dependency.', $request->slug));
            }
        }

        $updated = $this->sectionRepository->update(
            id: $existing->id,
            slug: $request->slug,
            title: $request->title,
            updateSubtitle: $request->update_subtitle,
            subtitle: $request->subtitle,
            content: $request->content,
            metadata: $request->metadata,
            sortOrder: $request->sort_order,
            isVisible: $request->is_visible,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('Section', $request->target_section_slug);
        }

        return SectionResponseDTO::fromEntity($updated);
    }
}
