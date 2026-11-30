<?php

declare(strict_types=1);

namespace App\Dependencies\Application\UseCases;

use App\Dependencies\Application\DTOs\DependencyResponseDTO;
use App\Dependencies\Application\DTOs\UpdateDependencyRequestDTO;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class UpdateDependency
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(UpdateDependencyRequestDTO $request, AuthenticatedUserDTO $actor): DependencyResponseDTO
    {
        $existing = $this->dependencyRepository->findBySlug($request->target_slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->target_slug);
        }

        $isAuthorized = $actor->isSuperAdmin()
            || ($actor->role === 'dependency_admin' && $actor->dependency_id === $existing->id);

        if (!$isAuthorized) {
            throw new ForbiddenException('You do not have permission to update this dependency.');
        }

        if (
            !$actor->isSuperAdmin()
            && ($request->is_main !== null || $request->is_active !== null || $request->slug !== null)
        ) {
            throw new ForbiddenException('Only super_admin can modify slug, is_main, or is_active.');
        }

        if ($request->slug !== null && $request->slug !== $existing->slug) {
            $duplicate = $this->dependencyRepository->findBySlug($request->slug);
            if ($duplicate !== null && $duplicate->id !== $existing->id) {
                throw new ConflictException(sprintf('Dependency slug "%s" already exists.', $request->slug));
            }
        }

        $updated = $this->dependencyRepository->update(
            id: $existing->id,
            slug: $request->slug,
            name: $request->name,
            updateAcronym: $request->update_acronym,
            acronym: $request->acronym,
            updateDescription: $request->update_description,
            description: $request->description,
            isMain: $request->is_main,
            isActive: $request->is_active,
            theme: $request->theme,
            contactInfo: $request->contact_info,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->target_slug);
        }

        return DependencyResponseDTO::fromEntity($updated);
    }
}
